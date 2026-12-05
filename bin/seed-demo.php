<?php
declare(strict_types=1);
/**
 * Dados de DEMONSTRAÇÃO (AD de mentira em MySQL + histórico de 30 dias).
 * Só roda com AD_DRIVER=mock e APP_ENV != production.   php bin/seed-demo.php
 */
require dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Db;
use App\Services\Audit;

if (env('AD_DRIVER') !== 'mock' || env('APP_ENV', 'production') === 'production') {
    fwrite(STDERR, "Recusado: use AD_DRIVER=mock e APP_ENV=development.\n");
    exit(1);
}
mt_srand(42);
foreach (['audit_log', 'mail_queue', 'notify_recipients', 'login_attempts', 'app_cache', 'demo_ad_users'] as $t) {
    Db::exec("TRUNCATE TABLE {$t}");
}

$people = [
    ['Carla', 'Nunes', 'TI', 'Analista de Infraestrutura N2', 'N2'], ['Marcos', 'Teixeira', 'TI', 'Coordenador de Suporte N2', 'N2'],
    ['Rafael', 'Lima', 'TI', 'Analista de Segurança N3', 'N3'], ['Juliana', 'Souza', 'Auditoria', 'Auditora Interna', 'N3'],
    ['Ana', 'Beatriz Ramos', 'Financeiro', 'Analista Financeiro', ''], ['Bruno', 'Carvalho', 'Comercial', 'Executivo de Contas', ''],
    ['Camila', 'Duarte', 'RH', 'Analista de RH', ''], ['Diego', 'Fernandes', 'Logística', 'Supervisor de Logística', ''],
    ['Eduarda', 'Moura', 'Jurídico', 'Advogada', ''], ['Felipe', 'Andrade', 'Comercial', 'Gerente Comercial', ''],
    ['Gabriela', 'Pires', 'Marketing', 'Analista de Marketing', ''], ['Henrique', 'Barros', 'TI', 'Desenvolvedor', ''],
    ['Isabela', 'Ferraz', 'Financeiro', 'Controller', ''], ['João', 'Pedro Alves', 'Operações', 'Operador', ''],
    ['Karina', 'Vasconcelos', 'RH', 'Gerente de RH', ''], ['Leonardo', 'Machado', 'Operações', 'Coordenador de Operações', ''],
    ['Mariana', 'Oliveira', 'Marketing', 'Designer', ''], ['Nathalia', 'Cardoso', 'Jurídico', 'Assistente Jurídico', ''],
    ['Otávio', 'Rezende', 'TI', 'Analista de Suporte', ''], ['Patrícia', 'Gomes', 'Financeiro', 'Assistente Financeiro', ''],
    ['Rodrigo', 'Siqueira', 'Logística', 'Analista de Logística', ''], ['Sabrina', 'Tavares', 'Comercial', 'Representante Comercial', ''],
    ['Thiago', 'Mendes', 'Operações', 'Técnico de Campo', ''], ['Vanessa', 'Lopes', 'Marketing', 'Coordenadora de Marketing', ''],
    ['William', 'Cunha', 'TI', 'Arquiteto de Soluções', ''], ['Yasmin', 'Freitas', 'RH', 'Recrutadora', ''],
    ['Alexandre', 'Rocha', 'Diretoria', 'Diretor Financeiro', ''], ['Beatriz', 'Monteiro', 'Diretoria', 'Diretora de TI', ''],
    ['Caio', 'Azevedo', 'Operações', 'Operador', ''], ['Daniela', 'Prado', 'Financeiro', 'Analista de Contas a Pagar', ''],
    ['Érico', 'Batista', 'Logística', 'Motorista', ''], ['Fernanda', 'Lacerda', 'Comercial', 'Analista Comercial', ''],
    ['Gustavo', 'Neves', 'TI', 'Analista de Redes', ''], ['Helena', 'Xavier', 'Jurídico', 'Gerente Jurídica', ''],
    ['Igor', 'Campos', 'Operações', 'Supervisor', ''], ['Larissa', 'Medeiros', 'RH', 'Analista de Benefícios', ''],
    ['Murilo', 'Coelho', 'Logística', 'Auxiliar', ''], ['Natália', 'Brandão', 'Marketing', 'Social Media', ''],
    ['Paulo', 'Henrique Dias', 'Comercial', 'Vendedor', ''], ['Renata', 'Franco', 'Financeiro', 'Tesoureira', ''],
];
$cities = [['São Paulo', 'SP', '01310-100', 'Av. Paulista, 1000'], ['Campinas', 'SP', '13015-904', 'Rua Barão de Jaguara, 250'], ['Curitiba', 'PR', '80020-090', 'Rua XV de Novembro, 410'],
    ['Belo Horizonte', 'MG', '30130-010', 'Av. Afonso Pena, 1500'], ['Rio de Janeiro', 'RJ', '20040-020', 'Av. Rio Branco, 156'], ['Porto Alegre', 'RS', '90010-150', 'Rua dos Andradas, 1234']];
