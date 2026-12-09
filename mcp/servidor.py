import os
import pymysql
from pathlib import Path
from dotenv import load_dotenv
from mcp.server.fastmcp import FastMCP

load_dotenv(Path(__file__).resolve().parents[1] / ".env")

mcp = FastMCP("PREVERIX")


def conectar():
    usuario = os.environ["MCP_DB_USER"]

    if usuario != "preverix_mcp":
        raise RuntimeError("Usuario MCP no autorizado")

    return pymysql.connect(
        host=os.environ["MCP_DB_HOST"],
        port=int(os.environ["MCP_DB_PORT"]),
        user=usuario,
        password=os.environ["MCP_DB_PASSWORD"],
        database=os.environ["MCP_DB_NAME"],
        charset="utf8mb4",
        cursorclass=pymysql.cursors.DictCursor,
        connect_timeout=5
    )


def consultar(sql, parametros=()):
    conexion = conectar()
    try:
        with conexion.cursor() as cursor:
            cursor.execute(sql, parametros)
            return cursor.fetchall()
    finally:
        conexion.close()


@mcp.tool()
def buscar_cargos(
    familia: str = "",
    nivel: str = "",
    solo_sin_titular: bool = False
) -> list[dict]:
    """Busca cargos por familia, nivel y ausencia de titular."""

    sql = """
    SELECT
        c.id,
        c.codigo_demo,
        c.titulo_original,
        c.titulo_traduccion,
        c.idioma,
        c.familia,
        c.nivel,
        c.es_simulado,
        a.estado_evidencia,
        CASE
            WHEN a.id IS NULL THEN NULL
            WHEN a.vigencia = 'historico' THEN 'historico'
            WHEN a.fecha_dato IS NULL
              OR CURRENT_DATE > DATE_ADD(a.fecha_dato, INTERVAL 24 MONTH)
            THEN 'vigencia_pendiente'
            ELSE a.vigencia
        END AS vigencia,
        COALESCE(f.codigo_demo, f.enlace) AS fuente,
        f.fecha_dato,
        f.fecha_consulta,
        NOT EXISTS (
            SELECT 1 FROM vinculo v
            WHERE v.cargo_id = c.id
              AND (v.fecha_fin IS NULL
                   OR v.fecha_fin >= CURRENT_DATE)
              AND (v.fecha_inicio IS NULL
                   OR v.fecha_inicio <= CURRENT_DATE)
        ) AS sin_titular
    FROM cargo c
    JOIN fuente f ON f.id = c.fuente_id
    LEFT JOIN vista_afirmacion_actual a ON a.id = (
        SELECT aa.id
        FROM vista_afirmacion_actual aa
        WHERE (
            CONVERT(aa.sujeto USING utf8mb4)
                COLLATE utf8mb4_unicode_ci =
            CONVERT(COALESCE(c.codigo_demo, c.titulo_original)
                USING utf8mb4) COLLATE utf8mb4_unicode_ci
            OR EXISTS (
                SELECT 1 FROM extraccion_entidad ee
                WHERE ee.extraccion_corrida_id =
                    aa.extraccion_corrida_id
                AND CONVERT(ee.identificador USING utf8mb4)
                    COLLATE utf8mb4_unicode_ci =
                    CONVERT(COALESCE(c.codigo_demo,
                    CAST(c.id AS CHAR)) USING utf8mb4)
                    COLLATE utf8mb4_unicode_ci
                AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(
                    ee.candidato_original, '$.atributo'))
                    USING utf8mb4) COLLATE utf8mb4_unicode_ci =
                    CONVERT(aa.atributo USING utf8mb4)
                    COLLATE utf8mb4_unicode_ci
                AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(
                    ee.candidato_original, '$.valor'))
                    USING utf8mb4) COLLATE utf8mb4_unicode_ci =
                    CONVERT(aa.valor USING utf8mb4)
                    COLLATE utf8mb4_unicode_ci
                AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(
                    ee.candidato_original, '$.texto_literal'))
                    USING utf8mb4) COLLATE utf8mb4_unicode_ci =
                    CONVERT(aa.texto_literal USING utf8mb4)
                    COLLATE utf8mb4_unicode_ci
            )
        )
        ORDER BY aa.id DESC LIMIT 1
    )
    WHERE 1 = 1
    """

    parametros = []

    if familia:
        sql += " AND c.familia = %s"
        parametros.append(familia)

    if nivel:
        sql += " AND c.nivel = %s"
        parametros.append(nivel)

    if solo_sin_titular:
        sql += """
        AND NOT EXISTS (
            SELECT 1 FROM vinculo v
            WHERE v.cargo_id = c.id
              AND (v.fecha_fin IS NULL
                   OR v.fecha_fin >= CURRENT_DATE)
              AND (v.fecha_inicio IS NULL
                   OR v.fecha_inicio <= CURRENT_DATE)
        )
        """

    sql += " ORDER BY c.titulo_original LIMIT 200"

    return consultar(sql, parametros)


