<?php
/** @var string $content */
$nav = $nav ?? '';
$icons = [
    'dashboard' => '<path d="M3 13h8V3H3v10Zm0 8h8v-6H3v6Zm10 0h8V11h-8v10Zm0-18v6h8V3h-8Z"/>',
    'users' => '<path d="M16 11a4 4 0 1 0-8 0 4 4 0 0 0 8 0Zm-12 9c0-3.3 3.6-5 8-5s8 1.7 8 5v1H4v-1Z"/>',
    'audit' => '<path d="M12 2 4 5v6c0 5 3.4 9.7 8 11 4.6-1.3 8-6 8-11V5l-8-3Zm-1 14-4-4 1.4-1.4L11 13.2l4.6-4.6L17 10l-6 6Z"/>',
    'notify' => '<path d="M12 22a2.5 2.5 0 0 0 2.5-2.5h-5A2.5 2.5 0 0 0 12 22Zm7-6V11a7 7 0 0 0-5.5-6.8V3.5a1.5 1.5 0 0 0-3 0v.7A7 7 0 0 0 5 11v5l-2 2v1h18v-1l-2-2Z"/>',
];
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
<aside class="rail" aria-label="Menu principal">
  <a class="rail-logo" href="<?= e(url('/')) ?>" title="AlterarAD"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M12 2 3 6v6c0 5.2 3.8 9.4 9 10 5.2-.6 9-4.8 9-10V6l-9-4Zm0 4.2 2.6 5.3 5.4.8-3.9 3.8.9 5.4L12 19l-5 2.5.9-5.4L4 12.3l5.4-.8L12 6.2Z" fill="currentColor"/></svg></a>
  <nav>
  <?php foreach ($items as $key => [$href, $label]): ?>
    <a href="<?= e(url($href)) ?>" class="rail-link<?= $nav === $key ? ' on' : '' ?>" data-tip="<?= e($label) ?>" aria-label="<?= e($label) ?>"<?= $nav === $key ? ' aria-current="page"' : '' ?>>
      <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="currentColor"><?= $icons[$key] ?></svg>
    </a>
  <?php endforeach; ?>
  </nav>
</aside>
<div class="shell">
  <header class="top">
    <div>
      <div class="crumb"><?= e(env('APP_NAME', 'AlterarAD')) ?> · Active Directory</div>
      <h1><?= e($title ?? '') ?></h1>
    </div>
    <div class="top-r">
      <form class="top-search" action="<?= e(url('/usuarios')) ?>" method="get" role="search">
        <input type="search" name="q" placeholder="Buscar usuário…" aria-label="Buscar usuário" autocomplete="off">
      </form>
      <button type="button" class="icon-btn" id="theme-toggle" aria-label="Alternar tema claro/escuro" title="Tema">◐</button>
      <?php if ($user ?? null): ?>
      <div class="me">
        <span class="lvl lvl-<?= e(strtolower($user['level'])) ?>" title="<?= $user['level'] === 'N2' ? 'Consulta e altera' : 'Somente consulta' ?>"><?= e($user['level']) ?></span>
        <span class="me-name"><?= e($user['name']) ?></span>
        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="link-btn" type="submit">Sair</button></form>
      </div>
      <?php endif; ?>
    </div>
  </header>
  <main>
    <?php foreach (\App\Core\Session::pullFlash() as [$t, $m]): ?>
      <div class="flash flash-<?= e($t) ?>" role="status"><?= e($m) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
  </main>
  <footer class="foot">Todas as ações ficam registradas em trilha de auditoria encadeada e são avisadas por e-mail.</footer>
</div>
<script src="<?= e(url('/assets/app.js')) ?>" defer></script>
</body>
</html>
