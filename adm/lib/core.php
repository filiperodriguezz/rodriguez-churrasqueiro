<?php
declare(strict_types=1);

const RC_RELEASE = '2026.12.07.1';
const RC_OPTIONS = [
    'meats' => ['Bovino', 'Suíno', 'Frango'],
    'starters' => ['Pão de alho', 'Queijo coalho', 'Linguiça'],
    'sides' => ['Farofa', 'Arroz', 'Vinagrete', 'Salada', 'Maionese', 'Mandioca'],
];

function db(): PDO {
    static $db;
    if ($db) return $db;
    $dir = getenv('RC_DATA_DIR') ?: dirname(__DIR__, 3) . '/.rodriguez-contracts';
    // Arquivos pessoais ficam fora de public_html; nunca servir este diretório por HTTP.
    if (!is_dir($dir) && !mkdir($dir, 0700, true)) throw new RuntimeException('Não foi possível criar o armazenamento privado.');
    chmod($dir, 0700);
    $db = new PDO('sqlite:' . $dir . '/contracts.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    chmod($dir . '/contracts.sqlite', 0600);
    $db->exec('PRAGMA journal_mode=WAL; PRAGMA busy_timeout=5000; PRAGMA foreign_keys=ON;');
    $db->exec("CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT NOT NULL);
        CREATE TABLE IF NOT EXISTS invites (id TEXT PRIMARY KEY, token TEXT UNIQUE NOT NULL, label TEXT NOT NULL, created_at TEXT NOT NULL, expires_at TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'open');
        CREATE TABLE IF NOT EXISTS contracts (id TEXT PRIMARY KEY REFERENCES invites(id), client TEXT NOT NULL, commercial TEXT, version INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL, updated_at TEXT NOT NULL, generated_at TEXT);
        CREATE TABLE IF NOT EXISTS attempts (ip TEXT PRIMARY KEY, tries INTEGER NOT NULL, started INTEGER NOT NULL);");
    return $db;
}
function query(string $sql, array $params = []): PDOStatement {
    $q = db()->prepare($sql); $q->execute($params); return $q;
}
function setting(string $key): ?string {
    $v = query('SELECT value FROM settings WHERE key=?', [$key])->fetchColumn(); return $v === false ? null : (string)$v;
}
function e(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function checkCsrf(): void {
    if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) throw new DomainException('A sessão expirou. Recarregue a página e tente novamente.');
}
function loggedIn(): bool {
    return !empty($_SESSION['admin']) && (int)($_SESSION['last_seen'] ?? 0) > time()-7200;
}
function requireAdmin(): void {
    if (!loggedIn()) { header('Location: /adm/'); exit; }
    $_SESSION['last_seen'] = time();
}
function redirect(string $url): never { header('Location: ' . $url, true, 303); exit; }
function now(): string { return (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format(DATE_ATOM); }
function stringField(array $input, string $key, string $label, int $max = 200, bool $required = true): string {
    $v = $input[$key] ?? '';
    if (!is_string($v)) throw new DomainException('Campo inválido: ' . $label . '.');
    $v = trim(str_replace(["\r\n", "\r"], "\n", $v));
    if (($required && $v === '') || mb_strlen($v) > $max || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f]/', $v)) throw new DomainException('Confira o campo ' . $label . '.');
    return $v;
}
function numberField(array $input, string $key, string $label, float $min, float $max, bool $integer = false): float {
    $v = $input[$key] ?? null;
    if (!is_scalar($v) || !is_numeric($v)) throw new DomainException('Informe ' . $label . '.');
    $n = (float)$v;
    if (!is_finite($n) || $n < $min || $n > $max || ($integer && floor($n) !== $n)) throw new DomainException('Confira ' . $label . '.');
    return $n;
}
function validDate(string $value): bool {
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value); return $d && $d->format('Y-m-d') === $value;
}
function eventTimes(string $date, string $start, float $hours): array {
    if (!validDate($date) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $start) || $hours <= 0 || $hours > 24) throw new DomainException('Confira a data, o início e a duração do evento.');
    $d = new DateTimeImmutable($date . ' ' . $start, new DateTimeZone('America/Sao_Paulo'));
    return ['start' => $d, 'end' => $d->modify('+' . (int)round($hours*60) . ' minutes'), 'arrival' => $d->modify('-90 minutes')];
}
function validateClient(array $in): array {
    $out = [];
    foreach (['name'=>['Nome/Razão social',180], 'document'=>['CPF/CNPJ',24], 'phone'=>['Telefone/WhatsApp',30], 'email'=>['E-mail',254], 'address'=>['Endereço do contratante',600], 'event_address'=>['Endereço e referência do evento',800], 'event_date'=>['Data do evento',10], 'start'=>['Início do serviço',5], 'end'=>['Término do serviço',5]] as $k=>$def) $out[$k]=stringField($in,$k,$def[0],$def[1]);
    if (!filter_var($out['email'], FILTER_VALIDATE_EMAIL)) throw new DomainException('Informe um e-mail válido.');
    if (strlen(preg_replace('/\D/', '', $out['phone'])) < 10) throw new DomainException('Informe o telefone com DDD.');
    $doc = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $out['document']));
    if (!preg_match('/^(?:\d{11}|[A-Z0-9]{12}\d{2})$/D',$doc) || preg_match('/^(\d)\1+$/D',$doc)) throw new DomainException('Confira o CPF (11 dígitos) ou CNPJ (14 caracteres).');
    $out['document'] = $doc;
    $out['duration']=numberField($in,'duration','a duração em horas',0.25,24);
    if (abs($out['duration']*60-round($out['duration']*60))>0.001) throw new DomainException('Use uma duração em minutos inteiros.');
    $t = eventTimes($out['event_date'],$out['start'],$out['duration']);
    if ($out['end'] !== $t['end']->format('H:i')) throw new DomainException('O término deve corresponder ao início somado à duração.');
    $out['guests']=(int)numberField($in,'guests','o número de convidados',1,100000,true);
    $out['standard']= !empty($in['standard']);
    foreach (['assistant','waiter'] as $s) {
        $out[$s]= !empty($in[$s]);
        $out[$s.'_qty']=$out[$s] ? (int)numberField($in,$s.'_qty','a quantidade de profissionais',1,100,true) : 0;
    }
    $out['other_services']=stringField($in,'other_services','Outros serviços',500,false);
    if (!$out['standard'] && !$out['assistant'] && !$out['waiter'] && !$out['other_services']) throw new DomainException('Selecione pelo menos uma modalidade de serviço.');
    foreach (RC_OPTIONS as $key=>$options) {
        $v=$in[$key]??[];
        if (!is_array($v) || count(array_filter($v,'is_string'))!==count($v) || array_diff($v,$options)) throw new DomainException('Seleção de cardápio inválida.');
        $out[$key]=array_values(array_unique($v));
        $out[$key.'_other']=stringField($in,$key.'_other','Outros itens do cardápio',600,false);
    }
    if (!$out['meats'] && !$out['meats_other'] && !$out['starters'] && !$out['starters_other'] && !$out['sides'] && !$out['sides_other']) throw new DomainException('Descreva pelo menos um item do cardápio.');
    $out['supplies']=stringField($in,'supplies','Fornecimento de insumos',20);
    if (!in_array($out['supplies'],['contratante','contratado'],true)) throw new DomainException('Selecione quem fornecerá os insumos.');
    return $out;
}
function moneyCents(array $in, string $key, string $label): int {
    $v = $in[$key] ?? '';
    if (!is_string($v) || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $v)) throw new DomainException('Confira o valor de ' . $label . '.');
    return (int)round((float)$v * 100);
}
function validateCommercial(array $in): array {
    $out=[];
    foreach (['service_value'=>'serviços','extra_hour'=>'hora adicional'] as $k=>$label) $out[$k]=moneyCents($in,$k,$label);
    if ($out['service_value'] <= 0) throw new DomainException('O valor do serviço deve ser maior que zero.');
    $out['deposit_pct']=numberField($in,'deposit_pct','o percentual de reserva',0,100);
    $out['deposit_date']=stringField($in,'deposit_date','Data do sinal',10,$out['deposit_pct']>0);
    if ($out['deposit_date'] && !validDate($out['deposit_date'])) throw new DomainException('Confira a data de pagamento do sinal.');
    $out['payment']= $in['payment']??[];
    if (!is_array($out['payment']) || !$out['payment'] || count(array_filter($out['payment'],'is_string'))!==count($out['payment']) || array_diff($out['payment'],['PIX','Dinheiro','Cartão de crédito/débito'])) throw new DomainException('Selecione a forma de pagamento.');
    $out['travel_mode']=stringField($in,'travel_mode','Deslocamento',20);
    if (!in_array($out['travel_mode'],['included','separate'],true)) throw new DomainException('Confira a opção de deslocamento.');
    $out['travel_value']=$out['travel_mode']==='included'?0:moneyCents($in,'travel_value','deslocamento');
    $out['total']=$out['service_value']+$out['travel_value'];
    $out['deposit']=(int)round($out['total']*$out['deposit_pct']/100);
    $out['balance']=$out['total']-$out['deposit'];
    return $out;
}
function brMoney(int $cents): string { return 'R$ ' . number_format($cents/100,2,',','.'); }
function brDate(string $s): string { return $s ? (new DateTimeImmutable($s))->format('d/m/Y') : 'Não aplicável'; }
function provider(): array {
    $local=is_file(__DIR__.'/provider.local.php')?require __DIR__.'/provider.local.php':[];
    return ['document'=>setting('provider_document')??($local['document']??''),'pix'=>setting('provider_pix')??($local['pix']??'')];
}
function getInvite(string $token): ?array {
    if (!preg_match('/^[a-f0-9]{64}$/D',$token)) return null;
    return query('SELECT * FROM invites WHERE token=?',[$token])->fetch() ?: null;
}
function getContract(string $id): ?array {
    return query('SELECT contracts.*, invites.label FROM contracts JOIN invites USING(id) WHERE id=?',[$id])->fetch() ?: null;
}
function saveReview(string $id, array $client, array $commercial, int $version): void {
    $q=query('UPDATE contracts SET client=?, commercial=?, version=version+1, updated_at=?, generated_at=NULL WHERE id=? AND version=?',[json_encode($client,JSON_UNESCAPED_UNICODE),json_encode($commercial,JSON_UNESCAPED_UNICODE),now(),$id,$version]);
    if ($q->rowCount()!==1) throw new DomainException('Este cadastro foi alterado em outra janela. Recarregue antes de salvar.');
}
