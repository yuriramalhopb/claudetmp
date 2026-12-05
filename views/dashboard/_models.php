<?php use App\Controllers\DashboardController as D; ?>
<nav class="modelbar" aria-label="Modelo do painel">
  <span class="mb-l">Modelo do painel</span>
  <?php foreach (D::MODELS as $k => [$label, $desc]): ?>
    <a href="?<?= e(http_build_query(['modelo' => $k, 'p' => $p])) ?>" class="<?= $k === $m ? 'on' : '' ?>" title="<?= e($desc) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
