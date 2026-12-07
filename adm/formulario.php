<?php
require __DIR__.'/lib/bootstrap.php';
require __DIR__.'/lib/view.php';
$token=is_string($_GET['t']??null)?$_GET['t']:'';
$invite=getInvite($token); $error=null; $success=false;
if (!$invite || $invite['status']!=='open' || strtotime($invite['expires_at'])<time()) {
    http_response_code($invite && $invite['status']==='submitted'?200:410);
    pageStart('Dados do evento'); ?>
    <section class="card message-card"><p class="eyebrow">RODRIGUEZ CHURRASQUEIRO</p><h1><?=$invite&&$invite['status']==='submitted'?'Dados já recebidos':'Link indisponível'?></h1><p><?=$invite&&$invite['status']==='submitted'?'Este formulário já foi enviado. Para corrigir alguma informação, fale com Rafael.':'Este link expirou, foi revogado ou não existe. Solicite um novo link ao Rafael.'?></p><a class="button" href="https://wa.me/5511992382698">Falar com Rafael</a></section><?php pageEnd();exit;
}
$values=['standard'=>true,'supplies'=>'contratante'];
if($_SERVER['REQUEST_METHOD']==='POST') {
    $values=$_POST;
    try {
        checkCsrf();
        if(!empty($_POST['website'])) throw new DomainException('Não foi possível enviar.');
        $client=validateClient($_POST);
        db()->beginTransaction();
        try {
            $q=query("UPDATE invites SET status='submitted' WHERE id=? AND status='open' AND expires_at>?",[$invite['id'],now()]);
            if($q->rowCount()!==1) throw new DomainException('Este link já foi utilizado ou não está mais disponível.');
            query('INSERT INTO contracts(id,client,created_at,updated_at) VALUES(?,?,?,?)',[$invite['id'],json_encode($client,JSON_UNESCAPED_UNICODE),now(),now()]);
            db()->commit();
        } catch(Throwable $ex) { db()->rollBack(); throw $ex; }
        redirect('/adm/formulario.php?t='.$token);
    } catch(DomainException $ex) { $error=$ex->getMessage(); }
}
pageStart('Conte sobre seu evento'); ?>
<div class="page-heading client-heading"><div><p class="eyebrow">VAMOS PREPARAR O SEU EVENTO</p><h1>Os detalhes fazem<br>a diferença.</h1><p>Preencha os dados abaixo. Rafael vai revisar as informações e preparar o seu contrato.</p></div><span class="private-note">Seus dados são usados<br>para preparar a contratação.</span></div>
<?php showError($error); ?><form method="post" id="event-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><label class="honeypot" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
<?php clientFields($values); ?>
<section class="card submit-card"><p>Os dados serão usados para elaborar o contrato e organizar o evento, com acesso restrito ao responsável. O envio deste formulário não confirma a reserva da data e não assina o contrato.</p><button class="button" type="submit">Enviar dados para o contrato <span>→</span></button><p class="help">Valores e condições de pagamento serão preenchidos por Rafael na revisão.</p></section></form>
<?php pageEnd();
