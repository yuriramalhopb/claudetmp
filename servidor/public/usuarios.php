<?php
// Cadastro de pessoas (somente administrador).
declare(strict_types=1);
require __DIR__ . '/../src/app.php';

$eu = autenticar_painel();
if (!$eu['admin']) {
    erro(403, 'Somente o administrador.');
}
header("Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'");
// O navegador envia a senha sozinho, então cada formulário leva um código contra envio forjado (CSRF)
$codigo = hash_hmac('sha256', 'csrf', (string) config()['senha']);
$aviso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $campo = static fn (string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    if (!hash_equals($codigo, $campo('codigo'))) {
        erro(403, 'Formulário expirado. Volte e recarregue a página.');
    }
    $acao = $campo('acao');
    $login = strtolower(trim($campo('login')));
    $senha = $campo('senha');
    $existe = isset(pessoas()[$login]) && $login !== $eu['login'];

    if ($acao === 'tornar_admin' || $acao === 'remover_admin') {
        if (!$existe) {
            $aviso = 'Pessoa não encontrada.';
        } else {
            banco()->prepare('UPDATE usuarios SET admin = ? WHERE login = ?')
                ->execute([$acao === 'tornar_admin' ? 1 : 0, $login]);
            $aviso = ($acao === 'tornar_admin' ? 'Agora é administrador: ' : 'Não é mais administrador: ') . $login;
        }
    } elseif ($acao === 'modo') {
        $modo = $campo('modo');
        if (!isset(pessoas()[$login]) || !array_key_exists($modo, MODOS)) {
            $aviso = 'Pessoa ou modo inválido.';
        } else {
            banco()->prepare('DELETE FROM ajustes WHERE login = ?')->execute([$login]);
            banco()->prepare('INSERT INTO ajustes (login, modo) VALUES (?, ?)')->execute([$login, $modo]);
            $aviso = "Modo salvo para $login. O celular aplica em até 10 minutos.";
        }
    } elseif ($acao === 'criar') {
        $nome = trim($campo('nome'));
        if (!preg_match('/^[a-z0-9_.-]{2,32}$/', $login)) {
            $aviso = 'Usuário: de 2 a 32 letras sem acento, números, ponto, hífen ou _.';
        } elseif (isset(pessoas()[$login])) {
            $aviso = 'Esse usuário já existe.';
        } elseif ($nome === '' || strlen($nome) > 80) {
            $aviso = 'Informe o nome (até 80 caracteres).';
        } elseif (strlen($senha) < 12) {
            $aviso = 'A senha precisa de 12 caracteres ou mais.';
        } else {
            banco()->prepare('INSERT INTO usuarios (login, nome, senha_hash, admin) VALUES (?, ?, ?, ?)')
                ->execute([$login, $nome, password_hash($senha, PASSWORD_DEFAULT), $campo('admin') === '1' ? 1 : 0]);
            $aviso = "Cadastrado: $login";
        }
    } elseif (!$existe) {
        $aviso = 'Pessoa não encontrada.';
    } elseif ($acao === 'senha') {
        if (strlen($senha) < 12) {
            $aviso = 'A senha precisa de 12 caracteres ou mais.';
        } else {
            banco()->prepare('UPDATE usuarios SET senha_hash = ? WHERE login = ?')
                ->execute([password_hash($senha, PASSWORD_DEFAULT), $login]);
            $aviso = "Senha trocada: $login";
        }
    } elseif ($acao === 'bloquear' || $acao === 'liberar') {
        banco()->prepare('UPDATE usuarios SET ativo = ? WHERE login = ?')->execute([$acao === 'liberar' ? 1 : 0, $login]);
        $aviso = ($acao === 'liberar' ? 'Liberado: ' : 'Bloqueado: ') . $login;
    } elseif ($acao === 'excluir') {
        if ($campo('confirmo') !== '1') {
            $aviso = 'Marque a caixa de confirmação para excluir.';
        } else {
            banco()->prepare('DELETE FROM posicoes WHERE dispositivo = ?')->execute([$login]);
            banco()->prepare('DELETE FROM ajustes WHERE login = ?')->execute([$login]);
            banco()->prepare('DELETE FROM viagens WHERE dispositivo = ?')->execute([$login]);
            banco()->prepare('DELETE FROM usuarios WHERE login = ?')->execute([$login]);
            $aviso = "Excluído, com todas as rotas: $login";
        }
    }
}

