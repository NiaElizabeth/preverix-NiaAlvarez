-- PREVERIX - semilla reproducible y conservadora.
-- Datos reales: solo una organizacion y sus fuentes oficiales publicadas.
-- Datos DEMO: todos llevan prefijo DEMO- y no representan empleados,
-- cargos, vinculos laborales ni hechos de Minera Las Bambas.

USE preverix_dia3;
START TRANSACTION;

SET @fecha_consulta = '2026-12-06';

-- Tres fuentes oficiales reales.
INSERT INTO fuente (tipo_fuente, codigo_demo, enlace, fecha_consulta, fecha_dato)
SELECT 'oficial', NULL, 'https://www.mmg.com/operations/las-bambas/',
       @fecha_consulta, NULL
WHERE NOT EXISTS (
  SELECT 1 FROM fuente
  WHERE enlace = 'https://www.mmg.com/operations/las-bambas/'
);

INSERT INTO fuente (tipo_fuente, codigo_demo, enlace, fecha_consulta, fecha_dato)
SELECT 'oficial', NULL,
       'https://www.mmg.com/investors/reports-and-presentations/las-bambas-sustainability-report-2024/',
       @fecha_consulta, '2025-10-24'
WHERE NOT EXISTS (
  SELECT 1 FROM fuente
  WHERE enlace = 'https://www.mmg.com/investors/reports-and-presentations/las-bambas-sustainability-report-2024/'
);

INSERT INTO fuente (tipo_fuente, codigo_demo, enlace, fecha_consulta, fecha_dato)
SELECT 'oficial', NULL,
       'https://www.mmg.com/investors/reports-and-presentations/las-bambas-outlook-investors-trip-on-may-2025/',
       @fecha_consulta, '2025-05-13'
WHERE NOT EXISTS (
  SELECT 1 FROM fuente
  WHERE enlace = 'https://www.mmg.com/investors/reports-and-presentations/las-bambas-outlook-investors-trip-on-may-2025/'
);

-- Tres fuentes DEMO.
INSERT INTO fuente (tipo_fuente, codigo_demo, enlace, fecha_consulta, fecha_dato)
SELECT 'demo', 'DEMO-D3-CAPACITACION-001', NULL, @fecha_consulta, @fecha_consulta
WHERE NOT EXISTS (SELECT 1 FROM fuente WHERE codigo_demo = 'DEMO-D3-CAPACITACION-001');

INSERT INTO fuente (tipo_fuente, codigo_demo, enlace, fecha_consulta, fecha_dato)
SELECT 'demo', 'DEMO-D3-PERSONAS-001', NULL, @fecha_consulta, @fecha_consulta
WHERE NOT EXISTS (SELECT 1 FROM fuente WHERE codigo_demo = 'DEMO-D3-PERSONAS-001');

INSERT INTO fuente (tipo_fuente, codigo_demo, enlace, fecha_consulta, fecha_dato)
SELECT 'demo', 'DEMO-D3-ESCENARIO-001', NULL, @fecha_consulta, @fecha_consulta
WHERE NOT EXISTS (SELECT 1 FROM fuente WHERE codigo_demo = 'DEMO-D3-ESCENARIO-001');

-- Una organizacion real y una organizacion claramente DEMO.
INSERT INTO organizacion (
  es_simulada, razon_social, nombre_comercial, alias_espanol, alias_ingles,
  dominio_oficial, fuente_id
)
SELECT
  FALSE, 'Minera Las Bambas', 'Las Bambas', 'Minera Las Bambas', 'Las Bambas',
  'lasbambas.com', f.id
FROM fuente AS f
WHERE f.enlace = 'https://www.mmg.com/operations/las-bambas/'
  AND NOT EXISTS (
    SELECT 1 FROM organizacion WHERE razon_social = 'Minera Las Bambas'
  );

