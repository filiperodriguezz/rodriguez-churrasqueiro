<?php
function uiIcon(string $name): void {
    $paths=[
        'phone'=>'<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.4 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
        'message'=>'<path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5z"/><path d="M8 10h8M8 14h5"/>',
        'mail'=>'<rect x="3" y="5" width="18" height="14" rx="3"/><path d="m3 7 9 6 9-6"/>',
        'arrow'=>'<path d="M5 12h14m-6-6 6 6-6 6"/>',
        'plus'=>'<path d="M12 5v14M5 12h14"/>',
        'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M16 3v4M8 3v4M3 11h18m-13 5h2m4 0h2"/>',
        'users'=>'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/><circle cx="9" cy="7" r="4"/>',
        'file'=>'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h5"/>',
        'shield'=>'<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zM8 12l3 3 5-6"/>',
        'logout'=>'<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m7 14 5-5-5-5M21 12H9"/>',
        'instagram'=>'<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>',
        'check'=>'<path d="m5 12 4 4L19 6"/>',
    ];
    echo '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.($paths[$name]??$paths['arrow']).'</svg>';
}
function pageStart(string $title, bool $admin=false): void {
    $client=basename($_SERVER['SCRIPT_NAME']??'')==='formulario.php'; ?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#231f1b"><meta name="robots" content="noindex,nofollow"><title><?=e($title)?> | Rodriguez Churrasqueiro</title><link rel="icon" type="image/jpeg" href="/assets/logo-rafael-rodriguez.jpeg"><link rel="stylesheet" href="/adm/assets/app.css?v=20261208-4"><script defer src="/adm/assets/app.js?v=20261208-4"></script></head><body class="<?=$client?'client-page':'admin-page'?>">
<a class="skip-link" href="#conteudo">Ir para o conteúdo</a>
<header class="topbar"><div class="topbar-inner"><a class="brand" href="<?=$admin?'/adm/':'/'?>"><span class="brand-logo"><img src="/assets/logo-rafael-rodriguez.jpeg" width="88" height="88" alt="Logotipo Rafael Rodriguez Churrasqueiro"></span><span class="brand-copy">Rafael Rodriguez<small>CHURRASQUEIRO PROFISSIONAL</small><em>Tradição na brasa. Carinho à mesa.</em></span></a>
<div class="header-actions"><a class="header-phone" href="tel:+5511992382698"><?php uiIcon('phone');?><span><small>FALE COM O RAFAEL</small>(11) 99238-2698</span></a><a class="contact-button" href="https://wa.me/5511992382698" target="_blank" rel="noopener noreferrer"><?php uiIcon('message');?>WhatsApp</a><?php if ($admin && loggedIn()): ?><form method="post" action="/adm/"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button class="logout-button" name="action" value="logout"><?php uiIcon('logout');?><span>Sair</span></button></form><?php endif;?></div></div></header>
<div class="contextbar"><div><span class="context-label"><?php uiIcon($client?'calendar':'file');?><?=$client?'Seu evento, do seu jeito':'Gestão de eventos e contratos'?></span><a href="/">Conheça o Rafael <?php uiIcon('arrow');?></a></div></div>
<main class="shell" id="conteudo"><?php }
function pageEnd(): void { ?></main>
<footer class="footer"><div class="footer-inner"><div class="footer-brand"><img src="/assets/logo-rafael-rodriguez.jpeg" alt="" width="80" height="80" loading="lazy"><div><strong>Boa comida.<br>Boas lembranças.</strong><p>Tradição na brasa. Carinho à mesa.</p></div></div><div class="footer-contact"><span class="eyebrow">VAMOS CONVERSAR?</span><a href="tel:+5511992382698"><?php uiIcon('phone');?><span>(11) 99238-2698</span></a><a href="mailto:rafael@rodriguezchurrasqueiro.com.br"><?php uiIcon('mail');?><span>rafael@rodriguezchurrasqueiro.com.br</span></a><a href="https://www.instagram.com/rodriguezchurrasqueiro/" target="_blank" rel="noopener noreferrer"><?php uiIcon('instagram');?><span>@rodriguezchurrasqueiro</span></a></div><div class="footer-region"><span class="eyebrow">ONDE A BRASA ACENDE</span><p>São Paulo, Cotia<br>e Alto Tietê.</p><a href="https://wa.me/5511992382698" target="_blank" rel="noopener noreferrer">Converse pelo WhatsApp <?php uiIcon('arrow');?></a></div></div><div class="footer-bottom"><span>© <?=date('Y')?> Rafael Rodriguez · Churrasqueiro profissional</span><a href="/">rodriguezchurrasqueiro.com.br</a></div></footer></body></html><?php }
function formNavigation(bool $commercial=false): void { ?>
<nav class="form-nav" aria-label="Seções do formulário"><a href="#dados-contratante" aria-current="step"><span>01</span> Contratante</a><a href="#dados-evento"><span>02</span> Evento</a><a href="#dados-equipe"><span>03</span> Equipe</a><a href="#dados-cardapio"><span>04</span> Cardápio</a><?php if($commercial):?><a href="#dados-pagamento"><span>05</span> Valores</a><?php endif;?></nav>
<?php }
function clientSidebar(): void { ?>
<aside class="form-sidebar" aria-label="Ajuda e contato"><div class="sidebar-card"><span class="sidebar-icon"><?php uiIcon('file');?></span><p class="eyebrow">DO SEU JEITO, COM CUIDADO</p><h2>Um bom evento<br>começa nos detalhes.</h2><ol class="how-it-works"><li><span>1</span><div><strong>Conte sobre o evento</strong><p>Preencha seus dados e suas preferências.</p></div></li><li><span>2</span><div><strong>Rafael cuida da proposta</strong><p>Os serviços e valores serão revisados com atenção.</p></div></li><li><span>3</span><div><strong>Receba seu contrato</strong><p>Confira as condições antes de assinar.</p></div></li></ol><div class="privacy-note"><?php uiIcon('shield');?><p>Seus dados ficam restritos ao responsável pela contratação.</p></div></div>
<div class="sidebar-contact"><p class="eyebrow">PRECISA DE UMA MÃO?</p><h3>Fale com o Rafael.</h3><p>Vamos acertar os detalhes do seu churrasco juntos.</p><a class="button" href="https://wa.me/5511992382698" target="_blank" rel="noopener noreferrer"><?php uiIcon('message');?>Conversar no WhatsApp</a><a class="sidebar-email" href="mailto:rafael@rodriguezchurrasqueiro.com.br">Prefere e-mail? Escreva para o Rafael <?php uiIcon('arrow');?></a></div></aside>
<?php }
function showError(?string $error): void { if ($error): ?><div class="notice error" role="alert"><?=e($error)?></div><?php endif; }
function inputField(array $v, string $key, string $label, string $type='text', string $attrs='', bool $required=true, string $class=''): void { ?>
<label class="field <?=e($class)?>"><?=$label?><input type="<?=e($type)?>" name="<?=e($key)?>" value="<?=e($v[$key]??'')?>" <?=$required?'required':''?> <?=$attrs?>></label><?php }
function textField(array $v, string $key, string $label, int $max, bool $required=false): void { ?><label class="field wide"><?=e($label)?><textarea name="<?=e($key)?>" rows="2" maxlength="<?=$max?>" <?=$required?'required':''?>><?=e($v[$key]??'')?></textarea></label><?php }
function checks(array $v, string $key, array $options): void { ?><div class="choices"><?php foreach($options as $option): ?><label class="choice"><input type="checkbox" name="<?=e($key)?>[]" value="<?=e($option)?>" <?=in_array($option,(array)($v[$key]??[]),true)?'checked':''?>><span><?=e($option)?></span></label><?php endforeach;?></div><?php }
function clientFields(array $v): void { ?>
<section class="card form-section" id="dados-contratante" data-form-section><div class="section-title"><span>01</span><div><h2>Quem está contratando</h2><p>Dados da pessoa ou empresa responsável pelo evento.</p></div></div><div class="form-grid">
<?php inputField($v,'name','Nome completo / Razão social','text','maxlength="180" autocomplete="name"',true,'wide');
inputField($v,'document','CPF ou CNPJ','text','maxlength="24" autocomplete="off"');
inputField($v,'phone','Telefone / WhatsApp','tel','maxlength="30" autocomplete="tel" placeholder="(11) 99999-9999"');
inputField($v,'email','E-mail','email','maxlength="254" autocomplete="email"',true,'wide');
textField($v,'address','Endereço da pessoa ou empresa (rua, número, complemento, bairro, cidade/UF e CEP)',600,true); ?>
</div></section>
<section class="card form-section" id="dados-evento" data-form-section><div class="section-title"><span>02</span><div><h2>O seu evento</h2><p>A chegada para preparo será 1h30 antes do início do serviço.</p></div></div><div class="form-grid">
<?php inputField($v,'event_date','Data do evento','date');
inputField($v,'duration','Duração do serviço (horas)','number','min="0.25" max="24" step="any" placeholder="Ex.: 6"');
inputField($v,'start','Início do serviço','time');
inputField($v,'end','Término do serviço','time'); ?>
<div class="time-summary wide" aria-live="polite"><strong>Chegada prévia</strong><span id="arrival-preview">Informe a data e o início do serviço.</span><small id="end-preview"></small></div>
<label class="choice wide"><input type="checkbox" id="same-address"><span>O evento será no endereço do contratante</span></label>
<?php textField($v,'event_address','Endereço e referência do local do evento',800,true);
inputField($v,'guests','Número de convidados (adultos e crianças)','number','min="1" max="100000" step="1"'); ?>
</div></section>
<section class="card form-section" id="dados-equipe" data-form-section><div class="section-title"><span>03</span><div><h2>Serviços e equipe</h2><p>Marque os serviços que deseja contratar.</p></div></div>
<div class="service-choices"><label class="choice"><input type="checkbox" name="standard" value="1" <?=!empty($v['standard'])?'checked':''?>><span><strong>Serviço de churrasqueiro</strong><small>Assar, preparar e fatiar na bancada.</small></span></label>
<?php foreach(['assistant'=>'Auxiliar de churrasco / Apoio de bancada','waiter'=>'Garçom / Copeira (servir nas mesas)'] as $key=>$label): ?><div class="service-row"><label class="choice"><input type="checkbox" name="<?=$key?>" value="1" <?=!empty($v[$key])?'checked':''?>><span><?=e($label)?></span></label><label class="quantity">Quantidade<input type="number" name="<?=$key?>_qty" min="1" max="100" step="1" value="<?=e($v[$key.'_qty']??1)?>"></label></div><?php endforeach;?></div>
<?php textField($v,'other_services','Outros serviços (opcional)',500); ?></section>
<section class="card form-section" id="dados-cardapio" data-form-section><div class="section-title"><span>04</span><div><h2>Cardápio e insumos</h2><p>Selecione os itens e descreva cortes ou preferências em “Outros”.</p></div></div>
<?php foreach(['meats'=>'Carnes e cortes','starters'=>'Entradas e petiscos','sides'=>'Acompanhamentos e guarnições'] as $key=>$label): ?><fieldset><legend><?=e($label)?></legend><?php checks($v,$key,RC_OPTIONS[$key]); ?><label class="choice other-toggle"><input type="checkbox" data-other="<?=$key?>_other" <?=!empty($v[$key.'_other'])?'checked':''?>><span>Outros / Detalhar itens</span></label><div data-other-field="<?=$key?>_other"><?php textField($v,$key.'_other','Outros — '.mb_strtolower($label),600); ?></div></fieldset><?php endforeach;?>
<fieldset><legend>Quem fornecerá os insumos?</legend><div class="choices"><?php foreach(['contratante'=>'Contratante (cliente)','contratado'=>'Contratado (Rafael e equipe)'] as $k=>$label): ?><label class="choice"><input type="radio" name="supplies" value="<?=$k?>" required <?=($v['supplies']??'')===$k?'checked':''?>><span><?=$label?></span></label><?php endforeach;?></div></fieldset></section>
<?php }
function commercialFields(array $v): void { ?>
<section class="card commercial form-section" id="dados-pagamento" data-form-section><div class="section-title"><span>05</span><div><h2>Valores e pagamento</h2><p>Preenchimento exclusivo do contratado. Estes campos não aparecem para o cliente.</p></div></div><div class="form-grid">
<?php foreach (['service_value'=>'Valor do serviço (R$)','extra_hour'=>'Hora adicional (R$)'] as $k=>$label) inputField($v,$k,$label,'number','min="0" max="99999999" step="0.01"');
inputField($v,'deposit_pct','Sinal / Reserva (%)','number','min="0" max="100" step="0.01"');
inputField($v,'deposit_date','Data de pagamento do sinal','date','',false); ?>
<label class="field">Taxa de deslocamento<select name="travel_mode" required><option value="included" <?=($v['travel_mode']??'included')==='included'?'selected':''?>>Inclusa no valor do serviço</option><option value="separate" <?=($v['travel_mode']??'')==='separate'?'selected':''?>>À parte (somar ao total)</option></select></label>
<?php inputField($v,'travel_value','Deslocamento à parte (R$)','number','min="0" max="99999999" step="0.01"'); ?></div>
<fieldset><legend>Forma de pagamento acordada</legend><?php checks($v,'payment',['PIX','Dinheiro','Cartão de crédito/débito']); ?></fieldset>
<div class="totals" aria-live="polite"><div><small>Total do contrato</small><strong id="total-preview">—</strong></div><div><small>Sinal / Reserva</small><strong id="deposit-preview">—</strong></div><div><small>Saldo restante</small><strong id="balance-preview">—</strong></div></div>
<p class="help">O deslocamento à parte é somado ao total. O sinal é calculado sobre esse total e descontado do saldo.</p></section><?php }
