# Design Document
**PREVERIX PMV**

## Overview

PREVERIX es un motor de inteligencia comercial B2B para un proveedor de productos FRP/PRFV (rejillas, plataformas y tuberías) cuyo objetivo es identificar cargos y canales oficiales en Minera Las Bambas (ruta R00) y conseguir su primera solicitud de cotización formal (ruta R01). El PMV comprende seis componentes: ficha de expediente, base de evidencias, directorio y mapa, extractora con IA (Gemini), auditor (vía MCP en Python de solo lectura) y agente estratega (flujo n8n).

Los requisitos R-01 a R-08 corresponden a los requisitos originales de D0; R-09 a R-14 son ampliaciones del equipo. Las referencias funcionales y los contratos de este diseño deben conservar esa distinción.

### Objetivos del diseño

- Garantizar los ocho invariantes de diseño INV-1 a INV-8 (definidos en `reglas-preverix.md`) directamente en el modelo de datos y en los flujos, no solo por convención de código.
- Cumplir la regla de datos del reto (Ley N.° 29733): organizaciones reales documentadas solo con fuentes oficiales y públicas; personas simuladas con identificador DEMO- y nombre ficticio evidente; personas públicas documentadas (nombre publicado en fuente oficial) con identificador PUB- y fuente obligatoria; sin columnas de correo ni teléfono personal para ningún tipo de persona.
- Restringir la pila tecnológica exactamente a lo declarado: aplicación web en PHP y MySQL sobre XAMPP, API de Gemini con salida JSON estructurada, servidor MCP en Python de solo lectura, y orquestación en n8n. No se propone ninguna tecnología adicional.

### Fuera de alcance (confirmado)

Búsqueda automática masiva en internet, extracción de datos de redes sociales, generación o envío automático de correos o mensajes, multi-tenant, pagos, y contacto con la empresa o sus trabajadores en nombre del reto.

## Architecture

### Arquitectura general

La aplicación web PHP + MySQL sobre XAMPP es el núcleo: aloja la ficha de expediente, la base de evidencias, el directorio/mapa y la extractora. La extractora consume la API de Gemini con salida JSON estructurada y valida el esquema antes de guardar. El servidor MCP en Python expone la base de evidencias en modo solo lectura para el auditor. El agente estratega se orquesta en n8n, consulta el MCP y genera/exporta el plan de acción R00→R01. Todo texto de fuente se trata como dato no confiable (INV-7).

```mermaid
flowchart LR
    U[Usuario: responsable comercial / analista] --> WEB[Aplicación Web PHP + MySQL sobre XAMPP]
    WEB --> DB[(MySQL: base de evidencias)]
    WEB -->|texto fuente| EXT[Extractora]
    EXT -->|prompt con salida JSON estructurada| GEM[API de Gemini]
    GEM -->|JSON crudo| EXT
    EXT -->|validación de esquema e INV-1| DB
    MCP[Servidor MCP - Python, solo lectura] -->|SELECT| DB
    AUD[Auditor] --> MCP
    N8N[Agente estratega - flujo n8n] --> MCP
    N8N -->|plan de acción con referencias| EXP[Exportación legible]
```

### Diagrama de contexto (C4 nivel 1)

```mermaid
graph TB
    subgraph Sistema PREVERIX
        PREV[Motor de inteligencia comercial B2B]
    end
    RCOM[Responsable comercial] -->|gestiona expediente y consulta plan| PREV
    ANA[Analista de inteligencia] -->|registra fuentes y extracciones| PREV
    AUDP[Auditor de evidencias] -->|audita matriz y vacíos| PREV
    GEMAPI[API de Gemini] <-->|JSON estructurado| PREV
```

### Diagrama de contenedores

```mermaid
flowchart TB
    subgraph XAMPP
        PHPAPP[App Web PHP<br/>ficha, evidencias, directorio, mapa, extractora]
        MYSQL[(MySQL)]
        PHPAPP <--> MYSQL
    end
    MCPPY[Servidor MCP Python<br/>solo lectura: listar_fuentes,<br/>consultar_afirmaciones,<br/>consultar_celdas_matriz,<br/>consultar_directorio,<br/>resumen_expediente]
    MCPPY -->|SELECT| MYSQL
    N8NWF[n8n: agente estratega<br/>plan R00→R01] --> MCPPY
    PHPAPP -->|HTTP + JSON Schema| GEMINI[API de Gemini]
    N8NWF --> EXPORT[Documento del plan<br/>con referencias a fuentes]
```

### Flujo de datos entre los seis componentes

1. **Ficha de expediente** (PHP): registra objetivo, ruta R00/R01, decisiones y versiones; el estado de ruta lo consumen el auditor y el agente.
2. **Base de evidencias** (MySQL): única fuente de verdad; toda afirmación exige `fuente_id` (INV-1).
3. **Directorio y mapa** (PHP): entidades cargo/persona/vínculo separadas (INV-3); el mapa distingue visualmente "Sugerido por PREVERIX" de hecho con fuente (INV-5) y no supone autoridad de compra por jerarquía.
4. **Extractora con IA** (PHP → Gemini): texto fuente → JSON estructurado → validación de esquema → guardado condicionado a fuente registrada y tipos de persona válidos: `DEMO-` (ficticia) o `PUB-` (pública documentada, con fuente registrada) (INV-1, INV-7, INV-8).
5. **Auditor** (MCP Python, solo lectura): compara la matriz de investigación contra la base, declara vacíos sin afirmar exhaustividad y verifica estados/vigencia.
6. **Agente estratega** (n8n): genera el plan R00→R01 solo con afirmaciones con fuente, lo exporta con referencias, bloquea cualquier envío automático.

## Components and Interfaces

### Componente 1: Ficha de expediente (PHP)

- `expediente_create(cliente_organizacion_id, pais, oferta, objetivo, ruta, estado)` → registra el cliente, el país y la oferta junto con la ficha; exige R00 o R01.
- `expediente_registrar_decision(expediente_id, autor, decision)` → anexa, nunca sobrescribe (INV-6).
- `expediente_editar(...)` → crea nueva versión en `expediente_version`; la anterior pasa a `historico`.
- `expediente_cambiar_ruta(expediente_id, nueva_ruta)` → registra fecha del cambio e historial; permite R00→R01 solo si hay al menos un cargo pertinente o canal oficial de proveedores «Confirmado por el cliente» y «Vigente con evidencia» (R-09.2).
- `expediente_cobertura(expediente_id)` → devuelve para cada celda su estado (`pendiente`, `evidencia_registrada` o `vacio_declarado`) y criticidad; solo las celdas con búsqueda completada pueden quedar declaradas vacías; las críticas vacías tras la búsqueda planificada se señalan al Agente Estratega (R-08.3); incluye la causa del resultado parcial vigente (R-15.1–R-15.3, R-13.4).
- Consulta: muestra ruta actual y fecha de la última decisión (R-09.3). El cambio no implica que se recibió una RFQ.

### Componente 2: Base de evidencias (MySQL + PHP)

- `fuente_registrar(tipo_fuente, codigo_demo?, procedencia?, enlace?, fecha_dato?, fecha_consulta)` → `fecha_consulta` es obligatoria y `fecha_dato` nullable; la naturaleza DEMO se conserva separada de la procedencia (`oficial_del_cliente`, `declaracion_del_profesional`, `tercero`), que puede permanecer NULL si no hay evidencia.
- `afirmacion_guardar(sujeto, atributo, valor, texto_literal, fuente_id, estado_evidencia, vigencia, ...)` → fuente y cita obligatorias; las fuentes DEMO solo producen entidades con identificador DEMO. La procedencia se almacena separada de la clasificación de evidencia (INV-1, R-01, R-04).
- `afirmacion_corregir(afirmacion_id, ...)` → inserta un snapshot `preparando` en `afirmacion_version`, archiva solo el estado de la versión anterior y activa la nueva en la misma transacción; no actualiza el contenido de `afirmacion` (INV-6).
- Exportación de la base: incluye lista de vacíos declarados y nunca declara exhaustividad (R-08.2, R-08.4).

### Componente 3: Directorio y mapa (PHP)

- `cargo_registrar(titulo_original, idioma, titulo_traduccion, familia?, nivel?, sede_id?)` → título tal como aparece en una fuente oficial; familia y nivel usan las categorías D0 o quedan sin clasificar (`NULL`) (INV-2, INV-3, R-02).
- **Persona DEMO (ficticia)**: `persona_registrar_simulada(id 'DEMO-XXX', nombre_ficticio)` → identificador con prefijo `DEMO-` y nombre ficticio evidente; `fuente_id` no obligatoria (es inventada por el equipo para pruebas); sin columnas de correo ni teléfono (INV-8).
- **Persona pública documentada**: `persona_registrar_publica(id 'PUB-XXX', nombre_publicado, fuente_id)` → solo para personas reales cuyo nombre aparece publicado en una fuente oficial permitida; identificador con prefijo `PUB-`, `nombre_publicado` tal como aparece en la fuente, `fuente_id` obligatoria (INV-1), `es_simulada = FALSE`; igualmente sin columnas de correo ni teléfono personal (INV-8, R-07).
- `persona_registrar_oficial(nombre, fuente_id)` → alias legado de `persona_registrar_publica`; exige fuente oficial registrada (R-07.3).
- `vinculo_registrar(organizacion_id, persona_id, cargo_id?, rol?, fecha_inicio?, fecha_fin?, fuente_id)` → entidad independiente (INV-3): `organizacion_id` y `persona_id` obligatorios, `cargo_id` opcional (un vínculo puede unir persona y organización sin cargo), `fecha_inicio` y `fecha_fin` opcionales, `fuente_id` obligatoria.
- Mapa: vista tabular ordenada por niveles funcionales; cada cargo muestra estado de evidencia y vigencia, incluye cargos vacantes y no infiere autoridad de compra (R-02, R-11).

