<?php
use App\Controllers\DashboardController as D;
use App\Directory\AttributeCatalog;

require __DIR__ . '/_bar.php';
require __DIR__ . '/_status.php';
$cell = static function (array $v): string {
    $n = count($v); $mx = max(1, ...$v); $pts = [];
    foreach ($v as $i => $y) { $pts[] = round($i * 78 / ($n - 1), 1) . ',' . round(17 - ($y / $mx) * 14, 1); }
    return '<svg class="px-sp" viewBox="0 0 80 20" aria-hidden="true"><polyline points="' . implode(' ', $pts) . '"/></svg>';
};
$inbar = static fn(int $v, int $max): string => '<svg class="px-bar" viewBox="0 0 100 14" preserveAspectRatio="none" aria-hidden="true"><rect class="t" width="100" height="14"/><rect class="f" width="' . round($v / max(1, $max) * 100, 1) . '" height="14"/></svg>';
$lane = array_column($lanes['ops'], 'days', 'sam');
$totA = array_sum(array_column($attrs, 'value')) ?: 1; $totO = array_sum(array_column($ops, 'n')) ?: 1;
$amax = max(1, ...array_column($attrs ?: [['value' => 0]], 'value')); $omax = max(1, ...array_column($ops ?: [['n' => 0]], 'n'));
$metrics = [['Alterações realizadas', 'changes', $now['changes'], $prev['changes'], false], ['Contas alteradas', 'accounts', $now['accounts'], $prev['accounts'], false],
            ['Falhas de gravação no AD', 'fails', $now['fails'], $prev['fails'], true], ['Eventos de segurança', 'suspicious', $now['suspicious'], $prev['suspicious'], true],
            ['Alterações fora do horário', null, $now['offhours'], $prev['offhours'], true], ['Avisos enviados por e-mail', 'mails', $now['mails'], $prev['mails'], false]];
?>
<div class="px">
  <section class="pn px-t">
    <div class="pn-h"><h2>Indicadores</h2><span class="muted"><?= e(D::PERIODS[$p]) ?> × período anterior</span></div>
    <table><thead><tr class="cols"><th></th><th>A</th><th>B</th><th>C</th><th>D</th><th>E</th></tr><tr><th>#</th><th>Indicador</th><th class="num">Período</th><th class="num">Anterior</th><th class="num">Δ</th><th>14 dias</th></tr></thead><tbody>
    <?php foreach ($metrics as $i => [$l, $k, $a, $b, $bad]): $d = $a - $b; ?>
      <tr><td class="rn"><?= $i + 1 ?></td><td><?= e($l) ?></td><td class="num"><b><?= $a ?></b></td><td class="num muted"><?= $b ?></td>
        <td class="num <?= $d === 0 ? '' : (($d > 0) === $bad ? 'neg' : 'pos') ?>"><?= $d === 0 ? '—' : ($d > 0 ? '+' : '') . $d ?></td><td><?= $k ? $cell($spark[$k]) : '<span class="muted">—</span>' ?></td></tr>
    <?php endforeach; ?></tbody></table>
  </section>

  <section class="pn px-t">
    <div class="pn-h"><h2>Operadores</h2><span class="muted"><?= count($ops) ?> no período</span></div>
    <table><thead><tr class="cols"><th></th><th>A</th><th>B</th><th>C</th><th>D</th><th>E</th><th>F</th></tr><tr><th>#</th><th>Operador</th><th>Nível</th><th>Alterações</th><th class="num">%</th><th>14 dias</th><th>Última</th></tr></thead><tbody>
    <?php foreach ($ops as $i => $o): ?>
      <tr><td class="rn"><?= $i + 1 ?></td><td><b><?= e($o['name'] ?: $o['sam']) ?></b> <span class="muted mono"><?= e($o['sam']) ?></span></td>
        <td><span class="lvl-b <?= strtolower((string) $o['level']) ?>"><?= e($o['level'] ?: '—') ?></span></td>
        <td class="bc"><?= $inbar((int) $o['n'], $omax) ?><b><?= (int) $o['n'] ?></b></td><td class="num"><?= round($o['n'] / $totO * 100) ?>%</td>
        <td><?= isset($lane[$o['sam']]) ? $cell($lane[$o['sam']]) : '' ?></td><td class="muted"><?= e(fmt_dt($o['last'], 'd/m H:i')) ?></td></tr>
    <?php endforeach; if (!$ops): ?><tr><td colspan="7" class="muted">Sem alterações no período.</td></tr><?php endif; ?></tbody></table>
  </section>

  <section class="pn px-t">
    <div class="pn-h"><h2>Atributos alterados</h2><span class="muted"><?= $totA ?> alterações de campo</span></div>
    <table><thead><tr class="cols"><th></th><th>A</th><th>B</th><th>C</th></tr><tr><th>#</th><th>Atributo</th><th>Alterações</th><th class="num">%</th></tr></thead><tbody>
    <?php foreach (array_slice($attrs, 0, 9) as $i => $r): ?>
      <tr><td class="rn"><?= $i + 1 ?></td><td><?= e(AttributeCatalog::label($r['label'])) ?></td><td class="bc"><?= $inbar((int) $r['value'], $amax) ?><b><?= (int) $r['value'] ?></b></td><td class="num"><?= round($r['value'] / $totA * 100) ?>%</td></tr>
    <?php endforeach; if (!$attrs): ?><tr><td colspan="4" class="muted">Sem alterações no período.</td></tr><?php endif; ?></tbody></table>
  </section>

  <section class="pn px-t">
    <div class="pn-h"><h2>Últimas ocorrências</h2><a class="small" href="<?= e(url('/auditoria')) ?>">Auditoria completa →</a></div>
    <table><thead><tr class="cols"><th></th><th>A</th><th>B</th><th>C</th><th>D</th></tr><tr><th>#</th><th>Quando</th><th>Evento</th><th>Operador → alvo</th><th>Detalhe</th></tr></thead><tbody>
    <?php foreach (array_slice($feed, 0, 8) as $i => $r): [$c, $lab] = $ev[$r['action']] ?? ['info', $r['action']]; ?>
      <tr><td class="rn"><?= $i + 1 ?></td><td class="mono"><?= e(fmt_dt($r['created_at'], 'd/m H:i')) ?></td><td><span class="chip <?= $c ?>"><?= e($lab) ?></span></td>
        <td><?= e($r['actor_sam']) ?><?= $r['target_sam'] ? ' → <span class="mono">' . e($r['target_sam']) . '</span>' : '' ?></td>
        <td class="muted"><?= !empty($r['attrs']) ? e(implode(', ', $r['attrs'])) : e($trunc((string) $r['detail'], 60)) ?></td></tr>
    <?php endforeach; ?></tbody></table>
  </section>
</div>
