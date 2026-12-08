<?php
declare(strict_types=1);

require_once __DIR__ . '/ExtractionVerifier.php';

final class ExtractionMaterializer
{
    private const FAMILIES = [
        'Compras de bienes',
        'Contratos',
        'Usuario técnico (Mantenimiento / Planta)',
    ];

    private const LEVELS = [
        'Gerencia',
        'Jefatura / Superintendencia',
        'Profesional',
    ];

    public function plan(
        int $sourceId,
        bool $simulated,
        array $acceptedClaims,
        array $organizations
    ): array {
        if ($sourceId < 1) {
            throw new InvalidArgumentException('La materialización requiere una fuente registrada.');
        }

        $claims = [];
        foreach ($acceptedClaims as $claim) {
            $candidate = $this->decodeCandidate($claim['candidato_original'] ?? null);
            if ($candidate === null
                || !is_string($claim['estado_evidencia'] ?? null)
                || $claim['estado_evidencia'] === 'sugerido_por_preverix') {
                continue;
            }
            $claims[] = [
                'candidate' => $candidate,
                'state' => $claim['estado_evidencia'],
                'source_id' => $sourceId,
                'entity_row_id' => $claim['entity_row_id'] ?? null,
            ];
        }

        $cargoPlans = [];
        $cargoAliases = [];
        $cargoSubjectKeys = [];
        $personPlans = [];
        $organizationPlans = [];
        $assignments = [];
        $cargoAttributeClaims = [];
        $relationshipClaims = [];
        $relationshipLiterals = [];
        foreach ($claims as $claim) {
            $candidate = $claim['candidate'];
            if ($candidate['sujeto_tipo'] === 'persona'
                && $candidate['atributo'] === 'vinculo') {
                $relationshipLiterals[] = $candidate['texto_literal'];
            }
        }

        foreach ($claims as $claim) {
            $candidate = $claim['candidate'];
            if ($candidate['sujeto_tipo'] !== 'organizacion'
                || !$this->containsPhrase($candidate['texto_literal'], $candidate['sujeto'])
                || strlen($candidate['sujeto']) > 255) {
                continue;
            }
            $referencedByLink = false;
            foreach ($relationshipLiterals as $relationshipLiteral) {
                if ($this->containsPhrase($relationshipLiteral, $candidate['sujeto'])) {
                    $referencedByLink = true;
                    break;
                }
            }
            if (!$referencedByLink) {
                continue;
            }
            if ($this->hasMatchingOrganization($candidate['sujeto'], $organizations, $simulated)) {
                continue;
            }
            $key = hash('sha256', $sourceId . '|' . self::normalize($candidate['sujeto']));
            $organizationPlans[$key] = [
                'key' => $key,
                'source_id' => $sourceId,
                'es_simulada' => $simulated,
                'razon_social' => $candidate['sujeto'],
            ];
        }

        foreach ($claims as $claim) {
            $candidate = $claim['candidate'];
            $subject = $candidate['sujeto'];
            $literal = $candidate['texto_literal'];

            if ($candidate['sujeto_tipo'] === 'cargo'
                && in_array($candidate['atributo'], ['familia', 'nivel', 'sede', 'funcion'], true)) {
                $cargoAttributeClaims[] = $claim;
                continue;
            }

            if ($candidate['sujeto_tipo'] === 'cargo'
                && $candidate['atributo'] === 'titulo'
                && !$candidate['es_inferencia']
                && $this->containsPhrase($literal, $candidate['valor'])
                && strlen($candidate['valor']) <= 500
                && strlen($candidate['idioma']) <= 50
                && ($candidate['traduccion_es'] === null || strlen($candidate['traduccion_es']) <= 500)) {
                $key = $this->cargoKey($sourceId, $candidate['valor'], $candidate['idioma']);
                if (!isset($cargoPlans[$key])) {
                    $cargoPlans[$key] = [
                        'key' => $key,
                        'source_id' => $sourceId,
                        'es_simulado' => $simulated,
                        'codigo_demo' => $simulated
                            ? $this->demoCargoCode($sourceId, $candidate['valor'], $candidate['idioma'])
                            : null,
                        'titulo_original' => $candidate['valor'],
                        'idioma' => $candidate['idioma'],
                        'titulo_traduccion' => $candidate['traduccion_es'],
                        'familia' => null,
                        'nivel' => null,
                        'es_vacante' => $candidate['es_vacante'],
                    ];
                } elseif ($candidate['es_vacante']) {
                    $cargoPlans[$key]['es_vacante'] = true;
                }
                $this->addAlias($cargoAliases, $subject, $key);
                $this->addAlias($cargoAliases, $candidate['valor'], $key);
                $this->addAlias($cargoSubjectKeys, $subject, $key);
                $assignments[] = $this->assignment($claim, 'cargo', $key);
                continue;
            }

            if ($candidate['sujeto_tipo'] === 'persona'
                && $this->containsPhrase($literal, $subject)
                && strlen($subject) <= 255) {
                if ($candidate['atributo'] === 'vinculo') {
                    $relationshipClaims[] = $claim;
                    continue;
                }
                $personId = $this->personId($sourceId, $subject, $simulated);
                $personPlans[$personId] = [
                    'id' => $personId,
                    'source_id' => $sourceId,
                    'es_simulada' => $simulated,
                    'nombre_ficticio' => $simulated ? $subject : null,
                    'nombre_publicado' => $simulated ? null : $subject,
                ];
                $assignments[] = $this->assignment($claim, 'persona', $personId);
                continue;
            }

        }

        foreach ($cargoAttributeClaims as $claim) {
            $candidate = $claim['candidate'];
            if ($candidate['es_inferencia']
                || !$this->containsPhrase($candidate['texto_literal'], $candidate['valor'])) {
                continue;
            }
            $alias = self::normalize($candidate['sujeto']);
            $keys = array_values(array_unique($cargoSubjectKeys[$alias] ?? []));
            if ($keys === []) {
                $keys = array_values(array_unique($cargoAliases[$alias] ?? []));
            }
            if (count($keys) === 1) {
                $key = $keys[0];
                if ($candidate['atributo'] === 'familia' || $candidate['atributo'] === 'nivel') {
                    $allowed = $candidate['atributo'] === 'familia' ? self::FAMILIES : self::LEVELS;
                    if (!in_array($candidate['valor'], $allowed, true)) {
                        continue;
                    }
                    $field = $candidate['atributo'];
                    $cargoPlans[$key][$field] = $candidate['valor'];
                }
                $assignments[] = $this->assignment($claim, 'cargo', $key);
            }
        }

        $links = [];
        foreach ($relationshipClaims as $claim) {
            $candidate = $claim['candidate'];
            if ($candidate['es_inferencia']
                || $candidate['es_vacante']
                || !$this->containsPhrase($candidate['texto_literal'], $candidate['sujeto'])
                || !$this->containsPhrase($candidate['texto_literal'], $candidate['valor'])
                || strlen($candidate['valor']) > 255) {
                continue;
            }

            $personId = $this->personId($sourceId, $candidate['sujeto'], $simulated);
            if (!isset($personPlans[$personId])) {
                $personPlans[$personId] = [
                    'id' => $personId,
                    'source_id' => $sourceId,
                    'es_simulada' => $simulated,
                    'nombre_ficticio' => $simulated ? $candidate['sujeto'] : null,
                    'nombre_publicado' => $simulated ? null : $candidate['sujeto'],
                ];
            }
            $assignments[] = $this->assignment($claim, 'persona', $personId);

            $organizationId = $this->matchingOrganization(
                $candidate['texto_literal'],
                $organizations,
                $organizationPlans,
                $simulated
            );
            if ($organizationId === null) {
                if (!$simulated
                    || $this->hasNamedOrganization(
                        $candidate['texto_literal'],
                        $organizations,
                        $organizationPlans
                    )) {
                    continue;
                }
                $contextKey = hash('sha256', 'demo-context-organization|' . $sourceId);
                if (!isset($organizationPlans[$contextKey])) {
                    $organizationPlans[$contextKey] = [
                        'key' => $contextKey,
                        'source_id' => $sourceId,
                        'es_simulada' => true,
                        'razon_social' => 'DEMO-ORGANIZACION-CONTEXTUAL-' . $sourceId,
                    ];
                }
                $organizationId = ['id' => null, 'key' => $contextKey];
            }

            $cargoKey = null;
            $titleKeys = array_values(array_unique(
                $cargoAliases[self::normalize($candidate['valor'])] ?? []
            ));
            if (count($titleKeys) === 1) {
                $possibleCargo = $cargoPlans[$titleKeys[0]];
                if ($possibleCargo['es_vacante']) {
                    continue;
                }
                $cargoKey = $titleKeys[0];
            } elseif (count($titleKeys) > 1) {
                continue;
            }

            $organizationIdentity = $organizationId['id'] ?? $organizationId['key'];
            $key = hash('sha256', implode('|', [
                $organizationIdentity,
                $personId,
                $cargoKey ?? '',
                self::normalize($candidate['valor']),
            ]));
            $links[$key] = [
                'key' => $key,
                'source_id' => $sourceId,
                'organizacion_id' => $organizationId['id'],
                'organizacion_key' => $organizationId['key'],
                'persona_id' => $personId,
                'cargo_key' => $cargoKey,
                'rol' => $candidate['valor'],
                'fecha_inicio' => null,
                'fecha_fin' => null,
            ];
        }

        return [
            'cargos' => array_values($cargoPlans),
            'personas' => array_values($personPlans),
            'organizaciones' => array_values($organizationPlans),
            'vinculos' => array_values($links),
            'entity_assignments' => $assignments,
        ];
    }

