<?php
// Cadastro de pessoas (somente administrador).
declare(strict_types=1);
require __DIR__ . '/../src/app.php';

$eu = autenticar();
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

    if ($acao === 'criar') {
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
            banco()->prepare('INSERT INTO usuarios (login, nome, senha_hash) VALUES (?, ?, ?)')
                ->execute([$login, $nome, password_hash($senha, PASSWORD_DEFAULT)]);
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
            banco()->prepare('DELETE FROM usuarios WHERE login = ?')->execute([$login]);
            $aviso = "Excluído, com todas as rotas: $login";
        }
    }
}

$lista = banco()->query('SELECT login, nome, ativo FROM usuarios ORDER BY nome')->fetchAll();
$h = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pessoas</title>
<link rel="stylesheet" href="pessoas.css">
</head>
<body>
<p><a href="index.php">← Voltar ao mapa</a></p>
<h1>Pessoas</h1>
<?php if ($aviso !== ''): ?>
<p class="aviso" role="status"><?= $h($aviso) ?></p>
<?php endif ?>

<h2>Cadastrar</h2>
<form method="post">
  <input type="hidden" name="codigo" value="<?= $codigo ?>">
  <label>Nome <input name="nome" required maxlength="80"></label>
  <label>Usuário (para entrar no app) <input name="login" required maxlength="32" autocapitalize="none" autocomplete="off"></label>
  <label>Senha (12 caracteres ou mais) <input name="senha" required minlength="12" autocomplete="off"></label>
  <button name="acao" value="criar">Cadastrar</button>
</form>

<h2>Cadastradas (<?= count($lista) ?>)</h2>
<?php foreach ($lista as $p): ?>
<form method="post" class="pessoa">
  <input type="hidden" name="codigo" value="<?= $codigo ?>">
  <input type="hidden" name="login" value="<?= $h($p['login']) ?>">
  <strong><?= $h($p['nome']) ?></strong> (<?= $h($p['login']) ?>)<?= $p['ativo'] ? '' : ' — bloqueado' ?>
  <label>Nova senha <input name="senha" minlength="12" autocomplete="off"></label>
  <button name="acao" value="senha">Trocar senha</button>
  <button name="acao" value="<?= $p['ativo'] ? 'bloquear' : 'liberar' ?>"><?= $p['ativo'] ? 'Bloquear' : 'Liberar' ?></button>
  <label class="linha"><input type="checkbox" name="confirmo" value="1"> Apagar também todas as rotas</label>
  <button name="acao" value="excluir">Excluir</button>
</form>
<?php endforeach ?>
</body>
</html>
