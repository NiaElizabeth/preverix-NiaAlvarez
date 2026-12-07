# PREVERIX · PMV para Minera Las Bambas

- **Estudiante:** Nia Elizabeth Alvarez Calagua
- **Curso:** Inteligencia Artificial · VI Ciclo · 2026-II · Universidad Nacional de Cañete (UNDC)

PREVERIX es un PMV de inteligencia comercial B2B para un proveedor de productos FRP/PRFV (rejillas, plataformas y tuberías) orientado a Minera Las Bambas. Esta entrega implementa cuatro pantallas para la ficha de expediente, el directorio, el detalle de evidencia y el registro/corrección de afirmaciones. No contacta a terceros ni simula una solicitud de cotización recibida.

El PMV mantiene sus seis componentes definidos en D0; esta entrega cubre el núcleo del Día 3 y no implementa todavía el extractor Gemini, el auditor MCP ni el agente estratega n8n.

## Documentación del proyecto

- [Documento Base D0](docs/D0.pdf)
- [Validación y trazabilidad](docs/validacion.md)
- [ADR-001: Cumplimiento de INV-1](docs/adr/ADR-001-cumplimiento-inv1-fuente-obligatoria.md)
- [ADR-002: Servidor MCP de solo lectura](docs/adr/ADR-002-servidor-mcp-python-solo-lectura.md)
- [Producto](.kiro/steering/product.md)
- [Tecnología](.kiro/steering/tech.md)
- [Estructura](.kiro/steering/structure.md)
- [Reglas e invariantes](.kiro/steering/reglas-preverix.md)
- [Requisitos](.kiro/specs/preverix-pmv/requirements.md)
- [Diseño](.kiro/specs/preverix-pmv/design.md)
- [Tareas](.kiro/specs/preverix-pmv/tasks.md)

## Requisitos

- XAMPP con Apache, PHP 8 y MariaDB/MySQL.
- PDO con el controlador `pdo_mysql`.
- El esquema actual de `database/schema.sql`.

## Instalación local

1. Coloca el repositorio en `C:\xampp\htdocs\preverix`.
2. Inicia Apache y MariaDB/MySQL desde el panel de XAMPP.
3. En phpMyAdmin, importa `database/schema.sql`. El archivo crea/selecciona la base `preverix`.
4. Importa `database/seed.sql` en la base `preverix`.
5. Copia `app\config.example.php` como `app\config.php`. Ajusta host, puerto, usuario y clave para tu instalación local. `app\config.php` está ignorado por Git y no debe subirse.
6. Abre `http://localhost/preverix/app/` en el navegador.

La semilla registra fuentes oficiales consultadas, el caso hipotético y ocho personas DEMO sin vínculos con Minera Las Bambas. El trigger del expediente crea la versión inicial y sus nueve celdas. No se cargan cargos ni relaciones laborales del cliente sin evidencia oficial suficiente.

## Pantallas

- `app/expediente.php`: crea/edita la ficha, anexa decisiones y muestra la matriz.
- `app/directorio.php`: filtros tabulares para cargos y personas.
- `app/detalle.php`: evidencia y versiones del sujeto seleccionado.
- `app/afirmacion.php`: registro/correccion con fuente oficial obligatoria.

La aplicación no permite cambiar R00 a R01 porque los estados «Confirmado por el cliente» y «Vigente con evidencia» exigidos por R-09.2 no están en los ENUM actuales del esquema. Tampoco ofrece `corroborado`: la tabla solo vincula una fuente por afirmación y no puede probar independencia.

## Alcance y validacion

No se ejecutaron `schema.sql` ni `seed.sql` en la base de XAMPP. La compatibilidad visual y la conexión PDO deben verificarse en el entorno local después de configurar `app/config.php`.

La semilla no cumple todos los mínimos numéricos de la rúbrica del Día 3: faltan cargos, vínculos, 25 afirmaciones y seis acciones, porque producirlos para Minera Las Bambas sin fuentes oficiales implicaría inventar evidencia o relaciones. Los motivos y conflictos con los documentos están descritos en [docs/bitacora-dia3.md](docs/bitacora-dia3.md).

## Revisión de cierre Día 3 (copia corregida)
La instalación nueva usa `preverix_dia3` para preservar la base `preverix` anterior. No ejecutar la migración 003 sobre la base existente. Desde la carpeta extraída, con Apache y MariaDB activos, ejecutar `powershell -ExecutionPolicy Bypass -File .\INSTALAR.ps1` (asume root local sin contraseña, puerto 3306). Alternativamente importar schema.sql y seed.sql en una base nueva y copiar config.example.php a config.php. Ejecutar verificar.sql y revisar conteos. URL: http://localhost/preverix-dia3/app/. Las afirmaciones DEMO usan fuentes DEMO; la confirmación y corroboración simuladas no constituyen hechos reales. La sección de alcance anterior corresponde a la revisión previa y queda superada por este cambio de código, pendiente de pruebas locales.
