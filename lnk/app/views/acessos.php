<section class="caixa">
  <h1>Registros de acesso</h1>
  <form class="filtros" method="get">
    <select name="tipo">
      <option value="">Pessoas</option>
      <option value="robos" <?= $filtro['tipo'] === 'robos' ? 'selected' : '' ?>>Robôs e prévias</option>
    </select>
    <input name="k" value="<?= $this->e($filtro['k']) ?>" placeholder="Chave exata">
    <input name="ip" value="<?= $this->e($filtro['ip']) ?>" placeholder="IP">
    <label class="linha">De <input type="date" name="de" value="<?= $this->e($filtro['de']) ?>"></label>
    <label class="linha">Até <input type="date" name="ate" value="<?= $this->e($filtro['ate']) ?>"></label>
    <button>Filtrar</button>
    <a class="botao leve" href="<?= $this->e($this->url('_/acessos.csv', $filtro)) ?>">Baixar CSV</a>
  </form>
  <?php $this->parcial('tabela_acessos', ['acessos' => $pagina->itens]); $this->parcial('paginacao', ['pagina' => $pagina]) ?>
</section>
