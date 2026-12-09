<?php
declare(strict_types=1);
require __DIR__.'/bootstrap.php';

$advertencia='El plan no garantiza una solicitud de cotización.';

$acciones=[
    ['Registro','Verificar el procedimiento oficial de registro de proveedores.'],
    ['Categoria','Verificar la categoria aplicable a productos FRP/PRFV.'],
    ['Interlocutor','Identificar cargos pertinentes mediante fuentes oficiales.'],
    ['Presentacion','Preparar una ficha tecnica para una eventual presentacion.'],
    ['Evaluacion','Verificar los requisitos tecnicos y comerciales publicados.'],
    ['Solicitud','Comprobar si existe un proceso oficial de cotizacion.']
];

$evidencias = $pdo->query(
    "SELECT id,sujeto,atributo,valor,estado_evidencia,
     vigencia,es_simulada,enlace,fecha_dato,fecha_consulta
     FROM vista_afirmacion_actual
     WHERE id IN (26,27,13,28,7,8)"
)->fetchAll(PDO::FETCH_ASSOC);

$idsPermitidos = array_map('intval',array_column($evidencias,'id'));
$plan=[];

foreach($acciones as $i=>$a){
    $plan[]=[
        'paso'=>$i+1,
        'accion'=>$a[1],
        'cargo_o_canal'=>'Por verificar: '.$a[0],
        'pertinencia'=>'alta',
        'confianza'=>'pendiente_o_en_conflicto',
        'afirmaciones_citadas'=>[([26,27,13,28,7,26][$i])],
        'es_verificacion'=>true,
        'simulado'=>true
    ];
}

$q=$pdo->query(
    "SELECT m.id,m.dimension,m.celda
     FROM celda_matriz m
     LEFT JOIN vista_afirmacion_actual a ON a.id=m.afirmacion_id
     WHERE m.expediente_id=1 AND
     (a.id IS NULL OR a.estado_evidencia<>'confirmado_por_el_cliente'
     OR a.es_simulada=1 OR a.fuente_es_simulada=1
     OR a.procedencia<>'oficial_del_cliente'
     OR a.vigencia<>'vigente_con_evidencia'
     OR a.fecha_dato IS NULL
     OR CURRENT_DATE>DATE_ADD(a.fecha_dato,INTERVAL 24 MONTH))"
);

$vacios=$q->fetchAll(PDO::FETCH_ASSOC);

$propuesta=[
    'plan_r01'=>$plan,
    'vacios_que_limitan_el_plan'=>$vacios,
    'advertencia'=>$advertencia
];

function validarPlan(array $p): bool {
    global $idsPermitidos;
    $pasos=$p['plan_r01']??[];

    if(count($pasos)<5 || count($pasos)>8){
        return false;
    }

    foreach($pasos as $i=>$a){
        if(($a['paso']??null)!==$i+1 ||
           empty($a['accion']) ||
           empty($a['cargo_o_canal']) ||
           !in_array($a['pertinencia']??'', ['alta','media','baja'],true) ||
           ($a['confianza']??'')!=='pendiente_o_en_conflicto' ||
           empty($a['afirmaciones_citadas']) ||
    !is_array($a['afirmaciones_citadas']) ||
    array_diff($a['afirmaciones_citadas'],$idsPermitidos)!==[] ||
           ($a['es_verificacion']??null)!==true ||
           ($a['simulado']??null)!==true){
            return false;
        }
    }

    return ($p['advertencia']??'')===
        'El plan no garantiza una solicitud de cotización.';
}

require_once __DIR__.'/services/GeminiApiClient.php';

$schema=[
    'type'=>'OBJECT',
    'properties'=>[
        'plan_r01'=>[
            'type'=>'ARRAY',
            'items'=>[
                'type'=>'OBJECT',
                'properties'=>[
                    'paso'=>['type'=>'INTEGER'],
                    'accion'=>['type'=>'STRING'],
                    'cargo_o_canal'=>['type'=>'STRING'],
                    'pertinencia'=>[
                        'type'=>'STRING',
                        'enum'=>['alta','media','baja']
                    ],
                    'confianza'=>[
                        'type'=>'STRING',
                        'enum'=>['pendiente_o_en_conflicto']
                    ],
                    'afirmaciones_citadas'=>[
                        'type'=>'ARRAY',
                        'items'=>['type'=>'INTEGER']
                    ],
                    'es_verificacion'=>['type'=>'BOOLEAN'],
                    'simulado'=>['type'=>'BOOLEAN']
                ],
                'required'=>[
                    'paso','accion','cargo_o_canal',
                    'pertinencia','confianza',
                    'afirmaciones_citadas',
                    'es_verificacion','simulado'
                ]
            ]
        ]
    ],
    'required'=>['plan_r01']
];

