<div class="page-head"><h1><?= $u ? 'Editar usuário' : 'Novo usuário' ?></h1></div>
<form method="post" action="<?= e(url($u ? '/admin/usuarios/' . $u['id'] : '/admin/usuarios')) ?>" class="card" style="max-width:560px">
  <?= csrf_field() ?>
  <?= field('Nome', 'name', $u['name'] ?? '', ['required' => true, 'maxlength' => 120]) ?>
  <?= field('E-mail (usado para entrar)', 'email', $u['email'] ?? '', ['type' => 'email', 'required' => true]) ?>
  <?= select('Perfil', 'role', $roles, $u['role'] ?? 'reception') ?>
  <label class="field"><span>Profissional (só para o perfil Barbeiro)</span>
    <select name="barber_id"><option value="0">—</option>
      <?php foreach ($barbers as $b): ?><option value="<?= (int)$b['id'] ?>"<?= (int)old('barber_id', $u['barber_id'] ?? 0) === (int)$b['id'] ? ' selected' : '' ?>><?= e($b['name']) ?></option><?php endforeach; ?>
    </select></label>
  <label class="field"><span><?= $u ? 'Nova senha (deixe em branco para manter)' : 'Senha (8+ caracteres, letras e números)' ?></span><input type="password" name="password" autocomplete="new-password"<?= $u ? '' : ' required' ?> minlength="8"></label>
  <?= check('Ativo', 'active', $u ? (bool)$u['active'] : true) ?>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Salvar</button><a class="btn btn-ghost" href="<?= e(url('/admin/usuarios')) ?>">Cancelar</a></div>
</form>
