<?php
declare(strict_types=1);

use Lnk\Rede\IpCliente;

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

    public function __construct(private string $base = 'http://127.0.0.1:8088', public string $xff = '198.51.100.7') {}

    public function pedir(string $caminho, ?array $post = null): array
    {
        $cab = [];
        $c = curl_init($this->base . $caminho);
        curl_setopt_array($c, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ["X-Forwarded-For: {$this->xff}", 'User-Agent: =teste()'],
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
            curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($post));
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
ok(substr_count($saida, 'importado') === 2 && str_contains($saida, 'PALAVRAS_RESERVADAS=aa,bb'), 'importa usuários do config antigo');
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
foreach (['lnk_auditoria', 'lnk_acesso_ip', 'lnk_regra', 'lnk_usuario', 'yourls_url', 'yourls_log'] as $t) {
    ok(str_contains(sql("DELETE FROM $t"), 'ERROR 1644'), "banco recusa DELETE em $t, até para o administrador");
}
ok(str_contains(sql("UPDATE lnk_auditoria SET ip='0'"), 'ERROR 1644'), 'auditoria não pode ser alterada');
$app = (string) shell_exec("mariadb -h127.0.0.1 -ulnk_app -psenha-de-teste $dbNome -e 'TRUNCATE lnk_auditoria' 2>&1");
ok(str_contains($app, 'denied'), 'usuário da aplicação não tem TRUNCATE');

echo "\n$total testes, $falhas falha(s)\n";
exit($falhas ? 1 : 0);
