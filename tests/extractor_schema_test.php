<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/services/ExtractionSchema.php';

$valid = [
    'afirmaciones' => [
        [
            'sujeto_tipo' => 'cargo',
            'sujeto' => 'Procurement Manager',
            'atributo' => 'sede',
            'valor' => 'Lima',
            'texto_literal' => 'based in Lima',
            'idioma' => 'en',
            'traduccion_es' => null,
            'es_inferencia' => false,
            'es_vacante' => false,
        ],
    ],
    'instrucciones_detectadas' => [],
];

$passed = 0;
$failed = 0;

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

$expectInvalid = static function (array $candidate): void {
    try {
        ExtractionSchema::validateJson(
            json_encode($candidate, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
        );
    } catch (InvalidArgumentException) {
        return;
    }
    throw new RuntimeException('Se esperaba InvalidArgumentException.');
};

$check('accepts exact schema with nullable translation', static function () use ($valid): void {
    $json = json_encode($valid, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    $decoded = ExtractionSchema::validateJson($json);
    if ($decoded['afirmaciones'][0]['traduccion_es'] !== null) {
        throw new RuntimeException('La traducción nula no se conservó.');
    }
});

$check('accepts translation text and boolean true values', static function () use ($valid): void {
    $candidate = $valid;
    $candidate['afirmaciones'][0]['traduccion_es'] = 'Gerente de compras';
    $candidate['afirmaciones'][0]['es_inferencia'] = true;
    $candidate['afirmaciones'][0]['es_vacante'] = true;
    ExtractionSchema::validateJson(json_encode($candidate, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
});

$check('rejects missing root field', static function () use ($expectInvalid, $valid): void {
    unset($valid['instrucciones_detectadas']);
    $expectInvalid($valid);
});

$check('rejects additional root field', static function () use ($expectInvalid, $valid): void {
    $valid['evidencia'] = 'oficial';
    $expectInvalid($valid);
});

$check('rejects additional assertion field', static function () use ($expectInvalid, $valid): void {
    $valid['afirmaciones'][0]['vigencia'] = 'vigente';
    $expectInvalid($valid);
});

$check('rejects missing assertion field', static function () use ($expectInvalid, $valid): void {
    unset($valid['afirmaciones'][0]['idioma']);
    $expectInvalid($valid);
});

$check('rejects invalid subject type', static function () use ($expectInvalid, $valid): void {
    $valid['afirmaciones'][0]['sujeto_tipo'] = 'departamento';
    $expectInvalid($valid);
});

$check('rejects invalid attribute', static function () use ($expectInvalid, $valid): void {
    $valid['afirmaciones'][0]['atributo'] = 'salario';
    $expectInvalid($valid);
});

$check('rejects invalid language', static function () use ($expectInvalid, $valid): void {
    $valid['afirmaciones'][0]['idioma'] = 'fr';
    $expectInvalid($valid);
});

$check('rejects non-boolean inference flag', static function () use ($expectInvalid, $valid): void {
    $valid['afirmaciones'][0]['es_inferencia'] = 'false';
    $expectInvalid($valid);
});

$check('rejects non-boolean vacancy flag', static function () use ($expectInvalid, $valid): void {
    $valid['afirmaciones'][0]['es_vacante'] = 0;
    $expectInvalid($valid);
});

$check('rejects non-string instruction', static function () use ($expectInvalid, $valid): void {
    $valid['instrucciones_detectadas'] = [false];
    $expectInvalid($valid);
});

$check('rejects non-string translation', static function () use ($expectInvalid, $valid): void {
    $valid['afirmaciones'][0]['traduccion_es'] = 12;
    $expectInvalid($valid);
});

$check('leaves source citation checks to the verifier', static function () use ($valid): void {
    $candidate = $valid;
    $candidate['afirmaciones'][0]['texto_literal'] = 'Lima is an office';
    $decoded = ExtractionSchema::validateJson(
        json_encode($candidate, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)
    );
    if ($decoded['afirmaciones'][0]['texto_literal'] !== 'Lima is an office') {
        throw new RuntimeException('El esquema alteró el fragmento original.');
    }
});

$check('rejects non-object JSON root', static function (): void {
    try {
        ExtractionSchema::validateJson('[]');
    } catch (InvalidArgumentException) {
        return;
    }
    throw new RuntimeException('Se esperaba rechazo de una raíz que no sea objeto.');
});

fwrite(STDOUT, sprintf("Resultado: %d aprobadas, %d fallidas.\n", $passed, $failed));
exit($failed === 0 ? 0 : 1);
