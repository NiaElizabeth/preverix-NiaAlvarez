# PREVERIX — Nia Alvarez

**Ingeniería de Sistemas · UNDC · Inteligencia Artificial · 2026-II**
**Caso:** proveedor de rejillas, plataformas y tuberías FRP/PRFV que estudia a **Minera Las Bambas** para planificar su entrada comercial. La RFQ futura es un objetivo, no una compra ni una solicitud recibida.

## Ejecutar la aplicación

Configura PHP 8.2 o superior con PDO MySQL, cURL y mbstring, y MariaDB. Abre `app/index.php` para consultar el panel general. El expediente enlaza su auditoría y su Plan R01. Desde **Planes guardados**, abre el reporte y elige **Imprimir / Guardar PDF**. La vista de impresión usa A4 y el reporte consulta las acciones y citas guardadas en SQL. El mapa muestra la auditoría al momento de abrir el reporte.

Para Gemini y el agente, configura `PREVERIX_ENV_FILE` en el proceso PHP con la ruta absoluta de un archivo privado basado en `.env.example`. El agente requiere una cuenta SQL distinta, con permisos SELECT sobre las tablas y vistas que consulta. Para MCP consulta [su guía local](mcp/README.md).

Importa `n8n/flujo_auditoria.json`, ajusta las dos URL locales a la instalación y asigna al nodo Gemini una credencial HTTP Header Auth con nombre de encabezado `x-goog-api-key`. El flujo se ejecuta manualmente. La API de escritura de resúmenes acepta JSON desde localhost. Si configuras `PREVERIX_N8N_TOKEN` en PHP, añade una credencial de encabezado `Authorization: Bearer …` al nodo que guarda el reporte.

