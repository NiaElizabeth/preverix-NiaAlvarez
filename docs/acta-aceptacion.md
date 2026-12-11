# Acta de aceptación — PREVERIX v1.0



**Fecha:** 11/12/2026



## 1. Componentes del PMV



| Componente | Estado | Evidencia |

|---|---|---|

| Ficha de expediente | Parcial | [Expediente](../app/expediente.php) |

| Base de evidencias | Cumple | [Registro](../app/afirmacion.php), [Detalle](../app/detalle.php) |

| Directorio y mapa | Parcial | [Directorio](../app/directorio.php) |

| Extractor con IA | Cumple | [Extractor](../app/extraer.php), [Pruebas](../tests/VerificadorTest.php) |

| Auditor | Cumple | [Auditor](../app/auditor.php), [Pruebas](../tests/AuditorTest.php) |

| Agente estratega | Parcial | [Agente](../app/agente.php), [Plan R01](../app/plan.php), [Pruebas](../tests/PlanR01Test.php) |



## 2. Invariantes



| ID | Regla | Estado | Evidencia |

|---|---|---|---|

| INV-1 | Afirmación con fuente obligatoria | Cumple | [Esquema](../database/schema.sql) |

| INV-2 | Título literal, idioma y traducción separados | Parcial | [Directorio](../app/directorio.php), [Esquema](../database/schema.sql) |

| INV-3 | Cargo, persona y vínculo separados | Cumple | [Esquema](../database/schema.sql) |

| INV-4 | Fechas del dato y consulta separadas | Cumple | [Esquema](../database/schema.sql) |

| INV-5 | Estados de evidencia y vigencia diferenciados | Parcial | [Verificador](../tests/VerificadorTest.php) |

| INV-6 | Correcciones mediante nuevas versiones | Cumple | [Esquema](../database/schema.sql), [Detalle](../app/detalle.php) |

| INV-7 | Instrucciones de fuentes no obedecidas | Cumple | [Ataques](../tests/ataques/), [Seguridad](seguridad.md) |

| INV-8 | Personas DEMO sin contacto personal | Cumple | [Esquema](../database/schema.sql), [Seguridad](seguridad.md) |



## 3. Requisitos originales del D0



| ID | Requisito | Estado | Evidencia |

|---|---|---|---|

| R-01 | Rechazo de afirmaciones sin fuente y registro del motivo | Parcial | [Extractor](../app/extraer.php) |

| R-02 | Título literal y separación de persona y cargo | Parcial | [Directorio](../app/directorio.php) |

| R-03 | Instrucciones de fuentes tratadas como datos | Cumple | [Seguridad](seguridad.md) |

| R-04 | Diferenciar inferencias de hechos | Parcial | [Verificador](../tests/VerificadorTest.php) |

| R-05 | Corroboración mediante orígenes independientes | Parcial | [Verificador](../tests/VerificadorTest.php) |

| R-06 | Fechas obligatorias y separadas | Cumple | [Esquema](../database/schema.sql) |

| R-07 | Personas DEMO sin contacto personal | Cumple | [Esquema](../database/schema.sql), [Seguridad](seguridad.md) |

| R-08 | Auditoría de las nueve celdas y declaración de vacíos | Cumple | [Auditor](../app/auditor.php), [Pruebas](../tests/AuditorTest.php) |



## 4. Cierre



### Resultados



\- 16 pruebas PHPUnit aprobadas y 49 aserciones sin fallos, según el registro de regresión.

\- Cinco ataques procesados y registrados.

\- Aplicación publicada en Alwaysdata.

\- Base integrada con 25 tablas, 2 vistas y 37 triggers.

\- 58 afirmaciones, 62 versiones, 11 personas ficticias y 14 cargos.

\- 13 extracciones, 16 descartes y 8 instrucciones incrustadas detectadas.

\- 6 planes de acción, 36 acciones y 8 registros de reportes automatizados.

\- Conexión funcional con Gemini y usuario independiente para el agente.



**Evidencias:** [Aplicación pública](https://preverix-nia.alwaysdata.net/) · [Seguridad](seguridad.md) · [Gobernanza](gobernanza.md) · [Despliegue](despliegue.md).



El servidor MCP y el flujo n8n permanecen en el entorno local.



### Pendientes para la versión 2



\- Mejorar las respuestas del agente estratega.

\- Ampliar las pruebas de integración.

\- Completar las verificaciones pendientes de seguridad.

\- Mejorar la disponibilidad del servicio de IA y automatizar los respaldos.



### Lecciones aprendidas



\- **Migraciones y respaldos de bases de datos:** Aprendí que contar con respaldos frecuentes y scripts de migración ordenados es indispensable para evitar pérdidas de información o desincronizaciones al mover estructuras y datos entre entornos.

\- **Verificación de respuestas de la IA:** Confirmé que un modelo de lenguaje puede equivocarse o interpretar mal una fuente, por lo que validar cada afirmación con reglas deterministas y exigir respaldo documental evita errores que afecten el análisis.

\- **Separación de permisos y protección de credenciales:** Entendí la importancia de aislar credenciales fuera del directorio público y asignar accesos de solo lectura a los componentes que consultan información, reduciendo el impacto ante posibles fallos o intentos de manipulación.

\- **Despliegue de aplicaciones PHP en internet:** Comprobé que pasar de un entorno local a un servidor en la nube exige revisar rutas, variables de entorno, permisos, conexiones externas y comportamientos reales que no siempre saltan en local.



### Reflexión individual



Tomé la decisión técnica de utilizar Alwaysdata para publicar PREVERIX v1.0 y permitir que el sistema pudiera evaluarse en un entorno accesible en línea. Esta elección buscaba mostrar el funcionamiento real de la aplicación, su integración con la base de datos y sus módulos principales más allá de una demostración local.



Durante el proceso enfrenté una dificultad importante: errores en MySQL y tener los datos distribuidos en dos bases distintas. Esto complicó el despliegue y generó incertidumbre sobre la coherencia de los registros necesarios para que el sistema operara completo.



Para solucionarlo, realicé la recuperación, integración y validación de los datos hasta consolidar una base integrada de 25 tablas, 2 vistas y 37 triggers, verificando que las entidades, evidencias y planes quedaran correctamente conectados.



Si tuviera que hacerlo de nuevo, haría tres cosas diferentes: generar respaldos con mayor frecuencia durante todo el desarrollo, adelantar las pruebas en entornos similares al de despliegue y planificar con más anticipación los pasos de migración y configuración en el servidor. Cerrar esta etapa con el sistema publicado y con los datos integrados me deja una visión más realista y ordenada de lo que implica llevar un proyecto de software a producción.



### Conclusión



PREVERIX v1.0 constituye una herramienta de apoyo a la inteligencia comercial basada en evidencias. No garantiza ventas ni solicitudes de cotización. Los cumplimientos parciales y las verificaciones pendientes quedan declarados en esta acta.

