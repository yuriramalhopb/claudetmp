<section class="section">
  <div class="container narrow" style="width:min(420px,100% - 32px)">
    <div class="card">
      <h1>Área da equipe</h1>
      <form method="post" action="<?= e(url('/login')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <?= field('E-mail', 'email', '', ['type' => 'email', 'required' => true, 'autocomplete' => 'username', 'autofocus' => true]) ?>
        <label class="field"><span>Senha</span><input type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn btn-primary btn-block" type="submit">Entrar</button>
      </form>
      <p class="muted small mt">Esqueceu a senha? Peça para um administrador redefinir em Usuários.</p>
    </div>
  </div>
</section>
