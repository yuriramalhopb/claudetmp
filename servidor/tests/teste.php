<?php
// Teste de ponta a ponta: sobe o servidor embutido do PHP e fala com ele como o app e como o navegador.
// Uso: php rastreador/tests/teste.php           (SQLite)
//      TESTE_DSN=mysql:... TESTE_USER=... TESTE_PASS=... php rastreador/tests/teste.php
declare(strict_types=1);
require __DIR__ . '/../src/rota.php';

$dir = sys_get_temp_dir() . '/rastreador-teste-' . getmypid();
mkdir($dir);
$senha = 'senha-de-teste-bem-longa';
$config = [
    'usuario' => 'eu', 'senha' => $senha, 'fuso' => 'America/Sao_Paulo', 'permitir_http' => true,
    'dsn' => getenv('TESTE_DSN') ?: "sqlite:$dir/t.sqlite",
    'db_user' => getenv('TESTE_USER') ?: null, 'db_pass' => getenv('TESTE_PASS') ?: null,
];
file_put_contents("$dir/config.php", '<?php return ' . var_export($config, true) . ';');

$porta = 8765;
$servidor = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:$porta", '-t', __DIR__ . '/../public'],
    [1 => ['file', "$dir/out.log", 'w'], 2 => ['file', "$dir/err.log", 'w']],
    $canos, null, getenv() + ['RASTREADOR_CONFIG' => "$dir/config.php"]
);
register_shutdown_function(function () use ($servidor, $dir) {
    proc_terminate($servidor);
    array_map('unlink', glob("$dir/*"));
    rmdir($dir);
});
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $porta); $i++) {
    usleep(100000);
}

/** Página do navegador (sessão/cookie) — o que index.php, api.php e usuarios.php usam. */
function pedir(string $caminho, ?string $corpo = null, ?string $cookie = null, string $tipo = 'application/json', array $extras = []): array
{
    global $porta;
    $cab = array_merge(['Content-Type: ' . $tipo], $extras);
    if ($cookie !== null) {
        $cab[] = "Cookie: $cookie";
    }
    $r = file_get_contents("http://127.0.0.1:$porta/$caminho", false, stream_context_create(['http' => [
        'method' => $corpo === null ? 'GET' : 'POST', 'header' => $cab,
        'content' => (string) $corpo, 'ignore_errors' => true, 'follow_location' => 0,
    ]]));
    return [(int) substr($http_response_header[0], 9, 3), (string) $r];
}

/** O app (pos.php) continua com HTTP Basic de sempre — nada disso mudou para ele. */
function pedir_app(string $caminho, ?string $corpo = null, ?string $auth = null, string $tipo = 'application/json'): array
{
    global $porta, $senha;
    $auth ??= "eu:$senha";
    $cab = ['X-Limit-D: outro-nome', "Content-Type: $tipo"];
    if ($auth !== '') {
        $cab[] = 'Authorization: Basic ' . base64_encode($auth);
    }
    $r = file_get_contents("http://127.0.0.1:$porta/$caminho", false, stream_context_create(['http' => [
        'method' => $corpo === null ? 'GET' : 'POST', 'header' => $cab,
        'content' => (string) $corpo, 'ignore_errors' => true,
    ]]));
    return [(int) substr($http_response_header[0], 9, 3), (string) $r];
}

/** Faz login de verdade pelo formulário e devolve o cookie de sessão, ou null se a senha falhou. */
function entrar(string $usuario, string $senha): ?string
{
    global $porta;
    $corpo = http_build_query(['usuario' => $usuario, 'senha' => $senha]);
    file_get_contents("http://127.0.0.1:$porta/login.php", false, stream_context_create(['http' => [
        'method' => 'POST', 'header' => 'Content-Type: application/x-www-form-urlencoded',
        'content' => $corpo, 'ignore_errors' => true, 'follow_location' => 0,
    ]]));
    // Sempre existe uma sessão vazia (o PHP já cria uma cedo), mesmo quando a senha está errada —
    // por isso só conta como "entrou" quando a resposta é o redirecionamento de sucesso (302).
    if ((int) substr($http_response_header[0], 9, 3) !== 302) {
        return null;
    }
    foreach ($http_response_header as $h) {
        if (stripos($h, 'Set-Cookie:') === 0 && str_contains($h, 'rastreador_sessao=')) {
            return trim(explode(';', substr($h, strpos($h, ':') + 1))[0]);
        }
    }
    return null;
}

