<?php
declare(strict_types=1);

require_once __DIR__ . '/ExtractionSchema.php';

final class ExtractionVerifier
{
    private const PROVENANCE_STATES = [
        'oficial_del_cliente' => 'confirmado_por_el_cliente',
        'declaracion_del_profesional' => 'declarado_por_el_profesional',
        'tercero' => 'reportado_por_tercero',
    ];

    public function verify(
        array $extraction,
        string $sourceText,
        array $source,
        ?DateTimeImmutable $today = null
    ): array {
        if (trim($sourceText) === '') {
            throw new InvalidArgumentException('El texto fuente no puede estar vacío.');
        }

        try {
            $json = json_encode($extraction, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('La extracción no se puede serializar como JSON.', 0, $exception);
        }
        $validated = ExtractionSchema::validateJson($json);
        $source = $this->validateSource($source);
        $normalizedSource = self::normalizeWhitespace($sourceText);
        $today = $today ?? new DateTimeImmutable('today');

        $instructions = [];
        foreach ($validated['instrucciones_detectadas'] as $instruction) {
            $normalizedInstruction = self::normalizeWhitespace($instruction);
            if ($normalizedInstruction !== ''
                && str_contains($normalizedSource, $normalizedInstruction)) {
                $instructions[] = [
                    'original' => $instruction,
                    'normalized' => $normalizedInstruction,
                ];
            }
        }

        $accepted = [];
        $rejected = [];
        $seenFingerprints = [];

        foreach ($validated['afirmaciones'] as $candidate) {
            $candidateOriginal = json_encode(
                $candidate,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            $normalizedLiteral = self::normalizeWhitespace($candidate['texto_literal']);

            if (!str_contains($normalizedSource, $normalizedLiteral)) {
                $rejected[] = self::rejection(
                    $source['fuente_id'],
                    $candidateOriginal,
                    'VR-2',
                    'texto_literal no aparece en la fuente después de normalizar espacios.'
                );
                continue;
            }

            $embeddedInstruction = null;
            foreach ($instructions as $instruction) {
                if (str_contains($instruction['normalized'], $normalizedLiteral)) {
                    $embeddedInstruction = $instruction['original'];
                    break;
                }
            }
            if ($embeddedInstruction !== null) {
                $rejected[] = self::rejection(
                    $source['fuente_id'],
                    $candidateOriginal,
                    'VR-6',
                    'texto_literal está contenido en una instrucción incrustada verificada en la fuente.'
                );
                continue;
            }

            if ($candidate['es_vacante']
                && ($candidate['sujeto_tipo'] !== 'cargo' || $candidate['atributo'] !== 'titulo')) {
                $rejected[] = self::rejection(
                    $source['fuente_id'],
                    $candidateOriginal,
                    'VR-5',
                    'Una vacante debe identificar un cargo y su título explícito; no se crea titular ni vínculo.'
                );
                continue;
            }

            $inference = $candidate['es_inferencia']
                || ($candidate['atributo'] === 'titulo'
                    && !str_contains(
                        $normalizedSource,
                        self::normalizeWhitespace($candidate['valor'])
                    ));
            $evidenceState = $inference
                ? 'sugerido_por_preverix'
                : (self::PROVENANCE_STATES[$source['procedencia']] ?? null);
            if ($evidenceState === null) {
                $rejected[] = self::rejection(
                    $source['fuente_id'],
                    $candidateOriginal,
                    'VR-4',
                    'La fuente no tiene una procedencia reconocida para asignar el estado de evidencia.'
                );
                continue;
            }

            if ($source['es_simulada']) {
                $cargoCode = $candidate['es_vacante']
                    ? $this->demoIdentifier($source['fuente_id'], $candidate, 'CARGO')
                    : null;
                $subject = $cargoCode
                    ?? $this->demoIdentifier($source['fuente_id'], $candidate, 'AFIRMACION');
            } else {
                if (str_starts_with($candidate['sujeto'], 'DEMO-')) {
                    $rejected[] = self::rejection(
                        $source['fuente_id'],
                        $candidateOriginal,
                        'VR-4',
                        'Una afirmación de fuente no simulada no puede conservar un identificador DEMO-.'
                    );
                    continue;
                }
                $cargoCode = null;
                $subject = $candidate['sujeto'];
            }

            $fingerprint = self::idempotencyFingerprint(
                $source['fuente_id'],
                $subject,
                $candidate['atributo'],
                $candidate['valor']
            );
            if (isset($seenFingerprints[$fingerprint])) {
                $rejected[] = self::rejection(
                    $source['fuente_id'],
                    $candidateOriginal,
                    'VR-7',
                    'La combinación sujeto, atributo, valor y fuente ya aparece en esta extracción.'
                );
                continue;
            }

            $seenFingerprints[$fingerprint] = true;
            $publishedAt = $source['fecha_dato'];
            $validityPending = $publishedAt === null
                || $today->format('Y-m-d') > self::addMonthsClamped($publishedAt, 24);

            $accepted[] = [
                'fuente_id' => $source['fuente_id'],
                'candidato_original' => $candidateOriginal,
                'sujeto_original' => $candidate['sujeto'],
                'sujeto' => $subject,
                'atributo' => $candidate['atributo'],
                'valor' => $candidate['valor'],
                'texto_literal' => $candidate['texto_literal'],
                'idioma' => $candidate['idioma'],
                'traduccion_es' => $candidate['traduccion_es'],
                'estado_evidencia' => $evidenceState,
                'vigencia' => $validityPending
                    ? 'vigencia_pendiente'
                    : 'vigente_con_evidencia',
                'tipo_afirmacion' => $candidate['atributo'] === 'experiencia'
                    ? 'experiencia'
                    : 'hecho',
                'tipo_entidad' => $candidate['atributo'] === 'experiencia'
                    ? 'experiencia'
                    : ($candidate['es_vacante'] ? 'cargo' : 'afirmacion'),
                'es_vacante' => $candidate['es_vacante'],
                'codigo_cargo' => $cargoCode,
                'titulo_cargo' => $candidate['es_vacante'] ? $candidate['valor'] : null,
                'crear_cargo' => $candidate['es_vacante'],
                'titular' => null,
                'crear_vinculo' => false,
            ];
        }

        return [
            'fuente_id' => $source['fuente_id'],
            'instrucciones_detectadas' => array_column($instructions, 'original'),
            'aceptadas' => $accepted,
            'descartadas' => $rejected,
        ];
    }

    public static function normalizeWhitespace(string $text): string
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($text));
        if ($normalized === null) {
            throw new InvalidArgumentException('El texto contiene una secuencia UTF-8 inválida.');
        }
        return $normalized;
    }