INSERT INTO organizacion (
  es_simulada, razon_social, nombre_comercial, alias_espanol, alias_ingles,
  dominio_oficial, fuente_id
)
SELECT
  TRUE, 'DEMO-ORGANIZACION-001', 'Organizacion DEMO-001',
  'Organizacion DEMO-001', 'DEMO Organization 001',
  NULL, f.id
FROM fuente AS f
WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
  AND NOT EXISTS (
    SELECT 1 FROM organizacion WHERE razon_social = 'DEMO-ORGANIZACION-001'
  );

-- Ocho personas exclusivamente ficticias.
INSERT INTO persona (id, es_simulada, nombre_ficticio, nombre_publicado, fuente_id)
SELECT 'DEMO-PERSONA-001', TRUE, 'Persona ficticia DEMO-PERSONA-001', NULL, NULL
WHERE NOT EXISTS (SELECT 1 FROM persona WHERE id = 'DEMO-PERSONA-001');

INSERT INTO persona (id, es_simulada, nombre_ficticio, nombre_publicado, fuente_id)
SELECT 'DEMO-PERSONA-002', TRUE, 'Persona ficticia DEMO-PERSONA-002', NULL, NULL
WHERE NOT EXISTS (SELECT 1 FROM persona WHERE id = 'DEMO-PERSONA-002');

INSERT INTO persona (id, es_simulada, nombre_ficticio, nombre_publicado, fuente_id)
SELECT 'DEMO-PERSONA-003', TRUE, 'Persona ficticia DEMO-PERSONA-003', NULL, NULL
WHERE NOT EXISTS (SELECT 1 FROM persona WHERE id = 'DEMO-PERSONA-003');

INSERT INTO persona (id, es_simulada, nombre_ficticio, nombre_publicado, fuente_id)
SELECT 'DEMO-PERSONA-004', TRUE, 'Persona ficticia DEMO-PERSONA-004', NULL, NULL
WHERE NOT EXISTS (SELECT 1 FROM persona WHERE id = 'DEMO-PERSONA-004');

INSERT INTO persona (id, es_simulada, nombre_ficticio, nombre_publicado, fuente_id)
SELECT 'DEMO-PERSONA-005', TRUE, 'Persona ficticia DEMO-PERSONA-005', NULL, NULL
WHERE NOT EXISTS (SELECT 1 FROM persona WHERE id = 'DEMO-PERSONA-005');

INSERT INTO persona (id, es_simulada, nombre_ficticio, nombre_publicado, fuente_id)
SELECT 'DEMO-PERSONA-006', TRUE, 'Persona ficticia DEMO-PERSONA-006', NULL, NULL
WHERE NOT EXISTS (SELECT 1 FROM persona WHERE id = 'DEMO-PERSONA-006');

INSERT INTO persona (id, es_simulada, nombre_ficticio, nombre_publicado, fuente_id)
SELECT 'DEMO-PERSONA-007', TRUE, 'Persona ficticia DEMO-PERSONA-007', NULL, NULL
WHERE NOT EXISTS (SELECT 1 FROM persona WHERE id = 'DEMO-PERSONA-007');

INSERT INTO persona (id, es_simulada, nombre_ficticio, nombre_publicado, fuente_id)
SELECT 'DEMO-PERSONA-008', TRUE, 'Persona ficticia DEMO-PERSONA-008', NULL, NULL
WHERE NOT EXISTS (SELECT 1 FROM persona WHERE id = 'DEMO-PERSONA-008');

-- Diez cargos DEMO: tres familias, tres niveles y dos titulos bilingues.
INSERT INTO cargo (es_simulado, codigo_demo, titulo_original, idioma, titulo_traduccion, familia, nivel, sede_id, fuente_id)
SELECT TRUE, 'DEMO-CARGO-001', 'Cargo demostrativo de compras', 'es',
       'Demonstrative procurement role', 'Compras de bienes', 'Gerencia', NULL, f.id
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-CAPACITACION-001'
AND NOT EXISTS (SELECT 1 FROM cargo WHERE codigo_demo = 'DEMO-CARGO-001');

