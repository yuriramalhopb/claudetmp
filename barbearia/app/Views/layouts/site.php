<?php
/** @var string $content */
$shop = (string)setting('shop_name');
$brand = preg_match('/^#[0-9a-fA-F]{6}$/', (string)setting('brand_color')) ? setting('brand_color') : '#c9a24b';
$wa = (string)setting('shop_whatsapp', '');
?><!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
  <meta name="base-url" content="<?= e(base_path_url()) ?>">
  <meta name="theme-color" content="#0f0f10">
  <title><?= e(($title ?? '') !== '' && ($title ?? '') !== $shop ? $title . ' — ' . $shop : $shop) ?></title>
  <meta name="description" content="<?= e((string)setting('shop_tagline')) ?>">
  <link rel="icon" href="<?= e(url('assets/img/icon.png')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
  <style>:root{--brand:<?= e($brand) ?>}</style>
  <script defer src="<?= e(asset('js/app.js')) ?>"></script>
</head>
<body>
<header class="site-header">
  <div class="container">
    <a class="logo" href="<?= e(url('/')) ?>"><span class="mark"></span><?= e($shop) ?></a>
    <nav class="site-nav">
      <a class="hide-sm" href="<?= e(url('/#servicos')) ?>">Serviços</a>
      <a class="hide-sm" href="<?= e(url('/#equipe')) ?>">Equipe</a>
      <a class="hide-sm" href="<?= e(url('/#contato')) ?>">Contato</a>
      <a class="btn btn-primary btn-sm" href="<?= e(url('/agendar')) ?>">Agendar</a>
    </nav>
  </div>
</header>
<main>
  <div class="container"><?php partial('partials/flash'); ?></div>
  <?= $content ?>
</main>
<footer class="site-footer">
  <div class="container row between">
    <div>© <?= date('Y') ?> <?= e($shop) ?> · <a href="<?= e(url('/privacidade')) ?>">Privacidade</a></div>
    <div class="row">
      <a href="<?= e(url('/login')) ?>">Área da equipe</a>
      <?php if (is_app()): ?><a href="app://config">Trocar servidor</a><?php endif; ?>
    </div>
  </div>
</footer>
<?php if ($wa !== ''): ?>
  <a class="wa-float" href="<?= e(wa_link($wa, 'Olá! Vim pelo site da ' . $shop . '.')) ?>" target="_blank" rel="noopener">WhatsApp</a>
<?php endif; ?>
</body>
</html>
