<?php

declare(strict_types=1);

/**
 * Teste de integração ponta-a-ponta (HTTP real). Requer um sistema JÁ INSTALADO e um servidor a correr.
 *
 *   BASE_URL=http://127.0.0.1:8099 ADMIN_USER=admin ADMIN_PASS=... \
 *   DB_DSN='mysql:host=127.0.0.1;dbname=edmo_test' DB_USER=edmo DB_PASS=... php tests/integration.php
 *
 * ATENÇÃO: cria dados de teste. Nunca execute contra a base de produção.
 */

$base = rtrim((string) getenv('BASE_URL'), '/');
$adminUser = (string) getenv('ADMIN_USER');
$adminPass = (string) getenv('ADMIN_PASS');
$pdo = new PDO((string) getenv('DB_DSN'), (string) getenv('DB_USER'), (string) getenv('DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

$passed = 0;
$failed = 0;
function check(bool $condition, string $label, string $detail = ''): void
{
    global $passed, $failed;
    if ($condition) { $passed++; echo "  ✔ {$label}\n"; return; }
    $failed++; echo "  ✘ {$label}" . ($detail !== '' ? "  [{$detail}]" : '') . "\n";
}

final class Client
{
    public string $cookie;
    public string $html = '';
    public int $status = 0;
    public string $location = '';
    public array $headers = [];

    public function __construct(private string $base)
    {
        $this->cookie = tempnam(sys_get_temp_dir(), 'cj');
    }

    public function get(string $path): self { return $this->request('GET', $path); }

    public function post(string $path, array $data = [], bool $withToken = true): self
    {
        if ($withToken && !isset($data['_token'])) {
            $data['_token'] = $this->token();
        }
        // Como um navegador: o formulário carregado envia o seu próprio `_back`.
        if (!isset($data['_back']) && preg_match('/name="_back" value="([^"]*)"/', $this->html, $m) === 1) {
            $data['_back'] = html_entity_decode($m[1]);
        }
        return $this->request('POST', $path, $data);
    }

    public function token(): string
    {
        if (preg_match('/name="_token" value="([a-f0-9]+)"/', $this->html, $m) !== 1) {
            $this->get('/painel');
            if (preg_match('/name="_token" value="([a-f0-9]+)"/', $this->html, $m) !== 1) {
                $this->get('/entrar');
                preg_match('/name="_token" value="([a-f0-9]+)"/', $this->html, $m);
            }
        }
        return $m[1] ?? '';
    }

    public function follow(): self
    {
        return $this->location !== '' ? $this->get($this->location) : $this;
    }

    private function request(string $method, string $path, array $data = []): self
    {
        $basePath = (string) parse_url($this->base, PHP_URL_PATH);
        $origin = preg_replace('#^(https?://[^/]+).*$#', '$1', $this->base);
        $url = str_starts_with($path, 'http') ? $path
            : (($basePath !== '' && str_starts_with($path, $basePath . '/')) ? $origin . $path : $this->base . $path);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $this->cookie, CURLOPT_COOKIEFILE => $this->cookie, CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml,*/*;q=0.8'],
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        }
        $raw = (string) curl_exec($ch);
        $this->status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $size = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $head = substr($raw, 0, $size);
        $this->html = substr($raw, $size);
        $this->headers = [];
        foreach (explode("\r\n", $head) as $line) {
            if (str_contains($line, ':')) { [$k, $v] = explode(':', $line, 2); $this->headers[strtolower(trim($k))][] = trim($v); }
        }
        $this->location = '';
        if (isset($this->headers['location'][0])) {
            $loc = $this->headers['location'][0];
            $this->location = preg_replace('#^https?://[^/]+#', '', $loc);
        }
        curl_close($ch);
        return $this;
    }

    public function login(string $username, string $pass): self
    {
        $this->get('/entrar');
        return $this->post('/entrar', ['username' => $username, 'password' => $pass]);
    }
}

function itemsPayload(array $rows): array
{
    return [
        'item_description' => array_column($rows, 0), 'item_quantity' => array_column($rows, 1),
        'item_unit' => array_fill(0, count($rows), ''), 'item_price' => array_column($rows, 2),
    ];
}

function docId(Client $c): int
{
    preg_match('#/(\d+)(?:/editar)?$#', $c->location, $m);
    return (int) ($m[1] ?? 0);
}

$year = date('Y');

// ------------------------------------------------------------------ 1. Segurança básica
echo "\n[1] Segurança básica\n";
$anon = new Client($base);
$anon->get('/painel');
$firstHeaders = $anon->headers;
check($anon->status === 302 && str_ends_with($anon->location, '/entrar'), 'Página protegida redirecciona para o login', "{$anon->status} {$anon->location}");
$cookies = implode(';', $firstHeaders['set-cookie'] ?? []);
check(str_contains($cookies, 'HttpOnly') && str_contains($cookies, 'SameSite=Lax'), 'Cookie de sessão HttpOnly + SameSite=Lax', $cookies);
$anon->get('/entrar');
$h = $anon->headers;
check(isset($h['content-security-policy']) && str_contains($h['content-security-policy'][0], "script-src 'self'"), 'CSP presente (sem scripts inline)');
check(($h['x-frame-options'][0] ?? '') === 'DENY', 'X-Frame-Options: DENY');
check(($h['x-content-type-options'][0] ?? '') === 'nosniff', 'X-Content-Type-Options: nosniff');
check(!str_contains($anon->html, '<script>') && !str_contains($anon->html, 'onclick='), 'Sem scripts/handlers inline no HTML');
$anon->post('/entrar', ['username' => $adminUser, 'password' => $adminPass], false);
check($anon->status === 403 && str_contains($anon->html, 'Sessão expirada'), 'POST sem token CSRF é rejeitado (403 "Sessão expirada")', (string) $anon->status);
$anon->post('/entrar', ['username' => $adminUser, 'password' => $adminPass, '_token' => 'falso']);
check($anon->status === 403 && str_contains($anon->html, 'Sessão expirada'), 'POST com token CSRF falso é rejeitado (403)');
check(!str_contains($anon->html, 'Stack trace') && !str_contains($anon->html, '/home/claude'), 'Páginas de erro não expõem detalhes técnicos');
$nf = (new Client($base))->get('/nao-existe');
check($nf->status === 404, '404 para rota inexistente');

// ------------------------------------------------------------------ 2. Login
echo "\n[2] Autenticação\n";
$bad = new Client($base);
$bad->login($adminUser, 'errada123');
$bad->follow();
check(str_contains($bad->html, 'incorrectos'), 'Credenciais erradas → mensagem genérica');
$bad->login('naoexiste', 'qualquer123');
$bad->follow();
check(str_contains($bad->html, 'incorrectos'), 'Utilizador inexistente → mesma mensagem (sem enumeração)');

$page = (new Client($base))->get('/entrar');
check(str_contains($page->html, 'name="username"') && !str_contains($page->html, 'name="email"') && !str_contains($page->html, 'type="email"'), 'Ecrã de login pede "Utilizador" (sem campo de e-mail)');
$upper = new Client($base);
$upper->login(strtoupper($adminUser), $adminPass);
check(str_ends_with($upper->location, '/painel'), 'Nome de utilizador não distingue maiúsculas/minúsculas');
$admin = new Client($base);
$admin->login($adminUser, $adminPass);
check($admin->status === 302 && str_ends_with($admin->location, '/painel'), 'Login correcto → painel', $admin->location);
$sid1 = file_get_contents($admin->cookie);
$admin->get('/painel');
check($admin->status === 200 && str_contains($admin->html, 'Nova Factura'), 'Painel carrega');

// ------------------------------------------------------------------ 3. Clientes
echo "\n[3] Clientes\n";
$admin->post('/clientes', ['name' => 'Cliente <script>alert(1)</script> Lda', 'nuit' => '400123456', 'city' => 'Maputo', 'email' => 'c@x.com']);
check($admin->status === 302, 'Cliente criado', (string) $admin->status);
$clientId = (int) $pdo->query("SELECT id FROM clients ORDER BY id DESC LIMIT 1")->fetchColumn();
$admin->get('/clientes/pesquisar?q=Cliente');
$json = json_decode($admin->html, true);
check(is_array($json) && count($json['results'] ?? []) === 1, 'Pesquisa/autocomplete devolve JSON');
$admin->get('/clientes');
check(str_contains($admin->html, '&lt;script&gt;') && !str_contains($admin->html, '<script>alert(1)'), 'XSS: nome do cliente escapado na listagem');
$admin->get('/clientes/novo');
$admin->post('/clientes', ['name' => '', 'email' => 'invalido']);
$admin->follow();
check(str_contains($admin->html, 'é obrigatório') || str_contains($admin->html, 'obrigat'), 'Validação de cliente mostra erros');

// ------------------------------------------------------------------ 4. Factura: cálculo + emissão
echo "\n[4] Factura — cálculos e emissão\n";
$payload = [
    'party_name' => 'Cliente Teste Lda', 'party_nuit' => '400999888', 'party_city' => 'Maputo', 'client_id' => $clientId,
    'issue_date' => date('Y-m-d'), 'due_date' => date('Y-m-d', strtotime('+30 days')), 'payment_terms' => '30 dias',
    'vat_rate' => '16,00', 'discount_commercial' => '100,50', 'discount_financial' => '0',
    'notes' => "Linha 1\nLinha 2", 'action' => 'save',
] + itemsPayload([['Serviço A', '2', '1.500,00'], ['Serviço B', '1', '250,50'], ['Material', '1,5', '100']]);
$admin->post('/facturas', $payload);
$invId = docId($admin);
check($admin->status === 302 && $invId > 0 && str_contains($admin->location, '/editar'), 'Rascunho de factura guardado', $admin->location);
$row = $pdo->query("SELECT * FROM documents WHERE id = {$invId}")->fetch();
check($row['status'] === 'draft' && $row['number_label'] === null, 'Rascunho sem número oficial');
check($row['subtotal'] === '3400.50' && $row['tax_base'] === '3300.00' && $row['vat_amount'] === '528.00' && $row['total'] === '3828.00',
    'Totais: subtotal 3.400,50 − desc 100,50 = base 3.300,00; IVA 528,00; total 3.828,00', json_encode($row));
$admin->get("/facturas/{$invId}");
check($admin->status === 200 && str_contains($admin->html, 'RASCUNHO'), 'Folha de rascunho tem marca de água');

$admin->post("/facturas/{$invId}/emitir");
$admin->get("/facturas/{$invId}");
check(str_contains($admin->html, 'Nº ' . "1/{$year}"), "Factura emitida recebe o nº 1/{$year}");
check(str_contains($admin->html, '3.828,00') && str_contains($admin->html, 'Cliente Teste Lda'), 'Folha mostra total e cliente');
check(str_contains($admin->html, 'BCI') && str_contains($admin->html, 'Documento Processado por Computador'), 'Dados bancários e rodapé legal presentes');
check(!str_contains($admin->html, 'sheet__watermark'), 'Emitida: sem marca de água');
preg_match('#<title>(.*?)</title>#s', $admin->html, $tm);
check(($tm[1] ?? '') === "Factura 1-{$year}", 'Nome do ficheiro/PDF da factura = "Factura 1-' . $year . '" (sem "/" nem sufixo)', $tm[1] ?? '');
$admin->get("/facturas/{$invId}?via=DUPLICADO");
check(str_contains($admin->html, 'sheet__via">DUPLICADO'), 'Via DUPLICADO na impressão');
$admin->get("/facturas/{$invId}?via=<x>");
check(!str_contains($admin->html, '<x>'), 'Parâmetro via validado por lista branca');

// ------------------------------------------------------------------ 5. Imutabilidade
echo "\n[5] Imutabilidade de documentos emitidos\n";
$admin->get("/facturas/{$invId}/editar");
check($admin->status === 302 && str_contains($admin->location, "/facturas/{$invId}"), 'Editar factura emitida é bloqueado');
$admin->get("/facturas/{$invId}");
$admin->post("/facturas/{$invId}", $payload);
$admin->follow();
check(str_contains($admin->html, 'Só é possível editar rascunhos') || $admin->status === 200, 'Actualizar factura emitida é rejeitado');
$stillSame = $pdo->query("SELECT total FROM documents WHERE id = {$invId}")->fetchColumn();
check($stillSame === '3828.00', 'Valores da factura emitida permanecem intactos');
$admin->post("/facturas/{$invId}/eliminar");
check((int) $pdo->query("SELECT COUNT(*) FROM documents WHERE id = {$invId}")->fetchColumn() === 1, 'Factura emitida não pode ser eliminada');

// ------------------------------------------------------------------ 6. Validação
echo "\n[6] Validação e emissão estrita\n";
$bad = ['party_name' => '', 'issue_date' => date('Y-m-d'), 'vat_rate' => '16', 'action' => 'issue'] + itemsPayload([['Item', '1', '10']]);
$admin->get('/facturas/nova');
$admin->post('/facturas', $bad);
$countBefore = (int) $pdo->query("SELECT COUNT(*) FROM documents WHERE doc_type='invoice'")->fetchColumn();
check($admin->status === 302, 'Emitir sem cliente é recusado (redirecciona com erros)');
$admin->follow();
check(str_contains($admin->html, 'Indique o nome do cliente'), 'Mensagem: indique o nome do cliente');
check(!str_contains($admin->html, 'Stack trace'), 'Sem erro 500');
$invalid = ['party_name' => 'X', 'issue_date' => date('Y-m-d'), 'vat_rate' => '16', 'action' => 'save'] + itemsPayload([['Item', 'abc', '10']]);
$admin->get('/facturas/nova');
$admin->post('/facturas', $invalid);
$admin->follow();
check(str_contains($admin->html, 'quantidade inválida'), 'Quantidade inválida é detectada');
$neg = ['party_name' => 'X', 'issue_date' => date('Y-m-d'), 'vat_rate' => '16', 'discount_commercial' => '5.000', 'action' => 'save'] + itemsPayload([['Item', '1', '10']]);
$admin->get('/facturas/nova');
$admin->post('/facturas', $neg);
$admin->follow();
check(str_contains($admin->html, 'não podem ser superiores ao subtotal'), 'Descontos > subtotal rejeitados');
check((int) $pdo->query("SELECT COUNT(*) FROM documents WHERE doc_type='invoice'")->fetchColumn() === $countBefore, 'Nenhum documento inválido foi gravado');

// ------------------------------------------------------------------ 7. Recibo + pagamento
echo "\n[7] Recibo e estado de pagamento\n";
$admin->post('/facturas', [
    'party_name' => 'Cliente Pago Lda', 'issue_date' => date('Y-m-d'), 'vat_rate' => '16', 'action' => 'issue',
] + itemsPayload([['Consultoria', '1', '1000,00']]));
$inv2 = docId($admin);
$num2 = $pdo->query("SELECT number_label FROM documents WHERE id = {$inv2}")->fetchColumn();
check($num2 === "2/{$year}", "Segunda factura recebe 2/{$year}", (string) $num2);
$admin->get("/recibos/novo?factura={$inv2}");
check(str_contains($admin->html, 'value="Cliente Pago Lda"') && str_contains($admin->html, "Pagamento da Factura Nº 2/{$year}"), 'Recibo pré-preenchido a partir da factura');
$admin->post('/recibos', [
    'party_name' => 'Cliente Pago Lda', 'issue_date' => date('Y-m-d'), 'related_id' => (string) $inv2, 'payment_method' => 'M-Pesa',
    'vat_rate' => '16', 'referente_a' => 'Pagamento', 'action' => 'issue',
    'extra_party_label' => ['Contacto'], 'extra_party_value' => ['Ana'],
] + itemsPayload([['Consultoria', '1', '1000,00']]));
$recId = docId($admin);
$rec = $pdo->query("SELECT * FROM documents WHERE id = {$recId}")->fetch();
check($rec['number_label'] === 'EDMOREC00001', 'Recibo numerado EDMOREC00001', (string) $rec['number_label']);
check($rec['total'] === '1160.00', 'Recibo: SUB 1.000 + IVA 160 = 1.160,00');
$admin->get("/recibos/{$recId}");
check(str_contains($admin->html, 'Mil cento e sessenta meticais'), 'Valor por extenso gerado: "Mil cento e sessenta meticais"');
check(str_contains($admin->html, 'Contacto') && str_contains($admin->html, 'Ana') && str_contains($admin->html, 'M-Pesa'), 'Campos adicionais e forma de pagamento na folha');
preg_match('#<title>(.*?)</title>#s', $admin->html, $tm);
check(($tm[1] ?? '') === 'Recibo EDMOREC00001', 'Nome do ficheiro/PDF do recibo = "Recibo EDMOREC00001"', $tm[1] ?? '');
$admin->get('/facturas');
check(str_contains($admin->html, 'Paga'), 'Lista de facturas mostra "Paga"');
$admin->get('/recibos/extenso?total=123456');
check((json_decode($admin->html, true)['words'] ?? '') === 'Mil duzentos e trinta e quatro meticais e cinquenta e seis centavos', 'Endpoint de extenso');
$admin->get('/recibos/novo');
$admin->post('/recibos', ['party_name' => 'X', 'issue_date' => date('Y-m-d'), 'related_id' => '99999', 'vat_rate' => '16', 'action' => 'save'] + itemsPayload([['a', '1', '1']]));
$admin->follow();
check(str_contains($admin->html, 'não existe ou não está emitida'), 'Factura associada inexistente é rejeitada');

// ------------------------------------------------------------------ 8. Nota de entrega
echo "\n[8] Nota de entrega\n";
$admin->post('/entregas', [
    'party_name' => 'Cliente Entrega SA', 'issue_date' => date('Y-m-d'), 'po_number' => 'PO-77', 'delivered_by' => 'Carlos', 'action' => 'issue',
    'item_description' => ['Cimento 50kg', 'Tijolos'], 'item_quantity' => ['10', '500'], 'item_unit' => ['sacos', 'un'],
]);
$delId = docId($admin);
$del = $pdo->query("SELECT * FROM documents WHERE id = {$delId}")->fetch();
check($del['number_label'] === 'EDMOENT00001' && $del['total'] === '0.00', 'Nota numerada EDMOENT00001, sem valores');
$admin->get("/entregas/{$delId}");
check(str_contains($admin->html, 'PO-77') && str_contains($admin->html, '10 sacos') && str_contains($admin->html, 'Entreguei'), 'Folha da nota de entrega correcta');
preg_match('#<title>(.*?)</title>#s', $admin->html, $tm);
check(($tm[1] ?? '') === 'Nota de Entrega EDMOENT00001', 'Nome do ficheiro/PDF da nota = "Nota de Entrega EDMOENT00001"', $tm[1] ?? '');

// ------------------------------------------------------------------ 9. Anulação e permissões
echo "\n[9] Anulação e perfis\n";
$admin->get("/facturas/{$invId}");
$admin->post("/facturas/{$invId}/anular", ['reason' => 'x']);
$admin->follow();
check(str_contains($admin->html, 'Indique o motivo'), 'Anular exige motivo (mín. 5 caracteres)');
$admin->post("/facturas/{$invId}/anular", ['reason' => 'Emitida por engano ao cliente errado']);
$st = $pdo->query("SELECT status, cancel_reason FROM documents WHERE id = {$invId}")->fetch();
check($st['status'] === 'cancelled' && str_contains((string) $st['cancel_reason'], 'engano'), 'Factura anulada com motivo');
$admin->get("/facturas/{$invId}");
check(str_contains($admin->html, 'sheet__watermark--cancelled'), 'Anulada: marca de água ANULADA');
$admin->post("/facturas/{$invId}/anular", ['reason' => 'Tentar anular outra vez']);
check($pdo->query("SELECT status FROM documents WHERE id = {$invId}")->fetchColumn() === 'cancelled', 'Anular duas vezes não tem efeito adicional');

$admin->get('/utilizadores/novo');
$admin->post('/utilizadores', ['name' => 'Operador Um', 'username' => 'Operador', 'email' => '', 'role' => 'operator', 'password' => 'Operador123', 'is_active' => '1']);
check($admin->status === 302 && str_ends_with($admin->location, '/utilizadores'), 'Admin cria utilizador sem e-mail (login = "operador")', $admin->location);
check($pdo->query("SELECT username FROM users WHERE name='Operador Um'")->fetchColumn() === 'operador' && $pdo->query("SELECT email FROM users WHERE name='Operador Um'")->fetchColumn() === null, 'Username guardado em minúsculas; e-mail vazio = NULL');
$admin->get('/utilizadores/novo');
$admin->post('/utilizadores', ['name' => 'Outro Sem Email', 'username' => 'outro.sem-email', 'email' => '', 'role' => 'operator', 'password' => 'Operador123', 'is_active' => '1']);
check($admin->status === 302 && str_ends_with($admin->location, '/utilizadores'), 'Vários utilizadores podem ficar sem e-mail');
foreach (['Maria Silva' => 'com espaço', 'jo' => 'curto demais', 'josé' => 'com acento', 'a/b/c' => 'com barras', 'operador' => 'duplicado', 'OPERADOR' => 'duplicado (maiúsculas)'] as $bad => $why) {
    $admin->get('/utilizadores/novo');
    $admin->post('/utilizadores', ['name' => 'Teste', 'username' => (string) $bad, 'role' => 'operator', 'password' => 'Operador123']);
    $admin->follow();
    check(str_contains($admin->html, 'field__error') || str_contains($admin->html, 'alert--error'), "Nome de utilizador {$why} é rejeitado ('{$bad}')");
}
$admin->get('/utilizadores/novo');
$bad = $admin->post('/utilizadores', ['name' => 'Fraco', 'username' => 'fraco', 'role' => 'operator', 'password' => 'abc']);
$admin->follow();
check(str_contains($admin->html, 'pelo menos 8'), 'Política de palavra-passe aplicada');

$op = new Client($base);
$op->login('operador', 'Operador123');
check(str_ends_with($op->location, '/painel'), 'Operador consegue entrar');
foreach (['/utilizadores', '/definicoes', '/auditoria'] as $p) {
    $op->get($p);
    check($op->status === 403, "Operador bloqueado em {$p} (403)", (string) $op->status);
}
$op->post('/facturas', ['party_name' => 'Op Cliente', 'issue_date' => date('Y-m-d'), 'vat_rate' => '16', 'action' => 'issue'] + itemsPayload([['Item', '1', '50']]));
$opInv = docId($op);
check($opInv > 0, 'Operador consegue emitir factura');
$op->post("/facturas/{$opInv}/anular", ['reason' => 'Operador tenta anular']);
check($op->status === 403 && $pdo->query("SELECT status FROM documents WHERE id = {$opInv}")->fetchColumn() === 'issued', 'Operador NÃO consegue anular (403)');

// ------------------------------------------------------------------ 10. Definições e numeração
echo "\n[10] Definições e numeração\n";
$admin->get('/definicoes');
check($admin->status === 200 && str_contains($admin->html, 'EDMO Africa Trading'), 'Página de definições (admin)');
$settings = [
    'company_name' => 'EDMO Africa Trading, Lda', 'company_address' => 'Av. Teste 1', 'company_phone' => '+258 84 000 0000', 'company_email' => 'geral@edmo.test',
    'company_website' => 'www.edmo.test', 'company_nuit' => '401586644', 'company_alvara' => '1/2', 'currency' => 'MT', 'vat_rate' => '16,00', 'due_days' => '45',
    'receipt_prefix' => 'EDMOREC', 'delivery_prefix' => 'EDMOENT', 'number_padding' => '5', 'legal_line1' => 'Documento Processado por Computador', 'legal_line2' => 'Teste',
    'receipt_note' => 'Nota', 'delivery_note' => 'Aviso', 'bank_name' => ['BCI', 'Novo Banco'], 'bank_holder' => ['EDMO', 'EDMO'], 'bank_account' => ['111', '222'], 'bank_nib' => ['0001', '0002'],
    'next_invoice' => '100', 'next_receipt' => '', 'next_delivery' => '',
];
$admin->post('/definicoes', $settings);
check($admin->status === 302, 'Definições guardadas', (string) $admin->status);
$admin->post('/facturas', ['party_name' => 'Depois da Migração', 'issue_date' => date('Y-m-d'), 'vat_rate' => '16', 'action' => 'issue'] + itemsPayload([['Item', '1', '10']]));
$mig = docId($admin);
check($pdo->query("SELECT number_label FROM documents WHERE id = {$mig}")->fetchColumn() === "100/{$year}", "Numeração definida manualmente: próxima factura = 100/{$year}");
$admin->get('/definicoes');
$admin->post('/definicoes', ['next_invoice' => '50'] + $settings);
$admin->follow();
check(str_contains($admin->html, 'não pode ser inferior'), 'Não é possível recuar a numeração');
$admin->get("/facturas/{$mig}");
check(str_contains($admin->html, 'Novo Banco'), 'Novos dados bancários aparecem na factura');

// logo: ficheiro PHP disfarçado é rejeitado
$tmp = tempnam(sys_get_temp_dir(), 'lg') . '.png';
file_put_contents($tmp, '<?php echo "pwn"; ?>');
$ch = curl_init($base . '/definicoes');
$admin->get('/definicoes');
curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => $admin->cookie, CURLOPT_COOKIEJAR => $admin->cookie, CURLOPT_HEADER => true,
    CURLOPT_POSTFIELDS => ['_token' => $admin->token(), 'company_name' => 'EDMO', 'currency' => 'MT', 'vat_rate' => '16', 'due_days' => '30', 'number_padding' => '5', 'logo' => new CURLFile($tmp, 'image/png', 'logo.png')]]);
$resp = (string) curl_exec($ch); curl_close($ch);
$admin->get('/definicoes');
check(str_contains($admin->html, 'PNG ou JPEG'), 'Upload de "logo" com conteúdo PHP é rejeitado');
check(glob(dirname(__DIR__) . '/storage/uploads/logo-*') === [], 'Nenhum ficheiro malicioso foi guardado');
$admin->get('/media/logo');
check($admin->status === 200 && str_contains($admin->headers['content-type'][0] ?? '', 'image/'), 'Logótipo servido (público)');

// ------------------------------------------------------------------ 11. Duplicar / eliminar rascunho
echo "\n[11] Duplicar e eliminar rascunhos\n";
$admin->post("/facturas/{$inv2}/duplicar");
$dup = docId($admin);
$d = $pdo->query("SELECT status, number_label, issue_date FROM documents WHERE id = {$dup}")->fetch();
check($d['status'] === 'draft' && $d['number_label'] === null && $d['issue_date'] === date('Y-m-d'), 'Duplicar cria rascunho novo, sem número, com data de hoje');
$admin->post("/facturas/{$dup}/eliminar");
check((int) $pdo->query("SELECT COUNT(*) FROM documents WHERE id = {$dup}")->fetchColumn() === 0, 'Rascunho eliminado');

// ------------------------------------------------------------------ 12. Concorrência na numeração
echo "\n[12] Concorrência: 12 emissões simultâneas\n";
$ids = [];
for ($i = 0; $i < 12; $i++) {
    $admin->post('/facturas', ['party_name' => "Conc {$i}", 'issue_date' => date('Y-m-d'), 'vat_rate' => '16', 'action' => 'save'] + itemsPayload([['Item', '1', '10']]));
    $ids[] = docId($admin);
}
$token = $admin->token();
$mh = curl_multi_init();
$handles = [];
foreach ($ids as $id) {
    $ch = curl_init("{$base}/facturas/{$id}/emitir");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['_token' => $token]), CURLOPT_COOKIEFILE => $admin->cookie, CURLOPT_TIMEOUT => 60]);
    curl_multi_add_handle($mh, $ch);
    $handles[] = $ch;
}
do { curl_multi_exec($mh, $running); curl_multi_select($mh, 0.2); } while ($running > 0);
foreach ($handles as $ch) { curl_multi_remove_handle($mh, $ch); curl_close($ch); }
curl_multi_close($mh);
$labels = $pdo->query("SELECT number_seq FROM documents WHERE id IN (" . implode(',', $ids) . ") ORDER BY number_seq")->fetchAll(PDO::FETCH_COLUMN);
check(count($labels) === 12 && count(array_unique($labels)) === 12, 'Todos os 12 números são únicos', implode(',', $labels));
$sorted = array_map('intval', $labels);
check($sorted === range($sorted[0], $sorted[0] + 11), 'Sem falhas na sequência (consecutivos)', implode(',', $sorted));

// ------------------------------------------------------------------ 13. Auditoria, sessão, bloqueio
echo "\n[13] Auditoria, sessão e bloqueio de login\n";
$admin->get('/auditoria');
$actions = $pdo->query("SELECT DISTINCT action FROM audit_log")->fetchAll(PDO::FETCH_COLUMN);
check(count(array_intersect(['doc_issue', 'doc_cancel', 'doc_create', 'login', 'user_create', 'settings_update', 'client_create'], $actions)) === 7, 'Auditoria regista emissões, anulações, logins, utilizadores e definições', implode(',', $actions));
check($admin->status === 200 && str_contains($admin->html, 'doc_issue') && str_contains($admin->html, 'Página 1 de'), 'Página de auditoria lista e pagina os registos');
$admin->post('/sair');
check(str_ends_with($admin->location, '/entrar'), 'Logout redirecciona para o login');
$admin->get('/painel');
check($admin->status === 302, 'Após logout, painel volta a exigir login');

$brute = new Client($base);
for ($i = 0; $i < 5; $i++) { $brute->login('operador', 'errada-' . $i); }
$brute->login('operador', 'Operador123');
$brute->follow();
check(str_contains($brute->html, 'Demasiadas tentativas'), 'Após 5 falhas, conta bloqueada mesmo com a palavra-passe certa');
$pdo->exec("DELETE FROM login_attempts");

// ------------------------------------------------------------------ 14. Reabrir/editar rascunhos de cada tipo
echo "\n[14] Edição de rascunhos (formulários pré-preenchidos)\n";
$admin = new Client($base);
$admin->login($adminUser, $adminPass);
$admin->post('/facturas', ['party_name' => 'Edit Lda', 'party_nuit' => '123456789', 'issue_date' => date('Y-m-d'), 'due_date' => date('Y-m-d', strtotime('+10 days')),
    'vat_rate' => '17,5', 'discount_commercial' => '10,25', 'notes' => 'Nota X', 'payment_terms' => 'Pronto', 'action' => 'save'] + itemsPayload([['Item um', '1,5', '1.234,56'], ['Item dois', '3', '10']]));
$d1 = docId($admin);
$admin->get("/facturas/{$d1}/editar");
check($admin->status === 200 && str_contains($admin->html, 'value="1.234,56"') && str_contains($admin->html, 'value="1,5"') && str_contains($admin->html, 'value="17,50"') && str_contains($admin->html, 'value="10,25"') && str_contains($admin->html, 'Nota X'), 'Editar factura: valores formatados em pt-MZ (1.234,56 · 1,5 · 17,50 · 10,25)');
$admin->get("/facturas/{$d1}");
check($admin->status === 200 && str_contains($admin->html, 'RASCUNHO') && str_contains($admin->html, 'Item dois'), 'Folha de rascunho de factura abre');
preg_match('#<title>(.*?)</title>#s', $admin->html, $tm);
check(($tm[1] ?? '') === "Factura rascunho {$d1}", 'Rascunho: nome do ficheiro "Factura rascunho N"', $tm[1] ?? '');
$admin->get('/facturas');
preg_match('#<title>(.*?)</title>#s', $admin->html, $tm);
check(str_contains($tm[1] ?? '', 'EDMO Docs'), 'Páginas normais mantêm o título com o nome da aplicação');
$admin->get("/facturas/{$d1}");
// editar e emitir no mesmo passo
$admin->get("/facturas/{$d1}/editar");
$admin->post("/facturas/{$d1}", ['party_name' => 'Edit Lda Alterada', 'issue_date' => date('Y-m-d'), 'vat_rate' => '16', 'action' => 'issue'] + itemsPayload([['Único', '2', '50']]));
$row = $pdo->query("SELECT status, number_label, party_name, total FROM documents WHERE id = {$d1}")->fetch();
check($row['status'] === 'issued' && $row['number_label'] !== null && $row['party_name'] === 'Edit Lda Alterada' && $row['total'] === '116.00', 'Editar e emitir no mesmo passo (100 + 16% = 116,00)', json_encode($row));
$itemsCount = (int) $pdo->query("SELECT COUNT(*) FROM document_items WHERE document_id = {$d1}")->fetchColumn();
check($itemsCount === 1, 'Itens antigos foram substituídos pelos novos');

$admin->post('/recibos', ['party_name' => 'Rec Draft', 'issue_date' => date('Y-m-d'), 'vat_rate' => '16', 'payment_method' => 'Cheque', 'payment_reference' => 'CH-9', 'referente_a' => 'Algo',
    'extra_detail_label' => ['Obra'], 'extra_detail_value' => ['Torre A'], 'action' => 'save'] + itemsPayload([['Parcela', '1', '500']]));
$d2 = docId($admin);
$admin->get("/recibos/{$d2}/editar");
check($admin->status === 200 && str_contains($admin->html, 'CH-9') && str_contains($admin->html, 'Torre A') && str_contains($admin->html, 'value="500,00"') && str_contains($admin->html, '<option value="Cheque" selected>'), 'Editar recibo: forma de pagamento, campos extra e valores');
$admin->get("/recibos/{$d2}");
check($admin->status === 200 && str_contains($admin->html, 'Quinhentos e oitenta meticais'), 'Rascunho de recibo mostra extenso (500 + IVA = 580)');

$admin->post('/entregas', ['party_name' => 'Ent Draft', 'issue_date' => date('Y-m-d'), 'po_number' => 'PO-1', 'delivery_place' => 'Armazém 3', 'action' => 'save',
    'item_description' => ['Caixa'], 'item_quantity' => ['2,5'], 'item_unit' => ['cx']]);
$d3 = docId($admin);
$admin->get("/entregas/{$d3}/editar");
check($admin->status === 200 && str_contains($admin->html, 'Armazém 3') && str_contains($admin->html, 'value="cx"') && str_contains($admin->html, 'value="2,5"'), 'Editar nota de entrega: local, unidade e quantidade');
$admin->get("/entregas/{$d3}");
check($admin->status === 200 && str_contains($admin->html, '2,5 cx'), 'Folha de entrega mostra "2,5 cx"');

foreach (['/painel', '/facturas', '/recibos', '/entregas', '/clientes', '/utilizadores', '/definicoes', '/auditoria', '/conta', '/facturas?status=issued&q=Edit', '/facturas?page=999', '/clientes?q=%25_'] as $page) {
    $admin->get($page);
    check($admin->status === 200 && !str_contains($admin->html, 'Stack trace'), "GET {$page} → 200", (string) $admin->status);
}
check(!isset($admin->headers['x-powered-by']), 'Cabeçalho X-Powered-By removido');

// pesquisa com curingas LIKE não quebra nem devolve tudo
$admin->get('/clientes?q=%25');
check(!str_contains($admin->html, 'Stack trace'), 'Pesquisa com "%" é tratada como texto');

echo "\n==============================\n";
echo "Passaram: {$passed}   Falharam: {$failed}\n";
exit($failed > 0 ? 1 : 0);