INSERT INTO cargo (es_simulado, codigo_demo, titulo_original, idioma, titulo_traduccion, familia, nivel, sede_id, fuente_id)
SELECT TRUE, 'DEMO-CARGO-002', 'Procurement Coordination Role', 'en',
       'Rol de coordinacion de compras', 'Compras de bienes', 'Jefatura / Superintendencia', NULL, f.id
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-CAPACITACION-001'
AND NOT EXISTS (SELECT 1 FROM cargo WHERE codigo_demo = 'DEMO-CARGO-002');

INSERT INTO cargo (es_simulado, codigo_demo, titulo_original, idioma, titulo_traduccion, familia, nivel, sede_id, fuente_id)
SELECT TRUE, 'DEMO-CARGO-003', 'Cargo demostrativo profesional de compras', 'es',
       NULL, 'Compras de bienes', 'Profesional', NULL, f.id
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-CAPACITACION-001'
AND NOT EXISTS (SELECT 1 FROM cargo WHERE codigo_demo = 'DEMO-CARGO-003');

INSERT INTO cargo (es_simulado, codigo_demo, titulo_original, idioma, titulo_traduccion, familia, nivel, sede_id, fuente_id)
SELECT TRUE, 'DEMO-CARGO-004', 'Cargo demostrativo de contratos', 'es',
       NULL, 'Contratos', 'Gerencia', NULL, f.id
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-CAPACITACION-001'
AND NOT EXISTS (SELECT 1 FROM cargo WHERE codigo_demo = 'DEMO-CARGO-004');

INSERT INTO cargo (es_simulado, codigo_demo, titulo_original, idioma, titulo_traduccion, familia, nivel, sede_id, fuente_id)
SELECT TRUE, 'DEMO-CARGO-005', 'Contracts Supervision Role', 'en',
       'Rol de supervision de contratos', 'Contratos', 'Jefatura / Superintendencia', NULL, f.id
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-CAPACITACION-001'
AND NOT EXISTS (SELECT 1 FROM cargo WHERE codigo_demo = 'DEMO-CARGO-005');

INSERT INTO cargo (es_simulado, codigo_demo, titulo_original, idioma, titulo_traduccion, familia, nivel, sede_id, fuente_id)
SELECT TRUE, 'DEMO-CARGO-006', 'Cargo demostrativo profesional de contratos', 'es',
       NULL, 'Contratos', 'Profesional', NULL, f.id
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-CAPACITACION-001'
AND NOT EXISTS (SELECT 1 FROM cargo WHERE codigo_demo = 'DEMO-CARGO-006');

INSERT INTO cargo (es_simulado, codigo_demo, titulo_original, idioma, titulo_traduccion, familia, nivel, sede_id, fuente_id)
SELECT TRUE, 'DEMO-CARGO-007', 'Cargo demostrativo de mantenimiento', 'es',
       NULL, 'Usuario técnico (Mantenimiento / Planta)', 'Gerencia', NULL, f.id
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-CAPACITACION-001'
AND NOT EXISTS (SELECT 1 FROM cargo WHERE codigo_demo = 'DEMO-CARGO-007');

INSERT INTO cargo (es_simulado, codigo_demo, titulo_original, idioma, titulo_traduccion, familia, nivel, sede_id, fuente_id)
SELECT TRUE, 'DEMO-CARGO-008', 'Maintenance Planning Role', 'en',
       'Rol de planificacion de mantenimiento', 'Usuario técnico (Mantenimiento / Planta)', 'Jefatura / Superintendencia', NULL, f.id
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-CAPACITACION-001'
AND NOT EXISTS (SELECT 1 FROM cargo WHERE codigo_demo = 'DEMO-CARGO-008');

INSERT INTO cargo (es_simulado, codigo_demo, titulo_original, idioma, titulo_traduccion, familia, nivel, sede_id, fuente_id)
SELECT TRUE, 'DEMO-CARGO-009', 'Cargo demostrativo profesional de planta', 'es',
       NULL, 'Usuario técnico (Mantenimiento / Planta)', 'Profesional', NULL, f.id
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-CAPACITACION-001'
AND NOT EXISTS (SELECT 1 FROM cargo WHERE codigo_demo = 'DEMO-CARGO-009');