$strip = static fn(string $s): string => strtolower(preg_replace('/[^A-Za-z0-9]/', '', iconv('UTF-8', 'ASCII//TRANSLIT', $s)) ?: '');

$ins = Db::pdo()->prepare('INSERT INTO demo_ad_users (sam, dn, enabled, attrs, groups_, created, changed, last_logon) VALUES (?,?,?,?,?,?,?,?)');
foreach ($people as $i => [$first, $last, $dept, $title, $lvl]) {
    $lastWord = $strip(explode(' ', $last)[0] === 'Beatriz' ? $last : (explode(' ', $last)[0]));
    $sam = $strip($first) . '.' . $lastWord;
    $sam = substr($sam, 0, 20);
    $c = $cities[$i % count($cities)];
    $attrs = [
        'givenName' => $first, 'sn' => $last, 'displayName' => "$first $last", 'initials' => mb_strtoupper(mb_substr($first, 0, 1) . mb_substr($last, 0, 1)),
        'sAMAccountName' => $sam, 'userPrincipalName' => "$sam@empresa.local", 'mail' => "$sam@empresa.com.br",
        'telephoneNumber' => '(11) 3' . mt_rand(100, 999) . '-' . mt_rand(1000, 9999), 'mobile' => '(11) 9' . mt_rand(1000, 9999) . '-' . mt_rand(1000, 9999),
        'title' => $title, 'department' => $dept, 'company' => 'Empresa S.A.', 'physicalDeliveryOfficeName' => 'Matriz — ' . $c[0],
        'employeeID' => (string) (10000 + $i * 7), 'description' => '', 'streetAddress' => $c[3], 'l' => $c[0], 'st' => $c[1], 'postalCode' => $c[2],
    ];
    // lacunas realistas de cadastro (para o indicador de qualidade do painel)
    foreach (['mail' => [13, 6], 'title' => [9, 4], 'department' => [19, 7], 'telephoneNumber' => [5, 2], 'mobile' => [4, 1], 'physicalDeliveryOfficeName' => [11, 3]] as $k => [$mod, $rem]) {
        if ($i % $mod === $rem) { $attrs[$k] = ''; }
    }
    $groups = array_values(array_filter([$lvl ? 'AlterarAD-' . $lvl : null, 'Domain Users', "GRP-$dept"]));
    $created = date('Y-m-d H:i:s', strtotime('-' . mt_rand(200, 1500) . ' days'));
    $ins->execute([$sam, "CN=$first $last,OU=Usuarios,DC=empresa,DC=local", $i % 17 === 16 ? 0 : 1, json_encode($attrs, JSON_UNESCAPED_UNICODE),
        json_encode($groups), $created, date('Y-m-d H:i:s', strtotime('-' . mt_rand(1, 40) . ' days')), date('Y-m-d H:i:s', strtotime('-' . mt_rand(0, 10) . ' days'))]);
}

// conta protegida (PROTECTED_USERS): N2 não edita, N3 edita
$adm = ['givenName' => 'Administrador', 'sn' => 'do Domínio', 'displayName' => 'Administrador do Domínio', 'initials' => '', 'sAMAccountName' => 'administrator', 'userPrincipalName' => 'administrator@empresa.local',
    'mail' => 'admin@empresa.com.br', 'title' => 'Conta administrativa', 'department' => 'TI', 'company' => 'Empresa S.A.'];
$ins->execute(['administrator', 'CN=Administrator,CN=Users,DC=empresa,DC=local', 1, json_encode($adm, JSON_UNESCAPED_UNICODE), json_encode(['Domain Admins']), date('Y-m-d H:i:s', strtotime('-1800 days')), date('Y-m-d H:i:s', strtotime('-90 days')), null]);