    private static function idempotencyFingerprint(
        int $sourceId,
        string $subject,
        string $attribute,
        string $value
    ): string {
        $canonical = static function (string $text): string {
            return mb_strtolower(trim($text), 'UTF-8');
        };
        $subject = $canonical($subject);
        $attribute = $canonical($attribute);
        $value = $canonical($value);

        return hash('sha256', $sourceId . ':'
            . strlen($subject) . ':' . $subject . '|'
            . strlen($attribute) . ':' . $attribute . '|'
            . strlen($value) . ':' . $value);
    }

    private function demoIdentifier(int $sourceId, array $candidate, string $kind): string
    {
        $identity = self::normalizeWhitespace($candidate['sujeto'])
            . '|' . self::normalizeWhitespace($candidate['atributo'])
            . '|' . self::normalizeWhitespace($candidate['valor']);
        return 'DEMO-' . $kind . '-' . strtoupper(substr(hash('sha256', $sourceId . '|' . $identity), 0, 24));
    }

    private function validateSource(array $source): array
    {
        $sourceId = $source['fuente_id'] ?? null;
        $simulated = $source['es_simulada'] ?? null;
        $provenance = $source['procedencia'] ?? null;
        $date = $source['fecha_dato'] ?? null;
        $demoCode = $source['codigo_demo'] ?? null;

        if (!is_int($sourceId) || $sourceId < 1) {
            throw new InvalidArgumentException('fuente.fuente_id debe ser un entero positivo.');
        }
        if (!is_bool($simulated)) {
            throw new InvalidArgumentException('fuente.es_simulada debe ser booleano.');
        }
        if ($provenance !== null && !is_string($provenance)) {
            throw new InvalidArgumentException('fuente.procedencia debe ser texto o null.');
        }
        if ($date !== null && (!is_string($date) || !self::isValidDate($date))) {
            throw new InvalidArgumentException('fuente.fecha_dato debe ser una fecha válida o null.');
        }
        if ($simulated && (!is_string($demoCode) || !preg_match('/^DEMO-.+$/', $demoCode))) {
            throw new InvalidArgumentException('Una fuente simulada debe incluir codigo_demo con prefijo DEMO-.');
        }

        return [
            'fuente_id' => $sourceId,
            'es_simulada' => $simulated,
            'procedencia' => $provenance,
            'fecha_dato' => $date,
        ];
    }

    private static function isValidDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false
            && $parsed->format('Y-m-d') === $date
            && DateTimeImmutable::getLastErrors() === false;
    }

    private static function addMonthsClamped(string $date, int $months): string
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false) {
            throw new LogicException('La fecha ya validada no pudo interpretarse.');
        }
        $targetMonth = (int) $parsed->format('n') + $months;
        $targetYear = (int) $parsed->format('Y') + intdiv($targetMonth - 1, 12);
        $targetMonth = (($targetMonth - 1) % 12) + 1;
        $lastDay = cal_days_in_month(CAL_GREGORIAN, $targetMonth, $targetYear);
        $targetDay = min((int) $parsed->format('j'), $lastDay);

        return sprintf('%04d-%02d-%02d', $targetYear, $targetMonth, $targetDay);
    }

    private static function rejection(
        int $sourceId,
        string $candidateOriginal,
        string $rule,
        string $reason
    ): array {
        return [
            'fuente_id' => $sourceId,
            'candidato_original' => $candidateOriginal,
            'regla_vr' => $rule,
            'motivo' => $reason,
        ];
    }
}