    private function decodeCandidate(mixed $json): ?array
    {
        if (!is_string($json)) {
            return null;
        }
        try {
            $candidate = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }
        if (!is_array($candidate)
            || !isset(
                $candidate['sujeto_tipo'],
                $candidate['sujeto'],
                $candidate['atributo'],
                $candidate['valor'],
                $candidate['texto_literal'],
                $candidate['idioma']
            )
            || !array_key_exists('traduccion_es', $candidate)
            || !array_key_exists('es_inferencia', $candidate)
            || !array_key_exists('es_vacante', $candidate)
            || !is_string($candidate['sujeto_tipo'])
            || !is_string($candidate['sujeto'])
            || !is_string($candidate['atributo'])
            || !is_string($candidate['valor'])
            || !is_string($candidate['texto_literal'])
            || !is_string($candidate['idioma'])
            || ($candidate['traduccion_es'] !== null && !is_string($candidate['traduccion_es']))
            || !is_bool($candidate['es_inferencia'])
            || !is_bool($candidate['es_vacante'])) {
            return null;
        }
        return $candidate;
    }

    private function matchingOrganization(
        string $literal,
        array $organizations,
        array $organizationPlans,
        bool $simulated
    ): ?array {
        $matches = [];
        foreach ($organizations as $organization) {
            if ((bool) $organization['es_simulada'] !== $simulated) {
                continue;
            }
            foreach ([
                $organization['razon_social'] ?? null,
                $organization['nombre_comercial'] ?? null,
                $organization['alias_espanol'] ?? null,
                $organization['alias_ingles'] ?? null,
            ] as $name) {
                if (is_string($name) && $name !== '' && $this->containsPhrase($literal, $name)) {
                    $matches['id:' . (int) $organization['id']] = [
                        'id' => (int) $organization['id'],
                        'key' => null,
                    ];
                    break;
                }
            }
        }
        foreach ($organizationPlans as $key => $organization) {
            if ($organization['es_simulada'] === $simulated
                && $this->containsPhrase($literal, $organization['razon_social'])) {
                $matches['key:' . $key] = [
                    'id' => null,
                    'key' => $key,
                ];
            }
        }
        return count($matches) === 1 ? reset($matches) : null;
    }

