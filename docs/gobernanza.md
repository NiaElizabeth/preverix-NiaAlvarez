# Gobernanza y uso responsable de PREVERIX

**Responsable:** Nia Alvarez Calagua

**Proyecto:** PREVERIX — PMV v1.0

**Fecha:** 09/12/2026

## 1. Propósito del sistema

PREVERIX nació con la idea de hacer más simple la búsqueda, el orden y el análisis de datos comerciales sobre proveedores industriales. Está pensado para ser utilizado por **analistas comerciales, responsables de ventas y áreas encargadas de la gestión o evaluación de proveedores industriales**.

Con esta herramienta se pueden revisar evidencias, notar rápido qué datos están faltando y armar planes de acción que ayuden a decidir mejor.

La intención nunca fue que el sistema decida por el usuario, sino darle un respaldo práctico para que haga su trabajo con más claridad.

## 2. Protección de datos personales

Mientras desarrollaba el proyecto trabajé con fuentes oficiales y registros de prueba —donde **todas las personas registradas son ficticias**—, los cuales se distinguen fácilmente porque llevan códigos `DEMO`.

Para mí era clave cuidar la privacidad y respetar lo que pide la **Ley N.° 29733** (Ley de Protección de Datos Personales), evitando usar datos personales privados sin permiso. En caso de escalar el sistema para utilizar datos reales, será indispensable contar previamente con una **base legal o el consentimiento expreso** de las personas, aplicar el principio de **minimización de datos** (recopilar solo lo estrictamente necesario) y garantizar el respeto a los **derechos de sus titulares** (acceso, rectificación, cancelación y oposición — ARCO).

Por eso mismo, el sistema está diseñado para priorizar los medios institucionales y evitar sugerir contactos por números o canales personales.

## 3. Uso responsable de la inteligencia artificial

Para garantizar un funcionamiento transparente y controlado en PREVERIX, las responsabilidades del flujo se dividen de la siguiente manera:

* **Gemini:** Se encarga de la extracción de información relevante a partir de las fuentes y de proponer recomendaciones comerciales.
* **PHP:** Ejecuta la verificación mediante reglas deterministas antes de dar por válida una afirmación o sugerencia.
* **n8n:** Automatiza la generación y el flujo de reportes dentro del proceso.
* **Usuario:** Realiza la revisión crítica de la evidencia y toma la decisión final.

Como la IA puede equivocarse o malinterpretar un dato, la verificación determinista en PHP revisa las afirmaciones antes de considerarlas válidas. Además, tomé en cuenta la **Ley N.° 31814** para asegurar un uso responsable de la IA, manteniendo siempre la supervisión y el control humano detrás del proceso.

## 4. Riesgos y medidas de control

A medida que avanzaba con el desarrollo fui detectando varios riesgos que podían comprometer tanto la seguridad como el buen funcionamiento de la aplicación:

| Riesgo | Probabilidad | Impacto | Medida de control | Estado |
| --- | --- | --- | --- | --- |
| **Inyección SQL** | Media | Alto | Consultas preparadas (`PDO`) y validación de filtros | Implementado (pendiente de pruebas formales de seguridad) |
| **XSS** | Media | Alto | Escape de salida HTML con `htmlspecialchars` | Implementado (pendiente de pruebas formales de seguridad) |
| **Exposición de credenciales** | Baja | Alto | Archivos de configuración separados y revisión de historial en Git | Implementado (pendiente de auditoría final antes de despliegue) |
| **Modificación no autorizada** | Baja | Alto | Permisos de solo lectura (`SELECT`) en cuentas del agente y MCP | Configurado (pendiente validar conexiones efectivas) |
| **Manipulación de IA** | Alta | Alto | Filtro contra instrucciones maliciosas y verificador determinista en PHP | Implementado (pendiente de pruebas de evasión/prompt injection) |

Aunque los controles principales ya están incorporados en el PMV, todavía quedan verificaciones pendientes —como las pruebas formales de seguridad y la comprobación de las conexiones efectivas de los permisos— antes de llevar el sistema a producción.

## 5. Limitaciones y responsabilidad

Uno de los límites más claros de PREVERIX es que su utilidad depende de qué tan buenas estén las fuentes disponibles y de que Gemini funcione sin caídas.

Cuando no hay pruebas suficientes, el sistema prefiere avisar que el dato sigue pendiente de confirmar antes que inventar algo.

Tampoco manda mensajes ni contacta proveedores por su cuenta. Cada sugerencia tiene que pasar por el filtro del usuario, que al final es quien asume la responsabilidad de la decisión que tome.