@mcp.tool()
def ver_afirmaciones(codigo: str) -> list[dict]:
    """Consulta afirmaciones de un cargo o persona por su codigo."""

    sql = """
    SELECT
        a.id,
        a.sujeto,
        a.atributo,
        a.valor,
        a.texto_literal,
        a.estado_evidencia,
        CASE
            WHEN a.vigencia = 'historico' THEN 'historico'
            WHEN a.fecha_dato IS NULL
              OR CURRENT_DATE > DATE_ADD(a.fecha_dato, INTERVAL 24 MONTH)
            THEN 'vigencia_pendiente'
            ELSE a.vigencia
        END AS vigencia,
        a.es_simulada,
        a.version_actual,
        COALESCE(a.codigo_demo, a.enlace) AS fuente,
        a.procedencia,
        a.fecha_dato,
        a.fecha_consulta
    FROM vista_afirmacion_actual a
    WHERE CONVERT(a.sujeto USING utf8mb4)
        COLLATE utf8mb4_unicode_ci =
        CONVERT(%s USING utf8mb4)
        COLLATE utf8mb4_unicode_ci
    OR EXISTS (
        SELECT 1 FROM extraccion_entidad ee
        WHERE ee.extraccion_corrida_id =
            a.extraccion_corrida_id
        AND CONVERT(ee.identificador USING utf8mb4)
            COLLATE utf8mb4_unicode_ci =
            CONVERT(%s USING utf8mb4)
            COLLATE utf8mb4_unicode_ci
        AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(
            ee.candidato_original, '$.atributo'))
            USING utf8mb4) COLLATE utf8mb4_unicode_ci =
            CONVERT(a.atributo USING utf8mb4)
            COLLATE utf8mb4_unicode_ci
        AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(
            ee.candidato_original, '$.valor'))
            USING utf8mb4) COLLATE utf8mb4_unicode_ci =
            CONVERT(a.valor USING utf8mb4)
            COLLATE utf8mb4_unicode_ci
        AND CONVERT(JSON_UNQUOTE(JSON_EXTRACT(
            ee.candidato_original, '$.texto_literal'))
            USING utf8mb4) COLLATE utf8mb4_unicode_ci =
            CONVERT(a.texto_literal USING utf8mb4)
            COLLATE utf8mb4_unicode_ci
    )
    ORDER BY a.id
    LIMIT 200
    """

    return consultar(sql, (codigo, codigo))


@mcp.tool()
def ver_vacios() -> list[dict]:
    """Consulta los vacios del auditor determinista PREVERIX."""
    import json
    from urllib.request import urlopen

    with urlopen(
        "http://127.0.0.1:8085/api_auditor.php",
        timeout=15
    ) as respuesta:
        datos = json.load(respuesta)

    return datos["vacios"]


if __name__ == "__main__":
    mcp.run(transport="stdio")
