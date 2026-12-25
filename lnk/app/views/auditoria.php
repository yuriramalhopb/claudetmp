<?php $acoes = \Lnk\Auditoria\Auditoria::ACOES; ?>
<section class="caixa">
  <h1>Auditoria</h1>
  <p class="fraco">Somente leitura. Cada registro é assinado junto com o anterior.</p>
  <form method="post" action="<?= $this->e($this->url('_/integridade')) ?>" class="filtros">
    <?= $this->csrf() ?><button class="leve">Verificar integridade</button>
    <a class="botao leve" href="<?= $this->e($this->url('_/auditoria.csv', $filtro)) ?>">Baixar CSV</a>
  </form>
  <form class="filtros" method="get">
    <select name="acao">
      <option value="">Todas as ações</option>
      <?php foreach ($acoes as $v => $n): ?><option value="<?= $v ?>" <?= $filtro['acao'] === $v ? 'selected' : '' ?>><?= $this->e($n) ?></option><?php endforeach ?>
    </select>
    <input name="usuario" value="<?= $this->e($filtro['usuario']) ?>" placeholder="Usuário">
    <input name="k" value="<?= $this->e($filtro['k']) ?>" placeholder="Chave">
    <input name="ip" value="<?= $this->e($filtro['ip']) ?>" placeholder="IP">
    <label class="linha">De <input type="date" name="de" value="<?= $this->e($filtro['de']) ?>"></label>
    <label class="linha">Até <input type="date" name="ate" value="<?= $this->e($filtro['ate']) ?>"></label>
    <button>Filtrar</button>
  </form>
  <?php $this->parcial('tabela_auditoria', ['registros' => $pagina->itens]) ?>
  <?php $this->parcial('paginacao', ['pagina' => $pagina]) ?>
</section>
