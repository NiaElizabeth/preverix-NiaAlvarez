# Despliegue — PREVERIX v1.0



## Dirección pública



https://preverix-nia.alwaysdata.net/



## Infraestructura



\- Hosting: Alwaysdata.

\- Aplicación: PHP.

\- Base de datos: MariaDB.

\- Inteligencia artificial: Gemini.

\- Transferencia: SSH y SCP.



## Procedimiento



1\. Configuración del hosting y acceso SSH.

2\. Transferencia de la aplicación PHP y prompts.

3\. Creación de usuarios y base de datos.

4\. Importación del esquema y migraciones.

5\. Recuperación e integración de los datos anteriores.

6\. Configuración de Gemini y del usuario de solo lectura del agente.

7\. Comprobación de acceso a los módulos publicados.



## Problemas y soluciones



| Problema | Solución |

|---|---|

| Fallo de MySQL local | Recuperación mediante una copia independiente. |

| Conflictos de cotejamiento | Configuración UTF-8 compatible. |

| Migración incompleta | Restauración de triggers faltantes. |

| Datos en diferentes bases | Integración de registros y relaciones. |

| Error del agente | Configuración de un usuario independiente. |



## Seguridad



La aplicación utiliza un usuario distinto de root. Las credenciales se almacenan fuera del directorio público y del repositorio. El agente dispone de una cuenta configurada para solo lectura, pendiente de comprobación final de permisos efectivos.



## Resultados



\- 25 tablas, 2 vistas y 37 triggers.

\- 58 afirmaciones y 62 versiones.

\- 11 personas ficticias y 14 cargos.

\- 13 extracciones y 16 descartes.

\- 6 planes de acción y 36 acciones.

\- 8 registros de reportes automatizados.



## Servicios locales y limitaciones



El servidor MCP y el flujo n8n permanecen locales. La aplicación web y Gemini funcionan en el hosting.



Quedan pendientes las verificaciones finales de seguridad y las pruebas integrales del sistema.



Todos los registros personales son ficticios y están identificados como DEMO.
