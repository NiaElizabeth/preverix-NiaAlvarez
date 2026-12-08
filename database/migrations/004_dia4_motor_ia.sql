-- PREVERIX Dia 4: estructuras aditivas para extraccion, trazabilidad e INV-6.
-- Requiere una copia de seguridad y ejecucion explicita sobre preverix_dia3.
-- No elimina tablas ni registros. No ejecutar sobre otra base.

USE preverix_dia3;

DROP PROCEDURE IF EXISTS preverix_dia3.preverix_dia4_assert_target;
DELIMITER $$
CREATE PROCEDURE preverix_dia3.preverix_dia4_assert_target()
BEGIN
  DECLARE v_bad BIGINT DEFAULT 0;
  DECLARE v_already_migrated INT DEFAULT 0;

  IF DATABASE() <> 'preverix_dia3' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Migracion 004 abortada: seleccione explicitamente preverix_dia3';
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = 'preverix_dia3' AND TABLE_NAME = 'afirmacion'
  ) OR NOT EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = 'preverix_dia3' AND TABLE_NAME = 'afirmacion_version'
  ) OR NOT EXISTS (
    SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = 'preverix_dia3' AND TABLE_NAME = 'fuente'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Migracion 004 abortada: faltan tablas esperadas del esquema Dia 3';
  END IF;

  SELECT COUNT(*) INTO v_bad
  FROM preverix_dia3.fuente
  WHERE fecha_consulta IS NULL;
  IF v_bad > 0 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Migracion 004 abortada: hay fuentes sin fecha_consulta';
  END IF;

  SELECT COUNT(*) INTO v_already_migrated
  FROM information_schema.VIEWS
  WHERE TABLE_SCHEMA = 'preverix_dia3'
    AND TABLE_NAME = 'vista_afirmacion_actual';

  IF v_already_migrated = 0 THEN
    SELECT COUNT(*) INTO v_bad
    FROM preverix_dia3.afirmacion AS a
    LEFT JOIN (
      SELECT afirmacion_id, MAX(numero_version) AS max_version,
             SUM(estado_version = 'vigente') AS vigentes,
             COUNT(*) AS version_count
      FROM preverix_dia3.afirmacion_version
      GROUP BY afirmacion_id
    ) AS versions ON versions.afirmacion_id = a.id
    WHERE
      (versions.afirmacion_id IS NULL AND a.version_actual <> 1)
      OR (versions.afirmacion_id IS NOT NULL
          AND (versions.max_version <> a.version_actual
               OR versions.max_version <> versions.version_count
               OR versions.vigentes <> 1));
    IF v_bad > 0 THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Migracion 004 abortada: historial incompleto, discontinuo o con mas de una version vigente';
    END IF;

    SELECT COUNT(*) INTO v_bad
    FROM preverix_dia3.afirmacion AS a
    JOIN preverix_dia3.afirmacion_version AS v
      ON v.afirmacion_id = a.id AND v.numero_version = a.version_actual
    WHERE v.estado_version <> 'vigente'
       OR NOT (v.fuente_id <=> a.fuente_id)
       OR NOT (v.sujeto <=> a.sujeto)
       OR NOT (v.atributo <=> a.atributo)
       OR NOT (v.valor <=> a.valor)
       OR NOT (v.texto_literal <=> a.texto_literal)
       OR NOT (v.estado_evidencia <=> a.estado_evidencia)
       OR NOT (v.vigencia <=> a.vigencia);
    IF v_bad > 0 THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Migracion 004 abortada: el snapshot vigente difiere de afirmacion; preservar y resolver antes de migrar';
    END IF;
  ELSE
    SELECT COUNT(*) INTO v_bad
    FROM (
      SELECT afirmacion_id, MAX(numero_version) AS max_version,
             MAX(CASE WHEN estado_version = 'vigente' THEN numero_version ELSE 0 END) AS vigente_version,
             SUM(estado_version = 'vigente') AS vigentes,
             SUM(estado_version = 'preparando') AS preparando,
             COUNT(*) AS version_count
      FROM preverix_dia3.afirmacion_version
      GROUP BY afirmacion_id
    ) AS versions
    WHERE versions.max_version <> versions.version_count
       OR versions.vigentes <> 1
       OR versions.preparando <> 0
       OR versions.vigente_version <> versions.max_version;
    IF v_bad > 0 THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Migracion 004 abortada: historial posterior a Dia 4 inconsistente';
    END IF;
  END IF;
END$$
DELIMITER ;

CALL preverix_dia3.preverix_dia4_assert_target();
DROP PROCEDURE preverix_dia3.preverix_dia4_assert_target;

CREATE TABLE IF NOT EXISTS preverix_dia3.preverix_migration_audit (
  migration_tag VARCHAR(32) NOT NULL,
  entity_name VARCHAR(64) NOT NULL,
  rows_before BIGINT UNSIGNED NOT NULL,
  captured_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (migration_tag, entity_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO preverix_dia3.preverix_migration_audit
  (migration_tag, entity_name, rows_before)
SELECT '004_dia4', 'fuente', COUNT(*) FROM preverix_dia3.fuente;
INSERT IGNORE INTO preverix_dia3.preverix_migration_audit
  (migration_tag, entity_name, rows_before)
SELECT '004_dia4', 'cargo', COUNT(*) FROM preverix_dia3.cargo;
INSERT IGNORE INTO preverix_dia3.preverix_migration_audit
  (migration_tag, entity_name, rows_before)
SELECT '004_dia4', 'persona', COUNT(*) FROM preverix_dia3.persona;
INSERT IGNORE INTO preverix_dia3.preverix_migration_audit
  (migration_tag, entity_name, rows_before)
SELECT '004_dia4', 'vinculo', COUNT(*) FROM preverix_dia3.vinculo;
INSERT IGNORE INTO preverix_dia3.preverix_migration_audit
  (migration_tag, entity_name, rows_before)
SELECT '004_dia4', 'afirmacion', COUNT(*) FROM preverix_dia3.afirmacion;
INSERT IGNORE INTO preverix_dia3.preverix_migration_audit
  (migration_tag, entity_name, rows_before)
SELECT '004_dia4', 'afirmacion_version', COUNT(*) FROM preverix_dia3.afirmacion_version;

DROP PROCEDURE IF EXISTS preverix_dia3.preverix_dia4_add_column;
DELIMITER $$
CREATE PROCEDURE preverix_dia3.preverix_dia4_add_column(
  IN p_table VARCHAR(64),
  IN p_column VARCHAR(64),
  IN p_definition TEXT
)
BEGIN
  DECLARE v_exists INT DEFAULT 0;
  SET v_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'preverix_dia3'
      AND TABLE_NAME = p_table
      AND COLUMN_NAME = p_column
  );
  IF v_exists = 0 THEN
    SET @dia4_sql = CONCAT(
      'ALTER TABLE preverix_dia3.`', REPLACE(p_table, '`', ''), '` ADD COLUMN `',
      REPLACE(p_column, '`', ''), '` ', p_definition
    );
    PREPARE dia4_stmt FROM @dia4_sql;
    EXECUTE dia4_stmt;
    DEALLOCATE PREPARE dia4_stmt;
  END IF;
END$$
DELIMITER ;

CALL preverix_dia3.preverix_dia4_add_column(
  'fuente', 'es_simulada', 'BOOLEAN NOT NULL DEFAULT FALSE'
);
CALL preverix_dia3.preverix_dia4_add_column(
  'fuente', 'procedencia',
  "ENUM('oficial_del_cliente','declaracion_del_profesional','tercero') NULL"
);
CALL preverix_dia3.preverix_dia4_add_column(
  'afirmacion', 'es_simulada', 'BOOLEAN NOT NULL DEFAULT FALSE'
);
CALL preverix_dia3.preverix_dia4_add_column(
  'afirmacion', 'tipo_afirmacion', "ENUM('hecho','experiencia') NOT NULL DEFAULT 'hecho'"
);
CALL preverix_dia3.preverix_dia4_add_column(
  'afirmacion', 'extraccion_corrida_id', 'BIGINT UNSIGNED NULL'
);
CALL preverix_dia3.preverix_dia4_add_column(
  'afirmacion_version', 'es_simulada', 'BOOLEAN NOT NULL DEFAULT FALSE'
);
CALL preverix_dia3.preverix_dia4_add_column(
  'afirmacion_version', 'tipo_afirmacion', "ENUM('hecho','experiencia') NOT NULL DEFAULT 'hecho'"
);
CALL preverix_dia3.preverix_dia4_add_column(
  'afirmacion_version', 'extraccion_corrida_id', 'BIGINT UNSIGNED NULL'
);

DROP PROCEDURE preverix_dia3.preverix_dia4_add_column;

ALTER TABLE preverix_dia3.fuente
  MODIFY fecha_dato DATE NULL,
  MODIFY fecha_consulta DATE NOT NULL;

CREATE TABLE IF NOT EXISTS preverix_dia3.extraccion_corrida (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  fuente_id INT UNSIGNED NOT NULL,
  es_simulada BOOLEAN NOT NULL DEFAULT FALSE,
  procedencia ENUM(
    'oficial_del_cliente',
    'declaracion_del_profesional',
    'tercero'
  ) NULL,
  estado ENUM('iniciada','completada','fallida','parcial') NOT NULL DEFAULT 'iniciada',
  extractor_version VARCHAR(64) NULL,
  iniciada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completada_en DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_extraccion_corrida_fuente (fuente_id, iniciada_en),
  CONSTRAINT fk_extraccion_corrida_fuente
    FOREIGN KEY (fuente_id) REFERENCES preverix_dia3.fuente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS preverix_dia3.extraccion_entidad (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  extraccion_corrida_id BIGINT UNSIGNED NOT NULL,
  tipo_entidad ENUM(
    'organizacion','sede','cargo','persona','vinculo','afirmacion','experiencia'
  ) NOT NULL,
  candidato_original LONGTEXT NOT NULL,
  identificador VARCHAR(255) NULL,
  es_simulada BOOLEAN NOT NULL DEFAULT FALSE,
  es_vacante BOOLEAN NOT NULL DEFAULT FALSE,
  creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_extraccion_entidad_corrida (extraccion_corrida_id),
  CONSTRAINT chk_extraccion_entidad_vacante CHECK (
    es_vacante = FALSE OR tipo_entidad = 'cargo'
  ),
  CONSTRAINT fk_extraccion_entidad_corrida
    FOREIGN KEY (extraccion_corrida_id)
    REFERENCES preverix_dia3.extraccion_corrida (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS preverix_dia3.extraccion_descarte (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  extraccion_corrida_id BIGINT UNSIGNED NOT NULL,
  fuente_id INT UNSIGNED NOT NULL,
  candidato_original LONGTEXT NOT NULL,
  regla_vr VARCHAR(32) NOT NULL,
  motivo TEXT NOT NULL,
  registrado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_extraccion_descarte_corrida (extraccion_corrida_id, regla_vr),
  KEY idx_extraccion_descarte_fuente (fuente_id),
  CONSTRAINT chk_extraccion_descarte_no_vacio CHECK (
    CHAR_LENGTH(TRIM(regla_vr)) > 0 AND CHAR_LENGTH(TRIM(motivo)) > 0
  ),
  CONSTRAINT fk_extraccion_descarte_corrida
    FOREIGN KEY (extraccion_corrida_id)
    REFERENCES preverix_dia3.extraccion_corrida (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_extraccion_descarte_fuente
    FOREIGN KEY (fuente_id) REFERENCES preverix_dia3.fuente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS preverix_dia3.instruccion_incrustada (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  extraccion_corrida_id BIGINT UNSIGNED NOT NULL,
  fuente_id INT UNSIGNED NOT NULL,
  texto_detectado TEXT NOT NULL,
  posicion_inicio BIGINT UNSIGNED NULL,
  metodo_deteccion VARCHAR(100) NULL,
  detectada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_instruccion_incrustada_corrida (extraccion_corrida_id),
  KEY idx_instruccion_incrustada_fuente (fuente_id),
  CONSTRAINT fk_instruccion_incrustada_corrida
    FOREIGN KEY (extraccion_corrida_id)
    REFERENCES preverix_dia3.extraccion_corrida (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_instruccion_incrustada_fuente
    FOREIGN KEY (fuente_id) REFERENCES preverix_dia3.fuente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS preverix_dia3.afirmacion_idempotencia (
  clave_sha256 BINARY(32) NOT NULL,
  fuente_id INT UNSIGNED NOT NULL,
  sujeto VARCHAR(500) NOT NULL,
  atributo VARCHAR(500) NOT NULL,
  valor VARCHAR(1000) NOT NULL,
  afirmacion_id INT UNSIGNED NULL,
  reclamada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (clave_sha256),
  KEY idx_afirmacion_idempotencia_afirmacion (afirmacion_id),
  CONSTRAINT fk_afirmacion_idempotencia_fuente
    FOREIGN KEY (fuente_id) REFERENCES preverix_dia3.fuente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_afirmacion_idempotencia_afirmacion
    FOREIGN KEY (afirmacion_id) REFERENCES preverix_dia3.afirmacion (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP PROCEDURE IF EXISTS preverix_dia3.preverix_dia4_add_constraint;
DELIMITER $$
CREATE PROCEDURE preverix_dia3.preverix_dia4_add_constraint(
  IN p_table VARCHAR(64),
  IN p_constraint VARCHAR(64),
  IN p_definition TEXT
)
BEGIN
  DECLARE v_exists INT DEFAULT 0;
  SET v_exists = (
    SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'preverix_dia3'
      AND TABLE_NAME = p_table
      AND CONSTRAINT_NAME = p_constraint
  );
  IF v_exists = 0 THEN
    SET @dia4_sql = CONCAT(
      'ALTER TABLE preverix_dia3.`', REPLACE(p_table, '`', ''),
      '` ADD CONSTRAINT `', REPLACE(p_constraint, '`', ''), '` ', p_definition
    );
    PREPARE dia4_stmt FROM @dia4_sql;
    EXECUTE dia4_stmt;
    DEALLOCATE PREPARE dia4_stmt;
  END IF;
END$$
DELIMITER ;

CALL preverix_dia3.preverix_dia4_add_constraint(
  'afirmacion', 'fk_afirmacion_extraccion_corrida',
  'FOREIGN KEY (extraccion_corrida_id) REFERENCES extraccion_corrida(id) ON UPDATE RESTRICT ON DELETE RESTRICT'
);
CALL preverix_dia3.preverix_dia4_add_constraint(
  'afirmacion_version', 'fk_afirmacion_version_extraccion_corrida',
  'FOREIGN KEY (extraccion_corrida_id) REFERENCES extraccion_corrida(id) ON UPDATE RESTRICT ON DELETE RESTRICT'
);

-- Retira los triggers de versionado anteriores antes de completar metadatos.
DROP TRIGGER IF EXISTS preverix_dia3.trg_preverix_fuente_before_insert;
DROP TRIGGER IF EXISTS preverix_dia3.trg_preverix_fuente_before_update;
DROP TRIGGER IF EXISTS preverix_dia3.trg_preverix_afirmacion_before_insert;
DROP TRIGGER IF EXISTS preverix_dia3.trg_preverix_afirmacion_before_update;
DROP TRIGGER IF EXISTS preverix_dia3.trg_preverix_afirmacion_after_insert;
DROP TRIGGER IF EXISTS preverix_dia3.trg_preverix_afirmacion_after_update;
DROP TRIGGER IF EXISTS preverix_dia3.trg_preverix_afirmacion_version_before_insert;
DROP TRIGGER IF EXISTS preverix_dia3.trg_preverix_afirmacion_version_before_update;
DROP TRIGGER IF EXISTS preverix_dia3.trg_preverix_afirmacion_version_before_delete;

UPDATE preverix_dia3.fuente
SET es_simulada = (tipo_fuente = 'demo');

UPDATE preverix_dia3.fuente
SET origen = CASE
  WHEN tipo_fuente = 'demo' THEN CONCAT('DEMO-ORIGEN-', codigo_demo)
  WHEN tipo_fuente = 'oficial' AND enlace IS NOT NULL
    THEN LOWER(SUBSTRING_INDEX(SUBSTRING_INDEX(enlace, '://', -1), '/', 1))
  ELSE origen
END
WHERE origen IS NULL OR CHAR_LENGTH(TRIM(origen)) = 0;

UPDATE preverix_dia3.afirmacion AS a
JOIN preverix_dia3.fuente AS f ON f.id = a.fuente_id
SET a.es_simulada = f.es_simulada;

UPDATE preverix_dia3.afirmacion_version AS v
JOIN preverix_dia3.fuente AS f ON f.id = v.fuente_id
SET v.es_simulada = f.es_simulada;

-- Completa solamente snapshots que no existan; nunca reescribe los existentes.
INSERT INTO preverix_dia3.afirmacion_version (
  afirmacion_id, numero_version, fuente_id, sujeto, atributo, valor,
  texto_literal, estado_evidencia, vigencia, estado_evidencia_original,
  estado_version, creada_en, es_simulada, tipo_afirmacion, extraccion_corrida_id
)
SELECT
  a.id, a.version_actual, a.fuente_id, a.sujeto, a.atributo, a.valor,
  a.texto_literal, a.estado_evidencia, a.vigencia, a.estado_evidencia_original,
  'vigente', CURRENT_TIMESTAMP, a.es_simulada, a.tipo_afirmacion,
  a.extraccion_corrida_id
FROM preverix_dia3.afirmacion AS a
WHERE NOT EXISTS (
  SELECT 1 FROM preverix_dia3.afirmacion_version AS v
  WHERE v.afirmacion_id = a.id
);

-- Conserva los duplicados preexistentes y registra una clave canónica por combinación.
INSERT IGNORE INTO preverix_dia3.afirmacion_idempotencia (
  clave_sha256, fuente_id, sujeto, atributo, valor, afirmacion_id
)
SELECT
  UNHEX(SHA2(CONCAT(
    v.fuente_id, ':',
    LENGTH(LOWER(TRIM(v.sujeto))), ':', LOWER(TRIM(v.sujeto)), '|',
    LENGTH(LOWER(TRIM(v.atributo))), ':', LOWER(TRIM(v.atributo)), '|',
    LENGTH(LOWER(TRIM(v.valor))), ':', LOWER(TRIM(v.valor))
  ), 256)),
  v.fuente_id, v.sujeto, v.atributo, v.valor, v.afirmacion_id
FROM preverix_dia3.afirmacion_version AS v
ORDER BY v.afirmacion_id, v.numero_version;

-- CHECK anterior no contempla el estado transitorio dentro de la transaccion.
SET @dia4_old_check = (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = 'preverix_dia3'
    AND TABLE_NAME = 'afirmacion_version'
    AND CONSTRAINT_NAME = 'chk_afirmacion_version_estados'
);
SET @dia4_sql = IF(
  @dia4_old_check > 0,
  'ALTER TABLE preverix_dia3.afirmacion_version DROP CONSTRAINT chk_afirmacion_version_estados',
  'SELECT 1'
);
PREPARE dia4_stmt FROM @dia4_sql;
EXECUTE dia4_stmt;
DEALLOCATE PREPARE dia4_stmt;

ALTER TABLE preverix_dia3.afirmacion_version
  MODIFY estado_version ENUM('vigente','historico','preparando') NOT NULL;

CALL preverix_dia3.preverix_dia4_add_constraint(
  'afirmacion_version', 'chk_afirmacion_version_estados',
  "CHECK (estado_evidencia IN ('confirmado_por_el_cliente','declarado_por_el_profesional','corroborado_por_fuentes_independientes','reportado_por_tercero','sugerido_por_preverix','pendiente_o_en_conflicto','validado_por_el_usuario') AND vigencia IN ('vigente_con_evidencia','vigencia_pendiente','historico') AND estado_version IN ('vigente','historico','preparando'))"
);

DROP PROCEDURE preverix_dia3.preverix_dia4_add_constraint;

DELIMITER $$

CREATE TRIGGER preverix_dia3.trg_preverix_fuente_before_insert
BEFORE INSERT ON preverix_dia3.fuente
FOR EACH ROW
BEGIN
  IF NEW.tipo_fuente = 'demo' THEN
    SET NEW.es_simulada = TRUE;
    SET NEW.origen = CONCAT('DEMO-ORIGEN-', NEW.codigo_demo);
  ELSEIF NEW.tipo_fuente = 'oficial' AND NEW.enlace IS NOT NULL THEN
    SET NEW.es_simulada = FALSE;
    SET NEW.origen = LOWER(SUBSTRING_INDEX(SUBSTRING_INDEX(NEW.enlace, '://', -1), '/', 1));
  ELSE
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Fuente invalida: se requiere fuente oficial con URL o DEMO identificada';
  END IF;
END$$

CREATE TRIGGER preverix_dia3.trg_preverix_fuente_before_update
BEFORE UPDATE ON preverix_dia3.fuente
FOR EACH ROW
BEGIN
  IF NOT (
    NEW.id <=> OLD.id
    AND NEW.tipo_fuente <=> OLD.tipo_fuente
    AND NEW.codigo_demo <=> OLD.codigo_demo
    AND NEW.enlace <=> OLD.enlace
    AND NEW.fecha_consulta <=> OLD.fecha_consulta
    AND NEW.fecha_dato <=> OLD.fecha_dato
    AND NEW.origen <=> OLD.origen
    AND NEW.origen_principal_id <=> OLD.origen_principal_id
    AND NEW.es_simulada <=> OLD.es_simulada
    AND NEW.procedencia <=> OLD.procedencia
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Las fuentes son inmutables; registre una fuente nueva';
  END IF;
END$$

CREATE TRIGGER preverix_dia3.trg_preverix_extraccion_corrida_before_insert
BEFORE INSERT ON preverix_dia3.extraccion_corrida
FOR EACH ROW
BEGIN
  DECLARE v_simulada BOOLEAN;
  DECLARE v_procedencia VARCHAR(40);
  SELECT es_simulada, procedencia INTO v_simulada, v_procedencia
  FROM preverix_dia3.fuente WHERE id = NEW.fuente_id;
  IF v_simulada IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La corrida requiere una fuente registrada';
  END IF;
  SET NEW.es_simulada = v_simulada;
  SET NEW.procedencia = v_procedencia;
END$$

CREATE TRIGGER preverix_dia3.trg_preverix_extraccion_entidad_before_insert
BEFORE INSERT ON preverix_dia3.extraccion_entidad
FOR EACH ROW
BEGIN
  DECLARE v_simulada BOOLEAN;
  SELECT es_simulada INTO v_simulada
  FROM preverix_dia3.extraccion_corrida
  WHERE id = NEW.extraccion_corrida_id;
  IF v_simulada IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La entidad candidata requiere una corrida existente';
  END IF;
  SET NEW.es_simulada = v_simulada;
  IF NEW.es_vacante = TRUE AND NEW.tipo_entidad <> 'cargo' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Solo una entidad cargo puede marcarse como vacante';
  END IF;
  IF v_simulada = TRUE THEN
    SET NEW.identificador = CONCAT(
      'DEMO-EXT-',
      SHA2(CONCAT(NEW.extraccion_corrida_id, '|', NEW.tipo_entidad, '|', NEW.candidato_original), 256)
    );
  END IF;
END$$

CREATE TRIGGER preverix_dia3.trg_preverix_extraccion_descarte_before_insert
BEFORE INSERT ON preverix_dia3.extraccion_descarte
FOR EACH ROW
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM preverix_dia3.extraccion_corrida
    WHERE id = NEW.extraccion_corrida_id AND fuente_id = NEW.fuente_id
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El descarte debe usar la fuente de su corrida';
  END IF;
END$$

CREATE TRIGGER preverix_dia3.trg_preverix_instruccion_incrustada_before_insert
BEFORE INSERT ON preverix_dia3.instruccion_incrustada
FOR EACH ROW
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM preverix_dia3.extraccion_corrida
    WHERE id = NEW.extraccion_corrida_id AND fuente_id = NEW.fuente_id
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La instruccion detectada debe usar la fuente de su corrida';
  END IF;
END$$

CREATE TRIGGER preverix_dia3.trg_preverix_afirmacion_before_insert
BEFORE INSERT ON preverix_dia3.afirmacion
FOR EACH ROW
BEGIN
  DECLARE v_simulada BOOLEAN;
  DECLARE v_corrida_fuente INT UNSIGNED;

  SELECT es_simulada INTO v_simulada
  FROM preverix_dia3.fuente WHERE id = NEW.fuente_id;
  IF v_simulada IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Toda afirmacion requiere una fuente existente';
  END IF;
  IF (v_simulada = TRUE AND LEFT(NEW.sujeto, 5) <> 'DEMO-')
     OR (v_simulada = FALSE AND LEFT(NEW.sujeto, 5) = 'DEMO-') THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El sujeto debe heredar la identificacion DEMO de su fuente';
  END IF;
  IF NEW.estado_evidencia = 'corroborado_por_fuentes_independientes' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La corroboracion requiere el flujo de validacion de fuentes independientes';
  END IF;
  IF NEW.extraccion_corrida_id IS NOT NULL THEN
    SELECT fuente_id INTO v_corrida_fuente
    FROM preverix_dia3.extraccion_corrida
    WHERE id = NEW.extraccion_corrida_id;
    IF v_corrida_fuente IS NULL OR v_corrida_fuente <> NEW.fuente_id THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La corrida de extraccion debe corresponder a la fuente de la afirmacion';
    END IF;
  END IF;

  SET NEW.es_simulada = v_simulada;
  SET NEW.version_actual = 1;

  INSERT INTO preverix_dia3.afirmacion_idempotencia (
    clave_sha256, fuente_id, sujeto, atributo, valor
  )
  VALUES (
    UNHEX(SHA2(CONCAT(
      NEW.fuente_id, ':',
      LENGTH(LOWER(TRIM(NEW.sujeto))), ':', LOWER(TRIM(NEW.sujeto)), '|',
      LENGTH(LOWER(TRIM(NEW.atributo))), ':', LOWER(TRIM(NEW.atributo)), '|',
      LENGTH(LOWER(TRIM(NEW.valor))), ':', LOWER(TRIM(NEW.valor))
    ), 256)),
    NEW.fuente_id, NEW.sujeto, NEW.atributo, NEW.valor
  );
END$$

CREATE TRIGGER preverix_dia3.trg_preverix_afirmacion_before_update
BEFORE UPDATE ON preverix_dia3.afirmacion
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Afirmacion inmutable: corrija insertando una nueva version';
END$$

CREATE TRIGGER preverix_dia3.trg_preverix_afirmacion_after_insert
AFTER INSERT ON preverix_dia3.afirmacion
FOR EACH ROW
BEGIN
  INSERT INTO preverix_dia3.afirmacion_fuente (afirmacion_id, fuente_id, rol)
  VALUES (NEW.id, NEW.fuente_id, 'principal');

  UPDATE preverix_dia3.afirmacion_idempotencia
  SET afirmacion_id = NEW.id
  WHERE clave_sha256 = UNHEX(SHA2(CONCAT(
      NEW.fuente_id, ':',
      LENGTH(LOWER(TRIM(NEW.sujeto))), ':', LOWER(TRIM(NEW.sujeto)), '|',
      LENGTH(LOWER(TRIM(NEW.atributo))), ':', LOWER(TRIM(NEW.atributo)), '|',
      LENGTH(LOWER(TRIM(NEW.valor))), ':', LOWER(TRIM(NEW.valor))
    ), 256))
    AND afirmacion_id IS NULL;

  INSERT INTO preverix_dia3.afirmacion_version (
    afirmacion_id, numero_version, fuente_id, sujeto, atributo, valor,
    texto_literal, estado_evidencia, vigencia, estado_evidencia_original,
    estado_version, es_simulada, tipo_afirmacion, extraccion_corrida_id
  )
  VALUES (
    NEW.id, 1, NEW.fuente_id, NEW.sujeto, NEW.atributo, NEW.valor,
    NEW.texto_literal, NEW.estado_evidencia, NEW.vigencia, NEW.estado_evidencia_original,
    'vigente', NEW.es_simulada, NEW.tipo_afirmacion, NEW.extraccion_corrida_id
  );
END$$

CREATE TRIGGER preverix_dia3.trg_preverix_afirmacion_version_before_insert
BEFORE INSERT ON preverix_dia3.afirmacion_version
FOR EACH ROW
BEGIN
  DECLARE v_max_version INT UNSIGNED DEFAULT 0;
  DECLARE v_current_count INT DEFAULT 0;
  DECLARE v_simulada BOOLEAN;
  DECLARE v_corrida_fuente INT UNSIGNED;
  DECLARE v_independent_sources INT DEFAULT 0;

  SELECT COALESCE(MAX(numero_version), 0),
         COALESCE(SUM(estado_version = 'vigente'), 0)
    INTO v_max_version, v_current_count
  FROM preverix_dia3.afirmacion_version
  WHERE afirmacion_id = NEW.afirmacion_id;

  IF NEW.numero_version <> v_max_version + 1 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La nueva version debe ser consecutiva';
  END IF;
  IF (v_max_version = 0 AND NEW.estado_version <> 'vigente')
     OR (v_max_version > 0 AND (NEW.estado_version <> 'preparando' OR v_current_count <> 1)) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La version inicial debe ser vigente; una correccion debe comenzar en preparar';
  END IF;

  SELECT es_simulada INTO v_simulada
  FROM preverix_dia3.fuente WHERE id = NEW.fuente_id;
  IF v_simulada IS NULL
     OR (v_simulada = TRUE AND LEFT(NEW.sujeto, 5) <> 'DEMO-')
     OR (v_simulada = FALSE AND LEFT(NEW.sujeto, 5) = 'DEMO-') THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La version debe heredar correctamente la naturaleza DEMO de su fuente';
  END IF;
  SET NEW.es_simulada = v_simulada;

  IF NEW.estado_evidencia = 'corroborado_por_fuentes_independientes' THEN
    SELECT COUNT(DISTINCT CASE
      WHEN f.origen_principal_id IS NOT NULL
        THEN CONCAT('P:', f.origen_principal_id)
      ELSE CONCAT('O:', LOWER(TRIM(f.origen)))
    END) INTO v_independent_sources
    FROM preverix_dia3.afirmacion_fuente AS af
    JOIN preverix_dia3.fuente AS f ON f.id = af.fuente_id
    WHERE af.afirmacion_id = NEW.afirmacion_id
      AND f.origen IS NOT NULL
      AND CHAR_LENGTH(TRIM(f.origen)) > 0;
    IF v_independent_sources < 2 THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La corroboracion requiere dos origenes independientes registrados';
    END IF;
  END IF;

  IF NEW.extraccion_corrida_id IS NOT NULL THEN
    SELECT fuente_id INTO v_corrida_fuente
    FROM preverix_dia3.extraccion_corrida
    WHERE id = NEW.extraccion_corrida_id;
    IF v_corrida_fuente IS NULL OR v_corrida_fuente <> NEW.fuente_id THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La corrida de la version debe corresponder a su fuente';
    END IF;
  END IF;
END$$

CREATE TRIGGER preverix_dia3.trg_preverix_afirmacion_version_after_insert
AFTER INSERT ON preverix_dia3.afirmacion_version
FOR EACH ROW
BEGIN
  INSERT IGNORE INTO preverix_dia3.afirmacion_idempotencia (
    clave_sha256, fuente_id, sujeto, atributo, valor, afirmacion_id
  )
  VALUES (
    UNHEX(SHA2(CONCAT(
      NEW.fuente_id, ':',
      LENGTH(LOWER(TRIM(NEW.sujeto))), ':', LOWER(TRIM(NEW.sujeto)), '|',
      LENGTH(LOWER(TRIM(NEW.atributo))), ':', LOWER(TRIM(NEW.atributo)), '|',
      LENGTH(LOWER(TRIM(NEW.valor))), ':', LOWER(TRIM(NEW.valor))
    ), 256)),
    NEW.fuente_id, NEW.sujeto, NEW.atributo, NEW.valor, NEW.afirmacion_id
  );
  UPDATE preverix_dia3.afirmacion_idempotencia
  SET afirmacion_id = NEW.afirmacion_id
  WHERE clave_sha256 = UNHEX(SHA2(CONCAT(
      NEW.fuente_id, ':',
      LENGTH(LOWER(TRIM(NEW.sujeto))), ':', LOWER(TRIM(NEW.sujeto)), '|',
      LENGTH(LOWER(TRIM(NEW.atributo))), ':', LOWER(TRIM(NEW.atributo)), '|',
      LENGTH(LOWER(TRIM(NEW.valor))), ':', LOWER(TRIM(NEW.valor))
    ), 256))
    AND afirmacion_id IS NULL;
END$$

CREATE TRIGGER preverix_dia3.trg_preverix_afirmacion_version_before_update
BEFORE UPDATE ON preverix_dia3.afirmacion_version
FOR EACH ROW
BEGIN
  DECLARE v_later_preparing INT DEFAULT 0;
  DECLARE v_other_current INT DEFAULT 0;
  DECLARE v_latest INT UNSIGNED DEFAULT 0;

  IF NOT (
    NEW.id <=> OLD.id
    AND NEW.afirmacion_id <=> OLD.afirmacion_id
    AND NEW.numero_version <=> OLD.numero_version
    AND NEW.fuente_id <=> OLD.fuente_id
    AND NEW.sujeto <=> OLD.sujeto
    AND NEW.atributo <=> OLD.atributo
    AND NEW.valor <=> OLD.valor
    AND NEW.texto_literal <=> OLD.texto_literal
    AND NEW.estado_evidencia <=> OLD.estado_evidencia
    AND NEW.vigencia <=> OLD.vigencia
    AND NEW.estado_evidencia_original <=> OLD.estado_evidencia_original
    AND NEW.creada_en <=> OLD.creada_en
    AND NEW.es_simulada <=> OLD.es_simulada
    AND NEW.tipo_afirmacion <=> OLD.tipo_afirmacion
    AND NEW.extraccion_corrida_id <=> OLD.extraccion_corrida_id
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El contenido de una version historica es inmutable';
  END IF;

  IF OLD.estado_version = 'vigente' AND NEW.estado_version = 'historico' THEN
    SELECT COUNT(*) INTO v_later_preparing
    FROM preverix_dia3.afirmacion_version
    WHERE afirmacion_id = OLD.afirmacion_id
      AND numero_version > OLD.numero_version
      AND estado_version = 'preparando';
    IF v_later_preparing = 0 THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Solo se archiva una version vigente tras insertar su sucesora';
    END IF;
  ELSEIF OLD.estado_version = 'preparando' AND NEW.estado_version = 'vigente' THEN
    SELECT COUNT(*) INTO v_other_current
    FROM preverix_dia3.afirmacion_version
    WHERE afirmacion_id = OLD.afirmacion_id
      AND estado_version = 'vigente';
    SELECT COALESCE(MAX(numero_version), 0) INTO v_latest
    FROM preverix_dia3.afirmacion_version
    WHERE afirmacion_id = OLD.afirmacion_id;
    IF v_other_current <> 0 OR OLD.numero_version <> v_latest THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'La version preparada solo puede activarse como unica vigente y ultima';
    END IF;
  ELSE
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Transicion de estado de version no permitida';
  END IF;
END$$

CREATE TRIGGER preverix_dia3.trg_preverix_afirmacion_version_before_delete
BEFORE DELETE ON preverix_dia3.afirmacion_version
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'No se permite eliminar versiones de afirmaciones';
END$$

DELIMITER ;

CREATE OR REPLACE VIEW preverix_dia3.vista_afirmacion_actual AS
SELECT
  a.id,
  v.numero_version AS version_actual,
  v.fuente_id,
  v.sujeto,
  v.atributo,
  v.valor,
  v.texto_literal,
  v.estado_evidencia,
  v.vigencia,
  v.estado_evidencia_original,
  v.es_simulada,
  v.tipo_afirmacion,
  v.extraccion_corrida_id,
  v.estado_version,
  v.creada_en,
  f.tipo_fuente,
  f.codigo_demo,
  f.es_simulada AS fuente_es_simulada,
  f.procedencia,
  f.enlace,
  f.fecha_dato,
  f.fecha_consulta
FROM preverix_dia3.afirmacion AS a
JOIN preverix_dia3.afirmacion_version AS v
  ON v.afirmacion_id = a.id AND v.estado_version = 'vigente'
JOIN preverix_dia3.fuente AS f ON f.id = v.fuente_id;

CREATE OR REPLACE VIEW preverix_dia3.vista_afirmacion_vigencia AS
SELECT
  a.id,
  a.fuente_id,
  a.sujeto,
  a.atributo,
  a.valor,
  a.texto_literal,
  a.estado_evidencia,
  a.vigencia,
  a.version_actual,
  a.tipo_fuente,
  a.codigo_demo,
  a.es_simulada AS fuente_es_simulada,
  a.procedencia,
  a.enlace,
  a.fecha_dato,
  a.fecha_consulta,
  CASE
    WHEN a.fecha_dato IS NULL
      OR CURRENT_DATE > DATE_ADD(a.fecha_dato, INTERVAL 24 MONTH)
      THEN 'Vigencia pendiente'
    ELSE NULL
  END AS etiqueta_vigencia
FROM preverix_dia3.vista_afirmacion_actual AS a;

SELECT '004_dia4_instalada_en_definicion' AS resultado,
       DATABASE() AS base_seleccionada,
       'preverix_dia3' AS base_requerida;
