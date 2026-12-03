<div class="page-head">
  <h1>Clientes <span class="muted small">(<?= (int)$total ?>)</span></h1>
  <div class="row">
    <?php if ($isAdmin): ?><a class="btn" href="<?= e(url('/admin/clientes?' . http_build_query(['q' => $q, 'filtro' => $filter, 'export' => 'csv']))) ?>">Exportar CSV</a><?php endif; ?>
    <?php if (!\App\Core\Auth::barberId()): ?><a class="btn btn-primary" href="<?= e(url('/admin/clientes/novo')) ?>">+ Novo cliente</a><?php endif; ?>
  </div>
</div>
<form class="filters" method="get" action="<?= e(url('/admin/clientes')) ?>">
  <label class="field"><span>Buscar</span><input type="search" name="q" value="<?= e($q) ?>" placeholder="Nome, telefone ou e-mail"></label>
  <label class="field"><span>Filtro</span>
    <select name="filtro">
      <?php foreach (['' => 'Todos', 'inativos' => 'Sumidos (45+ dias)', 'aniversario' => 'Aniversariantes do mês', 'novos' => 'Novos (30 dias)', 'bloqueados' => 'Bloqueados'] as $k => $v): ?>
        <option value="<?= e($k) ?>"<?= $filter === $k ? ' selected' : '' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select></label>
  <label class="field"><span>Ordenar</span>
    <select name="ordem">
      <?php foreach (['' => 'Nome', 'recentes' => 'Mais recentes', 'visitas' => 'Mais visitas', 'gasto' => 'Maior gasto', 'ultima' => 'Última visita'] as $k => $v): ?>
        <option value="<?= e($k) ?>"<?= $sort === $k ? ' selected' : '' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select></label>
  <button class="btn" type="submit">Filtrar</button>
</form>
<div class="card">
  <?php if (!$rows): ?><p class="muted">Nenhum cliente encontrado.</p><?php else: ?>
  <div class="table-wrap"><table class="table">
    <tr><th>Nome</th><th>WhatsApp</th><th class="num">Visitas</th><th>Última visita</th><th class="num">Total gasto</th><th></th></tr>
    <?php foreach ($rows as $c): ?>
      <tr>
        <td><a href="<?= e(url('/admin/clientes/' . $c['id'])) ?>"><?= e($c['name']) ?></a> <?= $c['blocked'] ? '<span class="badge failed">bloqueado</span>' : '' ?></td>
        <td class="nowrap"><a href="<?= e(wa_link($c['phone'])) ?>" target="_blank" rel="noopener"><?= e(\App\Services\Phone::format($c['phone'])) ?></a><?= $c['whatsapp_optin'] ? '' : ' <span class="muted small">(sem msgs)</span>' ?></td>
        <td class="num"><?= (int)$c['visits'] ?></td>
        <td><?= e(fdate($c['last_visit'])) ?: '—' ?></td>
        <td class="num"><?= e(money($c['spent'])) ?></td>
        <td class="right"><a class="btn btn-sm" href="<?= e(url('/admin/agendamentos/novo?telefone=' . $c['phone'])) ?>">Agendar</a></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <?php if ($pages > 1): ?>
    <div class="pager">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a class="btn btn-sm<?= $i === $page ? ' btn-primary' : '' ?>" href="<?= e(url('/admin/clientes?' . http_build_query(['q' => $q, 'filtro' => $filter, 'ordem' => $sort, 'pagina' => $i]))) ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
  <?php endif; ?>
</div>
