<?php
use App\Controllers\DashboardController as D;

require __DIR__ . '/_bar.php';
require __DIR__ . '/_status.php';
$days = $lanes['days']; $n = count($days); $ops = $lanes['ops'];
$LW = 200; $W = 1000; $px = ($W - $LW - 20) / $n; $row = 54; $top = 26;
$H = $top + (count($ops) + 1) * $row + 30;
$gmax = 1; foreach ($ops as $o) { $gmax = max($gmax, ...$o['days']); } $smax = max(1, ...$lanes['sec']);
?>
<section class="pn">
  <div class="pn-h"><h2>Raias por operador</h2><span class="muted">últimos <?= $n ?> dias · cada círculo é um dia com alterações · tamanho = quantidade · faixa cinza = fim de semana</span></div>
  <?php if (!$ops): ?><p class="muted empty">Sem alterações no período.</p><?php else: ?>
  <svg class="ln" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Raias por operador: alterações por dia e eventos de segurança">
    <?php foreach ($days as $i => $d): $dow = (int) date('w', strtotime($d)); if ($dow === 0 || $dow === 6): ?>
      <rect class="we" x="<?= round($LW + $i * $px, 1) ?>" y="<?= $top - 8 ?>" width="<?= round($px, 1) ?>" height="<?= $H - $top - 14 ?>"/>
    <?php endif; endforeach; ?>
    <?php foreach ($ops as $oi => $o): $cy = $top + $oi * $row + $row / 2; $ci = min($oi, 2); ?>
      <line class="base" x1="<?= $LW ?>" x2="<?= $W - 20 ?>" y1="<?= $cy ?>" y2="<?= $cy ?>"/>
      <text class="ol" x="<?= $LW - 14 ?>" y="<?= $cy - 2 ?>" text-anchor="end"><?= e($trunc($o['name'], 24)) ?></text>
      <text class="os" x="<?= $LW - 14 ?>" y="<?= $cy + 13 ?>" text-anchor="end"><?= e($o['level'] ?: '—') ?> · <?= (int) $o['total'] ?> alt.</text>
      <?php foreach ($o['days'] as $i => $v): if (!$v) { continue; } $r = min(20, 4.5 + sqrt($v) * 4.2); ?>
        <circle class="pt c<?= $ci ?>" cx="<?= round($LW + $i * $px + $px / 2, 1) ?>" cy="<?= $cy ?>" r="<?= round($r, 1) ?>" data-tip="<?= e($o['name'] . ' · ' . date('d/m', strtotime($days[$i])) . ' · ' . $v . ($v === 1 ? ' alteração' : ' alterações')) ?>"/>
      <?php endforeach; ?>
    <?php endforeach; ?>
    <?php $cy = $top + count($ops) * $row + $row / 2; ?>
    <line class="base sec" x1="<?= $LW ?>" x2="<?= $W - 20 ?>" y1="<?= $cy ?>" y2="<?= $cy ?>"/>
    <text class="ol" x="<?= $LW - 14 ?>" y="<?= $cy - 2 ?>" text-anchor="end">Segurança</text>
    <text class="os" x="<?= $LW - 14 ?>" y="<?= $cy + 13 ?>" text-anchor="end">logins, negados, falhas</text>
    <?php foreach ($lanes['sec'] as $i => $v): if (!$v) { continue; } $r = min(15, 4 + sqrt($v) * 3.2); $x = $LW + $i * $px + $px / 2; ?>
      <path class="dm" d="M<?= round($x, 1) ?> <?= round($cy - $r, 1) ?>L<?= round($x + $r, 1) ?> <?= $cy ?>L<?= round($x, 1) ?> <?= round($cy + $r, 1) ?>L<?= round($x - $r, 1) ?> <?= $cy ?>Z" data-tip="<?= e(date('d/m', strtotime($days[$i])) . ' · ' . $v . ' evento(s) de segurança') ?>"/>
    <?php endforeach; ?>
    <?php foreach ($days as $i => $d): if ($i % ($n > 20 ? 3 : 2) === 0 || $i === $n - 1): ?>
      <text class="ax" x="<?= round($LW + $i * $px + $px / 2, 1) ?>" y="<?= $H - 8 ?>" text-anchor="middle"><?= e(date('d/m', strtotime($d))) ?></text>
    <?php endif; endforeach; ?>
  </svg>
  <div class="legend"><span><i class="sw ci0"></i><i class="sw ci1"></i><i class="sw ci2"></i>cada cor é um operador</span><span><i class="sw dmd"></i>eventos de segurança</span></div>
  <?php endif; ?>
</section>
<section class="pn rail-pn">
  <div class="pn-h"><h2>Rastro recente</h2><a class="small" href="<?= e(url('/auditoria')) ?>">Auditoria completa →</a></div>
  <ol class="rail">
    <?php foreach (array_slice($feed, 0, 6) as $r): [$cls, $lab] = $ev[$r['action']] ?? ['info', $r['action']]; ?>
      <li class="rl-<?= $cls ?>">
        <time class="rt" datetime="<?= e($r['created_at']) ?>"><b><?= e(fmt_dt($r['created_at'], 'H:i')) ?></b><span><?= e(fmt_dt($r['created_at'], 'd/m')) ?></span></time>
        <span class="rd" aria-hidden="true"><?= $cls === 'erro' ? '✕' : ($cls === 'negado' ? '!' : '●') ?></span>
        <div class="rb"><div class="rh"><span class="chip <?= $cls ?>"><?= e($lab) ?></span> <b><?= e($r['actor_name'] ?: $r['actor_sam']) ?></b><?= $r['target_sam'] ? ' <span class="muted">→</span> <span class="mono">' . e($r['target_sam']) . '</span>' : '' ?></div>
          <div class="rm"><?php foreach ($r['attrs'] ?? [] as $a): ?><span class="tag-attr"><?= e($a) ?></span><?php endforeach; ?><?= empty($r['attrs']) ? '<span class="muted">' . e($r['detail'] ?: '') . '</span>' : '' ?></div></div>
      </li>
    <?php endforeach; ?>
  </ol>
</section>
