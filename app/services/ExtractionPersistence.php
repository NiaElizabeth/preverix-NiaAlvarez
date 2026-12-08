<?php
declare(strict_types=1);

require_once __DIR__ . '/ExtractionMaterializer.php';

final class ExtractionPersistence
{
    private ExtractionMaterializer $materializer;

    public function __construct(?ExtractionMaterializer $materializer = null)
    {
        $this->materializer = $materializer ?? new ExtractionMaterializer();
    }

    public function persist(PDO $pdo, int $sourceId, array $verification): array
    {
        if ($sourceId < 1 || ($verification['fuente_id'] ?? null) !== $sourceId) {
            throw new InvalidArgumentException('La verificación debe corresponder a una fuente registrada.');
        }
        foreach (['aceptadas', 'descartadas', 'instrucciones_detectadas'] as $key) {
            if (!isset($verification[$key]) || !is_array($verification[$key])) {
                throw new InvalidArgumentException('El resultado del verificador está incompleto.');
            }
        }

        $pdo->beginTransaction();
        try {
            $source = $this->lockSource($pdo, $sourceId);
            $runId = $this->createRun($pdo, $source);
            $this->persistInstructions($pdo, $runId, $sourceId, $verification['instrucciones_detectadas']);

            $recoveryClaims = $this->loadAcceptedClaims($pdo, $source);
            $accepted = [];
            $newClaims = [];
            $rejected = $verification['descartadas'];

            foreach ($verification['aceptadas'] as $claim) {
                $this->assertAcceptedClaim($claim, $sourceId);
                $fingerprint = self::idempotencyFingerprint(
                    $sourceId,
                    $claim['sujeto'],
                    $claim['atributo'],
                    $claim['valor']
                );
                if ($this->findExistingAssertion($pdo, $fingerprint) !== null) {
                    $rejected[] = [
                        'fuente_id' => $sourceId,
                        'candidato_original' => $claim['candidato_original'],
                        'regla_vr' => 'VR-7',
                        'motivo' => 'La combinación sujeto, atributo, valor y fuente ya está registrada.',
                    ];
                    continue;
                }

                $pdo->exec('SAVEPOINT accepted_claim');
                try {
                    $assertionId = $this->insertAssertion($pdo, $runId, $source, $claim);
                    $entityRowId = $this->insertEntityCandidate($pdo, $runId, $claim);
                    $claim['entity_row_id'] = $entityRowId;
                    $claim['assertion_id'] = $assertionId;
                    $accepted[] = $claim;
                    $newClaims[] = $claim;
                    $pdo->exec('RELEASE SAVEPOINT accepted_claim');
                } catch (PDOException $exception) {
                    $pdo->exec('ROLLBACK TO SAVEPOINT accepted_claim');
                    $pdo->exec('RELEASE SAVEPOINT accepted_claim');
                    if (!$this->isDuplicateKey($exception)) {
                        throw $exception;
                    }
                    $rejected[] = [
                        'fuente_id' => $sourceId,
                        'candidato_original' => $claim['candidato_original'],
                        'regla_vr' => 'VR-7',
                        'motivo' => 'La combinación sujeto, atributo, valor y fuente ya está registrada.',
                    ];
                }
            }

            $materialized = $this->materializeClaims(
                $pdo,
                $source,
                array_merge($recoveryClaims, $newClaims)
            );
            $recovery = [
                'afirmaciones_revisadas' => count($recoveryClaims),
                'entidades' => $materialized['counts'],
            ];
            $this->persistDiscarded($pdo, $runId, $sourceId, $rejected);
            $statement = $pdo->prepare(
                "UPDATE extraccion_corrida
                 SET estado = 'completada', completada_en = CURRENT_TIMESTAMP
                 WHERE id = :run_id"
            );
            $statement->execute(['run_id' => $runId]);
            $pdo->commit();

            $cargoIds = $materialized['assignments'];
            $acceptedItems = [];
            foreach ($accepted as $claim) {
                $candidate = json_decode(
                    $claim['candidato_original'],
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );
                $candidate['sujeto_original'] = $claim['sujeto_original'];
                $candidate['sujeto'] = $claim['sujeto'];
                $candidate['estado_evidencia'] = $claim['estado_evidencia'];
                $candidate['vigencia'] = $claim['vigencia'];
                $acceptedItems[] = [
                    'candidato' => $candidate,
                    'cargo_id' => $cargoIds[$claim['entity_row_id']]['cargo_id'] ?? null,
                ];
            }

            return [
                'corrida_id' => $runId,
                'aceptadas' => $acceptedItems,
                'descartadas' => $rejected,
                'recuperacion' => $recovery,
                'materializacion' => $materialized['counts'],
            ];
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function recoverAcceptedEntities(PDO $pdo, int $sourceId): array
    {
        if ($sourceId < 1) {
            throw new InvalidArgumentException('Selecciona una fuente registrada.');
        }
        $pdo->beginTransaction();
        try {
            $source = $this->lockSource($pdo, $sourceId);
            $result = $this->recoverInTransaction($pdo, $source);
            $pdo->commit();
            return $result;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function lockSource(PDO $pdo, int $sourceId): array
    {
        $statement = $pdo->prepare(
            'SELECT id, es_simulada, procedencia, fecha_dato
             FROM fuente WHERE id = :source_id FOR UPDATE'
        );
        $statement->execute(['source_id' => $sourceId]);
        $source = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($source) || !is_string($source['procedencia'])) {
            throw new RuntimeException('La fuente no existe o no tiene procedencia clasificada.');
        }
        $source['id'] = (int) $source['id'];
        $source['es_simulada'] = (bool) $source['es_simulada'];
        return $source;
    }

    private function createRun(PDO $pdo, array $source): int
    {
        $statement = $pdo->prepare(
            "INSERT INTO extraccion_corrida (fuente_id, extractor_version)
             VALUES (:source_id, 'extractor_v4')"
        );
        $statement->execute(['source_id' => $source['id']]);
        return (int) $pdo->lastInsertId();
    }

    private function insertAssertion(PDO $pdo, int $runId, array $source, array $claim): int
    {
        $statement = $pdo->prepare(
            'INSERT INTO afirmacion (
                fuente_id, sujeto, atributo, valor, texto_literal,
                estado_evidencia, vigencia, tipo_afirmacion, extraccion_corrida_id
             ) VALUES (
                :source_id, :subject, :attribute, :value, :literal,
                :evidence_state, :validity, :assertion_type, :run_id
             )'
        );
        $statement->execute([
            'source_id' => $source['id'],
            'subject' => $claim['sujeto'],
            'attribute' => $claim['atributo'],
            'value' => $claim['valor'],
            'literal' => $claim['texto_literal'],
            'evidence_state' => $claim['estado_evidencia'],
            'validity' => $claim['vigencia'],
            'assertion_type' => $claim['tipo_afirmacion'],
            'run_id' => $runId,
        ]);
        return (int) $pdo->lastInsertId();
    }

    private function insertEntityCandidate(PDO $pdo, int $runId, array $claim): int
    {
        $candidate = json_decode($claim['candidato_original'], true, 512, JSON_THROW_ON_ERROR);
        $type = $this->entityType($candidate);
        $statement = $pdo->prepare(
            'INSERT INTO extraccion_entidad (
                extraccion_corrida_id, tipo_entidad, candidato_original, es_vacante
             ) VALUES (:run_id, :entity_type, :candidate, :is_vacant)'
        );
        $statement->execute([
            'run_id' => $runId,
            'entity_type' => $type,
            'candidate' => $claim['candidato_original'],
            'is_vacant' => (bool) $candidate['es_vacante'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    private function persistInstructions(PDO $pdo, int $runId, int $sourceId, array $instructions): void
    {
        $statement = $pdo->prepare(
            'INSERT INTO instruccion_incrustada (
                extraccion_corrida_id, fuente_id, texto_detectado, metodo_deteccion
             ) VALUES (:run_id, :source_id, :text, :method)'
        );
        foreach ($instructions as $instruction) {
            if (!is_string($instruction)) {
                throw new InvalidArgumentException('Una instrucción verificada tiene un formato inválido.');
            }
            $statement->execute([
                'run_id' => $runId,
                'source_id' => $sourceId,
                'text' => $instruction,
                'method' => 'literal_normalizado',
            ]);
        }
    }

    private function persistDiscarded(PDO $pdo, int $runId, int $sourceId, array $discarded): void
    {
        $statement = $pdo->prepare(
            'INSERT INTO extraccion_descarte (
                extraccion_corrida_id, fuente_id, candidato_original, regla_vr, motivo
             ) VALUES (:run_id, :source_id, :candidate, :rule, :reason)'
        );
        foreach ($discarded as $discard) {
            if (!is_array($discard)
                || !is_string($discard['candidato_original'] ?? null)
                || !is_string($discard['regla_vr'] ?? null)
                || !is_string($discard['motivo'] ?? null)) {
                throw new InvalidArgumentException('Un descarte verificado tiene un formato inválido.');
            }
            $statement->execute([
                'run_id' => $runId,
                'source_id' => $sourceId,
                'candidate' => $discard['candidato_original'],
                'rule' => $discard['regla_vr'],
                'reason' => $discard['motivo'],
            ]);
        }
    }

    private function recoverInTransaction(PDO $pdo, array $source): array
    {
        $claims = $this->loadAcceptedClaims($pdo, $source);
        $materialized = $this->materializeClaims($pdo, $source, $claims);
        return [
            'afirmaciones_revisadas' => count($claims),
            'entidades' => $materialized['counts'],
        ];
    }

    private function loadAcceptedClaims(PDO $pdo, array $source): array
    {
        $entitiesStatement = $pdo->prepare(
            "SELECT ee.id, ee.extraccion_corrida_id, ee.tipo_entidad,
                    ee.candidato_original, ee.identificador
             FROM extraccion_entidad AS ee
             JOIN extraccion_corrida AS ec ON ec.id = ee.extraccion_corrida_id
             WHERE ec.fuente_id = :source_id
             ORDER BY ee.id
             FOR UPDATE"
        );
        $entitiesStatement->execute(['source_id' => $source['id']]);
        $entities = $entitiesStatement->fetchAll(PDO::FETCH_ASSOC);

        $assertionsStatement = $pdo->prepare(
            "SELECT a.id AS afirmacion_id, a.extraccion_corrida_id,
                    av.sujeto, av.atributo, av.valor, av.texto_literal,
                    av.estado_evidencia, av.vigencia
             FROM afirmacion AS a
             JOIN afirmacion_version AS av
               ON av.afirmacion_id = a.id AND av.estado_version = 'vigente'
             WHERE a.fuente_id = :source_id
               AND a.extraccion_corrida_id IS NOT NULL
             ORDER BY a.id"
        );
        $assertionsStatement->execute(['source_id' => $source['id']]);
        $assertions = $assertionsStatement->fetchAll(PDO::FETCH_ASSOC);

        $claims = [];
        foreach ($entities as $entity) {
            if (!in_array($entity['tipo_entidad'], ['organizacion', 'cargo', 'persona', 'vinculo', 'afirmacion', 'experiencia'], true)) {
                continue;
            }
            $candidate = json_decode($entity['candidato_original'], true);
            if (!is_array($candidate)) {
                continue;
            }
            $expectedSubject = $this->assertionSubject($source, $candidate);
            foreach ($assertions as $assertion) {
                if ((int) $assertion['extraccion_corrida_id'] !== (int) $entity['extraccion_corrida_id']
                    || $assertion['sujeto'] !== $expectedSubject
                    || $assertion['atributo'] !== ($candidate['atributo'] ?? null)
                    || $assertion['valor'] !== ($candidate['valor'] ?? null)
                    || $assertion['texto_literal'] !== ($candidate['texto_literal'] ?? null)) {
                    continue;
                }
                $claims[] = [
                    'candidato_original' => $entity['candidato_original'],
                    'estado_evidencia' => $assertion['estado_evidencia'],
                    'vigencia' => $assertion['vigencia'],
                    'entity_row_id' => (int) $entity['id'],
                    'assertion_id' => (int) $assertion['afirmacion_id'],
                ];
                break;
            }
        }

        return $claims;
    }

    private function materializeClaims(PDO $pdo, array $source, array $claims): array
    {
        $zeroCounts = [
            'cargos_nuevos' => 0,
            'cargos_reutilizados' => 0,
            'personas_nuevas' => 0,
            'personas_reutilizadas' => 0,
            'organizaciones_nuevas' => 0,
            'organizaciones_reutilizadas' => 0,
            'vinculos_nuevos' => 0,
            'vinculos_reutilizados' => 0,
        ];
        if ($claims === []) {
            return ['counts' => $zeroCounts, 'assignments' => []];
        }

        $organizationStatement = $pdo->prepare(
            'SELECT id, es_simulada, razon_social, nombre_comercial,
                    alias_espanol, alias_ingles
             FROM organizacion'
        );
        $organizationStatement->execute();
        $organizations = $organizationStatement->fetchAll(PDO::FETCH_ASSOC);
        $plan = $this->materializer->plan(
            $source['id'],
            $source['es_simulada'],
            $claims,
            $organizations
        );

        $counts = $zeroCounts;
        $entityIds = [];
        $cargoIds = [];
        $organizationIds = [];
        foreach ($plan['cargos'] as $cargo) {
            $record = $this->findCargo($pdo, $cargo);
            if ($record === null) {
                $record = ['id' => $this->insertCargo($pdo, $cargo)];
                $counts['cargos_nuevos']++;
            } else {
                $this->fillMissingCargoFields($pdo, (int) $record['id'], $cargo);
                $counts['cargos_reutilizados']++;
            }
            $cargoIds[$cargo['key']] = (int) $record['id'];
            $entityIds['cargo'][$cargo['key']] = $cargo['es_simulado']
                ? $cargo['codigo_demo']
                : (string) $record['id'];
        }

        foreach ($plan['personas'] as $person) {
            $record = $this->findPerson($pdo, $person);
            if ($record === null) {
                $this->insertPerson($pdo, $person);
                $counts['personas_nuevas']++;
            } else {
                $counts['personas_reutilizadas']++;
            }
            $entityIds['persona'][$person['id']] = $person['id'];
        }

        foreach ($plan['organizaciones'] as $organization) {
            $record = $this->findOrganization($pdo, $organization);
            if ($record === null) {
                $record = ['id' => $this->insertOrganization($pdo, $organization)];
                $counts['organizaciones_nuevas']++;
            } else {
                $counts['organizaciones_reutilizadas']++;
            }
            $organizationIds[$organization['key']] = (int) $record['id'];
        }

        foreach ($plan['vinculos'] as $link) {
            if ($link['organizacion_id'] === null) {
                $link['organizacion_id'] = $organizationIds[$link['organizacion_key']] ?? null;
            }
            if (!is_int($link['organizacion_id'])) {
                throw new RuntimeException('No se pudo resolver la organización respaldada del vínculo.');
            }
            $link['cargo_id'] = $link['cargo_key'] === null
                ? null
                : ($cargoIds[$link['cargo_key']] ?? null);
            $existingId = $this->findLink($pdo, $link);
            if ($existingId === null) {
                $link['id'] = $this->insertLink($pdo, $link);
                $counts['vinculos_nuevos']++;
            } else {
                $link['id'] = $existingId;
                $counts['vinculos_reutilizados']++;
            }
            $entityIds['vinculo'][$link['key']] = (string) $link['id'];
        }

        $assignments = [];
        foreach ($plan['entity_assignments'] as $assignment) {
            $rowId = $assignment['entity_row_id'];
            if (!is_int($rowId) || !isset($entityIds[$assignment['entity_type']][$assignment['entity_key']])) {
                continue;
            }
            $identifier = $entityIds[$assignment['entity_type']][$assignment['entity_key']];
            $update = $pdo->prepare(
                'UPDATE extraccion_entidad SET identificador = :identifier
                 WHERE id = :entity_id
                   AND NOT (identificador <=> :same_identifier)'
            );
            $update->execute([
                'identifier' => $identifier,
                'entity_id' => $rowId,
                'same_identifier' => $identifier,
            ]);
            $assignments[$rowId] = [
                'identifier' => $identifier,
                'cargo_id' => $assignment['entity_type'] === 'cargo'
                    ? (int) $cargoIds[$assignment['entity_key']]
                    : null,
            ];
        }

        return ['counts' => $counts, 'assignments' => $assignments];
    }

    private function findCargo(PDO $pdo, array $cargo): ?array
    {
        if ($cargo['es_simulado']) {
            $statement = $pdo->prepare(
                'SELECT id FROM cargo WHERE codigo_demo = :demo_code FOR UPDATE'
            );
            $statement->execute(['demo_code' => $cargo['codigo_demo']]);
        } else {
            $statement = $pdo->prepare(
                'SELECT id FROM cargo
                 WHERE es_simulado = FALSE AND fuente_id = :source_id
                   AND titulo_original = :title AND idioma = :language
                 ORDER BY id LIMIT 1 FOR UPDATE'
            );
            $statement->execute([
                'source_id' => $cargo['source_id'],
                'title' => $cargo['titulo_original'],
                'language' => $cargo['idioma'],
            ]);
        }
        $record = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($record) ? $record : null;
    }

    private function insertCargo(PDO $pdo, array $cargo): int
    {
        $statement = $pdo->prepare(
            'INSERT INTO cargo (
                es_simulado, codigo_demo, titulo_original, idioma,
                titulo_traduccion, familia, nivel, sede_id, fuente_id
             ) VALUES (
                :simulated, :demo_code, :title, :language,
                :translation, :family, :level, NULL, :source_id
             )'
        );
        $statement->execute([
            'simulated' => (int) $cargo['es_simulado'],
            'demo_code' => $cargo['codigo_demo'],
            'title' => $cargo['titulo_original'],
            'language' => $cargo['idioma'],
            'translation' => $cargo['titulo_traduccion'],
            'family' => $cargo['familia'],
            'level' => $cargo['nivel'],
            'source_id' => $cargo['source_id'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    private function fillMissingCargoFields(PDO $pdo, int $cargoId, array $cargo): void
    {
        $statement = $pdo->prepare(
            'UPDATE cargo
             SET titulo_traduccion = COALESCE(titulo_traduccion, :translation),
                 familia = COALESCE(familia, :family),
                 nivel = COALESCE(nivel, :level)
             WHERE id = :cargo_id'
        );
        $statement->execute([
            'translation' => $cargo['titulo_traduccion'],
            'family' => $cargo['familia'],
            'level' => $cargo['nivel'],
            'cargo_id' => $cargoId,
        ]);
    }

    private function findPerson(PDO $pdo, array $person): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id, es_simulada, nombre_ficticio, nombre_publicado
             FROM persona WHERE id = :person_id FOR UPDATE'
        );
        $statement->execute(['person_id' => $person['id']]);
        $record = $statement->fetch(PDO::FETCH_ASSOC);
        if (!is_array($record)) {
            return null;
        }
        if ((bool) $record['es_simulada'] !== $person['es_simulada']
            || $record['nombre_ficticio'] !== $person['nombre_ficticio']
            || $record['nombre_publicado'] !== $person['nombre_publicado']) {
            throw new RuntimeException('El identificador de persona ya existe con una identidad incompatible.');
        }
        return $record;
    }

    private function insertPerson(PDO $pdo, array $person): void
    {
        $statement = $pdo->prepare(
            'INSERT INTO persona (id, es_simulada, nombre_ficticio, nombre_publicado, fuente_id)
             VALUES (:person_id, :simulated, :fictional_name, :published_name, :source_id)'
        );
        $statement->execute([
            'person_id' => $person['id'],
            'simulated' => (int) $person['es_simulada'],
            'fictional_name' => $person['nombre_ficticio'],
            'published_name' => $person['nombre_publicado'],
            'source_id' => $person['source_id'],
        ]);
    }

    private function findOrganization(PDO $pdo, array $organization): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id FROM organizacion
             WHERE fuente_id = :source_id
               AND es_simulada = :simulated
               AND razon_social = :legal_name
             ORDER BY id LIMIT 1 FOR UPDATE'
        );
        $statement->execute([
            'source_id' => $organization['source_id'],
            'simulated' => (int) $organization['es_simulada'],
            'legal_name' => $organization['razon_social'],
        ]);
        $record = $statement->fetch(PDO::FETCH_ASSOC);
        return is_array($record) ? $record : null;
    }

    private function insertOrganization(PDO $pdo, array $organization): int
    {
        $statement = $pdo->prepare(
            'INSERT INTO organizacion (es_simulada, razon_social, fuente_id)
             VALUES (:simulated, :legal_name, :source_id)'
        );
        $statement->execute([
            'simulated' => (int) $organization['es_simulada'],
            'legal_name' => $organization['razon_social'],
            'source_id' => $organization['source_id'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    private function findLink(PDO $pdo, array $link): ?int
    {
        $statement = $pdo->prepare(
            'SELECT id FROM vinculo
             WHERE organizacion_id = :organization_id
               AND persona_id = :person_id
               AND cargo_id <=> :cargo_id
               AND rol <=> :role
               AND fecha_inicio <=> :start_date
               AND fecha_fin <=> :end_date
             ORDER BY id LIMIT 1 FOR UPDATE'
        );
        $statement->execute([
            'organization_id' => $link['organizacion_id'],
            'person_id' => $link['persona_id'],
            'cargo_id' => $link['cargo_id'],
            'role' => $link['rol'],
            'start_date' => $link['fecha_inicio'],
            'end_date' => $link['fecha_fin'],
        ]);
        $id = $statement->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    private function insertLink(PDO $pdo, array $link): int
    {
        $statement = $pdo->prepare(
            'INSERT INTO vinculo (
                organizacion_id, persona_id, cargo_id, rol,
                fecha_inicio, fecha_fin, fuente_id
             ) VALUES (
                :organization_id, :person_id, :cargo_id, :role,
                :start_date, :end_date, :source_id
             )'
        );
        $statement->execute([
            'organization_id' => $link['organizacion_id'],
            'person_id' => $link['persona_id'],
            'cargo_id' => $link['cargo_id'],
            'role' => $link['rol'],
            'start_date' => $link['fecha_inicio'],
            'end_date' => $link['fecha_fin'],
            'source_id' => $link['source_id'],
        ]);
        return (int) $pdo->lastInsertId();
    }

    private function assertAcceptedClaim(mixed $claim, int $sourceId): void
    {
        if (!is_array($claim)
            || ($claim['fuente_id'] ?? null) !== $sourceId
            || !is_string($claim['sujeto'] ?? null)
            || !is_string($claim['atributo'] ?? null)
            || !is_string($claim['valor'] ?? null)
            || !is_string($claim['texto_literal'] ?? null)
            || !is_string($claim['estado_evidencia'] ?? null)
            || !is_string($claim['vigencia'] ?? null)
            || !is_string($claim['tipo_afirmacion'] ?? null)
            || !is_string($claim['candidato_original'] ?? null)) {
            throw new InvalidArgumentException('Una afirmación aceptada tiene un formato inválido.');
        }
    }

    private function entityType(array $candidate): string
    {
        if (!empty($candidate['es_vacante'])) {
            return 'cargo';
        }
        if (($candidate['atributo'] ?? null) === 'experiencia') {
            return 'experiencia';
        }
        if (($candidate['atributo'] ?? null) === 'vinculo') {
            return 'vinculo';
        }
        return match ($candidate['sujeto_tipo'] ?? null) {
            'organizacion' => 'organizacion',
            'cargo' => 'cargo',
            'persona' => 'persona',
            default => 'afirmacion',
        };
    }

    private function assertionSubject(array $source, array $candidate): ?string
    {
        if (!is_string($candidate['sujeto'] ?? null)
            || !is_string($candidate['atributo'] ?? null)
            || !is_string($candidate['valor'] ?? null)) {
            return null;
        }
        if (!$source['es_simulada']) {
            return str_starts_with($candidate['sujeto'], 'DEMO-')
                ? null
                : $candidate['sujeto'];
        }
        $identity = ExtractionVerifier::normalizeWhitespace($candidate['sujeto'])
            . '|' . ExtractionVerifier::normalizeWhitespace($candidate['atributo'])
            . '|' . ExtractionVerifier::normalizeWhitespace($candidate['valor']);
        $kind = !empty($candidate['es_vacante']) ? 'CARGO' : 'AFIRMACION';
        return 'DEMO-' . $kind . '-'
            . strtoupper(substr(hash('sha256', $source['id'] . '|' . $identity), 0, 24));
    }

    private function findExistingAssertion(PDO $pdo, string $fingerprint): ?int
    {
        $statement = $pdo->prepare(
            'SELECT afirmacion_id FROM afirmacion_idempotencia
             WHERE clave_sha256 = UNHEX(:fingerprint) LIMIT 1'
        );
        $statement->execute(['fingerprint' => $fingerprint]);
        $id = $statement->fetchColumn();
        return $id === false || $id === null ? null : (int) $id;
    }

    private static function idempotencyFingerprint(
        int $sourceId,
        string $subject,
        string $attribute,
        string $value
    ): string {
        $canonical = static fn(string $text): string => mb_strtolower(trim($text), 'UTF-8');
        $subject = $canonical($subject);
        $attribute = $canonical($attribute);
        $value = $canonical($value);
        return hash(
            'sha256',
            $sourceId . ':'
                . strlen($subject) . ':' . $subject . '|'
                . strlen($attribute) . ':' . $attribute . '|'
                . strlen($value) . ':' . $value
        );
    }

    private function isDuplicateKey(PDOException $exception): bool
    {
        return $exception->getCode() === '23000'
            && (int) ($exception->errorInfo[1] ?? 0) === 1062;
    }
}
