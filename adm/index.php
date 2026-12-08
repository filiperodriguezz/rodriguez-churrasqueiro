<?php
require __DIR__.'/lib/bootstrap.php';
require __DIR__.'/lib/view.php';
$error=null; $action=$_POST['action']??'';
if (!setting('password_hash') && isset($_GET['setup'])) {
    if (is_string($_GET['setup']) && hash_equals(require __DIR__.'/lib/setup-hash.php',hash('sha256',$_GET['setup']))) {
        $_SESSION['setup_authorized']=time(); redirect('/adm/');
    }
    http_response_code(403); $error='Link de ativação inválido.';
}
try {
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        checkCsrf();
        if ($action==='setup' && !setting('password_hash')) {
            if (($_SESSION['setup_authorized']??0)<time()-1800) throw new DomainException('Use o link privado de ativação para configurar o acesso.');
            $email=stringField($_POST,'email','E-mail',254);
            if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new DomainException('Informe um e-mail válido.');
            $password=stringField($_POST,'password','Senha',128);
            if (mb_strlen($password)<12 || $password!==($_POST['confirm']??'')) throw new DomainException('Use pelo menos 12 caracteres e repita a mesma senha.');
            $providerDocument=stringField($_POST,'provider_document','CPF/CNPJ do contratado',24);
            $providerPix=stringField($_POST,'provider_pix','Chave PIX e banco',200);
            db()->beginTransaction();
            try {
                query('INSERT INTO settings(key,value) VALUES(?,?)',['password_hash',password_hash($password,PASSWORD_DEFAULT)]);
                query('INSERT INTO settings(key,value) VALUES(?,?)',['email',mb_strtolower($email)]);
                query('INSERT INTO settings(key,value) VALUES(?,?)',['provider_document',$providerDocument]);
                query('INSERT INTO settings(key,value) VALUES(?,?)',['provider_pix',$providerPix]);
                db()->commit();
            } catch(Throwable $ex) { db()->rollBack(); throw $ex; }
            session_regenerate_id(true); $_SESSION=['admin'=>true,'last_seen'=>time()]; redirect('/adm/');
        }
        if ($action==='login' && setting('password_hash')) {
            $ip=hash('sha256',$_SERVER['REMOTE_ADDR']??'unknown');
            $attempt=query('SELECT * FROM attempts WHERE ip=?',[$ip])->fetch();
            if ($attempt && $attempt['started']>time()-900 && $attempt['tries']>=8) throw new DomainException('Muitas tentativas. Aguarde 15 minutos e tente novamente.');
            if (!$attempt || $attempt['started']<=time()-900) query('INSERT OR REPLACE INTO attempts(ip,tries,started) VALUES(?,0,?)',[$ip,time()]);
            $email=mb_strtolower(stringField($_POST,'email','E-mail',254));
            $password=stringField($_POST,'password','Senha',128);
            if ($email!==setting('email') || !password_verify($password,setting('password_hash'))) {
                query('UPDATE attempts SET tries=tries+1 WHERE ip=?',[$ip]); throw new DomainException('E-mail ou senha incorretos.');
            }
            query('DELETE FROM attempts WHERE ip=?',[$ip]);
            session_regenerate_id(true); $_SESSION=['admin'=>true,'last_seen'=>time()]; redirect('/adm/');
        }
        if ($action==='logout') { $_SESSION=[]; session_destroy(); redirect('/adm/'); }
        if ($action==='create') {
            requireAdmin();
            $label=stringField($_POST,'label','Identificação do convite',180);
            $days=(int)numberField($_POST,'days','a validade do link',1,90,true);
            $id=bin2hex(random_bytes(12)); $token=bin2hex(random_bytes(32));
            query('INSERT INTO invites(id,token,label,created_at,expires_at) VALUES(?,?,?,?,?)',[$id,$token,$label,now(),(new DateTimeImmutable())->modify('+'.$days.' days')->format(DATE_ATOM)]);
            redirect('/adm/?invite='.$id);
        }
        if ($action==='revoke') {
            requireAdmin(); query("UPDATE invites SET status='revoked' WHERE id=? AND status='open'",[(string)($_POST['id']??'')]); redirect('/adm/');
        }
        if ($action==='delete_invite') {
            requireAdmin();
            $id=stringField($_POST,'id','Link',24);
            // A condição é verificada na mesma operação: uma ficha recebida não pode ser apagada.
            $deleted=query('DELETE FROM invites WHERE id=? AND NOT EXISTS (SELECT 1 FROM contracts WHERE contracts.id=invites.id)',[$id]);
            if($deleted->rowCount()!==1) throw new DomainException('Não foi possível excluir. O link já foi excluído ou possui dados de um cliente recebidos.');
            redirect('/adm/?deleted=1');
        }
    }
} catch(DomainException $ex) { $error=$ex->getMessage(); }