function cabecalho_config(string $corpo, string $auth): string
{
    global $porta;
    $c = stream_context_create(['http' => ['method' => 'POST', 'content' => $corpo, 'ignore_errors' => true,
        'header' => ['Content-Type: application/json', 'Authorization: Basic ' . base64_encode($auth)]]]);
    file_get_contents("http://127.0.0.1:$porta/pos.php", false, $c);
    foreach ($http_response_header as $h) {
        if (stripos($h, 'X-Config:') === 0) {
            return trim(substr($h, 9));
        }
    }
    return '';
}

$falhas = 0;
function conferir(string $nome, bool $ok): void
{
    global $falhas;
    echo ($ok ? 'ok     ' : 'FALHOU ') . $nome . "\n";
    $falhas += $ok ? 0 : 1;
}

// --- Login e sessão ---
conferir('sem sessão, api.php manda para o login', pedir('api.php')[0] === 302);
conferir('senha errada não entra', entrar('eu', 'senha-errada-longa-123') === null);
$admin = entrar('eu', $senha);
conferir('login do admin dá sessão', $admin !== null);
conferir('painel abre com sessão', pedir('index.php', null, $admin)[0] === 200);
conferir('painel sem sessão redireciona', pedir('index.php')[0] === 302);

// --- App continua em HTTP Basic, sem sessão nenhuma ---
conferir('sem senha no app é recusado', pedir_app('pos.php', '', '')[0] === 401);

// 10h do dia 2025-03-10 em São Paulo
$base = (new DateTime('2025-03-10 10:00', new DateTimeZone('America/Sao_Paulo')))->getTimestamp();
$ponto = fn (int $s, float $lat, float $lon, int $acc = 10) => json_encode(
    ['_type' => 'location', 'lat' => $lat, 'lon' => $lon, 'tst' => $base + $s, 'acc' => $acc, 'batt' => 80]
);

$enviados = [
    $ponto(0, -23.5500, -46.6300),
    $ponto(30, -23.5500, -46.63005),          // tremida do GPS
    $ponto(600, -23.5510, -46.6300),          // ~111 m, depois de 10 min parado
    $ponto(660, -23.5520, -46.6300),
    $ponto(690, -23.9000, -46.6300),          // salto impossível
    $ponto(720, -23.5530, -46.6300),
    $ponto(780, -23.5540, -46.6300, 900),     // impreciso
    $ponto(840, -23.5540, -46.6300),
    $ponto(3600 * 3, -23.6000, -46.6300),     // horas depois e longe: outro trecho
    $ponto(3600 * 3 + 60, -23.6010, -46.6300),
    $ponto(3600 * 14, -23.7000, -46.6300),    // 00h do dia seguinte
];
$todosOk = true;
foreach ($enviados as $corpo) {
    $todosOk = $todosOk && pedir_app('pos.php', $corpo) === [200, '[]'];
}
conferir('pontos aceitos com resposta []', $todosOk);
conferir('reenvio aceito', pedir_app('pos.php', $enviados[0]) === [200, '[]']);
conferir('lixo não trava a fila', pedir_app('pos.php', 'isto não é json') === [200, '[]']);

[$cod, $json] = pedir('api.php?dia=2025-03-10', null, $admin);
$r = json_decode($json, true);
conferir('api responde', $cod === 200);
conferir('10 pontos no dia, sem repetidos', $r['pontos'] === 10);
conferir('2 ignorados (salto e impreciso)', $r['ignorados'] === 2);
conferir('2 trechos (lacuna sem sinal)', count($r['trechos']) === 2);
conferir('distância entre 0,5 e 0,6 km: ' . $r['km'], $r['km'] > 0.5 && $r['km'] < 0.6);
conferir('parada inicial de 10 min', ($r['paradas'][0]['ate'] ?? 0) - ($r['paradas'][0]['de'] ?? 0) === 600);
conferir('bateria', $r['ultimo']['bateria'] === 80);
conferir('dia seguinte separado', json_decode(pedir('api.php?dia=2025-03-11', null, $admin)[1], true)['pontos'] === 1);
conferir('data inválida', pedir('api.php?dia=2025-13-40', null, $admin)[0] === 400);
[$cod, $gpx] = pedir('api.php?dia=2025-03-10&formato=gpx', null, $admin);
conferir('GPX válido', $cod === 200 && simplexml_load_string($gpx) !== false && substr_count($gpx, '<trkseg>') === 2);

