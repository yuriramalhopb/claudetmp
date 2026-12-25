<?php
$acoes = [
    'login' => 'Entrou', 'login_falha' => 'Senha errada', 'login_bloqueado' => 'Login travado', 'logout' => 'Saiu',
    'url_criada' => 'Criou URL', 'url_bloqueada' => 'Bloqueou URL', 'url_desbloqueada' => 'Desbloqueou URL',
    'url_inativada' => 'Inativou URL', 'url_reativada' => 'Reativou URL',
    'acesso_bloqueado' => 'Tentou URL bloqueada', 'acesso_inativo' => 'Tentou URL inativa',
    'usuario_criado' => 'Criou usuário', 'usuario_alterado' => 'Alterou usuário', 'senha_alterada' => 'Alterou senha',
    'exportacao_csv' => 'Exportou CSV', 'url_editada' => 'Editou destino',
    '2fa_ativado' => 'Ativou 2º fator', '2fa_desativado' => 'Desligou 2º fator',
    'token_criado' => 'Criou token', 'token_alterado' => 'Alterou token',
];
?>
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
  <div class="rolagem">
  <table>
    <tr><th>Data e hora</th><th>Usuário</th><th>Ação</th><th>URL curta</th><th>IP real</th><th>Detalhes</th></tr>
    <?php foreach ($pagina->itens as $r): ?>
      <tr>
        <td class="nq"><?= $this->data($r['data_hora']) ?></td>
        <td><?= $this->e($r['usuario'] ?? '—') ?></td>
        <td class="nq"><?= $this->e($acoes[$r['acao']] ?? $r['acao']) ?></td>
        <td><?php if ($r['keyword']): ?><a href="<?= $this->e($this->url('_/url', ['k' => $r['keyword']])) ?>">/<?= $this->e($r['keyword']) ?></a><?php else: ?>—<?php endif ?></td>
        <td class="nq" title="<?= $this->e($r['user_agent']) ?>">
          <?= $this->e($r['ip']) ?>
          <?php if ($r['ip_conexao'] !== $r['ip']): ?><br><small class="fraco">via <?= $this->e($r['ip_conexao']) ?></small><?php endif ?>
        </td>
        <td class="corta largo" title="<?= $this->e($r['detalhes']) ?>">
          <?php $d = json_decode((string) $r['detalhes'], true) ?: [];
          echo $this->e(implode(' · ', array_map(fn ($c, $v) => "$c: " . ($v ?? '—'), array_keys($d), $d))) ?>
        </td>
      </tr>
    <?php endforeach ?>
    <?php if (!$pagina->itens): ?><tr><td colspan="6" class="fraco">Nenhum registro.</td></tr><?php endif ?>
  </table>
  </div>
  <?php $this->parcial('paginacao', ['pagina' => $pagina]) ?>
</section>
