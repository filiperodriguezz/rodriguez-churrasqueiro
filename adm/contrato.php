<?php
require __DIR__.'/lib/bootstrap.php'; requireAdmin();
require __DIR__.'/lib/view.php';
$id=is_string($_GET['id']??null)?$_GET['id']:'';
$record=getContract($id);
if(!$record) { http_response_code(404);pageStart('Contrato não encontrado',true);echo '<h1>Contrato não encontrado.</h1>';pageEnd();exit; }
$client=json_decode($record['client'],true);
$commercial=$record['commercial']?json_decode($record['commercial'],true):['deposit_pct'=>30,'travel_mode'=>'included','travel_value'=>0,'payment'=>['PIX']];
foreach(['service_value','extra_hour','travel_value'] as $k) if(isset($commercial[$k])) $commercial[$k]=number_format($commercial[$k]/100,2,'.','');
$error=null;
if($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        checkCsrf(); $client=validateClient($_POST); $commercial=validateCommercial($_POST);
        saveReview($id,$client,$commercial,(int)($_POST['version']??0));
        if(($_POST['action']??'')==='generate') redirect('/adm/pdf.php?id='.$id);
        redirect('/adm/contrato.php?id='.$id.'&saved=1');
    } catch(DomainException $ex) { $error=$ex->getMessage();$client=$_POST;$commercial=$_POST; }
}
pageStart('Revisar contrato',true); ?>
<a class="back" href="/adm/">← Todos os eventos</a><div class="page-heading"><div><p class="eyebrow">REVISÃO DO CONTRATADO</p><h1>Prepare o contrato</h1><p><?=e($record['label'])?></p></div><?php if($record['commercial']): ?><a class="button secondary" href="/adm/pdf.php?id=<?=e($id)?>">Baixar PDF salvo</a><?php endif;?></div>
<?php showError($error); if(isset($_GET['saved'])): ?><div class="notice" role="status">Dados e condições de pagamento salvos.</div><?php endif;?>
<?php formNavigation(true); ?><form method="post" id="event-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="version" value="<?=e($_POST['version']??$record['version'])?>">
<?php clientFields($client); commercialFields($commercial); ?>
<div class="card submit-card"><p>Confira os dados, as modalidades e as condições de pagamento. O PDF utiliza as cláusulas do modelo fornecido, com os campos preenchidos e espaço para assinatura das partes.</p><div class="actions"><button class="button secondary" name="action" value="save">Salvar revisão</button><button class="button" name="action" value="generate">Salvar e gerar contrato em PDF →</button></div></div></form>
<?php pageEnd();