INSERT INTO cargo (es_simulado, codigo_demo, titulo_original, idioma, titulo_traduccion, familia, nivel, sede_id, fuente_id)
SELECT TRUE, 'DEMO-CARGO-010', 'Cargo demostrativo sin titular', 'es',
       NULL, 'Compras de bienes', 'Profesional', NULL, f.id
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-CAPACITACION-001'
AND NOT EXISTS (SELECT 1 FROM cargo WHERE codigo_demo = 'DEMO-CARGO-010');

-- Ocho vinculos exclusivamente DEMO dentro de la organizacion DEMO.
INSERT INTO vinculo (organizacion_id, persona_id, cargo_id, rol, fecha_inicio, fecha_fin, fuente_id)
SELECT o.id, 'DEMO-PERSONA-001', c.id, 'Vinculo DEMO sin relacion laboral real', NULL, NULL, f.id
FROM organizacion o
JOIN cargo c ON c.codigo_demo = 'DEMO-CARGO-001'
JOIN fuente f ON f.codigo_demo = 'DEMO-D3-PERSONAS-001'
WHERE o.razon_social = 'DEMO-ORGANIZACION-001'
AND NOT EXISTS (SELECT 1 FROM vinculo WHERE persona_id = 'DEMO-PERSONA-001' AND cargo_id = c.id);

INSERT INTO vinculo (organizacion_id, persona_id, cargo_id, rol, fecha_inicio, fecha_fin, fuente_id)
SELECT o.id, 'DEMO-PERSONA-002', c.id, 'Vinculo DEMO sin relacion laboral real', NULL, NULL, f.id
FROM organizacion o
JOIN cargo c ON c.codigo_demo = 'DEMO-CARGO-002'
JOIN fuente f ON f.codigo_demo = 'DEMO-D3-PERSONAS-001'
WHERE o.razon_social = 'DEMO-ORGANIZACION-001'
AND NOT EXISTS (SELECT 1 FROM vinculo WHERE persona_id = 'DEMO-PERSONA-002' AND cargo_id = c.id);

INSERT INTO vinculo (organizacion_id, persona_id, cargo_id, rol, fecha_inicio, fecha_fin, fuente_id)
SELECT o.id, 'DEMO-PERSONA-003', c.id, 'Vinculo DEMO sin relacion laboral real', NULL, NULL, f.id
FROM organizacion o
JOIN cargo c ON c.codigo_demo = 'DEMO-CARGO-004'
JOIN fuente f ON f.codigo_demo = 'DEMO-D3-PERSONAS-001'
WHERE o.razon_social = 'DEMO-ORGANIZACION-001'
AND NOT EXISTS (SELECT 1 FROM vinculo WHERE persona_id = 'DEMO-PERSONA-003' AND cargo_id = c.id);

INSERT INTO vinculo (organizacion_id, persona_id, cargo_id, rol, fecha_inicio, fecha_fin, fuente_id)
SELECT o.id, 'DEMO-PERSONA-004', c.id, 'Vinculo DEMO sin relacion laboral real', NULL, NULL, f.id
FROM organizacion o
JOIN cargo c ON c.codigo_demo = 'DEMO-CARGO-005'
JOIN fuente f ON f.codigo_demo = 'DEMO-D3-PERSONAS-001'
WHERE o.razon_social = 'DEMO-ORGANIZACION-001'
AND NOT EXISTS (SELECT 1 FROM vinculo WHERE persona_id = 'DEMO-PERSONA-004' AND cargo_id = c.id);

