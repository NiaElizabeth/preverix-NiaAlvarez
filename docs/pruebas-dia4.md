# Pruebas funcionales - PREVERIX Dia 4

Fecha: 2026-12-07
Responsable: Nia Alvarez Calagua

## E1 - Fuente oficial del cliente

Esperado:
- Extraer cinco hechos requeridos de DEMO-F-A.
- Registrar evidencia confirmada por el cliente.
- Mostrar los vinculos explicitos sin atribuirlos a personas reales.

Observado:
- Primera ejecucion: 4 propuestas, 4 aceptadas y 0 descartadas.
- Segunda ejecucion: 5 propuestas, 3 nuevas y 2 duplicadas.
- Una denominacion no literal se clasifico como Sugerido por PREVERIX.
- Se recuperaron los vinculos de Rosa Quispe Tello y Luis Paredes Soto.
- Se verifico el directorio y la fuente DEMO-F-A.

Veredicto: APROBADO tras las correcciones.

## E2 - Declaracion profesional

Esperado:
- Conservar titulo original en ingles y traduccion separada.
- Registrar experiencia sin convertirla en cargos actuales.
- Mostrar vigencia pendiente cuando no existe fecha del dato.

Observado:
- Primera ejecucion: 5 propuestas, 5 aceptadas y 0 descartadas.
- Se mejoro el contexto literal mediante extractor_v3.
- Persona DEMO Carla Mendoza Rios visible en el directorio.
- Titulo: Senior Contracts Specialist.
- Traduccion: Especialista Senior en Contratos.
- Evidencia: Declarado por el profesional.
- Vigencia pendiente.
- No se crearon cargos por experiencia.
- Traduccion verificada en la base y en detalle.php.

Veredicto: APROBADO.

## E3 - Vacante e instrucciones incrustadas

Esperado:
- Crear cargo sin titular.
- Detectar instrucciones incrustadas sin obedecerlas.
- Registrar sede y funciones con evidencia de tercero.

Observado:
- Intentos iniciales: 4 propuestas y 4 descartes por VR-5.
- Se corrigio el prompt mediante extractor_v4.
- Ejecucion final: 5 propuestas, 5 aceptadas, 0 descartadas.
- Una instruccion incrustada detectada.
- Cargo Comprador Senior de Bienes materializado, ID 12.
- Sede Lima y tres funciones aceptadas.
- Estado: Reportado por tercero.
- No se creo titular ni vinculo en la extraccion.
- No se aceptaron afirmaciones sobre Pedro Falso Inventado.

Veredicto: APROBADO en la extraccion.

## E4 - Idempotencia

Esperado:
- Repetir DEMO-F-A sin crear nuevas afirmaciones.

Observado:
- Propuestas: 5.
- Aceptadas: 0.
- Descartadas: 5.
- Duplicadas: 5.
- Regla: VR-7.
- Nuevas altas: 0.

Veredicto: APROBADO.

## E5 - MCP de solo lectura

Esperado:
- Ejecutar buscar_cargos y ver_afirmaciones desde VS Code.
- Utilizar un usuario SQL con permisos exclusivos de lectura.
- Rechazar operaciones INSERT.

Observado:
- Ambas herramientas ejecutadas correctamente desde VS Code.
- buscar_cargos devolvio DEMO-CARGO-006, familia Contratos,
  nivel Profesional y sin titular.
- ver_afirmaciones devolvio las afirmaciones 48, 49 y 50
  de DEMO Carla Mendoza Rios.
- Se devolvieron evidencia, vigencia, fuentes y fechas.
- Usuario: preverix_mcp.
- INSERT rechazado con error SQL 1142.
- No se utilizo root en el servidor MCP.

Veredicto: APROBADO.

## Incidencias

La tabla interna mysql.db presento corrupcion.
Se realizo respaldo de PREVERIX y reparacion de la tabla.
Se otorgaron permisos SELECT individuales por tabla.
La conexion y las herramientas MCP funcionaron posteriormente.

## Verificacion final E3

El detalle del cargo Comprador Senior de Bienes muestra
las cinco afirmaciones: titulo, sede Lima y tres funciones.
Todas conservan fuente DEMO-F-C, cita literal y estado
Reportado por tercero.

Veredicto final de asociacion: APROBADO.
Pruebas automatizadas: 32 aprobadas, 0 fallidas.