$lista = usuarios_cadastrados();
$h = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
$rotulos = ['app' => 'O que estiver no celular', 'economico' => 'Econômico (60 s, 100 m)',
    'normal' => 'Normal (15 s, 20 m)', 'detalhado' => 'Detalhado (5 s, 5 m)'];
$seletor = function (string $login) use ($rotulos, $h): string {
    $atual = modo_de($login);
    $opcoes = '';
    foreach ($rotulos as $valor => $rotulo) {
        $opcoes .= '<option value="' . $valor . '"' . ($valor === $atual ? ' selected' : '') . '>' . $h($rotulo) . '</option>';
    }
    return '<label>Modo de rastreamento <select name="modo">' . $opcoes . '</select></label>'
        . '<button class="botao" name="acao" value="modo">Salvar modo</button>';
};
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pessoas</title>
<link rel="stylesheet" href="<?= versao('painel.css') ?>">
</head>
<body class="pagina">
<header class="topo">
  <a class="botao leve" href="index.php">← Mapa</a>
  <h1>Pessoas</h1>
  <a class="botao leve" href="backup.php">Backup</a>
  <a class="botao leve" href="conta.php">Minha conta</a>
  <a class="botao leve" href="sair.php">Sair</a>
</header>
<main class="conteudo">
<?php if ($aviso !== ''): ?>
<p class="aviso" role="status"><?= $h($aviso) ?></p>
<?php endif ?>

<form method="post" class="cartao">
  <h2>Cadastrar pessoa</h2>
  <input type="hidden" name="codigo" value="<?= $codigo ?>">
  <label>Nome <input name="nome" required maxlength="80"></label>
  <label>Usuário (para entrar no app) <input name="login" required maxlength="32" autocapitalize="none" autocomplete="off"></label>
  <label>Senha (12 caracteres ou mais) <input name="senha" required minlength="12" autocomplete="off"></label>
  <label class="linha"><input type="checkbox" name="admin" value="1"> Também é administrador (vê e gerencia todo mundo)</label>
  <button class="botao" name="acao" value="criar">Cadastrar</button>
</form>

<form method="post" class="cartao">
  <input type="hidden" name="codigo" value="<?= $codigo ?>">
  <input type="hidden" name="login" value="<?= $h($eu['login']) ?>">
  <p class="quem"><strong>Seu celular</strong> <span class="suave">@<?= $h($eu['login']) ?></span></p>
  <?= $seletor($eu['login']) ?>
</form>

<h2>Cadastradas (<?= count($lista) ?>)</h2>
<?php foreach ($lista as $p): ?>
<form method="post" class="cartao">
  <input type="hidden" name="codigo" value="<?= $codigo ?>">
  <input type="hidden" name="login" value="<?= $h($p['login']) ?>">
  <p class="quem"><strong><?= $h($p['nome']) ?></strong> <span class="suave">@<?= $h($p['login']) ?></span>
  <?php if (!$p['ativo']): ?><span class="etiqueta">bloqueado</span><?php endif ?>
  <?php if ($p['admin']): ?><span class="etiqueta etiqueta-admin">administrador</span><?php endif ?></p>
  <?= $seletor($p['login']) ?>
  <details>
    <summary>Gerenciar</summary>
    <label>Nova senha <input name="senha" minlength="12" autocomplete="off"></label>
    <button class="botao" name="acao" value="senha">Trocar senha</button>
    <button class="botao leve" name="acao" value="<?= $p['ativo'] ? 'bloquear' : 'liberar' ?>"><?= $p['ativo'] ? 'Bloquear' : 'Liberar' ?></button>
    <button class="botao leve" name="acao" value="<?= $p['admin'] ? 'remover_admin' : 'tornar_admin' ?>"><?= $p['admin'] ? 'Tirar administrador' : 'Tornar administrador' ?></button>
    <label class="linha"><input type="checkbox" name="confirmo" value="1"> Apagar também todas as rotas</label>
    <button class="botao perigo" name="acao" value="excluir">Excluir</button>
  </details>
</form>
<?php endforeach ?>
</main>
</body>
</html>
