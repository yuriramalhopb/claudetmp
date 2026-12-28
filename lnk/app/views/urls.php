<section class="caixa">
  <h1>URLs</h1>
  <form class="filtros" method="get">
    <input name="busca" value="<?= $this->e($busca) ?>" placeholder="Buscar chave, destino ou título">
    <input name="criador" value="<?= $this->e($criador) ?>" placeholder="Criada por (usuário)">
    <select name="status">
      <option value="">Todas</option>
      <option value="bloqueada" <?= $status === 'bloqueada' ? 'selected' : '' ?>>Bloqueadas</option>
      <option value="inativa" <?= $status === 'inativa' ? 'selected' : '' ?>>Inativas</option>
      <option value="excluida" <?= $status === 'excluida' ? 'selected' : '' ?>>Excluídas</option>
    </select>
    <select name="ordem">
      <option value="recentes">Mais recentes</option>
      <option value="acessos" <?= $ordem === 'acessos' ? 'selected' : '' ?>>Mais acessadas</option>
    </select>
    <button>Filtrar</button>
  </form>
  <div class="rolagem">
  <table>
    <tr><th>URL curta</th><th>Destino</th><th>Criada por</th><th>Criada em</th><th class="num">Acessos</th><th>Situação</th><th></th></tr>
    <?php foreach ($pagina->itens as $r): ?>
      <tr>
        <td><a href="<?= $this->e($this->config->urlCurta($r['keyword'])) ?>" target="_blank" rel="noopener noreferrer">/<?= $this->e($r['keyword']) ?></a></td>
        <td class="corta" title="<?= $this->e($r['url']) ?>"><?= $this->e($r['title'] ?: $r['url']) ?><?php if ($r['title'] && $r['title'] !== $r['url']): ?><br><small class="fraco"><?= $this->e($r['url']) ?></small><?php endif ?></td>
        <td class="nq"><?= $this->e($r['criador'] ?? '—') ?><br><small class="fraco"><?= $this->e($r['ip']) ?></small></td>
        <td class="nq"><?= $this->data($r['timestamp']) ?></td>
        <td class="num"><?= $this->num($r['clicks']) ?></td>
        <td class="nq">
          <?php if ($r['bloqueada']): ?><span class="selo bloqueada">⛔ Bloqueada</span>
          <?php elseif ($r['excluida']): ?><span class="selo bloqueada">🗑 Excluída</span>
          <?php elseif ($r['inativa']): ?><span class="selo inativa">⏸ Inativa</span>
          <?php else: ?><span class="selo ativa">✔ Ativa</span><?php endif ?>
        </td>
        <td><a class="botao leve" href="<?= $this->e($this->url('_/url', ['k' => $r['keyword']])) ?>">Gerenciar</a></td>
      </tr>
    <?php endforeach ?>
    <?php if (!$pagina->itens): ?><tr><td colspan="7" class="fraco">Nada encontrado.</td></tr><?php endif ?>
  </table>
  </div>
  <?php $this->parcial('paginacao', ['pagina' => $pagina]) ?>
</section>
