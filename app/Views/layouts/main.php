<?php /** @var \App\Core\View $view */
$is = fn (string ...$prefixes) => array_filter($prefixes, fn ($p) => active($currentPath, $p) !== '') ? ' is-active' : '';
?>
<!doctype html>
<html lang="pt-BR" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <script nonce="<?= e($nonce) ?>">document.documentElement.classList.add('js')</script>
    <title><?= e(($title ?? '') !== '' ? $title . ' · ' . $siteName : $siteName) ?></title>
    <meta name="description" content="<?= e($metaDescription ?? 'Ducks Offroad — turma de trilha de moto. Agenda de trilhas, galeria de fotos, Instagram e cadastro de trilheiros.') ?>">
    <?php $canonical = $app->config->get('app.url') . ($currentPath === '/' ? '/' : $currentPath); ?>
    <link rel="canonical" href="<?= e($canonical) ?>">
    <?php if (!empty($noindex) || preg_match('#^/(minha-conta|entrar|cadastro|esqueci-senha|redefinir-senha)#', $currentPath)): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:description" content="<?= e($metaDescription ?? 'Ducks Offroad — turma de trilha de moto.') ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta property="og:title" content="<?= e($title ?? $siteName) ?>">
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:type" content="website">
    <meta property="og:image" content="<?= e(!empty($ogImage) ? $ogImage : $app->config->get('app.url') . '/assets/icons/icon-512.png') ?>">
    <?php if (!empty($jsonLd)): ?><script type="application/ld+json" nonce="<?= e($nonce) ?>"><?= json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script><?php endif; ?>
<?= $view->partial('pwa-head') ?>
    <meta name="csrf-token" content="<?= e($csrf->token()) ?>">
    <?php if ($auth->isApproved() && $vapidPublicKey !== ''): ?><meta name="vapid-key" content="<?= e($vapidPublicKey) ?>"><?php endif; ?>
    <link rel="preload" href="/assets/fonts/barlow-condensed-900-italic.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<?php foreach ($styles ?? [] as $href): ?>    <link rel="stylesheet" href="<?= asset($href) ?>">
<?php endforeach; ?>
</head>
<body>
<a class="skip-link" href="#conteudo">Pular para o conteúdo</a>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="/" aria-label="<?= e($siteName) ?> - início">
            <?= $view->partial('logo', ['size' => 46]) ?>
            <span><?= e($siteName) ?></span>
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="menu" data-nav-toggle>
            <span></span><span></span><span></span><span class="sr-only">Menu</span>
        </button>
        <nav id="menu" class="main-nav" aria-label="Principal">
            <a class="nav-top<?= active($currentPath, '/') ?>" href="/">Início</a>
            <div class="nav-group">
                <button class="nav-top<?= $is('/agenda', '/trilhas-do-ano', '/mapa', '/trilhas-gravadas') ?>" type="button" aria-expanded="false" data-menu>Trilhas</button>
                <div class="nav-drop">
                    <a class="<?= active($currentPath, '/agenda') ?>" href="/agenda"><?= icon('flag') ?> Próximas trilhas</a>
                    <a class="<?= active($currentPath, '/trilhas-do-ano') ?>" href="/trilhas-do-ano"><?= icon('calendar') ?> Calendário <?= date('Y') ?></a>
                    <a class="<?= active($currentPath, '/mapa') ?>" href="/mapa"><?= icon('map') ?> Mapa das trilhas</a>
                    <a class="<?= active($currentPath, '/trilhas-gravadas') ?>" href="/trilhas-gravadas"><?= icon('route') ?> Trilhas da galera</a>
                    <?php if ($auth->isApproved()): ?><a href="/agenda/sugerir"><?= icon('plus') ?> Sugerir trilha</a><?php endif; ?>
                </div>
            </div>
            <div class="nav-group">
                <button class="nav-top<?= $is('/galeria', '/fotos', '/instagram') ?>" type="button" aria-expanded="false" data-menu>Fotos</button>
                <div class="nav-drop">
                    <a class="<?= active($currentPath, '/galeria') ?>" href="/galeria"><?= icon('image') ?> Galeria</a>
                    <a class="<?= active($currentPath, '/instagram') ?>" href="/instagram"><?= icon('camera') ?> Instagram</a>
                    <?php if ($auth->isApproved()): ?><a href="/galeria/enviar"><?= icon('plus') ?> Enviar fotos</a><?php endif; ?>
                </div>
            </div>
            <div class="nav-group">
                <button class="nav-top<?= $is('/sobre', '/trilheiros', '/ranking', '/guia') ?>" type="button" aria-expanded="false" data-menu>A turma</button>
                <div class="nav-drop">
                    <a class="<?= active($currentPath, '/sobre') ?>" href="/sobre"><?= icon('mountain') ?> Nossa história</a>
                    <a class="<?= active($currentPath, '/trilheiros') ?>" href="/trilheiros"><?= icon('users') ?> Trilheiros</a>
                    <a class="<?= active($currentPath, '/ranking') ?>" href="/ranking"><?= icon('trophy') ?> Ranking</a>
                    <a class="<?= active($currentPath, '/guia') ?>" href="/guia"><?= icon('book') ?> Guia do trilheiro</a>
                </div>
            </div>
            <a class="nav-top<?= active($currentPath, '/contato') ?>" href="/contato">Contato</a>
            <button class="link-btn install-btn" type="button" data-install hidden>Instalar app</button>
            <button class="link-btn push-btn" type="button" data-push-toggle hidden title="Notificações no celular"><?= icon('bell') ?> <span class="push-label">Ativar avisos</span></button>
            <span class="nav-sep"></span>
            <?php if ($auth->check()): ?>
                <div class="nav-group">
                    <button class="nav-top nav-user<?= $is('/minha-conta') ?>" type="button" aria-expanded="false" data-menu>
                        <img src="<?= e(avatar_url($auth->user())) ?>" alt="">
                        <span><?= e(display_name($auth->user())) ?></span>
                    </button>
                    <div class="nav-drop right">
                        <a href="/minha-conta"><?= icon('user') ?> Minha conta</a>
                        <?php if ($auth->isAdmin()): ?><a href="/admin"><?= icon('gear') ?> Painel</a><?php endif; ?>
                        <form method="post" action="/sair" class="inline-form"><?= $csrf->field() ?><button class="link-btn" type="submit"><?= icon('logout') ?> Sair</button></form>
                    </div>
                </div>
            <?php else: ?>
                <a class="nav-top<?= active($currentPath, '/entrar') ?>" href="/entrar">Entrar</a>
                <a class="btn btn-sm btn-primary" href="/cadastro">Quero ser trilheiro</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?= $view->partial('flash', ['flashes' => $flashes ?? []]) ?>

