import os
import pymysql
from pathlib import Path
from dotenv import load_dotenv
from mcp.server.fastmcp import FastMCP

load_dotenv(Path(__file__).resolve().parents[1] / ".env")

mcp = FastMCP("PREVERIX", host="127.0.0.1", port=8086, stateless_http=True, json_response=True)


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
        connect_timeout=5,
        init_command="SET SESSION TRANSACTION READ ONLY"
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
def resumen_expediente(expediente_id: int) -> dict:
    """Devuelve el expediente y su última decisión."""
    filas = consultar("""
        SELECT e.id, e.oferta, e.objetivo, e.ruta, e.estado, o.razon_social AS cliente,
               (SELECT d.decision FROM expediente_decision d WHERE d.expediente_id=e.id
                ORDER BY d.fecha DESC, d.id DESC LIMIT 1) AS ultima_decision
        FROM expediente e JOIN organizacion o ON o.id=e.cliente_organizacion_id
        WHERE e.id=%s
    """, (expediente_id,))
    if not filas:
        raise ValueError("Expediente no encontrado")
    return filas[0]


@mcp.tool()
def consultar_directorio(expediente_id: int) -> list[dict]:
    """Devuelve los cargos reales clasificados en sedes del cliente del expediente."""
    return consultar("""
        SELECT c.id, c.titulo_original, c.familia, c.nivel, c.idioma,
               f.enlace, f.fecha_dato, f.fecha_consulta
        FROM expediente e JOIN sede s ON s.organizacion_id=e.cliente_organizacion_id
        JOIN cargo c ON c.sede_id=s.id JOIN fuente f ON f.id=c.fuente_id
        WHERE e.id=%s AND c.es_simulado=0 AND f.es_simulada=0
          AND c.familia IS NOT NULL AND c.nivel IS NOT NULL
        ORDER BY c.id
    """, (expediente_id,))


@mcp.tool()
def consultar_respaldos_r01(expediente_id: int) -> list[dict]:
    """Consulta respaldos funcionales explícitos y canales oficiales vigentes del expediente."""
    return consultar("""
        SELECT DISTINCT base.cargo_id, base.tipo_respaldo, v.id, v.fuente_id,
               v.enlace, v.fecha_dato, v.fecha_consulta, v.estado_evidencia, v.valor
        FROM (
            SELECT a.cargo_id, aa.tipo_respaldo, aa.afirmacion_id, c.titulo_original
            FROM plan_accion p JOIN accion a ON a.plan_accion_id=p.id
            JOIN accion_afirmacion aa ON aa.accion_id=a.id
            JOIN cargo c ON c.id=a.cargo_id JOIN sede s ON s.id=c.sede_id
            JOIN expediente e ON e.id=p.expediente_id AND e.cliente_organizacion_id=s.organizacion_id
            WHERE p.expediente_id=%s AND aa.tipo_respaldo IN (
                'existencia_area_interes', 'relacion_compra',
                'relacion_especificacion_tecnica', 'relacion_recepcion'
            )
            UNION ALL
            SELECT NULL, 'canal_oficial', v.id, NULL
            FROM expediente e JOIN organizacion o ON o.id=e.cliente_organizacion_id
            JOIN vista_afirmacion_actual v ON v.sujeto IN (o.razon_social,o.nombre_comercial,o.alias_espanol)
            WHERE e.id=%s AND v.atributo='canal' AND v.procedencia='oficial_del_cliente'
              AND v.estado_evidencia='confirmado_por_el_cliente'
        ) base JOIN vista_afirmacion_actual v ON v.id=base.afirmacion_id
        WHERE v.es_simulada=0 AND v.fuente_es_simulada=0 AND v.enlace REGEXP '^https?://'
          AND (base.tipo_respaldo='canal_oficial' OR (
              BINARY v.sujeto=BINARY base.titulo_original AND (
                  (base.tipo_respaldo='existencia_area_interes'
                   AND v.atributo='titulo' AND BINARY v.valor=BINARY base.titulo_original)
                  OR (base.tipo_respaldo<>'existencia_area_interes' AND v.atributo='funcion')
              )
          ))
          AND v.tipo_afirmacion='hecho' AND v.vigencia='vigente_con_evidencia'
          AND v.fecha_dato <= CURRENT_DATE AND CURRENT_DATE <= DATE_ADD(v.fecha_dato, INTERVAL 24 MONTH)
          AND v.estado_evidencia IN ('confirmado_por_el_cliente','corroborado_por_fuentes_independientes')
        ORDER BY v.id, base.cargo_id, base.tipo_respaldo
    """, (expediente_id, expediente_id))


@mcp.tool()
def ver_vacios(expediente_id: int | None = None) -> list[dict]:
    """Consulta los vacíos y tareas correctivas del auditor determinista."""
    import json
    from urllib.parse import parse_qsl, urlencode, urlsplit, urlunsplit
    from urllib.request import urlopen

    url = os.getenv("PREVERIX_AUDITOR_URL", "http://127.0.0.1:8085/api_auditor.php")
    if expediente_id is not None:
        partes = urlsplit(url)
        parametros = dict(parse_qsl(partes.query))
        parametros["id"] = str(expediente_id)
        url = urlunsplit(partes._replace(query=urlencode(parametros)))
    with urlopen(url, timeout=15) as respuesta:
        datos = json.load(respuesta)
    return datos["vacios"]


if __name__ == "__main__":
    import argparse

    parser = argparse.ArgumentParser()
    parser.add_argument("--http", action="store_true", help="Habilita MCP HTTP en 127.0.0.1:8086")
    args = parser.parse_args()
    mcp.run(transport="streamable-http" if args.http else "stdio")
