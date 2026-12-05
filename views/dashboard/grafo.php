<?php
use App\Controllers\DashboardController as D;

require __DIR__ . '/_bar.php';
require __DIR__ . '/_status.php';
// operador x conta
$opT = []; $acT = []; $edge = []; $names = [];
foreach ($flows as $r) { $n = (int) $r['n']; $opT[$r['op']] = ($opT[$r['op']] ?? 0) + $n; $acT[$r['acct']] = ($acT[$r['acct']] ?? 0) + $n; $edge[$r['op']][$r['acct']] = ($edge[$r['op']][$r['acct']] ?? 0) + $n; $names[$r['op']] = $r['opn'] ?: $r['op']; }
arsort($opT); arsort($acT);
$ops = array_slice(array_keys($opT), 0, 6); $accts = array_slice(array_keys($acT), 0, 18);
// contas agrupadas pelo operador dominante, para as ligações ficarem próximas
$dom = []; foreach ($accts as $a) { $b = null; $bv = -1; foreach ($ops as $i => $o) { $v = $edge[$o][$a] ?? 0; if ($v > $bv) { $bv = $v; $b = $i; } } $dom[$a] = $b; }
usort($accts, static fn($x, $y) => [$dom[$x], -$acT[$x]] <=> [$dom[$y], -$acT[$y]]);
$cx = 500; $cy = 290; $r1 = 92; $r2 = 232;
$pt = static fn(float $r, float $a): array => [round($cx + $r * cos($a), 1), round($cy + $r * sin($a), 1)];
$oPos = []; foreach ($ops as $i => $o) { $a = -M_PI / 2 + $i * 2 * M_PI / max(1, count($ops)); $oPos[$o] = [$a, ...$pt($r1, $a)]; }
$aPos = []; foreach ($accts as $i => $a) { $ang = -M_PI / 2 + ($i + .5) * 2 * M_PI / max(1, count($accts)); $aPos[$a] = [$ang, ...$pt($r2, $ang)]; }
$mx = max(1, ...array_values(array_map(static fn($r) => max($r), $edge ?: [[1]])));
?>
<section class="pn">
  <div class="pn-h"><h2>Rede de alterações</h2><span class="muted"><?= e(D::PERIODS[$p]) ?> · operadores no centro, contas alteradas ao redor · espessura = quantidade</span></div>
  <?php if (!$ops): ?><p class="muted empty">Sem alterações no período.</p><?php else: ?>
  <svg class="gr" viewBox="0 0 1000 580" role="img" aria-label="Rede entre <?= count($ops) ?> operadores e <?= count($accts) ?> contas">
    <circle class="rg" cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $r2 ?>"/><circle class="rg" cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $r1 ?>"/>
    <?php foreach ($ops as $i => $o): foreach ($edge[$o] as $a => $v): if (!isset($aPos[$a])) { continue; } [, $x1, $y1] = $oPos[$o]; [, $x2, $y2] = $aPos[$a]; ?>
      <path class="ed c<?= min($i, 2) ?>" d="M<?= $x1 ?> <?= $y1 ?>Q<?= $cx ?> <?= $cy ?> <?= $x2 ?> <?= $y2 ?>" stroke-width="<?= round(1.5 + $v / $mx * 9, 1) ?>" data-tip="<?= e($names[$o] . ' → ' . $a . ': ' . $v . ($v === 1 ? ' alteração' : ' alterações')) ?>"/>
    <?php endforeach; endforeach; ?>
    <?php foreach ($accts as $a): [$ang, $x, $y] = $aPos[$a]; $right = cos($ang) >= 0; [$lx, $ly] = $pt($r2 + 16, $ang); ?>
      <circle class="na" cx="<?= $x ?>" cy="<?= $y ?>" r="<?= round(4 + sqrt($acT[$a]) * 2.2, 1) ?>" data-tip="<?= e($a . ': ' . $acT[$a] . ' alterações') ?>"/>
      <text class="al" x="<?= $lx ?>" y="<?= $ly + 4 ?>" text-anchor="<?= $right ? 'start' : 'end' ?>"><?= e($trunc($a, 20)) ?> <tspan class="av"><?= $acT[$a] ?></tspan></text>
    <?php endforeach; ?>
    <?php foreach ($ops as $i => $o): [, $x, $y] = $oPos[$o]; ?>
      <circle class="no c<?= min($i, 2) ?>" cx="<?= $x ?>" cy="<?= $y ?>" r="<?= round(9 + sqrt($opT[$o]) * 2.4, 1) ?>" data-tip="<?= e($names[$o] . ': ' . $opT[$o] . ' alterações') ?>"/>
    <?php endforeach; ?>
    <?php foreach ($ops as $i => $o): [, $x, $y] = $oPos[$o]; ?>
      <text class="ol" x="<?= $x ?>" y="<?= $y + 4 ?>" text-anchor="middle"><?= e(mb_strtoupper(mb_substr($names[$o], 0, 1) . mb_substr((string) strrchr(' ' . $names[$o], ' '), 1, 1))) ?></text>
    <?php endforeach; ?>
  </svg>
  <div class="legend"><?php foreach ($ops as $i => $o): ?><span><i class="sw gc<?= min($i, 3) ?>"></i><?= e($names[$o]) ?> (<?= $opT[$o] ?>)</span><?php endforeach; ?><span class="muted">círculo menor = conta · maior = mais alterada</span></div>
  <?php endif; ?>
</section>
