# Producto: PREVERIX (PMV)

## Qué es PREVERIX
PREVERIX convierte lo que una empresa proveedora vende y el cliente corporativo objetivo en un expediente vivo con cargos, funciones, evidencia verificable, ruta de ingreso y acciones concretas ("Mejor prever que corregir"). Opera sobre el caso de un proveedor de productos de plástico reforzado con fibra de vidrio (FRP/PRFV: rejillas, plataformas y tuberías) sin historial previo que busca ingresar a Minera Las Bambas (Perú), corporativo y operaciones, en áreas de logística, compras, abastecimiento, contratos, materiales y almacenes, avanzando de R00 (conocer la organización / identificar cargo o canal pertinente) a R01 (conseguir la primera solicitud de cotización RFQ por vía oficial), buscando en español e inglés.

## Quién es el usuario
El ejecutivo comercial B2B o responsable de desarrollo de negocios de la empresa proveedora. El éxito se mide en pasos bajo control del proveedor (registro, homologación, respuesta y primera RFQ formal), no en ventas garantizadas ni listas sin respaldo.

## Los seis componentes del PMV (alcance mínimo)
1. Ficha de expediente: registro del cliente, oferta FRP/PRFV, ruta (R00/R01), objetivo y decisiones del equipo.
2. Base de evidencias: entidades separadas en MySQL para organizaciones, sedes, cargos, personas, vínculos, afirmaciones (claims) y fuentes con fechas.
3. Directorio y mapa: visualización estructurada de cargos, personas simuladas, estados de evidencia y vigencia.
4. Extractor con IA: módulo con API de Gemini y salida JSON estructurada que extrae afirmaciones atómicas a partir de un texto fuente proporcionado.
5. Auditor: componente conectado vía servidor MCP de solo lectura que contrasta la matriz de investigación con lo registrado y declara vacíos.
6. Agente estratega: flujo en n8n que propone el plan de acción R01 a partir de la base y exporta el reporte.

## Fuera del alcance del reto
Quedan fuera la búsqueda automática masiva en internet, la extracción de datos de redes sociales, la generación o envío automático de correos o mensajes, las cuentas de varios clientes y los pagos.