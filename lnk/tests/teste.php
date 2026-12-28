<?php
declare(strict_types=1);

use Lnk\Rede\IpCliente;
use Lnk\Acesso\Navegador as Aparelho;

require __DIR__ . '/../app/bootstrap.php';
$dbNome = $argv[1];
$falhas = $total = 0;

function ok(bool $cond, string $nome): void
{
    global $falhas, $total;
    $total++;
    $falhas += $cond ? 0 : 1;
    echo ($cond ? '  ok    ' : '  FALHA ') . "$nome\n";
}

function sql(string $comando): string
{
    global $dbNome;
    return trim((string) shell_exec('mariadb -N ' . escapeshellarg($dbNome) . ' -e ' . escapeshellarg($comando) . ' 2>&1'));
}

final class Navegador
{
    private array $cookies = [];
    public string $ua = '=teste()';
    public array $extra = [];

    public function __construct(private string $base = 'http://127.0.0.1:8088', public string $xff = '198.51.100.7') {}

    public function pedir(string $caminho, ?array $post = null): array
    {
        $cab = [];
        $c = curl_init($this->base . $caminho);
        curl_setopt_array($c, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ["X-Forwarded-For: {$this->xff}", "User-Agent: {$this->ua}", ...$this->extra],
            CURLOPT_COOKIE         => http_build_query($this->cookies, '', '; '),
            CURLOPT_HEADERFUNCTION => function ($c, $l) use (&$cab) {
                if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $l, $m)) {
                    $this->cookies[$m[1]] = $m[2];
                } elseif (str_contains($l, ':')) {
                    [$k, $v] = explode(':', $l, 2);
                    $cab[strtolower($k)] = trim($v);
                }
                return strlen($l);
            },
        ]);
        if ($post !== null) {
            curl_setopt($c, CURLOPT_POSTFIELDS, isset($post['_json']) ? $post['_json'] : http_build_query($post));
        }
        $corpo = (string) curl_exec($c);
        return ['status' => curl_getinfo($c, CURLINFO_RESPONSE_CODE), 'corpo' => $corpo, 'cab' => $cab];
    }

    /** Envia um formulário com o token CSRF da própria página. */
    public function enviar(string $caminho, array $dados): array
    {
        preg_match('/name="csrf" value="([0-9a-f]+)"/', $this->pedir($caminho)['corpo'], $m);
        return $this->pedir($caminho, $dados + ['csrf' => $m[1] ?? '']);
    }
}

echo "IP real\n";
$p = '10.0.0.0/8, 2001:db8::/32';
ok((new IpCliente('203.0.113.5', '1.2.3.4', $p))->ip === '203.0.113.5', 'ignora X-Forwarded-For de quem não é proxy');
ok((new IpCliente('10.1.1.1', '6.6.6.6, 203.0.113.9, 10.2.2.2', $p))->ip === '203.0.113.9', 'não aceita IP forjado no início da cadeia');
ok((new IpCliente('::ffff:10.1.1.1', '203.0.113.9:5555', $p))->ip === '203.0.113.9', 'IPv4 mapeado e porta');
ok((new IpCliente('2001:db8::1', '2001:DB9::5', $p))->ip === '2001:db9::5', 'IPv6');
ok((new IpCliente('10.1.1.1', 'lixo', $p))->ip === '10.1.1.1', 'cabeçalho inválido');

echo "Usuários\n";
$antigo = 'phpass:' . str_replace('$', '!', password_hash('senha-antiga-123', PASSWORD_BCRYPT, ['cost' => 8]));
$cfgAntigo = tempnam(sys_get_temp_dir(), 'cfg');
file_put_contents($cfgAntigo, "<?php\n\$yourls_user_passwords = [\n  #'x' => 'y',\n  'Admin' => '$antigo' /* c */,\n  'paulo' => 'senha-clara-123'\n];\n\$yourls_reserved_URL = ['aa','bb'];\n");
$saida = (string) shell_exec('php ' . escapeshellarg(__DIR__ . '/../bin/usuario.php') . ' importar ' . escapeshellarg($cfgAntigo));
unlink($cfgAntigo);
ok(substr_count($saida, 'importado') === 2 && str_contains($saida, "'PALAVRAS_RESERVADAS' => 'aa,bb',"), 'importa usuários do config antigo');
ok(!str_contains(sql('SELECT senha_hash FROM lnk_usuario'), 'senha-clara'), 'senha em texto puro é convertida em hash');

