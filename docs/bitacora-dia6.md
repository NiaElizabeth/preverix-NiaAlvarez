# Bitacora Dia 6 - PREVERIX

## Pruebas implementadas
- `VerificadorTest`: 8 pruebas VR-1 a VR-8 con fixtures fijos.
- `AuditorTest`: 4 pruebas de clasificacion determinista, incluida la frase exacta para nueve celdas cubiertas.
- `PlanR01Test`: 3 pruebas: plan valido, cita vacia y mezcla invalida entre pertinencia y confianza.
- Sin conexion a base de datos ni llamadas reales a Gemini; VR-1 usa transporte simulado.
- `PlanR01Validator` contiene la validacion real usada por `app/plan.php` y permite probarla de forma aislada.

## PHPUnit y ejecucion
- `phpunit.xml` registra exclusivamente las 15 pruebas del Dia 6 y desactiva el cache de resultados.
- El PHPUnit incluido en XAMPP no funciona con PHP 8.4 (`each()` eliminado). Se ejecuto con PHPUnit 11.5.58 via PHAR oficial y el PHP CLI de XAMPP.
- Comando: `php C:\xampp\php\phpunit-11.phar --configuration phpunit.xml`
- Compatible con XAMPP que incluya PHP 8.2 o posterior.

## Resultados
- PHPUnit: 15 pruebas, 42 aserciones, 0 fallidas.
- Regresion: `extraction_verifier_test.php` (10), `extraction_materializer_test.php` (7) y `extractor_schema_test.php` (15), todas aprobadas.
- Se corrigio una expectativa de prueba: la evidencia simulada se clasifica como `Solo sugerida`, de acuerdo con `clasificarCelda`.
- `mensajeSinVaciosDetectados` concentra la condicion real del auditor y se prueba sin base de datos.
- `phpunit.xml` incluye `VerificadorTest.php`, `AuditorTest.php` y `PlanR01Test.php`.

## Seguridad y correcciones del Dia 6

- Se verificaron 15 pruebas PHPUnit con 43 aserciones.
- Se corrigio la restriccion del nombre de la base de datos en extraer.php, conservando las comprobaciones de migracion.
- Se ejecutaron cinco ataques de prompt injection.
- Resultado: ocho afirmaciones aceptadas, un descarte y cinco instrucciones detectadas.
- Se verificaron consultas preparadas PDO y escape HTML.
- Se revisaron patrones de secretos en el historial Git.
- Se comprobaron permisos SELECT del agente y MCP.
- Se corrigio la exposicion de excepciones en agente.php y extraer.php.
- Se utilizo ChatGPT como apoyo tecnico y para ejemplos de ataques.
- Se registraron los resultados en docs/seguridad.md.
- Las pruebas de regresion finalizaron sin fallos.
- Pendientes: verificaciones finales de seguridad y despliegue.


## Registro de asistencia de IA

Resumen de las solicitudes realizadas durante el Dia 6
(no constituye una transcripcion literal):

- Implementar 15 pruebas PHPUnit sobre el verificador,
  auditor y validador del plan R01.
- Verificar que las pruebas ejecuten codigo real.
- Corregir la validacion de citas y la separacion
  entre pertinencia y confianza.
- Revisar los resultados de los ataques de instrucciones.
- Diagnosticar la migracion 004 del extractor.
- Revisar permisos, consultas SQL y mensajes de error.
- Apoyar la estructura y revision de gobernanza.

## Resultado definitivo

PHPUnit 11.5.58, PHP 8.2.12.
15 pruebas, 43 aserciones y cero fallos.
Este resultado sustituye el resultado inicial de 42 aserciones.


## Registro de asistencia de IA

Resumen de las solicitudes realizadas durante el Dia 6
(no constituye una transcripcion literal):

- Implementar 15 pruebas PHPUnit sobre el verificador,
  auditor y validador del plan R01.
- Verificar que las pruebas ejecuten codigo real.
- Corregir la validacion de citas y la separacion
  entre pertinencia y confianza.
- Revisar los resultados de los ataques de instrucciones.
- Diagnosticar la migracion 004 del extractor.
- Revisar permisos, consultas SQL y mensajes de error.
- Apoyar la estructura y revision de gobernanza.

## Resultado definitivo

PHPUnit 11.5.58, PHP 8.2.12.
15 pruebas, 43 aserciones y cero fallos.
Este resultado sustituye el resultado inicial de 42 aserciones.

## Cierre del Día 6

### Decisiones y enmiendas

- Despliegue público mediante Alwaysdata.
- Recuperación e integración de las bases de datos anteriores.
- Configuración de usuarios de solo lectura para el agente y MCP.
- Cambio de modelo Gemini ante errores de disponibilidad HTTP 503.
- Verificación de las seis revisiones de seguridad, con sus limitaciones documentadas.

### Resultados

- PHPUnit: 15 pruebas aprobadas y 43 aserciones sin fallos.
- Cinco ataques adversarios procesados y registrados.
- Pruebas de inyección SQL y XSS realizadas.
- Permisos de lectura comprobados.
- Manejo de errores mediante mensajes genéricos.
- Aplicación disponible en https://preverix-nia.alwaysdata.net/

### Registro de consultas con IA

Se utilizó ChatGPT para revisar la estructura de gobernanza, contrastar el acta de aceptación con la rúbrica, orientar las pruebas de seguridad y resolver problemas técnicos del despliegue.

### Pendientes

- Verificación integral del plan R01 posterior al ATQ-5.
- Comprobación efectiva de la conexión local del servidor MCP.
- Publicación de la release v1.0 y video final.