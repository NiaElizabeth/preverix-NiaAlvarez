# Validación comercial de PREVERIX

## Objetivo del reto

El proveedor de rejillas, plataformas y tuberías FRP/PRFV necesita conocer quién especifica o compra estos productos y por qué canal se registra o presenta su oferta ante Minera Las Bambas. R00 requiere documentar un cargo pertinente o un canal oficial. El hito de R01 es recibir la primera solicitud formal de cotización (RFQ). Un plan de verificación es un paso de preparación. [Documento Base D0](D0.pdf)

La revisión cruzó D0, los [requisitos](../.kiro/specs/preverix-pmv/requirements.md), el [diseño](../.kiro/specs/preverix-pmv/design.md), las [tareas](../.kiro/specs/preverix-pmv/tasks.md) y los registros disponibles de los días 2 a 6. Para el Día 6, la distribución 8/4/3 se contrastó con la bitácora y el código ejecutado. La rúbrica original independiente sigue pendiente de cotejo. [Día 2](validacion.md) · [Día 3](pruebas-dia3.md) · [Día 4](pruebas-dia4.md) · [Día 5](pruebas-dia5.md) · [Día 6](bitacora-dia6.md)

## Evidencia de la prueba integral

| Necesidad empresarial | Funcionalidad | Resultado observado en la base aislada |
| --- | --- | --- |
| Identificar quién participa en compras | Fuente registrada, extractor Gemini, verificador y directorio | El aviso de empleo de MMG produjo tres afirmaciones confirmadas por su fuente, sobre título, sede mencionada y función. El cargo apareció en el directorio con enlace al detalle. La publicación cerró el 14 de septiembre de 2026. |
| Evaluar el respaldo y conservar su historia | Validación determinista, procedencia, vigencia y corrección versionada | Las citas se cotejaron con el fragmento fuente. La publicación quedó dentro del umbral de 24 meses. El flujo web rechazó corroborar una misma afirmación con dos registros del grupo MMG. Una corrección posterior archivó la versión 1 y dejó vigente la 2. |
| Saber qué falta investigar | Matriz de auditoría y tareas correctivas | Se evaluaron nueve celdas y se mantuvieron nueve vacíos. El cargo extraído quedó sin clasificación completa. El auditor conservó separadas las sugerencias y las evidencias confirmadas. |
| Decidir qué verificar antes de contactar | Agente con citas, historial y consultas de lectura | Se consultó por el cargo citado y por una supuesta licitación de tuberías. El agente mostró citas del aviso y orientó a comprobar si existe una convocatoria. Se corrigió la publicación de respuestas que generalizan que todos los registros son DEMO cuando sus citas incluyen evidencia documental. |
| Preparar y consultar un resultado trazable | Plan PHP, reportes y flujo n8n con MCP | n8n produjo un resultado parcial, nueve tareas y un HTML exportable, con R00 intacto. PHP guardó una guía DEMO de seis acciones y la recuperó desde su reporte. También se verificó la persistencia y consulta de un resumen en la pantalla de automatización. |
| Impedir cambios desde MCP | Usuario SELECT y transacción de solo lectura | MariaDB rechazó la escritura de control con el código 1142. |

[Fuente pública de MMG utilizada](https://careers.mmg.com/jobs/especialista-de-contrataciones-bienes-lima-office-apurimac-peru)

## Límites de lo comprobado

- El aviso identifica un cargo y una función de compras. No acreditó una licitación de FRP/PRFV, un contacto personal ni un canal de homologación aplicable. La sede mencionada en una afirmación no bastó para asociar el cargo a una sede del expediente, y la extracción no asignó familia ni nivel. Se conserva el resultado parcial hasta contar con los respaldos exigidos.
- La validación del formulario de corroboración agrupa los dominios de MMG y Las Bambas por su origen corporativo. La prueba fue negativa. No se declaró corroboración cruzada con el material de este caso.
- La aplicación conserva el tratamiento de fecha del dato ausente como vigencia pendiente en las rutas de extracción habilitadas. El texto literal de R-06 exige las dos fechas, por lo que esa excepción implementada sigue como diferencia documental.
- Los datos y las operaciones de esta prueba quedaron en una instancia local desechable. El paquete web excluye los datos de prueba, los respaldos y las credenciales.
