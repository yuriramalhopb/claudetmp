<div class="page-head"><h1>Novo agendamento</h1><a class="btn btn-ghost" href="<?= e(url('/admin/agenda?data=' . $pre['date'])) ?>">Voltar à agenda</a></div>
<form method="post" action="<?= e(url('/admin/agendamentos')) ?>" id="appt-form" class="grid c2" data-nodisable>
  <?= csrf_field() ?>
  <div class="card">
    <h3>Cliente</h3>
    <?= field('WhatsApp', 'phone', $pre['phone'], ['type' => 'tel', 'required' => true, 'data-phone' => true, 'placeholder' => '(11) 99999-8888', 'autocomplete' => 'off']) ?>
    <?= field('Nome', 'name', '', ['required' => true, 'maxlength' => 120, 'autocomplete' => 'off']) ?>
    <div id="cust-suggest" class="row mb"></div>
    <?= field('E-mail (opcional)', 'email', '', ['type' => 'email']) ?>
    <?= check('Não enviar mensagens de WhatsApp para este cliente', 'no_optin', false) ?>
    <?= area('Observação', 'notes', '', 2, ['maxlength' => 500]) ?>
  </div>
  <div class="card">
    <h3>Serviços</h3>
    <?php $cat = ''; foreach ($services as $s): ?>
      <?php if ($s['category'] !== $cat): $cat = $s['category']; ?><div class="cat-title"><?= e($cat) ?></div><?php endif; ?>
      <label class="check"><input type="checkbox" name="services[]" value="<?= (int)$s['id'] ?>" data-price="<?= e($s['price']) ?>" data-dur="<?= (int)$s['duration_min'] ?>"<?= in_array((string)$s['id'], array_map('strval', (array)old('services', [])), true) ? ' checked' : '' ?>>
        <span><?= e($s['name']) ?> <span class="muted small">· <?= (int)$s['duration_min'] ?> min · <?= e(money($s['price'])) ?></span></span></label>
    <?php endforeach; ?>
    <p class="mt"><strong id="total">R$ 0,00 · 0 min</strong></p>
  </div>
  <div class="card" style="grid-column:1/-1">
    <h3>Quando e com quem</h3>
    <div class="grid c3">
      <?= select('Profissional', 'barber_id', array_column($barbers, 'name', 'id'), $pre['barber'], ['required' => 'required']) ?>
      <?= field('Data', 'date', $pre['date'], ['type' => 'date', 'required' => true]) ?>
      <?= field('Horário', 'time', $pre['time'], ['type' => 'time', 'required' => true, 'step' => 300]) ?>
    </div>
    <div class="chips mb" id="slots-box"></div>
    <?= check('Encaixe: ignorar conflito de horário e expediente (use com cuidado)', 'force', false) ?>
    <?= check('Cliente sem hora marcada (chegou no balcão)', 'walkin', false) ?>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Criar agendamento</button></div>
  </div>
</form>