INSERT INTO vinculo (organizacion_id, persona_id, cargo_id, rol, fecha_inicio, fecha_fin, fuente_id)
SELECT o.id, 'DEMO-PERSONA-005', c.id, 'Vinculo DEMO sin relacion laboral real', NULL, NULL, f.id
FROM organizacion o
JOIN cargo c ON c.codigo_demo = 'DEMO-CARGO-007'
JOIN fuente f ON f.codigo_demo = 'DEMO-D3-PERSONAS-001'
WHERE o.razon_social = 'DEMO-ORGANIZACION-001'
AND NOT EXISTS (SELECT 1 FROM vinculo WHERE persona_id = 'DEMO-PERSONA-005' AND cargo_id = c.id);

INSERT INTO vinculo (organizacion_id, persona_id, cargo_id, rol, fecha_inicio, fecha_fin, fuente_id)
SELECT o.id, 'DEMO-PERSONA-006', c.id, 'Vinculo DEMO sin relacion laboral real', NULL, NULL, f.id
FROM organizacion o
JOIN cargo c ON c.codigo_demo = 'DEMO-CARGO-008'
JOIN fuente f ON f.codigo_demo = 'DEMO-D3-PERSONAS-001'
WHERE o.razon_social = 'DEMO-ORGANIZACION-001'
AND NOT EXISTS (SELECT 1 FROM vinculo WHERE persona_id = 'DEMO-PERSONA-006' AND cargo_id = c.id);

INSERT INTO vinculo (organizacion_id, persona_id, cargo_id, rol, fecha_inicio, fecha_fin, fuente_id)
SELECT o.id, 'DEMO-PERSONA-007', NULL, 'Persona DEMO sin cargo conocido', NULL, NULL, f.id
FROM organizacion o
JOIN fuente f ON f.codigo_demo = 'DEMO-D3-PERSONAS-001'
WHERE o.razon_social = 'DEMO-ORGANIZACION-001'
AND NOT EXISTS (SELECT 1 FROM vinculo WHERE persona_id = 'DEMO-PERSONA-007');

INSERT INTO vinculo (organizacion_id, persona_id, cargo_id, rol, fecha_inicio, fecha_fin, fuente_id)
SELECT o.id, 'DEMO-PERSONA-008', NULL, 'Persona DEMO sin cargo conocido', NULL, NULL, f.id
FROM organizacion o
JOIN fuente f ON f.codigo_demo = 'DEMO-D3-PERSONAS-001'
WHERE o.razon_social = 'DEMO-ORGANIZACION-001'
AND NOT EXISTS (SELECT 1 FROM vinculo WHERE persona_id = 'DEMO-PERSONA-008');

-- Veinticinco afirmaciones. Las tres primeras son datos literales oficiales.
-- El resto son registros DEMO, sin atribuir hechos inventados a Las Bambas.
INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'Minera Las Bambas', 'titulo_informe_sostenibilidad_2024',
       'Las Bambas Sustainability Report 2024',
       'Las Bambas Sustainability Report 2024',
       'reportado_por_tercero', 'vigente_con_evidencia'
FROM fuente f
WHERE f.enlace = 'https://www.mmg.com/investors/reports-and-presentations/las-bambas-sustainability-report-2024/'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='Minera Las Bambas' AND atributo='titulo_informe_sostenibilidad_2024');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'Minera Las Bambas', 'fecha_publicacion_informe_sostenibilidad_2024',
       '24 October 2025',
       'Posted on 24 October 2025 at 1:40pm, Hong Kong time (HKT)',
       'reportado_por_tercero', 'historico'
FROM fuente f
WHERE f.enlace = 'https://www.mmg.com/investors/reports-and-presentations/las-bambas-sustainability-report-2024/'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='Minera Las Bambas' AND atributo='fecha_publicacion_informe_sostenibilidad_2024');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'Minera Las Bambas', 'titulo_presentacion_inversionistas_2025',
       'Las Bambas Outlook – Investors trip in May 2025',
       'Las Bambas Outlook – Investors trip in May 2025',
       'reportado_por_tercero', 'vigencia_pendiente'
FROM fuente f
WHERE f.enlace = 'https://www.mmg.com/investors/reports-and-presentations/las-bambas-outlook-investors-trip-on-may-2025/'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='Minera Las Bambas' AND atributo='titulo_presentacion_inversionistas_2025');

