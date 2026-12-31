<section class="page-head">
    <div class="container">
        <p class="eyebrow">Onde a gente passa</p>
        <h1>Mapa das <span>trilhas</span></h1>
        <p class="lead"><?= $trails ? count($trails) . ' percurso(s) gravado(s) por GPS. Toque na bandeira para destacar um deles no mapa.' : 'Os percursos aparecem aqui conforme a organização envia os arquivos GPX das trilhas.' ?></p>
    </div>
</section>
<section class="section">
    <div class="container">
        <?php if ($trails): ?>
            <div class="track-map tall" data-tracks="<?= e($tracksJson) ?>" aria-label="Mapa com os percursos"></div>
            <ul class="track-list">
                <?php foreach ($trails as $i => $t): ?>
                    <li>
                        <button type="button" data-focus="<?= (int) $i ?>" title="Destacar no mapa"><?= icon('flag') ?></button>
                        <div>
                            <a href="/agenda/<?= (int) $t['id'] ?>"><?= e($t['title']) ?></a>
                            <small><?= e(date('d/m/Y', strtotime($t['start_at']))) ?> · <?= e($t['city']) ?> · <?= e(number_format((float) $t['track_km'], 1, ',', '.')) ?> km</small>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="empty">Nenhum percurso publicado ainda. <a href="/agenda">Ver a agenda</a></p>
        <?php endif; ?>
    </div>
</section>
