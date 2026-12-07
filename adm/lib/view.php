<?php
function pageStart(string $title, bool $admin=false): void { ?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title><?=e($title)?> | Rodriguez Churrasqueiro</title><link rel="stylesheet" href="/adm/assets/app.css?v=20261207"><script defer src="/adm/assets/app.js?v=20261207"></script></head><body>
<header class="topbar"><a class="brand" href="<?=$admin?'/adm/':'/'?>"><span class="brand-mark">RR</span><span>Rafael Rodriguez<small>CHURRASQUEIRO PROFISSIONAL</small></span></a><?php if ($admin && loggedIn()): ?><form method="post" action="/adm/"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button class="text-button" name="action" value="logout">Sair</button></form><?php endif;?></header>
<main class="shell"><?php }
function pageEnd(): void { ?></main><footer class="footer">Tradição na brasa. Carinho à mesa.<br><a href="/">Rodriguez Churrasqueiro</a></footer></body></html><?php }
function showError(?string $error): void { if ($error): ?><div class="notice error" role="alert"><?=e($error)?></div><?php endif; }
function inputField(array $v, string $key, string $label, string $type='text', string $attrs='', bool $required=true, string $class=''): void { ?>
<label class="field <?=e($class)?>"><?=$label?><input type="<?=e($type)?>" name="<?=e($key)?>" value="<?=e($v[$key]??'')?>" <?=$required?'required':''?> <?=$attrs?>></label><?php }
function textField(array $v, string $key, string $label, int $max, bool $required=false): void { ?><label class="field wide"><?=e($label)?><textarea name="<?=e($key)?>" rows="2" maxlength="<?=$max?>" <?=$required?'required':''?>><?=e($v[$key]??'')?></textarea></label><?php }
function checks(array $v, string $key, array $options): void { ?><div class="choices"><?php foreach($options as $option): ?><label class="choice"><input type="checkbox" name="<?=e($key)?>[]" value="<?=e($option)?>" <?=in_array($option,(array)($v[$key]??[]),true)?'checked':''?>><span><?=e($option)?></span></label><?php endforeach;?></div><?php }
function clientFields(array $v): void { ?>
<section class="card"><div class="section-title"><span>01</span><div><h2>Quem está contratando</h2><p>Dados da pessoa ou empresa responsável pelo evento.</p></div></div><div class="form-grid">
<?php inputField($v,'name','Nome completo / Razão social','text','maxlength="180" autocomplete="name"',true,'wide');
inputField($v,'document','CPF ou CNPJ','text','maxlength="24" autocomplete="off"');
inputField($v,'phone','Telefone / WhatsApp','tel','maxlength="30" autocomplete="tel" placeholder="(11) 99999-9999"');
inputField($v,'email','E-mail','email','maxlength="254" autocomplete="email"',true,'wide');
textField($v,'address','Endereço da pessoa ou empresa (rua, número, complemento, bairro, cidade/UF e CEP)',600,true); ?>
</div></section>
<section class="card"><div class="section-title"><span>02</span><div><h2>O seu evento</h2><p>A chegada para preparo será 1h30 antes do início do serviço.</p></div></div><div class="form-grid">
<?php inputField($v,'event_date','Data do evento','date');
inputField($v,'duration','Duração do serviço (horas)','number','min="0.25" max="24" step="any" placeholder="Ex.: 6"');
inputField($v,'start','Início do serviço','time');
inputField($v,'end','Término do serviço','time'); ?>
<div class="time-summary wide" aria-live="polite"><strong>Chegada prévia</strong><span id="arrival-preview">Informe a data e o início do serviço.</span><small id="end-preview"></small></div>
<label class="choice wide"><input type="checkbox" id="same-address"><span>O evento será no endereço do contratante</span></label>
<?php textField($v,'event_address','Endereço e referência do local do evento',800,true);
inputField($v,'guests','Número de convidados (adultos e crianças)','number','min="1" max="100000" step="1"'); ?>
</div></section>
<section class="card"><div class="section-title"><span>03</span><div><h2>Serviços e equipe</h2><p>Marque os serviços que deseja contratar.</p></div></div>
<div class="service-choices"><label class="choice"><input type="checkbox" name="standard" value="1" <?=!empty($v['standard'])?'checked':''?>><span><strong>Serviço de churrasqueiro</strong><small>Assar, preparar e fatiar na bancada.</small></span></label>
<?php foreach(['assistant'=>'Auxiliar de churrasco / Apoio de bancada','waiter'=>'Garçom / Copeira (servir nas mesas)'] as $key=>$label): ?><div class="service-row"><label class="choice"><input type="checkbox" name="<?=$key?>" value="1" <?=!empty($v[$key])?'checked':''?>><span><?=e($label)?></span></label><label class="quantity">Quantidade<input type="number" name="<?=$key?>_qty" min="1" max="100" step="1" value="<?=e($v[$key.'_qty']??1)?>"></label></div><?php endforeach;?></div>
<?php textField($v,'other_services','Outros serviços (opcional)',500); ?></section>
<section class="card"><div class="section-title"><span>04</span><div><h2>Cardápio e insumos</h2><p>Selecione os itens e descreva cortes ou preferências em “Outros”.</p></div></div>
<?php foreach(['meats'=>'Carnes e cortes','starters'=>'Entradas e petiscos','sides'=>'Acompanhamentos e guarnições'] as $key=>$label): ?><fieldset><legend><?=e($label)?></legend><?php checks($v,$key,RC_OPTIONS[$key]); ?><label class="choice other-toggle"><input type="checkbox" data-other="<?=$key?>_other" <?=!empty($v[$key.'_other'])?'checked':''?>><span>Outros / Detalhar itens</span></label><div data-other-field="<?=$key?>_other"><?php textField($v,$key.'_other','Outros — '.mb_strtolower($label),600); ?></div></fieldset><?php endforeach;?>
<fieldset><legend>Quem fornecerá os insumos?</legend><div class="choices"><?php foreach(['contratante'=>'Contratante (cliente)','contratado'=>'Contratado (Rafael e equipe)'] as $k=>$label): ?><label class="choice"><input type="radio" name="supplies" value="<?=$k?>" required <?=($v['supplies']??'')===$k?'checked':''?>><span><?=$label?></span></label><?php endforeach;?></div></fieldset></section>
<?php }
function commercialFields(array $v): void { ?>
<section class="card commercial"><div class="section-title"><span>05</span><div><h2>Valores e pagamento</h2><p>Preenchimento exclusivo do contratado. Estes campos não aparecem para o cliente.</p></div></div><div class="form-grid">
<?php foreach (['service_value'=>'Valor do serviço (R$)','extra_hour'=>'Hora adicional (R$)'] as $k=>$label) inputField($v,$k,$label,'number','min="0" max="99999999" step="0.01"');
inputField($v,'deposit_pct','Sinal / Reserva (%)','number','min="0" max="100" step="0.01"');
inputField($v,'deposit_date','Data de pagamento do sinal','date','',false); ?>
<label class="field">Taxa de deslocamento<select name="travel_mode" required><option value="included" <?=($v['travel_mode']??'included')==='included'?'selected':''?>>Inclusa no valor do serviço</option><option value="separate" <?=($v['travel_mode']??'')==='separate'?'selected':''?>>À parte (somar ao total)</option></select></label>
<?php inputField($v,'travel_value','Deslocamento à parte (R$)','number','min="0" max="99999999" step="0.01"'); ?></div>
<fieldset><legend>Forma de pagamento acordada</legend><?php checks($v,'payment',['PIX','Dinheiro','Cartão de crédito/débito']); ?></fieldset>
<div class="totals" aria-live="polite"><div><small>Total do contrato</small><strong id="total-preview">—</strong></div><div><small>Sinal / Reserva</small><strong id="deposit-preview">—</strong></div><div><small>Saldo restante</small><strong id="balance-preview">—</strong></div></div>
<p class="help">O deslocamento à parte é somado ao total. O sinal é calculado sobre esse total e descontado do saldo.</p></section><?php }