$adm = new Navegador();
ok($adm->pedir('/_/painel')['status'] === 303, 'painel exige login');
ok($adm->pedir('/_/login', ['login' => 'Admin', 'senha' => 'senha-antiga-123'])['status'] === 400, 'sem CSRF é recusado');
$r = $adm->enviar('/_/login', ['login' => 'Admin', 'senha' => 'senha-antiga-123']);
ok($r['status'] === 303 && $r['cab']['location'] === '/_/painel', 'login com a senha do sistema antigo');
ok(str_starts_with(sql("SELECT senha_hash FROM lnk_usuario WHERE login='Admin'"), '$2y$'), 'hash antigo convertido no primeiro acesso');

$mau = new Navegador(xff: '203.0.113.66');
for ($i = 0; $i < 5; $i++) {
    $mau->enviar('/_/login', ['login' => 'Admin', 'senha' => 'errada']);
}
ok(str_contains($mau->enviar('/_/login', ['login' => 'Admin', 'senha' => 'senha-antiga-123'])['corpo'], 'Muitas tentativas'), 'trava após 5 senhas erradas do mesmo IP');

echo "Criar URL\n";
$criar = fn (array $d) => $adm->enviar('/', $d + ['url' => 'https://www.exemplo.jus.br/pagina?a=1&b=2', 'keyword' => '', 'titulo' => '', 'valida_ate' => '']);
ok(($criar(['keyword' => 'edital'])['cab']['location'] ?? '') === '/?ok=edital', 'chave personalizada');
ok(str_contains($adm->pedir('/?ok=edital')['corpo'], '<svg'), 'resultado com QR code');
ok(str_contains($criar(['keyword' => 'edital'])['corpo'], 'já existe'), 'chave repetida');
ok(str_contains($criar(['keyword' => 'proibida'])['corpo'], 'reservada'), 'chave reservada');
ok(str_contains($criar(['url' => 'javascript:alert(1)'])['corpo'], 'http://'), 'recusa javascript:');
ok(($criar([])['cab']['location'] ?? '') === '/?ok=rs', 'sequencial continua do next_id atual (1000 → rs)');
ok(sql("SELECT option_value FROM yourls_options WHERE option_name='next_id'") === '1001', 'next_id atualizado');
ok(sql("SELECT ip FROM yourls_url WHERE keyword='edital'") === '198.51.100.7', 'grava o IP de quem criou');

$proximo = sql("SELECT option_value FROM yourls_options WHERE option_name='next_id'");
ok((bool) preg_match('#^/\?ok=[0-9a-z]{18}$#', $criar(['modo' => 'aleatorio'])['cab']['location'] ?? ''), 'opção "gerar aleatório" cria código de 18');
ok(sql("SELECT option_value FROM yourls_options WHERE option_name='next_id'") === $proximo, 'aleatório não gasta o sequencial');
ok(($criar(['modo' => 'digitar', 'keyword' => 'digitado'])['cab']['location'] ?? '') === '/?ok=digitado', 'opção "digitar" usa o código informado');
ok(str_contains($criar(['modo' => 'digitar'])['corpo'], 'Digite o código'), '"digitar" sem código avisa');

