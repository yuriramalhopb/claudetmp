<?php use App\Directory\AttributeCatalog; ?>
<?php if ($chain !== null): ?>
  <div class="flash <?= $chain['ok'] ? 'flash-ok' : 'flash-err' ?>" role="status"><?= $chain['ok']
      ? '✓ Cadeia íntegra: ' . number_format($chain['checked'], 0, ',', '.') . ' registros conferidos, nenhum foi alterado ou apagado.'
      : '✕ CADEIA QUEBRADA no registro #' . (int) $chain['broken_id'] . ' — houve alteração ou remoção direta no banco.' ?></div>
<?php endif; ?>
<section class="card">
  <form method="get" class="filters">
    <?php if ($f['off']): ?><input type="hidden" name="off" value="1"><?php endif; ?>
    <label>Buscar<input name="q" value="<?= e($f['q']) ?>" placeholder="logon, atributo, valor, justificativa ou protocolo"></label>
    <label>Evento<select name="action"><option value="">Todos</option>
      <?php foreach ($actions as $k => $v): ?><option value="<?= e($k) ?>"<?= $f['action'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
    <label>Resultado<select name="result"><option value="">Todos</option>
      <?php foreach (['ok' => 'Sucesso', 'erro' => 'Erro', 'negado' => 'Negado'] as $k => $v): ?><option value="<?= $k ?>"<?= $f['result'] === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
    <label>De<input type="date" name="from" value="<?= e($f['from']) ?>"></label>
    <label>Até<input type="date" name="to" value="<?= e($f['to']) ?>"></label>
    <div class="row-actions"><button class="btn btn-primary" type="submit">Filtrar</button></div>
  </form>
  <?php if ($f['off']): ?><p><span class="chip warn">Somente fora do horário comercial</span> <a class="small" href="<?= e(url('/auditoria')) ?>">limpar</a></p><?php endif; ?>
  <div class="card-h"><h2><?= number_format($total, 0, ',', '.') ?> registro(s)</h2>
    <span class="row-actions">
      <a class="btn btn-sm" href="?<?= e(http_build_query(array_filter($f) + ['verificar' => 1])) ?>">Verificar integridade</a>
      <a class="btn btn-sm" href="<?= e(url('/auditoria/exportar') . '?' . http_build_query(array_filter($f))) ?>">Exportar CSV</a>
    </span></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Quando</th><th>Quem</th><th>Evento</th><th>Alvo</th><th>Alteração (de → para)</th><th>Justificativa</th><th>Origem</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="mono"><?= e(fmt_dt($r['created_at'], 'd/m/Y H:i:s')) ?></td>
        <td><b><?= e($r['actor_name'] ?: $r['actor_sam']) ?></b><br><span class="muted small"><?= e($r['actor_sam']) ?><?= $r['actor_level'] ? ' · ' . e($r['actor_level']) : '' ?></span></td>
        <td><span class="chip <?= e($r['result']) ?>"><?= $r['result'] === 'ok' ? '✓' : ($r['result'] === 'erro' ? '✕' : '⊘') ?> <?= e($actions[$r['action']] ?? $r['action']) ?></span></td>
        <td class="mono"><?= e($r['target_sam'] ?: '—') ?></td>
        <td><?php if ($r['attribute']): ?>
          <b><?= e(isset(AttributeCatalog::FIELDS[$r['attribute']]) ? AttributeCatalog::label($r['attribute']) : $r['attribute']) ?></b>
          <div class="diff"><?php if ($r['old_value'] !== null): ?><del><?= e($r['old_value'] === '' ? '(vazio)' : $r['old_value']) ?></del><?php endif; ?><?php if ($r['new_value'] !== null): ?><ins><?= e($r['new_value'] === '' ? '(vazio)' : $r['new_value']) ?></ins><?php endif; ?></div>
          <?php else: ?><span class="muted small"><?= e($r['detail'] ?: '—') ?></span><?php endif; ?></td>
        <td><?= e($r['reason'] ?: '—') ?><?= $r['ticket'] ? '<br><span class="chip info">' . e($r['ticket']) . '</span>' : '' ?><?= $r['change_id'] ? '<br><span class="mono muted" title="protocolo">' . e(substr($r['change_id'], 0, 10)) . '…</span>' : '' ?></td>
        <td class="mono muted"><?= e($r['ip']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="muted">Nada encontrado.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?php $query = $f; require BASE_PATH . '/views/_pager.php'; ?>
</section>
