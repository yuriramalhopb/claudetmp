<section class="caixa">
  <h1>Editar /<?= $this->e($k) ?></h1>
  <p class="fraco">O código do link não muda, para não quebrar o que já foi divulgado.</p>
  <?php if ($erro): ?><p class="aviso erro"><?= $this->e($erro) ?></p><?php endif ?>
  <?php if ($travado): ?>
    <p class="aviso erro">Este link foi bloqueado pelo administrador e não pode ser alterado.</p>
    <a class="botao leve" href="<?= $this->e($this->url('_/meus')) ?>">Voltar</a>
  <?php else: ?>
    <form method="post" action="<?= $this->e($this->url('_/meu', ['k' => $k])) ?>" novalidate>
      <?= $this->csrf() ?><input type="hidden" name="acao" value="salvar">
      <label><span>URL de destino <small>(para onde o link vai)</small></span>
        <input type="url" name="url" value="<?= $this->e($form['url']) ?>" required>
      </label>
      <label><span>Título <small>(opcional)</small></span>
        <input name="titulo" value="<?= $this->e($form['titulo']) ?>" maxlength="500">
      </label>
      <?php if ($externo): ?>
        <label class="confirma"><input type="checkbox" name="confirmar" value="1"> Conferi o endereço e quero apontar para um site de fora</label>
      <?php endif ?>
      <button>Salvar</button>
      <a class="botao leve" href="<?= $this->e($this->url('_/meus')) ?>">Voltar</a>
    </form>
  <?php endif ?>
</section>

<?php if (!$travado): ?>
<section class="caixa">
  <h2>Excluir</h2>
  <p class="fraco">O link para de funcionar e sai da lista. Nada é apagado do banco: o administrador pode restaurar.</p>
  <form method="post" action="<?= $this->e($this->url('_/meu', ['k' => $k])) ?>">
    <?= $this->csrf() ?><input type="hidden" name="acao" value="excluir">
    <button class="perigo" data-confirmar="Excluir o link /<?= $this->e($k) ?>?">Excluir link</button>
  </form>
</section>
<?php endif ?>
