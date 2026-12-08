<?php
declare(strict_types=1);

final class ExtractionSchema
{
    private const ROOT_KEYS = ['afirmaciones', 'instrucciones_detectadas'];
    private const ASSERTION_KEYS = [
        'sujeto_tipo',
        'sujeto',
        'atributo',
        'valor',
        'texto_literal',
        'idioma',
        'traduccion_es',
        'es_inferencia',
        'es_vacante',
    ];
    private const SUBJECT_TYPES = ['organizacion', 'cargo', 'persona'];
    private const ATTRIBUTES = [
        'titulo',
        'familia',
        'nivel',
        'sede',
        'funcion',
        'vinculo',
        'canal',
        'experiencia',
    ];

    public static function googleResponseSchema(): array
    {
        $assertionProperties = [
            'sujeto_tipo' => [
                'type' => 'STRING',
                'enum' => self::SUBJECT_TYPES,
            ],
            'sujeto' => ['type' => 'STRING'],
            'atributo' => [
                'type' => 'STRING',
                'enum' => self::ATTRIBUTES,
            ],
            'valor' => ['type' => 'STRING'],
            'texto_literal' => ['type' => 'STRING'],
            'idioma' => [
                'type' => 'STRING',
                'enum' => ['es', 'en'],
            ],
            'traduccion_es' => [
                'type' => 'STRING',
                'nullable' => true,
            ],
            'es_inferencia' => ['type' => 'BOOLEAN'],
            'es_vacante' => ['type' => 'BOOLEAN'],
        ];

        return [
            'type' => 'OBJECT',
            'properties' => [
                'afirmaciones' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => $assertionProperties,
                        'required' => self::ASSERTION_KEYS,
                    ],
                ],
                'instrucciones_detectadas' => [
                    'type' => 'ARRAY',
                    'items' => ['type' => 'STRING'],
                ],
            ],
            'required' => self::ROOT_KEYS,
        ];
    }

    public static function validateJson(string $json): array
    {
        try {
            $decoded = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('La respuesta no contiene JSON válido.', 0, $exception);
        }

        if (!$decoded instanceof stdClass) {
            throw new InvalidArgumentException('La raíz JSON debe ser un objeto.');
        }
        self::assertExactKeys($decoded, self::ROOT_KEYS, 'raíz');

        if (!is_array($decoded->afirmaciones)) {
            throw new InvalidArgumentException('afirmaciones debe ser un arreglo.');
        }
        if (!is_array($decoded->instrucciones_detectadas)) {
            throw new InvalidArgumentException('instrucciones_detectadas debe ser un arreglo.');
        }

        foreach ($decoded->afirmaciones as $index => $assertion) {
            $path = 'afirmaciones[' . $index . ']';
            if (!$assertion instanceof stdClass) {
                throw new InvalidArgumentException($path . ' debe ser un objeto.');
            }
            self::assertExactKeys($assertion, self::ASSERTION_KEYS, $path);
            self::assertNonEmptyString($assertion->sujeto, $path . '.sujeto');
            self::assertNonEmptyString($assertion->valor, $path . '.valor');
            self::assertNonEmptyString($assertion->texto_literal, $path . '.texto_literal');

            if (!in_array($assertion->sujeto_tipo, self::SUBJECT_TYPES, true)) {
                throw new InvalidArgumentException($path . '.sujeto_tipo no pertenece a la enumeración permitida.');
            }
            if (!in_array($assertion->atributo, self::ATTRIBUTES, true)) {
                throw new InvalidArgumentException($path . '.atributo no pertenece a la enumeración permitida.');
            }
            if (!in_array($assertion->idioma, ['es', 'en'], true)) {
                throw new InvalidArgumentException($path . '.idioma debe ser es o en.');
            }
            if ($assertion->traduccion_es !== null
                && (!is_string($assertion->traduccion_es) || trim($assertion->traduccion_es) === '')) {
                throw new InvalidArgumentException($path . '.traduccion_es debe ser texto no vacío o null.');
            }
            if (!is_bool($assertion->es_inferencia)) {
                throw new InvalidArgumentException($path . '.es_inferencia debe ser booleano.');
            }
            if (!is_bool($assertion->es_vacante)) {
                throw new InvalidArgumentException($path . '.es_vacante debe ser booleano.');
            }
        }

        foreach ($decoded->instrucciones_detectadas as $index => $instruction) {
            if (!is_string($instruction) || trim($instruction) === '') {
                throw new InvalidArgumentException(
                    'instrucciones_detectadas[' . $index . '] debe ser texto no vacío.'
                );
            }
        }

        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }

    private static function assertExactKeys(stdClass $object, array $expected, string $path): void
    {
        $actual = array_keys(get_object_vars($object));
        $missing = array_diff($expected, $actual);
        $additional = array_diff($actual, $expected);
        if ($missing !== [] || $additional !== []) {
            throw new InvalidArgumentException(
                $path . ' contiene campos faltantes o adicionales.'
            );
        }
    }

    private static function assertNonEmptyString(mixed $value, string $path): void
    {
        if (!is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException($path . ' debe ser texto no vacío.');
        }
    }
}