conferir('tempo parado de 10 min', $r['parado_s'] >= 600);
conferir('velocidade calculada', $r['vel_media'] > 0 && $r['vel_max'] > 0 && $r['vel_max'] <= 300);
$tipos = array_column($r['eventos'], 'tipo');
conferir('linha do tempo: ' . implode(',', $tipos), $tipos === ['parada', 'percurso', 'sem_sinal', 'percurso']);
$semana = json_decode(pedir('api.php?dia=2025-03-11&ver=semana', null, $admin)[1], true)['dias'];
conferir('7 dias com o km do dia 10', count($semana) === 7 && $semana[5]['dia'] === '2025-03-10' && $semana[5]['km'] === $r['km']);

// --- Ver só um horário do dia ---
$hm = fn (int $ts) => (new DateTime("@$ts"))->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format('H:i');
$primeiro = $r['inicio'];
$ver = fn (string $q) => pedir('api.php?dia=2025-03-10&' . $q, null, $admin);
$parte = json_decode($ver('de=' . $hm($primeiro) . '&ate=' . $hm($primeiro + 600))[1], true);
conferir('recorte traz só os pontos do horário', $parte['pontos'] > 0 && $parte['pontos'] < $r['pontos']);
conferir('recorte sem pontos vem vazio', json_decode($ver('de=01:00&ate=02:00')[1], true)['pontos'] === 0);
conferir('horário inválido é recusado', $ver('de=25:00')[0] === 400);
conferir('final antes do inicial é recusado', $ver('de=11:00&ate=10:00')[0] === 400);

// --- Limite de parada em 1 minuto, sem falso positivo em viagem contínua ---
$b2 = (new DateTime('2025-03-20 08:00', new DateTimeZone('America/Sao_Paulo')))->getTimestamp();
$ponto2 = fn (int $s, float $lat, float $lon) => json_encode(
    ['_type' => 'location', 'lat' => $lat, 'lon' => $lon, 'tst' => $b2 + $s, 'acc' => 10, 'batt' => 80]
);
foreach ([
    $ponto2(0, -23.0000, -46.0000),    // chega
    $ponto2(20, -23.0000, -46.00002),  // tremida, mesmo lugar
    $ponto2(70, -23.0010, -46.0000),   // só então se move: 70 s parado antes (> 1 min)
    $ponto2(130, -23.0020, -46.0000),  // daqui em diante, viagem contínua a cada 60 s
    $ponto2(190, -23.0030, -46.0000),
    $ponto2(250, -23.0040, -46.0000),
] as $corpo) {
    pedir_app('pos.php', $corpo);
}
$r2 = json_decode(pedir('api.php?dia=2025-03-20', null, $admin)[1], true);
conferir('parada de 70 s é registrada (limite de 1 min)',
    count($r2['paradas']) === 1 && $r2['paradas'][0]['ate'] - $r2['paradas'][0]['de'] === 70);
conferir('viagem contínua a cada 60 s não vira parada falsa', $r2['parado_s'] === 70);

// --- Várias pessoas ---
preg_match('/name="codigo" value="([a-f0-9]{64})"/', pedir('usuarios.php', null, $admin)[1], $m);
$codigo = $m[1] ?? '';
$form = fn (array $campos, ?string $cookie = null) => pedir(
    'usuarios.php', http_build_query($campos), $cookie ?? $admin, 'application/x-www-form-urlencoded'
);
$nova = ['codigo' => $codigo, 'acao' => 'criar', 'login' => 'Maria', 'nome' => 'Maria <b>', 'senha' => 'senha-da-maria-123'];
conferir('formulário forjado (sem código) é recusado', $form(['codigo' => 'x'] + $nova)[0] === 403);
conferir('senha curta é recusada', str_contains($form(['senha' => 'curta'] + $nova)[1], '12 caracteres'));
$pagina = $form($nova)[1];
conferir('admin cadastra', str_contains($pagina, 'Cadastrado: maria'));
conferir('nome é escapado', str_contains($pagina, 'Maria &lt;b&gt;') && !str_contains($pagina, 'Maria <b>'));
conferir('não repete usuário', str_contains($form($nova)[1], 'já existe'));

