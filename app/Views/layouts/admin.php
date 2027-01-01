<!doctype html>
<html lang="pt-BR" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e(($title ?? 'Painel') . ' · Admin · ' . $siteName) ?></title>
<?= $view->partial('pwa-head') ?>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<?php foreach ($styles ?? [] as $href): ?>    <link rel="stylesheet" href="<?= asset($href) ?>">
<?php endforeach; ?>
</head>
<body class="admin">
<div class="admin-shell">
    <aside class="admin-side no-print">
        <a class="brand" href="/admin"><?= $view->partial('logo', ['size' => 36]) ?><span>Painel</span></a>
        <nav>
            <a class="<?= $currentPath === '/admin' ? 'is-active' : '' ?>" href="/admin"><?= icon('home') ?> Visão geral</a>
            <a class="<?= active($currentPath, '/admin/trilheiros') ?>" href="/admin/trilheiros"><?= icon('users') ?> Trilheiros</a>
            <a class="<?= active($currentPath, '/admin/eventos') ?>" href="/admin/eventos"><?= icon('calendar') ?> Eventos</a>
            <a class="<?= active($currentPath, '/admin/termo') ?>" href="/admin/termo"><?= icon('book') ?> Termo</a>
            <a class="<?= active($currentPath, '/admin/gravadas') ?>" href="/admin/gravadas"><?= icon('route') ?> Gravadas</a>
            <a class="<?= active($currentPath, '/admin/galeria') ?>" href="/admin/galeria"><?= icon('image') ?> Galeria</a>
            <a class="<?= active($currentPath, '/admin/instagram') ?>" href="/admin/instagram"><?= icon('camera') ?> Instagram</a>
            <a class="<?= active($currentPath, '/admin/mensagens') ?>" href="/admin/mensagens"><?= icon('mail') ?> Mensagens</a>
            <a class="<?= active($currentPath, '/admin/auditoria') ?>" href="/admin/auditoria"><?= icon('shield') ?> Auditoria</a>
            <a class="<?= active($currentPath, '/admin/aparencia') ?>" href="/admin/aparencia"><?= icon('mountain') ?> Aparência</a>
            <a class="<?= active($currentPath, '/admin/sistema') ?>" href="/admin/sistema"><?= icon('gear') ?> Sistema</a>
            <hr>
            <a href="/">← Ver site</a>
            <form method="post" action="/sair"><?= $csrf->field() ?><button class="link-btn" type="submit">Sair</button></form>
        </nav>
    </aside>
    <div class="admin-main">
        <?= $view->partial('flash', ['flashes' => $flashes ?? []]) ?>
        <div class="admin-content">
            <?= $content ?>
        </div>
    </div>
</div>
<script src="<?= asset('js/app.js') ?>" defer></script>
<?php foreach ($scripts ?? [] as $src): ?><script src="<?= asset($src) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
