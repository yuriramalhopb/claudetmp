<div class="page-head"><h1><?= $s ? 'Editar serviço' : 'Novo serviço' ?></h1></div>
<form method="post" action="<?= e(url($s ? '/admin/servicos/' . $s['id'] : '/admin/servicos')) ?>" class="card" style="max-width:640px">
  <?= csrf_field() ?>
  <?= field('Nome', 'name', $s['name'] ?? '', ['required' => true, 'maxlength' => 120]) ?>
  <label class="field"><span>Categoria</span>
    <input type="text" name="category" value="<?= e(old('category', $s['category'] ?? 'Cabelo')) ?>" list="cats" maxlength="60" required>
    <datalist id="cats"><?php foreach ($categories as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
  </label>
  <?= field('Descrição (aparece no site)', 'description', $s['description'] ?? '', ['maxlength' => 300]) ?>
  <div class="grid c2">
    <?= field('Duração (minutos)', 'duration_min', $s['duration_min'] ?? 30, ['type' => 'number', 'min' => 5, 'max' => 600, 'step' => 5, 'required' => true]) ?>
    <?= field('Preço (R$)', 'price', $s ? num($s['price']) : '', ['inputmode' => 'decimal', 'required' => true, 'placeholder' => '50,00']) ?>
  </div>
  <?= field('Ordem de exibição', 'sort_order', $s['sort_order'] ?? 0, ['type' => 'number']) ?>
  <?= check('Aparece para o cliente agendar pelo site/app', 'online', $s ? (bool)$s['online'] : true) ?>
  <?= check('Ativo', 'active', $s ? (bool)$s['active'] : true) ?>
  <p class="hint">Preço e duração por profissional podem ser ajustados em Equipe.</p>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Salvar</button><a class="btn btn-ghost" href="<?= e(url('/admin/servicos')) ?>">Cancelar</a></div>
</form>