$mariaAuth = 'maria:senha-da-maria-123';
$maria = entrar('maria', 'senha-da-maria-123');
conferir('maria também entra pela sessão', $maria !== null);

// --- Cada pessoa troca a própria senha ---
conferir('admin do config.php vê aviso, sem formulário', str_contains(pedir('conta.php', null, $admin)[1], 'config.php'));
preg_match('/name="codigo" value="([a-f0-9]{72})"/', pedir('conta.php', null, $maria)[1], $mc);
$codigoConta = $mc[1] ?? '';
$trocarSenha = fn (array $campos) => pedir(
    'conta.php', http_build_query(['codigo' => $codigoConta] + $campos), $maria, 'application/x-www-form-urlencoded'
);
conferir('senha atual errada é recusada', str_contains($trocarSenha(['senha_atual' => 'errada', 'senha_nova' => 'nova-senha-da-maria-456'])[1], 'incorreta'));
conferir('nova senha curta é recusada', str_contains($trocarSenha(['senha_atual' => 'senha-da-maria-123', 'senha_nova' => 'curta'])[1], '12 caracteres'));
conferir('troca com sucesso', str_contains($trocarSenha(['senha_atual' => 'senha-da-maria-123', 'senha_nova' => 'nova-senha-da-maria-456'])[1], 'sucesso'));
conferir('senha antiga para de funcionar no app', pedir_app('pos.php', $ponto(121, -22.90, -43.20), $mariaAuth)[0] === 401);
conferir('senha nova funciona no app', pedir_app('pos.php', $ponto(122, -22.90, -43.20), 'maria:nova-senha-da-maria-456') === [200, '[]']);
$mariaAuth = 'maria:nova-senha-da-maria-456'; // o resto do teste segue com a senha nova
conferir('pessoa envia ponto (app, Basic)', pedir_app('pos.php', $ponto(120, -22.90, -43.20), $mariaAuth) === [200, '[]']);
$dela = json_decode(pedir('api.php?dia=2025-03-10&disp=eu', null, $maria)[1], true);
conferir('pessoa só vê a própria rota', $dela['dispositivo'] === 'maria' && $dela['pontos'] === 2 && $dela['pessoas'] === []);
$vista = json_decode(pedir('api.php?dia=2025-03-10&disp=maria', null, $admin)[1], true);
conferir('admin seleciona a pessoa', $vista['pontos'] === 2 && count($vista['pessoas']) === 2);
$fatia = json_decode(pedir('api.php?dia=2025-03-10&disp=maria&de=00:00&ate=23:59', null, $admin)[1], true);
conferir('admin vê um horário de outra pessoa', $fatia['dispositivo'] === 'maria' && $fatia['pontos'] === 2);
$alheia = json_decode(pedir('api.php?dia=2025-03-10&disp=eu&de=00:00&ate=23:59', null, $maria)[1], true);
conferir('pessoa filtra o horário só da própria rota', $alheia['dispositivo'] === 'maria' && $alheia['pontos'] === 2);
conferir('rota do admin não se mistura', json_decode(pedir('api.php?dia=2025-03-10', null, $admin)[1], true)['pontos'] === 10);
conferir('pessoa não acessa o cadastro', pedir('usuarios.php', null, $maria)[0] === 403);
$todos = json_decode(pedir('api.php?ver=pessoas', null, $admin)[1], true);
conferir('admin vê a lista com a última posição', count($todos['pessoas']) === 2 && $todos['pessoas'][1]['ultimo']['lat'] === -22.9);
$so = json_decode(pedir('api.php?ver=pessoas', null, $maria)[1], true);
conferir('pessoa só aparece para si mesma', count($so['pessoas']) === 1 && $so['pessoas'][0]['login'] === 'maria' && !$so['admin']);
conferir('sem ajuste, o app usa o próprio', cabecalho_config($ponto(125, -22.90, -43.20), $mariaAuth) === 'app');
$form(['codigo' => $codigo, 'acao' => 'modo', 'login' => 'maria', 'modo' => 'economico']);
conferir('modo do painel chega ao celular', cabecalho_config($ponto(126, -22.90, -43.20), $mariaAuth) === '60,100');
conferir('modo de um não afeta o outro', cabecalho_config($ponto(0, -23.55, -46.63), "eu:$senha") === 'app');
$form(['codigo' => $codigo, 'acao' => 'modo', 'login' => 'maria', 'modo' => 'inventado']);
conferir('modo inválido é ignorado', cabecalho_config($ponto(127, -22.90, -43.20), $mariaAuth) === '60,100');

