<?php
/** @var string $content */
$nav = $nav ?? '';
$bare = $bare ?? false;
$items = ['dashboard' => ['/', 'Painel'], 'users' => ['/usuarios', 'Usuários'], 'audit' => ['/auditoria', 'Auditoria'], 'notify' => ['/notificacoes', 'Notificações']];
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($title ?? 'AlterarAD') ?> · <?= e(env('APP_NAME', 'AlterarAD')) ?></title>
<script src="<?= e(url('/assets/theme.js')) ?>"></script>
<link rel="stylesheet" href="<?= e(url('/assets/app.css')) ?>">
</head>
<body>
<header class="topnav">
  <div class="topnav-in">
    <a class="brand" href="<?= e(url('/')) ?>"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 2 3 6v6c0 5.2 3.8 9.4 9 10 5.2-.6 9-4.8 9-10V6l-9-4Zm-1 14-4-4 1.4-1.4L11 13.2l4.6-4.6L17 10l-6 6Z" fill="currentColor"/></svg><span>Alterar<b>AD</b></span></a>
    <nav class="tabs" aria-label="Menu principal">
      <?php foreach ($items as $key => [$href, $label]): ?>
        <a href="<?= e(url($href)) ?>" class="<?= $nav === $key ? 'on' : '' ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="top-r">
      <form class="top-search" action="<?= e(url('/usuarios')) ?>" method="get" role="search">
        <input type="search" name="q" placeholder="Buscar usuário…" aria-label="Buscar usuário" autocomplete="off">
      </form>
      <button type="button" class="icon-btn" id="theme-toggle" aria-label="Alternar tema claro/escuro" title="Tema">◐</button>
      <?php if ($user ?? null): ?>
      <div class="me">
        <span class="lvl lvl-<?= e(strtolower($user['level'])) ?>" title="<?= $user['level'] === 'N3' ? 'Acesso total' : 'Consulta e altera usuários' ?>"><?= e($user['level']) ?></span>
        <span class="me-name"><?= e($user['name']) ?></span>
        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="link-btn" type="submit">Sair</button></form>
      </div>
      <?php endif; ?>
    </div>
  </div>
</header>
<main class="page">
  <?php if (!$bare): ?>
  <div class="page-head">
    <div class="crumb"><?= e(env('APP_NAME', 'AlterarAD')) ?> · Active Directory</div>
    <h1><?= e($title ?? '') ?></h1>
  </div>
  <?php endif; ?>
  <?php foreach (\App\Core\Session::pullFlash() as [$t, $m]): ?>
    <div class="flash flash-<?= e($t) ?>" role="status"><?= e($m) ?></div>
  <?php endforeach; ?>
  <?= $content ?>
</main>
<footer class="foot">Todas as ações ficam registradas em trilha de auditoria encadeada e são avisadas por e-mail.</footer>
<script src="<?= e(url('/assets/app.js')) ?>" defer></script>
</body>
</html>
