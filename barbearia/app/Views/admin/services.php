<div class="page-head">
  <h1>Serviços</h1>
  <?php if (\App\Core\Auth::is('admin')): ?><a class="btn btn-primary" href="<?= e(url('/admin/servicos/novo')) ?>">+ Novo serviço</a><?php endif; ?>
</div>
<div class="card">
  <div class="table-wrap"><table class="table">
    <tr><th>Serviço</th><th>Categoria</th><th class="num">Duração</th><th class="num">Preço</th><th>No site</th><th>Status</th><th></th></tr>
    <?php foreach ($rows as $s): ?>
      <tr>
        <td><strong><?= e($s['name']) ?></strong><div class="muted small"><?= e((string)$s['description']) ?></div></td>
        <td><?= e($s['category']) ?></td>
        <td class="num"><?= (int)$s['duration_min'] ?> min</td>
        <td class="num"><?= e(money($s['price'])) ?></td>
        <td><?= $s['online'] ? 'Sim' : 'Só balcão' ?></td>
        <td><?= $s['active'] ? '<span class="badge done">ativo</span>' : '<span class="badge cancelled">inativo</span>' ?></td>
        <td class="right nowrap">
          <?php if (\App\Core\Auth::is('admin')): ?>
          <a class="btn btn-sm" href="<?= e(url('/admin/servicos/' . $s['id'] . '/editar')) ?>">Editar</a>
          <form method="post" action="<?= e(url('/admin/servicos/' . $s['id'] . '/excluir')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit" data-confirm="Excluir o serviço &quot;<?= e($s['name']) ?>&quot;? O histórico é mantido.">Excluir</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <?php if (!$rows): ?><p class="muted">Nenhum serviço cadastrado.</p><?php endif; ?>
</div>
