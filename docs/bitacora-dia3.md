# Bitacora de implementacion · Dia 3

## A. Prompts y herramientas

**Prompt rector recibido para esta continuacion (Copilot SDK en VS Code):**

> Continua el desarrollo de PREVERIX para el Dia 3. La organizacion objetivo original es Minera Las Bambas, no ANIN. Revisa los documentos originales de `.kiro/specs/preverix-pmv/`, comprueba que `database/schema.sql` y `database/seed.sql` respeten el escenario, no inventes cargos, personas, fuentes ni relaciones laborales de Minera Las Bambas, conserva los datos DEMO con prefijo `DEMO-` y genera las cuatro pantallas PHP solicitadas por la rubrica del Dia 3. No modifiques ni importes datos en XAMPP y no afirmes haber probado la conexion con MariaDB.

Herramientas usadas: lectura de documentos del repositorio y de la rubrica original; consulta web de paginas publicadas en `mmg.com`; edicion del seed y de la aplicacion PHP. No se importaron archivos SQL ni se accedio a la base XAMPP.

## B. Tres fragmentos para explicar

Estas explicaciones son una base de revision; el equipo debe poder verificarlas y expresarlas con sus propias palabras antes de presentar el proyecto.

1. **Fuente obligatoria en el formulario**

   ```php
   if ($sourceId === false || !in_array((int) $sourceId, $sourceIds, true)) {
       $errors[] = 'Selecciona una fuente oficial existente; la fuente es obligatoria.';
   }
   ```

   Impide que el formulario cree una afirmacion sin seleccionar una fuente oficial previamente cargada. La FK y los triggers del esquema siguen siendo la autoridad de base de datos (INV-1).

2. **Trazabilidad del cambio**

   ```php
   UPDATE afirmacion
   SET fuente_id = :source, sujeto = :subject, atributo = :attribute,
       valor = :value, texto_literal = :literal,
       estado_evidencia = :evidence, vigencia = :validity
   WHERE id = :id
   ```

   Este cambio se hace dentro de una transaccion. Los triggers existentes toman el snapshot anterior, lo archivan y crean la nueva version; la aplicacion no inserta ni reescribe manualmente filas historicas (INV-6). Falta ejecutar la prueba V4 en MariaDB.

3. **Matriz inicial**

   ```sql
   INSERT INTO expediente (...)
   SELECT ... FROM organizacion AS o
   WHERE ...;
   ```

   El seed no inserta celdas manualmente. El trigger `trg_preverix_expediente_after_insert` crea la version inicial y las nueve celdas pendientes, evitando duplicados y sin declarar vacios antes de investigar.

## C. Estado de tareas

- **Implementado en esta revision:** semilla conservadora de fuentes oficiales y DEMO; ficha de expediente; directorio con filtros; detalle con fuentes y versiones; formulario de afirmacion con fuente obligatoria; configuracion de ejemplo; instalacion documentada.
- **Pendiente:** ejecutar V1–V5 en MariaDB temporal o XAMPP autorizado; verificar la conexion PDO desde navegador; grabar el video requerido; completar los datos semilla que requieren evidencia oficial adicional; confirmar decisiones de enmienda con el equipo.
- **No ejecutado:** no se importo ni modifico la base de datos existente; no se cambiaron `schema.sql`, requirements, design ni tasks.

## D. Conflictos y decisiones pendientes

1. **Fecha del dato:** la rubrica Dia 3, §3.1, INV-4, dice que `fecha_dato` admite nulo. En cambio, `requirements.md`, R-06 (lineas 69–77), y `design.md`, tabla `fuente` (linea 703), exigen el campo; `database/schema.sql:17` declara `fecha_dato DATE NOT NULL`. Se conserva `NOT NULL` para no contradecir R-06/INV-4. Se requiere decision del equipo sobre si enmendar la rubrica o el esquema.
2. **Cantidades de semilla:** la rubrica §3.2 pide diez cargos, ocho vinculos, 25 afirmaciones y seis acciones. La regla §3.3 limita lo real a la organizacion y fuentes, y el equipo prohibio atribuir cargos o vinculos ficticios a Las Bambas. No se inventan registros para alcanzar esos conteos.
3. **Cargos DEMO:** la rubrica §3.3 pide identificar lo simulado con `DEMO-`, pero `cargo` (schema, linea 84 en adelante) no tiene identificador/indicador DEMO y los triggers `trg_preverix_cargo_fuente_before_insert/update` (schema, lineas 667–691) exigen fuente oficial. No se modifica el modelo para sortear ese control.
4. **R00 a R01:** `design.md`, componente 1 (linea 85), y `requirements.md`, R-09.2 (linea 34), exigen «Confirmado por el cliente» y «Vigente con evidencia». Esos valores no existen en los ENUM de `afirmacion.estado_evidencia` ni `afirmacion.vigencia` de `schema.sql` (lineas 192–201); la aplicacion no finge el avance.
5. **Corroboracion:** `requirements.md`, R-05, requiere fuentes independientes, pero `afirmacion` solo admite un `fuente_id` (`schema.sql:185–227`) y no existe relacion afirmacion-fuente multiple. La aplicacion no marca `corroborado`.
6. **Nombre legal:** la fuente corporativa consultada usa «Minera Las Bambas»; no se agrega «S.A.» sin una fuente legal que lo confirme. El nombre publicado se conserva sin sufijo societario.

## E. Fuentes oficiales consultadas

Fecha de consulta registrada: **2026-12-06**. Las tres paginas son del mismo origen corporativo MMG; no se tratan como fuentes independientes para corroborar una afirmacion.

| URL | Fecha del dato/publicacion registrada | Dato utilizado |
|---|---|---|
| https://www.mmg.com/operations/las-bambas/ | 2026-12-06 (fecha de observacion de la pagina, que no muestra fecha de publicacion) | MMG presenta «Minera Las Bambas» y enlaza el sitio lasbambas.com. No se usa para inferir cargos o personas. |
| https://www.mmg.com/investors/reports-and-presentations/las-bambas-sustainability-report-2024/ | 2025-10-24 (fecha publicada en la pagina) | Titulo «Las Bambas Sustainability Report 2024» y fecha de publicacion mostrada por MMG. |
| https://www.mmg.com/investors/reports-and-presentations/las-bambas-outlook-investors-trip-on-may-2025/ | 2025-05-13 (fecha publicada en la pagina) | Titulo «Las Bambas Outlook – Investors trip in May 2025» y fecha de publicacion mostrada por MMG. |

El sitio directo `lasbambas.com` no pudo consultarse desde la herramienta de lectura; por ello no se registran hechos que solo pudieran comprobarse en ese dominio.

## Enmienda de cierre (revisión estática)
Se corrige la incompatibilidad entre seed y triggers: fuentes DEMO para sujetos DEMO, fuentes oficiales para sujetos reales; se evita seleccionar todas las fuentes oficiales en cada afirmación simulada. Se adapta PHP a los siete estados y tres vigencias, se incluyen cargos sin sede y personas con vínculo de cargo nulo, y se muestra el historial tras corregir. Se conserva la base anterior y se propone instalación limpia en preverix_dia3, sin ejecutar 003. INV-4 se alinea con la rúbrica: fecha del dato nullable y ausencia indicada como vigencia pendiente. La confirmación de cliente y corroboración de fuentes DEMO son ejercicios ficticios, no confirmación real. Pendiente ratificar enmiendas y ejecutar V1–V5. No se declara prueba SQL exitosa: el entorno de revisión no dispone de servidor MariaDB ni pdo_mysql.