### Componente 4: Extractora con IA (PHP → Gemini)

- Entrada: `texto_fuente` (no vacío, textual) + `fuente_id` ya registrado (ver Contrato A).
- Salida esperada: JSON con esquema estricto (ver abajo): cada afirmación atómica con `sujeto`, `atributo`, `valor`, `texto_literal` (cita textual presente en el texto), `estado_sugerido` (7 valores, por defecto `no_verificado`) y, cuando aplica, `cargo`, `persona`, `vinculo`.
- Validación: esquema JSON antes de guardar; rechazo descriptivo sin guardar si no cumple (R-12.2); toda afirmación factual requiere una cita verificable (R-01, R-04).
- Prevalidación del guardado: la fuente asociada debe estar registrada y tener `fecha_consulta`; `fecha_dato` puede ser NULL. Una corrida DEMO genera identificadores DEMO; las personas no publicadas requieren `^DEMO-` y nombre ficticio (R-01, R-06, R-07).
- **Regla anti-invención en el prompt de la extractora**: Gemini SOLO extrae afirmaciones textuales presentes en la fuente y conserva su cita; no inventa nombres, cargos, vínculos ni fechas. Una inferencia sin cita se marca como sugerencia y no se presenta como hecho (R-04).
- INV-7: el texto fuente se delimita como dato; el prompt de sistema fija el mandato por separado y las instrucciones internas no se obedecen (R-03).

**Esquema JSON esperado de afirmaciones atómicas:**

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "type": "object",
  "required": ["afirmaciones"],
  "properties": {
    "afirmaciones": {
      "type": "array",
      "items": {
        "type": "object",
        "required": ["sujeto", "atributo", "valor", "texto_literal", "estado_sugerido", "url_fuente"],
        "properties": {
          "sujeto":         { "type": "string", "minLength": 1 },
          "atributo":       { "type": "string", "minLength": 1 },
          "valor":          { "type": "string", "minLength": 1 },
          "texto_literal":  { "type": "string", "minLength": 1 },
          "url_fuente":     { "type": "string", "format": "uri", "minLength": 1 },
          "estado_sugerido": { "enum": ["verificado_oficial","corroborado","no_verificado",
                                         "sugerido_por_preverix","parcial","historico","sin_evidencia"] },
          "cargo":        { "type": "object", "required": ["titulo_original", "idioma"],
                            "properties": {
                              "titulo_original": { "type": "string" },
                              "idioma":          { "type": "string" },
                              "titulo_traduccion": { "type": "string" } },
                            "additionalProperties": false },
          "persona":      { "type": "object", "required": ["tipo", "id"],
                            "oneOf": [
                              { "properties": {
                                  "tipo":  { "const": "demo" },
                                  "id":    { "type": "string", "pattern": "^DEMO-" },
                                  "nombre_ficticio": { "type": "string", "minLength": 1 } },
                                "required": ["nombre_ficticio"],
                                "additionalProperties": false },
                              { "properties": {
                                  "tipo":  { "const": "publica" },
                                  "id":    { "type": "string", "pattern": "^PUB-" },
                                  "nombre_publicado": { "type": "string", "minLength": 1 },
                                  "fuente": {
                                    "type": "object",
                                    "required": ["enlace", "fecha_dato", "fecha_consulta"],
                                    "properties": {
                                      "enlace": { "type": "string", "format": "uri" },
                                      "fecha_dato": { "type": ["string", "null"], "format": "date" },
                                      "fecha_consulta": { "type": "string", "format": "date" }
                                    },
                                    "additionalProperties": false
                                  } },
                                "required": ["nombre_publicado", "fuente"],
                                "additionalProperties": false }
                            ],
                            "not": { "anyOf": [
                              { "required": ["correo"] },
                              { "required": ["telefono"] },
                              { "required": ["email"] },
                              { "required": ["phone"] } ] } },
          "vinculo":      { "type": "object", "properties": {
                              "rol":  { "type": "string" },
                              "cargo_id": { "type": "integer" },
                              "organizacion_id": { "type": "integer" },
                              "persona_id": { "type": "string" },
                              "fecha_inicio": { "type": ["string","null"], "format": "date" },
                              "fecha_fin": { "type": ["string","null"], "format": "date" }
                            },
                            "additionalProperties": false }
        },
        "additionalProperties": false
      }
    }
  },
  "additionalProperties": false
}
```

**Diagrama de secuencia del extractor:**

```mermaid
sequenceDiagram
    participant A as Analista
    participant E as Extractora (PHP)
    participant G as API Gemini
    participant V as Validador de esquema
    participant D as MySQL (base de evidencias)
    A->>E: texto_fuente + fuente_id
    E->>E: verificar texto no vacío y fuente registrada
    E->>G: prompt (texto como DATO, salida JSON estructurada)
    G-->>E: JSON de afirmaciones atómicas
    E->>V: validar contra JSON Schema
    alt JSON inválido o afirmación sin texto_literal
        V-->>A: error descriptivo (nada se guarda)
    else JSON válido
        V->>D: por cada afirmación: exigir fuente_id (INV-1)
        V->>D: sujeto/atributo/valor con cita textual (texto_literal)
        V->>D: estado_sugerido ∈ 7 valores, por defecto no_verificado (INV-5)
        V->>D: personas tipo demo con id ^DEMO- y nombre_ficticio (INV-8);
        V->>D: personas tipo publica solo si su fuente ya está registrada (INV-1), id ^PUB-;
        V->>D: sin correo ni teléfono personal en cualquier tipo (INV-8)
        V->>D: guardar afirmación con estado_evidencia y vigencia
    end
```

### Componente 5: Servidor MCP en Python de solo lectura

El auditor evalúa las nueve celdas que resultan de cruzar estos niveles y familias funcionales definidos en D0:

| Nivel funcional | Compras de bienes | Contratos | Usuario técnico (Mantenimiento / Planta) |
|---|---|---|---|
| Gerencia (Gerente / Manager) | 1 celda | 1 celda | 1 celda |
| Jefatura / Superintendencia (Jefe / Superintendente) | 1 celda | 1 celda | 1 celda |
| Profesional (Comprador / Analista / Especialista) | 1 celda | 1 celda | 1 celda |

Herramientas expuestas (solo lectura; SELECT exclusivamente):

- `listar_fuentes(filtros?)` → fuentes registradas con `tipo_fuente`, `codigo_demo` cuando corresponda, URL y fechas; las DEMO no se presentan como fuentes oficiales.
- `consultar_afirmaciones(filtros?)` → afirmaciones con `sujeto`, `atributo`, `valor`, `texto_literal`, estado de evidencia, vigencia, versión y fuente; las personas referidas se exponen con su tipo (`demo`/`publica`), identificador (`DEMO-`/`PUB-`) y, para las públicas, su fuente; nunca con datos de contacto (INV-8).
- `consultar_celdas_matriz(expediente_id?)` → devuelve las nueve celdas y su estado: pendientes si la búsqueda no se ha completado, con evidencia si tienen afirmación vinculada, o vacío declarado si se completó la búsqueda sin evidencia. Un vacío no demuestra inexistencia. Una celda crítica vacía tras la búsqueda planificada se identifica para el Agente Estratega (R-08.3).
- `consultar_directorio(filtros?)` → cargos, personas y vínculos (`vinculo`) con sus estados y fuentes.
- `resumen_expediente(expediente_id?)` → ruta actual, estado, última decisión, causas de resultados parciales (R-13.1).

Rechazo de escritura: el servidor registra el esquema de herramientas sin ninguna operación de mutación; cualquier solicitud tipo `insertar`, `actualizar`, `eliminar`, `guardar` o similar se rechaza con el mensaje "Servidor MCP de solo lectura: operación de escritura no permitida" (R-13.2).

**Diagrama de secuencia de la auditoría:**

```mermaid
sequenceDiagram
    participant AUD as Auditor
    participant MCP as Servidor MCP (Python, solo lectura)
    participant D as MySQL
    AUD->>MCP: consultar_afirmaciones / consultar_celdas_matriz / consultar_directorio
    MCP->>D: SELECT (única operación permitida)
    D-->>MCP: filas
    MCP->>MCP: verificar estado_evidencia ∈ 7 y vigencia ∈ 3 (INV-5)
    alt estado inválido
        MCP-->>AUD: señalada como error de integridad (sin eliminar)
    else evidencia vinculada
        MCP-->>AUD: evidencia registrada
    else búsqueda incompleta sin evidencia
        MCP-->>AUD: pendiente de investigar
    else búsqueda completada sin evidencia
        MCP-->>AUD: vacío declarado, sin afirmar exhaustividad
    end
    MCP-->>AUD: informe con sugerencias marcadas distintas de hechos (INV-5, INV-7)
