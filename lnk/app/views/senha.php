<div class="duas">
<section class="caixa">
  <h2>Trocar senha</h2>
  <form method="post">
    <?= $this->csrf() ?>
    <label>Senha atual <input type="password" name="atual" autocomplete="current-password" required></label>
    <label>Nova senha <input type="password" name="nova" autocomplete="new-password" minlength="10" required></label>
    <label>Repita a nova senha <input type="password" name="confirma" autocomplete="new-password" minlength="10" required></label>
    <button>Salvar senha</button>
  </form>
</section>

<section class="caixa">
  <h2>Segundo fator
    <?php if ($ativo): ?><span class="selo ativa">✔ Ativo</span><?php endif ?>
  </h2>
  <?php if ($ativo): ?>
    <form method="post">
      <?= $this->csrf() ?><input type="hidden" name="acao" value="desligar_2fa">
      <label>Senha atual <input type="password" name="atual" autocomplete="current-password" required></label>
      <label>Código do autenticador <input name="codigo" inputmode="numeric" autocomplete="one-time-code" required></label>
      <button class="perigo">Desligar</button>
    </form>
  <?php elseif ($segredo): require_once __DIR__ . '/../lib/phpqrcode/qrlib.php'; ?>
    <p>1. Leia o código com o Google Authenticator, Microsoft Authenticator ou similar.</p>
    <div class="qr"><?= \QRcode::svg($endereco, 'qr2fa', false, QR_ECLEVEL_L, 180) ?></div>
    <p class="fraco">Ou digite a chave: <span class="token quebra"><?= $this->e($segredo) ?></span></p>
    <form method="post">
      <?= $this->csrf() ?><input type="hidden" name="acao" value="ativar_2fa">
      <label>2. Digite o código que apareceu <input name="codigo" inputmode="numeric" autocomplete="one-time-code" required></label>
      <button>Ativar</button>
    </form>
  <?php else: ?>
    <p class="fraco">Além da senha, o login passa a pedir um código do seu celular.</p>
    <form method="post">
      <?= $this->csrf() ?><input type="hidden" name="acao" value="iniciar_2fa">
      <button>Ativar segundo fator</button>
    </form>
  <?php endif ?>
</section>
</div>
