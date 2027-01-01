<?php /** @var array $trail */ ?>
<article class="rec-card">
    <a class="rec-shape" href="/trilhas-gravadas/<?= (int) $trail['id'] ?>" tabindex="-1" aria-hidden="true">
        <?php $shape = $auth->isApproved() ? App\Services\Gpx::shapeSvg(json_decode((string) $trail['track_json'], true) ?: []) : ''; ?>
        <?= $shape !== '' ? $shape : icon('route') ?>
    </a>
    <div class="rec-body">
        <h3><a href="/trilhas-gravadas/<?= (int) $trail['id'] ?>"><?= e($trail['title']) ?></a></h3>
        <p class="meta">
            <span><?= icon('route') ?><?= e(number_format((float) $trail['km'], 1, ',', '.')) ?> km</span>
            <?php if ($trail['duration_s']): ?><span><?= icon('clock') ?><?= e(duration_br((int) $trail['duration_s'])) ?></span><?php endif; ?>
            <span><?= icon('mountain') ?><?= (int) $trail['elevation'] ?> m</span>
        </p>
        <p class="meta">
            <?php if (isset($trail['name'])): ?><span><?= icon('user') ?><?= e(display_name($trail)) ?></span><?php endif; ?>
            <span><?= icon('calendar') ?><?= e(date('d/m/Y', strtotime($trail['recorded_at']))) ?></span>
        </p>
        <?php if ($trail['status'] !== 'approved'): ?><span class="tag tag-status-pending">Aguardando aprovação</span><?php endif; ?>
    </div>
</article>
