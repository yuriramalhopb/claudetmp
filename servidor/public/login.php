<?php
// Página de entrada "bonita". Por baixo, continua sendo a mesma autenticação HTTP de sempre
// (a mesma que o app usa) — só que em vez da caixinha feia do navegador, mostra este formulário
// e entra com HTTP Basic de verdade (navegando para http://usuario:senha@site/index.php), então
// o navegador guarda a credencial exatamente como se você tivesse digitado na caixinha nativa.
declare(strict_types=1);
require __DIR__ . '/../src/app.php';

exigir_https();

// Se o navegador já mandou uma credencial válida (visita anterior), nem mostra o formulário
[$usuario, $senha] = credenciais_da_requisicao();
if ($usuario !== null && validar_credenciais($usuario, $senha) !== null) {
    header('Location: index.php');
    exit;
}

header("Content-Security-Policy: default-src 'self'; script-src 'self'; frame-ancestors 'none'");
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Entrar</title>
<link rel="stylesheet" href="painel.css">
</head>
<body class="entrar">
<form class="cartao caixa" id="form-entrar" autocomplete="on">
  <h1>📍 Painel de rotas</h1>
  <p id="aviso" role="alert" hidden></p>
  <label>Usuário <input id="usuario" required autocapitalize="none" autocomplete="username"></label>
  <label>Senha <input id="senha" type="password" required autocomplete="current-password"></label>
  <button class="botao" type="submit">Entrar</button>
</form>
<script src="login.js"></script>
</body>
</html>
