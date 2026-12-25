<?php if ($pagina->numero > 1 || $pagina->temMais): ?>
<p class="paginas">
  <?php if ($pagina->numero > 1): ?><a href="<?= $this->e($this->linkPagina($pagina->numero - 1)) ?>">← Anterior</a><?php endif ?>
  <span>Página <?= $pagina->numero ?></span>
  <?php if ($pagina->temMais): ?><a href="<?= $this->e($this->linkPagina($pagina->numero + 1)) ?>">Próxima →</a><?php endif ?>
</p>
<?php endif ?>