echo "Redirecionamento e registro\n";
$v = new Navegador(xff: '6.6.6.6, 203.0.113.9');
$r = $v->pedir('/edital');
ok($r['status'] === 302 && $r['cab']['location'] === 'https://www.exemplo.jus.br/pagina?a=1&b=2', 'redireciona com 302');
ok(sql("SELECT ip_address FROM yourls_log WHERE shorturl='edital'") === '203.0.113.9', 'log com IP real, não o forjado');
ok(sql('SELECT cadeia_proxy FROM lnk_acesso_ip') === '6.6.6.6, 203.0.113.9', 'guarda a cadeia recebida');
ok(sql("SELECT clicks FROM yourls_url WHERE keyword='edital'") === '1', 'conta o acesso');
ok($v->pedir('/nao-existe')['status'] === 404, 'chave inexistente');
ok($v->pedir('/edital+')['cab']['location'] === '/_/url?k=edital', 'chave+ leva às estatísticas');

echo "Bloquear e inativar\n";
$acao = fn (string $k, array $d) => $adm->enviar("/_/url?k=$k", $d);
$encerrar = fn (string $k) => $acao($k, ['acao' => 'encerrar', 'regra' => sql("SELECT MAX(id) FROM lnk_regra WHERE keyword='$k'")]);
$acao('edital', ['acao' => 'bloquear', 'motivo' => '']);
ok($v->pedir('/edital')['status'] === 302, 'bloqueio exige motivo');
$acao('edital', ['acao' => 'bloquear', 'motivo' => 'phishing']);
ok($v->pedir('/edital')['status'] === 403, 'URL bloqueada');
ok(sql("SELECT clicks FROM yourls_url WHERE keyword='edital'") === '2', 'tentativa bloqueada não conta acesso');
ok(sql("SELECT ip FROM lnk_auditoria WHERE acao='acesso_bloqueado'") === '203.0.113.9', 'tentativa vai para a auditoria');
$encerrar('edital');
ok($v->pedir('/edital')['status'] === 302, 'desbloqueada');
$acao('edital', ['acao' => 'inativar', 'de' => '', 'dias' => '', 'motivo' => '']);
ok($v->pedir('/edital')['status'] === 410, 'inativa sem prazo');
$encerrar('edital');
ok($v->pedir('/edital')['status'] === 302, 'reativada');
$acao('edital', ['acao' => 'inativar', 'de' => date('Y-m-d\TH:i', time() + 86400), 'dias' => '', 'motivo' => '']);
ok($v->pedir('/edital')['status'] === 302, 'inativação agendada ainda não vale');
$encerrar('edital');
$acao('edital', ['acao' => 'inativar', 'de' => '', 'dias' => '7', 'motivo' => '']);
ok($v->pedir('/edital')['status'] === 410, 'inativa por 7 dias');
sql("UPDATE lnk_regra SET inicio = NOW() - INTERVAL 10 DAY, fim = NOW() - INTERVAL 3 DAY WHERE keyword='edital' AND encerrado_em IS NULL");
ok($v->pedir('/edital')['status'] === 302, 'volta sozinha quando o prazo acaba');
ok(($criar(['keyword' => 'prazo', 'valida_ate' => date('Y-m-d')])['cab']['location'] ?? '') === '/?ok=prazo' && $v->pedir('/prazo')['status'] === 302, 'criada com validade: vale até o fim do dia');

echo "Painel\n";
foreach (['/_/painel', '/_/urls', '/_/urls?busca=EDITAL&status=&ordem=acessos', '/_/urls?status=bloqueada', '/_/url?k=edital', '/_/acessos', '/_/auditoria', '/_/usuarios', '/_/senha'] as $tela) {
    $r = $adm->pedir($tela);
    ok($r['status'] === 200 && !preg_match('/(Warning|Notice|Deprecated|Fatal error)\b/', $r['corpo']), "abre $tela");
}
ok(str_contains($adm->pedir('/_/urls?busca=EDITAL')['corpo'], '/edital'), 'busca ignora maiúsculas');
$csv = $adm->pedir('/_/acessos.csv?k=edital');
ok(str_contains($csv['corpo'], '203.0.113.9') && str_contains($csv['corpo'], "'=teste()"), 'CSV com IP real e sem fórmula executável');

