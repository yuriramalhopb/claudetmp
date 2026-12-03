<div class="page-head"><h1>Minha conta</h1></div>
<form method="post" action="<?= e(url('/admin/conta')) ?>" class="card" style="max-width:520px">
  <?= csrf_field() ?>
  <?= field('Nome', 'name', $u['name'], ['required' => true]) ?>
  <p class="muted small">E-mail: <?= e($u['email']) ?></p>
  <h3>Trocar senha</h3>
  <label class="field"><span>Senha atual</span><input type="password" name="current_password" autocomplete="current-password"></label>
  <label class="field"><span>Nova senha (8+ caracteres, letras e números)</span><input type="password" name="password" autocomplete="new-password" minlength="8"></label>
  <label class="field"><span>Repita a nova senha</span><input type="password" name="password2" autocomplete="new-password"></label>
  <button class="btn btn-primary" type="submit">Salvar</button>
</form>
