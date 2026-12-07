<?php
declare(strict_types=1);
require __DIR__.'/../adm/lib/core.php';
$checks=0;
function check(bool $condition,string $description): void { global $checks;if(!$condition)throw new RuntimeException($description);$checks++; }
function rejected(callable $fn,string $description): void { try {$fn();}catch(DomainException $e){check(true,$description);return;}check(false,$description); }
$client=['name'=>'Cliente Exemplo Ltda.','document'=>'12345678000195','phone'=>'11999990000','email'=>'evento@example.com','address'=>'Rua Exemplo, 100, Centro, Suzano/SP, CEP 08600-000','event_address'=>'Salão Exemplo, Avenida Teste, 200, Mogi das Cruzes/SP','event_date'=>'2026-12-31','start'=>'23:00','end'=>'03:30','duration'=>'4.5','guests'=>'45','standard'=>'1','assistant'=>'1','assistant_qty'=>'2','waiter'=>'1','waiter_qty'=>'3','meats'=>['Bovino','Suíno','Frango'],'meats_other'=>'Costela e picanha','starters'=>['Pão de alho','Queijo coalho','Linguiça'],'sides'=>['Farofa','Vinagrete'],'sides_other'=>'Legumes grelhados','supplies'=>'contratante'];
$v=validateClient($client); check($v['assistant_qty']===2&&$v['waiter_qty']===3,'Quantidades de equipe');
$t=eventTimes($v['event_date'],$v['start'],$v['duration']);check($t['end']->format('Y-m-d H:i')==='2027-01-01 03:30','Término no dia seguinte');check($t['arrival']->format('Y-m-d H:i')==='2026-12-31 21:30','Chegada 90 minutos antes');
$t=eventTimes('2027-01-01','00:30',6);check($t['arrival']->format('Y-m-d H:i')==='2026-12-31 23:00','Chegada no dia anterior');
$money=['service_value'=>'1200.00','extra_hour'=>'150.00','travel_value'=>'100.00','travel_mode'=>'separate','deposit_pct'=>'30','deposit_date'=>'2026-12-20','payment'=>['PIX','Dinheiro']];
$p=validateCommercial($money);check($p['total']===130000&&$p['deposit']===39000&&$p['balance']===91000,'Total com deslocamento e abatimento do sinal');
$included=$money;$included['travel_mode']='included';unset($included['travel_value']);$p=validateCommercial($included);check($p['total']===120000&&$p['deposit']===36000,'Deslocamento incluso não exige campo desabilitado');
$zero=$included;$zero['deposit_pct']='0';$zero['deposit_date']='';check(validateCommercial($zero)['balance']===120000,'Reserva zero sem data');
$full=$included;$full['deposit_pct']='100';check(validateCommercial($full)['balance']===0,'Reserva integral');
foreach(['event_date'=>'2026-02-30','email'=>'sem-arroba','end'=>'04:00','assistant_qty'=>'0','duration'=>'25','guests'=>'-1','document'=>'11111111111'] as $key=>$val) {
 $bad=$client;$bad[$key]=$val;rejected(fn()=>validateClient($bad),'Rejeição de '.$key);
}
foreach(['service_value'=>'-1','deposit_pct'=>'101','deposit_date'=>'2026-02-30','payment'=>['TED']] as $key=>$val) { $bad=$money;$bad[$key]=$val;rejected(fn()=>validateCommercial($bad),'Rejeição de pagamento '.$key); }
// Campos financeiros enviados pelo cliente não entram nos dados persistidos.
$injected=$client;$injected['service_value']='0.01';check(!array_key_exists('service_value',validateClient($injected)),'Cliente não define preço');
$alnum=$client;$alnum['document']='12ABC34501DE35';check(validateClient($alnum)['document']==='12ABC34501DE35','Formato de CNPJ alfanumérico');
echo json_encode(['passed'=>$checks,'result'=>'ok'],JSON_PRETTY_PRINT).PHP_EOL;