if (!loggedIn()) {
    pageStart('Área administrativa'); ?>
    <div class="auth-layout"><div class="auth-copy"><p class="eyebrow">ÁREA ADMINISTRATIVA</p><h1>Do primeiro contato<br>ao contrato pronto.</h1><p>Organize os dados dos seus clientes e prepare cada evento com tranquilidade.</p></div><section class="card auth-card"><?php showError($error);
    if (!setting('password_hash') && ($_SESSION['setup_authorized']??0)>time()-1800): ?>
        <p class="eyebrow">PRIMEIRO ACESSO</p><h2>Ative seu painel</h2><p>Cadastre o acesso e confirme os dados fixos do contratado.</p><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="setup"><?php inputField(['email'=>'rafael@rodriguezchurrasqueiro.com.br'],'email','E-mail de acesso','email','autocomplete="username"'); inputField([],'password','Crie uma senha','password','minlength="12" maxlength="128" autocomplete="new-password"'); inputField([],'confirm','Repita a senha','password','minlength="12" maxlength="128" autocomplete="new-password"'); $provider=provider();inputField(['provider_document'=>$provider['document']],'provider_document','CPF/CNPJ do contratado','text','maxlength="24"');inputField(['provider_pix'=>$provider['pix']],'provider_pix','Chave PIX e banco do contratado','text','maxlength="200"'); ?><p class="help">Use pelo menos 12 caracteres na senha.</p><button class="button" type="submit">Ativar acesso</button></form>
    <?php elseif (!setting('password_hash')): ?><p class="eyebrow">ACESSO RESERVADO</p><h2>Painel aguardando ativação</h2><p>O responsável deve utilizar o link privado de ativação recebido na implantação.</p>
    <?php else: ?><p class="eyebrow">BEM-VINDO DE VOLTA</p><h2>Acesse seu painel</h2><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="login"><?php inputField([],'email','E-mail','email','autocomplete="username"'); inputField([],'password','Senha','password','maxlength="128" autocomplete="current-password"'); ?><button class="button" type="submit">Entrar</button></form><?php endif;?></section></div>
    <?php pageEnd(); exit;
}
requireAdmin();
$rows=query('SELECT invites.*, contracts.client, contracts.commercial, contracts.generated_at FROM invites LEFT JOIN contracts USING(id) ORDER BY invites.created_at DESC LIMIT 500')->fetchAll();
$selected=null;
if(isset($_GET['invite'])) $selected=query('SELECT * FROM invites WHERE id=?',[(string)$_GET['invite']])->fetch();
pageStart('Contratos e eventos',true); ?>
<?php if(isset($_GET['deleted'])): ?><div class="notice" role="status">Link excluído com sucesso.</div><?php endif;?>
<div class="page-heading dashboard-hero"><div><p class="eyebrow">SUA GESTÃO, NO PONTO CERTO</p><h1>Formulários e contratos</h1><p>Do primeiro contato ao contrato pronto.<br>Mais organização para receber bem.</p></div><a class="button" href="#novo-link"><?php uiIcon('plus');?>Novo formulário</a><div class="dashboard-hero-art" aria-hidden="true"></div></div>
<?php showError($error); if($selected): ?><section class="card link-card"><h2>Link do cliente pronto</h2><p>Envie este link para o cliente preencher os dados do evento.</p><label class="field">Link do formulário<input readonly data-share-link value="https://rodriguezchurrasqueiro.com.br/adm/formulario.php?t=<?=e($selected['token'])?>"></label><button type="button" class="button" data-copy>Copiar link</button><span class="copy-status" role="status"></span><p class="help">Validade: <?=e(brDate($selected['expires_at']))?>. O link permite um envio e pode ser revogado antes do preenchimento.</p></section><?php endif;?>
<div class="stats"><div><span class="stat-icon"><?php uiIcon('users');?></span><div><strong><?=count(array_filter($rows,fn($r)=>$r['status']==='open'))?></strong><span>Aguardando cliente</span></div></div><div><span class="stat-icon"><?php uiIcon('calendar');?></span><div><strong><?=count(array_filter($rows,fn($r)=>$r['client']&&!$r['commercial']))?></strong><span>Para revisar</span></div></div><div><span class="stat-icon"><?php uiIcon('file');?></span><div><strong><?=count(array_filter($rows,fn($r)=>$r['commercial']))?></strong><span>Contratos preparados</span></div></div></div>
<section class="card events-card"><div class="list-heading"><div><p class="eyebrow">CADA OCASIÃO, UM CUIDADO</p><h2>Seus eventos</h2></div><label class="search"><span>Buscar evento</span><input type="search" id="search-events" placeholder="Nome ou identificação"></label></div><div class="table-scroll"><table><thead><tr><th>Cliente / Identificação</th><th>Evento</th><th>Situação</th><th>Ações</th></tr></thead><tbody>
<?php foreach($rows as $row): $client=$row['client']?json_decode($row['client'],true):null; $status=$row['status']==='revoked'?'Link revogado':($client?($row['generated_at']?'PDF gerado':($row['commercial']?'Revisado':'Revisar dados')):(strtotime($row['expires_at'])<time()?'Link expirado':'Aguardando cliente')); ?>
<tr data-event-row><td data-label="Cliente"><strong><?=e($client['name']??$row['label'])?></strong><small><?=e($client?$row['label']:'Criado em '.brDate($row['created_at']))?></small></td><td data-label="Evento"><?=e($client?brDate($client['event_date']).' às '.$client['start']:'—')?></td><td data-label="Situação"><span class="badge <?=$client?'received':''?>"><?=e($status)?></span></td><td data-label="Ações"><?php if($client): ?><a class="row-link" href="/adm/contrato.php?id=<?=e($row['id'])?>">Revisar contrato <?php uiIcon('arrow');?></a><?php else: ?><?php if($row['status']==='open'&&strtotime($row['expires_at'])>time()): ?><a class="row-link" href="/adm/?invite=<?=e($row['id'])?>">Ver link <?php uiIcon('arrow');?></a><form class="inline" method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=e($row['id'])?>"><button class="text-button" name="action" value="revoke">Revogar</button></form><?php endif;?><form class="inline" method="post" data-confirm="Excluir este link? Ele deixará de funcionar e será removido da lista. Esta ação não pode ser desfeita."><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=e($row['id'])?>"><button class="text-button delete-link" name="action" value="delete_invite">Excluir link</button></form><?php endif;?></td></tr>
<?php endforeach; if(!$rows): ?><tr><td colspan="4" class="empty">O próximo evento começa com um convite.<br>Crie seu primeiro formulário abaixo.</td></tr><?php endif;?></tbody></table></div><p id="search-empty" hidden>Nenhum evento encontrado.</p></section>
<section class="card new-invite" id="novo-link"><div class="section-title"><span><?php uiIcon('plus');?></span><div><p class="eyebrow">PRÓXIMO PASSO</p><h2>Novo formulário</h2><p>Um convite exclusivo para planejar o próximo evento.</p></div></div><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="create"><div class="form-grid"><?php inputField([],'label','Identificação interna','text','maxlength="180" placeholder="Ex.: Aniversário da família Silva"'); inputField(['days'=>30],'days','Validade do link (dias)','number','min="1" max="90" step="1"'); ?></div><button class="button" type="submit">Criar link para o cliente <?php uiIcon('arrow');?></button></form></section>
<?php pageEnd();
