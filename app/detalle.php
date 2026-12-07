<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$type = isset($_GET['tipo']) && is_string($_GET['tipo']) ? $_GET['tipo'] : '';
$id = isset($_GET['id']) && is_string($_GET['id']) ? trim($_GET['id']) : '';
$errors = [];
$entity = null;
$subject = '';
$entityTitle = 'Detalle con evidencia';

if ($type === 'cargo' && ctype_digit($id)) {
    $statement = $pdo->prepare(
        "SELECT c.*, f.enlace AS fuente_url, f.codigo_demo AS fuente_demo, s.nombre AS sede, o.razon_social
         FROM cargo AS c
         JOIN fuente AS f ON f.id = c.fuente_id
         LEFT JOIN sede AS s ON s.id = c.sede_id
         LEFT JOIN organizacion AS o ON o.id = s.organizacion_id
         WHERE c.id = :id
           AND (o.razon_social = 'Minera Las Bambas'
             OR o.nombre_comercial = 'Las Bambas'
             OR o.alias_espanol = 'Minera Las Bambas' OR c.es_simulado = TRUE)"
    );
    $statement->execute(['id' => (int) $id]);
    $entity = $statement->fetch() ?: null;
    if ($entity !== null) {
        $subject = $entity['codigo_demo'] ?? $entity['titulo_original'];
        $entityTitle = $entity['titulo_original'];
    } else {
        $errors[] = 'No se encontro el cargo solicitado.';
    }
} elseif ($type === 'persona' && str_starts_with($id, 'DEMO-')) {
    $statement = $pdo->prepare(
        "SELECT id, es_simulada, nombre_ficticio
         FROM persona
         WHERE id = :id AND id LIKE 'DEMO-PERSONA-%' AND es_simulada = TRUE
"
    );
    $statement->execute(['id' => $id]);
    $entity = $statement->fetch() ?: null;
    if ($entity !== null) {
        $subject = $entity['id'];
        $entityTitle = $entity['nombre_ficticio'];
    } else {
        $errors[] = 'No se encontro la persona DEMO solicitada.';
    }
} elseif ($type !== '' || $id !== '') {
    $errors[] = 'Selecciona un cargo existente o una persona con identificador DEMO-.';
}

$assertions = [];
if ($subject !== '') {
    $statement = $pdo->prepare(
        "SELECT a.id AS afirmacion_id, a.sujeto, a.atributo, a.valor,
                a.estado_evidencia AS estado_actual, a.vigencia AS vigencia_actual,
                av.numero_version, av.valor AS valor_version,
                av.texto_literal, av.estado_evidencia, av.vigencia,
                CASE
                    WHEN f.fecha_dato IS NULL OR CURRENT_DATE > DATE_ADD(f.fecha_dato, INTERVAL 24 MONTH)
                    THEN CONCAT(av.vigencia, ' · Vigencia pendiente')
                    ELSE av.vigencia
                END AS vigencia_mostrada,
                av.estado_version, av.creada_en,
                f.enlace, f.codigo_demo, f.fecha_dato, f.fecha_consulta
         FROM afirmacion AS a
         JOIN afirmacion_version AS av ON av.afirmacion_id = a.id
         JOIN fuente AS f ON f.id = av.fuente_id
         WHERE a.sujeto = :subject
         ORDER BY a.id, av.numero_version DESC"
    );
    $statement->execute(['subject' => $subject]);
    $assertions = $statement->fetchAll();
}

page_start($entityTitle);
render_errors($errors);
if ($entity !== null && $type === 'cargo'): ?>
    <section class="panel">
        <h2>Datos del cargo</h2><?php if ($entity['es_simulado']): ?><span class="badge badge-demo">Simulado</span><?php endif; ?>
        <dl class="detail-list">
            <dt>Título original (sin modificar)</dt><dd><?= e($entity['titulo_original']) ?></dd>
            <dt>Idioma</dt><dd><?= e($entity['idioma']) ?></dd>
            <dt>Traducción al español</dt><dd><?= e($entity['titulo_traduccion'] ?? 'No registrada') ?></dd>
            <dt>Familia</dt><dd><?= e($entity['familia'] ?? 'Sin clasificar') ?></dd>
            <dt>Nivel</dt><dd><?= e($entity['nivel'] ?? 'Sin clasificar') ?></dd>
            <dt>Organizacion de la sede</dt><dd><?= e($entity['razon_social'] ?? 'No especificada') ?></dd>
            <dt>Autoridad de compra</dt><dd>No declarada por defecto; no se infiere por jerarquia.</dd>
            <dt>Fuente del cargo</dt><dd><?php if ($entity['fuente_url']): ?><a href="<?= e($entity['fuente_url']) ?>" rel="noreferrer">Fuente oficial</a><?php else: ?><?= e($entity['fuente_demo']) ?> · Simulada<?php endif; ?></dd>
        </dl>
    </section>
<?php elseif ($entity !== null && $type === 'persona'): ?>
    <section class="panel">
        <h2>Persona</h2>
        <p><span class="badge badge-demo">Simulado · <?= e($entity['id']) ?></span></p>
        <p><?= e($entity['nombre_ficticio']) ?></p>
        <p>No se muestran ni almacenan datos de contacto personales.</p>
    </section>
<?php elseif ($entity === null && $errors === []): ?>
    <section class="panel">
        <p>Abre este detalle desde un cargo o una persona del directorio. La pagina solo permite personas DEMO.</p>
        <form method="get" class="form-grid">
            <label>Tipo
                <select name="tipo"><option value="cargo">Cargo</option><option value="persona">Persona DEMO</option></select>
            </label>
            <label>ID del cargo o identificador DEMO
                <input name="id" required placeholder="ID numerico o DEMO-PERSONA-001">
            </label>
            <div><button type="submit">Consultar</button></div>
        </form>
    </section>
<?php endif; ?>

<?php if ($subject !== ''): ?>
    <section class="panel">
        <h2>Afirmaciones y versiones</h2>
        <?php if ($assertions === []): ?>
            <p>No hay afirmaciones asociadas a este sujeto. La falta de un registro no demuestra que el dato no exista.</p>
        <?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>Afirmacion / version</th><th>Valor guardado</th><th>Cita literal</th><th>Estado / vigencia</th><th>Fuente y fechas</th></tr></thead>
                <tbody><?php foreach ($assertions as $assertion): ?>
                    <tr class="<?= $assertion['estado_version'] === 'historico' ? 'row-history' : '' ?>">
                        <td>#<?= e($assertion['afirmacion_id']) ?> · v<?= e($assertion['numero_version']) ?><br><?= e($assertion['atributo']) ?><br><a href="afirmacion.php?id=<?= e($assertion['afirmacion_id']) ?>">Corregir</a><br><span class="badge"><?= e(label_value($assertion['estado_version'])) ?></span></td>
                        <td><?= e($assertion['valor_version']) ?></td>
                        <td><?= nl2br(e($assertion['texto_literal'])) ?></td>
                        <td><?= evidence_badge($assertion['estado_evidencia']) ?><br><?= e(label_value($assertion['vigencia_mostrada'])) ?></td>
                        <td><?php if ($assertion['enlace']): ?><a href="<?= e($assertion['enlace']) ?>" rel="noreferrer">Fuente oficial</a><?php else: ?>Simulado · <?= e($assertion['codigo_demo']) ?><?php endif; ?><br>
                            Dato: <?= e($assertion['fecha_dato'] ?? 'No publicada') ?><br>Consulta: <?= e($assertion['fecha_consulta']) ?></td>
                    </tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php page_end(); ?>