// --- Tornar/remover administrador ---
conferir('não é admin ainda', str_contains($form(['codigo' => $codigo, 'acao' => 'tornar_admin', 'login' => 'ninguem'])[1], 'não encontrada'));
$form(['codigo' => $codigo, 'acao' => 'tornar_admin', 'login' => 'maria']);
conferir('vira admin e já acessa o cadastro (mesma sessão, sem logar de novo)', pedir('usuarios.php', null, $maria)[0] === 200);
$comoAdmin = json_decode(pedir('api.php?ver=pessoas', null, $maria)[1], true);
conferir('agora vê todo mundo', $comoAdmin['admin'] === true && count($comoAdmin['pessoas']) === 2);
$form(['codigo' => $codigo, 'acao' => 'remover_admin', 'login' => 'maria']);
conferir('deixa de ser admin na hora', pedir('usuarios.php', null, $maria)[0] === 403);

// --- Bloquear/excluir revoga a sessão já aberta, sem precisar esperar nada ---
$form(['codigo' => $codigo, 'acao' => 'bloquear', 'login' => 'maria']);
conferir('bloqueada não entra mais no app', pedir_app('pos.php', $ponto(130, -22.90, -43.20), $mariaAuth)[0] === 401);
conferir('bloqueada perde a sessão já aberta no navegador', pedir('index.php', null, $maria)[0] === 302);
$form(['codigo' => $codigo, 'acao' => 'liberar', 'login' => 'maria']);
// Bloquear destrói a sessão de verdade (acima), então ela precisa logar de novo, não reusar a antiga
$maria = entrar('maria', 'nova-senha-da-maria-456');
conferir('liberada loga nova sessão', $maria !== null);
conferir('liberada volta a entrar', pedir('index.php', null, $maria)[0] === 200);
$form(['codigo' => $codigo, 'acao' => 'excluir', 'login' => 'maria']);
conferir('excluir exige confirmação', pedir('index.php', null, $maria)[0] === 200);
$form(['codigo' => $codigo, 'acao' => 'excluir', 'login' => 'maria', 'confirmo' => '1']);
conferir('excluída não entra mais, nem com a sessão antiga', pedir('index.php', null, $maria)[0] === 302);
conferir('excluída não entra mais no app', pedir_app('pos.php', $ponto(131, -22.90, -43.20), $mariaAuth)[0] === 401);
$form($nova);
conferir('rotas foram apagadas junto', json_decode(pedir('api.php?dia=2025-03-10&disp=maria', null, $admin)[1], true)['pontos'] === 0);

// --- Sair ---
// --- Viagens compartilháveis: começar/encerrar ao vivo, e um trecho retroativo ---
function pedir_viagens(array $campos, ?string $cookie): array
{
    global $admin;
    return pedir('viagens.php', http_build_query($campos), $cookie ?? $admin, 'application/x-www-form-urlencoded', ['X-Rastreador: 1']);
}
$semCabecalho = fn (string $caminho, ?string $corpo, ?string $cookie) => pedir($caminho, $corpo, $cookie, 'application/x-www-form-urlencoded');
conferir('POST sem o cabeçalho é recusado (anti-CSRF)', $semCabecalho('viagens.php', http_build_query(['acao' => 'comecar', 'nome' => 'x']), $admin)[0] === 403);

// Nem o administrador começa/cria uma viagem em nome de outra pessoa — só na própria conta
conferir('admin não começa viagem na conta de outra pessoa',
    pedir_viagens(['acao' => 'comecar', 'nome' => 'x', 'disp' => 'maria'], null)[0] === 403);
conferir('admin não cria trecho retroativo na conta de outra pessoa',
    pedir_viagens(['acao' => 'criar', 'dia' => '2025-03-10', 'de' => '10:00', 'ate' => '10:05', 'nome' => 'x', 'disp' => 'maria'], null)[0] === 403);