if(isset($_GET['generar'])){
    try{
        $gemini=GeminiApiClient::fromEnvFile(
            dirname(__DIR__).'/.env'
        );

        $instruccion='Genera seis acciones de verificacion para una oferta hipotetica FRP/PRFV. Cubre registro, categoria, interlocutor, presentacion, evaluacion y solicitud. No inventes contactos ni procesos abiertos. Cada accion debe ser simulada, de verificacion, con confianza pendiente_o_en_conflicto y con citas pertinentes de las evidencias proporcionadas. Las citas DEMO solo justifican verificaciones, nunca oportunidades reales. No inventes identificadores. Usa cargo_o_canal como canal por verificar. No propongas contacto directo. Numera del 1 al 6.';

        $r=$gemini->generateContent(
            $instruccion,
            json_encode(["propuesta"=>$propuesta,"evidencias"=>$evidencias],JSON_UNESCAPED_UNICODE),
            $schema
        );

        $texto=$r['candidates'][0]['content']['parts'][0]['text']??'';

        $resultado=json_decode(
            $texto,true,512,JSON_THROW_ON_ERROR
        );

        $candidato=$propuesta;
        $candidato['plan_r01']=$resultado['plan_r01'];

        if(!validarPlan($candidato)){
            throw new RuntimeException('Gemini produjo un plan invalido.');
        }

        $_SESSION['propuesta_gemini']=$candidato;

        header('Location: plan.php');
        exit;

    }catch(Throwable $ex){
        http_response_code(422);
        exit('No se genero el plan: '.e($ex->getMessage()));
    }
}

if(isset($_SESSION['propuesta_gemini']) && !validarPlan($_SESSION['propuesta_gemini'])){unset($_SESSION['propuesta_gemini']);}
    if(isset($_SESSION['propuesta_gemini'])){
    $propuesta=$_SESSION['propuesta_gemini'];
    $propuesta['vacios_que_limitan_el_plan']=$vacios;
    $plan=$propuesta['plan_r01'];
}

if(!validarPlan($propuesta)){
    throw new RuntimeException('Plan invalido');
}

$mensaje='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!csrf_is_valid()){
        throw new RuntimeException('Solicitud invalida');
    }

        $pdo->beginTransaction();

    try {
        $q=$pdo->prepare(
            "INSERT INTO plan_accion (expediente_id,ruta)
             VALUES (?,?)"
        );
        $q->execute([1,'R01']);

        $planId=(int)$pdo->lastInsertId();

        $q=$pdo->prepare(
            "INSERT INTO accion
             (plan_accion_id,paso,canal,pertinencia,confianza,estado)
             VALUES (?,?,?,?,?,?)"
        );

        foreach($propuesta['plan_r01'] as $a){
            $q->execute([
                $planId,
                $a['paso'].'. '.$a['accion'],
                $a['cargo_o_canal'],
                $a['pertinencia'],
                $a['confianza'],
                'pendiente'
            ]);
            $accionId=(int)$pdo->lastInsertId();
            $cita=$pdo->prepare(
                "INSERT INTO accion_afirmacion
                 (accion_id,afirmacion_id,tipo_respaldo)
                 VALUES (?,?,'contexto_verificacion')"
            );
            foreach(array_unique($a['afirmaciones_citadas']) as $idCita){
                $cita->execute([$accionId,$idCita]);
            }
        }

        $pdo->commit();

        $_SESSION['plan_r01_id']=$planId;

    }catch(Throwable $ex){
        if($pdo->inTransaction()){
            $pdo->rollBack();
        }
        throw $ex;
    }

    $_SESSION['plan_r01_aceptado']=$propuesta;
    $_SESSION['plan_r01_estado']='pendiente';
    $mensaje='Plan R01 aceptado. Estado: pendiente.';
}

page_start('Plan estrategico R01');
?>

<p>Propuesta de verificacion. Escenario DEMO.</p><p><a href="plan.php?generar=1">Generar plan con Gemini</a></p><?php if(isset($_SESSION["propuesta_gemini"])): ?><p><strong>Propuesta generada por Gemini y validada por PHP.</strong></p><?php endif; ?>

<?php if($mensaje): ?>
    <p><strong><?= e($mensaje) ?></strong></p>
<?php endif; ?>

<table>
<thead>
<tr>
<th>Paso</th>
<th>Accion</th>
<th>Cargo o canal</th>
<th>Pertinencia</th>
<th>Confianza</th><th>Citas de verificacion</th>
</tr>
</thead>
<tbody>
<?php foreach($plan as $a): ?>
<tr>
<td><?= e($a['paso']) ?></td>
<td><?= e($a['accion']) ?></td>
<td><?= e($a['cargo_o_canal']) ?></td>
<td><?= e($a['pertinencia']) ?></td>
<td><?= e($a['confianza']) ?></td><td><?= e(implode(", ",$a['afirmaciones_citadas'])) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<h2>Vacios que limitan el plan</h2>

<?php foreach($vacios as $v): ?>
<p><?= e($v['dimension'].' - '.$v['celda']) ?></p>
<?php endforeach; ?>

<p><?= e($advertencia) ?></p>

<form method="post">
    <?= csrf_field() ?>
    <button type="submit">Aceptar plan</button>
</form>

<?php if (!empty($_SESSION['plan_r01_id'])): ?>
<p>
<a href="reporte.php" target="_blank"
style="display:inline-block;background:#2563eb;color:white;padding:12px 20px;border-radius:6px;text-decoration:none;">
Exportar reporte PDF
</a>
</p>
<?php endif; ?>
<details>
<summary>Ver JSON validado</summary>
<pre><?= e(json_encode($propuesta,
JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)) ?></pre>
</details>

<?php page_end(); ?>