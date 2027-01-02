<?php
// Cria, lista e revoga links públicos de um trecho da rota. Quem usa é o painel autenticado;
// o link em si (viagem.php) é público, sem precisar de login.
declare(strict_types=1);
require __DIR__ . '/../src/app.php';
require __DIR__ . '/../src/rota.php';

$eu = autenticar_painel();

function alvo(array $eu): string
{
    if ($eu['admin'] && isset($_REQUEST['disp'])) {
        $disp = (string) $_REQUEST['disp'];
        if (!isset(pessoas()[$disp])) {
            erro(404, 'Pessoa não encontrada.');
        }
        return $disp;
    }
    return $eu['login'];
}

/** Nome enviado, com até 500 caracteres (sem cortar uma letra acentuada no meio). */
function nome_da_trilha(): string
{
    if (!preg_match('/^.{0,500}/us', trim((string) ($_POST['nome'] ?? '')), $m)) {
        erro(400, 'Nome inválido.');
    }
    return trim($m[0]);
}

$disp = alvo($eu);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Só um pedido feito por JavaScript do próprio painel consegue mandar este cabeçalho —
    // um site de fora tentando forjar o POST não tem como incluir cabeçalhos assim.
    if (($_SERVER['HTTP_X_RASTREADOR'] ?? '') !== '1') {
        erro(403, 'Requisição inválida.');
    }
    $acao = (string) ($_POST['acao'] ?? '');
    header('Content-Type: application/json');

    // Cada pessoa só cria e altera as próprias viagens — o administrador apenas vê as dos outros
    if ($disp !== $eu['login']) {
        erro(403, 'Só é possível criar ou alterar viagens da sua própria conta.');
    }

    if ($acao === 'comecar') {
        foreach (viagens_de($disp) as $v) {
            if ($v['fim'] === null) {
                erro(400, 'Já existe uma viagem em andamento. Encerre-a antes de começar outra.');
            }
        }
        $nome = nome_da_trilha();
        $v = criar_viagem($disp, time(), null, $nome);
        echo json_encode(['id' => $v['id'], 'token' => $v['token']]);
        exit;
    }
    if ($acao === 'renomear') {
        $nome = nome_da_trilha();
        if ($nome === '') {
            erro(400, 'Digite um nome.');
        }
        echo json_encode(['ok' => renomear_viagem((int) ($_POST['id'] ?? 0), $disp, $nome)]);
        exit;
    }
    if ($acao === 'bloquear' || $acao === 'desbloquear') {
        echo json_encode(['ok' => bloquear_viagem((int) ($_POST['id'] ?? 0), $disp, $acao === 'bloquear')]);
        exit;
    }
    if ($acao === 'encerrar') {
        $ok = encerrar_viagem((int) ($_POST['id'] ?? 0), $disp);
        echo json_encode(['ok' => $ok]);
        exit;
    }
    if ($acao === 'criar') {
        // Recebe dia + horários (não epoch pronto) para o fuso de quem configurou o servidor
        // decidir o instante exato — assim não depende do fuso de quem está no navegador.
        $dia = (string) ($_POST['dia'] ?? '');
        $de = (string) ($_POST['de'] ?? '');
        $ate = (string) ($_POST['ate'] ?? '');
        $base = DateTimeImmutable::createFromFormat('!Y-m-d', $dia, new DateTimeZone(config()['fuso']));
        if (!$base || $base->format('Y-m-d') !== $dia
            || !preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $de, $md)
            || !preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $ate, $ma)) {
            erro(400, 'Período inválido.');
        }
        $inicio = $base->setTime((int) $md[1], (int) $md[2])->getTimestamp();
        $fim = $base->setTime((int) $ma[1], (int) $ma[2])->getTimestamp();
        if ($fim <= $inicio) {
            $fim = $base->modify('+1 day')->setTime((int) $ma[1], (int) $ma[2])->getTimestamp(); // cruzou a meia-noite
        }
        if (empty(pontos_do_dia($inicio, $fim + 1, $disp))) {
            erro(400, 'Não há nenhum ponto registrado nesse horário.');
        }
        $nome = nome_da_trilha();
        $v = criar_viagem($disp, $inicio, $fim, $nome);
        echo json_encode(['id' => $v['id'], 'token' => $v['token']]);
        exit;
    }
    if ($acao === 'excluir') {
        $ok = excluir_viagem((int) ($_POST['id'] ?? 0), $disp);
        echo json_encode(['ok' => $ok]);
        exit;
    }
    erro(400, 'Ação inválida.');
}

header('Content-Type: application/json');
echo json_encode(['viagens' => array_map(static fn (array $v): array => [
    'id' => (int) $v['id'],
    'inicio' => (int) $v['inicio'],
    'fim' => $v['fim'] !== null ? (int) $v['fim'] : null,
    'nome' => $v['nome'],
    'bloqueada' => (bool) $v['bloqueada'],
    'km' => montar_rota(pontos_do_dia((int) $v['inicio'], fim_efetivo($v) + 1, $disp))['km'],
    'url' => 'viagem.php?t=' . $v['token'],
], viagens_de($disp))]);
