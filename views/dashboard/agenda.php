<?php
use App\Controllers\DashboardController as D;

require __DIR__ . '/_bar.php';
require __DIR__ . '/_status.php';
$N = 7; $days7 = [];
for ($i = $N - 1; $i >= 0; $i--) { $days7[] = date('Y-m-d', strtotime("-{$i} day")); }
$LW = 50; $TH = 46; $RH = 20; $W = 1000; $cw = ($W - $LW) / $N; $H = $TH + 24 * $RH + 6;
// agrupa por dia/hora e define cor por operador (ordem de aparição por volume)
$cnt = []; foreach ($grid as $e) { if ($e['action'] === 'usuario.alterado') { $cnt[$e['actor_sam']] = ($cnt[$e['actor_sam']] ?? 0) + 1; } } arsort($cnt); $col = []; foreach (array_keys($cnt) as $i => $sam) { $col[$sam] = min($i, 2); }
$slot = [];
?>
<section class="pn">
  <div class="pn-h"><h2>Semana em grade de horas</h2><span class="muted">cada alteração aparece no dia e na hora em que aconteceu · faixa clara = horário comercial (7h–20h) · losango vermelho = evento de segurança</span></div>
  <svg class="ag" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Alterações e eventos de segurança dos últimos 7 dias por dia e hora">
    <?php foreach ($days7 as $di => $d): $x = $LW + $di * $cw; $dow = (int) date('w', strtotime($d)); $today = $d === date('Y-m-d'); ?>
      <rect class="col <?= $dow === 0 || $dow === 6 ? 'we' : '' ?>" x="<?= round($x, 1) ?>" y="<?= $TH ?>" width="<?= round($cw, 1) ?>" height="<?= 24 * $RH ?>"/>
      <?php if ($dow !== 0 && $dow !== 6): ?><rect class="biz" x="<?= round($x, 1) ?>" y="<?= $TH + 7 * $RH ?>" width="<?= round($cw, 1) ?>" height="<?= 13 * $RH ?>"/><?php endif; ?>
      <line class="vl" x1="<?= round($x, 1) ?>" x2="<?= round($x, 1) ?>" y1="<?= $TH - 8 ?>" y2="<?= $TH + 24 * $RH ?>"/>
      <text class="dw <?= $today ? 'td' : '' ?>" x="<?= round($x + $cw / 2, 1) ?>" y="16" text-anchor="middle"><?= e(['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'][$dow]) ?></text>
      <?php if ($today): ?><circle class="tdc" cx="<?= round($x + $cw / 2, 1) ?>" cy="32" r="12"/><?php endif; ?>
      <text class="dn <?= $today ? 'td' : '' ?>" x="<?= round($x + $cw / 2, 1) ?>" y="37" text-anchor="middle"><?= e(date('d', strtotime($d))) ?></text>
    <?php endforeach; ?>
    <?php for ($h = 0; $h < 24; $h++): $y = $TH + $h * $RH; ?>
      <line class="hl" x1="<?= $LW ?>" x2="<?= $W ?>" y1="<?= $y ?>" y2="<?= $y ?>"/>
      <?php if ($h % 2 === 0): ?><text class="hr" x="<?= $LW - 8 ?>" y="<?= $y + 4 ?>" text-anchor="end"><?= sprintf('%02d:00', $h) ?></text><?php endif; ?>
    <?php endfor; ?>
    <?php foreach ($grid as $e):
        $ts = strtotime($e['created_at']); $d = date('Y-m-d', $ts); $di = array_search($d, $days7, true); if ($di === false) { continue; }
        $h = (int) date('G', $ts); $mi = (int) date('i', $ts); $key = $di . '-' . $h; $k = $slot[$key] = ($slot[$key] ?? -1) + 1; if ($k > 5) { continue; }
        $x = $LW + $di * $cw + 6 + $k * 22; $y = $TH + $h * $RH + 2; $isChg = $e['action'] === 'usuario.alterado';
        $tip = date('d/m H:i', $ts) . ' · ' . ($isChg ? ($e['actor_name'] ?: $e['actor_sam']) . ' → ' . $e['target_sam'] : $e['action'] . ' · ' . $e['actor_sam']); ?>
      <?php if ($isChg): ?><rect class="ev c<?= $col[$e['actor_sam']] ?? 0 ?>" x="<?= $x ?>" y="<?= $y ?>" width="18" height="<?= $RH - 4 ?>" rx="4" data-tip="<?= e($tip) ?>"/>
      <?php else: ?><path class="ev sec" d="M<?= $x + 9 ?> <?= $y ?>L<?= $x + 18 ?> <?= $y + 8 ?>L<?= $x + 9 ?> <?= $y + 16 ?>L<?= $x ?> <?= $y + 8 ?>Z" data-tip="<?= e($tip) ?>"/><?php endif; ?>
    <?php endforeach; ?>
  </svg>
  <div class="legend"><?php foreach (array_slice(array_keys($cnt), 0, 3) as $i => $sam): ?><span><i class="sw ag<?= $i ?>"></i><?= e($sam) ?> (<?= $cnt[$sam] ?>)</span><?php endforeach; ?><span><i class="sw agd"></i>segurança</span></div>
</section>
