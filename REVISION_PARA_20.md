# Revisión de cierre frente a la rúbrica exacta del Día 3

La calificación oficial no se puede garantizar desde este paquete. **20 puntos** requieren: esquema e invariantes (6), seed (4), app (4), cinco pruebas en video (4), repositorio y bitácora (2).

| Criterio | Evidencia provista | Acción humana pendiente |
|---|---|---|
| Base e invariantes | `schema.sql`, triggers, checks, `verificar.sql`. | Ejecutar consultas en MySQL. **INV-6 tiene diferencia literal**: la proyección usa UPDATE y triggers insertan versiones. |
| Datos semilla | `seed.sql` cubre los mínimos informados de 6 fuentes, 10 cargos, 8 personas, 8 vínculos, 25 afirmaciones, 9 celdas, expediente, 6 acciones; DEMO claramente separados. | Verificar conteos en instalación limpia. No atribuir DEMO a Las Bambas. |
| Aplicación | P1–P4 en PHP y PDO; etiquetas en español, CSS, filtros dedicados. | Probar desde navegador contra XAMPP. |
| Video | Guion V1–V5 y SQL de apoyo. | Grabar voz + app real, máximo 3:00, subir a Padlet. |
| Repositorio | README y bitácora de cinco secciones, `.gitignore`. | Publicar el ZIP actualizado en GitHub con un commit y revisar que no incluya `config.php` ni contraseñas. |

**No hay IA integrada en el Día 3**. El resto del PMV (Gemini, MCP, n8n) corresponde a los días siguientes.

**Notas técnicas:** MariaDB del usuario no es accesible desde este paquete; no declarar pruebas funcionales aprobadas hasta ejecutarlas. No cambiar credenciales, schema ni seed del servidor existente con `ACTUALIZAR.ps1`.