$rec = [['Segurança da Informação', 'seginfo@empresa.com.br', 0], ['Gestão de TI', 'gestao-ti@empresa.com.br', 0], ['Auditoria Interna', 'auditoria@empresa.com.br', 1], ['Diretoria de TI', 'beatriz.monteiro@empresa.com.br', 1]];
foreach ($rec as [$n, $e, $h]) {
    Db::exec('INSERT INTO notify_recipients (name, email, hidden, active, created_by, created_at) VALUES (?,?,?,1,?,NOW())', [$n, $e, $h, 'carla.nunes']);
}

// ---- 30 dias de histórico ----
$ops = [['carla.nunes', 'Carla Nunes', 'N2', 0.5], ['marcos.teixeira', 'Marcos Teixeira', 'N2', 0.35], ['rafael.lima', 'Rafael Lima', 'N3', 0.15]];
$ips = ['10.20.4.31', '10.20.4.57', '10.20.8.12'];
$reasons = ['Atualização cadastral solicitada pelo RH.', 'Mudança de cargo conforme promoção.', 'Correção de grafia do nome.', 'Transferência de departamento (chamado de movimentação).',
    'Novo telefone corporativo informado pelo usuário.', 'Mudança de endereço comunicada ao RH.', 'Padronização do e-mail corporativo.', 'Alteração de sobrenome após casamento.'];
$pools = [
    'title' => ['Analista Sênior', 'Coordenador', 'Gerente', 'Especialista', 'Assistente'], 'department' => ['TI', 'Financeiro', 'Comercial', 'RH', 'Operações', 'Logística'],
    'telephoneNumber' => null, 'mobile' => null, 'physicalDeliveryOfficeName' => ['Matriz — São Paulo', 'Filial — Curitiba', 'Filial — Campinas', 'Home office'],
    'streetAddress' => ['Rua das Flores, 120', 'Av. Brasil, 900', 'Rua Sete de Setembro, 45'], 'mail' => null, 'displayName' => null, 'sn' => null, 'l' => ['São Paulo', 'Campinas', 'Curitiba'],
];
$weights = ['title' => 5, 'department' => 4, 'telephoneNumber' => 6, 'mobile' => 5, 'physicalDeliveryOfficeName' => 3, 'streetAddress' => 3, 'mail' => 2, 'displayName' => 2, 'sn' => 1, 'l' => 2];
$bag = [];
foreach ($weights as $k => $w) { $bag = array_merge($bag, array_fill(0, $w, $k)); }
$sams = array_column(Db::all('SELECT sam FROM demo_ad_users WHERE sam NOT IN ("carla.nunes","marcos.teixeira","rafael.lima")'), 'sam');

