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


## Actualización de la aplicación en Alwaysdata

1. En **Web → Sitios**, abre el sitio PHP publicado. Anota su raíz actual, versión de PHP y variables de entorno para poder volver a la versión activa. Mantén disponible la versión anterior. Usa PHP 8.2 o posterior con `pdo_mysql`, `curl` y `mbstring`. En SSH, comprueba `php -v` y `php -m`. [Configuración de PHP de Alwaysdata](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/configuration/)
2. Antes de la actualización, crea un respaldo de la base activa en un directorio privado. Por SSH, ejecuta `umask 077` y `mariadb-dump --single-transaction --triggers -h HOST -u USUARIO -p BASE > ~/preverix-previo.sql` con los valores del panel de bases de datos. Si el binario disponible se llama `mysqldump`, usa ese nombre. Verifica que el comando termine con código 0 y que el archivo contenga las tablas, las vistas y los triggers. [Respaldos de Alwaysdata](https://help.alwaysdata.com/en/docs/web-hosting/backups/)
3. Crea una versión aparte con `mkdir -p ~/preverix-verificacion/app ~/preverix-verificacion/prompts ~/preverix-privado`. Por SFTP o SCP, carga `app/*.php`, `app/assets/`, `app/services/` y `prompts/` del workspace en sus rutas relativas. Excluye el `app/config.php` local, `.env`, `.git`, `database/`, herramientas de prueba y documentación. El único directorio que debe servir el sitio es `/home/CUENTA/preverix-verificacion/app`.
4. Copia la configuración de base **del servidor** y el archivo de entorno **del servidor** en `~/preverix-privado/config.php` y `~/preverix-privado/app.env`. Aplica `chmod 700 ~/preverix-privado` y `chmod 600 ~/preverix-privado/config.php ~/preverix-privado/app.env`. Configura en el sitio `PREVERIX_CONFIG_FILE=/home/CUENTA/preverix-privado/config.php` y `PREVERIX_ENV_FILE=/home/CUENTA/preverix-privado/app.env`. Conserva el usuario SELECT del agente. Si la instalación existente recibe resúmenes n8n remotamente, configura también `PREVERIX_N8N_TOKEN` y su encabezado Bearer en el nodo que guarda resúmenes.
   Para un sitio PHP servido por Apache, configura las rutas de archivos privados en `~/preverix-verificacion/app/.htaccess` si la configuración del sitio se gestiona por directorio:

   ```apache
   SetEnv PREVERIX_CONFIG_FILE /home/CUENTA/preverix-privado/config.php
   SetEnv PREVERIX_ENV_FILE /home/CUENTA/preverix-privado/app.env
   ```

5. Antes del cambio de raíz, en SSH ejecuta `cd ~/preverix-verificacion` y `find app -name '*.php' -exec php -l {} \;`. Comprueba que la base activa ya tenga `vista_afirmacion_actual`, `extraccion_entidad`, `preverix_migration_audit`, `accion_afirmacion.tipo_respaldo` con `contexto_verificacion` y `reporte_automatizacion`. La actualización de código usa la estructura ya publicada de v1.0 y carece de migraciones nuevas. Ante una diferencia de esquema, conserva la raíz anterior hasta identificar la migración faltante en una copia de la base. Evita ejecutar `INSTALAR.ps1`, volver a cargar semillas o importar `schema.sql` en producción.
6. Cambia la raíz en **Web → Sitios** a `/home/CUENTA/preverix-verificacion/app`. Abre el panel, el expediente, directorio, evidencia, extractor, agente, auditoría, planes y automatización. Abre un reporte R01 guardado y comprueba el PDF. Usa una base de prueba separada para los formularios que escriben. Comprueba que una petición a `/.env` o a un archivo de la configuración privada quede fuera de la raíz web.
7. Si falla la comprobación, restablece la raíz y las variables anotadas en el paso 1. La reversión de código conserva la base activa. Una restauración de base sustituye datos y solo corresponde a una recuperación de datos expresamente autorizada. [Restauración de Alwaysdata](https://help.alwaysdata.com/en/docs/web-hosting/backups/restore-a-site/)

MCP y n8n del Plan R01 siguen locales. El transporte MCP HTTP está limitado a loopback y la actualización del PHP público no requiere habilitar un puerto MCP.