<main id="conteudo">
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="stripes" aria-hidden="true"></div>
    <div class="container">
        <p class="footer-word" aria-hidden="true"><?= e($siteName) ?></p>
        <div class="footer-grid">
            <div>
                <a class="brand" href="/"><?= $view->partial('logo', ['size' => 40]) ?><span><?= e($siteName) ?></span></a>
                <p class="muted">Turma de trilha de moto. Barro, poeira, amizade e respeito à natureza.</p>
            </div>
            <div>
                <h4>Trilhas</h4>
                <a href="/agenda">Próximas trilhas</a>
                <a href="/trilhas-do-ano">Calendário <?= date('Y') ?></a>
                <a href="/mapa">Mapa das trilhas</a>
                <a href="/trilhas-gravadas">Trilhas da galera</a>
                <a href="/guia">Guia do trilheiro</a>
            </div>
            <div>
                <h4>A turma</h4>
                <a href="/sobre">Nossa história</a>
                <a href="/galeria">Galeria</a>
                <a href="/ranking">Ranking</a>
                <a href="/telao">Modo telão</a>
            </div>
            <div>
                <h4>Siga a gente</h4>
                <a href="https://www.instagram.com/<?= e($igUsername) ?>/" target="_blank" rel="noopener noreferrer">@<?= e($igUsername) ?></a>
                <a href="/contato">Fale com a turma</a>
                <a href="/instalar">Instalar o app</a>
                <a href="/privacidade">Privacidade (LGPD)</a>
            </div>
        </div>
        <div class="footer-bottom">© <?= date('Y') ?> <?= e($siteName) ?>. Pilote com responsabilidade — use equipamento de proteção.</div>
    </div>
</footer>

<nav class="tabbar" aria-label="Atalhos">
    <a class="<?= active($currentPath, '/') ?>" href="/"><?= icon('home') ?>Início</a>
    <a class="<?= $is('/agenda', '/trilhas-do-ano', '/mapa', '/trilhas-gravadas') ?>" href="/agenda"><?= icon('flag') ?>Trilhas</a>
    <a class="<?= $is('/galeria', '/fotos') ?>" href="/galeria"><?= icon('image') ?>Fotos</a>
    <a class="<?= active($currentPath, '/ranking') ?>" href="/ranking"><?= icon('trophy') ?>Ranking</a>
    <a class="<?= $is('/minha-conta', '/entrar') ?>" href="<?= $auth->check() ? '/minha-conta' : '/entrar' ?>"><?= icon('user') ?><?= $auth->check() ? 'Conta' : 'Entrar' ?></a>
</nav>

<div class="ios-install" data-ios-install hidden>
    <img src="/assets/icons/apple-touch-icon.png" alt="" width="44" height="44">
    <p><strong>Instale o app Ducks</strong><br>Toque em <span class="ios-share" aria-label="Compartilhar"><?= icon('share') ?></span> <em>Compartilhar</em> e depois em <em>Adicionar à Tela de Início</em>.</p>
    <button type="button" class="flash-close" data-ios-close aria-label="Fechar">×</button>
</div>

<div class="lightbox" data-lightbox hidden>
    <button class="lb-close" type="button" data-lb-close aria-label="Fechar">×</button>
    <button class="lb-prev" type="button" data-lb-prev aria-label="Anterior">‹</button>
    <figure><img alt="" data-lb-img><figcaption><span data-lb-caption></span> <a class="lb-link" data-lb-link hidden>Curtir, comentar e marcar</a></figcaption></figure>
    <button class="lb-next" type="button" data-lb-next aria-label="Próxima">›</button>
</div>

<script src="<?= asset('js/app.js') ?>" defer></script>
<?php foreach ($scripts ?? [] as $src): ?><script src="<?= asset($src) ?>" defer></script>
<?php endforeach; ?>
<?php if (!empty($instagramEmbed)): ?>
<script async src="https://www.instagram.com/embed.js" nonce="<?= e($nonce) ?>"></script>
<?php endif; ?>
</body>
</html>
