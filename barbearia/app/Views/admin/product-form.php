<div class="page-head"><h1><?= $p ? 'Editar produto' : 'Novo produto' ?></h1></div>
<form method="post" action="<?= e(url($p ? '/admin/produtos/' . $p['id'] : '/admin/produtos')) ?>" class="card" style="max-width:560px">
  <?= csrf_field() ?>
  <?= field('Nome', 'name', $p['name'] ?? '', ['required' => true, 'maxlength' => 120]) ?>
  <?= field('Código (opcional)', 'sku', $p['sku'] ?? '', ['maxlength' => 60]) ?>
  <div class="grid c2">
    <?= field('Preço de venda (R$)', 'price', $p ? num($p['price']) : '', ['inputmode' => 'decimal', 'required' => true]) ?>
    <?= field('Custo (R$)', 'cost', $p ? num($p['cost']) : '', ['inputmode' => 'decimal']) ?>
    <?= field('Estoque atual', 'stock', $p['stock'] ?? 0, ['type' => 'number', 'min' => 0]) ?>
    <?= field('Estoque mínimo (alerta)', 'min_stock', $p['min_stock'] ?? 0, ['type' => 'number', 'min' => 0]) ?>
  </div>
  <?= check('Ativo', 'active', $p ? (bool)$p['active'] : true) ?>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Salvar</button><a class="btn btn-ghost" href="<?= e(url('/admin/produtos')) ?>">Cancelar</a></div>
</form>
