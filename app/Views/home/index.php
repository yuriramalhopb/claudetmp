<section class="hero<?= $heroImage ? ' has-photo' : '' ?>">
    <div class="hero-media" aria-hidden="true">
        <?php if ($heroImage): ?><img src="<?= e($heroImage) ?>" alt="" fetchpriority="high"><?php else: ?><?= $view->partial('landscape') ?><?php endif; ?>
    </div>
    <div class="hero-grid">
        <div>
            <p class="eyebrow">Turma de trilha de moto</p>
            <h1>Ducks <span>Offroad</span></h1>
            <p class="lead">Barro na roda, poeira na viseira e a turma sempre junta. Aqui ficam as trilhas, as fotos dos rolês e a galera que faz acontecer.</p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-lg" href="/agenda">Ver as trilhas <?= icon('arrow') ?></a>
                <?php if (!$auth->check()): ?>
                    <a class="btn btn-ghost btn-lg" href="/cadastro">Entrar na turma</a>
                <?php else: ?>
                    <a class="btn btn-ghost btn-lg" href="/galeria">Ver fotos</a>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($next): ?>
        <div class="next-card">
            <p class="kicker">Próxima trilha · <?= e(days_until($next['start_at'])) ?></p>
            <h3><a href="/agenda/<?= (int) $next['id'] ?>"><?= e($next['title']) ?></a></h3>
            <p class="meta">
                <span><?= icon('calendar') ?><?= e(date_br($next['start_at'], true)) ?></span>
                <span><?= icon('pin') ?><?= e(trim($next['city'] . ($next['state'] ? ' / ' . $next['state'] : ''))) ?></span>
                <?= level_meter($next['level']) ?>
            </p>
            <?= $view->partial('countdown', ['start' => $next['start_at']]) ?>
            <a class="btn btn-primary btn-block" href="/agenda/<?= (int) $next['id'] ?>">Quero ir</a>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($ticker): ?>
<div class="ticker-wrap">
<div class="ticker">
    <div class="ticker-track">
        <?php for ($copy = 0; $copy < 2; $copy++): foreach (count($ticker) < 4 ? array_merge($ticker, $ticker) : $ticker as $t): ?>
            <a href="/agenda/<?= (int) $t['id'] ?>"<?= $copy ? ' aria-hidden="true" tabindex="-1"' : '' ?>><?= e(date('d/m', strtotime($t['start_at']))) ?> · <?= e($t['title']) ?> · <?= e($t['city']) ?></a>
        <?php endforeach; endfor; ?>
    </div>
</div>
</div>
<?php endif; ?>

<div class="container section">
    <div class="stat-band" data-reveal>
        <div><b data-count="<?= (int) $stats['members'] ?>"><?= (int) $stats['members'] ?></b><span>Trilheiros</span></div>
        <div><b data-count="<?= (int) $stats['events'] ?>"><?= (int) $stats['events'] ?></b><span>Trilhas</span></div>
        <div><b data-count="<?= (int) $stats['km'] ?>"><?= (int) $stats['km'] ?></b><span>Km rodados</span></div>
        <div><b data-count="<?= (int) $stats['photos'] ?>"><?= (int) $stats['photos'] ?></b><span>Fotos</span></div>
    </div>
</div>

<section class="section section-alt topo">
    <div class="container">
        <div class="section-head">
            <div><p class="eyebrow">Agenda</p><h2>Próximas trilhas</h2></div>
            <a class="link-more" href="/trilhas-do-ano">Calendário de <?= date('Y') ?> <?= icon('arrow') ?></a>
        </div>
        <?php if ($events): ?>
            <div class="event-grid" data-reveal>
                <?php foreach ($events as $event): ?><?= $view->partial('event-card', ['event' => $event]) ?><?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="empty">Nenhuma trilha agendada no momento. Fique de olho no nosso Instagram!</p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div><p class="eyebrow">Galeria</p><h2>Direto do barro</h2></div>
            <a class="link-more" href="/galeria">Todos os álbuns <?= icon('arrow') ?></a>
        </div>
        <?php if ($photos): ?>
            <div class="mosaic" data-gallery data-reveal>
                <?php foreach ($photos as $p): ?>
                    <a class="photo" href="<?= e(upload_url('photos', $p['filename'])) ?>" data-lb-item data-page="/fotos/<?= (int) $p['id'] ?>" data-caption="<?= e($p['caption'] ?: $p['album_title']) ?>">
                        <img src="<?= e(upload_url('photos', $p['filename'], true)) ?>" alt="<?= e($p['caption'] ?: 'Foto da trilha') ?>" loading="lazy">
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="empty">Nenhuma foto publicada ainda.</p>
        <?php endif; ?>
    </div>
</section>

<?php if ($podium): ?>
<section class="section section-alt">
    <div class="narrow">
        <div class="section-head">
            <div><p class="eyebrow">Ranking <?= $podiumYear ?: 'geral' ?></p><h2>Quem mais rodou</h2></div>
            <a class="link-more" href="/ranking">Ranking completo <?= icon('arrow') ?></a>
        </div>
        <div data-reveal><?= $view->partial('podium', ['ranking' => $podium]) ?></div>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div><p class="eyebrow">Instagram</p><h2>@<?= e($igUsername) ?></h2></div>
            <a class="link-more" href="/instagram">Ver tudo <?= icon('arrow') ?></a>
        </div>
        <?php if ($posts): ?>
            <div class="ig-grid" data-reveal>
                <?php foreach ($posts as $post): ?><?= $view->partial('ig-post', ['post' => $post]) ?><?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="empty">As publicações do Instagram aparecerão aqui em breve.</p>
        <?php endif; ?>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-head"><div><p class="eyebrow">Faça parte</p><h2>Três passos pro barro</h2></div></div>
        <div class="steps-grid" data-reveal>
            <div class="step"><h3>Cadastre-se</h3><p>Conte quem você é, qual é a sua moto e quem avisar numa emergência.</p></div>
            <div class="step"><h3>Aguarde o OK</h3><p>A organização confere o cadastro e libera o seu acesso à turma.</p></div>
            <div class="step"><h3>Confirme e rode</h3><p>Toque em “Eu vou!” na trilha, aceite o termo e apareça na largada.</p></div>
        </div>
        <?php if ($newMembers): ?>
            <h4>Chegaram na turma</h4>
            <div class="member-strip">
                <?php foreach ($newMembers as $m): ?>
                    <a href="/trilheiros/<?= (int) $m['id'] ?>" class="member-chip">
                        <img src="<?= e(avatar_url($m)) ?>" alt="" loading="lazy">
                        <span><?= e(display_name($m)) ?></span>
                        <?php if ($m['bike_model']): ?><small><?= e($m['bike_model']) ?></small><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section cta">
    <div class="container center">
        <h2>Bora pra trilha?</h2>
        <p class="lead">Faça seu cadastro, confirme presença e mande suas fotos para a galeria.</p>
        <p><a class="btn btn-lg" href="<?= $auth->check() ? '/minha-conta' : '/cadastro' ?>"><?= $auth->check() ? 'Minha conta' : 'Quero me cadastrar' ?></a></p>
    </div>
</section>
