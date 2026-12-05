<?php use App\Controllers\DashboardController as D; ?>
<?php require __DIR__ . '/_helpers.php'; require __DIR__ . '/_models.php'; ?>
<div class="dash-top">
  <div>
    <h1>Visão geral · <?= e($titles[0]) ?></h1>
    <p class="lede">
      <?php if ($now['changes'] === 0): ?>Nenhuma alteração <?= $days === 1 ? 'hoje' : 'nos últimos ' . $days . ' dias' ?>.
      <?php else: ?><?= $days === 1 ? 'Hoje' : 'Nos últimos ' . $days . ' dias' ?>, <b><?= $pl($now['operators'], 'operador fez', 'operadores fizeram') ?></b>
        <b><?= $pl($now['changes'], 'alteração', 'alterações') ?></b> em <b><?= $pl($now['accounts'], 'conta', 'contas') ?></b>
        (<?= e($vs($now['changes'], $prev['changes'])) ?>).<?php endif; ?>
      <?php if ($now['fails']): ?> O AD recusou <b class="neg"><?= $pl($now['fails'], 'gravação', 'gravações') ?></b>.<?php endif; ?>
      <?php if ($now['suspicious']): ?> Houve <b class="neg"><?= $pl($now['suspicious'], 'evento', 'eventos') ?> de segurança</b>.<?php endif; ?>
      <?php if ($now['offhours']): ?> <?= $now['offhours'] ?> fora do horário comercial.<?php endif; ?>
    </p>
  </div>
  <div class="toolbar">
    <nav class="seg" aria-label="Período">
      <?php foreach (D::PERIODS as $k => $label): ?><a href="?<?= e(http_build_query(['modelo' => $m, 'p' => $k, 'f' => $f])) ?>" class="<?= (string) $k === $p ? 'on' : '' ?>"><?= e($label) ?></a><?php endforeach; ?>
    </nav>
    <a class="btn" href="<?= e(url('/auditoria/exportar')) ?>">Exportar CSV</a>
  </div>
</div>
