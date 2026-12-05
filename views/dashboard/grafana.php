<?php
use App\Controllers\DashboardController as D;
use App\Directory\AttributeCatalog;

require __DIR__ . '/_helpers.php';
require __DIR__ . '/_models.php';

$area = static function (array $v, int $w, int $h): string {
    $n = count($v); $mx = max(1, ...$v); $pts = [];
    foreach ($v as $i => $y) { $pts[] = round($i * $w / max(1, $n - 1), 1) . ' ' . round($h - 3 - ($y / $mx) * ($h - 10), 1); }
    return '<path class="ar" d="M0 ' . $h . 'L' . implode('L', $pts) . 'L' . $w . ' ' . $h . 'Z"/><path class="ln" d="M' . implode('L', $pts) . '"/>';
};
// stat panels: título, valor, série, limites (verde / amarelo / vermelho), unidade
$offPct = $now['changes'] ? (int) round($now['offhours'] / $now['changes'] * 100) : 0;
$stats = [
    ['Alterações', $now['changes'], $spark['changes'], 'ok', ''],
    ['Contas alteradas', $now['accounts'], $spark['accounts'], 'ok', ''],
    ['Falhas no AD', $now['fails'], $spark['fails'], $now['fails'] ? 'bad' : 'ok', ''],
    ['Eventos de segurança', $now['suspicious'], $spark['suspicious'], $now['suspicious'] >= 5 ? 'bad' : ($now['suspicious'] ? 'warn' : 'ok'), ''],
    ['Fora do horário', $offPct, [], $offPct >= 40 ? 'bad' : ($offPct >= 15 ? 'warn' : 'ok'), '%'],
    ['E-mails pendentes', $queue, $spark['mails'], $queue ? 'bad' : 'ok', ''],
];
// série temporal
$W = 760; $H = 230; $L = 34; $R = 8; $T = 8; $B = 22; $n = count($series['labels']);
$mx = max(4, ...$series['changes'], ...$series['security']); $st = 1; foreach ([1, 2, 5, 10, 20, 50, 100] as $x) { $st = $x; if ($mx / $x <= 5) { break; } }
$yM = (int) ceil($mx / $st) * $st;
$px = static fn(int $i): float => $L + $i * (($W - $L - $R) / max(1, $n - 1));
$py = static fn(float $v): float => $T + ($H - $T - $B) * (1 - $v / $yM);
$path = static function (array $v) use ($px, $py): string { $d = ''; foreach ($v as $i => $y) { $d .= ($i ? 'L' : 'M') . round($px($i), 1) . ' ' . round($py($y), 1); } return $d; };
$every = (int) ceil($n / 10);
$leg = static fn(array $v): array => ['min' => min($v), 'max' => max($v), 'avg' => round(array_sum($v) / max(1, count($v)), 1), 'sum' => array_sum($v)];
$lc = $leg($series['changes']); $ls = $leg($series['security']);
// medidor
$gmax = 100; $arc = M_PI * 80; $gv = min(100, $offPct);
$omax = max(1, ...array_column($attrs ?: [['value' => 0]], 'value'));
?>
<div class="gf">
  <div class="gf-top">
    <div class="gf-t"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M12 2 3 6v6c0 5.2 3.8 9.4 9 10 5.2-.6 9-4.8 9-10V6l-9-4Z"/></svg><b>AlterarAD</b><span>/</span>Visão geral do diretório</div>
    <div class="gf-r">
      <span class="gf-btn" title="Atualização manual">⟳ Atualizado <?= e(date('H:i')) ?></span>
      <nav class="gf-rng" aria-label="Intervalo">
        <?php foreach (D::PERIODS as $k => $label): ?><a href="?<?= e(http_build_query(['modelo' => 'grafana', 'p' => $k])) ?>" class="<?= (string) $k === $p ? 'on' : '' ?>"><?= (string) $k === '1' ? 'Hoje' : 'Últimos ' . e($label) ?></a><?php endforeach; ?>
      </nav>
    </div>
  </div>
  <?php if (!$adOnline || !$chain['ok']): ?><div class="gf-alert" role="alert">✕ <?= !$adOnline ? 'Sem conexão com o Active Directory.' : 'Trilha de auditoria adulterada no registro #' . (int) $chain['broken_id'] . '.' ?></div><?php endif; ?>

  <div class="gf-stats">
    <?php foreach ($stats as [$title, $val, $ser, $cls, $unit]): ?>
      <section class="gf-p stat <?= $cls ?>" aria-label="<?= e($title) ?>">
        <header><span><?= e($title) ?></span></header>
        <div class="v"><?= $val ?><small><?= $unit ?></small></div>
        <?php if ($ser): ?><svg class="bg" viewBox="0 0 200 60" preserveAspectRatio="none" aria-hidden="true"><?= $area($ser, 200, 60) ?></svg><?php endif; ?>
      </section>
    <?php endforeach; ?>
  </div>

  <div class="gf-row">
    <section class="gf-p wide" aria-label="Alterações e eventos de segurança">
      <header><span>Alterações × eventos de segurança</span><i><?= $days === 1 ? 'por hora' : 'por dia' ?></i></header>
      <svg class="ts" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Série temporal de alterações e eventos de segurança">
        <?php for ($t = 0; $t <= $yM; $t += $st): ?><line class="gl" x1="<?= $L ?>" x2="<?= $W - $R ?>" y1="<?= round($py($t), 1) ?>" y2="<?= round($py($t), 1) ?>"/><text x="<?= $L - 6 ?>" y="<?= round($py($t) + 4, 1) ?>" text-anchor="end"><?= $t ?></text><?php endfor; ?>
        <?php foreach ($series['labels'] as $i => $lab): if ($i % $every === 0): ?><text x="<?= round($px($i), 1) ?>" y="<?= $H - 6 ?>" text-anchor="middle"><?= e($lab) ?></text><?php endif; endforeach; ?>
        <path class="fa" d="<?= $path($series['changes']) ?>L<?= round($px($n - 1), 1) ?> <?= round($py(0), 1) ?>L<?= round($px(0), 1) ?> <?= round($py(0), 1) ?>Z"/>
        <path class="l1" d="<?= $path($series['changes']) ?>"/><path class="l2" d="<?= $path($series['security']) ?>"/>
        <?php foreach ($series['labels'] as $i => $lab): $cw = ($W - $L - $R) / max(1, $n - 1); ?>
          <g class="pt"><line class="cx" x1="<?= round($px($i), 1) ?>" x2="<?= round($px($i), 1) ?>" y1="<?= $T ?>" y2="<?= $H - $B ?>"/><circle class="d1" cx="<?= round($px($i), 1) ?>" cy="<?= round($py($series['changes'][$i]), 1) ?>" r="4"/><circle class="d2" cx="<?= round($px($i), 1) ?>" cy="<?= round($py($series['security'][$i]), 1) ?>" r="4"/>
            <rect class="hit" x="<?= round($px($i) - $cw / 2, 1) ?>" y="<?= $T ?>" width="<?= round($cw, 1) ?>" height="<?= $H - $T - $B ?>" data-tip="<?= e($series['tips'][$i] . ' · Alterações ' . $series['changes'][$i] . ' · Segurança ' . $series['security'][$i]) ?>"/></g>
        <?php endforeach; ?>
      </svg>
      <table class="leg"><thead><tr><th></th><th>mín</th><th>máx</th><th>média</th><th>total</th></tr></thead><tbody>
        <tr><td><i class="k1"></i>Alterações</td><td><?= $lc['min'] ?></td><td><?= $lc['max'] ?></td><td><?= $lc['avg'] ?></td><td><?= $lc['sum'] ?></td></tr>
        <tr><td><i class="k2"></i>Eventos de segurança</td><td><?= $ls['min'] ?></td><td><?= $ls['max'] ?></td><td><?= $ls['avg'] ?></td><td><?= $ls['sum'] ?></td></tr></tbody></table>
    </section>

    <section class="gf-p" aria-label="Alterações fora do horário">
      <header><span>Alterações fora do horário</span><i>antes das 7h · depois das 20h · fim de semana</i></header>
      <svg class="gauge" viewBox="0 0 200 120" role="img" aria-label="<?= $offPct ?>% das alterações fora do horário comercial">
        <path class="gt" d="M20 100A80 80 0 0 1 180 100"/>
        <path class="gv <?= $offPct >= 40 ? 'bad' : ($offPct >= 15 ? 'warn' : 'ok') ?>" d="M20 100A80 80 0 0 1 180 100" stroke-dasharray="<?= round($arc * $gv / 100, 1) ?> <?= round($arc, 1) ?>"/>
        <text class="gn" x="100" y="92" text-anchor="middle"><?= $offPct ?>%</text>
        <text class="gs" x="20" y="116">0</text><text class="gs" x="180" y="116" text-anchor="end">100</text>
      </svg>
      <div class="thr"><span><i class="ok"></i>&lt; 15%</span><span><i class="warn"></i>15–40%</span><span><i class="bad"></i>≥ 40%</span></div>
    </section>
  </div>

  <div class="gf-row r3">
    <section class="gf-p" aria-label="Atributos">
      <header><span>Atributos mais alterados</span></header>
      <?php foreach (array_slice($attrs, 0, 7) as $r): $w = $r['value'] / $omax; ?>
        <div class="bg-r"><span><?= e(AttributeCatalog::label($r['label'])) ?></span>
          <svg viewBox="0 0 100 12" preserveAspectRatio="none" aria-hidden="true"><rect class="t" width="100" height="12"/><?php for ($k = 0; $k < 20; $k++): if ($k / 20 >= $w) { break; } ?><rect class="c<?= $k < 10 ? 'g' : ($k < 15 ? 'y' : 'r') ?>" x="<?= $k * 5 + .4 ?>" y="1" width="4.2" height="10"/><?php endfor; ?></svg><b><?= (int) $r['value'] ?></b></div>
      <?php endforeach; if (!$attrs): ?><p class="mu">Sem dados.</p><?php endif; ?>
    </section>
    <section class="gf-p" aria-label="Operadores">
      <header><span>Operadores</span></header>
      <table class="tb"><thead><tr><th>Operador</th><th>Nível</th><th>Alt.</th><th>Última</th></tr></thead><tbody>
        <?php foreach ($ops as $o): ?><tr><td><?= e($o['sam']) ?></td><td><span class="lv <?= strtolower((string) $o['level']) ?>"><?= e($o['level'] ?: '—') ?></span></td><td class="n <?= $o['n'] >= 8 ? 'hi' : '' ?>"><?= (int) $o['n'] ?></td><td><?= e(fmt_dt($o['last'], 'd/m H:i')) ?></td></tr><?php endforeach; ?>
        <?php if (!$ops): ?><tr><td colspan="4" class="mu">Sem dados.</td></tr><?php endif; ?></tbody></table>
    </section>
    <section class="gf-p" aria-label="Estado e alertas">
      <header><span>Estado do ambiente</span></header>
      <table class="tb"><tbody>
        <tr><td>Active Directory</td><td class="st <?= $adOnline ? 'ok' : 'bad' ?>"><?= $adOnline ? 'OK' : 'FALHA' ?></td><td class="mu"><?= $ad['enabled'] ?> ativos</td></tr>
        <tr><td>Trilha de auditoria</td><td class="st <?= $chain['ok'] ? 'ok' : 'bad' ?>"><?= $chain['ok'] ? 'ÍNTEGRA' : 'ADULTERADA' ?></td><td class="mu"><?= $chain['checked'] ?> reg.</td></tr>
        <tr><td>Fila de e-mails</td><td class="st <?= $queue ? 'warn' : 'ok' ?>"><?= $queue ? $queue . ' PEND.' : 'OK' ?></td><td class="mu"><?= $mailLog ? 'log' : 'smtp' ?></td></tr>
        <tr><td>Destinatários</td><td class="st <?= $nRec ? 'ok' : 'bad' ?>"><?= $nRec ? 'OK' : 'NENHUM' ?></td><td class="mu"><?= $rec['visible'] ?> Para · <?= $rec['hidden'] ?> CCO</td></tr></tbody></table>
      <?php foreach (array_slice($attention, 0, 3) as $a): ?><a class="al <?= $a['level'] ?>" href="<?= e(url($a['href'])) ?>"><?= e($trunc($a['text'], 78)) ?></a><?php endforeach; ?>
    </section>
  </div>
</div>
