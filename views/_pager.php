<?php
/** @var int $page @var int $pages @var array $query */
if ($pages > 1):
    $mk = static fn(int $p) => '?' . http_build_query(array_filter($query + ['page' => $p], static fn($v) => $v !== '' && $v !== null));
    ?>
<nav class="pager" aria-label="Paginação">
  <?php if ($page > 1): ?><a href="<?= e($mk($page - 1)) ?>">← Anterior</a><?php endif; ?>
  <span>Página <?= $page ?> de <?= $pages ?></span>
  <?php if ($page < $pages): ?><a href="<?= e($mk($page + 1)) ?>">Próxima →</a><?php endif; ?>
</nav>
<?php endif; ?>
