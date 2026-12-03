<div class="page-head">
  <h1>Financeiro</h1>
  <div class="row">
    <a class="btn" href="<?= e(url('/admin/financeiro?' . http_build_query(['de' => $from, 'ate' => $to, 'tipo' => $kind, 'export' => 'csv']))) ?>">Exportar CSV</a>
    <a class="btn" href="<?= e(url('/admin/comissoes')) ?>">Comissões</a>
  </div>
</div>
<form class="filters" method="get" action="<?= e(url('/admin/financeiro')) ?>">
  <label class="field"><span>De</span><input type="date" name="de" value="<?= e($from) ?>"></label>
  <label class="field"><span>Até</span><input type="date" name="ate" value="<?= e($to) ?>"></label>
  <label class="field"><span>Tipo</span><select name="tipo"><option value="">Entradas e saídas</option><option value="in"<?= $kind === 'in' ? ' selected' : '' ?>>Só entradas</option><option value="out"<?= $kind === 'out' ? ' selected' : '' ?>>Só saídas</option></select></label>
  <button class="btn" type="submit">Filtrar</button>
</form>

<div class="grid c4 mb">
  <div class="card kpi"><div class="l">Entradas</div><div class="v" style="color:var(--ok)"><?= e(money($sum['inflow'])) ?></div></div>
  <div class="card kpi"><div class="l">Saídas</div><div class="v" style="color:var(--bad)"><?= e(money($sum['outflow'])) ?></div></div>
  <div class="card kpi"><div class="l">Resultado</div><div class="v"><?= e(money($sum['inflow'] - $sum['outflow'])) ?></div></div>
  <div class="card">
    <div class="l muted small">ENTRADAS POR FORMA</div>
    <?php foreach ($byMethod as $m): ?><div class="svc" style="padding:4px 0"><span><?= e(PAYMENT_METHODS[$m['method']] ?? $m['method']) ?></span><strong><?= e(money($m['total'])) ?></strong></div><?php endforeach; ?>
  </div>
</div>

<div class="grid c2">
  <div class="card">
    <h3>Novo lançamento</h3>
    <form method="post" action="<?= e(url('/admin/financeiro')) ?>">
      <?= csrf_field() ?>
      <div class="grid c2">
        <label class="field"><span>Tipo</span><select name="kind"><option value="out">Saída (despesa)</option><option value="in">Entrada</option></select></label>
        <label class="field"><span>Categoria</span>
          <select name="category">
            <optgroup label="Saídas"><?php foreach ($categories['out'] as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></optgroup>
            <optgroup label="Entradas"><?php foreach ($categories['in'] as $k => $v): ?><option value="<?= e($k) ?>" data-in="1"><?= e($v) ?></option><?php endforeach; ?></optgroup>
          </select></label>
        <?= field('Valor (R$)', 'amount', '', ['inputmode' => 'decimal', 'required' => true]) ?>
        <?= field('Data', 'date', date('Y-m-d'), ['type' => 'date', 'required' => true]) ?>
      </div>
      <?= field('Descrição', 'description', '', ['maxlength' => 255]) ?>
      <?= select('Forma', 'method', ['' => '—'] + PAYMENT_METHODS, '') ?>
      <button class="btn btn-primary" type="submit">Registrar</button>
      <p class="hint mt">Atendimentos e vendas entram sozinhos no caixa ao serem concluídos.</p>
    </form>
  </div>
  <div class="card">
    <h3>Por categoria</h3>
    <?php foreach ($byCategory as $c): ?>
      <div class="svc"><span><?= $c['kind'] === 'in' ? '⬆️' : '⬇️' ?> <?= e($categories[$c['kind']][$c['category']] ?? $c['category']) ?></span><strong><?= e(money($c['total'])) ?></strong></div>
    <?php endforeach; ?>
    <?php if (!$byCategory): ?><p class="muted">Sem lançamentos no período.</p><?php endif; ?>
  </div>
</div>

<div class="card mt">
  <h3>Lançamentos</h3>
  <div class="table-wrap"><table class="table">
    <tr><th>Data</th><th>Categoria</th><th>Descrição</th><th>Forma</th><th>Profissional</th><th class="num">Valor</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="nowrap"><?= e(fdate($r['occurred_on'])) ?></td>
        <td><?= e($categories[$r['kind']][$r['category']] ?? $r['category']) ?></td>
        <td><?= e((string)$r['description']) ?></td>
        <td><?= e(PAYMENT_METHODS[$r['method']] ?? (string)$r['method']) ?></td>
        <td><?= e((string)$r['bname']) ?></td>
        <td class="num" style="color:<?= $r['kind'] === 'in' ? 'var(--ok)' : 'var(--bad)' ?>"><?= $r['kind'] === 'in' ? '+' : '−' ?> <?= e(money($r['amount'])) ?></td>
        <td class="right"><?php if (!$r['appointment_id'] && !$r['sale_id']): ?><form method="post" action="<?= e(url('/admin/financeiro/' . $r['id'] . '/excluir')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit" data-confirm="Excluir este lançamento?">×</button></form><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <?php if (!$rows): ?><p class="muted">Sem lançamentos no período.</p><?php endif; ?>
</div>
