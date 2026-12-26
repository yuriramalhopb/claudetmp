<section class="caixa estreita">
  <h1>Entrar</h1>
  <?php if ($erro): ?><p class="aviso erro"><?= $this->e($erro) ?></p><?php endif ?>
  <form method="post">
    <?= $this->csrf() ?>
    <label>Usuário <input name="login" autocomplete="username" required autofocus></label>
    <label>Senha <input type="password" name="senha" autocomplete="current-password" required></label>
    <button>Entrar</button>
  </form>
</section>
