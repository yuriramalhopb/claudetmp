<?php
use App\Controllers\DashboardController as D;

require __DIR__ . '/_bar.php';
require __DIR__ . '/_status.php';
$defs = [
    'alt' => ['Alterações gravadas', $now['changes'], 'ok', '✓', '/auditoria?action=usuario.alterado'],
    'falha' => ['Recusadas pelo AD', $now['fails'], 'bad', '✕', '/auditoria?action=usuario.falha'],
    'seg' => ['Segurança', $now['suspicious'], 'warn', '!', '/auditoria?action=login.falha'],
    'off' => ['Fora do horário', $now['offhours'], 'info', '☾', '/auditoria?action=usuario.alterado&off=1'],
];
?>
<div class="mk">
<?php foreach ($defs as $k => [$title, $n, $cls, $ico, $href]): ?>
  <section class="mk-col <?= $cls ?>" aria-label="<?= e($title) ?>">
    <header><span class="ic"><?= $ico ?></span><h2><?= e($title) ?></h2><b class="n"><?= $n ?></b></header>
    <div class="sub"><?= e(D::PERIODS[$p]) ?> · últimas <?= count($cols[$k]) ?> ocorrências</div>
    <?php foreach ($cols[$k] as $r): $who = $r['actor_name'] ?: $r['actor_sam']; ?>
      <article class="mk-card">
        <div class="t"><b><?= e($who) ?></b><?= $r['actor_level'] ? '<span class="lvl-b ' . strtolower($r['actor_level']) . '">' . e($r['actor_level']) . '</span>' : '' ?></div>
        <?php if ($r['target_sam']): ?><div class="to">→ <a class="mono" href="<?= e(url('/usuarios/' . rawurlencode($r['target_sam']))) ?>"><?= e($r['target_sam']) ?></a></div><?php endif; ?>
        <?php if (!empty($r['attrs'])): ?><div class="tg"><?php foreach ($r['attrs'] as $a): ?><span class="tag-attr"><?= e($a) ?></span><?php endforeach; ?></div><?php endif; ?>
        <?php $why = $r['reason'] ?: ($r['detail'] ?: ''); if ($why): ?><div class="why"><?= e($trunc($why, 90)) ?></div><?php endif; ?>
        <div class="ft"><span><?= e(fmt_dt($r['created_at'], 'd/m H:i')) ?></span><span class="mono"><?= e($r['ip']) ?></span><?= $r['ticket'] ? '<span>' . e($r['ticket']) . '</span>' : '' ?></div>
      </article>
    <?php endforeach; ?>
    <?php if (!$cols[$k]): ?><div class="mk-empty">Nada por aqui ✓</div><?php endif; ?>
    <a class="mk-more" href="<?= e(url($href)) ?>">Ver todas na auditoria →</a>
  </section>
<?php endforeach; ?>
</div>