echo "Perfis\n";
$adm->enviar('/_/usuarios', ['acao' => 'criar', 'login' => 'maria', 'senha' => 'senha-da-maria-1', 'perfil' => 'usuario']);
$maria = new Navegador();
$maria->enviar('/_/login', ['login' => 'maria', 'senha' => 'senha-da-maria-1']);
ok($maria->pedir('/')['status'] === 200 && $maria->pedir('/_/painel')['status'] === 403, 'usuário comum só encurta');
$adm->enviar('/_/usuarios', ['acao' => 'desativar', 'id' => sql("SELECT id FROM lnk_usuario WHERE login='maria'")]);
ok($maria->pedir('/')['status'] === 303, 'desativar derruba a sessão na hora');

echo "Rede permitida\n";
ok((new Navegador('http://127.0.0.1:8089', '203.0.113.9'))->pedir('/_/login')['status'] === 403, 'login bloqueado fora da rede');
ok((new Navegador('http://127.0.0.1:8089', '10.9.9.9'))->pedir('/_/login')['status'] === 200, 'login liberado dentro da rede');
ok((new Navegador('http://127.0.0.1:8089', '203.0.113.9'))->pedir('/edital')['status'] === 302, 'redirecionamento continua público');

echo "Nada é apagado\n";
foreach (['lnk_auditoria', 'lnk_auditoria_topo', 'lnk_acesso_ip', 'lnk_regra', 'lnk_usuario', 'yourls_url', 'yourls_log'] as $t) {
    ok(str_contains(sql("DELETE FROM $t"), 'ERROR 1644'), "banco recusa DELETE em $t, até para o administrador");
}
ok(str_contains(sql("UPDATE lnk_auditoria SET ip='0'"), 'ERROR 1644'), 'auditoria não pode ser alterada');
$app = (string) shell_exec("mariadb -h127.0.0.1 -ulnk_app -psenha-de-teste $dbNome -e 'TRUNCATE lnk_auditoria' 2>&1");
ok(str_contains($app, 'denied'), 'usuário da aplicação não tem TRUNCATE');

echo "Domínios\n";
$r = $criar(['url' => 'https://site-de-fora.com/x', 'keyword' => 'fora']);
ok($r['status'] === 422 && str_contains($r['corpo'], 'name="confirmar"'), 'site de fora pede confirmação');
ok(($criar(['url' => 'https://site-de-fora.com/x', 'keyword' => 'fora', 'confirmar' => '1'])['cab']['location'] ?? '') === '/?ok=fora', 'com confirmação, encurta');
ok(str_contains(sql("SELECT detalhes FROM lnk_auditoria WHERE acao='url_criada' AND keyword='fora'"), 'externo'), 'auditoria marca o site de fora');
foreach (['https://site-de-fora.com\\@exemplo.jus.br/', 'https://exemplo.jus.br@site-de-fora.com/', 'https://site-de-fora.com\\.exemplo.jus.br/'] as $golpe) {
    ok(str_contains($criar(['url' => $golpe, 'keyword' => 'golpe', 'confirmar' => '1'])['corpo'], 'enganoso'), "recusa $golpe");
}
ok(str_contains($criar(['url' => 'https://exemplo.jus.br.golpe.com/', 'keyword' => 'golpe'])['corpo'], 'site de fora'), 'domínio parecido não passa');

echo "Editar destino\n";
$acao('edital', ['acao' => 'editar', 'url' => 'https://exemplo.jus.br/novo']);
ok($v->pedir('/edital')['cab']['location'] === 'https://exemplo.jus.br/novo', 'redireciona para o destino novo');
$d = sql("SELECT detalhes FROM lnk_auditoria WHERE acao='url_editada'");
ok(str_contains($d, 'pagina?a=1&b=2') && str_contains($d, '/novo'), 'destino anterior fica na auditoria');
$acao('edital', ['acao' => 'editar', 'url' => 'https://site-de-fora.com/y']);
ok($v->pedir('/edital')['cab']['location'] === 'https://exemplo.jus.br/novo', 'destino de fora espera confirmação');
ok(str_contains($adm->pedir('/_/url?k=edital')['corpo'], 'name="confirmar"'), 'mostra a confirmação na edição');

