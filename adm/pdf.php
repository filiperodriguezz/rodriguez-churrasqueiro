<?php
require __DIR__.'/lib/bootstrap.php';requireAdmin();
require __DIR__.'/lib/pdf.php';
$id=is_string($_GET['id']??null)?$_GET['id']:'';
$record=getContract($id);
if(!$record) {http_response_code(404);exit('Contrato não encontrado.');}
try {
    $pdf=buildContractPDF($record,provider());
    query('UPDATE contracts SET generated_at=COALESCE(generated_at,?) WHERE id=? AND version=?',[now(),$id,$record['version']]);
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="Contrato_Rodriguez_'.strtoupper(substr($id,0,8)).'.pdf"');
    header('Content-Length: '.strlen($pdf));echo $pdf;
} catch(DomainException $ex) {
    require __DIR__.'/lib/view.php';http_response_code(422);pageStart('Revisão necessária',true);showError($ex->getMessage());echo '<a href="/adm/contrato.php?id='.e($id).'">Voltar à revisão</a>';pageEnd();
}
