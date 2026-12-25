<section class="caixa">
  <h1>Usuários</h1>
  <p class="fraco">Usuários não são apagados, só desativados.</p>
  <div class="rolagem">
  <table>
    <tr><th>Login</th><th>Perfil</th><th>Situação</th><th>2º fator</th><th>Último acesso</th><th>Nova senha</th><th>Ações</th></tr>
    <?php foreach ($usuarios as $u): ?>
      <tr>
        <td><?= $this->e($u['login']) ?></td>
        <td><?= $u['perfil'] === 'admin' ? 'Administrador' : 'Usuário' ?></td>
        <td class="nq"><?php if ($u['ativo']): ?><span class="selo ativa">✔ Ativo</span><?php else: ?><span class="selo inativa">⏸ Inativo</span><?php endif ?></td>
        <td class="nq">
          <?php if ($u['totp_segredo'] === null): ?>—
          <?php elseif ($u['id'] == $eu['id']): ?>Ativo
          <?php else: ?>
            <form method="post" class="emlinha">
              <?= $this->csrf() ?><input type="hidden" name="acao" value="remover_2fa"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
              <button class="leve">Remover</button>
            </form>
          <?php endif ?>
        </td>
        <td class="nq"><?= $this->data($u['ultimo_login']) ?></td>
        <td>
          <form method="post" class="filtros">
            <?= $this->csrf() ?><input type="hidden" name="acao" value="senha"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
            <input type="password" name="senha" minlength="10" autocomplete="new-password" placeholder="mín. 10" required>
            <button class="leve">Trocar</button>
          </form>
        </td>
        <td class="nq">
          <?php if ($u['id'] != $eu['id']):
              foreach ([$u['ativo'] ? ['desativar', 'Desativar'] : ['ativar', 'Ativar'],
                        $u['perfil'] === 'admin' ? ['usuario', 'Tirar admin'] : ['admin', 'Tornar admin']] as [$acao, $nome]): ?>
            <form method="post" class="emlinha">
              <?= $this->csrf() ?><input type="hidden" name="acao" value="<?= $acao ?>"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
              <button class="leve"><?= $nome ?></button>
            </form>
          <?php endforeach; endif ?>
        </td>
      </tr>
    <?php endforeach ?>
  </table>
  </div>
</section>

<section class="caixa">
  <h2>Novo usuário</h2>
  <form method="post">
    <?= $this->csrf() ?><input type="hidden" name="acao" value="criar">
    <div class="colunas">
      <label>Login <input name="login" required maxlength="64" autocomplete="off"></label>
      <label>Senha <input type="password" name="senha" required minlength="10" autocomplete="new-password"></label>
      <label>Perfil <select name="perfil"><option value="usuario">Usuário (só encurta)</option><option value="admin">Administrador</option></select></label>
    </div>
    <button>Criar usuário</button>
  </form>
</section>
