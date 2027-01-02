<?php $total = count($trails) + count($recorded); ?>
<section class="page-head">
    <div class="container">
        <p class="eyebrow">Onde a gente passa</p>
        <h1>Mapa das <span>trilhas</span></h1>
        <p class="lead"><?= $total ? $total . ' percurso(s) gravado(s) por GPS. Toque na bandeira para destacar um deles no mapa.' : 'Os percursos aparecem aqui conforme as trilhas com GPS são publicadas.' ?></p>
    </div>
</section>
<section class="section">
    <div class="container">
        <?php if ($total): ?>
            <div class="track-map tall" data-tracks="<?= e($tracksJson) ?>" aria-label="Mapa com os percursos"></div>
            <?php $i = 0; ?>
            <?php if ($trails): ?>
                <h2 class="track-group">Da agenda</h2>
                <ul class="track-list">
                    <?php foreach ($trails as $t): ?>
                        <li>
                            <button type="button" data-focus="<?= $i++ ?>" title="Destacar no mapa"><?= icon('flag') ?></button>
                            <div>
                                <a href="/agenda/<?= (int) $t['id'] ?>"><?= e($t['title']) ?></a>
                                <small><?= e(date('d/m/Y', strtotime($t['start_at']))) ?> · <?= e($t['city']) ?> · <?= e(number_format((float) $t['track_km'], 1, ',', '.')) ?> km</small>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($recorded): ?>
                <h2 class="track-group is-galera">Da galera</h2>
                <ul class="track-list is-galera">
                    <?php foreach ($recorded as $t): ?>
                        <li>
                            <button type="button" data-focus="<?= $i++ ?>" title="Destacar no mapa"><?= icon('route') ?></button>
                            <div>
                                <a href="/trilhas-gravadas/<?= (int) $t['id'] ?>"><?= e($t['title']) ?></a>
                                <small><?= e(date('d/m/Y', strtotime($t['recorded_at']))) ?> · <?= e(display_name($t)) ?> · <?= e(number_format((float) $t['km'], 1, ',', '.')) ?> km</small>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php else: ?>
            <p class="empty">Nenhum percurso publicado ainda. <a href="/agenda">Ver a agenda</a></p>
        <?php endif; ?>
        <?php if (!$auth->isApproved()): ?>
            <p class="hint">Trilheiros cadastrados veem também no mapa as <a href="/trilhas-gravadas">trilhas da galera</a>. <a href="<?= $auth->check() ? '/minha-conta' : '/entrar' ?>"><?= $auth->check() ? 'Ver meu cadastro' : 'Entrar' ?></a></p>
        <?php endif; ?>
    </div>
</section>
