<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/services/ExtractionMaterializer.php';

$passed = 0;
$failed = 0;
$materializer = new ExtractionMaterializer();
$check = static function (string $name, callable $test) use (&$passed, &$failed): void {
    try {
        $test();
        $passed++;
        fwrite(STDOUT, 'PASS ' . $name . PHP_EOL);
    } catch (Throwable $exception) {
        $failed++;
        fwrite(STDERR, 'FAIL ' . $name . ': ' . $exception->getMessage() . PHP_EOL);
    }
};
$expect = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};
$candidate = static function (array $overrides = []): string {
    return json_encode(array_merge([
        'sujeto_tipo' => 'cargo',
        'sujeto' => 'Procurement Manager',
        'atributo' => 'titulo',
        'valor' => 'Procurement Manager',
        'texto_literal' => 'Procurement Manager at Nia Mining',
        'idioma' => 'en',
        'traduccion_es' => 'Gerente de compras',
        'es_inferencia' => false,
        'es_vacante' => false,
    ], $overrides), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
};
$claim = static function (string $candidateJson, string $state = 'confirmado_por_el_cliente', ?int $rowId = null): array {
    return [
        'candidato_original' => $candidateJson,
        'estado_evidencia' => $state,
        'entity_row_id' => $rowId,
    ];
};
$organization = [
    [
        'id' => 17,
        'es_simulada' => false,
        'razon_social' => 'Nia Mining',
        'nombre_comercial' => null,
        'alias_espanol' => null,
        'alias_ingles' => null,
    ],
];

$check('materializes explicit titles with separate original and translated values', static function () use (
    $materializer,
    $candidate,
    $claim,
    $expect
): void {
    $plan = $materializer->plan(10, false, [$claim($candidate())], []);
    $expect(count($plan['cargos']) === 1, 'Debe materializarse un cargo explícito.');
    $expect($plan['cargos'][0]['titulo_original'] === 'Procurement Manager', 'Se alteró el título original.');
    $expect($plan['cargos'][0]['titulo_traduccion'] === 'Gerente de compras', 'La traducción debe quedar separada.');
    $expect($plan['cargos'][0]['codigo_demo'] === null, 'Un cargo real no debe tener código DEMO.');
});

$check('applies family and level regardless of candidate order', static function () use (
    $materializer,
    $candidate,
    $claim,
    $expect
): void {
    $family = $candidate([
        'atributo' => 'familia',
        'valor' => 'Compras de bienes',
        'texto_literal' => 'Procurement Manager belongs to Compras de bienes',
    ]);
    $level = $candidate([
        'atributo' => 'nivel',
        'valor' => 'Profesional',
        'texto_literal' => 'Procurement Manager is Profesional',
    ]);
    $plan = $materializer->plan(10, false, [
        $claim($family, 'confirmado_por_el_cliente', 1),
        $claim($level, 'confirmado_por_el_cliente', 2),
        $claim($candidate(), 'confirmado_por_el_cliente', 3),
    ], []);
    $expect(count($plan['cargos']) === 1, 'Las afirmaciones deben resolver al mismo cargo.');
    $expect($plan['cargos'][0]['familia'] === 'Compras de bienes', 'No se asoció la familia.');
    $expect($plan['cargos'][0]['nivel'] === 'Profesional', 'No se asoció el nivel.');
});

$check('associates literal site and function assertions by original cargo subject', static function () use (
    $materializer,
    $candidate,
    $claim,
    $expect
): void {
    $originalSubject = 'Comprador Sénior de Bienes';
    $site = $candidate([
        'sujeto' => $originalSubject,
        'atributo' => 'sede',
        'valor' => 'Lima',
        'texto_literal' => 'Lima',
        'traduccion_es' => null,
    ]);
    $function = $candidate([
        'sujeto' => $originalSubject,
        'atributo' => 'funcion',
        'valor' => 'gestiona contratos',
        'texto_literal' => 'gestiona contratos',
        'traduccion_es' => null,
    ]);
    $title = $candidate([
        'sujeto' => 'Cargo del perfil profesional',
        'atributo' => 'titulo',
        'valor' => $originalSubject,
        'texto_literal' => 'El cargo es Comprador Sénior de Bienes',
    ]);
    $unmatched = $candidate([
        'sujeto' => 'Otro cargo sin afirmación de título',
        'atributo' => 'sede',
        'valor' => 'Lima',
        'texto_literal' => 'Lima',
        'traduccion_es' => null,
    ]);

    $plan = $materializer->plan(12, true, [
        $claim($site, 'confirmado_por_el_cliente', 51),
        $claim($function, 'confirmado_por_el_cliente', 52),
        $claim($unmatched, 'confirmado_por_el_cliente', 53),
        $claim($title, 'confirmado_por_el_cliente', 54),
        $claim($title, 'confirmado_por_el_cliente', 55),
    ], []);
    $cargoKey = $plan['cargos'][0]['key'];
    $assignments = [];
    foreach ($plan['entity_assignments'] as $assignment) {
        $assignments[$assignment['entity_row_id']] = $assignment;
    }

    $expect(count($plan['cargos']) === 1, 'Las afirmaciones de atributos no deben crear cargos.');
    $expect(($assignments[51]['entity_key'] ?? null) === $cargoKey, 'La sede no se asoció al cargo de mismo sujeto original.');
    $expect(($assignments[52]['entity_key'] ?? null) === $cargoKey, 'La función no se asoció al cargo de mismo sujeto original.');
    $expect(!isset($assignments[53]), 'No se debe asociar un atributo si no existe un título del mismo sujeto.');
    $expect($plan['personas'] === [] && $plan['vinculos'] === [], 'La asociación no debe crear personas ni vínculos.');
});

$check('does not turn past experience into a cargo', static function () use (
    $materializer,
    $candidate,
    $claim,
    $expect
): void {
    $experience = $candidate([
        'sujeto_tipo' => 'persona',
        'sujeto' => 'Ada Ruiz',
        'atributo' => 'experiencia',
        'valor' => 'ocho años en compras',
        'texto_literal' => 'Ada Ruiz tiene ocho años en compras',
    ]);
    $plan = $materializer->plan(10, false, [$claim($experience)], []);
    $expect($plan['cargos'] === [], 'La experiencia no debe crear cargos.');
    $expect(count($plan['personas']) === 1, 'La afirmación explícita de persona puede materializar a la persona.');
});

$check('keeps vacancies without holders or employment links', static function () use (
    $materializer,
    $candidate,
    $claim,
    $organization,
    $expect
): void {
    $vacancy = $candidate([
        'texto_literal' => 'Procurement Manager is an open position at Nia Mining',
        'es_vacante' => true,
    ]);
    $relationship = $candidate([
        'sujeto_tipo' => 'persona',
        'sujeto' => 'Ada Ruiz',
        'atributo' => 'vinculo',
        'valor' => 'Procurement Manager',
        'texto_literal' => 'Ada Ruiz is linked to Procurement Manager at Nia Mining',
        'traduccion_es' => null,
    ]);
    $plan = $materializer->plan(10, false, [
        $claim($vacancy, 'confirmado_por_el_cliente', 1),
        $claim($relationship, 'confirmado_por_el_cliente', 2),
    ], $organization);
    $expect(count($plan['cargos']) === 1 && $plan['cargos'][0]['es_vacante'], 'La vacante debe seguir como cargo.');
    $expect($plan['vinculos'] === [], 'No debe asignarse titular ni vínculo a la vacante.');
});

$check('creates only explicitly supported links and separates DEMO entities', static function () use (
    $materializer,
    $candidate,
    $claim,
    $organization,
    $expect
): void {
    $title = $candidate();
    $relationship = $candidate([
        'sujeto_tipo' => 'persona',
        'sujeto' => 'Ada Ruiz',
        'atributo' => 'vinculo',
        'valor' => 'Procurement Manager',
        'texto_literal' => 'Ada Ruiz is linked to Procurement Manager at Nia Mining',
        'traduccion_es' => null,
    ]);
    $plan = $materializer->plan(10, false, [
        $claim($title, 'declarado_por_el_profesional', 1),
        $claim($relationship, 'declarado_por_el_profesional', 2),
        $claim($relationship, 'declarado_por_el_profesional', 3),
    ], $organization);
    $expect(count($plan['personas']) === 1 && str_starts_with($plan['personas'][0]['id'], 'PUB-'), 'La persona real requiere ID PUB-.');
    $expect(count($plan['vinculos']) === 1, 'Los vínculos repetidos deben producir un solo plan idempotente.');
    $expect(count($plan['personas']) === 1, 'Las personas repetidas deben producir un solo plan idempotente.');
    $expect($plan['vinculos'][0]['organizacion_id'] === 17, 'El vínculo debe usar la organización ya existente.');
    $expect($plan['vinculos'][0]['cargo_key'] !== null, 'El título explícito debe asociarse al cargo existente.');

    $explicitOrganization = $candidate([
        'sujeto_tipo' => 'organizacion',
        'sujeto' => 'Nia Mining',
        'atributo' => 'funcion',
        'valor' => 'minería',
        'texto_literal' => 'Nia Mining trabaja en minería',
        'traduccion_es' => null,
    ]);
    $recoveryPlan = $materializer->plan(11, true, [
        $claim($title, 'confirmado_por_el_cliente', 4),
        $claim($explicitOrganization, 'confirmado_por_el_cliente', 5),
        $claim($relationship, 'confirmado_por_el_cliente', 6),
        $claim($explicitOrganization, 'confirmado_por_el_cliente', 7),
        $claim($relationship, 'confirmado_por_el_cliente', 8),
    ], []);
    $expect(count($recoveryPlan['organizaciones']) === 1, 'Debe planearse solo la organización explícitamente afirmada.');
    $expect(count($recoveryPlan['vinculos']) === 1, 'El vínculo puede usar la organización explícita del mismo lote.');
    $expect($recoveryPlan['vinculos'][0]['organizacion_id'] === null, 'La organización nueva debe resolverse durante la persistencia.');
    $expect($recoveryPlan['vinculos'][0]['organizacion_key'] === $recoveryPlan['organizaciones'][0]['key'], 'El vínculo debe apuntar al plan de organización, no a una organización inventada.');

    $demo = $materializer->plan(11, true, [$claim($title)], []);
    $expect($demo['cargos'][0]['es_simulado'] === true, 'La naturaleza DEMO debe heredarse.');
    $expect(str_starts_with($demo['cargos'][0]['codigo_demo'], 'DEMO-'), 'El cargo simulado debe usar identificador DEMO-.');
});

$check('ignores inferred assertions and is idempotent for repeated claims', static function () use (
    $materializer,
    $candidate,
    $claim,
    $expect
): void {
    $title = $candidate();
    $inferred = $candidate([
        'valor' => 'Unconfirmed Manager',
        'texto_literal' => 'Procurement Manager at Nia Mining',
        'es_inferencia' => true,
    ]);
    $plan = $materializer->plan(10, false, [
        $claim($inferred, 'sugerido_por_preverix', 1),
        $claim($title, 'confirmado_por_el_cliente', 2),
        $claim($title, 'confirmado_por_el_cliente', 3),
    ], []);
    $expect(count($plan['cargos']) === 1, 'Los cargos repetidos deben producir un solo plan idempotente.');
    $expect(count($plan['entity_assignments']) === 2, 'Cada afirmación aceptada debe mantener su asignación rastreable.');
});

fwrite(STDOUT, PHP_EOL . $passed . ' aprobadas, ' . $failed . ' fallidas.' . PHP_EOL);
exit($failed === 0 ? 0 : 1);