echo "Robôs\n";
$antes = sql("SELECT clicks FROM yourls_url WHERE keyword='edital'");
$zap = new Navegador(xff: '203.0.113.200');
foreach (['WhatsApp/2.23.20.0', 'Mozilla/5.0 (compatible; Googlebot/2.1)', 'facebookexternalhit/1.1'] as $zap->ua) {
    $zap->pedir('/edital');
}
ok(sql("SELECT clicks FROM yourls_url WHERE keyword='edital'") === $antes, 'prévia e robô não contam acesso');
ok(sql("SELECT COUNT(*) FROM lnk_acesso_robo WHERE shorturl='edital'") === '3', 'mas ficam registrados');
ok(str_contains($adm->pedir('/_/acessos?tipo=robos')['corpo'], 'Googlebot'), 'aparecem no filtro de robôs');
$zap->ua = 'Mozilla/5.0 (Linux; Android 14; CUBOT P80) Chrome/130 Mobile';
$zap->pedir('/edital');
ok((int) sql("SELECT clicks FROM yourls_url WHERE keyword='edital'") === (int) $antes + 1, 'celular CUBOT não é confundido com robô');

echo "Relatório, meus links e CSV\n";
$r = $adm->pedir('/_/relatorio');
ok($r['status'] === 200 && str_contains($r['corpo'], 'data-imprimir') && !preg_match('/(Warning|Notice|Deprecated|Fatal error)\b/', $r['corpo']), 'relatório de 30 dias');
$r = $adm->pedir('/_/relatorio?de=2024-01-01&ate=' . date('Y-m-d'));
ok($r['status'] === 200 && str_contains($r['corpo'], 'Acessos por mês') && !str_contains($r['corpo'], 'Warning'), 'período longo agrupa por mês');
ok(str_contains($adm->pedir('/_/relatorio.csv')['corpo'], 'edital;'), 'CSV do relatório');
$c = $adm->pedir('/_/auditoria.csv')['corpo'];
ok(str_contains($c, 'url_editada') && str_contains($c, "'=teste()"), 'CSV da auditoria');
$adm->enviar('/_/usuarios', ['acao' => 'criar', 'login' => 'joana', 'senha' => 'senha-da-joana-1', 'perfil' => 'usuario']);
$jo = new Navegador();
$jo->enviar('/_/login', ['login' => 'joana', 'senha' => 'senha-da-joana-1']);
$jo->enviar('/', ['url' => 'https://exemplo.jus.br/da-joana', 'keyword' => 'da-joana', 'titulo' => '', 'valida_ate' => '']);
$meus = $jo->pedir('/_/meus')['corpo'];
ok(str_contains($meus, '/da-joana') && !str_contains($meus, '/edital'), 'usuário vê só os próprios links');
ok($jo->pedir('/_/relatorio')['status'] === 403 && $jo->pedir('/_/tokens')['status'] === 403, 'relatório e API são só de administrador');

