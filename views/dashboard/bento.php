<?php
use App\Controllers\DashboardController as D;
use App\Directory\AttributeCatalog;

require __DIR__ . '/_bar.php';
// donut: top 3 atributos + "Outros"
$tot = array_sum(array_column($attrs, 'value')) ?: 1;
$top = array_slice($attrs, 0, 3); $rest = $tot - array_sum(array_column($top, 'value'));
$slices = []; foreach ($top as $a) { $slices[] = [AttributeCatalog::label($a['label']), (int) $a['value']]; }
if ($rest > 0) { $slices[] = ['Outros', $rest]; }
$C = 2 * M_PI * 42; $off = 0;
$spk = static function (array $v, int $w = 150, int $h = 44): string {
    $n = count($v); $mx = max(1, ...$v); $pts = [];
    foreach ($v as $i => $y) { $pts[] = round($i * $w / ($n - 1), 1) . ',' . round($h - 3 - ($y / $mx) * ($h - 8), 1); }
    return '<svg class="bt-spk" viewBox="0 0 ' . $w . ' ' . $h . '" aria-hidden="true"><polyline points="' . implode(' ', $pts) . '"/></svg>';
};
$smax = max(1, ...$series['changes']); $hmax = max(1, ...$hours); $omax = max(1, ...array_column($ops ?: [['n' => 0]], 'n'));
?>
<div class="bt">
  <section class="bt-t hero a2">
    <div class="l">Alterações · <?= e(D::PERIODS[$p]) ?></div><div class="big"><?= $now['changes'] ?></div>
    <div class="s"><?= e($vs($now['changes'], $prev['changes'])) ?></div><?= $spk($spark['changes'], 200, 56) ?>
  </section>
  <section class="bt-t"><div class="l">Contas alteradas</div><div class="big"><?= $now['accounts'] ?></div><div class="s">por <?= $now['operators'] ?> operador(es)</div></section>
  <section class="bt-t <?= $now['fails'] || $now['suspicious'] ? 'warn' : '' ?>"><div class="l">Falhas no AD · Segurança</div>
    <div class="duo2"><div><div class="big"><?= $now['fails'] ?></div><div class="s">falhas</div></div><div><div class="big"><?= $now['suspicious'] ?></div><div class="s">eventos</div></div></div></section>

  <section class="bt-t r2"><div class="l">Atributos alterados</div>
    <?php if (!$slices): ?><p class="muted">Sem dados.</p><?php else: ?>
    <svg class="bt-don" viewBox="0 0 120 120" role="img" aria-label="Distribuição dos atributos alterados">
      <circle class="trk" cx="60" cy="60" r="42"/>
      <?php foreach ($slices as $i => [$lab, $v]): $len = $v / $tot * $C; ?>
        <circle class="sl s<?= $i ?>" cx="60" cy="60" r="42" stroke-dasharray="<?= round(max(0, $len - 2), 2) ?> <?= round($C - max(0, $len - 2), 2) ?>" stroke-dashoffset="<?= round(-$off, 2) ?>" transform="rotate(-90 60 60)" data-tip="<?= e($lab . ': ' . $v . ' (' . round($v / $tot * 100) . '%)') ?>"/>
        <?php $off += $len; endforeach; ?>
      <text x="60" y="64" text-anchor="middle" class="dn"><?= $tot ?></text>
    </svg>
    <ul class="bt-leg"><?php foreach ($slices as $i => [$lab, $v]): ?><li><i class="s<?= $i ?>"></i><?= e($lab) ?><b><?= round($v / $tot * 100) ?>%</b></li><?php endforeach; ?></ul>
    <?php endif; ?></section>

  <section class="bt-t a2"><div class="l"><?= $days === 1 ? 'Alterações por hora' : 'Alterações por dia' ?></div>
    <?php $nb = count($series['changes']); $pt = 360 / $nb; $bw = max(3, $pt * .66); ?>
    <svg class="bt-bars" viewBox="0 0 360 100" role="img" aria-label="Alterações por período">
      <?php foreach ($series['changes'] as $i => $v): $h = $v ? max(3, round($v / $smax * 82)) : 0; $x = round($i * $pt + ($pt - $bw) / 2, 1); ?>
        <rect class="bg" x="<?= $x ?>" y="0" width="<?= round($bw, 1) ?>" height="86" rx="<?= min(5, round($bw / 2, 1)) ?>"/>
        <rect class="fg" x="<?= $x ?>" y="<?= 86 - $h ?>" width="<?= round($bw, 1) ?>" height="<?= $h ?>" rx="<?= min(5, round($bw / 2, 1)) ?>" data-tip="<?= e($series['tips'][$i] . ' · ' . $v . ' alteração(ões) · ' . $series['security'][$i] . ' evento(s) de segurança') ?>"/>
        <?php if ($series['security'][$i]): ?><circle class="sec" cx="<?= round($x + $bw / 2, 1) ?>" cy="95" r="3"/><?php endif; ?>
      <?php endforeach; ?>
    </svg><div class="s">pontos laranja = dias com eventos de segurança</div></section>
  <section class="bt-t"><div class="l">Horas do dia</div>
    <svg class="bt-bars" viewBox="0 0 120 70" role="img" aria-label="Alterações por hora do dia"><?php foreach ($hours as $h => $v): $hh = $v ? max(2, round($v / $hmax * 60)) : 0; ?><rect class="fg <?= $h < 7 || $h >= 20 ? 'off' : '' ?>" x="<?= $h * 5 ?>" y="<?= 66 - $hh ?>" width="3.6" height="<?= $hh ?>" rx="1.5" data-tip="<?= e(sprintf('%02dh · %d', $h, $v)) ?>"/><?php endforeach; ?></svg>
    <div class="s">laranja = fora do horário (<?= $now['offhours'] ?>)</div></section>

  <section class="bt-t a2"><div class="l">Operadores</div>
    <?php foreach ($ops as $o): ?><div class="bt-op"><span><?= e($trunc($o['name'] ?: $o['sam'], 22)) ?> <em class="lvl-b <?= strtolower((string) $o['level']) ?>"><?= e($o['level'] ?: '—') ?></em></span><svg class="tr" viewBox="0 0 100 8" preserveAspectRatio="none" aria-hidden="true"><rect class="tk" width="100" height="8" rx="4"/><rect class="fl" width="<?= round($o['n'] / $omax * 100) ?>" height="8" rx="4"/></svg><b><?= (int) $o['n'] ?></b></div><?php endforeach; ?>
    <?php if (!$ops): ?><p class="muted">Sem dados.</p><?php endif; ?></section>
  <section class="bt-t"><div class="l">Ambiente</div>
    <ul class="bt-st">
      <li class="<?= $adOnline ? 'ok' : 'bad' ?>"><i><?= $adOnline ? '✓' : '✕' ?></i>AD · <?= $adOnline ? $ad['enabled'] . ' ativos' : 'offline' ?></li>
      <li class="<?= $chain['ok'] ? 'ok' : 'bad' ?>"><i><?= $chain['ok'] ? '✓' : '✕' ?></i>Auditoria <?= $chain['ok'] ? 'íntegra' : 'adulterada' ?></li>
      <li class="<?= $queue ? 'warn' : 'ok' ?>"><i><?= $queue ? '!' : '✓' ?></i>Fila · <?= $queue ?> pend.</li>
      <li class="<?= $nRec ? 'ok' : 'bad' ?>"><i><?= $nRec ? '✓' : '✕' ?></i><?= $rec['visible'] ?> Para · <?= $rec['hidden'] ?> CCO</li></ul></section>
  <section class="bt-t a4"><div class="l">Atenção · <?= count($attention) ?></div>
    <?php if (!$attention): ?><div class="s">✓ Nada exige atenção.</div><?php endif; ?>
    <ul class="bt-al"><?php foreach (array_slice($attention, 0, 4) as $a): ?><li class="<?= $a['level'] ?>"><a href="<?= e(url($a['href'])) ?>"><?= e($trunc($a['text'], 80)) ?></a></li><?php endforeach; ?></ul></section>
</div>
