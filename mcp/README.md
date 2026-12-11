# PREVERIX MCP

Servidor MCP de solo lectura desarrollado con Python y FastMCP.

## Dependencias

- mcp 1.30.0
- pymysql 1.2.4
- python-dotenv 1.2.4

## Instalacion

Crear un entorno virtual:

    python -m venv .venv

Instalar dependencias:

    .venv\Scripts\python.exe -m pip install -r mcp\requirements.txt

Configurar las variables MCP_DB_* en el archivo .env local.

## Herramientas

### buscar_cargos

Parametros:
- familia
- nivel
- solo_sin_titular

Devuelve cargos, titulo original, traduccion, evidencia,
vigencia, fuente y ausencia de titular.

### ver_afirmaciones

Parametro:
- codigo

Devuelve afirmaciones asociadas al codigo de cargo o persona,
incluyendo evidencia, citas, vigencia y fechas de fuente.

### ver_vacios

Devuelve los vacíos del auditor determinista. Configura `PREVERIX_AUDITOR_URL` si la API utiliza otra ruta o puerto. El valor predeterminado es `http://127.0.0.1:8085/api_auditor.php`.

## Conexion con VS Code

Utilizar .vscode/mcp.json.
Iniciar PREVERIX mediante MCP: List Servers.

Transporte: stdio.

## Seguridad

- Usuario SQL independiente: preverix_mcp.
- Permisos SELECT por tabla.
- Consultas parametrizadas.
- No se utilizan credenciales root.
- No se publican contrasenas.
- INSERT rechazado con error 1142.
- Los registros DEMO representan escenarios simulados.

## Plan R01 en n8n

Ejecuta PHP en local desde la raíz del proyecto con `php -S 127.0.0.1:8085 -t app`. Configura en `.env` la cuenta `preverix_mcp` con permisos SELECT sobre las tablas y vistas consultadas. El servidor abre sus conexiones en modo de solo lectura. Para ejecutar el flujo, inicia el transporte HTTP con `.venv-dia5/Scripts/python.exe mcp/servidor.py --http`. Escucha en `127.0.0.1:8086/mcp`. Conserva el arranque sin argumentos para clientes stdio.

En n8n, importa `n8n/flujo_plan_r01.json`, selecciona el ID en **Seleccionar expediente** y ejecuta manualmente. Usa n8n en el mismo host que MCP. El flujo llama a `resumen_expediente`, `consultar_directorio`, `consultar_respaldos_r01` y `ver_vacios` con nodos MCP Client. El nodo final entrega el JSON y el archivo HTML en la pestaña **Binary**. Abre el HTML y usa **Imprimir → Guardar como PDF**.

El flujo puede proponer la revisión manual de un canal oficial vigente. Para proponer un cargo exige dos afirmaciones distintas con respaldo tipificado en `accion_afirmacion`, una de existencia y otra de compra, especificación o recepción. Las referencias de contexto de verificación quedan fuera de ese umbral. Si faltan respaldos entrega un resultado parcial con causa y tareas correctivas. Generar el reporte conserva la ruta y los datos del expediente. La automatización anterior de resúmenes se importa por separado.
