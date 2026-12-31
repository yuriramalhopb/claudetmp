<!doctype html>
<html lang="pt-BR" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Telão · <?= e($siteName) ?></title>
    <link rel="icon" href="/assets/img/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="tv" data-tv>
    <?php if ($next): ?>
    <section class="tv-slide topo is-on">
        <p class="eyebrow">Próxima trilha</p>
        <h2><?= e($next['title']) ?></h2>
        <p class="lead"><?= e(ucfirst(weekday_br($next['start_at']))) ?>, <?= e(date_br($next['start_at'], true)) ?> · <?= e(trim($next['city'] . ($next['state'] ? ' / ' . $next['state'] : ''))) ?></p>
        <?= $view->partial('countdown', ['start' => $next['start_at']]) ?>
    </section>
    <section class="tv-slide topo">
        <p class="eyebrow">Agenda</p>
        <h2>Vem aí</h2>
        <ul class="tv-list">
            <?php foreach ($upcoming as $ev): ?><li><?= e(date('d/m', strtotime($ev['start_at']))) ?> · <?= e($ev['title']) ?><small><?= e($ev['city']) ?></small></li><?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>
    <?php foreach ($photos as $p): ?>
    <section class="tv-slide">
        <img class="tv-photo" src="<?= e(upload_url('photos', $p['filename'])) ?>" alt="">
        <?php if ($p['caption'] || $p['album_title']): ?><p class="tv-caption"><?= e($p['caption'] ?: $p['album_title']) ?></p><?php endif; ?>
    </section>
    <?php endforeach; ?>
    <?php foreach ($posts as $post): ?>
    <section class="tv-slide">
        <img class="tv-photo" src="<?= e(upload_url('instagram', $post['local_file'])) ?>" alt="">
        <p class="tv-caption">@<?= e($igUsername) ?> · <?= e(excerpt($post['caption'], 90)) ?></p>
    </section>
    <?php endforeach; ?>
    <?php if ($ranking): ?>
    <section class="tv-slide topo">
        <p class="eyebrow">Ranking geral</p>
        <h2>Quem mais rodou</h2>
        <ul class="tv-list">
            <?php foreach ($ranking as $i => $r): ?><li><?= $i + 1 ?>º <img src="<?= e(avatar_url($r)) ?>" alt=""> <?= e(display_name($r)) ?><small><?= (int) $r['trails'] ?> trilhas · <?= (int) $r['km'] ?> km</small></li><?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>
    <section class="tv-slide topo tv-join<?= $next ? '' : ' is-on' ?>">
        <div>
            <p class="eyebrow">Aponte a câmera</p>
            <h2>Entre pra<br>turma</h2>
            <p class="lead">Cadastro de trilheiro pelo celular.</p>
        </div>
        <div class="qr-box" data-qr="<?= e($joinUrl) ?>" data-qr-alt="QR Code para o cadastro" data-qr-cell="10">QR Code</div>
    </section>
    <div class="tv-bar">
        <span><?= e($siteName) ?></span>
        <span>@<?= e($igUsername) ?></span>
        <button type="button" data-fullscreen>Tela cheia</button>
    </div>
    <script src="<?= asset('js/app.js') ?>" defer></script>
    <script src="<?= asset('vendor/qrcode.js') ?>" defer></script>
    <script src="<?= asset('js/qr.js') ?>" defer></script>
</body>
</html>
