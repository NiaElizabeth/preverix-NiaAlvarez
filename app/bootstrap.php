<?php
declare(strict_types=1);

session_start();

$configPath = getenv('PREVERIX_CONFIG_FILE') ?: __DIR__ . '/config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    exit('Falta app/config.php. Copia app/config.example.php y configura la conexion local.');
}

$config = require $configPath;
if (!is_array($config) || !isset($config['db']) || !is_array($config['db'])) {
    throw new RuntimeException('La configuracion local de la base de datos no es valida.');
}

$db = $config['db'];
foreach (['host', 'port', 'database', 'username', 'password', 'charset'] as $requiredKey) {
    if (!array_key_exists($requiredKey, $db)) {
        throw new RuntimeException('Falta el valor de configuracion DB: ' . $requiredKey);
    }
}

$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
    $db['host'],
    (int) $db['port'],
    $db['database'],
    $db['charset']
);

try {
    $pdo = new PDO($dsn, $db['username'], $db['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    error_log('PREVERIX: conexión a la base de datos fallida.');
    http_response_code(503);
    page_start('Base de datos no disponible');
    render_errors(['Comprueba la conexión a MariaDB y vuelve a intentar.']);
    page_end();
    exit;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post_value(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function csrf_is_valid(): bool
{
    $submitted = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    return is_string($submitted)
        && is_string($sessionToken)
        && $submitted !== ''
        && hash_equals($sessionToken, $submitted);
}

function csrf_field(): void
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    echo '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

function render_errors(array $errors): void
{
    if ($errors === []) {
        return;
    }
    echo '<div class="notice notice-error" role="alert"><strong>Revisa lo siguiente:</strong><ul>';
    foreach ($errors as $error) {
        echo '<li>' . e($error) . '</li>';
    }
    echo '</ul></div>';
}

function find_expediente(PDO $pdo, mixed $id = null): ?array
{
    $sql = 'SELECT exp.*, org.razon_social FROM expediente exp
        JOIN organizacion org ON org.id = exp.cliente_organizacion_id';
    if ($id === null) {
        return $pdo->query($sql.' ORDER BY exp.id LIMIT 1')->fetch() ?: null;
    }
    $expedienteId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($expedienteId === false) {
        return null;
    }
    $stmt = $pdo->prepare($sql.' WHERE exp.id = ?');
    $stmt->execute([$expedienteId]);
    return $stmt->fetch() ?: null;
}

function page_start(string $title): void
{
    $routes = [
        'index.php' => 'Panel general',
        'expediente.php' => 'Expedientes',
        'directorio.php' => 'Directorio',
        'detalle.php' => 'Evidencias',
        'afirmacion.php' => 'Registrar afirmación',
        'extraer.php' => 'Extractor Gemini',
        'auditor.php' => 'Auditoría',
        'agente.php' => 'Agente estratega',
        'plan.php' => 'Planes R01',
        'automatizacion.php' => 'Automatización',
    ];
    $current = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' · PREVERIX</title>';
    echo '<link rel="stylesheet" href="assets/app.css?v=23"></head><body>';
    echo '<a class="skip-link" href="#contenido">Saltar al contenido</a>';
    echo '<div class="app-shell"><header class="site-header">';
    echo '<a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">P</span><span>PREVERIX<small>Inteligencia comercial</small></span></a>';
    echo '<nav aria-label="Navegación principal">';
    foreach ($routes as $url => $label) {
        $active = $url === $current || ($current === 'reporte.php' && $url === 'plan.php');
        echo '<a href="' . e($url) . '"' . ($active ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
    }
    echo '</nav></header><div class="app-content"><main id="contenido" class="container"><h1>' . e($title) . '</h1>';
}

function page_end(?int $expedienteId = null): void
{
    echo '</main><footer class="site-footer">PREVERIX · Evidencia trazable</footer></div></div>';
    if (isset($GLOBALS['pdo'])) {
        if ($expedienteId) {
            $_SESSION['asistente_expediente_id'] = $expedienteId;
        }
        $actual = $expedienteId ?? $_SESSION['asistente_expediente_id'] ?? null;
        $agenteUrl = 'agente.php'.($actual ? '?id='.(int) $actual : '');
        require __DIR__.'/asistente_panel.php';
    }
    echo '<script src="assets/app.js?v=23" defer></script></body></html>';
}

function date_is_valid(string $value): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }
    return checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4));
}

function evidence_filter_clause(
    string $subjectExpression,
    string $state,
    string $validity,
    string $prefix,
    array &$params
): string {
    $conditions = [];
    if ($state !== '') {
        $key = $prefix . '_state';
        $conditions[] = 'a_filter.estado_evidencia = :' . $key;
        $params[$key] = $state;
    }
    if ($validity !== '') {
        $key = $prefix . '_validity';
        $conditions[] = 'a_filter.vigencia = :' . $key;
        $params[$key] = $validity;
    }
    if ($conditions === []) {
        return '';
    }
    return ' AND EXISTS (SELECT 1 FROM vista_afirmacion_actual AS a_filter WHERE a_filter.sujeto = '
        . $subjectExpression . ' AND a_filter.id = (SELECT MAX(a_latest.id) FROM vista_afirmacion_actual a_latest WHERE a_latest.sujeto = ' . $subjectExpression . ') AND ' . implode(' AND ', $conditions) . ')';
}

function label_value(mixed $value): string {
    $map = ['confirmado_por_el_cliente'=>'Confirmado por el cliente','declarado_por_el_profesional'=>'Declarado por el profesional','corroborado_por_fuentes_independientes'=>'Corroborado por fuentes independientes','reportado_por_tercero'=>'Reportado por tercero','sugerido_por_preverix'=>'Sugerido por PREVERIX','pendiente_o_en_conflicto'=>'Pendiente o en conflicto','validado_por_el_usuario'=>'Validado por el usuario','vigente_con_evidencia'=>'Vigente con evidencia','vigencia_pendiente'=>'Vigencia pendiente','historico'=>'Histórico','vigente'=>'Vigente','hecho'=>'Hecho','experiencia'=>'Experiencia'];
    return implode(' · ', array_map(fn($v)=>$map[$v] ?? ucfirst(str_replace('_',' ',$v)), explode(' · ', (string)($value ?? 'Sin evidencia'))));
}
function evidence_badge(mixed $value): string {
    $class = match($value) { 'confirmado_por_el_cliente','validado_por_el_usuario'=>'badge-confirmed', 'sugerido_por_preverix','pendiente_o_en_conflicto'=>'badge-demo', 'corroborado_por_fuentes_independientes'=>'badge-info', default=>'badge-neutral' };
    return '<span class="badge '.$class.'">'.e(label_value($value)).'</span>';
}
