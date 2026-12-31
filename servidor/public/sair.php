<?php
// Sair de verdade: destrói a sessão. Sem HTTP Basic envolvido, nunca aparece nenhuma
// caixinha do navegador aqui.
declare(strict_types=1);
require __DIR__ . '/../src/app.php';

exigir_https();
iniciar_sessao();
$_SESSION = [];
session_destroy();
setcookie(session_name(), '', time() - 3600, '/');
header('Location: login.php');