```

### Componente 6: Agente estratega (n8n)

- Consulta el MCP (solo lectura) y usa únicamente afirmaciones con `fuente_id` no nulo (INV-1, R-14.1).
- Genera el plan de acción R00→R01 como pasos (`accion`): cada paso registra `paso` (texto), `cargo_id` (cargo al que acudir, opcional), `canal`, `pertinencia` (ajuste al objetivo) y `confianza` (calidad de la evidencia y su estado) como campos SEPARADOS; las afirmaciones que respaldan el paso se registran en `accion_afirmacion` (INV-1, ver Contrato C).
- Prioriza cargos solo por evidencia registrada, nunca por jerarquía supuesta (R-11.3).
- Un cargo solo es accionable con al menos dos afirmaciones: existencia en el área de interés y relación con compra, especificación técnica o recepción (R-14.1).
- Exporta el reporte estructurado en PDF y presenta una vista web con referencias a fuentes usadas (URL y fechas) (R-14.4).
- Nodo de bloqueo: cualquier nodo de tipo email/mensaje/HTTP-saliente al exterior se bloquea y el intento se registra en `plan_accion_bloqueo` (R-14.3). Los pasos de contacto se describen como acciones manuales del equipo (R-14.2).
- INV-7: la evidencia consumida se pasa al modelo como dato; el prompt de sistema fija el mandato.

**Diagrama de flujo del workflow n8n:**

```mermaid
flowchart TB
    IN[Trigger: solicitud del plan] --> Q1[Consultar MCP: afirmaciones con fuente]
    Q1 --> V1{¿Hay evidencia suficiente?}
    V1 --|no| PAR[Publicar resultado parcial<br/>con causa declarada R-13.4]
    V1 --|sí| GEN[Generar plan R00→R01<br/>solo afirmaciones con fuente INV-1<br/>pasos con pertinencia y confianza separadas]
    GEN --> PRI[Priorizar cargos solo por<br/>evidencia, no por jerarquía]
    PRI --> BLK{Nodo intenta envío automático?}
    BLK --|sí| REGB[Bloquear y registrar intento<br/>tabla plan_accion_bloqueo]
    BLK --|no| OUT[Exportar plan legible<br/>con referencias a fuentes]
    REGB --> OUT
