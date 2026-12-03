<div class="page-head"><h1>Usuários</h1><a class="btn btn-primary" href="<?= e(url('/admin/usuarios/novo')) ?>">+ Novo usuário</a></div>
<div class="card">
  <div class="table-wrap"><table class="table">
    <tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Último acesso</th><th>Status</th><th></th></tr>
    <?php foreach ($rows as $u): ?>
      <tr>
        <td><strong><?= e($u['name']) ?></strong><?= $u['barber_name'] ? '<div class="muted small">Profissional: ' . e($u['barber_name']) . '</div>' : '' ?></td>
        <td><?= e($u['email']) ?></td>
        <td><?= e(explode(' (', $roles[$u['role']] ?? $u['role'])[0]) ?></td>
        <td class="small muted"><?= e(fdate($u['last_login_at'], 'd/m/Y H:i')) ?: 'nunca' ?></td>
        <td><?= $u['active'] ? '<span class="badge done">ativo</span>' : '<span class="badge cancelled">inativo</span>' ?></td>
        <td class="right"><a class="btn btn-sm" href="<?= e(url('/admin/usuarios/' . $u['id'] . '/editar')) ?>">Editar / redefinir senha</a></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
</div>
