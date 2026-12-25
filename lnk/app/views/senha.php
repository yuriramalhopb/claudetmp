<section class="caixa estreita">
  <h1>Minha senha</h1>
  <form method="post">
    <?= $this->csrf() ?>
    <label>Senha atual <input type="password" name="atual" autocomplete="current-password" required></label>
    <label>Nova senha <input type="password" name="nova" autocomplete="new-password" minlength="10" required></label>
    <label>Repita a nova senha <input type="password" name="confirma" autocomplete="new-password" minlength="10" required></label>
    <button>Salvar</button>
  </form>
</section>
