<section class="card">
  <form method="get" class="filters users-filter" role="search">
    <label>Buscar no AD<input type="search" name="q" value="<?= e($q) ?>" placeholder="nome, logon, e-mail, departamento ou cargo" autofocus></label>
    <div><button class="btn btn-primary" type="submit">Buscar</button></div>
  </form>
  <div class="card-h"><h2><?= number_format($total, 0, ',', '.') ?> usuário(s)</h2><span class="muted"><?= $truncated ? 'Mostrando os 500 primeiros — refine a busca.' : ($isN2 ? 'Clique para ver ou editar' : 'Somente consulta (N3)') ?></span></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Nome</th><th>Logon</th><th>E-mail</th><th>Departamento</th><th>Cargo</th><th>Situação</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $a = $r['attrs']; ?>
      <tr>
        <td><a href="<?= e(url('/usuarios/' . rawurlencode($r['sam']))) ?>"><b><?= e($a['displayName'] ?: $r['sam']) ?></b></a></td>
        <td class="mono"><?= e($r['sam']) ?></td>
        <td><?= e($a['mail'] ?: '—') ?></td>
        <td><?= e($a['department'] ?: '—') ?></td>
        <td><?= e($a['title'] ?: '—') ?></td>
        <td><span class="chip <?= $r['enabled'] ? 'ok' : 'erro' ?>"><?= $r['enabled'] ? '✓ Ativo' : '✕ Desativado' ?></span></td>
        <td class="row-actions">
          <a class="btn btn-sm" href="<?= e(url('/usuarios/' . rawurlencode($r['sam']))) ?>">Ver</a>
          <?php if ($isN2): ?><a class="btn btn-sm" href="<?= e(url('/usuarios/' . rawurlencode($r['sam']) . '/editar')) ?>">Editar</a><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="muted">Nenhum usuário encontrado.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?php $query = ['q' => $q]; require BASE_PATH . '/views/_pager.php'; ?>
</section>
