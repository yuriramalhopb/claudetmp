<section class="page-head">
    <div class="container">
        <p class="breadcrumb"><a href="/trilhas-gravadas">Trilhas da galera</a></p>
        <h1><?= e($trail['title']) ?></h1>
        <p class="lead">Gravada por <a href="/trilheiros/<?= (int) $trail['user_id'] ?>"><?= e(display_name($trail)) ?></a> em <?= e(date_br($trail['recorded_at'])) ?>.</p>
        <?php if ($trail['status'] !== 'approved'): ?><div class="notice notice-warning">Esta trilha está aguardando a aprovação da organização. Por enquanto só você e os administradores a veem.</div><?php endif; ?>
    </div>
</section>
<section class="section">
    <div class="container">
        <div class="facts">
            <div class="fact"><span><?= icon('route') ?>Distância</span><b><?= e(number_format((float) $trail['km'], 1, ',', '.')) ?> km</b></div>
            <?php if ($trail['duration_s']): ?><div class="fact"><span><?= icon('clock') ?>Tempo total</span><b><?= e(duration_br((int) $trail['duration_s'])) ?></b></div><?php endif; ?>
            <?php if ($trail['moving_s']): ?><div class="fact"><span><?= icon('flag') ?>Em movimento</span><b><?= e(duration_br((int) $trail['moving_s'])) ?></b></div><?php endif; ?>
            <div class="fact"><span><?= icon('mountain') ?>Subida</span><b><?= (int) $trail['elevation'] ?> m</b></div>
        </div>
        <?php if ($trail['description']): ?><p class="lead"><?= nl2br_e($trail['description']) ?></p><?php endif; ?>
        <?php if ($canMap): ?>
            <div class="track-map tall" data-track="<?= e((string) $trail['track_json']) ?>" aria-label="Mapa do percurso"></div>
            <?= App\Services\Gpx::elevationSvg($points, (float) $trail['km']) ?>
            <p class="hint">O começo e o fim da gravação não aparecem no mapa, para proteger a privacidade de quem gravou.</p>
        <?php else: ?>
            <p class="empty">O mapa e o arquivo GPX ficam disponíveis para trilheiros cadastrados. <a href="<?= $auth->check() ? '/minha-conta' : '/entrar' ?>"><?= $auth->check() ? 'Ver meu cadastro' : 'Entrar' ?></a></p>
        <?php endif; ?>
        <div class="actions">
            <?php if ($canMap): ?><a class="btn btn-primary" href="/trilhas-gravadas/<?= (int) $trail['id'] ?>/percurso.gpx">Baixar GPX (Wikiloc, Strava, OsmAnd…)</a><?php endif; ?>
            <?php if ($canMap): ?><button class="btn btn-ghost" type="button" data-share-file="/trilhas-gravadas/<?= (int) $trail['id'] ?>/percurso.gpx">Enviar o arquivo para outro app</button><?php endif; ?>
            <button class="btn btn-ghost" type="button" data-share data-title="<?= e($trail['title']) ?>">Compartilhar link</button>
            <?php if ($canDelete): ?>
                <form method="post" action="/trilhas-gravadas/<?= (int) $trail['id'] ?>/excluir" class="inline-form" data-confirm="Excluir esta trilha?">
                    <?= $csrf->field() ?><button class="btn btn-danger" type="submit">Excluir</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
