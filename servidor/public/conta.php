<?php
// Cada pessoa troca a própria senha aqui (o administrador do config.php não, porque a senha dele
// fica no arquivo, não no banco — ele continua editando o config.php direto).
declare(strict_types=1);
require __DIR__ . '/../src/app.php';

$eu = autenticar_painel();
$ehAdminDoArquivo = $eu['login'] === strtolower((string) config()['usuario']);
header("Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'");
$codigo = hash_hmac('sha256', 'csrf-conta', (string) config()['senha']) . substr(hash('sha256', $eu['login']), 0, 8);
$aviso = '';

if (!$ehAdminDoArquivo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $campo = static fn (string $k): string => is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
    if (!hash_equals($codigo, $campo('codigo'))) {
        erro(403, 'Formulário expirado. Volte e recarregue a página.');
    }
    $atual = $campo('senha_atual');
    $nova = $campo('senha_nova');
    $q = banco()->prepare('SELECT senha_hash FROM usuarios WHERE login = ?');
    $q->execute([$eu['login']]);
    $hash = $q->fetchColumn();
    if (!is_string($hash) || !password_verify($atual, $hash)) {
        sleep(1); // atrasa tentativas de adivinhação
        $aviso = 'Senha atual incorreta.';
    } elseif (strlen($nova) < 12) {
        $aviso = 'A nova senha precisa de 12 caracteres ou mais.';
    } else {
        banco()->prepare('UPDATE usuarios SET senha_hash = ? WHERE login = ?')
            ->execute([password_hash($nova, PASSWORD_DEFAULT), $eu['login']]);
        $aviso = 'Senha trocada com sucesso.';
    }
}
$h = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Minha conta</title>
<link rel="stylesheet" href="<?= versao('painel.css') ?>">
</head>
<body class="pagina">
<header class="topo">
  <a class="botao leve" href="index.php">← Mapa</a>
  <h1>Minha conta</h1>
  <a class="botao leve" href="sair.php">Sair</a>
</header>
<main class="conteudo">
<?php if ($aviso !== ''): ?>
<p class="aviso" role="status"><?= $h($aviso) ?></p>
<?php endif ?>

<p class="suave">Usuário: <strong>@<?= $h($eu['login']) ?></strong></p>

<?php if ($ehAdminDoArquivo): ?>
<div class="cartao">
  <p>Sua senha é a do <code>config.php</code> — troque editando esse arquivo na hospedagem
  (linha <code>'senha' =&gt; ...</code>), não por aqui.</p>
</div>
<?php else: ?>
<form method="post" class="cartao">
  <h2>Trocar minha senha</h2>
  <input type="hidden" name="codigo" value="<?= $codigo ?>">
  <label>Senha atual <input name="senha_atual" type="password" required autocomplete="current-password"></label>
  <label>Nova senha (12 caracteres ou mais) <input name="senha_nova" type="password" required minlength="12" autocomplete="new-password"></label>
  <button class="botao" type="submit">Trocar senha</button>
</form>
<?php endif ?>
</main>
</body>
</html>