echo "Perfil e QR code\n";
$android = 'Mozilla/5.0 (Linux; Android 14; SM-A55) AppleWebKit/537.36 SamsungBrowser/27.0 Chrome/130 Mobile Safari/537.36';
ok(Aparelho::aparelho($android) === 'Celular' && Aparelho::navegador($android) === 'Samsung' && Aparelho::sistema($android) === 'Android', 'reconhece celular Android');
$ipad = 'Mozilla/5.0 (iPad; CPU OS 18_0 like Mac OS X) AppleWebKit/605.1.15 CriOS/130.0 Mobile/15E148 Safari/604.1';
ok(Aparelho::aparelho($ipad) === 'Tablet' && Aparelho::navegador($ipad) === 'Chrome' && Aparelho::sistema($ipad) === 'iOS', 'reconhece iPad');
ok(Aparelho::navegador('Mozilla/5.0 (Windows NT 10.0) Chrome/142.0 Safari/537.36 Edg/142.0') === 'Edge', 'Edge não é contado como Chrome');
$p = $adm->pedir('/_/painel')['corpo'];
ok(str_contains($p, 'Perfil dos acessos') && str_contains($p, 'Horário do dia') && str_contains($p, 'ontem até esta hora'), 'painel mostra perfil e comparação');
ok(str_contains($adm->pedir('/_/url?k=edital')['corpo'], 'data-png="qr"'), 'página da URL oferece o QR code');
ok(str_contains($adm->pedir('/_/relatorio')['corpo'], 'Perfil dos acessos'), 'relatório traz o perfil');
$r = $jo->pedir('/_/qr?k=da-joana');
ok($r['status'] === 200 && str_contains($r['cab']['content-type'], 'svg') && str_contains($r['corpo'], 'fill="#ffffff"'), 'baixa o QR em SVG');
ok((new Navegador())->pedir('/_/qr?k=da-joana')['status'] === 303 && $jo->pedir('/_/qr?k=nao-existe')['status'] === 404, 'QR exige login e URL existente');

echo "Quem criou e quem acessou\n";
$zap->xff = '203.0.113.55';
$zap->ua = 'Mozilla/5.0 (Linux; Android 14) Chrome/130 Mobile Safari/537.36';
$zap->pedir('/da-joana');
$p = $adm->pedir('/_/url?k=da-joana')['corpo'];
ok(str_contains($p, 'Criada por <b>joana</b>') && str_contains($p, 'Quem mexeu neste link'), 'página do link mostra quem criou');
ok(str_contains($p, '203.0.113.55') && str_contains($p, 'Celular · Chrome · Android'), 'e o IP e o aparelho de quem acessou');
$p = $adm->pedir('/_/urls?criador=joana')['corpo'];
ok(str_contains($p, '/da-joana') && !str_contains($p, '/edital'), 'lista filtra por quem criou');
ok(str_contains($adm->pedir('/_/url?k=edital')['corpo'], 'Editou link'), 'histórico do link traz a edição');
sql("INSERT INTO yourls_url (keyword, url, title, timestamp, ip, clicks) VALUES ('do-antigo', 'https://exemplo.jus.br/velho', 'velho', '2024-01-01', '10.1.1.1', 0)");
ok(str_contains($adm->pedir('/_/url?k=do-antigo')['corpo'], 'link do sistema antigo'), 'link antigo avisa que não há autor');

echo "API\n";
$api = new Navegador();
$r = $api->pedir('/_/api/encurtar', ['url' => 'https://exemplo.jus.br/api']);
ok($r['status'] === 401 && str_contains($r['cab']['content-type'], 'json'), 'sem token: 401 em JSON');
$r = $adm->enviar('/_/tokens', ['acao' => 'criar', 'nome' => 'intranet']);
preg_match('/lnk_[0-9a-f]{64}/', $adm->pedir('/_/tokens')['corpo'], $m);
$token = $m[0] ?? '';
ok($token !== '' && !str_contains($adm->pedir('/_/tokens')['corpo'], $token), 'token aparece uma única vez');
ok(!str_contains(sql('SELECT token_hash FROM lnk_token'), $token), 'banco não guarda o token');
$api->extra = ["Authorization: Bearer $token"];
$r = $api->pedir('/_/api/encurtar', ['url' => 'https://exemplo.jus.br/api', 'keyword' => 'via-api']);
ok($r['status'] === 201 && (json_decode($r['corpo'], true)['shorturl'] ?? '') === 'http://127.0.0.1:8088/via-api', 'cria pela API');
ok(sql("SELECT usuario FROM lnk_auditoria WHERE keyword='via-api'") === 'api:intranet', 'auditoria registra o sistema');
ok($api->pedir('/_/api/encurtar', ['url' => 'https://fora.com/'])['status'] === 422, 'API também exige confirmar site de fora');
$api->extra[] = 'Content-Type: application/json';
ok($api->pedir('/_/api/encurtar', ['_json' => '{"url":"https://exemplo.jus.br/json","keyword":"via-json"}'])['status'] === 201, 'aceita JSON');
$r = $api->pedir('/_/api/url?k=via-api');
ok((json_decode($r['corpo'], true)['situacao'] ?? '') === 'ativa', 'consulta pela API');
$adm->enviar('/_/tokens', ['acao' => 'desativar', 'id' => sql('SELECT id FROM lnk_token')]);
ok($api->pedir('/_/api/url?k=via-api')['status'] === 401, 'token desativado não entra');

