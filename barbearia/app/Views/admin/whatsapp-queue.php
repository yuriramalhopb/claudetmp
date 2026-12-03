<div class="page-head"><h1>Fila de mensagens</h1><a class="btn btn-ghost" href="<?= e(url('/admin/whatsapp')) ?>">← WhatsApp</a></div>
<form class="filters" method="get" action="<?= e(url('/admin/whatsapp/fila')) ?>" data-autosubmit>
  <label class="field"><span>Status</span>
    <select name="status"><option value="">Todos</option>
      <?php foreach (['pending' => 'Na fila', 'manual' => 'Envio manual', 'sent' => 'Enviadas', 'failed' => 'Com erro', 'cancelled' => 'Canceladas'] as $k => $v): ?><option value="<?= e($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
    </select></label>
</form>
<div class="card">
  <div class="table-wrap"><table class="table">
    <tr><th>Quando</th><th>Para</th><th>Tipo</th><th>Mensagem</th><th>Status</th><th></th></tr>
    <?php foreach ($rows as $m): ?>
      <tr>
        <td class="nowrap small"><?= e(fdate($m['sent_at'] ?: $m['scheduled_at'], 'd/m H:i')) ?></td>
        <td><?= e((string)($m['cname'] ?? '')) ?><div class="muted small"><?= e(\App\Services\Phone::format($m['phone'])) ?></div></td>
        <td class="small"><?= e(\App\Services\Messages::DEFAULTS[$m['kind']][0] ?? $m['kind']) ?></td>
        <td class="small" title="<?= e($m['body']) ?>"><?= e(mb_strimwidth($m['body'], 0, 70, '…')) ?><?= $m['error'] ? '<div style="color:var(--bad)">' . e($m['error']) . '</div>' : '' ?></td>
        <td><span class="badge <?= e($m['status']) ?>"><?= e($m['status']) ?></span><?= $m['attempts'] ? '<div class="muted small">' . (int)$m['attempts'] . ' tentativa(s)</div>' : '' ?></td>
        <td class="right nowrap">
          <?php if (in_array($m['status'], ['manual', 'pending'], true)): ?><a class="btn btn-sm btn-ok" href="<?= e(wa_link($m['phone'], $m['body'])) ?>" target="_blank" rel="noopener">Abrir</a><?php endif; ?>
          <?php if ($m['status'] === 'failed'): ?><form method="post" action="<?= e(url('/admin/whatsapp/fila/' . $m['id'] . '/reenviar')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-sm" type="submit">Reenviar</button></form><?php endif; ?>
          <?php if (in_array($m['status'], ['manual', 'pending', 'failed'], true)): ?><form method="post" action="<?= e(url('/admin/whatsapp/fila/' . $m['id'] . '/cancelar')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-sm btn-ghost" type="submit">Cancelar</button></form><?php endif; ?>
          <?php if ($m['status'] === 'manual'): ?><form method="post" action="<?= e(url('/admin/whatsapp/fila/' . $m['id'] . '/enviado')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-sm" type="submit">Enviada</button></form><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <?php if (!$rows): ?><p class="muted">Nenhuma mensagem.</p><?php endif; ?>
</div>
