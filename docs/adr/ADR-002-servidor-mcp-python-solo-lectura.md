# ADR-002: Servidor MCP en Python de solo lectura para auditoría y estrategia

- **Estado:** Aceptado
- **Fecha:** 2026-12-05
- **Contexto:** El auditor y el agente estratega en `n8n` necesitan consultar la base de evidencias en MySQL para contrastar la matriz de investigación, detectar vacíos declarados y armar el plan R00→R01 sin alterar los datos registrados ni ejecutar acciones automáticas prohibidas.
- **Decisión:** Implementar el servidor MCP en Python en modo estrictamente de solo lectura (`SELECT` exclusivamente), exponiendo herramientas de consulta (`listar_fuentes`, `consultar_afirmaciones`, `consultar_celdas_matriz`, `consultar_directorio`, `resumen_expediente`) y rechazando cualquier operación de escritura o mutación (R-13.1, R-13.2). La lista de herramientas coincide con el contrato MCP de `design.md`.
- **Alternativas descartadas:**
  - *Conectar `n8n` o el auditor directamente con credenciales de escritura a MySQL:* descartado porque aumenta el riesgo de modificaciones accidentales o no auditadas sobre la base de evidencias.
  - *Exponer endpoints de escritura en el servidor MCP para que el agente cree o edite registros automáticamente:* descartado porque contradice el principio de solo lectura del componente y la restricción de no automatizar acciones externas.
- **Consecuencias:** La base de evidencias queda protegida frente a escrituras desde MCP, y las operaciones de registro o versionado siguen centralizadas en la aplicación web PHP/MySQL con sus validaciones (`INV-1` a `INV-8`); como contrapartida, cualquier registro de bloqueos o resultados parciales debe gestionarse en su flujo correspondiente sin mutar datos vía MCP.