[$cod, $corpo] = pedir_viagens(['acao' => 'comecar', 'nome' => 'Trilha do Sítio'], null);
$comecada = json_decode($corpo, true);
conferir('começar uma viagem agora', $cod === 200 && !empty($comecada['token']));
conferir('não deixa começar outra enquanto uma está andando',
    pedir_viagens(['acao' => 'comecar', 'nome' => 'Outra'], null)[0] === 400);
$lista = json_decode(pedir('viagens.php', null, $admin)[1], true)['viagens'];
conferir('aparece como em andamento (fim nulo)', $lista[0]['fim'] === null && $lista[0]['nome'] === 'Trilha do Sítio');

// Um ponto "agora", enquanto a viagem está andando
$agora = time();
pedir_app('pos.php', json_encode(['_type' => 'location', 'lat' => -22.0, 'lon' => -43.0, 'tst' => $agora, 'acc' => 10, 'batt' => 50]));
[, $publica] = pedir('viagem.php?t=' . $comecada['token'] . '&formato=json', null, null);
$doAoVivo = json_decode($publica, true);
conferir('o link público mostra o ponto, ao vivo', $doAoVivo['andamento'] === true && $doAoVivo['pontos'] === 1);

$paginaPublica = pedir('viagem.php?t=' . $comecada['token'])[1];
conferir('o link mostra quem fez, sem expor o login do admin',
    str_contains($paginaPublica, '<small>Administrador</small>'));
conferir('o link mostra a data da trilha',
    preg_match('#<small>\d{2}/\d{2}/\d{4}</small><small>(começou às \d{2}:\d{2}|\d{2}:\d{2} – [\d/ :]+)</small>#u', $paginaPublica) === 1);
conferir('token com formato inválido dá 404', pedir('viagem.php?t=xxx')[0] === 404);
conferir('token inexistente dá 404', pedir('viagem.php?t=' . str_repeat('0', 32))[0] === 404);

pedir_viagens(['acao' => 'encerrar', 'id' => $comecada['id']], null);
$apos = json_decode(pedir('viagem.php?t=' . $comecada['token'] . '&formato=json', null, null)[1], true);
conferir('encerrada: para de ser ao vivo', $apos['andamento'] === false);
conferir('agora deixa começar outra', pedir_viagens(['acao' => 'comecar', 'nome' => 'Segunda'], null)[0] === 200);
$segunda = json_decode(pedir('viagens.php', null, $admin)[1], true)['viagens'][0];
conferir('dá pra excluir uma viagem em andamento, sem encerrar antes',
    pedir_viagens(['acao' => 'excluir', 'id' => $segunda['id']], null)[1] === '{"ok":true}');
conferir('depois de excluir ao vivo, o link some', pedir('viagem.php?t=' . explode('=', $segunda['url'])[1])[0] === 404);
conferir('e dá pra começar outra de novo', pedir_viagens(['acao' => 'comecar', 'nome' => 'Terceira'], null)[0] === 200);
pedir_viagens(['acao' => 'encerrar', 'id' => json_decode(pedir('viagens.php', null, $admin)[1], true)['viagens'][0]['id']], null);

// Não deixa criar um link para um horário sem nenhum ponto registrado
conferir('período vazio é recusado',
    pedir_viagens(['acao' => 'criar', 'dia' => '2025-03-10', 'de' => '01:00', 'ate' => '02:00', 'nome' => 'Nada'], null)[0] === 400);

// Trecho retroativo: um pedaço específico do dia 2025-03-10, não o dia inteiro
[, $retroativo] = pedir_viagens(['acao' => 'criar', 'dia' => '2025-03-10', 'de' => '10:00', 'ate' => '10:11', 'nome' => 'Pedaço'], null);
$ret = json_decode($retroativo, true);
$doRetroativo = json_decode(pedir('viagem.php?t=' . $ret['token'] . '&formato=json', null, null)[1], true);
conferir('trecho retroativo pega só aquele pedaço do dia', $doRetroativo['andamento'] === false && $doRetroativo['pontos'] > 0 && $doRetroativo['pontos'] < 10);

