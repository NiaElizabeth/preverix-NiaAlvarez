ALTER TABLE accion_afirmacion
DROP CONSTRAINT chk_accion_afirmacion_tipo,
MODIFY tipo_respaldo ENUM(
'existencia_area_interes',
'relacion_compra',
'relacion_especificacion_tecnica',
'relacion_recepcion',
'contexto_verificacion'
) NOT NULL,
ADD CONSTRAINT chk_accion_afirmacion_tipo CHECK (
tipo_respaldo IN (
'existencia_area_interes',
'relacion_compra',
'relacion_especificacion_tecnica',
'relacion_recepcion',
'contexto_verificacion'
));