# ADR-001: Exigencia obligatoria de fuente en afirmaciones (INV-1)

- **Estado:** Aceptado
- **Fecha:** 2026-12-05
- **Contexto:** PREVERIX gestiona inteligencia comercial B2B para un proveedor de productos FRP/PRFV orientado a Minera Las Bambas (R00 a R01). Si el sistema permite guardar afirmaciones o planes de acción sin fuente vinculada, se compromete la trazabilidad, se corre el riesgo de inventar datos o de confundir sugerencias del sistema con hechos verificados.
- **Decisión:** Exigir que toda afirmación atómica registrada en la base de evidencias (`afirmacion.fuente_id`) esté vinculada a una fuente registrada. Las afirmaciones que respaldan cada acción del plan se relacionan mediante `accion_afirmacion`; una acción solo es accionable cuando reúne el respaldo mínimo definido en D0. Se bloquea cualquier guardado sin fuente (`INV-1`) y se conservan las correcciones mediante versiones históricas sin sobrescribir (`INV-6`).
- **Alternativas descartadas:**
  - *Permitir afirmaciones sin fuente y marcarlas luego:* descartado porque abre la puerta a registrar supuestos no respaldados como si fueran evidencias y dificulta el control de calidad desde el origen.
  - *Sobrescribir el registro al corregir una afirmación:* descartado porque borra el historial de cambios y rompe la auditoría de versiones (`INV-6`).
- **Consecuencias:** Toda carga manual o extracción desde Gemini pasa por validación previa de fuente registrada antes de persistir en MySQL; cuando falte respaldo o acceso, el sistema debe declarar el vacío o el resultado parcial con su causa sin inventar información ni afirmar exhaustividad.
