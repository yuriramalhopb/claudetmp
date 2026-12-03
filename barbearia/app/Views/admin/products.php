<div class="page-head">
  <h1>Produtos e estoque</h1>
  <div class="row">
    <a class="btn" href="<?= e(url('/admin/vendas')) ?>">Vender produto</a>
    <?php if ($isAdmin): ?><a class="btn btn-primary" href="<?= e(url('/admin/produtos/novo')) ?>">+ Novo produto</a><?php endif; ?>
  </div>
</div>
<div class="card">
  <div class="table-wrap"><table class="table">
    <tr><th>Produto</th><th class="num">Preço</th><?php if ($isAdmin): ?><th class="num">Custo</th><?php endif; ?><th class="num">Estoque</th><th>Ajustar estoque</th><th></th></tr>
    <?php foreach ($rows as $p): $low = $p['active'] && (int)$p['stock'] <= (int)$p['min_stock']; ?>
      <tr style="<?= $p['active'] ? '' : 'opacity:.55' ?>">
        <td><strong><?= e($p['name']) ?></strong> <?= $p['sku'] ? '<span class="muted small">' . e($p['sku']) . '</span>' : '' ?> <?= $p['active'] ? '' : '<span class="badge cancelled">inativo</span>' ?></td>
        <td class="num"><?= e(money($p['price'])) ?></td>
        <?php if ($isAdmin): ?><td class="num"><?= e(money($p['cost'])) ?></td><?php endif; ?>
        <td class="num"><?= $low ? '<span class="badge failed">' . (int)$p['stock'] . ' (baixo)</span>' : (int)$p['stock'] ?></td>
        <td>
          <form method="post" action="<?= e(url('/admin/produtos/' . $p['id'] . '/estoque')) ?>" class="row" style="flex-wrap:nowrap">
            <?= csrf_field() ?>
            <input type="number" name="delta" placeholder="+/−" style="width:80px;min-height:34px">
            <button class="btn btn-sm" type="submit">Aplicar</button>
          </form>
        </td>
        <td class="right nowrap">
          <?php if ($isAdmin): ?>
            <a class="btn btn-sm" href="<?= e(url('/admin/produtos/' . $p['id'] . '/editar')) ?>">Editar</a>
            <form method="post" action="<?= e(url('/admin/produtos/' . $p['id'] . '/excluir')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit" data-confirm="Excluir este produto?">Excluir</button></form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <?php if (!$rows): ?><p class="muted">Nenhum produto cadastrado.</p><?php endif; ?>
</div>
