<?php
/** @var string $content */
$nav = $nav ?? '';
$bare = $bare ?? false;
$demo = env('AD_DRIVER', 'ldap') === 'mock';
$icons = [
    'dashboard' => '<path d="M3 3h8v10H3V3Zm10 0h8v6h-8V3ZM3 15h8v6H3v-6Zm10-4h8v10h-8V11Z"/>',
    'users' => '<path d="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm8 0a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM2 20c0-3.3 3.1-5 7-5s7 1.7 7 5v1H2v-1Zm15.2-4.9c2.9.2 4.8 1.6 4.8 4.4V21h-4v-1c0-1.8-.4-3.3-.8-4.9Z"/>',
    'audit' => '<path d="M12 2 4 5v6c0 5 3.4 9.7 8 11 4.6-1.3 8-6 8-11V5l-8-3Zm-1 14-4-4 1.4-1.4L11 13.2l4.6-4.6L17 10l-6 6Z"/>',
    'notify' => '<path d="M12 22a2.5 2.5 0 0 0 2.5-2.5h-5A2.5 2.5 0 0 0 12 22Zm7-6V11a7 7 0 0 0-5.5-6.8V3.5a1.5 1.5 0 0 0-3 0v.7A7 7 0 0 0 5 11v5l-2 2v1h18v-1l-2-2Z"/>',
];
$groups = [
    'Monitoramento' => [['dashboard', '/', 'Visão geral']],
    'Diretório' => [['users', '/usuarios', 'Usuários']],
    'Governança' => [['audit', '/auditoria', 'Auditoria'], ['notify', '/notificacoes', 'Notificações']],
];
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
<header class="appbar">
  <a class="brand" href="<?= e(url('/')) ?>"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M12 2 3 6v6c0 5.2 3.8 9.4 9 10 5.2-.6 9-4.8 9-10V6l-9-4Zm-1 14-4-4 1.4-1.4L11 13.2l4.6-4.6L17 10l-6 6Z" fill="currentColor"/></svg><span>AlterarAD</span></a>
  <?php if ($demo): ?><span class="env-badge" title="Dados fictícios: não está ligado a um AD real">DEMONSTRAÇÃO</span><?php endif; ?>
  <form class="app-search" action="<?= e(url('/usuarios')) ?>" method="get" role="search">
    <input type="search" name="q" placeholder="Buscar usuário por nome, logon ou e-mail" aria-label="Buscar usuário" autocomplete="off">
  </form>
  <div class="appbar-r">
    <button type="button" class="icon-btn" id="theme-toggle" aria-label="Alternar tema claro/escuro" title="Tema">◐</button>
    <?php if ($user ?? null): ?>
    <div class="me">
      <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1) . mb_substr((string) strrchr(' ' . $user['name'], ' '), 1, 1))) ?></span>
      <span class="me-txt"><b><?= e($user['name']) ?></b><span class="lvl lvl-<?= e(strtolower($user['level'])) ?>"><?= $user['level'] === 'N3' ? 'N3 · Acesso total' : 'N2 · Altera usuários' ?></span></span>
      <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="signout" type="submit" title="Encerrar sessão">Sair</button></form>
    </div>
    <?php endif; ?>
  </div>
</header>
<div class="frame">
  <nav class="sidenav" aria-label="Menu principal">
    <?php foreach ($groups as $g => $items): ?>
      <div class="nav-group"><div class="nav-h"><?= e($g) ?></div>
      <?php foreach ($items as [$key, $href, $label]): ?>
        <a href="<?= e(url($href)) ?>" class="nav-i<?= $nav === $key ? ' on' : '' ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>>
          <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" fill="currentColor"><?= $icons[$key] ?></svg><span><?= e($label) ?></span></a>
      <?php endforeach; ?></div>
    <?php endforeach; ?>
  </nav>
  <main class="content">
    <?php if (!$bare): ?>
    <div class="page-head">
      <div class="crumb"><a href="<?= e(url('/')) ?>">Início</a> / <?= e($title ?? '') ?></div>
      <h1><?= e($title ?? '') ?></h1>
    </div>
    <?php endif; ?>
    <?php foreach (\App\Core\Session::pullFlash() as [$t, $m]): ?>
      <div class="flash flash-<?= e($t) ?>" role="status"><?= e($m) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
    <footer class="foot">Todas as ações ficam registradas em trilha de auditoria encadeada e são avisadas por e-mail.</footer>
  </main>
</div>
<script src="<?= e(url('/assets/app.js')) ?>" defer></script>
</body>
</html>
