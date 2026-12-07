CREATE DATABASE IF NOT EXISTS preverix_dia3
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE preverix_dia3;

-- «Vigencia pendiente» es una etiqueta de consulta, no un valor almacenado:
-- CASE WHEN CURRENT_DATE > DATE_ADD(f.fecha_dato, INTERVAL 24 MONTH)
--      THEN 'Vigencia pendiente' END AS etiqueta_vigencia

CREATE TABLE IF NOT EXISTS fuente (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tipo_fuente ENUM('oficial', 'demo') NOT NULL,
  codigo_demo VARCHAR(64) NULL,
  enlace VARCHAR(2048) NULL,
  fecha_consulta DATE NOT NULL,
  fecha_dato DATE NULL,
  origen VARCHAR(255) NULL,
  origen_principal_id INT UNSIGNED NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_fuente_codigo_demo (codigo_demo),
  KEY idx_fuente_fecha_dato (fecha_dato),
  KEY idx_fuente_fecha_consulta (fecha_consulta),
  KEY idx_fuente_origen (origen),
  KEY idx_fuente_origen_principal (origen_principal_id),
  CONSTRAINT chk_fuente_url CHECK (
    enlace IS NULL OR enlace REGEXP '^https?://[^[:space:]]+$'
  ),
  CONSTRAINT chk_fuente_tipo CHECK (
    (
      tipo_fuente = 'oficial'
      AND enlace IS NOT NULL
      AND codigo_demo IS NULL
    )
    OR (
      tipo_fuente = 'demo'
      AND enlace IS NULL
      AND codigo_demo IS NOT NULL
      AND BINARY LEFT(codigo_demo, 5) = BINARY 'DEMO-'
      AND CHAR_LENGTH(TRIM(codigo_demo)) > 5
      AND BINARY codigo_demo = BINARY TRIM(codigo_demo)
    )
  ),
  CONSTRAINT chk_fuente_fechas CHECK (
    fecha_consulta <> '0000-00-00'
    AND (fecha_dato IS NULL OR fecha_dato <> '0000-00-00')
  ),
  CONSTRAINT fk_fuente_origen_principal
    FOREIGN KEY (origen_principal_id) REFERENCES fuente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS organizacion (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  es_simulada BOOLEAN NOT NULL DEFAULT FALSE,
  razon_social VARCHAR(255) NOT NULL,
  nombre_comercial VARCHAR(255) NULL,
  alias_espanol VARCHAR(255) NULL,
  alias_ingles VARCHAR(255) NULL,
  dominio_oficial VARCHAR(253) NULL,
  fuente_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_organizacion_fuente (fuente_id),
  CONSTRAINT chk_organizacion_simulada CHECK (es_simulada IN (0, 1)),
  CONSTRAINT chk_organizacion_nombres CHECK (
    CHAR_LENGTH(TRIM(razon_social)) > 0
    AND (nombre_comercial IS NULL OR CHAR_LENGTH(TRIM(nombre_comercial)) > 0)
    AND (alias_espanol IS NULL OR CHAR_LENGTH(TRIM(alias_espanol)) > 0)
    AND (alias_ingles IS NULL OR CHAR_LENGTH(TRIM(alias_ingles)) > 0)
    AND (dominio_oficial IS NULL OR CHAR_LENGTH(TRIM(dominio_oficial)) > 0)
  ),
  CONSTRAINT fk_organizacion_fuente
    FOREIGN KEY (fuente_id) REFERENCES fuente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sede (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  organizacion_id INT UNSIGNED NOT NULL,
  nombre VARCHAR(255) NOT NULL,
  fuente_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_sede_organizacion (organizacion_id),
  KEY idx_sede_fuente (fuente_id),
  CONSTRAINT fk_sede_organizacion
    FOREIGN KEY (organizacion_id) REFERENCES organizacion (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_sede_fuente
    FOREIGN KEY (fuente_id) REFERENCES fuente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cargo (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  es_simulado BOOLEAN NOT NULL DEFAULT FALSE,
  codigo_demo VARCHAR(64) NULL,
  titulo_original VARCHAR(500) NOT NULL,
  idioma VARCHAR(50) NOT NULL,
  titulo_traduccion VARCHAR(500) NULL,
  familia ENUM(
    'Compras de bienes',
    'Contratos',
    'Usuario técnico (Mantenimiento / Planta)'
  ) NULL,
  nivel ENUM(
    'Gerencia',
    'Jefatura / Superintendencia',
    'Profesional'
  ) NULL,
  sede_id INT UNSIGNED NULL,
  fuente_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cargo_codigo_demo (codigo_demo),
  KEY idx_cargo_sede (sede_id),
  KEY idx_cargo_fuente (fuente_id),
  CONSTRAINT chk_cargo_demo CHECK (
    (
      es_simulado = FALSE
      AND codigo_demo IS NULL
    )
    OR (
      es_simulado = TRUE
      AND codigo_demo IS NOT NULL
      AND BINARY LEFT(codigo_demo, 5) = BINARY 'DEMO-'
      AND CHAR_LENGTH(TRIM(codigo_demo)) > 5
      AND BINARY codigo_demo = BINARY TRIM(codigo_demo)
    )
  ),
  CONSTRAINT chk_cargo_familia_nivel CHECK (
    (familia IS NULL OR familia IN (
      'Compras de bienes',
      'Contratos',
      'Usuario técnico (Mantenimiento / Planta)'
    ))
    AND (nivel IS NULL OR nivel IN (
      'Gerencia',
      'Jefatura / Superintendencia',
      'Profesional'
    ))
  ),
  CONSTRAINT fk_cargo_sede
    FOREIGN KEY (sede_id) REFERENCES sede (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_cargo_fuente
    FOREIGN KEY (fuente_id) REFERENCES fuente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS persona (
  id VARCHAR(64) NOT NULL,
  es_simulada BOOLEAN NOT NULL,
  nombre_ficticio VARCHAR(255) NULL,
  nombre_publicado VARCHAR(255) NULL,
  fuente_id INT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY idx_persona_fuente (fuente_id),
  CONSTRAINT chk_persona_es_simulada CHECK (es_simulada IN (0, 1)),
  CONSTRAINT chk_demo CHECK (
    es_simulada = FALSE
    OR (
      BINARY LEFT(id, 5) = BINARY 'DEMO-'
      AND nombre_ficticio IS NOT NULL
      AND CHAR_LENGTH(TRIM(nombre_ficticio)) > 0
      AND nombre_publicado IS NULL
    )
  ),
  CONSTRAINT chk_publica CHECK (
    es_simulada = TRUE
    OR (
      BINARY LEFT(id, 4) = BINARY 'PUB-'
      AND nombre_publicado IS NOT NULL
      AND CHAR_LENGTH(TRIM(nombre_publicado)) > 0
      AND nombre_ficticio IS NULL
      AND fuente_id IS NOT NULL
    )
  ),
  CONSTRAINT fk_persona_fuente
    FOREIGN KEY (fuente_id) REFERENCES fuente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vinculo (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  organizacion_id INT UNSIGNED NOT NULL,
  persona_id VARCHAR(64) NOT NULL,
  cargo_id INT UNSIGNED NULL,
  rol VARCHAR(255) NULL,
  fecha_inicio DATE NULL,
  fecha_fin DATE NULL,
  fuente_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_vinculo_organizacion (organizacion_id),
  KEY idx_vinculo_persona (persona_id),
  KEY idx_vinculo_cargo (cargo_id),
  KEY idx_vinculo_fuente (fuente_id),
  CONSTRAINT fk_vinculo_organizacion
    FOREIGN KEY (organizacion_id) REFERENCES organizacion (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_vinculo_persona
    FOREIGN KEY (persona_id) REFERENCES persona (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_vinculo_cargo
    FOREIGN KEY (cargo_id) REFERENCES cargo (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_vinculo_fuente
    FOREIGN KEY (fuente_id) REFERENCES fuente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS afirmacion (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  fuente_id INT UNSIGNED NOT NULL,
  sujeto VARCHAR(500) NOT NULL,
  atributo VARCHAR(500) NOT NULL,
  valor VARCHAR(1000) NOT NULL,
  texto_literal TEXT NOT NULL,
  estado_evidencia ENUM(
    'confirmado_por_el_cliente',
    'declarado_por_el_profesional',
    'corroborado_por_fuentes_independientes',
    'reportado_por_tercero',
    'sugerido_por_preverix',
    'pendiente_o_en_conflicto',
    'validado_por_el_usuario'
  ) NOT NULL DEFAULT 'pendiente_o_en_conflicto',
  vigencia ENUM(
    'vigente_con_evidencia',
    'vigencia_pendiente',
    'historico'
  ) NOT NULL DEFAULT 'vigencia_pendiente',
  estado_evidencia_original VARCHAR(64) NULL,
  version_actual INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_afirmacion_fuente (fuente_id),
  KEY idx_afirmacion_estado_vigencia (estado_evidencia, vigencia),
  CONSTRAINT chk_version CHECK (version_actual >= 1),
  CONSTRAINT chk_afirmacion_estados CHECK (
    estado_evidencia IN (
      'confirmado_por_el_cliente',
      'declarado_por_el_profesional',
      'corroborado_por_fuentes_independientes',
      'reportado_por_tercero',
      'sugerido_por_preverix',
      'pendiente_o_en_conflicto',
      'validado_por_el_usuario'
    )
    AND vigencia IN (
      'vigente_con_evidencia',
      'vigencia_pendiente',
      'historico'
    )
  ),
  CONSTRAINT chk_afirmacion_contenido CHECK (
    CHAR_LENGTH(TRIM(sujeto)) > 0
    AND CHAR_LENGTH(TRIM(atributo)) > 0
    AND CHAR_LENGTH(TRIM(valor)) > 0
    AND CHAR_LENGTH(TRIM(texto_literal)) > 0
  ),
  CONSTRAINT fk_afirmacion_fuente
    FOREIGN KEY (fuente_id) REFERENCES fuente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS afirmacion_version (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  afirmacion_id INT UNSIGNED NOT NULL,
  numero_version INT UNSIGNED NOT NULL,
  fuente_id INT UNSIGNED NOT NULL,
  sujeto VARCHAR(500) NOT NULL,
  atributo VARCHAR(500) NOT NULL,
  valor VARCHAR(1000) NOT NULL,
  texto_literal TEXT NOT NULL,
  estado_evidencia ENUM(
    'confirmado_por_el_cliente',
    'declarado_por_el_profesional',
    'corroborado_por_fuentes_independientes',
    'reportado_por_tercero',
    'sugerido_por_preverix',
    'pendiente_o_en_conflicto',
    'validado_por_el_usuario'
  ) NOT NULL,
  vigencia ENUM(
    'vigente_con_evidencia',
    'vigencia_pendiente',
    'historico'
  ) NOT NULL,
  estado_evidencia_original VARCHAR(64) NULL,
  estado_version ENUM('vigente', 'historico') NOT NULL,
  creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_afirmacion_version_numero (afirmacion_id, numero_version),
  KEY idx_afirmacion_version_estado (estado_evidencia, vigencia),
  KEY idx_afirmacion_version_ciclo (afirmacion_id, estado_version),
  CONSTRAINT chk_afirmacion_version_numero CHECK (numero_version >= 1),
  CONSTRAINT chk_afirmacion_version_estados CHECK (
    estado_evidencia IN (
      'confirmado_por_el_cliente',
      'declarado_por_el_profesional',
      'corroborado_por_fuentes_independientes',
      'reportado_por_tercero',
      'sugerido_por_preverix',
      'pendiente_o_en_conflicto',
      'validado_por_el_usuario'
    )
    AND vigencia IN (
      'vigente_con_evidencia',
      'vigencia_pendiente',
      'historico'
    )
    AND estado_version IN ('vigente', 'historico')
  ),
  CONSTRAINT fk_afirmacion_version_afirmacion
    FOREIGN KEY (afirmacion_id) REFERENCES afirmacion (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_afirmacion_version_fuente
    FOREIGN KEY (fuente_id) REFERENCES fuente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS expediente (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cliente_organizacion_id INT UNSIGNED NOT NULL,
  pais VARCHAR(100) NOT NULL,
  oferta VARCHAR(500) NOT NULL,
  objetivo TEXT NOT NULL,
  ruta ENUM('R00', 'R01') NOT NULL,
  estado ENUM('activo', 'pausado', 'cerrado') NOT NULL DEFAULT 'activo',
  version_actual INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  CONSTRAINT chk_expediente_version CHECK (version_actual >= 1),
  CONSTRAINT chk_expediente_estados CHECK (
    ruta IN ('R00', 'R01')
    AND estado IN ('activo', 'pausado', 'cerrado')
  ),
  CONSTRAINT chk_expediente_datos_ficha CHECK (
    CHAR_LENGTH(TRIM(pais)) > 0
    AND CHAR_LENGTH(TRIM(oferta)) > 0
    AND CHAR_LENGTH(TRIM(objetivo)) > 0
  ),
  KEY idx_expediente_cliente (cliente_organizacion_id),
  CONSTRAINT fk_expediente_cliente
    FOREIGN KEY (cliente_organizacion_id) REFERENCES organizacion (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS expediente_version (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  expediente_id INT UNSIGNED NOT NULL,
  numero_version INT UNSIGNED NOT NULL,
  cliente_organizacion_id INT UNSIGNED NOT NULL,
  pais VARCHAR(100) NOT NULL,
  oferta VARCHAR(500) NOT NULL,
  objetivo TEXT NOT NULL,
  ruta ENUM('R00', 'R01') NOT NULL,
  estado_expediente ENUM('activo', 'pausado', 'cerrado') NOT NULL,
  estado_version ENUM('vigente', 'historico') NOT NULL,
  creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_expediente_version_numero (expediente_id, numero_version),
  KEY idx_expediente_version_estado (expediente_id, estado_version),
  CONSTRAINT chk_expediente_version_numero CHECK (numero_version >= 1),
  CONSTRAINT chk_expediente_version_estados CHECK (
    ruta IN ('R00', 'R01')
    AND estado_expediente IN ('activo', 'pausado', 'cerrado')
    AND estado_version IN ('vigente', 'historico')
  ),
  CONSTRAINT fk_expediente_version_expediente
    FOREIGN KEY (expediente_id) REFERENCES expediente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_expediente_version_cliente
    FOREIGN KEY (cliente_organizacion_id) REFERENCES organizacion (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS expediente_decision (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  expediente_id INT UNSIGNED NOT NULL,
  decision TEXT NOT NULL,
  autor VARCHAR(255) NOT NULL,
  fecha DATE NOT NULL,
  PRIMARY KEY (id),
  KEY idx_expediente_decision_fecha (expediente_id, fecha),
  CONSTRAINT fk_expediente_decision_expediente
    FOREIGN KEY (expediente_id) REFERENCES expediente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS celda_matriz (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  expediente_id INT UNSIGNED NOT NULL,
  dimension VARCHAR(100) NOT NULL,
  celda VARCHAR(255) NOT NULL,
  afirmacion_id INT UNSIGNED NULL,
  estado_cobertura ENUM(
    'pendiente',
    'evidencia_registrada',
    'vacio_declarado'
  ) NOT NULL DEFAULT 'pendiente',
  es_critica BOOLEAN NOT NULL DEFAULT FALSE,
  busqueda_planificada_completada BOOLEAN NOT NULL DEFAULT FALSE,
  PRIMARY KEY (id),
  UNIQUE KEY uq_celda_matriz_expediente (expediente_id, dimension, celda),
  KEY idx_celda_matriz_afirmacion (afirmacion_id),
  KEY idx_celda_matriz_auditoria (
    expediente_id,
    estado_cobertura,
    es_critica,
    busqueda_planificada_completada
  ),
  CONSTRAINT chk_celda_matriz_booleanos CHECK (
    es_critica IN (0, 1)
    AND busqueda_planificada_completada IN (0, 1)
  ),
  CONSTRAINT chk_celda_matriz_dimension CHECK (
    dimension IN ('Gerencia', 'Jefatura / Superintendencia', 'Profesional')
  ),
  CONSTRAINT chk_celda_matriz_familia CHECK (
    celda IN (
      'Compras de bienes',
      'Contratos',
      'Usuario técnico (Mantenimiento / Planta)'
    )
  ),
  CONSTRAINT chk_celda_matriz_cobertura CHECK (
    estado_cobertura IN (
      'pendiente',
      'evidencia_registrada',
      'vacio_declarado'
    )
    AND (
      (
        estado_cobertura = 'pendiente'
        AND afirmacion_id IS NULL
        AND busqueda_planificada_completada = FALSE
      )
      OR (
        estado_cobertura = 'evidencia_registrada'
        AND afirmacion_id IS NOT NULL
      )
      OR (
        estado_cobertura = 'vacio_declarado'
        AND afirmacion_id IS NULL
        AND busqueda_planificada_completada = TRUE
      )
    )
  ),
  CONSTRAINT fk_celda_matriz_expediente
    FOREIGN KEY (expediente_id) REFERENCES expediente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_celda_matriz_afirmacion
    FOREIGN KEY (afirmacion_id) REFERENCES afirmacion (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resultado_parcial (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  expediente_id INT UNSIGNED NOT NULL,
  causa VARCHAR(500) NOT NULL,
  declarada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_resultado_parcial_expediente_fecha (expediente_id, declarada_en),
  CONSTRAINT fk_resultado_parcial_expediente
    FOREIGN KEY (expediente_id) REFERENCES expediente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plan_accion (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  expediente_id INT UNSIGNED NOT NULL,
  ruta ENUM('R00', 'R01') NOT NULL,
  generada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_plan_accion_expediente_fecha (expediente_id, generada_en),
  CONSTRAINT chk_plan_accion_ruta CHECK (ruta IN ('R00', 'R01')),
  CONSTRAINT fk_plan_accion_expediente
    FOREIGN KEY (expediente_id) REFERENCES expediente (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS accion (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  plan_accion_id INT UNSIGNED NOT NULL,
  paso TEXT NOT NULL,
  cargo_id INT UNSIGNED NULL,
  canal VARCHAR(255) NULL,
  pertinencia VARCHAR(500) NULL,
  confianza VARCHAR(500) NULL,
  estado ENUM(
    'pendiente',
    'en_gestion',
    'completado',
    'bloqueado',
    'no_requerido'
  ) NOT NULL DEFAULT 'pendiente',
  PRIMARY KEY (id),
  KEY idx_accion_plan_estado (plan_accion_id, estado),
  KEY idx_accion_cargo (cargo_id),
  CONSTRAINT chk_accion_estado CHECK (
    estado IN ('pendiente', 'en_gestion', 'completado', 'bloqueado', 'no_requerido')
  ),
  CONSTRAINT fk_accion_plan_accion
    FOREIGN KEY (plan_accion_id) REFERENCES plan_accion (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_accion_cargo
    FOREIGN KEY (cargo_id) REFERENCES cargo (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS accion_afirmacion (
  accion_id INT UNSIGNED NOT NULL,
  afirmacion_id INT UNSIGNED NOT NULL,
  tipo_respaldo ENUM(
    'existencia_area_interes',
    'relacion_compra',
    'relacion_especificacion_tecnica',
    'relacion_recepcion'
  ) NOT NULL,
  PRIMARY KEY (accion_id, afirmacion_id),
  KEY idx_accion_afirmacion_tipo (accion_id, tipo_respaldo),
  KEY idx_accion_afirmacion_afirmacion (afirmacion_id),
  CONSTRAINT chk_accion_afirmacion_tipo CHECK (
    tipo_respaldo IN (
      'existencia_area_interes',
      'relacion_compra',
      'relacion_especificacion_tecnica',
      'relacion_recepcion'
    )
  ),
  CONSTRAINT fk_accion_afirmacion_accion
    FOREIGN KEY (accion_id) REFERENCES accion (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_accion_afirmacion_afirmacion
    FOREIGN KEY (afirmacion_id) REFERENCES afirmacion (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plan_accion_bloqueo (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  plan_accion_id INT UNSIGNED NOT NULL,
  tipo_intento VARCHAR(100) NOT NULL,
  intento_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_plan_accion_bloqueo_fecha (plan_accion_id, intento_en),
  CONSTRAINT fk_plan_accion_bloqueo_plan
    FOREIGN KEY (plan_accion_id) REFERENCES plan_accion (id)
    ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE OR REPLACE VIEW vista_afirmacion_vigencia AS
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
  f.tipo_fuente,
  f.codigo_demo,
  f.enlace,
  f.fecha_dato,
  f.fecha_consulta,
  CASE
    WHEN f.fecha_dato IS NULL OR CURRENT_DATE > DATE_ADD(f.fecha_dato, INTERVAL 24 MONTH)
      THEN 'Vigencia pendiente'
    ELSE NULL
  END AS etiqueta_vigencia
FROM afirmacion AS a
INNER JOIN fuente AS f ON f.id = a.fuente_id;

DROP TRIGGER IF EXISTS trg_preverix_afirmacion_before_update;
DROP TRIGGER IF EXISTS trg_preverix_afirmacion_before_insert;
DROP TRIGGER IF EXISTS trg_preverix_afirmacion_after_insert;
DROP TRIGGER IF EXISTS trg_preverix_afirmacion_after_update;
DROP TRIGGER IF EXISTS trg_preverix_afirmacion_fuente_before_insert;
DROP TRIGGER IF EXISTS trg_preverix_afirmacion_fuente_before_delete;
DROP TRIGGER IF EXISTS trg_preverix_fuente_before_insert;
DROP TRIGGER IF EXISTS trg_preverix_afirmacion_version_before_insert;
DROP TRIGGER IF EXISTS trg_preverix_afirmacion_version_before_update;
DROP TRIGGER IF EXISTS trg_preverix_afirmacion_version_before_delete;
DROP TRIGGER IF EXISTS trg_preverix_fuente_before_update;
DROP TRIGGER IF EXISTS trg_preverix_organizacion_fuente_before_insert;
DROP TRIGGER IF EXISTS trg_preverix_organizacion_fuente_before_update;
DROP TRIGGER IF EXISTS trg_preverix_persona_fuente_before_insert;
DROP TRIGGER IF EXISTS trg_preverix_persona_fuente_before_update;
DROP TRIGGER IF EXISTS trg_preverix_sede_fuente_before_insert;
DROP TRIGGER IF EXISTS trg_preverix_sede_fuente_before_update;
DROP TRIGGER IF EXISTS trg_preverix_cargo_fuente_before_insert;
DROP TRIGGER IF EXISTS trg_preverix_cargo_fuente_before_update;
DROP TRIGGER IF EXISTS trg_preverix_vinculo_fuente_before_insert;
DROP TRIGGER IF EXISTS trg_preverix_vinculo_fuente_before_update;
DROP TRIGGER IF EXISTS trg_preverix_expediente_before_update;
DROP TRIGGER IF EXISTS trg_preverix_expediente_before_insert;
DROP TRIGGER IF EXISTS trg_preverix_expediente_after_insert;
DROP TRIGGER IF EXISTS trg_preverix_expediente_after_update;
DROP TRIGGER IF EXISTS trg_preverix_expediente_version_before_insert;
DROP TRIGGER IF EXISTS trg_preverix_expediente_version_before_update;
DROP TRIGGER IF EXISTS trg_preverix_expediente_version_before_delete;
DROP TRIGGER IF EXISTS trg_preverix_expediente_decision_before_update;
DROP TRIGGER IF EXISTS trg_preverix_expediente_decision_before_delete;
DROP TRIGGER IF EXISTS trg_preverix_celda_matriz_before_insert;
DROP TRIGGER IF EXISTS trg_preverix_celda_matriz_before_update;
DROP TRIGGER IF EXISTS trg_preverix_celda_matriz_before_delete;

DELIMITER $$

CREATE TRIGGER trg_preverix_fuente_before_insert
BEFORE INSERT ON fuente
FOR EACH ROW
BEGIN
  IF NEW.tipo_fuente = 'demo' THEN
    SET NEW.origen = CONCAT('DEMO-ORIGEN-', NEW.codigo_demo);
  ELSEIF NEW.tipo_fuente = 'oficial' AND NEW.enlace IS NOT NULL THEN
    SET NEW.origen = LOWER(
      SUBSTRING_INDEX(
        SUBSTRING_INDEX(NEW.enlace, '://', -1),
        '/',
        1
      )
    );
  ELSE
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Toda fuente debe tener una identidad de origen';
  END IF;
END$$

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
      SET MESSAGE_TEXT = 'Las fuentes son inmutables; registre una fuente nueva para corregirlas';
  END IF;
END$$

CREATE TRIGGER trg_preverix_organizacion_fuente_before_insert
BEFORE INSERT ON organizacion
FOR EACH ROW
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM fuente
    WHERE id = NEW.fuente_id AND tipo_fuente = IF(NEW.es_simulada, 'demo', 'oficial')
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Fuente incompatible con el tipo de organizacion';
  END IF;
END$$

CREATE TRIGGER trg_preverix_organizacion_fuente_before_update
BEFORE UPDATE ON organizacion
FOR EACH ROW
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM fuente
    WHERE id = NEW.fuente_id AND tipo_fuente = IF(NEW.es_simulada, 'demo', 'oficial')
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Fuente incompatible con el tipo de organizacion';
  END IF;
END$$

CREATE TRIGGER trg_preverix_persona_fuente_before_insert
BEFORE INSERT ON persona
FOR EACH ROW
BEGIN
  IF NEW.es_simulada = FALSE AND NOT EXISTS (
    SELECT 1 FROM fuente
    WHERE id = NEW.fuente_id AND tipo_fuente = 'oficial'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Una persona publica requiere una fuente oficial';
  END IF;
END$$

CREATE TRIGGER trg_preverix_persona_fuente_before_update
BEFORE UPDATE ON persona
FOR EACH ROW
BEGIN
  IF NEW.es_simulada = FALSE AND NOT EXISTS (
    SELECT 1 FROM fuente
    WHERE id = NEW.fuente_id AND tipo_fuente = 'oficial'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Una persona publica requiere una fuente oficial';
  END IF;

  IF NEW.es_simulada <> OLD.es_simulada AND EXISTS (
    SELECT 1
    FROM vinculo
    WHERE persona_id = OLD.id
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'No se puede cambiar el tipo de una persona con vinculos';
  END IF;
END$$

CREATE TRIGGER trg_preverix_sede_fuente_before_insert
BEFORE INSERT ON sede
FOR EACH ROW
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM fuente
    WHERE id = NEW.fuente_id AND tipo_fuente = 'oficial'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La sede requiere una fuente oficial';
  END IF;
END$$

CREATE TRIGGER trg_preverix_sede_fuente_before_update
BEFORE UPDATE ON sede
FOR EACH ROW
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM fuente
    WHERE id = NEW.fuente_id AND tipo_fuente = 'oficial'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La sede requiere una fuente oficial';
  END IF;
END$$

CREATE TRIGGER trg_preverix_cargo_fuente_before_insert
BEFORE INSERT ON cargo
FOR EACH ROW
BEGIN
  IF NEW.es_simulado = FALSE AND NOT EXISTS (
    SELECT 1 FROM fuente
    WHERE id = NEW.fuente_id
      AND tipo_fuente = 'oficial'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El cargo requiere una fuente oficial';
  END IF;
  IF NEW.es_simulado = TRUE AND NOT EXISTS (
    SELECT 1 FROM fuente
    WHERE id = NEW.fuente_id
      AND tipo_fuente = 'demo'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El cargo simulado requiere una fuente DEMO';
  END IF;
  IF NEW.es_simulado = TRUE AND NEW.sede_id IS NOT NULL
     AND NOT EXISTS (
       SELECT 1
       FROM sede AS s
       JOIN organizacion AS o ON o.id = s.organizacion_id
       WHERE s.id = NEW.sede_id
         AND o.es_simulada = TRUE
     ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El cargo DEMO no puede asociarse a una organizacion real';
  END IF;
END$$

CREATE TRIGGER trg_preverix_cargo_fuente_before_update
BEFORE UPDATE ON cargo
FOR EACH ROW
BEGIN
  IF NEW.es_simulado = FALSE AND NOT EXISTS (
    SELECT 1 FROM fuente
    WHERE id = NEW.fuente_id
      AND tipo_fuente = 'oficial'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El cargo requiere una fuente oficial';
  END IF;
  IF NEW.es_simulado = TRUE AND NOT EXISTS (
    SELECT 1 FROM fuente
    WHERE id = NEW.fuente_id
      AND tipo_fuente = 'demo'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El cargo simulado requiere una fuente DEMO';
  END IF;
  IF NEW.es_simulado = TRUE AND NEW.sede_id IS NOT NULL
     AND NOT EXISTS (
       SELECT 1
       FROM sede AS s
       JOIN organizacion AS o ON o.id = s.organizacion_id
       WHERE s.id = NEW.sede_id
         AND o.es_simulada = TRUE
     ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El cargo DEMO no puede asociarse a una organizacion real';
  END IF;
END$$

CREATE TRIGGER trg_preverix_vinculo_fuente_before_insert
BEFORE INSERT ON vinculo
FOR EACH ROW
BEGIN
  IF NOT EXISTS (
    SELECT 1
    FROM persona AS p
    JOIN fuente AS f ON f.id = NEW.fuente_id
    WHERE p.id = NEW.persona_id
      AND (
        (p.es_simulada = TRUE AND f.tipo_fuente = 'demo')
        OR (p.es_simulada = FALSE AND f.tipo_fuente = 'oficial')
      )
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La fuente del vinculo debe corresponder al tipo de persona';
  END IF;
END$$

CREATE TRIGGER trg_preverix_vinculo_fuente_before_update
BEFORE UPDATE ON vinculo
FOR EACH ROW
BEGIN
  IF NOT EXISTS (
    SELECT 1
    FROM persona AS p
    JOIN fuente AS f ON f.id = NEW.fuente_id
    WHERE p.id = NEW.persona_id
      AND (
        (p.es_simulada = TRUE AND f.tipo_fuente = 'demo')
        OR (p.es_simulada = FALSE AND f.tipo_fuente = 'oficial')
      )
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La fuente del vinculo debe corresponder al tipo de persona';
  END IF;
END$$

CREATE TRIGGER trg_preverix_afirmacion_before_insert
BEFORE INSERT ON afirmacion
FOR EACH ROW
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM fuente
    WHERE id = NEW.fuente_id
      AND tipo_fuente = IF(LEFT(NEW.sujeto,5) = 'DEMO-', 'demo', 'oficial')
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Fuente obligatoria y compatible con el sujeto';
  END IF;
  IF NEW.estado_evidencia = 'corroborado_por_fuentes_independientes' THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Corroborado requiere al menos dos fuentes de orígenes independientes';
  END IF;
  SET NEW.version_actual = 1;
END$$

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
    SELECT 1 FROM afirmacion_version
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
      SET MESSAGE_TEXT = 'La version vigente de la afirmacion no coincide con el registro actual';
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM fuente
    WHERE id = NEW.fuente_id
      AND tipo_fuente = IF(LEFT(NEW.sujeto,5) = 'DEMO-', 'demo', 'oficial')
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Fuente obligatoria y compatible con el sujeto';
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
      SET MESSAGE_TEXT = 'Corroborado requiere al menos dos fuentes de orígenes independientes';
  END IF;
END$$

CREATE TRIGGER trg_preverix_afirmacion_after_insert
AFTER INSERT ON afirmacion
FOR EACH ROW
BEGIN
  INSERT INTO afirmacion_fuente (
    afirmacion_id, fuente_id, rol
  )
  VALUES (
    NEW.id, NEW.fuente_id, 'principal'
  );
  INSERT INTO afirmacion_version (
    afirmacion_id,
    numero_version,
    fuente_id,
    sujeto,
    atributo,
    valor,
    texto_literal,
    estado_evidencia,
    vigencia,
    estado_version
  )
  VALUES (
    NEW.id,
    NEW.version_actual,
    NEW.fuente_id,
    NEW.sujeto,
    NEW.atributo,
    NEW.valor,
    NEW.texto_literal,
    NEW.estado_evidencia,
    NEW.vigencia,
    'vigente'
  );
END$$

CREATE TRIGGER trg_preverix_afirmacion_after_update
AFTER UPDATE ON afirmacion
FOR EACH ROW
BEGIN
  IF NEW.version_actual > OLD.version_actual THEN
    UPDATE afirmacion_version
    SET estado_version = 'historico'
    WHERE afirmacion_id = OLD.id
      AND numero_version = OLD.version_actual
      AND estado_version = 'vigente';

    INSERT INTO afirmacion_version (
      afirmacion_id,
      numero_version,
      fuente_id,
      sujeto,
      atributo,
      valor,
      texto_literal,
      estado_evidencia,
      vigencia,
      estado_version
    )
    VALUES (
      NEW.id,
      NEW.version_actual,
      NEW.fuente_id,
      NEW.sujeto,
      NEW.atributo,
      NEW.valor,
      NEW.texto_literal,
      NEW.estado_evidencia,
      NEW.vigencia,
      'vigente'
    );
  END IF;
END$$

CREATE TRIGGER trg_preverix_afirmacion_fuente_before_insert
BEFORE INSERT ON afirmacion_fuente
FOR EACH ROW
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM afirmacion
    WHERE id = NEW.afirmacion_id
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La fuente debe asociarse a una afirmacion existente';
  END IF;
  IF NOT EXISTS (
    SELECT 1 FROM fuente
    WHERE id = NEW.fuente_id
      AND origen IS NOT NULL
      AND CHAR_LENGTH(TRIM(origen)) > 0
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La fuente asociada debe estar registrada';
  END IF;
END$$

CREATE TRIGGER trg_preverix_afirmacion_fuente_before_delete
BEFORE DELETE ON afirmacion_fuente
FOR EACH ROW
BEGIN
  IF EXISTS (
    SELECT 1 FROM afirmacion
    WHERE id = OLD.afirmacion_id
      AND estado_evidencia = 'corroborado_por_fuentes_independientes'
  ) THEN
    IF (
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
  END IF;
END$$

CREATE TRIGGER trg_preverix_afirmacion_version_before_insert
BEFORE INSERT ON afirmacion_version
FOR EACH ROW
BEGIN
  DECLARE parent_version INT UNSIGNED;
  DECLARE parent_source INT UNSIGNED;
  DECLARE parent_subject VARCHAR(500);
  DECLARE parent_attribute VARCHAR(500);
  DECLARE parent_value VARCHAR(1000);
  DECLARE parent_literal TEXT;
  DECLARE parent_evidence VARCHAR(40);
  DECLARE parent_validity VARCHAR(64);

  SELECT
    version_actual,
    fuente_id,
    sujeto,
    atributo,
    valor,
    texto_literal,
    estado_evidencia,
    vigencia
  INTO
    parent_version,
    parent_source,
    parent_subject,
    parent_attribute,
    parent_value,
    parent_literal,
    parent_evidence,
    parent_validity
  FROM afirmacion
  WHERE id = NEW.afirmacion_id;

  IF NOT (
    NEW.numero_version = parent_version
    AND NEW.fuente_id = parent_source
    AND NEW.sujeto <=> parent_subject
    AND NEW.atributo <=> parent_attribute
    AND NEW.valor <=> parent_value
    AND NEW.texto_literal <=> parent_literal
    AND NEW.estado_evidencia = parent_evidence
    AND NEW.vigencia = parent_validity
    AND NEW.estado_version = 'vigente'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La version debe coincidir con la version actual de la afirmacion';
  END IF;
END$$

CREATE TRIGGER trg_preverix_afirmacion_version_before_update
BEFORE UPDATE ON afirmacion_version
FOR EACH ROW
BEGIN
  DECLARE parent_version INT UNSIGNED;

  SELECT version_actual
  INTO parent_version
  FROM afirmacion
  WHERE id = OLD.afirmacion_id;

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
    AND NEW.creada_en <=> OLD.creada_en
    AND NEW.estado_version = 'historico'
    AND OLD.estado_version = 'vigente'
    AND OLD.numero_version < parent_version
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La version de una afirmacion es inmutable y solo se archiva tras una correccion';
  END IF;
END$$

CREATE TRIGGER trg_preverix_afirmacion_version_before_delete
BEFORE DELETE ON afirmacion_version
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'No se permite eliminar versiones de afirmaciones';
END$$

CREATE TRIGGER trg_preverix_expediente_before_insert
BEFORE INSERT ON expediente
FOR EACH ROW
BEGIN
  SET NEW.version_actual = 1;
END$$

CREATE TRIGGER trg_preverix_expediente_before_update
BEFORE UPDATE ON expediente
FOR EACH ROW
BEGIN
  IF NOT (NEW.id <=> OLD.id) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'El identificador de un expediente no se puede modificar';
  END IF;

  IF NOT (
    NEW.cliente_organizacion_id <=> OLD.cliente_organizacion_id
    AND NEW.pais <=> OLD.pais
    AND NEW.oferta <=> OLD.oferta
    AND NEW.objetivo <=> OLD.objetivo
    AND NEW.ruta <=> OLD.ruta
    AND NEW.estado <=> OLD.estado
  ) THEN
    SET NEW.version_actual = OLD.version_actual + 1;
  ELSE
    SET NEW.version_actual = OLD.version_actual;
  END IF;

  IF NEW.version_actual > OLD.version_actual AND NOT EXISTS (
    SELECT 1 FROM expediente_version
    WHERE expediente_id = OLD.id
      AND numero_version = OLD.version_actual
      AND estado_version = 'vigente'
      AND cliente_organizacion_id = OLD.cliente_organizacion_id
      AND pais <=> OLD.pais
      AND oferta <=> OLD.oferta
      AND objetivo <=> OLD.objetivo
      AND ruta <=> OLD.ruta
      AND estado_expediente <=> OLD.estado
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La version vigente del expediente no coincide con la ficha actual';
  END IF;
END$$

CREATE TRIGGER trg_preverix_expediente_after_insert
AFTER INSERT ON expediente
FOR EACH ROW
BEGIN
  INSERT INTO expediente_version (
    expediente_id,
    numero_version,
    cliente_organizacion_id,
    pais,
    oferta,
    objetivo,
    ruta,
    estado_expediente,
    estado_version
  )
  VALUES (
    NEW.id,
    NEW.version_actual,
    NEW.cliente_organizacion_id,
    NEW.pais,
    NEW.oferta,
    NEW.objetivo,
    NEW.ruta,
    NEW.estado,
    'vigente'
  );

  INSERT INTO celda_matriz (
    expediente_id,
    dimension,
    celda,
    estado_cobertura,
    busqueda_planificada_completada
  )
  VALUES
    (NEW.id, 'Gerencia', 'Compras de bienes', 'pendiente', FALSE),
    (NEW.id, 'Gerencia', 'Contratos', 'pendiente', FALSE),
    (NEW.id, 'Gerencia', 'Usuario técnico (Mantenimiento / Planta)', 'pendiente', FALSE),
    (NEW.id, 'Jefatura / Superintendencia', 'Compras de bienes', 'pendiente', FALSE),
    (NEW.id, 'Jefatura / Superintendencia', 'Contratos', 'pendiente', FALSE),
    (NEW.id, 'Jefatura / Superintendencia', 'Usuario técnico (Mantenimiento / Planta)', 'pendiente', FALSE),
    (NEW.id, 'Profesional', 'Compras de bienes', 'pendiente', FALSE),
    (NEW.id, 'Profesional', 'Contratos', 'pendiente', FALSE),
    (NEW.id, 'Profesional', 'Usuario técnico (Mantenimiento / Planta)', 'pendiente', FALSE);
END$$

CREATE TRIGGER trg_preverix_expediente_after_update
AFTER UPDATE ON expediente
FOR EACH ROW
BEGIN
  IF NEW.version_actual > OLD.version_actual THEN
    UPDATE expediente_version
    SET estado_version = 'historico'
    WHERE expediente_id = OLD.id
      AND numero_version = OLD.version_actual
      AND estado_version = 'vigente';

    INSERT INTO expediente_version (
      expediente_id,
      numero_version,
      cliente_organizacion_id,
      pais,
      oferta,
      objetivo,
      ruta,
      estado_expediente,
      estado_version
    )
    VALUES (
      NEW.id,
      NEW.version_actual,
      NEW.cliente_organizacion_id,
      NEW.pais,
      NEW.oferta,
      NEW.objetivo,
      NEW.ruta,
      NEW.estado,
      'vigente'
    );
  END IF;
END$$

CREATE TRIGGER trg_preverix_expediente_version_before_insert
BEFORE INSERT ON expediente_version
FOR EACH ROW
BEGIN
  DECLARE parent_version INT UNSIGNED;
  DECLARE parent_client INT UNSIGNED;
  DECLARE parent_country VARCHAR(100);
  DECLARE parent_offer VARCHAR(500);
  DECLARE parent_objective TEXT;
  DECLARE parent_route VARCHAR(3);
  DECLARE parent_status VARCHAR(20);

  SELECT
    version_actual,
    cliente_organizacion_id,
    pais,
    oferta,
    objetivo,
    ruta,
    estado
  INTO
    parent_version,
    parent_client,
    parent_country,
    parent_offer,
    parent_objective,
    parent_route,
    parent_status
  FROM expediente
  WHERE id = NEW.expediente_id;

  IF NOT (
    NEW.numero_version = parent_version
    AND NEW.cliente_organizacion_id = parent_client
    AND NEW.pais <=> parent_country
    AND NEW.oferta <=> parent_offer
    AND NEW.objetivo <=> parent_objective
    AND NEW.ruta = parent_route
    AND NEW.estado_expediente = parent_status
    AND NEW.estado_version = 'vigente'
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La version debe coincidir con la ficha actual del expediente';
  END IF;
END$$

CREATE TRIGGER trg_preverix_expediente_version_before_update
BEFORE UPDATE ON expediente_version
FOR EACH ROW
BEGIN
  DECLARE parent_version INT UNSIGNED;

  SELECT version_actual
  INTO parent_version
  FROM expediente
  WHERE id = OLD.expediente_id;

  IF NOT (
    NEW.id <=> OLD.id
    AND NEW.expediente_id <=> OLD.expediente_id
    AND NEW.numero_version <=> OLD.numero_version
    AND NEW.cliente_organizacion_id <=> OLD.cliente_organizacion_id
    AND NEW.pais <=> OLD.pais
    AND NEW.oferta <=> OLD.oferta
    AND NEW.objetivo <=> OLD.objetivo
    AND NEW.ruta <=> OLD.ruta
    AND NEW.estado_expediente <=> OLD.estado_expediente
    AND NEW.creada_en <=> OLD.creada_en
    AND NEW.estado_version = 'historico'
    AND OLD.estado_version = 'vigente'
    AND OLD.numero_version < parent_version
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La version de expediente es inmutable y solo se archiva tras una correccion';
  END IF;
END$$

CREATE TRIGGER trg_preverix_expediente_version_before_delete
BEFORE DELETE ON expediente_version
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'No se permite eliminar versiones de expedientes';
END$$

CREATE TRIGGER trg_preverix_expediente_decision_before_update
BEFORE UPDATE ON expediente_decision
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Las decisiones del expediente son de solo adicion';
END$$

CREATE TRIGGER trg_preverix_expediente_decision_before_delete
BEFORE DELETE ON expediente_decision
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'No se permite eliminar decisiones del expediente';
END$$

CREATE TRIGGER trg_preverix_celda_matriz_before_insert
BEFORE INSERT ON celda_matriz
FOR EACH ROW
BEGIN
  IF NOT (
    NEW.estado_cobertura = 'pendiente'
    AND NEW.afirmacion_id IS NULL
    AND NEW.busqueda_planificada_completada = FALSE
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Las celdas nuevas deben iniciar pendientes de investigar';
  END IF;
END$$

CREATE TRIGGER trg_preverix_celda_matriz_before_update
BEFORE UPDATE ON celda_matriz
FOR EACH ROW
BEGIN
  IF NOT (
    NEW.id <=> OLD.id
    AND NEW.expediente_id <=> OLD.expediente_id
    AND NEW.dimension <=> OLD.dimension
    AND NEW.celda <=> OLD.celda
  ) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'La identidad de una celda de matriz no se puede modificar';
  END IF;
END$$

CREATE TRIGGER trg_preverix_celda_matriz_before_delete
BEFORE DELETE ON celda_matriz
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'No se permite eliminar celdas de la matriz del expediente';
END$$

DELIMITER ;