// A sessão antiga de maria foi destruída quando ela foi excluída antes; loga de novo com a conta recriada
$mariaDeNovo = entrar('maria', 'senha-da-maria-123');
conferir('maria não excluiu a viagem do admin', pedir_viagens(['acao' => 'excluir', 'id' => $ret['id']], $mariaDeNovo)[1] === '{"ok":false}');
pedir_viagens(['acao' => 'excluir', 'id' => $ret['id']], null);
conferir('depois de excluir, o link para de funcionar', pedir('viagem.php?t=' . $ret['token'])[0] === 404);

// Excluir a pessoa em "Pessoas" também precisa apagar as viagens dela — senão o link
// público continua ativo e ninguém mais consegue gerenciá-lo
pedir_viagens(['acao' => 'comecar', 'nome' => 'Trilha da Maria'], $mariaDeNovo);
$viagemDaMaria = json_decode(pedir('viagens.php', null, $mariaDeNovo)[1], true)['viagens'][0];
$alterar = fn (string $acao) => pedir_viagens(
    ['acao' => $acao, 'id' => $viagemDaMaria['id'], 'nome' => 'Invadida', 'disp' => 'maria'], null)[0];
conferir('admin não renomeia, encerra nem remove a trilha de outra pessoa',
    $alterar('renomear') === 403 && $alterar('encerrar') === 403 && $alterar('excluir') === 403
    && $alterar('bloquear') === 403 && $alterar('desbloquear') === 403);
$abrirLink = fn () => array_map(fn (string $f) => pedir($viagemDaMaria['url'] . $f)[0], ['', '&formato=json', '&formato=gpx']);
pedir_viagens(['acao' => 'bloquear', 'id' => $viagemDaMaria['id']], $mariaDeNovo);
conferir('link bloqueado não abre a página, o mapa nem o GPX', $abrirLink() === [403, 403, 403]);
conferir('a dona continua vendo a trilha na lista, marcada como bloqueada',
    json_decode(pedir('viagens.php', null, $mariaDeNovo)[1], true)['viagens'][0]['bloqueada'] === true);
pedir_viagens(['acao' => 'desbloquear', 'id' => $viagemDaMaria['id']], $mariaDeNovo);
conferir('desbloqueado, o mesmo link volta a funcionar', $abrirLink() === [200, 200, 200]);
conferir('dona renomeia a própria trilha',
    pedir_viagens(['acao' => 'renomear', 'id' => $viagemDaMaria['id'], 'nome' => str_repeat('é', 600)], $mariaDeNovo)[1] === '{"ok":true}');
$renomeada = json_decode(pedir('viagens.php', null, $mariaDeNovo)[1], true)['viagens'][0];
conferir('nome novo com acento é cortado em 500 letras e o km vem na lista',
    $renomeada['nome'] === str_repeat('é', 500) && array_key_exists('km', $renomeada));
conferir('nome vazio é recusado',
    pedir_viagens(['acao' => 'renomear', 'id' => $viagemDaMaria['id'], 'nome' => '  '], $mariaDeNovo)[0] === 400);
$form(['codigo' => $codigo, 'acao' => 'excluir', 'login' => 'maria', 'confirmo' => '1']);
conferir('excluir a pessoa também apaga as viagens dela',
    pedir('viagem.php?t=' . explode('=', $viagemDaMaria['url'])[1])[0] === 404);

// --- Backup (só administrador) ---
conferir('sem sessão, backup.php manda para o login', pedir('backup.php')[0] === 302);
$form(['codigo' => $codigo, 'acao' => 'criar', 'nome' => 'Convidado', 'login' => 'convidado', 'senha' => 'senha-do-convidado-123']);
$convidado = entrar('convidado', 'senha-do-convidado-123');
conferir('pessoa comum não baixa o backup', pedir('backup.php', null, $convidado)[0] === 403);
[$codBackup, $corpoBackup] = pedir('backup.php', null, $admin);
conferir('admin baixa o backup', $codBackup === 200
    && (str_starts_with($corpoBackup, 'SQLite format 3') || str_contains($corpoBackup, 'CREATE TABLE')));

conferir('sair derruba a sessão', pedir('sair.php', null, $admin)[0] === 302);
conferir('depois de sair, a mesma sessão não funciona mais', pedir('index.php', null, $admin)[0] === 302);

echo $falhas ? "\n$falhas falha(s)\n" : "\nTudo certo.\n";
exit($falhas ? 1 : 0);