    private function hasMatchingOrganization(string $literal, array $organizations, bool $simulated): bool
    {
        foreach ($organizations as $organization) {
            if ((bool) $organization['es_simulada'] !== $simulated) {
                continue;
            }
            foreach ([
                $organization['razon_social'] ?? null,
                $organization['nombre_comercial'] ?? null,
                $organization['alias_espanol'] ?? null,
                $organization['alias_ingles'] ?? null,
            ] as $name) {
                if (is_string($name) && $name !== '' && $this->containsPhrase($literal, $name)) {
                    return true;
                }
            }
        }
        return false;
    }

    private function hasNamedOrganization(string $literal, array $organizations, array $organizationPlans): bool
    {
        foreach ($organizations as $organization) {
            foreach ([
                $organization['razon_social'] ?? null,
                $organization['nombre_comercial'] ?? null,
                $organization['alias_espanol'] ?? null,
                $organization['alias_ingles'] ?? null,
            ] as $name) {
                if (is_string($name) && $name !== '' && $this->containsPhrase($literal, $name)) {
                    return true;
                }
            }
        }
        foreach ($organizationPlans as $organization) {
            if ($this->containsPhrase($literal, $organization['razon_social'])) {
                return true;
            }
        }
        return false;
    }

    private function containsPhrase(string $text, string $phrase): bool
    {
        $text = self::normalize($text);
        $phrase = self::normalize($phrase);
        if ($text === '' || $phrase === '') {
            return false;
        }
        $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($phrase, '/') . '(?![\p{L}\p{N}])/iu';
        return preg_match($pattern, $text) === 1;
    }

    private static function normalize(string $text): string
    {
        return mb_strtolower(ExtractionVerifier::normalizeWhitespace($text), 'UTF-8');
    }

    private function personId(int $sourceId, string $name, bool $simulated): string
    {
        $prefix = $simulated ? 'DEMO-PERSONA-' : 'PUB-';
        return $prefix . strtoupper(substr(hash('sha256', $sourceId . '|' . self::normalize($name)), 0, 24));
    }

    private function demoCargoCode(int $sourceId, string $title, string $language): string
    {
        return 'DEMO-CARGO-' . strtoupper(substr(
            hash('sha256', $sourceId . '|' . self::normalize($title) . '|' . $language),
            0,
            24
        ));
    }

    private function cargoKey(int $sourceId, string $title, string $language): string
    {
        return hash('sha256', $sourceId . '|' . self::normalize($title) . '|' . $language);
    }

    private function addAlias(array &$aliases, string $alias, string $key): void
    {
        $normalized = self::normalize($alias);
        if ($normalized !== '') {
            $aliases[$normalized][] = $key;
        }
    }

    private function assignment(array $claim, string $type, string $key): array
    {
        return [
            'entity_row_id' => $claim['entity_row_id'] ?? null,
            'entity_type' => $type,
            'entity_key' => $key,
        ];
    }
}