-- Veintidos afirmaciones DEMO; ninguna declara hechos reales de Las Bambas.
INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-CARGO-001', 'registro_demostrativo', 'Cargo DEMO registrado',
       'Registro de demostracion; no representa un cargo real de Las Bambas.',
       'confirmado_por_el_cliente', 'vigente_con_evidencia'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-CARGO-001' AND atributo='registro_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-CARGO-002', 'registro_demostrativo', 'Cargo DEMO registrado',
       'Registro de demostracion; no representa un cargo real de Las Bambas.',
       'validado_por_el_usuario', 'vigencia_pendiente'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-CARGO-002' AND atributo='registro_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-CARGO-003', 'registro_demostrativo', 'Cargo DEMO registrado',
       'Registro de demostracion; no representa un cargo real de Las Bambas.',
       'validado_por_el_usuario', 'historico'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-CARGO-003' AND atributo='registro_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-CARGO-004', 'registro_demostrativo', 'Cargo DEMO registrado',
       'Registro de demostracion; no representa un cargo real de Las Bambas.',
       'sugerido_por_preverix', 'vigencia_pendiente'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-CARGO-004' AND atributo='registro_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-CARGO-005', 'registro_demostrativo', 'Cargo DEMO registrado',
       'Registro de demostracion; no representa un cargo real de Las Bambas.',
       'sugerido_por_preverix', 'vigencia_pendiente'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-CARGO-005' AND atributo='registro_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-CARGO-006', 'registro_demostrativo', 'Cargo DEMO registrado',
       'Registro de demostracion; no representa un cargo real de Las Bambas.',
       'pendiente_o_en_conflicto', 'vigencia_pendiente'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-CARGO-006' AND atributo='registro_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-CARGO-007', 'registro_demostrativo', 'Cargo DEMO registrado',
       'Registro de demostracion; no representa un cargo real de Las Bambas.',
       'pendiente_o_en_conflicto', 'vigencia_pendiente'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-CARGO-007' AND atributo='registro_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-CARGO-008', 'registro_demostrativo', 'Cargo DEMO registrado',
       'Registro de demostracion; no representa un cargo real de Las Bambas.',
       'pendiente_o_en_conflicto', 'historico'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-CARGO-008' AND atributo='registro_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-CARGO-009', 'registro_demostrativo', 'Cargo DEMO registrado',
       'Registro de demostracion; no representa un cargo real de Las Bambas.',
       'pendiente_o_en_conflicto', 'vigente_con_evidencia'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-CARGO-009' AND atributo='registro_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-CARGO-010', 'vacante_demostrativa', 'Sin titular DEMO',
       'Registro vacante de demostracion; no indica que exista o no exista una persona real.',
       'pendiente_o_en_conflicto', 'vigencia_pendiente'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-CARGO-010' AND atributo='vacante_demostrativa');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-PERSONA-001', 'perfil_demostrativo', 'Persona ficticia DEMO',
       'Perfil no publicado y exclusivamente ficticio.',
       'sugerido_por_preverix', 'vigencia_pendiente'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-PERSONA-001' AND atributo='perfil_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-PERSONA-002', 'perfil_demostrativo', 'Persona ficticia DEMO',
       'Perfil no publicado y exclusivamente ficticio.',
       'sugerido_por_preverix', 'vigencia_pendiente'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-PERSONA-002' AND atributo='perfil_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-PERSONA-003', 'perfil_demostrativo', 'Persona ficticia DEMO',
       'Perfil no publicado y exclusivamente ficticio.',
       'pendiente_o_en_conflicto', 'vigencia_pendiente'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-PERSONA-003' AND atributo='perfil_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-PERSONA-004', 'perfil_demostrativo', 'Persona ficticia DEMO',
       'Perfil no publicado y exclusivamente ficticio.',
       'pendiente_o_en_conflicto', 'vigencia_pendiente'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-PERSONA-004' AND atributo='perfil_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-PERSONA-005', 'perfil_demostrativo', 'Persona ficticia DEMO',
       'Perfil no publicado y exclusivamente ficticio.',
       'declarado_por_el_profesional', 'vigente_con_evidencia'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-PERSONA-005' AND atributo='perfil_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-PERSONA-006', 'perfil_demostrativo', 'Persona ficticia DEMO',
       'Perfil no publicado y exclusivamente ficticio.',
       'declarado_por_el_profesional', 'vigencia_pendiente'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-PERSONA-006' AND atributo='perfil_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-PERSONA-007', 'perfil_demostrativo', 'Persona ficticia DEMO',
       'Perfil no publicado y exclusivamente ficticio.',
       'pendiente_o_en_conflicto', 'vigencia_pendiente'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-PERSONA-007' AND atributo='perfil_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-PERSONA-008', 'perfil_demostrativo', 'Persona ficticia DEMO',
       'Perfil no publicado y exclusivamente ficticio.',
       'pendiente_o_en_conflicto', 'historico'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-PERSONA-008' AND atributo='perfil_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-ORGANIZACION-001', 'registro_demostrativo', 'Organizacion ficticia DEMO',
       'Registro de organizacion de demostracion; no representa a Minera Las Bambas.',
       'pendiente_o_en_conflicto', 'vigencia_pendiente'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-ORGANIZACION-001' AND atributo='registro_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-ESCENARIO-002', 'vinculo_demostrativo', 'Vinculo ficticio sin relacion laboral',
       'El registro existe solo como ejemplo de separacion de entidades.',
       'reportado_por_tercero', 'vigencia_pendiente'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-ESCENARIO-002' AND atributo='vinculo_demostrativo');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-ESCENARIO-003', 'version_demostrativa', 'Version ficticia registrada',
       'El registro existe solo para demostrar el historial de versiones.',
       'sugerido_por_preverix', 'vigente_con_evidencia'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-ESCENARIO-003' AND atributo='version_demostrativa');

