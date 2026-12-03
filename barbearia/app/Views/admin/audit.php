<div class="page-head"><h1>Auditoria</h1></div>
<form class="filters" method="get" action="<?= e(url('/admin/auditoria')) ?>">
  <label class="field"><span>Buscar</span><input type="search" name="q" value="<?= e($q) ?>" placeholder="Ação, detalhe ou usuário"></label>
  <button class="btn" type="submit">Buscar</button>
</form>
<div class="card">
  <div class="table-wrap"><table class="table">
    <tr><th>Quando</th><th>Quem</th><th>Ação</th><th>Detalhes</th><th>IP</th></tr>
    <?php foreach ($rows as $r): ?>
      <tr><td class="nowrap small"><?= e(fdate($r['created_at'], 'd/m/Y H:i:s')) ?></td><td><?= e((string)($r['uname'] ?? '—')) ?></td><td><code><?= e($r['action']) ?></code><?= $r['entity'] ? ' <span class="muted small">' . e($r['entity']) . ' #' . (int)$r['entity_id'] . '</span>' : '' ?></td><td class="small"><?= e((string)$r['details']) ?></td><td class="small muted"><?= e((string)$r['ip']) ?></td></tr>
    <?php endforeach; ?>
  </table></div>
</div>
