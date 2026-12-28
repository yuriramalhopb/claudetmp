<?php if ($criada):
    $curta = $this->config->urlCurta($criada['keyword']);
    $enc = rawurlencode($curta);
?>
<section class="caixa">
  <h2>Sua URL curta</h2>
  <div class="resultado">
    <div>
      <div class="copiar">
        <input readonly value="<?= $this->e($curta) ?>" id="curta">
        <button type="button" data-copiar="curta">Copiar</button>
      </div>
      <p class="fraco quebra">Destino: <?= $this->e($criada['url']) ?></p>
      <p class="compartilhar">Compartilhar:
        <?php foreach ([
            'WhatsApp' => 'https://api.whatsapp.com/send?text=', 'Telegram' => 'https://telegram.me/share/url?url=',
            'Teams' => 'https://teams.microsoft.com/share?href=', 'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u=',
        ] as $rede => $base): ?>
          <a target="_blank" rel="noopener noreferrer" href="<?= $this->e($base . $enc) ?>"><?= $rede ?></a>
        <?php endforeach ?>
      </p>
    </div>
    <?php $this->parcial('qr', ['chave' => $criada['keyword']]) ?>
  </div>
</section>
<?php endif ?>

<section class="caixa">
  <h1>Encurtar uma nova URL</h1>
  <?php if ($erro): ?><p class="aviso erro"><?= $this->e($erro) ?></p><?php endif ?>
  <form method="post" action="<?= $this->e($this->url()) ?>" novalidate>
    <?= $this->csrf() ?>
    <label><span>URL de destino <small>(para onde o link vai)</small></span>
      <input type="url" name="url" value="<?= $this->e($form['url']) ?>" placeholder="https://…" required autofocus>
    </label>
    <?php $digitar = $form['modo'] === 'digitar' || $form['keyword'] !== ''; ?>
    <fieldset class="codigo">
      <legend>Código do link</legend>
      <label><input type="radio" name="modo" value="aleatorio" <?= $digitar ? '' : 'checked' ?>> Gerar aleatório</label>
      <label><input type="radio" name="modo" value="digitar" <?= $digitar ? 'checked' : '' ?>> Digitar</label>
      <span class="prefixo"><?= $this->e($this->config->urlCurta('')) ?></span>
      <input name="keyword" value="<?= $this->e($form['keyword']) ?>" aria-label="Código digitado" placeholder="ex.: inscricao" autocapitalize="none" autocorrect="off" maxlength="100">
    </fieldset>
    <div class="colunas">
      <label><span>Título <small>(opcional)</small></span>
        <input name="titulo" value="<?= $this->e($form['titulo']) ?>" maxlength="500">
      </label>
      <label><span>Válida até <small>(vazio = sem prazo)</small></span>
        <input type="date" name="valida_ate" value="<?= $this->e($form['valida_ate']) ?>" min="<?= date('Y-m-d') ?>">
      </label>
    </div>
    <?php if ($externo): ?>
      <label class="confirma"><input type="checkbox" name="confirmar" value="1"> Conferi o endereço e quero encurtar um site de fora</label>
    <?php endif ?>
    <button>Encurtar</button>
  </form>
</section>
