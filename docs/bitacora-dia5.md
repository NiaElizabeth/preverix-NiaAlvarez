# Bitacora Dia 5 - PREVERIX
Autora: Nia Alvarez Calagua

## Decisiones tecnicas
- Ruta A: agente integrado en PHP con Gemini.
- Auditor determinista mediante PHP y SQL.
- Consultas del agente con usuario SQL de solo lectura.
- Separacion de datos reales y simulados.
- Plan R01 validado mediante PHP antes de aceptarlo.
- Citas almacenadas como contexto de verificacion.
- PDF imprimible de una pagina.
- n8n local elegido para evitar exponer la aplicacion.

## Archivos implementados
- app/auditor.php
- app/services/AuditorService.php
- app/agente.php
- app/services/GeminiApiClient.php
- app/plan.php
- app/reporte.php
- app/api_auditor.php
- app/api_resumen.php
- app/automatizacion.php
- database/migrations/005_dia5_auditor.sql
- database/migrations/006_dia5_citas.sql
- docs/reporte-r01.pdf
- docs/pruebas-dia5.md
- prueba_a2.php

## Resultados
- Nueve celdas auditadas.
- Diez cargos registrados.
- Agente conectado a Gemini.
- Rechazo de modificaciones mediante el agente.
- Seis acciones R01 almacenadas con referencias.
- PDF generado y actualizado.

## Incidencias
- Error HTTP 400 de Gemini corregido.
- Restriccion SQL de celdas no aplicables corregida.
- Instalacion de n8n demorada por npm.

## Pendientes
- Ejecucion real del flujo n8n completada.
- Prueba de transicion con evidencia confirmada.
- Revision de pertinencia de citas.
- Actualizacion del servidor MCP.
- Grabacion del video.

## Uso de inteligencia artificial
ChatGPT apoyo en la implementacion, depuracion,
redaccion y revision de pruebas.
La autora ejecuto las pruebas locales y verifico
los resultados observados.
## Persistencia de reportes de automatizacion

- Se creo la migracion 007_dia5_reporte_automatizacion.sql.
- Se implemento la tabla reporte_automatizacion.
- La API valida que el resumen no supere 1000 caracteres.
- Se almacena el reporte mediante una consulta preparada.
- La pantalla automatizacion.php muestra los reportes registrados.
- La prueba manual POST devolvio ok=true y reporte_id=1.
- Se elimino el reporte de prueba para no confundirlo con una ejecucion real de n8n.
- Se detecto una incompatibilidad de una dependencia de n8n con Node.js 26.
- Se decidio utilizar Node.js 24 como alternativa.
- La ejecucion real de n8n fue exitosa.

Automatizacion local n8n 2.50.8 verificada. Flujo de cinco nodos ejecutado y exportado. Reportes visibles en PREVERIX.

## Cierre del Dia 5

Ruta elegida: A, agente integrado en PHP con Gemini.

Decisiones:
- Auditor determinista sin decisiones delegadas a IA.
- Cuatro herramientas PHP con usuario SQL de solo lectura.
- Verificacion de identificadores y estados mediante PHP.
- Evidencias desplegables para mejorar la legibilidad.
- Plan R01 validado antes de su aceptacion.
- Automatizacion n8n local, sin envio de mensajes.
- Resumen estructurado de cinco elementos convertido a cinco lineas.

Cambios y correcciones:
- Permisos adicionales documentados en migracion 008.
- Prueba sintetica de transicion del auditor.
- Eliminacion de reintentos adicionales por problemas de latencia.
- Ajustes del prompt para evitar contactos inventados.
- Separacion de pertinencia comercial y confianza documental.

Se utilizo asistencia de IA para revisar codigo, prompts,
pruebas y documentacion. Las ejecuciones se realizaron
en el entorno local del estudiante.
