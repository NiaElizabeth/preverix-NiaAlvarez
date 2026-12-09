<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';

$planId=(int)($_SESSION['plan_r01_id']??0);

if(!$planId){
    exit('Primero debes aceptar un plan R01.');
}

$q=$pdo->prepare(
    "SELECT * FROM accion
     WHERE plan_accion_id=? ORDER BY id"
);
$q->execute([$planId]);
$acciones=$q->fetchAll(PDO::FETCH_ASSOC);

$plan=$_SESSION['plan_r01_aceptado']??[];
$vacios=$plan['vacios_que_limitan_el_plan']??[];

?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>PREVERIX - Reporte R01</title>
<style>
@page{size:A4;margin:12mm}
body{font-family:Arial;font-size:10px;color:#172b38}
h1{font-size:22px;color:#174b62}
h2{font-size:13px;border-bottom:1px solid #aaa}
table{width:100%;border-collapse:collapse}
td,th{border:1px solid #bbb;padding:5px;text-align:left}
th{background:#e7eef2}
.mapa{display:grid;grid-template-columns:repeat(3,1fr);gap:5px}
.celda{border:1px solid #b45309;background:#fff3df;padding:7px}
@media print{button{display:none}}
</style>
</head>
<body>
<button onclick="window.print()">Imprimir / Guardar PDF</button>
<h1>PREVERIX | Reporte R01</h1>
<p><strong>Expediente R00 - Plan R01 #<?= e($planId) ?></strong></p>
<p>Escenario DEMO | Oferta hipotetica FRP/PRFV</p>
<p>Fecha: <?= date('d/m/Y') ?> | Estado: pendiente</p>

<h2>Mapa de vacios de evidencia</h2>
<div class="mapa">
<?php foreach($vacios as $v): ?>
<div class="celda">
<strong><?= e($v['dimension']) ?></strong><br>
<?= e($v['celda']) ?><br>
Evidencia del cliente insuficiente
</div>
<?php endforeach; ?>
</div>

<h2>Plan estrategico aceptado</h2>
<table>
<tr>
<th>Accion</th>
<th>Canal por verificar</th>
<th>Pertinencia</th>
<th>Confianza</th>
<th>Estado</th>
</tr>
<?php foreach($acciones as $a): ?>
<tr>
<td><?= e($a['paso']) ?></td>
<td><?= e($a['canal']) ?></td>
<td><?= e($a['pertinencia']) ?></td>
<td><?= e($a['confianza']) ?></td>
<td><?= e($a['estado']) ?></td>
</tr>
<?php endforeach; ?>
</table>

<h2>Evidencias y limitaciones</h2>
<?php
$qCitas=$pdo->prepare(
    "SELECT DISTINCT v.id,v.sujeto,v.atributo,
     v.es_simulada,v.enlace
     FROM accion_afirmacion aa
     JOIN accion a ON a.id=aa.accion_id
     JOIN vista_afirmacion_actual v ON v.id=aa.afirmacion_id
     WHERE a.plan_accion_id=?"
);
$qCitas->execute([$planId]);
foreach($qCitas->fetchAll(PDO::FETCH_ASSOC) as $c):
?>
<p>
#<?= e($c['id']) ?> |
<?= e($c['sujeto']) ?> |
<?= e($c['atributo']) ?> |
<?= $c['es_simulada'] ? 'DEMO' : 'Documental' ?>
<?php if($c['enlace']): ?>
<a href="<?= e($c['enlace']) ?>">Fuente</a>
<?php endif; ?>
</p>
<?php endforeach; ?>
<p>Referencias de verificacion, no pruebas de una oportunidad comercial.
No se autoriza contacto automatico.</p>

<p><strong>El plan no garantiza una solicitud de cotización.</strong></p>
<p>PREVERIX - Reporte de demostracion.</p>
</body>
</html>