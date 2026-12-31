<?php
// "Sair" do HTTP Basic não existe de verdade (quem guarda a credencial é o navegador). O jeito
// que funciona: chegar aqui com uma credencial inválida de propósito (ver url_sair()) e responder
// com o mesmo desafio 401 de sempre — isso faz o navegador substituir a credencial de verdade que
// tinha guardado por essa, inválida, "esquecendo" o login. Depois, manda para a tela de entrar.
declare(strict_types=1);
require __DIR__ . '/../src/app.php';

exigir_https();
header('Cache-Control: no-store');
header('WWW-Authenticate: Basic realm="Rastreador", charset="UTF-8"');
http_response_code(401);
?>
<!doctype html>
<meta charset="utf-8">
<meta http-equiv="refresh" content="0; url=login.php">
<p>Saindo…</p>
