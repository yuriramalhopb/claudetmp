<section class="page-head">
    <div class="container">
        <p class="eyebrow">Gravadas por quem roda</p>
        <h1>Trilhas da <span>galera</span></h1>
        <p class="lead">Percursos gravados por GPS pelos trilheiros, com distância, tempo e subida.</p>
        <?php if ($auth->isApproved()): ?><div class="actions"><a class="btn btn-primary" href="/trilhas-gravadas/enviar">Enviar uma trilha</a></div><?php endif; ?>
    </div>
</section>
<section class="section">
    <div class="container">
        <form class="filters" method="get" action="/trilhas-gravadas">
            <input type="search" name="q" placeholder="Nome da trilha ou do trilheiro…" value="<?= e($search) ?>" maxlength="60">
            <button class="btn" type="submit">Buscar</button>
        </form>
        <?php if ($trails): ?>
            <div class="rec-grid">
                <?php foreach ($trails as $trail): ?><?= $view->partial('member-trail-card', ['trail' => $trail]) ?><?php endforeach; ?>
            </div>
            <?= $view->partial('pagination', ['page' => $page, 'pages' => $pages, 'base' => '/trilhas-gravadas', 'params' => ['q' => $search]]) ?>
        <?php else: ?>
            <p class="empty">Nenhuma trilha publicada ainda.</p>
        <?php endif; ?>
    </div>
</section>