INSERT INTO afirmacion (fuente_id, sujeto, atributo, valor, texto_literal, estado_evidencia, vigencia)
SELECT f.id, 'DEMO-ESCENARIO-001', 'corroboracion_no_verificada', 'Dos fuentes independientes no registradas',
       'DEMO: la corroboracion no puede declararse sin dos fuentes de orígenes independientes.',
       'pendiente_o_en_conflicto', 'vigencia_pendiente'
FROM fuente f WHERE f.codigo_demo = 'DEMO-D3-ESCENARIO-001'
AND NOT EXISTS (SELECT 1 FROM afirmacion WHERE sujeto='DEMO-ESCENARIO-001' AND atributo='corroboracion_no_verificada');

-- Una correccion demostrativa: crea la version 2 y conserva la version 1 historica.
UPDATE afirmacion
SET valor = 'Perfil ficticio DEMO corregido',
    texto_literal = 'Correccion demostrativa de una persona ficticia; no representa una persona real.',
    estado_evidencia = 'pendiente_o_en_conflicto',
    vigencia = 'vigencia_pendiente'
WHERE sujeto = 'DEMO-PERSONA-001'
  AND atributo = 'perfil_demostrativo' AND version_actual = 1;

-- Expediente demostrativo R00.
INSERT INTO expediente (
  cliente_organizacion_id, pais, oferta, objetivo, ruta, estado
)
SELECT
  o.id,
  'Perú',
  'Oferta hipotetica de demostracion: productos FRP/PRFV.',
  'Caso DEMO sin necesidad, contratacion, proceso abierto ni solicitud de cotizacion.',
  'R00',
  'activo'
FROM organizacion o
WHERE o.razon_social = 'Minera Las Bambas'
AND NOT EXISTS (
  SELECT 1 FROM expediente e
  WHERE e.cliente_organizacion_id = o.id
);

-- Plan y seis acciones pendientes requeridas por la rubrica.
INSERT INTO plan_accion (expediente_id, ruta)
SELECT e.id, 'R00'
FROM expediente e
WHERE NOT EXISTS (
  SELECT 1 FROM plan_accion p WHERE p.expediente_id = e.id
);

