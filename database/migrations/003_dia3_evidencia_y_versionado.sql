-- Migracion incremental DIA 3 - PREVERIX
-- Repetible sobre la estructura anterior. No elimina tablas ni datos.
-- MariaDB/XAMPP 10.4.

USE preverix;

DROP PROCEDURE IF EXISTS preverix_add_column;
DROP PROCEDURE IF EXISTS preverix_add_index;
DROP PROCEDURE IF EXISTS preverix_add_constraint;

DELIMITER $$

CREATE PROCEDURE preverix_add_column(
  IN p_table VARCHAR(64),
  IN p_column VARCHAR(64),
  IN p_definition TEXT
)
BEGIN
  SET @exists_column = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = p_table
      AND COLUMN_NAME = p_column
  );
  IF @exists_column = 0 THEN
    SET @sql = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_definition);
    PREPARE stmt FROM @sql;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
  END IF;
END$$

CREATE PROCEDURE preverix_add_index(
  IN p_table VARCHAR(64),
  IN p_index VARCHAR(64),
  IN p_definition TEXT
)
BEGIN
  SET @exists_index = (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = p_table
      AND INDEX_NAME = p_index
  );
  IF @exists_index = 0 THEN
    SET @sql = CONCAT('ALTER TABLE `', p_table, '` ADD ', p_definition);
    PREPARE stmt FROM @sql;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
  END IF;
END$$

CREATE PROCEDURE preverix_add_constraint(
  IN p_table VARCHAR(64),
  IN p_constraint VARCHAR(64),
  IN p_definition TEXT
)
BEGIN
  SET @exists_constraint = (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = p_table
      AND CONSTRAINT_NAME = p_constraint
  );
  IF @exists_constraint = 0 THEN
    SET @sql = CONCAT('ALTER TABLE `', p_table, '` ADD CONSTRAINT `', p_constraint, '` ', p_definition);
    PREPARE stmt FROM @sql;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
  END IF;
END$$

DELIMITER ;

CALL preverix_add_column('fuente', 'origen', 'VARCHAR(255) NULL');
CALL preverix_add_column('fuente', 'origen_principal_id', 'INT UNSIGNED NULL');
CALL preverix_add_column('organizacion', 'es_simulada', 'BOOLEAN NOT NULL DEFAULT FALSE');
CALL preverix_add_column('cargo', 'es_simulado', 'BOOLEAN NOT NULL DEFAULT FALSE');
CALL preverix_add_column('cargo', 'codigo_demo', 'VARCHAR(64) NULL');
CALL preverix_add_column('afirmacion', 'estado_evidencia_original', 'VARCHAR(64) NULL');
CALL preverix_add_column('afirmacion_version', 'estado_evidencia_original', 'VARCHAR(64) NULL');

CALL preverix_add_index('fuente', 'idx_fuente_origen', 'INDEX idx_fuente_origen (origen)');
CALL preverix_add_index('fuente', 'idx_fuente_origen_principal', 'INDEX idx_fuente_origen_principal (origen_principal_id)');
CALL preverix_add_index('cargo', 'uq_cargo_codigo_demo', 'UNIQUE INDEX uq_cargo_codigo_demo (codigo_demo)');
CALL preverix_add_constraint(
  'fuente',
  'fk_fuente_origen_principal',
  'FOREIGN KEY (origen_principal_id) REFERENCES fuente(id) ON UPDATE RESTRICT ON DELETE RESTRICT'
);
CALL preverix_add_constraint(
  'cargo',
  'chk_cargo_demo',
  "CHECK ((es_simulado = FALSE AND codigo_demo IS NULL) OR (es_simulado = TRUE AND codigo_demo IS NOT NULL AND BINARY LEFT(codigo_demo, 5) = BINARY 'DEMO-' AND CHAR_LENGTH(TRIM(codigo_demo)) > 5 AND BINARY codigo_demo = BINARY TRIM(codigo_demo)))"
);
CALL preverix_add_constraint(
  'organizacion',
  'chk_organizacion_simulada',
  'CHECK (es_simulada IN (0, 1))'
);

ALTER TABLE fuente MODIFY fecha_dato DATE NULL;

