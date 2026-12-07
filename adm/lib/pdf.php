<?php
declare(strict_types=1);
require_once __DIR__.'/fpdf/fpdf.php';

function pdfText(string $s): string {
    return iconv('UTF-8','windows-1252//TRANSLIT', $s) ?: '';
}
class ContractPDF extends FPDF {
    public string $reference='';
    function Header() {
        $this->Image(__DIR__.'/../assets/cabecalho.jpg',25,3,160);
        $this->SetY(57);$this->SetFont('Helvetica','B',11);$this->SetTextColor(46,38,31);
        $this->Cell(0,6,pdfText('CONTRATO DE PRESTAÇÃO DE SERVIÇOS DE CHURRASQUEIRO'),0,1,'C');
        $this->SetFont('Helvetica','',7.5);$this->SetTextColor(110,100,90);
        $this->Cell(0,5,pdfText('Referência '.$this->reference),0,1,'R');$this->Ln(3);
        $this->SetTextColor(35,32,28);
    }
    function Footer() {
        $this->Image(__DIR__.'/../assets/rodape.jpg',17,269,176);
        $this->SetY(-7);$this->SetFont('Helvetica','',7);$this->SetTextColor(110,100,90);
        $this->Cell(0,5,pdfText('Página '.$this->PageNo().' de {nb}'),0,0,'R');
    }
    function ensureRoom(float $mm): void { if($this->GetY()+$mm>265)$this->AddPage(); }
    function paragraph(string $text,string $kind='body'): void {
        if($kind==='heading') {
            $this->ensureRoom(20);$this->Ln(3);$this->SetFont('Helvetica','B',10.2);$this->SetTextColor(139,61,33);
            $this->MultiCell(0,5.2,pdfText($text),0,'L');$this->Ln(1.5);$this->SetTextColor(35,32,28);
        } else {
            $this->SetFont('Helvetica',$kind==='subheading'?'B':'',10);
            $this->ensureRoom($kind==='subheading'?16:11);
            $this->MultiCell(0,4.9,pdfText($text),0,'L');$this->Ln(.7);
        }
    }
}
function buildContractPDF(array $record, array $provider): string {
    if(!$record['commercial']) throw new DomainException('Preencha os valores e salve a revisão antes de gerar o PDF.');
    if(!$provider['document'] || !$provider['pix']) throw new DomainException('Confirme os dados do contratado na ativação do painel.');
    $c=json_decode($record['client'],true);$p=json_decode($record['commercial'],true);
    $t=eventTimes($c['event_date'],$c['start'],(float)$c['duration']);
    $marked=fn($s)=>!empty($c[$s])?'[X]':'[  ]';
    $list=function($key) use($c) { $values=$c[$key];if($c[$key.'_other'])$values[]=$c[$key.'_other'];return implode('; ',$values)?:'Não contratado'; };
    $pct=fn($n)=>rtrim(rtrim(number_format($n,2,',',''), '0'),',');
    $data=[
        'name'=>$c['name'],'document'=>$c['document'],'phone'=>$c['phone'],'email'=>$c['email'],'address'=>$c['address'],
        'event_date'=>brDate($c['event_date']),'duration'=>$pct($c['duration']),
        'start'=>$c['start'].'h','end'=>$t['end']->format('H:i').'h'.($t['end']->format('Y-m-d')!==$c['event_date']?' em '.$t['end']->format('d/m/Y'):''),
        'arrival'=>$t['arrival']->format('H:i').'h'.($t['arrival']->format('Y-m-d')!==$c['event_date']?' em '.$t['arrival']->format('d/m/Y'):''),
        'event_address'=>$c['event_address'],'standard'=>$marked('standard'),'assistant'=>$marked('assistant'),'waiter'=>$marked('waiter'),
        'assistant_qty'=>(string)$c['assistant_qty'],'waiter_qty'=>(string)$c['waiter_qty'],'other_services'=>$c['other_services']?:'Não contratado',
        'guests'=>(string)$c['guests'],'meats'=>$list('meats'),'starters'=>$list('starters'),'sides'=>$list('sides'),
        'supplies'=>$c['supplies']==='contratante'?'[X] Pelo CONTRATANTE    [  ] Pelo CONTRATADO':'[  ] Pelo CONTRATANTE    [X] Pelo CONTRATADO',
        'service_total'=>brMoney($p['total']),'extra_hour'=>brMoney($p['extra_hour']),'deposit_pct'=>$pct($p['deposit_pct']),
        'deposit'=>brMoney($p['deposit']),'deposit_date'=>brDate($p['deposit_date']),'balance_pct'=>$pct(100-$p['deposit_pct']),
        'balance'=>brMoney($p['balance']),'payment'=>implode(' / ',$p['payment']),
        'travel'=>$p['travel_mode']==='included'?'Já inclusa no valor total':'À parte: '.brMoney($p['travel_value']).' (somada ao serviço de '.brMoney($p['service_value']).'; total do contrato: '.brMoney($p['total']).')',
        'provider_document'=>$provider['document'],'provider_pix'=>$provider['pix'],
    ];
    $pdf=new ContractPDF('P','mm','A4');$pdf->reference=strtoupper(substr($record['id'],0,8)).' / revisão '.$record['version'];
    $pdf->SetMargins(18,20,18);$pdf->SetAutoPageBreak(true,32);$pdf->AliasNbPages();
    $pdf->SetTitle(pdfText('Contrato de churrasqueiro - '.$c['name']));$pdf->SetAuthor('Rafael Rodriguez');$pdf->AddPage();
    $model=json_decode(file_get_contents(__DIR__.'/contract-model.json'),true,512,JSON_THROW_ON_ERROR);
    foreach($model as $item) {
        $text=preg_replace_callback('/\{\{([a-z_]+)\}\}/',function($m) use($data) {
            if(!array_key_exists($m[1],$data))throw new RuntimeException('Campo não mapeado no modelo.');return $data[$m[1]];
        },$item['text']);
        $pdf->paragraph($text,$item['type']);
    }
    // Mantém data e as duas assinaturas juntas, com espaço para assinar à mão ou em plataforma eletrônica.
    $pdf->SetFont('Helvetica','',10);
    $clientLines=max(1,(int)ceil($pdf->GetStringWidth(pdfText('CONTRATANTE – '.$c['name']))/165));
    $pdf->ensureRoom(63+5*$clientLines);$pdf->Ln(5);
    $pdf->MultiCell(0,5.1,pdfText('Suzano, '.brDate($record['generated_at']?:now()).'.'),0,'L');
    foreach([['CONTRATANTE',$c['name'],$c['document']],['CONTRATADO','Rafael da Silva Rodriguez',$provider['document']]] as $party) {
        $pdf->Ln(16);$pdf->Cell(110,0,'','T',1);$pdf->Ln(3);
        $pdf->MultiCell(0,5,pdfText($party[0].' – '.$party[1]),0,'L');$pdf->MultiCell(0,5,pdfText('CPF/CNPJ: '.$party[2]),0,'L');
    }
    return $pdf->Output('S');
}