INSERT INTO accion (plan_accion_id, paso, cargo_id, canal, pertinencia, confianza, estado)
SELECT p.id, 'Registro de la oportunidad', NULL, 'Seguimiento manual', 'Paso DEMO pendiente', 'Sin avance demostrado', 'pendiente'
FROM plan_accion p
WHERE NOT EXISTS (SELECT 1 FROM accion a WHERE a.plan_accion_id=p.id AND a.paso='Registro de la oportunidad');

INSERT INTO accion (plan_accion_id, paso, cargo_id, canal, pertinencia, confianza, estado)
SELECT p.id, 'Definir categoria de compra', NULL, 'Seguimiento manual', 'Paso DEMO pendiente', 'Sin avance demostrado', 'pendiente'
FROM plan_accion p
WHERE NOT EXISTS (SELECT 1 FROM accion a WHERE a.plan_accion_id=p.id AND a.paso='Definir categoria de compra');

INSERT INTO accion (plan_accion_id, paso, cargo_id, canal, pertinencia, confianza, estado)
SELECT p.id, 'Identificar interlocutor', NULL, 'Seguimiento manual', 'Paso DEMO pendiente', 'Sin avance demostrado', 'pendiente'
FROM plan_accion p
WHERE NOT EXISTS (SELECT 1 FROM accion a WHERE a.plan_accion_id=p.id AND a.paso='Identificar interlocutor');

INSERT INTO accion (plan_accion_id, paso, cargo_id, canal, pertinencia, confianza, estado)
SELECT p.id, 'Preparar presentacion', NULL, 'Seguimiento manual', 'Paso DEMO pendiente', 'Sin avance demostrado', 'pendiente'
FROM plan_accion p
WHERE NOT EXISTS (SELECT 1 FROM accion a WHERE a.plan_accion_id=p.id AND a.paso='Preparar presentacion');

INSERT INTO accion (plan_accion_id, paso, cargo_id, canal, pertinencia, confianza, estado)
SELECT p.id, 'Solicitar evaluacion tecnica', NULL, 'Seguimiento manual', 'Paso DEMO pendiente', 'Sin avance demostrado', 'pendiente'
FROM plan_accion p
WHERE NOT EXISTS (SELECT 1 FROM accion a WHERE a.plan_accion_id=p.id AND a.paso='Solicitar evaluacion tecnica');

INSERT INTO accion (plan_accion_id, paso, cargo_id, canal, pertinencia, confianza, estado)
SELECT p.id, 'Solicitud de cotizacion', NULL, 'Seguimiento manual', 'Paso DEMO pendiente', 'Sin avance demostrado', 'pendiente'
FROM plan_accion p
WHERE NOT EXISTS (SELECT 1 FROM accion a WHERE a.plan_accion_id=p.id AND a.paso='Solicitud de cotizacion');

-- Corroboracion exclusivamente simulada, con dos origenes DEMO distintos.
INSERT INTO afirmacion_fuente (afirmacion_id, fuente_id, rol)
SELECT a.id, f.id, 'corroboracion' FROM afirmacion a JOIN fuente f ON f.codigo_demo='DEMO-D3-CAPACITACION-001'
WHERE a.sujeto='DEMO-ESCENARIO-001' AND a.atributo='corroboracion_no_verificada'
AND NOT EXISTS (SELECT 1 FROM afirmacion_fuente af WHERE af.afirmacion_id=a.id AND af.fuente_id=f.id);
UPDATE afirmacion SET estado_evidencia='corroborado_por_fuentes_independientes', valor='Corroboracion simulada de dos origenes DEMO', texto_literal='Ejercicio ficticio: no constituye evidencia real.' WHERE sujeto='DEMO-ESCENARIO-001' AND atributo='corroboracion_no_verificada' AND estado_evidencia='pendiente_o_en_conflicto';
COMMIT;
