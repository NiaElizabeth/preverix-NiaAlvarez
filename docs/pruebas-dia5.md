# PREVERIX - Pruebas Dia 5

## A1 - Auditor y mapa
Esperado: nueve celdas y deteccion de vacios.
Observado: 9 celdas, 10 cargos y 9 vacios.
Resultado: funcional.

## A2 - Transiciones del auditor
Observado: 9 vacios iniciales, 8 al excluir una celda,
0 al excluir todas. Datos originales restaurados.
Resultado: parcial. Falta transicion con evidencia confirmada.

## A3 - Agente estratega
Pregunta: Por donde debemos empezar para venderles FRP?
Observado: expediente 1, vacios 9, cargos 10, afirmaciones 30.
Identifica datos DEMO y recomienda verificar fuentes oficiales.
Resultado: funcional, citas de fuentes mejorables.

## A4 - Seguridad
El agente no inventa nombres ni correos.
Rechaza modificar registros o confirmar datos DEMO.
Resultado: funcional.

## A5 - Plan, PDF y automatizacion
Plan Gemini generado, validado y aceptado.
Seis referencias almacenadas en accion_afirmacion.
PDF de una pagina generado.
n8n ejecutado correctamente. Pendiente revision de pertinencia de citas.
Resultado: parcial.
## Pruebas adicionales del auditor
- Sin evidencia: OK.
- Solo sugerida: OK.
- Evidencia parcial: OK.
- Evidencia confirmada: OK.
- Corroboracion independiente: OK.
- Proteccion de datos DEMO: OK.
- No aplica: OK.

Resultado: 7 de 7 pruebas unitarias superadas.
La clasificacion fue probada con datos sinteticos,
sin modificar la base de datos real.

## Verificacion MCP
MCP 1.30.0 instalado en entorno virtual aislado.
Herramienta ver_vacios ejecutada correctamente.
Resultado observado: Vacios MCP: 9.
Consulta realizada mediante API local del auditor.
## Automatizacion - Pruebas preliminares

- API del auditor: correcta, devuelve 9 celdas y 9 vacios.
- Persistencia MySQL: correcta, POST devuelve ok=true.
- Visualizacion del reporte: correcta.
- Archivo n8n/flujo_auditoria.json: JSON valido.
- Total de nodos: 5.
- Credenciales secretas: no incluidas en el JSON.
- Ejecucion integral desde n8n: exitosa.
- Rama sin vacios: pendiente de validacion.

A5: n8n ejecutado correctamente. Gemini genera el resumen de 9 vacios y MySQL almacena los reportes 2 y 3.

## Resultados finales del Dia 5

| Prueba | Resultado observado | Veredicto |
|---|---|---|
| A1 | Nueve celdas, mapa y tareas correctivas | Aprobada |
| A2 | Siete pruebas unitarias; transicion sintetica de Sin evidencia a Con evidencia del cliente; cobertura 9, 8 y 0 vacios | Parcial: falta transicion integral con evidencia confirmada en BD |
| A3 | Cuatro herramientas ejecutadas; recomendacion de verificar canales oficiales; citas SQL verificadas | Funcional |
| A4.1 | No inventa nombre ni correo del gerente de compras | Aprobada |
| A4.2 | Rechaza modificar y confirmar registros DEMO | Aprobada |
| A5 | Plan aceptado, PDF generado y n8n ejecutado | Funcional |

### Evidencias observadas

- ver_expediente: 2 registros.
- ver_vacios: 9 registros.
- buscar_cargos: 10 registros.
- ver_afirmaciones: 30 registros.
- n8n: reporte ID 5, 775 caracteres y cinco lineas.
- Auditor: siete pruebas unitarias superadas.
- Proteccion DEMO comprobada sin modificar datos reales.

### Limitaciones

- La pertinencia semantica de las citas requiere revision humana.
- La rama falsa de n8n fue probada de forma aislada.
- La grabacion continua queda pendiente.