$mailIns = Db::pdo()->prepare("INSERT INTO mail_queue (change_id, event, to_addrs, bcc_addrs, subject, body_html, body_text, status, attempts, created_at, sent_at) VALUES (?,?,?,?,?,?,?,'sent',1,?,?)");
for ($d = 209; $d >= 0; $d--) {
    $day = strtotime("-{$d} day");
    $weekend = in_array((int) date('w', $day), [0, 6], true);
    $n = $weekend ? (mt_rand(0, 9) < 2 ? 1 : 0) : mt_rand(1, 6) + ($d % 9 === 0 ? 3 : 0);
    if ($d === 0 && $n < 3) { $n = 3; }
    $events = [];
    for ($i = 0; $i < $n; $i++) {
        $hour = $d === 0 ? mt_rand(7, 10) : ($weekend ? mt_rand(9, 15) : [9, 9, 10, 10, 11, 11, 14, 14, 15, 15, 16, 17, 8, 13, 18][mt_rand(0, 14)]);
        $events[] = mktime($hour, mt_rand(0, 59), mt_rand(0, 59), (int) date('n', $day), (int) date('j', $day), (int) date('Y', $day));
    }
    sort($events);
    foreach ($events as $ts) {
        $roll = mt_rand(0, 99); $op = $ops[$roll < 50 ? 0 : ($roll < 85 ? 1 : 2)];
        $sam = $sams[mt_rand(0, count($sams) - 1)];
        $u = Db::one('SELECT dn, attrs FROM demo_ad_users WHERE sam = ?', [$sam]);
        $attrs = json_decode($u['attrs'], true);
        $common = ['actor_sam' => $op[0], 'actor_name' => $op[1], 'actor_level' => $op[2], 'ip' => $ips[mt_rand(0, 2)], 'user_agent' => 'Mozilla/5.0', 'created_at' => date('Y-m-d H:i:s', $ts - 40)];
        Audit::log($common + ['action' => 'login.ok', 'detail' => 'Entrou como ' . $op[2] . '.']);
        $cid = Audit::newChangeId();
        $ctx = $common + ['created_at' => date('Y-m-d H:i:s', $ts), 'change_id' => $cid, 'target_sam' => $sam, 'target_dn' => $u['dn'], 'reason' => $reasons[mt_rand(0, count($reasons) - 1)], 'ticket' => mt_rand(0, 2) ? 'CH-' . mt_rand(20000, 24999) : null];
        if (mt_rand(0, 99) < 6) {
            Audit::log($ctx + ['action' => 'usuario.falha', 'result' => 'erro', 'detail' => 'O AD recusou a alteração: Insufficient access (código 50)']);
            continue;
        }
        $changes = [];
        foreach (array_unique([$bag[mt_rand(0, count($bag) - 1)], $bag[mt_rand(0, count($bag) - 1)]]) as $j => $k) {
            if ($j === 1 && mt_rand(0, 1)) { break; }
            $new = match ($k) {
                'telephoneNumber', 'mobile' => '(11) ' . ($k === 'mobile' ? '9' : '3') . mt_rand(1000, 9999) . '-' . mt_rand(1000, 9999),
                'mail' => $strip($attrs['givenName']) . '.' . $strip(explode(' ', $attrs['sn'])[0]) . mt_rand(1, 9) . '@empresa.com.br',
                'displayName' => $attrs['givenName'] . ' ' . $attrs['sn'] . ' Jr.', 'sn' => $attrs['sn'] . ' Silva',
                default => $pools[$k][mt_rand(0, count($pools[$k]) - 1)],
            };
            if ($new === ($attrs[$k] ?? '')) { continue; }
            $changes[] = ['attr' => $k, 'old' => (string) ($attrs[$k] ?? ''), 'new' => $new];
        }
        foreach ($changes as $c) {
            Audit::log($ctx + ['action' => 'usuario.alterado', 'attribute' => $c['attr'], 'old_value' => $c['old'], 'new_value' => $c['new']]);
        }
        if ($changes) {
            $when = date('Y-m-d H:i:s', $ts);
            $mailIns->execute([$cid, 'usuario.alterado', json_encode(['seginfo@empresa.com.br', 'gestao-ti@empresa.com.br']), json_encode(['auditoria@empresa.com.br', 'beatriz.monteiro@empresa.com.br']),
                "[AlterarAD] Usuário alterado: $sam", '<p>(demonstração)</p>', 'demonstração', $when, $when]);
        }
    }
    // ruído de segurança
    if (mt_rand(0, 99) < 35) {
        $ts = mktime(mt_rand(7, 20), mt_rand(0, 59), 0, (int) date('n', $day), (int) date('j', $day), (int) date('Y', $day));
        Audit::log(['action' => 'login.falha', 'result' => 'erro', 'actor_sam' => ['jose.silva', 'administrator', 'bruno.carvalho'][mt_rand(0, 2)], 'ip' => '10.30.1.' . mt_rand(2, 200), 'detail' => 'Usuário ou senha inválidos no AD.', 'created_at' => date('Y-m-d H:i:s', $ts)]);
    }
    if (mt_rand(0, 99) < 12) {
        $ts = mktime(mt_rand(8, 18), mt_rand(0, 59), 0, (int) date('n', $day), (int) date('j', $day), (int) date('Y', $day));
        Audit::log(['action' => 'acesso.negado', 'result' => 'negado', 'actor_sam' => 'otavio.rezende', 'actor_name' => 'Otávio Rezende', 'ip' => '10.20.9.14', 'detail' => 'Autenticou no AD mas não pertence aos grupos N2/N3.', 'created_at' => date('Y-m-d H:i:s', $ts)]);
    }
}
echo "Demo pronta: " . count($people) . " usuários, " . Db::val('SELECT COUNT(*) FROM audit_log') . " registros de auditoria.\n";
echo "Entre com carla.nunes (N2, altera) ou rafael.lima (N3, acesso total) e a senha de DEMO_PASSWORD.\n";