-- Las identidades nuevas no se inventan:
-- oficiales: dominio real extraido de la URL; DEMO: identidad sintética DEMO.
UPDATE fuente
SET origen = CASE
  WHEN tipo_fuente = 'demo'
    THEN CONCAT('DEMO-ORIGEN-', codigo_demo)
  WHEN tipo_fuente = 'oficial' AND enlace IS NOT NULL
    THEN LOWER(SUBSTRING_INDEX(SUBSTRING_INDEX(enlace, '://', -1), '/', 1))
END
WHERE origen IS NULL
   OR CHAR_LENGTH(TRIM(origen)) = 0;

CREATE TABLE IF NOT EXISTS afirmacion_fuente (
  afirmacion_id INT UNSIGNED NOT NULL,
  fuente_id INT UNSIGNED NOT NULL,
  rol VARCHAR(100) NOT NULL DEFAULT 'respaldo',
  PRIMARY KEY (afirmacion_id, fuente_id),
  KEY idx_afirmacion_fuente_fuente (fuente_id),
  CONSTRAINT chk_afirmacion_fuente_rol CHECK (
    rol IN ('principal', 'respaldo', 'corroboracion')
  ),
  CONSTRAINT fk_afirmacion_fuente_afirmacion
    FOREIGN KEY (afirmacion_id) REFERENCES afirmacion (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_afirmacion_fuente_fuente
    FOREIGN KEY (fuente_id) REFERENCES fuente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CALL preverix_add_constraint(
  'afirmacion_fuente',
  'chk_afirmacion_fuente_rol',
  "CHECK (rol IN ('principal','respaldo','corroboracion'))"
);
CALL preverix_add_constraint(
  'afirmacion_fuente',
  'fk_afirmacion_fuente_afirmacion',
  'FOREIGN KEY (afirmacion_id) REFERENCES afirmacion(id) ON UPDATE RESTRICT ON DELETE RESTRICT'
);
CALL preverix_add_constraint(
  'afirmacion_fuente',
  'fk_afirmacion_fuente_fuente',
  'FOREIGN KEY (fuente_id) REFERENCES fuente(id) ON UPDATE RESTRICT ON DELETE RESTRICT'
);

-- Esta asociación conserva la fuente principal y no duplica filas.
INSERT INTO afirmacion_fuente (afirmacion_id, fuente_id, rol)
SELECT a.id, a.fuente_id, 'principal'
FROM afirmacion AS a
WHERE NOT EXISTS (
  SELECT 1
  FROM afirmacion_fuente AS af
  WHERE af.afirmacion_id = a.id
    AND af.fuente_id = a.fuente_id
);

-- Retira restricciones antiguas antes de normalizar ENUM/CHECK.
SET @old_check = (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'afirmacion'
    AND CONSTRAINT_NAME = 'chk_afirmacion_estados'
);
SET @sql = IF(@old_check > 0,
  'ALTER TABLE afirmacion DROP CONSTRAINT chk_afirmacion_estados',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @old_check = (
  SELECT COUNT(*)
  FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE()
    AND TABLE_NAME = 'afirmacion_version'
    AND CONSTRAINT_NAME = 'chk_afirmacion_version_estados'
);
SET @sql = IF(@old_check > 0,
  'ALTER TABLE afirmacion_version DROP CONSTRAINT chk_afirmacion_version_estados',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Fase intermedia: acepta valores anteriores y nuevos para conservar datos.
ALTER TABLE afirmacion
  MODIFY estado_evidencia ENUM(
    'verificado_oficial',
    'corroborado',
    'no_verificado',
    'sugerido_por_preverix',
    'parcial',
    'historico',
    'sin_evidencia',
    'confirmado_por_el_cliente',
    'declarado_por_el_profesional',
    'corroborado_por_fuentes_independientes',
    'reportado_por_tercero',
    'pendiente_o_en_conflicto',
    'validado_por_el_usuario'
  ) NOT NULL DEFAULT 'pendiente_o_en_conflicto',
  MODIFY vigencia ENUM(
    'vigente',
    'historica',
    'indeterminada',
    'vigente_con_evidencia',
    'vigencia_pendiente',
    'historico'
  ) NOT NULL DEFAULT 'vigencia_pendiente';

ALTER TABLE afirmacion_version
  MODIFY estado_evidencia ENUM(
    'verificado_oficial',
    'corroborado',
    'no_verificado',
    'sugerido_por_preverix',
    'parcial',
    'historico',
    'sin_evidencia',
    'confirmado_por_el_cliente',
    'declarado_por_el_profesional',
    'corroborado_por_fuentes_independientes',
    'reportado_por_tercero',
    'pendiente_o_en_conflicto',
    'validado_por_el_usuario'
  ) NOT NULL,
  MODIFY vigencia ENUM(
    'vigente',
    'historica',
    'indeterminada',
    'vigente_con_evidencia',
    'vigencia_pendiente',
    'historico'
  ) NOT NULL;

-- Mapeo documentado:
-- verificado_oficial/corroborado/historico/otros estados sin equivalencia exacta
-- se conservan en estado_evidencia_original y pasan a pendiente_o_en_conflicto.
-- corroborado solo conserva el nuevo estado si las fuentes actuales tienen
-- dos identidades de origen principal distintas; si falta origen, queda pendiente.
UPDATE afirmacion
SET estado_evidencia_original = CASE
      WHEN estado_evidencia IN (
        'verificado_oficial',
        'corroborado',
        'no_verificado',
        'parcial',
        'historico',
        'sin_evidencia'
      ) THEN estado_evidencia
      ELSE estado_evidencia_original
    END,
    estado_evidencia = CASE
      WHEN estado_evidencia = 'sugerido_por_preverix'
        THEN 'sugerido_por_preverix'
      WHEN estado_evidencia = 'corroborado'
       AND (
         SELECT COUNT(DISTINCT CASE
           WHEN f.origen_principal_id IS NOT NULL
             THEN CONCAT('P:', f.origen_principal_id)
           ELSE CONCAT('O:', LOWER(TRIM(f.origen)))
         END)
         FROM afirmacion_fuente AS af
         JOIN fuente AS f ON f.id = af.fuente_id
         WHERE af.afirmacion_id = afirmacion.id
           AND f.origen IS NOT NULL
           AND CHAR_LENGTH(TRIM(f.origen)) > 0
       ) >= 2
        THEN 'corroborado_por_fuentes_independientes'
      ELSE 'pendiente_o_en_conflicto'
    END,
    vigencia = CASE
      WHEN vigencia = 'vigente' THEN 'vigente_con_evidencia'
      WHEN vigencia = 'historica' THEN 'historico'
      WHEN vigencia = 'indeterminada' THEN 'vigencia_pendiente'
      ELSE vigencia
    END
WHERE estado_evidencia IN (
  'verificado_oficial',
  'corroborado',
  'no_verificado',
  'sugerido_por_preverix',
  'parcial',
  'historico',
 'sin_evidencia'
) OR vigencia IN ('vigente', 'historica', 'indeterminada');

UPDATE afirmacion_version
SET estado_evidencia_original = CASE
      WHEN estado_evidencia IN (
        'verificado_oficial',
        'corroborado',
        'no_verificado',
        'parcial',
        'historico',
        'sin_evidencia'
      ) THEN estado_evidencia
      ELSE estado_evidencia_original
    END,
    estado_evidencia = CASE
      WHEN estado_evidencia = 'sugerido_por_preverix'
        THEN 'sugerido_por_preverix'
      ELSE 'pendiente_o_en_conflicto'
    END,
    vigencia = CASE
      WHEN vigencia = 'vigente' THEN 'vigente_con_evidencia'
      WHEN vigencia = 'historica' THEN 'historico'
      WHEN vigencia = 'indeterminada' THEN 'vigencia_pendiente'
      ELSE vigencia
    END
WHERE estado_evidencia IN (
  'verificado_oficial',
  'corroborado',
  'no_verificado',
  'parcial',
  'historico',
  'sin_evidencia'
) OR vigencia IN ('vigente', 'historica', 'indeterminada');

ALTER TABLE afirmacion
  MODIFY estado_evidencia ENUM(
    'confirmado_por_el_cliente',
    'declarado_por_el_profesional',
    'corroborado_por_fuentes_independientes',
    'reportado_por_tercero',
    'sugerido_por_preverix',
    'pendiente_o_en_conflicto',
    'validado_por_el_usuario'
  ) NOT NULL DEFAULT 'pendiente_o_en_conflicto',
  MODIFY vigencia ENUM(
    'vigente_con_evidencia',
    'vigencia_pendiente',
    'historico'
  ) NOT NULL DEFAULT 'vigencia_pendiente';

ALTER TABLE afirmacion_version
  MODIFY estado_evidencia ENUM(
    'confirmado_por_el_cliente',
    'declarado_por_el_profesional',
    'corroborado_por_fuentes_independientes',
    'reportado_por_tercero',
    'sugerido_por_preverix',
    'pendiente_o_en_conflicto',
    'validado_por_el_usuario'
  ) NOT NULL,
  MODIFY vigencia ENUM(
    'vigente_con_evidencia',
    'vigencia_pendiente',
    'historico'
  ) NOT NULL;

CALL preverix_add_constraint(
  'afirmacion',
  'chk_afirmacion_estados',
  "CHECK (estado_evidencia IN ('confirmado_por_el_cliente','declarado_por_el_profesional','corroborado_por_fuentes_independientes','reportado_por_tercero','sugerido_por_preverix','pendiente_o_en_conflicto','validado_por_el_usuario') AND vigencia IN ('vigente_con_evidencia','vigencia_pendiente','historico'))"
);
CALL preverix_add_constraint(
  'afirmacion_version',
  'chk_afirmacion_version_estados',
  "CHECK (estado_evidencia IN ('confirmado_por_el_cliente','declarado_por_el_profesional','corroborado_por_fuentes_independientes','reportado_por_tercero','sugerido_por_preverix','pendiente_o_en_conflicto','validado_por_el_usuario') AND vigencia IN ('vigente_con_evidencia','vigencia_pendiente','historico') AND estado_version IN ('vigente','historico'))"
);

DELIMITER $$

DROP TRIGGER IF EXISTS trg_preverix_fuente_before_insert$$
CREATE TRIGGER trg_preverix_fuente_before_insert
BEFORE INSERT ON fuente
FOR EACH ROW
BEGIN
  IF NEW.tipo_fuente = 'demo' THEN
    SET NEW.origen = CONCAT('DEMO-ORIGEN-', NEW.codigo_demo);
  ELSEIF NEW.tipo_fuente = 'oficial' AND NEW.enlace IS NOT NULL THEN
    SET NEW.origen = LOWER(SUBSTRING_INDEX(SUBSTRING_INDEX(NEW.enlace, '://', -1), '/', 1));
  ELSE
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Toda fuente debe tener una identidad de origen';
  END IF;
END$$

DROP TRIGGER IF EXISTS trg_preverix_fuente_before_update$$
CREATE TRIGGER trg_preverix_fuente_before_update
BEFORE UPDATE ON fuente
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
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Las fuentes son inmutables; registre una fuente nueva';
  END IF;
END$$

DROP TRIGGER IF EXISTS trg_preverix_cargo_fuente_before_insert$$
CREATE TRIGGER trg_preverix_cargo_fuente_before_insert
BEFORE INSERT ON cargo
FOR EACH ROW
BEGIN
  IF NEW.es_simulado = FALSE AND NOT EXISTS (
    SELECT 1 FROM fuente WHERE id = NEW.fuente_id AND tipo_fuente = 'oficial'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El cargo requiere una fuente oficial';
  END IF;
  IF NEW.es_simulado = TRUE AND NOT EXISTS (
    SELECT 1 FROM fuente WHERE id = NEW.fuente_id AND tipo_fuente = 'demo'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El cargo simulado requiere una fuente DEMO';
  END IF;
  IF NEW.es_simulado = TRUE AND NEW.sede_id IS NOT NULL
     AND NOT EXISTS (
       SELECT 1
       FROM sede AS s
       JOIN organizacion AS o ON o.id = s.organizacion_id
       WHERE s.id = NEW.sede_id AND o.es_simulada = TRUE
     ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El cargo DEMO no puede asociarse a una organizacion real';
  END IF;
END$$

DROP TRIGGER IF EXISTS trg_preverix_cargo_fuente_before_update$$
CREATE TRIGGER trg_preverix_cargo_fuente_before_update
BEFORE UPDATE ON cargo
FOR EACH ROW
BEGIN
  IF NEW.es_simulado = FALSE AND NOT EXISTS (
    SELECT 1 FROM fuente WHERE id = NEW.fuente_id AND tipo_fuente = 'oficial'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El cargo requiere una fuente oficial';
  END IF;
  IF NEW.es_simulado = TRUE AND NOT EXISTS (
    SELECT 1 FROM fuente WHERE id = NEW.fuente_id AND tipo_fuente = 'demo'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El cargo simulado requiere una fuente DEMO';
  END IF;
  IF NEW.es_simulado = TRUE AND NEW.sede_id IS NOT NULL
     AND NOT EXISTS (
       SELECT 1
       FROM sede AS s
       JOIN organizacion AS o ON o.id = s.organizacion_id
       WHERE s.id = NEW.sede_id AND o.es_simulada = TRUE
     ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El cargo DEMO no puede asociarse a una organizacion real';
  END IF;
END$$

DROP TRIGGER IF EXISTS trg_preverix_afirmacion_fuente_before_insert$$
CREATE TRIGGER trg_preverix_afirmacion_fuente_before_insert
BEFORE INSERT ON afirmacion_fuente
FOR EACH ROW
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM fuente
    WHERE id = NEW.fuente_id
      AND origen IS NOT NULL
      AND CHAR_LENGTH(TRIM(origen)) > 0
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Toda fuente asociada debe tener identidad de origen';
  END IF;
END$$

DROP TRIGGER IF EXISTS trg_preverix_afirmacion_before_insert$$
CREATE TRIGGER trg_preverix_afirmacion_before_insert
BEFORE INSERT ON afirmacion
FOR EACH ROW
BEGIN
  IF NOT EXISTS (
    SELECT 1
    FROM fuente
    WHERE id = NEW.fuente_id
      AND tipo_fuente = 'oficial'
      AND enlace IS NOT NULL
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Toda afirmacion requiere una fuente oficial con URL';
  END IF;
  IF NEW.estado_evidencia = 'corroborado_por_fuentes_independientes' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Corroborado requiere al menos dos fuentes de orígenes independientes';
  END IF;
  SET NEW.version_actual = 1;
END$$

DROP TRIGGER IF EXISTS trg_preverix_afirmacion_after_insert$$
CREATE TRIGGER trg_preverix_afirmacion_after_insert
AFTER INSERT ON afirmacion
FOR EACH ROW
BEGIN
  INSERT INTO afirmacion_fuente (afirmacion_id, fuente_id, rol)
  VALUES (NEW.id, NEW.fuente_id, 'principal');

  INSERT INTO afirmacion_version (
    afirmacion_id, numero_version, fuente_id, sujeto, atributo,
    valor, texto_literal, estado_evidencia, vigencia, estado_version
  )
  VALUES (
    NEW.id, NEW.version_actual, NEW.fuente_id, NEW.sujeto, NEW.atributo,
    NEW.valor, NEW.texto_literal, NEW.estado_evidencia, NEW.vigencia, 'vigente'
  );
END$$

DROP TRIGGER IF EXISTS trg_preverix_afirmacion_before_update$$
CREATE TRIGGER trg_preverix_afirmacion_before_update
BEFORE UPDATE ON afirmacion
FOR EACH ROW
BEGIN
  IF NOT (NEW.id <=> OLD.id) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El identificador de una afirmacion no se puede modificar';
  END IF;

  IF NOT (
    NEW.fuente_id <=> OLD.fuente_id
    AND NEW.sujeto <=> OLD.sujeto
    AND NEW.atributo <=> OLD.atributo
    AND NEW.valor <=> OLD.valor
    AND NEW.texto_literal <=> OLD.texto_literal
    AND NEW.estado_evidencia <=> OLD.estado_evidencia
    AND NEW.vigencia <=> OLD.vigencia
  ) THEN
    SET NEW.version_actual = OLD.version_actual + 1;
  ELSE
    SET NEW.version_actual = OLD.version_actual;
  END IF;

  IF NEW.version_actual > OLD.version_actual AND NOT EXISTS (
    SELECT 1
    FROM afirmacion_version
    WHERE afirmacion_id = OLD.id
      AND numero_version = OLD.version_actual
      AND estado_version = 'vigente'
      AND fuente_id = OLD.fuente_id
      AND sujeto <=> OLD.sujeto
      AND atributo <=> OLD.atributo
      AND valor <=> OLD.valor
      AND texto_literal <=> OLD.texto_literal
      AND estado_evidencia <=> OLD.estado_evidencia
      AND vigencia <=> OLD.vigencia
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La version vigente no coincide con el registro actual';
  END IF;

  IF NOT EXISTS (
    SELECT 1
    FROM fuente
    WHERE id = NEW.fuente_id
      AND tipo_fuente = 'oficial'
      AND enlace IS NOT NULL
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Toda afirmacion requiere una fuente oficial con URL';
  END IF;

  IF NEW.estado_evidencia = 'corroborado_por_fuentes_independientes'
     AND (
       SELECT COUNT(DISTINCT CASE
         WHEN f.origen_principal_id IS NOT NULL
           THEN CONCAT('P:', f.origen_principal_id)
         ELSE CONCAT('O:', LOWER(TRIM(f.origen)))
       END)
       FROM afirmacion_fuente AS af
       JOIN fuente AS f ON f.id = af.fuente_id
       WHERE af.afirmacion_id = NEW.id
         AND f.origen IS NOT NULL
         AND CHAR_LENGTH(TRIM(f.origen)) > 0
     ) < 2 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Corroborado requiere dos orígenes principales distintos';
  END IF;
END$$

DROP TRIGGER IF EXISTS trg_preverix_afirmacion_fuente_before_delete$$
CREATE TRIGGER trg_preverix_afirmacion_fuente_before_delete
BEFORE DELETE ON afirmacion_fuente
FOR EACH ROW
BEGIN
  IF EXISTS (
    SELECT 1
    FROM afirmacion
    WHERE id = OLD.afirmacion_id
      AND estado_evidencia = 'corroborado_por_fuentes_independientes'
  ) AND (
    SELECT COUNT(DISTINCT CASE
      WHEN f.origen_principal_id IS NOT NULL
        THEN CONCAT('P:', f.origen_principal_id)
      ELSE CONCAT('O:', LOWER(TRIM(f.origen)))
    END)
    FROM afirmacion_fuente AS af
    JOIN fuente AS f ON f.id = af.fuente_id
    WHERE af.afirmacion_id = OLD.afirmacion_id
      AND af.fuente_id <> OLD.fuente_id
      AND f.origen IS NOT NULL
      AND CHAR_LENGTH(TRIM(f.origen)) > 0
  ) < 2 THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'No se puede retirar una fuente de una afirmacion corroborada';
  END IF;
END$$

DELIMITER ;

CREATE OR REPLACE VIEW vista_afirmacion_vigencia AS
SELECT
  a.id,
  a.fuente_id,
  a.sujeto,
  a.atributo,
  a.valor,
  a.texto_literal,
  a.estado_evidencia,
  a.estado_evidencia_original,
  a.vigencia,
  a.version_actual,
  f.tipo_fuente,
  f.codigo_demo,
  f.enlace,
  f.origen,
  f.origen_principal_id,
  f.fecha_dato,
  f.fecha_consulta,
  CASE
    WHEN f.fecha_dato IS NOT NULL
     AND CURRENT_DATE > DATE_ADD(f.fecha_dato, INTERVAL 24 MONTH)
      THEN 'Vigencia pendiente'
    ELSE NULL
  END AS etiqueta_vigencia
FROM afirmacion AS a
INNER JOIN fuente AS f ON f.id = a.fuente_id;

DROP PROCEDURE IF EXISTS preverix_add_column;
DROP PROCEDURE IF EXISTS preverix_add_index;
DROP PROCEDURE IF EXISTS preverix_add_constraint;
