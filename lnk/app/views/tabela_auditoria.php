<?php /* Recebe $registros: linhas de lnk_auditoria. */ ?>
  <div class="rolagem">
  <table>
    <tr><th>Data e hora</th><th>Usuário</th><th>Ação</th><th>URL curta</th><th>IP real</th><th>Detalhes</th></tr>
    <?php foreach ($registros as $r): ?>
      <tr>
        <td class="nq"><?= $this->data($r['data_hora']) ?></td>
        <td><?= $this->e($r['usuario'] ?? '—') ?></td>
        <td class="nq"><?= $this->e(\Lnk\Auditoria\Auditoria::ACOES[$r['acao']] ?? $r['acao']) ?></td>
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
    <?php if (!$registros): ?><tr><td colspan="6" class="fraco">Nenhum registro.</td></tr><?php endif ?>
  </table>
  </div>
