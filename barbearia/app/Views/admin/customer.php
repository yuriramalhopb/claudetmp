<div class="page-head">
  <h1><?= e($c['name']) ?> <?= $c['blocked'] ? '<span class="badge failed">bloqueado</span>' : '' ?></h1>
  <div class="row">
    <a class="btn" href="<?= e(wa_link($c['phone'])) ?>" target="_blank" rel="noopener">Abrir WhatsApp</a>
    <?php if (!\App\Core\Auth::barberId()): ?>
      <a class="btn btn-primary" href="<?= e(url('/admin/agendamentos/novo?telefone=' . $c['phone'])) ?>">Agendar</a>
      <a class="btn" href="<?= e(url('/admin/clientes/' . $c['id'] . '/editar')) ?>">Editar</a>
    <?php endif; ?>
  </div>
</div>
<div class="grid c2">
  <div class="card">
    <h3>Dados</h3>
    <div class="svc"><span>WhatsApp</span><strong><?= e(\App\Services\Phone::format($c['phone'])) ?></strong></div>
    <div class="svc"><span>E-mail</span><strong><?= e((string)$c['email']) ?: '—' ?></strong></div>
    <div class="svc"><span>Aniversário</span><strong><?= e(fdate($c['birthday'])) ?: '—' ?></strong></div>
    <div class="svc"><span>Cliente desde</span><strong><?= e(fdate($c['created_at'])) ?></strong></div>
    <div class="svc"><span>Mensagens de WhatsApp</span><strong><?= $c['whatsapp_optin'] ? 'Aceita' : 'Não aceita' ?></strong></div>
    <div class="svc"><span>Visitas / gasto total</span><strong><?= (int)$c['visits'] ?> · <?= e(money($c['spent'])) ?></strong></div>
    <div class="svc"><span>Última visita</span><strong><?= e(fdate($c['last_visit'])) ?: '—' ?></strong></div>
    <?php if ($c['notes']): ?><h3 class="mt">Observações</h3><p class="pre-line"><?= e($c['notes']) ?></p><?php endif; ?>
  </div>
  <div>
    <?php if ($loyalty['enabled']): ?>
    <div class="card mb">
      <h3>Fidelidade</h3>
      <div class="loyalty-bar"><i style="width:<?= (int)round($loyalty['cycle'] * 100 / $loyalty['goal']) ?>%"></i></div>
      <p class="small mt"><?= (int)$loyalty['cycle'] ?> de <?= (int)$loyalty['goal'] ?> atendimentos para: <strong><?= e($loyalty['reward']) ?></strong>
        <?= $loyalty['available'] > 0 ? '<br>🎁 <strong>' . (int)$loyalty['available'] . ' brinde(s) disponível(is)</strong>' : '' ?></p>
    </div>
    <?php endif; ?>
    <?php if (!\App\Core\Auth::barberId()): ?>
    <div class="card mb">
      <h3>Enviar mensagem</h3>
      <form method="post" action="<?= e(url('/admin/clientes/' . $c['id'] . '/mensagem')) ?>">
        <?= csrf_field() ?>
        <?= area('Mensagem (use {nome} para o primeiro nome)', 'text', '', 3, ['maxlength' => 1000]) ?>
        <button class="btn btn-sm" type="submit"><?= $waMode === 'manual' ? 'Criar mensagem (envio manual)' : 'Enviar pelo sistema' ?></button>
      </form>
    </div>
    <?php endif; ?>
    <?php if ($messages): ?>
    <div class="card">
      <h3>Últimas mensagens</h3>
      <?php foreach ($messages as $m): ?>
        <div class="svc"><div><strong><?= e(\App\Services\Messages::DEFAULTS[$m['kind']][0] ?? $m['kind']) ?></strong><div class="muted small"><?= e(mb_strimwidth($m['body'], 0, 90, '…')) ?></div></div>
          <div class="right"><span class="badge <?= e($m['status']) ?>"><?= e($m['status']) ?></span><div class="muted small"><?= e(fdate($m['sent_at'] ?: $m['scheduled_at'], 'd/m H:i')) ?></div></div></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<div class="card mt">
  <h3>Histórico</h3>
  <?php if (!$history): ?><p class="muted">Sem atendimentos.</p><?php else: ?>
  <div class="table-wrap"><table class="table">
    <tr><th>Data</th><th>Serviços</th><th>Profissional</th><th class="num">Valor</th><th>Status</th></tr>
    <?php foreach ($history as $a): ?>
      <tr>
        <td class="nowrap"><a href="<?= e(url('/admin/agendamentos/' . $a['id'])) ?>"><?= e(fdate($a['starts_at'])) ?> <?= e(ftime($a['starts_at'])) ?></a></td>
        <td><?= e($a['services_names']) ?></td><td><?= e($a['bname']) ?></td>
        <td class="num"><?= e(money($a['paid_total'] ?? $a['services_total'])) ?></td>
        <td><span class="badge <?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</div>
<?php if ($isAdmin): ?>
  <form method="post" action="<?= e(url('/admin/clientes/' . $c['id'] . '/excluir')) ?>" class="mt">
    <?= csrf_field() ?>
    <button class="btn btn-sm btn-danger" type="submit" data-confirm="Excluir este cliente? Só é possível se ele não tiver histórico.">Excluir cliente</button>
  </form>
<?php endif; ?>
