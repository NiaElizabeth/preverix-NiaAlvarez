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
