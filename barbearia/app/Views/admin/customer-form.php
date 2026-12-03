<div class="page-head"><h1><?= $c ? 'Editar cliente' : 'Novo cliente' ?></h1></div>
<form method="post" action="<?= e(url($c ? '/admin/clientes/' . $c['id'] : '/admin/clientes')) ?>" class="card" style="max-width:640px">
  <?= csrf_field() ?>
  <?= field('Nome', 'name', $c['name'] ?? '', ['required' => true, 'maxlength' => 120]) ?>
  <?= field('WhatsApp (com DDD)', 'phone', $c ? \App\Services\Phone::format($c['phone']) : '', ['type' => 'tel', 'required' => true, 'data-phone' => true]) ?>
  <?= field('E-mail', 'email', $c['email'] ?? '', ['type' => 'email']) ?>
  <?= field('Aniversário', 'birthday', $c['birthday'] ?? '', ['type' => 'date']) ?>
  <?= area('Observações (preferências, tipo de corte, alergias...)', 'notes', $c['notes'] ?? '', 4) ?>
  <?= check('Aceita receber mensagens de WhatsApp (lembretes, avisos, promoções)', 'whatsapp_optin', $c ? (bool)$c['whatsapp_optin'] : true) ?>
  <?= check('Bloqueado (não pode agendar pelo site)', 'blocked', $c ? (bool)$c['blocked'] : false) ?>
  <div class="form-actions">
    <button class="btn btn-primary" type="submit">Salvar</button>
    <a class="btn btn-ghost" href="<?= e(url($c ? '/admin/clientes/' . $c['id'] : '/admin/clientes')) ?>">Cancelar</a>
  </div>
</form>
