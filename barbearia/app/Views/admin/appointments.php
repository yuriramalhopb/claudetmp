<div class="page-head">
  <h1>Agendamentos</h1>
  <a class="btn btn-primary" href="<?= e(url('/admin/agendamentos/novo')) ?>">+ Novo agendamento</a>
</div>
<form class="filters" method="get" action="<?= e(url('/admin/agendamentos')) ?>">
  <label class="field"><span>De</span><input type="date" name="de" value="<?= e($from) ?>"></label>
  <label class="field"><span>Até</span><input type="date" name="ate" value="<?= e($to) ?>"></label>
  <label class="field"><span>Status</span>
    <select name="status"><option value="">Todos</option>
      <?php foreach (STATUS_LABELS as $k => $v): ?><option value="<?= e($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
    </select></label>
  <?php if (!\App\Core\Auth::barberId()): ?>
  <label class="field"><span>Profissional</span>
    <select name="barbeiro"><option value="0">Todos</option>
      <?php foreach ($barbers as $b): ?><option value="<?= (int)$b['id'] ?>"<?= (int)$barber === (int)$b['id'] ? ' selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?>
    </select></label>
  <?php endif; ?>
  <label class="field"><span>Cliente</span><input type="search" name="q" value="<?= e($q) ?>" placeholder="Nome ou telefone"></label>
  <button class="btn" type="submit">Filtrar</button>
</form>
<div class="card">
  <?php if (!$rows): ?><p class="muted">Nenhum agendamento encontrado.</p><?php else: ?>
  <div class="table-wrap"><table class="table">
    <tr><th>Data</th><th>Cliente</th><th>Serviços</th><th>Profissional</th><th class="num">Valor</th><th>Origem</th><th>Status</th></tr>
    <?php foreach ($rows as $a): ?>
      <tr>
        <td class="nowrap"><a href="<?= e(url('/admin/agendamentos/' . $a['id'])) ?>"><?= e(fdate($a['starts_at'], 'd/m')) ?> <?= e(ftime($a['starts_at'])) ?></a></td>
        <td><?= e($a['cname']) ?></td>
        <td><?= e($a['services_names']) ?></td>
        <td><?= e($a['bname']) ?></td>
        <td class="num"><?= e(money($a['paid_total'] ?? $a['services_total'])) ?></td>
        <td class="muted small"><?= e(['online' => 'Site/app', 'admin' => 'Balcão', 'walkin' => 'Sem hora marcada'][$a['source']] ?? $a['source']) ?></td>
        <td><span class="badge <?= e($a['status']) ?>"><?= e(status_label($a['status'])) ?></span></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <?php if (count($rows) >= 500): ?><p class="muted small">Mostrando os primeiros 500 resultados — refine o filtro.</p><?php endif; ?>
  <?php endif; ?>
</div>
