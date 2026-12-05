<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Entrar · <?= e(env('APP_NAME', 'AlterarAD')) ?></title>
<script src="<?= e(url('/assets/theme.js')) ?>"></script>
<link rel="stylesheet" href="<?= e(url('/assets/app.css')) ?>">
</head>
<body class="login-body">
<main class="login">
  <div class="login-brand">
    <svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path d="M12 2 3 6v6c0 5.2 3.8 9.4 9 10 5.2-.6 9-4.8 9-10V6l-9-4Zm0 4.2 2.6 5.3 5.4.8-3.9 3.8.9 5.4L12 19l-5 2.5.9-5.4L4 12.3l5.4-.8L12 6.2Z" fill="currentColor"/></svg>
    <div><strong>AlterarAD</strong><span>Gestão de perfil do Active Directory</span></div>
  </div>
  <form method="post" action="<?= e(url('/login')) ?>" class="card login-card" autocomplete="off">
    <?= csrf_field() ?>
    <h1>Entrar</h1>
    <p class="muted">Use seu usuário e senha do domínio. O acesso depende de estar nos grupos <b>N2</b> (consulta e altera usuários) ou <b>N3</b> (acesso total) do AD.</p>
    <?php foreach (\App\Core\Session::pullFlash() as [$t, $m]): ?><div class="flash flash-<?= e($t) ?>"><?= e($m) ?></div><?php endforeach; ?>
    <?php if ($error): ?><div class="flash flash-err" role="alert"><?= e($error) ?></div><?php endif; ?>
    <label>Usuário<input name="login" value="<?= e($login) ?>" placeholder="logon ou logon@dominio" required autofocus autocomplete="username"></label>
    <label>Senha<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn btn-primary" type="submit">Entrar</button>
    <p class="muted small">Sua senha é validada direto no AD e nunca é armazenada.</p>
  </form>
</main>
</body>
</html>
