<?php
$q = static fn(string $export) => url('/admin/relatorios?' . http_build_query(['de' => $from, 'ate' => $to, 'export' => $export]));
$totalRev = array_sum(array_column($barbers, 'revenue'));
$totalDone = array_sum(array_column($barbers, 'cnt'));
$statusMap = array_column($status, 'cnt', 'status');
$totalAppts = array_sum($statusMap);
$maxD = max(1, ...array_map(static fn($r) => (float)$r['v'], $daily ?: [['v' => 1]]));
$maxWd = max(1, ...array_map(static fn($r) => (int)$r['cnt'], $weekdays ?: [['cnt' => 1]]));
$wd = array_column($weekdays, 'cnt', 'wd');
$maxH = max(1, ...array_map(static fn($r) => (int)$r['cnt'], $hoursTop ?: [['cnt' => 1]]));
?>
<div class="page-head">
  <h1>Relatórios</h1>
  <div class="row"><a class="btn" href="<?= e($q('atendimentos')) ?>">Exportar atendimentos (CSV)</a></div>
</div>
<form class="filters" method="get" action="<?= e(url('/admin/relatorios')) ?>">
  <label class="field"><span>De</span><input type="date" name="de" value="<?= e($from) ?>"></label>
  <label class="field"><span>Até</span><input type="date" name="ate" value="<?= e($to) ?>"></label>
  <button class="btn" type="submit">Atualizar</button>
</form>

<div class="grid c4 mb">
  <div class="card kpi"><div class="l">Faturamento (atendimentos)</div><div class="v"><?= e(money($totalRev)) ?></div></div>
  <div class="card kpi"><div class="l">Atendimentos concluídos</div><div class="v"><?= (int)$totalDone ?></div><div class="muted small">de <?= (int)$totalAppts ?> agendamentos</div></div>
  <div class="card kpi"><div class="l">Ticket médio</div><div class="v"><?= e(money($totalDone ? $totalRev / $totalDone : 0)) ?></div></div>
  <div class="card kpi"><div class="l">Clientes atendidos</div><div class="v"><?= (int)$customers['active'] ?></div><div class="muted small"><?= (int)$customers['fresh'] ?> novos · <?= (int)$customers['active'] - (int)$customers['fresh'] ?> recorrentes</div></div>
  <div class="card kpi"><div class="l">Faltas</div><div class="v"><?= (int)($statusMap['no_show'] ?? 0) ?></div></div>
  <div class="card kpi"><div class="l">Cancelamentos</div><div class="v"><?= (int)($statusMap['cancelled'] ?? 0) ?></div></div>
</div>

<div class="card mb">
  <h3>Entradas por dia</h3>
  <?php if (!$daily): ?><p class="muted">Sem entradas no período.</p><?php else: ?>
  <div class="bars">
    <?php foreach ($daily as $d): ?><div style="height:<?= (int)round($d['v'] * 100 / $maxD) ?>%" data-tip="<?= e(fdate($d['d'], 'd/m') . ': ' . money($d['v'])) ?>"></div><?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<div class="grid c2">
  <div class="card">
    <div class="row between"><h3>Por profissional</h3><a class="btn btn-sm" href="<?= e($q('barbeiros')) ?>">CSV</a></div>
    <div class="table-wrap"><table class="table">
      <tr><th>Profissional</th><th class="num">Atend.</th><th class="num">Faturado</th><th class="num">Ticket</th><th class="num">Nota</th></tr>
      <?php foreach ($barbers as $b): ?><tr><td><?= e($b['name']) ?></td><td class="num"><?= (int)$b['cnt'] ?></td><td class="num"><?= e(money($b['revenue'])) ?></td><td class="num"><?= e(money($b['ticket'])) ?></td><td class="num"><?= $b['rating'] ? e(num($b['rating'], 1)) . ' ★' : '—' ?></td></tr><?php endforeach; ?>
    </table></div>
  </div>
  <div class="card">
    <div class="row between"><h3>Serviços mais vendidos</h3><a class="btn btn-sm" href="<?= e($q('servicos')) ?>">CSV</a></div>
    <div class="table-wrap"><table class="table">
      <tr><th>Serviço</th><th class="num">Qtde</th><th class="num">Valor</th></tr>
      <?php foreach ($services as $s): ?><tr><td><?= e($s['name']) ?></td><td class="num"><?= (int)$s['cnt'] ?></td><td class="num"><?= e(money($s['revenue'])) ?></td></tr><?php endforeach; ?>
    </table></div>
  </div>
  <div class="card">
    <h3>Dias da semana mais cheios</h3>
    <?php foreach ([1, 2, 3, 4, 5, 6, 0] as $i): $n = (int)($wd[$i] ?? 0); ?>
      <div class="row" style="flex-wrap:nowrap;margin-bottom:4px"><span style="width:44px"><?= e(WEEKDAYS_SHORT[$i]) ?></span><div style="flex:1;background:var(--surface2);border-radius:4px"><div style="width:<?= (int)round($n * 100 / $maxWd) ?>%;background:var(--brand);height:14px;border-radius:4px"></div></div><span class="muted small" style="width:32px;text-align:right"><?= $n ?></span></div>
    <?php endforeach; ?>
  </div>
  <div class="card">
    <h3>Horários mais procurados</h3>
    <?php foreach ($hoursTop as $h): ?>
      <div class="row" style="flex-wrap:nowrap;margin-bottom:4px"><span style="width:44px"><?= sprintf('%02dh', $h['h']) ?></span><div style="flex:1;background:var(--surface2);border-radius:4px"><div style="width:<?= (int)round($h['cnt'] * 100 / $maxH) ?>%;background:var(--brand);height:14px;border-radius:4px"></div></div><span class="muted small" style="width:32px;text-align:right"><?= (int)$h['cnt'] ?></span></div>
    <?php endforeach; ?>
    <?php if (!$hoursTop): ?><p class="muted">Sem dados.</p><?php endif; ?>
  </div>
  <div class="card">
    <h3>Melhores clientes</h3>
    <?php foreach ($top as $c): ?><div class="svc"><span><a href="<?= e(url('/admin/clientes/' . $c['id'])) ?>"><?= e($c['name']) ?></a> <span class="muted small"><?= (int)$c['cnt'] ?> visitas</span></span><strong><?= e(money($c['spent'])) ?></strong></div><?php endforeach; ?>
    <?php if (!$top): ?><p class="muted">Sem dados.</p><?php endif; ?>
  </div>
  <div class="card">
    <h3>Produtos vendidos</h3>
    <?php foreach ($products as $p): ?><div class="svc"><span><?= e($p['name']) ?> <span class="muted small"><?= (int)$p['qty'] ?> un.</span></span><strong><?= e(money($p['revenue'])) ?></strong></div><?php endforeach; ?>
    <?php if (!$products): ?><p class="muted">Sem vendas.</p><?php endif; ?>
  </div>
</div>