echo "Dono edita e exclui só os próprios\n";
$jo->enviar('/', ['url' => 'https://exemplo.jus.br/antes', 'keyword' => 'meu-link', 'titulo' => '', 'valida_ate' => '']);
$editar = fn (Navegador $n, string $k, array $d) => $n->enviar("/_/meu?k=$k", $d);
$destino = fn (string $k) => sql("SELECT url FROM yourls_url WHERE keyword='$k'");
$r = $editar($jo, 'meu-link', ['acao' => 'salvar', 'url' => 'https://exemplo.jus.br/depois', 'titulo' => 'Novo título']);
ok($r['status'] === 303 && $destino('meu-link') === 'https://exemplo.jus.br/depois', 'usuário edita o próprio link');
ok(str_contains($jo->pedir('/_/meu?k=meu-link')['corpo'], 'value="Novo título"'), 'e o título');
$antes = $destino('edital');
ok($jo->pedir('/_/meu?k=edital')['status'] === 404, 'não abre link de outra pessoa');
$jo->enviar('/_/meu?k=meu-link', []);
$csrf = preg_match('/name="csrf" value="([0-9a-f]+)"/', $jo->pedir('/_/meus')['corpo'], $m) ? $m[1] : '';
$r = $jo->pedir('/_/meu?k=edital', ['csrf' => $csrf, 'acao' => 'salvar', 'url' => 'https://exemplo.jus.br/invadido', 'titulo' => '']);
ok($r['status'] === 404 && $destino('edital') === $antes, 'não edita link de outra pessoa nem forçando o envio');
$jo->pedir('/_/meu?k=edital', ['csrf' => $csrf, 'acao' => 'excluir']);
ok(sql("SELECT COUNT(*) FROM lnk_regra WHERE keyword='edital' AND motivo='Excluído'") === '0', 'não exclui link de outra pessoa');
ok($jo->pedir('/_/url?k=meu-link')['status'] === 403, 'tela de administração continua só para admin');
ok(!str_contains($jo->pedir('/?ok=edital')['corpo'], 'Sua URL curta'), 'não vê o resultado de link alheio');
$editar($jo, 'meu-link', ['acao' => 'excluir']);
ok((new Navegador())->pedir('/meu-link')['status'] === 410, 'excluído para de funcionar');
ok($destino('meu-link') === 'https://exemplo.jus.br/depois', 'mas continua no banco');
ok(!str_contains($jo->pedir('/_/meus')['corpo'], '/meu-link<') && $jo->pedir('/_/meu?k=meu-link')['status'] === 404, 'sai da lista do dono');
ok(str_contains($adm->pedir('/_/urls?status=excluida')['corpo'], '/meu-link'), 'administrador vê os excluídos');
ok(sql("SELECT COUNT(*) FROM lnk_auditoria WHERE keyword='meu-link' AND acao='url_excluida' AND usuario='joana'") === '1', 'auditoria diz quem excluiu');
$acao('meu-link', ['acao' => 'encerrar', 'regra' => sql("SELECT MAX(id) FROM lnk_regra WHERE keyword='meu-link'")]);
ok((new Navegador())->pedir('/meu-link')['status'] === 302, 'administrador restaura');
ok($editar($adm, 'meu-link', ['acao' => 'salvar', 'url' => 'https://exemplo.jus.br/do-admin', 'titulo' => ''])['status'] === 303
    && $destino('meu-link') === 'https://exemplo.jus.br/do-admin', 'administrador edita link de qualquer um');
