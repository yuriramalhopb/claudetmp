<section class="section">
  <div class="container narrow" style="width:min(640px,100% - 32px)">
    <h1>Instalação do sistema da barbearia</h1>
    <div class="card mb">
      <h3>Requisitos</h3>
      <?php foreach ($checks as $label => $ok): ?>
        <div class="svc"><span><?= e($label) ?></span><strong><?= $ok ? '✅' : '❌' ?></strong></div>
      <?php endforeach; ?>
    </div>
    <form method="post" action="<?= e(url('/instalar')) ?>" class="card" data-nodisable>
      <?= csrf_field() ?>
      <h3>Banco de dados MySQL</h3>
      <div class="grid c2">
        <?= field('Servidor', 'db_host', '127.0.0.1', ['required' => true]) ?>
        <?= field('Porta', 'db_port', '3306', ['required' => true]) ?>
        <?= field('Nome do banco', 'db_name', 'barbearia', ['required' => true]) ?>
        <?= field('Usuário', 'db_user', '', ['required' => true, 'autocomplete' => 'off']) ?>
      </div>
      <label class="field"><span>Senha do banco</span><input type="password" name="db_pass" autocomplete="off"></label>
      <h3>Sua barbearia</h3>
      <?= field('Nome da barbearia', 'shop_name', '', ['required' => true]) ?>
      <?= field('Endereço do site (URL)', 'app_url', $defaultUrl, ['required' => true]) ?>
      <p class="hint">É o endereço usado nos links enviados por WhatsApp. Se for usar HTTPS, coloque https:// aqui.</p>
      <h3>Administrador</h3>
      <?= field('Seu nome', 'admin_name', '', ['required' => true]) ?>
      <?= field('E-mail', 'admin_email', '', ['type' => 'email', 'required' => true]) ?>
      <div class="grid c2">
        <label class="field"><span>Senha (8+ caracteres, letras e números)</span><input type="password" name="admin_pass" required minlength="8" autocomplete="new-password"></label>
        <label class="field"><span>Repita a senha</span><input type="password" name="admin_pass2" required minlength="8" autocomplete="new-password"></label>
      </div>
      <?= check('Cadastrar dados de exemplo (serviços, 3 barbeiros e clientes) para eu testar', 'demo', true) ?>
      <button class="btn btn-primary btn-block" type="submit">Instalar</button>
    </form>
  </div>
</section>
