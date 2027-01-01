<?php
// Login de verdade, com sessão (cookie) — nada de HTTP Basic aqui. O app continua usando
// HTTP Basic à parte (pos.php), isso não muda em nada para ele.
declare(strict_types=1);
require __DIR__ . '/../src/app.php';

exigir_https();
iniciar_sessao();

if (isset($_SESSION['login'])) {
    header('Location: index.php');
    exit;
}

$usuario = '';
$aviso = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = is_string($_POST['usuario'] ?? null) ? trim($_POST['usuario']) : '';
    $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
    $eu = validar_credenciais($usuario, $senha);
    if ($eu === null) {
        sleep(1); // atrasa tentativas de adivinhação
        $aviso = 'Usuário ou senha incorretos.';
    } else {
        session_regenerate_id(true);
        $_SESSION['login'] = $eu['login'];
        header('Location: index.php');
        exit;
    }
}
header("Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'");
$h = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Entrar</title>
<link rel="stylesheet" href="<?= versao('painel.css') ?>">
</head>
<body class="entrar">
<form class="cartao caixa" method="post">
  <h1>📍 Painel de rotas</h1>
  <?php if ($aviso !== ''): ?><p id="aviso" role="alert"><?= $h($aviso) ?></p><?php endif ?>
  <label>Usuário <input name="usuario" required autocapitalize="none" autocomplete="username" value="<?= $h($usuario) ?>"></label>
  <label>Senha <input name="senha" type="password" required autocomplete="current-password"></label>
  <button class="botao" type="submit">Entrar</button>
</form>
</body>
</html>