$acao('meu-link', ['acao' => 'excluir']);
ok((new Navegador())->pedir('/meu-link')['status'] === 410, 'administrador exclui link de qualquer um');
$jo->enviar('/', ['url' => 'https://exemplo.jus.br/x', 'keyword' => 'meu-bloqueado', 'titulo' => '', 'valida_ate' => '']);
$acao('meu-bloqueado', ['acao' => 'bloquear', 'motivo' => 'teste']);
$jo->pedir('/_/meu?k=meu-bloqueado', ['csrf' => $csrf, 'acao' => 'salvar', 'url' => 'https://exemplo.jus.br/y', 'titulo' => '']);
ok($destino('meu-bloqueado') === 'https://exemplo.jus.br/x', 'link bloqueado o dono não altera');

echo "Assinatura da auditoria\n";
$lote = curl_multi_init();
$acao('via-api', ['acao' => 'bloquear', 'motivo' => 'teste']);
for ($i = 0; $i < 40; $i++) {
    $c = curl_init('http://127.0.0.1:8088/via-api');
    curl_setopt($c, CURLOPT_RETURNTRANSFER, true);
    curl_multi_add_handle($lote, $c);
}
do {
    curl_multi_exec($lote, $rodando);
    curl_multi_select($lote);
} while ($rodando);
$conferir = fn () => (string) shell_exec('php ' . escapeshellarg(__DIR__ . '/../bin/auditoria.php') . ' 2>&1');
ok(sql("SELECT COUNT(*) FROM lnk_auditoria WHERE acao='acesso_bloqueado' AND keyword='via-api'") === '40', '40 tentativas simultâneas registradas');
ok(str_contains($conferir(), 'íntegra'), 'corrente íntegra, inclusive com acessos simultâneos');
$adm->enviar('/_/integridade', []) ;
sql('DROP TRIGGER lnk_auditoria_sem_update; DROP TRIGGER lnk_auditoria_sem_delete');
$id = sql("SELECT MIN(id) FROM lnk_auditoria WHERE acao='url_bloqueada'");
sql("UPDATE lnk_auditoria SET ip = '1.1.1.1', usuario = 'outro' WHERE id = $id");
ok(str_contains($conferir(), "registro $id foi alterado"), 'detecta registro alterado por fora');
sql("UPDATE lnk_auditoria SET ip = '198.51.100.7', usuario = 'Admin' WHERE id = $id");
ok(str_contains($conferir(), 'íntegra'), 'volta a conferir quando o original é restaurado');
sql('DELETE FROM lnk_auditoria ORDER BY id DESC LIMIT 1');
ok(str_contains($conferir(), 'mais recentes foram removidos'), 'detecta remoção dos últimos');
sql('UPDATE lnk_auditoria_topo SET ultimo_selo = (SELECT selo FROM lnk_auditoria ORDER BY id DESC LIMIT 1)');
ok(str_contains($conferir(), 'mais recentes foram removidos'), 'detecta mesmo que reapontem o topo');
sql("DELETE FROM lnk_auditoria WHERE id = $id");
ok(str_contains($conferir(), 'Corrente quebrada'), 'detecta remoção no meio');
sql('UPDATE lnk_auditoria SET selo = NULL, selo_anterior = NULL');
sql("UPDATE lnk_auditoria_topo SET ultimo_selo = '', prova = ''");
ok(str_contains($conferir(), 'Nenhum registro tem selo'), 'detecta retirada de todos os selos');

echo "\n$total testes, $falhas falha(s)\n";
exit($falhas ? 1 : 0);
