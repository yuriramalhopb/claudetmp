<section class="caixa">
  <h1>Meus links</h1>
  <p class="fraco">Links que você criou nesta versão do sistema. Só você e o administrador podem editar ou excluir.</p>
  <div class="rolagem">
  <table>
    <tr><th>Link curto</th><th>Destino</th><th>Criada em</th><th class="num">Acessos</th><th>Situação</th><th></th></tr>
    <?php foreach ($pagina->itens as $r): ?>
      <tr>
        <td class="nq"><a href="<?= $this->e($this->config->urlCurta($r['keyword'])) ?>" target="_blank" rel="noopener noreferrer">/<?= $this->e($r['keyword']) ?></a></td>
        <td class="corta" title="<?= $this->e($r['url']) ?>"><?= $this->e($r['url']) ?></td>
        <td class="nq"><?= $this->data($r['timestamp']) ?></td>
        <td class="num"><?= $this->num($r['clicks']) ?></td>
        <td class="nq">
          <?php if ($r['bloqueada']): ?><span class="selo bloqueada">⛔ Bloqueada</span>
          <?php elseif ($r['inativa']): ?><span class="selo inativa">⏸ Inativa</span>
          <?php else: ?><span class="selo ativa">✔ Ativa</span><?php endif ?>
        </td>
        <td class="nq">
          <button type="button" class="leve" data-copiar-texto="<?= $this->e($this->config->urlCurta($r['keyword'])) ?>">Copiar</button>
          <a class="botao leve" href="<?= $this->e($this->url('_/qr', ['k' => $r['keyword']])) ?>">QR</a>
          <?php if ($admin || !$r['bloqueada']): ?>
            <a class="botao leve" href="<?= $this->e($this->url('_/meu', ['k' => $r['keyword']])) ?>">Editar</a>
            <form method="post" class="emlinha" action="<?= $this->e($this->url('_/meu', ['k' => $r['keyword']])) ?>">
              <?= $this->csrf() ?><input type="hidden" name="acao" value="excluir">
              <button class="perigo" data-confirmar="Excluir o link /<?= $this->e($r['keyword']) ?>?">Excluir</button>
            </form>
          <?php endif ?>
        </td>
      </tr>
    <?php endforeach ?>
    <?php if (!$pagina->itens): ?><tr><td colspan="6" class="fraco">Você ainda não criou nenhum link.</td></tr><?php endif ?>
  </table>
  </div>
  <?php $this->parcial('paginacao', ['pagina' => $pagina]) ?>
</section>