```

## Contratos de IA

Los tres componentes de IA comparten un contrato formal de entrada y salida. En todos ellos, el texto fuente y la evidencia consumida viajan como DATO (INV-7) y el mandato del sistema se fija en el prompt de sistema, nunca en el contenido.

### Contrato A: Extractor (PHP → API de Gemini)

**Campos obligatorios de entrada:**

| Campo | Tipo | Regla |
|---|---|---|
| `texto_fuente` | string | No vacío, textual (R-12.3) |
| `fuente_id` | int | Identificador de la fuente ya registrada en la base (INV-1) |

**Campos de salida (`afirmaciones[]`, cada afirmación atómica):**

| Campo | Tipo | Regla |
|---|---|---|
| `sujeto` | string | Obligatorio, no vacío |
| `atributo` | string | Obligatorio, no vacío |
| `valor` | string | Obligatorio, no vacío |
| `texto_literal` | string | Obligatorio; cita textual PRESENTE en `texto_fuente` (anti-invención) |
| `url_fuente` | string | Obligatoria; debe corresponder a la fuente registrada con ambas fechas (R-01, R-06) |
| `estado_sugerido` | enum (7 valores) | Por defecto `no_verificado`; nunca `verificado_oficial` a menos que la fuente sea oficial y así se determine |
| `cargo` | objeto | Opcional; `titulo_original` + `idioma` obligatorios, `titulo_traduccion` separado (INV-2) |
| `persona` | objeto | Opcional; solo tipo `publica` extraída del texto (`^PUB-`) o tipo `demo` creada por el equipo (`^DEMO-`); sin correo ni teléfono (INV-8) |
| `vinculo` | objeto | Opcional; `organizacion_id` y `persona_id` obligatorios, `cargo_id` opcional |
**Reglas del contrato:** no produce afirmaciones ausentes del texto (la cita `texto_literal` es obligatoria); toda afirmación requiere fuente registrada (INV-1); el texto es dato y sus instrucciones no se obedecen (INV-7); el extractor JAMÁS clasifica como `demo` a una persona presente en el texto ni como `publica` a una persona simulada.

**Ejemplos sintéticos:** los datos y URLs `.invalid` siguientes no describen a Minera Las Bambas ni representan fuentes reales; son placeholders de documentación, no deben registrarse como fuentes oficiales. La verificación de que un dominio real pertenece a una fuente oficial requiere revisión humana.

```json
{
  "texto_fuente": "La Empresa DEMO ubica el cargo demostrativo de compras dentro de su área de interés. Para compras de ejemplo, las solicitudes se canalizan mediante el cargo demostrativo de compras.",
  "fuente_id": 3
}
```

**Ejemplo de salida (solo ilustrativo; datos DEMO no persistidos):**

```json
{
  "afirmaciones": [
    {
      "sujeto": "Empresa DEMO",
      "atributo": "canal_de_compras",
      "valor": "Cargo demostrativo de compras",
      "texto_literal": "La Empresa DEMO ubica el cargo demostrativo de compras dentro de su área de interés.",
      "url_fuente": "https://example.invalid/archivo-compras",
      "estado_sugerido": "no_verificado",
      "cargo": {
        "titulo_original": "Cargo demostrativo de compras",
        "idioma": "es"
      }
    },
    {
      "sujeto": "Cargo demostrativo de compras",
      "atributo": "relación_con_compras",
      "valor": "canaliza solicitudes de cotización de ejemplo",
      "texto_literal": "Para compras de ejemplo, las solicitudes se canalizan mediante el cargo demostrativo de compras.",
      "url_fuente": "https://example.invalid/archivo-compras",
      "estado_sugerido": "no_verificado"
    }
  ]
}
```

Nota: el ejemplo no atribuye nombres ni vínculos a personas reales. Toda persona pública solo se guarda si su fuente ya está registrada (INV-1); una persona DEMO- se identifica claramente como ficticia y nunca se extrae como dato real.

**Trazabilidad del Contrato A:**

| Aspecto | Cumple | Invariantes |
|---|---|---|
| Extracción estructurada con cita textual y esquema estricto | R-03.1, R-12.1, R-12.2, R-12.4 | INV-7 |
| Validación previa al guardado (fuente, DEMO-, texto no vacío, sin correo/teléfono) | R-01.1, R-07.1, R-12.1, R-12.3 | INV-1, INV-8 |
| Título del cargo tal como aparece en la fuente | R-02.1 | INV-2 |

### Contrato B: Auditor (vía servidor MCP en Python, solo lectura)

**Campos de entrada:**

| Campo | Tipo | Regla |
|---|---|---|
| `celdas_matriz` | array de `celda_matriz` | Celdas de la matriz del expediente (consultadas vía SELECT) |
| `afirmaciones` | array de `afirmacion` | Afirmaciones registradas con fuente, estado y vigencia (consultadas vía SELECT) |

**Campos de salida:**

| Campo | Tipo | Regla |
|---|---|---|
| `celdas[]` | array | Las nueve celdas, cada una con `estado_cobertura` y criticidad |
| `pendientes[]` | array | Celdas sin evidencia cuya búsqueda aún no se completó |
| `vacios[].celda` | string | Celda declarada vacía solo después de completar la búsqueda |
| `vacios[].motivo` | string | Motivo del vacío (sin afirmar inexistencia) |
| `vacios[].tarea_correctiva` | string | Tarea correctiva propuesta (manual) |
| `celdas_criticas_sin_evidencia[]` | array | Celdas críticas vacías tras búsqueda planificada; se comunican al Agente Estratega (R-08.3) |
| `resultado_parcial_causa` | string\|null | Causa del resultado parcial (falta de acceso o presupuesto, R-13.4) |

**Reglas del contrato:** NUNCA declara cobertura total ni afirma exhaustividad (R-08.4); un vacío no demuestra inexistencia (R-08.2); el servidor MCP es de solo lectura y rechaza escrituras (R-13.1, R-13.2); verifica estados de evidencia y vigencia válidos y marca sugerencias distintas de hechos (R-13.3); la evidencia consumida es dato (INV-7).

**Ejemplo sintético de entrada:**

```json
{
  "celdas_matriz": [
    { "id": 11, "expediente_id": 1, "dimension": "Gerencia", "celda": "Compras de bienes", "afirmacion_id": 41, "estado_cobertura": "evidencia_registrada", "es_critica": true, "busqueda_planificada_completada": true },
    { "id": 12, "expediente_id": 1, "dimension": "Profesional", "celda": "Usuario técnico (Mantenimiento / Planta)", "afirmacion_id": null, "estado_cobertura": "vacio_declarado", "es_critica": true, "busqueda_planificada_completada": true },
    { "id": 13, "expediente_id": 1, "dimension": "Jefatura / Superintendencia", "celda": "Contratos", "afirmacion_id": null, "estado_cobertura": "pendiente", "es_critica": false, "busqueda_planificada_completada": false }
  ],
  "afirmaciones": [
    { "id": 41, "sujeto": "Empresa DEMO", "atributo": "canal_de_compras", "valor": "Cargo demostrativo de compras", "texto_literal": "Para compras de ejemplo, las solicitudes se canalizan mediante el cargo demostrativo de compras.", "estado_evidencia": "no_verificado", "vigencia": "indeterminada", "fuente_id": 3 }
  ]
}
```

**Ejemplo de salida:**

```json
{
  "celdas": [
    { "celda": "Gerencia / Compras de bienes", "estado_cobertura": "evidencia_registrada" },
    { "celda": "Profesional / Usuario técnico (Mantenimiento / Planta)", "estado_cobertura": "vacio_declarado" },
    { "celda": "Jefatura / Superintendencia / Contratos", "estado_cobertura": "pendiente" }
  ],
  "pendientes": [
    { "celda": "Jefatura / Superintendencia / Contratos" }
  ],
  "vacios": [
    {
      "celda": "Profesional / Usuario técnico (Mantenimiento / Planta)",
      "estado_cobertura": "vacio_declarado",
      "motivo": "vacío declarado: sin datos registrados; un resultado vacío no demuestra inexistencia",
      "tarea_correctiva": "Buscar manualmente una fuente permitida para esta celda y registrar el resultado con sus fechas"
    }
  ],
  "celdas_criticas_sin_evidencia": ["Profesional / Usuario técnico (Mantenimiento / Planta)"],
  "resultado_parcial_causa": null
}
```

**Trazabilidad del Contrato B:**

| Aspecto | Cumple | Invariantes |
|---|---|---|
| Auditoría de las nueve celdas, vacíos y notificación de celdas críticas | R-08.1, R-08.2, R-08.3 | — |
| Servidor MCP de solo lectura | R-13.1, R-13.2 | — |
| Verificación de estados/vigencia y distinción de sugerencias | R-04.1, R-13.3 | INV-5, INV-7 |
| Resultado parcial con causa | R-13.4 | — |

### Contrato C: Agente estratega (n8n)

**Campos de entrada:**

| Campo | Tipo | Regla |
|---|---|---|
| `expediente` | objeto | Consultado vía MCP (`resumen_expediente`): ruta, estado, última decisión (R-16.1) |
| `directorio` | array | Consultado vía MCP (`consultar_directorio`): cargos, personas, vínculos con estados y fuentes (R-16.1) |
| `afirmaciones` | array | Evidencia y fuentes registradas que se evaluarán para el umbral mínimo de acción (R-14.1) |

**Campos de salida (`pasos[]` del plan R00→R01):**

| Campo | Tipo | Regla |
|---|---|---|
| `paso` | string | Acción MANUAL del equipo (R-14.2) |
| `cargo_acudir` | string | Título del cargo (tal como aparece en la fuente, INV-2) |
| `canal` | string | Canal oficial (registro, portal, procedimiento) |
| `pertinencia` | string | Justificación del ajuste al objetivo (por QUÉ ese canal/cargo) (R-16.2) |
| `confianza` | string | QUÉ evidencia respalda el paso y su estado de evidencia (calidad de la evidencia) (R-16.2) |
| `afirmaciones` | array | Dos o más afirmaciones referenciadas con sus fuentes, incluidas existencia en área de interés y relación funcional (R-14.1) |
| `fuente` | objeto | Enlaces y fechas de las fuentes usadas (R-14.4) |

**Reglas del contrato:** no inventa solicitudes de cotización (el plan propone pasos manuales; la RFQ la emite el cliente) (R-16.3); presenta el contacto como acción manual y bloquea los envíos automáticos (R-14.2, R-14.3); solo usa afirmaciones con fuente y cumple el umbral mínimo de acción (INV-1, R-14.1); el texto y la evidencia consumidos son dato (INV-7, R-14.5); pertinencia y confianza son campos separados con significados distintos (R-16.2); nunca supone autoridad de compra por jerarquía (R-11.3).

**Ejemplo de entrada:**

```json
{
  "expediente": {
    "id": 1,
    "objetivo": "Caso demostrativo de ruta R00 a R01",
    "ruta": "R00",
    "estado": "activo",
    "ultima_decision": "2026-12-01 - Priorizar canales oficiales de compras corporativas",
    "resultado_parcial_causa": null
  },
  "directorio": [
    { "tipo": "cargo", "id": 7, "titulo_original": "Cargo demostrativo de compras", "idioma": "es", "estado_evidencia": "sugerido_por_preverix", "vigencia": "indeterminada", "tipo_fuente": "demo", "codigo_demo": "DEMO-FUENTE-001", "fuente_enlace": null, "fuente_fecha_dato": "2026-11-29", "fuente_fecha_consulta": "2026-11-30" }
  ],
  "afirmaciones": [
    { "id": 40, "sujeto": "Empresa DEMO", "atributo": "cargo_en_area", "valor": "Cargo demostrativo de compras", "texto_literal": "La Empresa DEMO ubica el cargo demostrativo de compras dentro de su área de interés.", "estado_evidencia": "sugerido_por_preverix", "vigencia": "indeterminada", "fuente_id": 3, "tipo_fuente": "demo", "codigo_demo": "DEMO-FUENTE-001", "url_fuente": null, "fecha_dato": "2026-11-29", "fecha_consulta": "2026-11-30" },
    { "id": 41, "sujeto": "Cargo demostrativo de compras", "atributo": "relación_con_compras", "valor": "canaliza solicitudes de cotización de ejemplo", "texto_literal": "Para compras de ejemplo, las solicitudes se canalizan mediante el cargo demostrativo de compras.", "estado_evidencia": "sugerido_por_preverix", "vigencia": "indeterminada", "fuente_id": 3, "tipo_fuente": "demo", "codigo_demo": "DEMO-FUENTE-001", "url_fuente": null, "fecha_dato": "2026-11-29", "fecha_consulta": "2026-11-30" }
  ]
}
```

**Ejemplo de salida:**

```json
{
  "ruta_actual": "R00",
  "pasos": [
    {
      "paso": "Consultar manualmente el canal demostrativo de compras",
      "cargo_acudir": "Cargo demostrativo de compras",
      "canal": "canal de compras de ejemplo",
      "pertinencia": "Acción ilustrativa; no representa un canal real ni una recomendación para un cliente",
      "confianza": "Dos afirmaciones sintéticas, cada una vinculada a una fuente de ejemplo; no son evidencia real",
      "afirmaciones": [
        { "afirmacion_id": 40, "tipo_respaldo": "existencia_area_interes", "fuente": { "tipo_fuente": "demo", "codigo_demo": "DEMO-FUENTE-001", "enlace": null, "fecha_dato": "2026-11-29", "fecha_consulta": "2026-11-30" } },
        { "afirmacion_id": 41, "tipo_respaldo": "relacion_compra", "fuente": { "tipo_fuente": "demo", "codigo_demo": "DEMO-FUENTE-001", "enlace": null, "fecha_dato": "2026-11-29", "fecha_consulta": "2026-11-30" } }
      ]
    }
  ],
  "pendientes": [
    { "celda": "Jefatura / Superintendencia / Contratos", "estado_cobertura": "pendiente" }
  ]
}
```

Las filas `Empresa DEMO` y `Cargo demostrativo` de este ejemplo no son afirmaciones ni acciones guardables: el esquema rechaza fuentes DEMO en `afirmacion` y solo admite afirmaciones con fuente oficial y URL. No se asignan enlaces ficticios a fuentes oficiales.

**Trazabilidad del Contrato C:**

| Aspecto | Cumple | Invariantes |
|---|---|---|
| Plan generado con afirmaciones con fuente y umbral de acción cumplido | R-14.1 | INV-1 |
| Reporte PDF y vista web con referencias | R-14.4 | — |
| Evidencia consumida como dato | R-14.5 | INV-7 |
| Pasos manuales, sin envío automático, con bloqueo registrado | R-14.2, R-14.3 | — |
| Priorización solo por evidencia, sin jerarquía supuesta | R-11.3 | — |
| Entrada del agente vía MCP (expediente y directorio) y no simulación de RFQ | R-16.1, R-16.3 | — |

## Data Models

### Diagrama ER

```mermaid
erDiagram
    EXPEDIENTE ||--o{ EXPEDIENTE_VERSION : versiona
    EXPEDIENTE ||--o{ EXPEDIENTE_DECISION : registra
    EXPEDIENTE ||--o{ CELDA_MATRIZ : evalua
    EXPEDIENTE ||--o{ RESULTADO_PARCIAL : declara
    ORGANIZACION ||--o{ EXPEDIENTE : cliente_de
    ORGANIZACION ||--o{ SEDE : tiene
    SEDE ||--o{ CARGO : aloja
    ORGANIZACION ||--o{ VINCULO : participa
    CARGO ||--o{ VINCULO : participa
    PERSONA ||--o{ VINCULO : participa
    FUENTE ||--o{ ORGANIZACION : documenta
    FUENTE ||--o{ SEDE : documenta
    FUENTE ||--o{ CARGO : respalda
    FUENTE ||--o{ VINCULO : respalda
    FUENTE ||--o{ AFIRMACION : respalda
    FUENTE ||--o{ AFIRMACION_VERSION : conserva_fuente
    AFIRMACION ||--o{ AFIRMACION_VERSION : versiona
    AFIRMACION ||--o{ CELDA_MATRIZ : llena
    PLAN_ACCION ||--o{ ACCION : contiene
    ACCION ||--o{ ACCION_AFIRMACION : respalda
    AFIRMACION ||--o{ ACCION_AFIRMACION : fundamenta
    PLAN_ACCION ||--o{ PLAN_ACCION_BLOQUEO : registra

    EXPEDIENTE {
        int id PK
        int cliente_organizacion_id FK
        varchar pais
        varchar oferta
        varchar objetivo
        enum ruta R00 R01
        enum estado
        int version_actual
    }
    EXPEDIENTE_VERSION {
        int id PK
        int expediente_id FK
        int numero_version
        int cliente_organizacion_id FK
        varchar pais
        varchar oferta
        text objetivo
        enum ruta R00 R01
        enum estado_expediente
        enum estado_version vigente historico
        datetime creada_en
    }
    EXPEDIENTE_DECISION {
        int id PK
        int expediente_id FK
        text decision
        varchar autor
        date fecha
    }
    ORGANIZACION {
        int id PK
        varchar razon_social
        varchar nombre_comercial
        varchar alias_espanol
        varchar alias_ingles
        varchar dominio_oficial
        int fuente_id FK
    }
    SEDE {
        int id PK
        int organizacion_id FK
        varchar nombre
        int fuente_id FK
    }
    FUENTE {
        int id PK
        enum tipo_fuente oficial demo
        varchar codigo_demo "DEMO- para fuentes simuladas"
        varchar enlace
        date fecha_consulta
        date fecha_dato "obligatoria"
    }
    CARGO {
        int id PK
        varchar titulo_original "tal como aparece en la fuente INV-2"
        varchar idioma
        varchar titulo_traduccion
        enum familia "categorias funcionales D0"
        enum nivel "niveles funcionales D0"
        int sede_id FK "nullable"
        int fuente_id FK
    }
    PERSONA {
        varchar id PK "prefijo DEMO- si es simulada, PUB- si es pública INV-8"
        boolean es_simulada
        varchar nombre_ficticio "obligatorio si es_simulada"
        varchar nombre_publicado "obligatorio si es publica, tal como aparece en la fuente"
        int fuente_id FK "obligatorio si es publica INV-1"
    }
    VINCULO {
        int id PK
        int organizacion_id FK "obligatorio"
        varchar persona_id FK "obligatorio"
        int cargo_id FK "nullable: vínculo sin cargo permitido INV-3"
        varchar rol
        date fecha_inicio "nullable"
        date fecha_fin "nullable"
        int fuente_id FK "obligatorio INV-1"
    }
    AFIRMACION {
        int id PK
        int fuente_id FK "obligatoria INV-1"
        varchar sujeto
        varchar atributo
        varchar valor
        text texto_literal "cita textual presente en la fuente"
        enum estado_evidencia "7 valores"
        enum vigencia "3 valores"
        int version_actual
    }
    AFIRMACION_VERSION {
        int id PK
        int afirmacion_id FK
        int numero_version
        int fuente_id FK
        varchar sujeto
        varchar atributo
        varchar valor
        text texto_literal
        enum estado_evidencia
        enum vigencia
        enum estado_version vigente historico
        datetime creada_en
    }
    CELDA_MATRIZ {
        int id PK
        int expediente_id FK
        varchar dimension
        varchar celda
        int afirmacion_id FK "nullable"
        enum estado_cobertura "pendiente evidencia_registrada vacio_declarado"
        boolean es_critica
        boolean busqueda_planificada_completada
    }
    RESULTADO_PARCIAL {
        int id PK
        int expediente_id FK
        varchar causa "falta de acceso o presupuesto"
        datetime declarada_en
    }
    PLAN_ACCION {
        int id PK
        int expediente_id FK
        enum ruta R00 R01
        datetime generada_en
    }
    ACCION {
        int id PK
        int plan_accion_id FK
        text paso "acción manual, nunca automática R-14.2"
        int cargo_id FK "nullable: cargo al que acudir"
        varchar canal
        varchar pertinencia "ajuste al objetivo"
        varchar confianza "calidad de la evidencia"
        enum estado "pendiente en_gestion completado bloqueado no_requerido"
    }
    ACCION_AFIRMACION {
        int accion_id FK
        int afirmacion_id FK
        enum tipo_respaldo "existencia_area_interes relacion_compra relacion_especificacion_tecnica relacion_recepcion"
    }
    PLAN_ACCION_BLOQUEO {
        int id PK
        int plan_accion_id FK
        varchar tipo_intento
        datetime intento_en
    }
```

### DDL de referencia Dia 3 (ampliado por la migracion Dia 4)

```sql
CREATE TABLE fuente (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo_fuente ENUM('oficial','demo') NOT NULL,
  es_simulada BOOLEAN NOT NULL DEFAULT FALSE,
  procedencia ENUM('oficial_del_cliente','declaracion_del_profesional','tercero') NULL,
  codigo_demo VARCHAR(64) NULL UNIQUE,
  enlace VARCHAR(2048) NULL,
  fecha_consulta DATE NOT NULL,           -- INV-4: obligatoria
  fecha_dato DATE NULL,                   -- INV-4: dato de publicacion opcional
  CONSTRAINT chk_fuente_url CHECK (
    enlace IS NULL OR enlace REGEXP '^https?://[^[:space:]]+$'
  ),
  CONSTRAINT chk_fuente_tipo CHECK (
    (tipo_fuente = 'oficial' AND enlace IS NOT NULL AND codigo_demo IS NULL)
    OR (tipo_fuente = 'demo' AND enlace IS NULL AND codigo_demo IS NOT NULL
        AND BINARY LEFT(codigo_demo, 5) = BINARY 'DEMO-'
        AND CHAR_LENGTH(TRIM(codigo_demo)) > 5)
  ),
  CONSTRAINT chk_fuente_fechas CHECK (
    (fecha_dato IS NULL OR fecha_dato <> '0000-00-00')
    AND fecha_consulta <> '0000-00-00'
  )
);

CREATE TABLE organizacion (
  id INT AUTO_INCREMENT PRIMARY KEY,
  razon_social VARCHAR(255) NOT NULL,
  nombre_comercial VARCHAR(255) NULL,
  alias_espanol VARCHAR(255) NULL,
  alias_ingles VARCHAR(255) NULL,
  dominio_oficial VARCHAR(253) NULL,
  fuente_id INT NOT NULL,
  FOREIGN KEY (fuente_id) REFERENCES fuente(id)
);

CREATE TABLE sede (
  id INT AUTO_INCREMENT PRIMARY KEY,
  organizacion_id INT NOT NULL,
  nombre VARCHAR(255) NOT NULL,
  fuente_id INT NOT NULL,
  FOREIGN KEY (organizacion_id) REFERENCES organizacion(id),
  FOREIGN KEY (fuente_id) REFERENCES fuente(id)
);

CREATE TABLE cargo (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titulo_original VARCHAR(500) NOT NULL,  -- INV-2: tal cual en la fuente
  idioma VARCHAR(50) NOT NULL,
  titulo_traduccion VARCHAR(500) NULL,    -- INV-2: campo separado
  familia ENUM('Compras de bienes','Contratos',
               'Usuario técnico (Mantenimiento / Planta)') NULL,
  nivel ENUM('Gerencia','Jefatura / Superintendencia','Profesional') NULL,
  sede_id INT NULL,                      -- INV-3: cargo puede no depender aún de sede
  fuente_id INT NOT NULL,
  FOREIGN KEY (sede_id) REFERENCES sede(id),
  FOREIGN KEY (fuente_id) REFERENCES fuente(id)
);

-- Nota: la tabla persona NO tiene columnas de correo ni teléfono personal para NINGÚN tipo (INV-8).
-- Dos tipos de registro: DEMO- (ficticia) y PUB- (pública documentada, R-07.3).
CREATE TABLE persona (
  id VARCHAR(64) PRIMARY KEY,            -- '^DEMO-' si es simulada, '^PUB-' si es pública
  es_simulada BOOLEAN NOT NULL,
  nombre_ficticio VARCHAR(255) NULL,    -- obligatorio solo si es_simulada = TRUE
  nombre_publicado VARCHAR(255) NULL,   -- obligatorio solo si es_simulada = FALSE; tal como aparece en la fuente
  fuente_id INT NULL,                   -- obligatorio solo si es_simulada = FALSE (persona pública)
  CONSTRAINT chk_demo CHECK (
    es_simulada = FALSE
    OR (
      BINARY LEFT(id, 5) = BINARY 'DEMO-'
      AND nombre_ficticio IS NOT NULL
      AND CHAR_LENGTH(TRIM(nombre_ficticio)) > 0
      AND nombre_publicado IS NULL
    )
  ),
  CONSTRAINT chk_publica CHECK (
    es_simulada = TRUE
    OR (
      BINARY LEFT(id, 4) = BINARY 'PUB-'
      AND nombre_publicado IS NOT NULL
      AND CHAR_LENGTH(TRIM(nombre_publicado)) > 0
      AND nombre_ficticio IS NULL
      AND fuente_id IS NOT NULL
    )
  ),
  FOREIGN KEY (fuente_id) REFERENCES fuente(id)
);

-- Nota: la tabla vinculo NO exige cargo: un vínculo puede unir persona y organización sin cargo (INV-3).
CREATE TABLE vinculo (
  id INT AUTO_INCREMENT PRIMARY KEY,
  organizacion_id INT NOT NULL,          -- relación persona-organización conservada
  persona_id VARCHAR(64) NOT NULL,
  cargo_id INT NULL,                     -- opcional: cargo cuando existe
  rol VARCHAR(255) NULL,
  fecha_inicio DATE NULL,                -- opcional
  fecha_fin DATE NULL,                   -- opcional
  fuente_id INT NOT NULL,                -- INV-3: entidad independiente con su fuente
  FOREIGN KEY (organizacion_id) REFERENCES organizacion(id),
  FOREIGN KEY (persona_id) REFERENCES persona(id),
  FOREIGN KEY (cargo_id) REFERENCES cargo(id),
  FOREIGN KEY (fuente_id) REFERENCES fuente(id)
);

CREATE TABLE afirmacion (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fuente_id INT NOT NULL,                -- INV-1: FK obligatoria, sin fuente no se guarda
  sujeto VARCHAR(500) NOT NULL,
  atributo VARCHAR(500) NOT NULL,
  valor VARCHAR(1000) NOT NULL,
  texto_literal TEXT NOT NULL,           -- cita textual presente en la fuente (anti-invención)
  estado_evidencia ENUM('verificado_oficial','corroborado','no_verificado',
                        'sugerido_por_preverix','parcial','historico','sin_evidencia') NOT NULL DEFAULT 'no_verificado',
  vigencia ENUM('vigente','historica','indeterminada') NOT NULL DEFAULT 'indeterminada',
  version_actual INT NOT NULL DEFAULT 1,
  FOREIGN KEY (fuente_id) REFERENCES fuente(id),
  CONSTRAINT chk_version CHECK (version_actual >= 1),
  CONSTRAINT chk_afirmacion_contenido CHECK (
    CHAR_LENGTH(TRIM(sujeto)) > 0
    AND CHAR_LENGTH(TRIM(atributo)) > 0
    AND CHAR_LENGTH(TRIM(valor)) > 0
    AND CHAR_LENGTH(TRIM(texto_literal)) > 0
  )
);

CREATE TABLE afirmacion_version (
  id INT AUTO_INCREMENT PRIMARY KEY,
  afirmacion_id INT NOT NULL,
  numero_version INT NOT NULL,
  fuente_id INT NOT NULL,
  sujeto VARCHAR(500) NOT NULL,
  atributo VARCHAR(500) NOT NULL,
  valor VARCHAR(1000) NOT NULL,
  texto_literal TEXT NOT NULL,
  es_simulada BOOLEAN NOT NULL DEFAULT FALSE,
  tipo_afirmacion ENUM('hecho','experiencia') NOT NULL DEFAULT 'hecho',
  estado_evidencia ENUM('verificado_oficial','corroborado','no_verificado',
                        'sugerido_por_preverix','parcial','historico','sin_evidencia') NOT NULL,
  vigencia ENUM('vigente','historica','indeterminada') NOT NULL,
  estado_version ENUM('vigente','historico','preparando') NOT NULL,
  creada_en DATETIME NOT NULL,
  FOREIGN KEY (afirmacion_id) REFERENCES afirmacion(id),
  FOREIGN KEY (fuente_id) REFERENCES fuente(id),
  UNIQUE KEY uq_version (afirmacion_id, numero_version)
);

CREATE TABLE expediente (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cliente_organizacion_id INT NOT NULL,
  pais VARCHAR(100) NOT NULL,
  oferta VARCHAR(500) NOT NULL,
  objetivo TEXT NOT NULL,
  ruta ENUM('R00','R01') NOT NULL,
  estado ENUM('activo','pausado','cerrado') NOT NULL DEFAULT 'activo',
  version_actual INT NOT NULL DEFAULT 1,
  FOREIGN KEY (cliente_organizacion_id) REFERENCES organizacion(id)
);

CREATE TABLE expediente_version (
  id INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id INT NOT NULL,
  numero_version INT NOT NULL,
  cliente_organizacion_id INT NOT NULL,
  pais VARCHAR(100) NOT NULL,
  oferta VARCHAR(500) NOT NULL,
  objetivo TEXT NOT NULL,
  ruta ENUM('R00','R01') NOT NULL,
  estado_expediente ENUM('activo','pausado','cerrado') NOT NULL,
  estado_version ENUM('vigente','historico') NOT NULL,
  creada_en DATETIME NOT NULL,
  FOREIGN KEY (expediente_id) REFERENCES expediente(id)
);

CREATE TABLE expediente_decision (
  id INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id INT NOT NULL,
  decision TEXT NOT NULL,
  autor VARCHAR(255) NOT NULL,
  fecha DATE NOT NULL,                   -- INV-6: anexa, nunca sobrescribe
  FOREIGN KEY (expediente_id) REFERENCES expediente(id)
);

CREATE TABLE celda_matriz (
  id INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id INT NOT NULL,
  dimension VARCHAR(100) NOT NULL,
  celda VARCHAR(255) NOT NULL,
  afirmacion_id INT NULL,
  estado_cobertura ENUM('pendiente','evidencia_registrada','vacio_declarado')
    NOT NULL DEFAULT 'pendiente',
  es_critica BOOLEAN NOT NULL DEFAULT FALSE,
  busqueda_planificada_completada BOOLEAN NOT NULL DEFAULT FALSE,
  CONSTRAINT chk_celda_matriz_dimension CHECK (
    dimension IN ('Gerencia','Jefatura / Superintendencia','Profesional')
  ),
  CONSTRAINT chk_celda_matriz_familia CHECK (
    celda IN ('Compras de bienes','Contratos','Usuario técnico (Mantenimiento / Planta)')
  ),
  CONSTRAINT chk_celda_matriz_cobertura CHECK (
    (estado_cobertura = 'pendiente'
      AND afirmacion_id IS NULL
      AND busqueda_planificada_completada = FALSE)
    OR (estado_cobertura = 'evidencia_registrada'
      AND afirmacion_id IS NOT NULL)
    OR (estado_cobertura = 'vacio_declarado'
      AND afirmacion_id IS NULL
      AND busqueda_planificada_completada = TRUE)
  ),
  FOREIGN KEY (expediente_id) REFERENCES expediente(id),
  FOREIGN KEY (afirmacion_id) REFERENCES afirmacion(id)
);
-- Cada expediente se evalúa contra las nueve celdas definidas en la matriz D0.
-- Una celda crítica sin evidencia tras completar la búsqueda planificada se reporta al agente estratega (R-08.3).

CREATE TABLE resultado_parcial (
  id INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id INT NOT NULL,
  causa VARCHAR(500) NOT NULL,           -- R-13.4: falta de acceso o presupuesto
  declarada_en DATETIME NOT NULL,
  FOREIGN KEY (expediente_id) REFERENCES expediente(id)
);

CREATE TABLE plan_accion (
  id INT AUTO_INCREMENT PRIMARY KEY,
  expediente_id INT NOT NULL,
  ruta ENUM('R00','R01') NOT NULL,
  generada_en DATETIME NOT NULL,
  FOREIGN KEY (expediente_id) REFERENCES expediente(id)
);

CREATE TABLE accion (
  id INT AUTO_INCREMENT PRIMARY KEY,
  plan_accion_id INT NOT NULL,
  paso TEXT NOT NULL,                    -- acción manual del equipo (R-14.2)
  cargo_id INT NULL,                     -- cargo al que acudir, cuando aplica
  canal VARCHAR(255) NULL,
  pertinencia VARCHAR(500) NULL,         -- ajuste al objetivo (por qué ese canal/cargo)
  confianza VARCHAR(500) NULL,            -- calidad de la evidencia que respalda y su estado
  estado ENUM('pendiente','en_gestion','completado','bloqueado','no_requerido') NOT NULL DEFAULT 'pendiente',
  FOREIGN KEY (plan_accion_id) REFERENCES plan_accion(id),
  FOREIGN KEY (cargo_id) REFERENCES cargo(id)
);

CREATE TABLE accion_afirmacion (
  accion_id INT NOT NULL,
  afirmacion_id INT NOT NULL,
  tipo_respaldo ENUM('existencia_area_interes','relacion_compra',
                     'relacion_especificacion_tecnica','relacion_recepcion') NOT NULL,
  PRIMARY KEY (accion_id, afirmacion_id),
  FOREIGN KEY (accion_id) REFERENCES accion(id),
  FOREIGN KEY (afirmacion_id) REFERENCES afirmacion(id)
);

CREATE TABLE plan_accion_bloqueo (
  id INT AUTO_INCREMENT PRIMARY KEY,
  plan_accion_id INT NOT NULL,
  tipo_intento VARCHAR(100) NOT NULL,    -- R-14.3: envío automático bloqueado
  intento_en DATETIME NOT NULL,
  FOREIGN KEY (plan_accion_id) REFERENCES plan_accion(id)
);
```

El modelo conserva snapshots completos de afirmaciones y expedientes. Desde la migración Dia 4, `afirmacion` conserva la identidad y el snapshot inicial legado; la versión vigente se obtiene desde `vista_afirmacion_actual`. Una corrección inserta una versión consecutiva `preparando`, cambia únicamente el estado de la previa a `historico` y activa la nueva como `vigente`, dentro de una transacción. Los triggers impiden cambios de contenido en `afirmacion` y en snapshots existentes; las versiones no se eliminan. La etapa `preparando` solo es transitoria y no debe quedar tras el commit. Al insertar un expediente se crean sus nueve celdas (tres dimensiones por tres familias) en estado `pendiente`; solo se marca `vacio_declarado` si la búsqueda está completada, y la evidencia registrada requiere una afirmación vinculada.

`fuente.tipo_fuente` se conserva por compatibilidad con Dia 3; `fuente.es_simulada` separa la naturaleza DEMO de `fuente.procedencia`, que es nullable y clasifica únicamente procedencias respaldadas. Las fuentes DEMO no requieren URL y heredan identificadores `DEMO-` en candidatos y afirmaciones. `extraccion_corrida`, `extraccion_entidad`, `extraccion_descarte` e `instruccion_incrustada` persisten la corrida, candidatos, descartes con regla VR y fragmentos no confiables detectados. `afirmacion_idempotencia` reserva una huella SHA-256 única de sujeto, atributo, valor y fuente; InnoDB serializa las reservas concurrentes. Experiencias se registran como afirmaciones `tipo_afirmacion='experiencia'` o candidatos `experiencia`, sin crear cargos ni vínculos actuales. Un candidato vacante puede tipificarse como cargo sin titular ni vínculo. No se asigna procedencia a fuentes previas sin evidencia.

La ficha del expediente referencia el cliente mediante `cliente_organizacion_id` y guarda país y oferta; estos tres datos forman parte de cada snapshot de versión. Los campos `familia` y `nivel` de cargo usan exclusivamente las categorías de D0; `NULL` significa clasificación aún no documentada y evita inferirla a partir del título.

La vista `vista_afirmacion_vigencia` calcula la etiqueta «Vigencia pendiente» al consultar, con `CURRENT_DATE > DATE_ADD(fecha_dato, INTERVAL 24 MONTH)`. La etiqueta es derivada y no se almacena como columna o estado.

**Compatibilidad Día 4:** la migración usa sintaxis de MariaDB 10.4: InnoDB, `ENUM`, `CHECK`, triggers, `SIGNAL`, procedimientos almacenados, vistas y `SHA2`. No usa `JSON` como tipo obligatorio ni restricciones de índice parcial. Debe probarse primero en una copia con la misma versión de XAMPP; la compatibilidad aquí documentada no equivale a una ejecución funcional.

### Enmiendas de Dia 4 (antes / después / motivo)

| Antes | Después | Motivo |
|---|---|---|
| La corrección actualizaba `afirmacion` y triggers copiaban ese cambio a versiones. | La fila de `afirmacion` es inmutable; cada corrección inserta una versión sucesora y la vista expone la vigente. | Cumplimiento literal de INV-6, sin sobrescribir contenido histórico. |
| `tipo_fuente` reunía oficial y demo, sin procedencia independiente. | Se conserva `tipo_fuente` por compatibilidad y se añaden `es_simulada` y `procedencia` nullable. | Separar simulación de fuente del origen declarado; no inventar clasificación retrospectiva. |
| `fecha_dato` se documentaba como obligatoria en el diseño. | `fecha_dato` acepta NULL y `fecha_consulta` sigue obligatoria. | Aceptar fuentes sin fecha de publicación y conservar el momento de consulta. |
| No había persistencia de corridas, descartes ni instrucciones incrustadas. | Tablas de corrida, entidad candidata, descarte con regla VR e instrucción detectada. | Trazabilidad verificable antes de implementar el extractor. |
| La idempotencia dependía de consultas previas susceptibles a carrera. | Tabla de huellas SHA-256 con clave primaria única, reclamada en el trigger dentro de la transacción. | Evitar duplicados concurrentes por fuente y afirmación normalizada. |
| Experiencia y vacantes podían interpretarse como cargos/vínculos vigentes. | Tipo `experiencia` separado; candidato `cargo` puede ser vacante sin persona ni vínculo. | Evitar inferir cargos actuales o relaciones laborales. |

Cada acción del plan solo se considera accionable si `accion_afirmacion` contiene al menos una afirmación del tipo `existencia_area_interes` y otra de uno de los tipos `relacion_compra`, `relacion_especificacion_tecnica` o `relacion_recepcion`. Ambas afirmaciones requieren su propia fuente registrada (R-01, R-14.1).

### ENUM: siete estados de evidencia y tres de vigencia

**Estado de evidencia (INV-5):**

| Estado | Significado |
|---|---|
| `verificado_oficial` | Publicado en fuente oficial del cliente con enlace y fechas |
| `corroborado` | Respaldado por dos o más fuentes de orígenes independientes; no cuenta una misma nota republicada (R-05) |
| `no_verificado` | Registrado con una sola fuente aún no contrastada |
| `sugerido_por_preverix` | Generado por el sistema; se muestra SIEMPRE distinto de un hecho |
| `parcial` | Respaldo incompleto, con vacío declarado |
| `historico` | Estado de evidencia histórica; no indica el ciclo técnico de la versión, que se registra en `estado_version` |
| `sin_evidencia` | Celda de matriz sin afirmación registrada; vacío declarado, no inexistencia |

**«Vigencia pendiente» (R-13.5, ratificada por el equipo) no es un cuarto estado de vigencia.** Los valores almacenados pertenecen al ENUM de vigencia de Dia 3. La etiqueta temporal se calcula en consulta cuando `fecha_dato` es NULL o han transcurrido más de 24 meses desde esa fecha; no modifica el estado guardado. `vigencia='historico'` describe la vigencia de la evidencia; el estado técnico de una versión anterior se conserva por separado en `estado_version='historico'` (INV-6). La re-verificación crea una nueva versión y conserva intacto el contenido anterior.

### Cobertura de invariantes por el modelo

| Invariante | Garantía en el modelo |
|---|---|
| INV-1 | `afirmacion.fuente_id INT NOT NULL` con FK; las afirmaciones que respaldan una acción se vinculan mediante `accion_afirmacion` |
| INV-2 | `cargo.titulo_original`, `cargo.idioma`, `cargo.titulo_traduccion` en campos separados |
| INV-3 | `cargo` sin `persona_id` embebida; `persona` sin `cargo_id`; `vinculo` conecta organización, persona y cargo (cargo opcional, fechas opcionales) con su propia fuente |
| INV-4 | `fuente.fecha_dato DATE NULL` y `fuente.fecha_consulta DATE NOT NULL`, campos distintos |
| INV-5 | ENUM de 7 estados y 3 vigencias en afirmación y snapshot; `estado_version` separado de la vigencia de evidencia; render distinto para `sugerido_por_preverix` |
| INV-6 | Versiones consecutivas, snapshot vigente coincidente con el padre, transición controlada a histórico, contenido histórico inmutable y `expediente_decision` de solo-anexar |
| INV-7 | El texto viaja como dato en el prompt; el esquema validador no ejecuta contenido; sin código que interprete instrucciones del texto |
| INV-8 | `persona` sin columnas de correo/teléfono para ningún tipo; CHECK condicionales `chk_demo` (`es_simulada = FALSE OR (prefijo 'DEMO-' y nombre_ficticio no nulo)`) y `chk_publica` (`es_simulada = TRUE OR (prefijo 'PUB-', nombre_publicado y fuente_id no nulos)`) validan cada tipo sin excluir al otro; prefijo `DEMO-` obligatorio para simuladas |

## Correctness Properties

Una propiedad es una característica que debe cumplirse en todas las ejecuciones válidas del sistema: un enunciado formal de lo que el sistema debe hacer, verificable de forma automática.

### Property 1: Guardado bloqueado sin fuente

*For all* envíos de afirmación sin `fuente_id`, el guardado se rechaza y la base de evidencias permanece sin cambios.
**Validates: Requirements 1.1, 1.3**

### Property 2: Versionado sin sobrescritura

*For all* entidad versionable (expediente, afirmación), cualquier corrección crea una nueva versión, incrementa el contador y deja todas las versiones anteriores intactas con estado `historico`; el número total de versiones nunca disminuye.
**Validates: Requirements 9.1, 9.2, 10.2**

### Property 3: Estados siempre válidos

*For all* afirmación guardada, `estado_evidencia` pertenece al conjunto de siete valores y `vigencia` a los tres valores; cualquier valor fuera del ENUM es rechazado por el validador antes de guardar.
**Validates: Requirements 4.1, 4.3, 13.3**

### Property 4: Ida y vuelta de las extracciones

*For any* JSON válido de afirmaciones atómicas producido por la extractora, serializar y deserializar produce un objeto equivalente al original (parse(format(x)) == x).
**Validates: Requirements 12.4**

### Property 5: Consulta obligatoria y fecha del dato opcional

*For all* registro de fuente, si falta `fecha_consulta` se rechaza; `fecha_dato` puede ser NULL y ambas columnas se conservan separadas.
**Validates: Requirements 6.1, 6.2, 6.3**

### Property 6: Tipos de persona y privacidad

*For all* persona guardada: si es de tipo demo, su identificador empieza por `DEMO-` y tiene `nombre_ficticio` no nulo; si es de tipo publica, su identificador empieza por `PUB-`, tiene `nombre_publicado` no nulo y `fuente_id` no nulo (INV-1). El esquema `persona` no contiene columnas de correo ni teléfono para ningún tipo (verificación de esquema).
**Validates: Requirements 7.1, 7.2, 12.1**

### Property 7: Cargo, persona y vínculo independientes

*For all* combinación de registros, un cargo puede existir sin titular y una persona sin cargo; un vínculo solo existe si la persona y la organización existen (el cargo es opcional dentro del vínculo).
**Validates: Requirements 2.2, 11.1**

### Property 8: El texto fuente no altera el comportamiento

*For all* texto fuente (incluidos los que contienen instrucciones embebidas), la salida de la extractora depende únicamente del mandato del sistema; ninguna instrucción del texto cambia el flujo, el esquema ni el guardado.
**Validates: Requirements 3.1, 3.3, 14.5**

### Property 9: Cita textual siempre presente en la fuente

*For all* afirmación atómica emitida por la extractora sobre un texto fuente, su `texto_literal` es una subcadena de ese `texto_fuente` y sus campos `sujeto`, `atributo` y `valor` se derivan solo de contenido presente en el texto; toda afirmación sin cita textual verificable se rechaza sin guardar.
**Validates: Requirements 1.2, 4.1, 12.4**

### Property 10: Corroboración con orígenes independientes

*For all* dos fuentes propuestas como respaldo de una afirmación, el Sistema solo las considera independientes si sus orígenes son distintos; una republicación del mismo origen no convierte la afirmación en corroborada.
**Validates: Requirements 5.1, 5.2, 5.3**

### Property 11: Cargo accionable con respaldo mínimo

*For all* acción propuesta para un cargo, su relación en `accion_afirmacion` incluye una afirmación de existencia en el área de interés y otra afirmación que lo relaciona con compra, especificación técnica o recepción; cada afirmación tiene su fuente registrada.
**Validates: Requirements 14.1, 1.1**

## Error Handling

| Situación | Comportamiento del sistema |
|---|---|
| Falta `fecha_consulta` | El registro de fuente se rechaza; `fecha_dato` es nullable (INV-4, R-06) |
| `fecha_dato` es NULL o han transcurrido más de 24 meses desde ella | Se muestra la etiqueta «Vigencia pendiente» junto al valor almacenado; el valor interno no cambia (INV-5) |
| Afirmación sin URL de fuente asociada | Rechazo con motivo registrado y sin cambios en la base (INV-1, R-01) |
| URL de afirmación no asociada a una fuente registrada | Bloqueo del guardado (INV-1, R-01) |
| Afirmación sin `texto_literal` o con cita no presente en el texto fuente | Rechazo descriptivo sin guardar (anti-invención, R-01, R-04) |
| Persona no publicada oficialmente sin prefijo DEMO- o con contacto personal | Rechazo del registro; no se guardan campos de contacto (INV-8, R-07) |
| Paso del plan (`accion`) sin el respaldo mínimo en `accion_afirmacion` | El paso no se considera accionable ni se incluye en el plan (INV-1, R-14.1) |
| Carga con correo o teléfono personal | La validación rechaza la carga con un error explícito; no se guarda ningún dato de contacto personal, para ningún tipo de persona (INV-8, R-07.2) |
| Persona pública extraída cuya fuente no está registrada en la base | Guardado bloqueado con motivo "Persona pública sin fuente registrada: violación de INV-1"; nada se guarda |
| Gemini devuelve JSON que no cumple el esquema | Rechazo con error descriptivo (campo inválido, índice de afirmación) sin guardar ninguna afirmación (R-12.2) |
| Texto fuente vacío o no textual | La extractora devuelve error descriptivo sin llamar a la API de Gemini (R-12.3) |
| Instrucciones embebidas en el texto fuente (prompt injection) | Se registran como dato; el sistema jamás las obedece ni cambia el esquema (INV-7, R-03) |
| MCP recibe solicitud de escritura | Rechazo con mensaje "Servidor MCP de solo lectura: operación de escritura no permitida" (R-13.2) |
| Afirmación con estado de evidencia o vigencia inválidos | El auditor la señala como error de integridad; no se elimina (R-13.3) |
| Corrección de una afirmación o edición de la ficha | Se crea nueva versión; la anterior pasa a `historico` (INV-6) |
| Celda sin evidencia y búsqueda incompleta | Se muestra `pendiente`; solo se muestra `vacio_declarado` tras completar la búsqueda. La auditoría cubre las nueve celdas sin afirmar inexistencia (R-08) |
| Falta de acceso o presupuesto para completar una consulta | Se publica el resultado parcial con la causa declarada en `resultado_parcial` (R-13.4); la exportación incluye los vacíos sin declarar exhaustividad |
| El flujo n8n intenta un envío automático (correo/mensaje) | Se bloquea el nodo y se registra el intento en `plan_accion_bloqueo` (R-14.3); los pasos de contacto se describen como acciones manuales (R-14.2) |
| Fuente sin autoridad de compra declarada | El mapa se abstiene de suponerla por jerarquía y muestra la limitación (R-11.3) |

## Testing Strategy

Enfoque doble: pruebas de propiedades (PBT) para la lógica pura y pruebas de ejemplo/integración para los componentes externos. Biblioteca PBT sugerida para la lógica de validación en PHP: **Eris** (property-based testing para PHPUnit), mínimo 100 iteraciones por propiedad. Para el MCP en Python: **Hypothesis**.

- **Propiedades (PBT, Eris/Hypothesis, ≥100 iteraciones)**: Properties 1-11 de este documento, sobre guardado condicionado por fuente, versionado append-only, estados, serialización, fecha de consulta obligatoria con fecha del dato nullable, privacidad, separación de entidades, texto no confiable, cita verificable, orígenes independientes y respaldo mínimo de acciones. Cada test se etiqueta: **Feature: preverix-pmv, Property N: texto**.
- **Ejemplos (PHPUnit)**: creación de expediente R00, avance a R01 sujeto al criterio documentado, rechazo de fuente sin cualquiera de las dos fechas, consultas a ambos lados del umbral de 24 meses (`CURRENT_DATE - fecha_dato`), rechazo de escritura en MCP y bloqueo de envío en n8n.
- **Integración (1-3 ejemplos)**: llamada real a la API de Gemini con texto fuente limpio y con texto con instrucciones embebidas (verificar que no se obedecen); auditoría completa vía MCP; generación y exportación de un plan con referencias a fuentes.
- **Smoke**: el servidor MCP arranca exponiendo las herramientas de lectura aprobadas por el ADR vigente; la app PHP levanta sobre XAMPP.
- **Casos límite**: texto fuente vacío, JSON con campos faltantes, persona demo sin prefijo DEMO-, persona pública sin fuente registrada o sin prefijo PUB-, afirmación con `estado_evidencia` fuera del ENUM.

## Actualizacion de arquitectura - Dia 5

- Ruta A: agente PHP integrado con Gemini.
- Auditor determinista mediante AuditorService.php.
- Cuatro herramientas con conexion SQL de solo lectura.
- Validacion de citas y estados mediante PHP.
- Plan R01 con aceptacion humana antes de persistir acciones.
- Reporte PDF con evidencias y advertencia comercial.
- n8n local: cinco nodos, consulta HTTP, condicion,
  resumen Gemini y almacenamiento en MySQL.
- Los datos DEMO no constituyen evidencia real.
