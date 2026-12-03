<?php
$prev = date('Y-m-d', strtotime($date . ' -1 day'));
$next = date('Y-m-d', strtotime($date . ' +1 day'));
$q = $filterBarber ? '&barbeiro=' . (int)$filterBarber : '';
$hourPx = round(60 * $ppm, 2);
$isToday = $date === date('Y-m-d');
$nowTop = null;
if ($isToday) {
    $nm = (int)date('G') * 60 + (int)date('i');
    if ($nm >= $gridMin && $nm <= $gridMax) {
        $nowTop = round(($nm - $gridMin) * $ppm, 1);
    }
}
$bodyH = round(($gridMax - $gridMin) * $ppm, 1);
?>
<div class="page-head">
  <h1>Agenda — <?= e(long_date($date)) ?><?= $isToday ? ' (hoje)' : '' ?></h1>
  <div class="row">
    <a class="btn btn-sm" href="<?= e(url('/admin/agenda?data=' . $prev . $q)) ?>">← Dia anterior</a>
    <a class="btn btn-sm" href="<?= e(url('/admin/agenda?data=' . date('Y-m-d') . $q)) ?>">Hoje</a>
    <a class="btn btn-sm" href="<?= e(url('/admin/agenda?data=' . $next . $q)) ?>">Próximo dia →</a>
    <form method="get" action="<?= e(url('/admin/agenda')) ?>" class="row" data-autosubmit>
      <input type="date" name="data" value="<?= e($date) ?>">
      <?php if (!\App\Core\Auth::barberId()): ?>
        <select name="barbeiro"><option value="0">Todos os profissionais</option>
          <?php foreach ($allBarbers as $b): ?><option value="<?= (int)$b['id'] ?>"<?= (int)$filterBarber === (int)$b['id'] ? ' selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?>
        </select>
      <?php endif; ?>
    </form>
  </div>
</div>
<p class="muted small">Clique num espaço vazio da agenda para criar um agendamento naquele horário.</p>

<div class="agenda" style="--hour:<?= $hourPx ?>px">
  <div class="times">
    <div class="colhead"></div>
    <div style="position:relative;height:<?= $bodyH ?>px">
      <?php for ($m = $gridMin; $m < $gridMax; $m += 60): ?>
        <div style="position:absolute;top:<?= round(($m - $gridMin) * $ppm, 1) ?>px"><?= sprintf('%02d:00', intdiv($m, 60)) ?></div>
      <?php endfor; ?>
    </div>
  </div>
  <?php if (!$cols): ?><div class="muted" style="padding:20px">Nenhum profissional cadastrado.</div><?php endif; ?>
  <?php foreach ($cols as $c): ?>
    <div class="col">
      <div class="colhead"><?= e($c['barber']['name']) ?></div>
      <div class="col-body" style="height:<?= $bodyH ?>px" data-barber="<?= (int)$c['barber']['id'] ?>" data-date="<?= e($date) ?>" data-start="<?= (int)$gridMin ?>" data-ppm="<?= e($ppm) ?>">
        <?php foreach ($c['blocks'] as $b): ?>
          <div class="blk <?= e($b['type']) ?>" style="top:<?= $b['top'] ?>px;height:<?= $b['height'] ?>px" title="<?= e($b['label']) ?>"><?= $b['type'] === 'timeoff' ? e($b['label']) : '' ?></div>
        <?php endforeach; ?>
        <?php foreach ($c['items'] as $a): ?>
          <a class="appt <?= e($a['status']) ?>" href="<?= e(url('/admin/agendamentos/' . $a['id'])) ?>" style="top:<?= $a['top'] ?>px;height:<?= $a['height'] ?>px"
             title="<?= e(ftime($a['starts_at']) . '–' . ftime($a['ends_at']) . ' · ' . $a['cname'] . ' · ' . $a['services_names'] . ' · ' . status_label($a['status'])) ?>">
            <b><?= e(ftime($a['starts_at'])) ?> <?= e($a['cname']) ?></b>
            <?= e($a['services_names']) ?>
          </a>
        <?php endforeach; ?>
        <?php if ($nowTop !== null): ?><div class="nowline" style="top:<?= $nowTop ?>px"<?= $c === $cols[0] ? ' id="nowline" data-top="' . $nowTop . '"' : '' ?>></div><?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="card mt">
  <h2>Lista do dia</h2>
  <?php if (!$appts): ?><p class="muted">Sem agendamentos neste dia.</p><?php else: ?>
  <div class="table-wrap"><table class="table">
    <tr><th>Hora</th><th>Cliente</th><th>Serviços</th><th>Profissional</th><th>Valor</th><th>Status</th></tr>
    <?php foreach ($appts as $a): ?>
      <tr>
        <td class="nowrap"><?= e(ftime($a['starts_at'])) ?>–<?= e(ftime($a['ends_at'])) ?></td>
        <td><a href="<?= e(url('/admin/agendamentos/' . $a['id'])) ?>"><?= e($a['cname']) ?></a> <a class="small" href="<?= e(wa_link($a['cphone'])) ?>" target="_blank" rel="noopener">💬</a></td>
        <td><?= e($a['services_names']) ?></td>
        <td><?= e($a['bname']) ?></td>
        <td class="num"><?= e(money($a['paid_total'] ?? $a['services_total'])) ?></td>
        <td><span class="badge <?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</div>
