<?php /* Recebe $chave: QR code da URL curta com os botões de baixar. */
require_once __DIR__ . '/../lib/phpqrcode/qrlib.php';
?>
<div class="qr nao-imprime">
  <?= \QRcode::svg($this->config->urlCurta($chave), 'qr', false, QR_ECLEVEL_L, 180) ?>
  <p class="baixar">Baixar QR:
    <button type="button" class="leve" data-png="qr" data-nome="qr-<?= $this->e($chave) ?>.png">PNG</button>
    <a class="botao leve" href="<?= $this->e($this->url('_/qr', ['k' => $chave])) ?>">SVG</a>
  </p>
</div>