El [flujo del Plan R01 por MCP](n8n/flujo_plan_r01.json) se ejecuta localmente y entrega el plan y su reporte imprimible. Consulta el [arranque de MCP](mcp/README.md#plan-r01-en-n8n) y el [procedimiento de actualización para Alwaysdata](docs/despliegue.md#actualización-de-la-aplicación-en-alwaysdata).

## Alcance exacto del Día 3

La entrega del Día 3 cubría cuatro pantallas en PHP y MySQL/MariaDB:

| Pantalla | Dirección | Qué se comprueba |
| --- | --- | --- |
| P1 Expediente | `app/expediente.php` | Crear y editar cliente, país, oferta, objetivo; matriz de nueve celdas |
| P2 Directorio | `app/directorio.php` | Filtrar cargos/personas por familia, nivel, estado, vigencia y registros sin titular/sin cargo |
| P3 Evidencia | `app/detalle.php` | Títulos originales y traducciones, enlaces, fechas, atributos, historial |
| P4 Afirmaciones | `app/afirmacion.php` | Fuente obligatoria, nuevo dato, corrección con versiones |

Los registros identificados `DEMO-` son **ficticios** y no representan personal, cargos o vínculos reales de Minera Las Bambas. Los hechos reales proceden exclusivamente de fuentes públicas registradas, nunca de inferencias sobre trabajadores. No hay correos ni teléfonos personales.

## Instalación LIMPIA para una computadora sin PREVERIX

1. Iniciar **Apache** y **MySQL** en XAMPP. Comprobar que PHP tenga PDO MySQL habilitado.
2. Extraer el ZIP completo en una carpeta de trabajo (no ejecutar dentro del ZIP).
3. Abrir PowerShell en esa carpeta y ejecutar `powershell -ExecutionPolicy Bypass -File .\INSTALAR.ps1`.
4. El instalador solo acepta una base nueva y `C:\xampp\htdocs\preverix-dia3` inexistente; **no sobrescribe datos previos**.
5. Abrir `http://localhost/preverix-dia3/app/`.
6. Consultar `database/verificar.sql` desde phpMyAdmin o el cliente MySQL y revisar los resultados.

**Instalación manual:** importar `database/schema.sql`, `database/seed.sql`, las migraciones 004 a 007 en orden y `database/seed_dia4.sql` sobre `preverix_dia3`. Copiar las carpetas `app/` y `prompts/` a `C:\xampp\htdocs\preverix-dia3`; copiar `app/config.example.php` como `app/config.php` y completar la conexión local. **Nunca publicar `config.php`.**

## Actualización SEGURA para la instalación que ya funciona

Desde el ZIP extraído: `powershell -ExecutionPolicy Bypass -File .\ACTUALIZAR.ps1`. Este script **no ejecuta SQL ni borra la base**, revisa sintaxis PHP, guarda respaldo de la aplicación fuera de `htdocs`, copia pantallas, servicios, recursos y prompts, y mantiene `app/config.php`. Abrir la app y presionar `Ctrl+F5`.

> No volver a ejecutar `INSTALAR.ps1` ni importar el seed sobre la base que ya funciona. Si se hicieron correcciones de datos desde P4, reimportar el seed puede alterar su demostración.

## Datos semilla esperados y demostración

**6 fuentes** (3 páginas oficiales MMG y 3 DEMO), **10 cargos**, **8 personas DEMO**, **8 vínculos**, **25 afirmaciones**, **9 celdas**, **1 expediente**, **6 acciones R01 pendientes**. Las siete etiquetas de evidencia y las tres vigencias deben estar representadas. Ejecuta `database/verificar.sql`: incluye conteos y búsquedas de sujetos con fuente de tipo incompatible. Los conteos de una base viva pueden ser mayores después de pruebas de registro.

**Fuentes oficiales registradas** (todas de un mismo origen corporativo, por tanto no constituyen corroboración independiente):

- https://www.mmg.com/operations/las-bambas/
- https://www.mmg.com/investors/reports-and-presentations/las-bambas-sustainability-report-2024/
- https://www.mmg.com/investors/reports-and-presentations/las-bambas-outlook-investors-trip-on-may-2025/

## Rúbrica: cinco verificaciones V1–V5

Sigue `docs/pruebas-dia3.md` y `docs/guion-video-dia3.md`. Para V1, un formulario sin fuente debe rechazar el envío; el INSERT con `fuente_id = NULL` también debe fallar en la base. Para V4, crea/corrige **desde P4**, luego abre el historial en P3 o consulta la versión. No sustituir pruebas en vivo por capturas.

## Documentación del proyecto

- [Pruebas y SQL](docs/pruebas-dia3.md)
- [Guion del video de máximo 3 minutos](docs/guion-video-dia3.md)
- [Bitácora Día 3, cinco bloques](docs/bitacora-dia3.md)
- [D0](docs/D0.pdf), [requisitos](.kiro/specs/preverix-pmv/requirements.md), [diseño](.kiro/specs/preverix-pmv/design.md), [tareas](.kiro/specs/preverix-pmv/tasks.md)
- [Validación](docs/validacion.md), [ADR-001](docs/adr/ADR-001-cumplimiento-inv1-fuente-obligatoria.md), [ADR-002](docs/adr/ADR-002-servidor-mcp-python-solo-lectura.md)

## Seguridad y límites

La app utiliza PDO y sentencias preparadas, y las credenciales se guardan en `app/config.php` (ignorado por Git). Mantener la app solo en un entorno de demostración local. La función de corrección del esquema usa triggers de MySQL para archivar versiones: la aplicación actualiza la proyección `afirmacion` y el trigger inserta el historial. Este punto tiene **una diferencia de implementación respecto a la redacción literal de INV-6**, que solicita insertar explícitamente una nueva versión, aunque los historiales resultantes sean comprobables; revisar con el docente antes de calificarlo como cumplimiento pleno.

El documento oficial evalúa también **el video y la publicación en Padlet**. Un ZIP no puede demostrar esos pasos ni garantizar 20/20 por sí solo.
