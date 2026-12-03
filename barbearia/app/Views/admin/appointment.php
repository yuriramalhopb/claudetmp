<?php
$st = $a['status'];
$open = in_array($st, ['pending', 'confirmed', 'in_progress'], true);
$act = static function (int $id, string $action, string $label, string $cls = '', string $confirm = ''): string {
    return '<form method="post" action="' . e(url('/admin/agendamentos/' . $id . '/status')) . '" class="inline-form">' . csrf_field()
        . '<input type="hidden" name="action" value="' . e($action) . '"><button class="btn btn-sm ' . $cls . '" type="submit"'
        . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . e($label) . '</button></form>';
};
$serviceIds = implode(',', array_filter(array_column($services, 'service_id')));
?>
<div class="page-head">
  <h1>Agendamento #<?= (int)$a['id'] ?> <span class="badge <?= e($st) ?>"><?= e(status_label($st)) ?></span></h1>
  <a class="btn btn-ghost" href="<?= e(url('/admin/agenda?data=' . substr($a['starts_at'], 0, 10))) ?>">← Agenda</a>
</div>

<div class="grid c2">
  <div class="card">
    <h3>Detalhes</h3>
    <div class="svc"><span>Cliente</span><strong><a href="<?= e(url('/admin/clientes/' . $a['customer_id'])) ?>"><?= e($a['cname']) ?></a></strong></div>
    <div class="svc"><span>WhatsApp</span><strong><a href="<?= e(wa_link($a['cphone'])) ?>" target="_blank" rel="noopener"><?= e(\App\Services\Phone::format($a['cphone'])) ?></a></strong></div>
    <div class="svc"><span>Quando</span><strong><?= e(long_date(substr($a['starts_at'], 0, 10))) ?>, <?= e(ftime($a['starts_at'])) ?>–<?= e(ftime($a['ends_at'])) ?></strong></div>
    <div class="svc"><span>Profissional</span><strong><?= e($a['bname']) ?></strong></div>
    <div class="svc"><span>Origem</span><strong><?= e(['online' => 'Site/app', 'admin' => 'Balcão', 'walkin' => 'Sem hora marcada'][$a['source']] ?? '') ?></strong></div>
    <h3 class="mt">Serviços</h3>
    <?php foreach ($services as $s): ?><div class="svc"><span><?= e($s['name']) ?> <span class="muted small">· <?= (int)$s['duration_min'] ?> min</span></span><strong><?= e(money($s['price'])) ?></strong></div><?php endforeach; ?>
    <div class="svc"><span>Total dos serviços</span><strong><?= e(money($a['services_total'])) ?></strong></div>
    <?php if ($st === 'done'): ?>
      <?php if ((float)$a['discount'] > 0): ?><div class="svc"><span>Desconto<?= $a['loyalty_used'] ? ' (fidelidade)' : '' ?></span><strong>− <?= e(money($a['discount'])) ?></strong></div><?php endif; ?>
      <div class="svc"><span>Pago (<?= e(PAYMENT_METHODS[$a['payment_method']] ?? '') ?>)</span><strong><?= e(money($a['paid_total'])) ?></strong></div>
      <?php if ((float)$a['tip'] > 0): ?><div class="svc"><span>Gorjeta</span><strong><?= e(money($a['tip'])) ?></strong></div><?php endif; ?>
      <?php if ($sale): ?><div class="svc"><span>Produtos vendidos</span><strong><?= e(money($sale['total'])) ?></strong></div><?php endif; ?>
      <?php if ($review): ?><div class="svc"><span>Avaliação</span><strong class="stars"><?= e(star_html((float)$review['rating'])) ?></strong></div><?php if ($review['comment']): ?><p class="muted">“<?= e($review['comment']) ?>”</p><?php endif; ?><?php endif; ?>
    <?php endif; ?>
    <?php if ($st === 'cancelled'): ?><p class="muted mt">Cancelado por <?= $a['cancelled_by'] === 'customer' ? 'o cliente' : 'a equipe' ?><?= $a['cancel_reason'] ? ': ' . e($a['cancel_reason']) : '' ?>.</p><?php endif; ?>

    <form method="post" action="<?= e(url('/admin/agendamentos/' . $a['id'] . '/notas')) ?>" class="mt">
      <?= csrf_field() ?>
      <?= area('Observação do atendimento', 'notes', (string)$a['notes'], 2, ['maxlength' => 500]) ?>
      <button class="btn btn-sm" type="submit">Salvar observação</button>
    </form>
  </div>

  <div>
    <div class="card mb">
      <h3>Ações</h3>
      <div class="row">
        <?php if ($st === 'pending') echo $act((int)$a['id'], 'confirm', 'Confirmar', 'btn-ok'); ?>
        <?php if (in_array($st, ['pending', 'confirmed'], true)) echo $act((int)$a['id'], 'start', 'Iniciar atendimento'); ?>
        <?php if ($open) echo $act((int)$a['id'], 'noshow', 'Marcar falta', '', 'Marcar que o cliente faltou?'); ?>
        <?php if (in_array($st, ['no_show', 'in_progress'], true)) echo $act((int)$a['id'], 'undo', 'Desfazer'); ?>
        <?php if (in_array($st, ['pending', 'confirmed'], true)): ?>
          <form method="post" action="<?= e(url('/admin/agendamentos/' . $a['id'] . '/status')) ?>" class="row">
            <?= csrf_field() ?><input type="hidden" name="action" value="cancel">
            <input type="text" name="reason" placeholder="Motivo (opcional)" maxlength="200" style="width:200px;min-height:34px">
            <button class="btn btn-sm btn-danger" type="submit" data-confirm="Cancelar e avisar o cliente?">Cancelar</button>
          </form>
        <?php endif; ?>
        <?php if ($st === 'done' && $isAdmin) echo $act((int)$a['id'], 'reopen', 'Reabrir (desfaz pagamento)', 'btn-danger', 'Reabrir o atendimento? Os lançamentos do caixa e o estoque serão revertidos.'); ?>
      </div>
    </div>

    <?php if (in_array($st, ['pending', 'confirmed'], true)): ?>
    <div class="card mb">
      <h3>Remarcar</h3>
      <form method="post" action="<?= e(url('/admin/agendamentos/' . $a['id'] . '/remarcar')) ?>" id="resched-form" data-id="<?= (int)$a['id'] ?>" data-barber="<?= (int)$a['barber_id'] ?>" data-services="<?= e($serviceIds) ?>" data-nodisable>
        <?= csrf_field() ?>
        <div class="grid c2">
          <?= field('Nova data', 'date', substr($a['starts_at'], 0, 10), ['type' => 'date', 'required' => true]) ?>
          <?= field('Novo horário', 'time', ftime($a['starts_at']), ['type' => 'time', 'required' => true, 'step' => 300]) ?>
        </div>
        <?php if (!\App\Core\Auth::barberId()): ?><?= select('Profissional', 'barber_id', array_column($barbers, 'name', 'id'), $a['barber_id']) ?><?php endif; ?>
        <div class="chips mb" id="resched-slots"></div>
        <?= check('Encaixe (ignorar conflito de horário)', 'force', false) ?>
        <button class="btn btn-sm" type="submit">Remarcar e avisar cliente</button>
      </form>
    </div>
    <?php endif; ?>

    <?php if ($open): ?>
    <div class="card mb">
      <h3>Finalizar e receber</h3>
      <form method="post" action="<?= e(url('/admin/agendamentos/' . $a['id'] . '/pagamento')) ?>">
        <?= csrf_field() ?>
        <div class="grid c2">
          <?= select('Forma de pagamento', 'payment_method', PAYMENT_METHODS, 'pix') ?>
          <?= field('Desconto (R$)', 'discount', '', ['inputmode' => 'decimal', 'placeholder' => '0,00']) ?>
          <?= field('Gorjeta (R$)', 'tip', '', ['inputmode' => 'decimal', 'placeholder' => '0,00']) ?>
        </div>
        <?php if ($loyalty['enabled'] && $loyalty['available'] > 0): ?>
          <?= check('🎁 Resgatar fidelidade (' . $loyalty['reward'] . ') — desconto no 1º serviço', 'loyalty', false) ?>
        <?php elseif ($loyalty['enabled']): ?>
          <p class="muted small">Fidelidade: <?= (int)$loyalty['cycle'] ?>/<?= (int)$loyalty['goal'] ?> atendimentos.</p>
        <?php endif; ?>
        <?php if ($products): ?>
          <details class="mb"><summary>Vender produtos junto <span class="muted small">(<span id="products-total">R$ 0,00</span>)</span></summary>
            <?php foreach ($products as $p): ?>
              <div class="row between" style="margin-top:6px"><span><?= e($p['name']) ?> <span class="muted small">· <?= e(money($p['price'])) ?> · estoque <?= (int)$p['stock'] ?></span></span>
                <input type="number" name="products[<?= (int)$p['id'] ?>]" min="0" max="<?= (int)$p['stock'] ?>" value="0" data-product-price="<?= e($p['price']) ?>" style="width:80px;min-height:36px"></div>
            <?php endforeach; ?>
          </details>
        <?php endif; ?>
        <p class="muted small">Total dos serviços: <strong><?= e(money($a['services_total'])) ?></strong></p>
        <button class="btn btn-primary" type="submit">Concluir atendimento</button>
      </form>
    </div>
    <?php endif; ?>

    <div class="card">
      <h3>WhatsApp</h3>
      <div class="row mb">
        <?php foreach ($quick as $q): ?><a class="btn btn-sm" href="<?= e($q['link']) ?>" target="_blank" rel="noopener"><?= e($q['label']) ?></a><?php endforeach; ?>
      </div>
      <p class="muted small">Os botões acima abrem o WhatsApp com a mensagem pronta. Para enviar pelo sistema (fila):</p>
      <?php if (!\App\Core\Auth::barberId()): ?>
      <form method="post" action="<?= e(url('/admin/agendamentos/' . $a['id'] . '/mensagem')) ?>" class="row">
        <?= csrf_field() ?>
        <select name="kind" style="width:auto"><?php foreach (['confirmation', 'reminder_24h', 'reminder_2h', 'reschedule', 'review_request'] as $k): ?><option value="<?= e($k) ?>"><?= e(\App\Services\Messages::DEFAULTS[$k][0]) ?></option><?php endforeach; ?></select>
        <button class="btn btn-sm" type="submit">Enviar pelo sistema</button>
      </form>
      <?php endif; ?>
      <?php if ($messages): ?>
        <div class="table-wrap mt"><table class="table">
          <?php foreach ($messages as $m): ?>
            <tr><td><?= e(\App\Services\Messages::DEFAULTS[$m['kind']][0] ?? $m['kind']) ?></td><td><span class="badge <?= e($m['status']) ?>"><?= e($m['status']) ?></span></td><td class="small muted"><?= e(fdate($m['sent_at'] ?: $m['scheduled_at'], 'd/m H:i')) ?><?= $m['error'] ? ' · ' . e($m['error']) : '' ?></td></tr>
          <?php endforeach; ?>
        </table></div>
      <?php endif; ?>
    </div>
  </div>
</div>
