<?php
$cronLast = \App\Models\Setting::get('cron_last_run');
$cronStale = $isAdmin && \App\Services\Whatsapp::mode() !== 'off' && (!$cronLast || strtotime($cronLast) < time() - 900);
?>
<div class="page-head">
  <h1>Painel</h1>
  <a class="btn btn-primary" href="<?= e(url('/admin/agenda')) ?>">Abrir agenda de hoje</a>
</div>

<?php if ($cronStale): ?>
  <div class="flash error"><strong>Os lembretes automáticos não estão rodando.</strong> Configure o cron do servidor (veja <a href="<?= e(url('/admin/whatsapp')) ?>">WhatsApp</a>) para enviar lembretes, pedidos de avaliação e mensagens de aniversário.</div>
<?php endif; ?>
<?php if ($needCheckout): ?>
  <div class="flash info"><?= (int)$needCheckout ?> atendimento(s) já passaram do horário e ainda não foram fechados. <a href="<?= e(url('/admin/agendamentos?de=' . date('Y-m-d', strtotime('-30 days')) . '&ate=' . date('Y-m-d') . '&status=confirmed')) ?>">Ver confirmados</a></div>
<?php endif; ?>
<?php if ($pendingConfirm): ?>
  <div class="flash info"><?= (int)$pendingConfirm ?> agendamento(s) aguardando sua confirmação. <a href="<?= e(url('/admin/agendamentos?status=pending&ate=' . date('Y-m-d', strtotime('+60 days')))) ?>">Ver pendentes</a></div>
<?php endif; ?>
<?php if (!empty($manualMsgs)): ?>
  <div class="flash info"><?= (int)$manualMsgs ?> mensagem(ns) de WhatsApp prontas para enviar com 1 clique. <a href="<?= e(url('/admin/whatsapp')) ?>">Abrir</a></div>
<?php endif; ?>
<?php if ($isAdmin && !empty($failedMsgs)): ?>
  <div class="flash error"><?= (int)$failedMsgs ?> mensagem(ns) de WhatsApp falharam nos últimos 7 dias. <a href="<?= e(url('/admin/whatsapp/fila?status=failed')) ?>">Ver erros</a></div>
<?php endif; ?>

<div class="grid c4 mb">
  <div class="card kpi"><div class="l">Hoje</div><div class="v"><?= (int)($today['total'] ?? 0) ?></div><div class="muted small"><?= (int)($today['open'] ?? 0) ?> em aberto · <?= (int)($today['done'] ?? 0) ?> concluídos</div></div>
  <?php if ($isAdmin): ?>
    <div class="card kpi"><div class="l">Faturamento hoje</div><div class="v"><?= e(money($revToday)) ?></div></div>
    <div class="card kpi"><div class="l">Faturamento do mês</div><div class="v"><?= e(money($revMonth)) ?></div><div class="muted small">Saídas: <?= e(money($expMonth)) ?> · Saldo: <?= e(money($revMonth - $expMonth)) ?></div></div>
    <div class="card kpi"><div class="l">Ticket médio (mês)</div><div class="v"><?= e(money($ticket)) ?></div><div class="muted small"><?= (int)$doneMonth ?> atendimentos</div></div>
    <div class="card kpi"><div class="l">Novos clientes (mês)</div><div class="v"><?= (int)$newCustomers ?></div></div>
    <div class="card kpi"><div class="l">Faltas (mês)</div><div class="v"><?= e(num($noShowRate, 1)) ?>%</div></div>
    <div class="card kpi"><div class="l">Avaliação média</div><div class="v"><?= $rating['total'] ? e(num($rating['avg'], 1)) . ' ★' : '—' ?></div><div class="muted small"><?= (int)$rating['total'] ?> avaliações<?= $hiddenReviews ? ' · ' . (int)$hiddenReviews . ' ocultas' : '' ?></div></div>
  <?php endif; ?>
</div>

<div class="grid c2">
  <div class="card">
    <h2>Próximos atendimentos de hoje</h2>
    <?php if (!$upcoming): ?><p class="muted">Nada pendente para hoje.</p><?php endif; ?>
    <?php foreach ($upcoming as $a): ?>
      <div class="svc">
        <div>
          <strong><?= e(ftime($a['starts_at'])) ?></strong> · <a href="<?= e(url('/admin/agendamentos/' . $a['id'])) ?>"><?= e($a['cname']) ?></a>
          <div class="muted small"><?= e($a['services_names']) ?> · <?= e($a['bname']) ?></div>
        </div>
        <span class="badge <?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if ($isAdmin): ?>
  <div class="card">
    <h2>Entradas — últimos 14 dias</h2>
    <?php $max = max(1.0, max(array_column($chart, 'v'))); ?>
    <div class="bars">
      <?php foreach ($chart as $c): ?>
        <div style="height:<?= (int)round($c['v'] * 100 / $max) ?>%" data-tip="<?= e(fdate($c['d'], 'd/m') . ': ' . money($c['v'])) ?>"></div>
      <?php endforeach; ?>
    </div>
    <div class="row between muted small mt"><span><?= e(fdate($chart[0]['d'], 'd/m')) ?></span><span><?= e(fdate($chart[13]['d'], 'd/m')) ?></span></div>
    <?php if ($lowStock): ?>
      <h3 class="mt">Estoque baixo</h3>
      <?php foreach ($lowStock as $p): ?><div class="svc"><span><?= e($p['name']) ?></span><strong><?= (int)$p['stock'] ?> un. (mín. <?= (int)$p['min_stock'] ?>)</strong></div><?php endforeach; ?>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
