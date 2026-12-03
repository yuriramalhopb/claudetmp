<div class="page-head"><h1>Folgas, férias e feriados</h1></div>
<div class="grid c2">
  <div class="card">
    <h3>Novo bloqueio</h3>
    <form method="post" action="<?= e(url('/admin/folgas')) ?>">
      <?= csrf_field() ?>
      <label class="field"><span>Quem</span>
        <select name="barber_id"><option value="0">Toda a barbearia (feriado)</option>
          <?php foreach ($barbers as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?>
        </select></label>
      <div class="grid c2">
        <?= field('De', 'start_date', date('Y-m-d'), ['type' => 'date', 'required' => true]) ?>
        <?= field('Até', 'end_date', date('Y-m-d'), ['type' => 'date', 'required' => true]) ?>
      </div>
      <?= check('Dia inteiro', 'all_day', true) ?>
      <div class="grid c2">
        <?= field('Hora inicial (se não for dia inteiro)', 'start_time', '12:00', ['type' => 'time']) ?>
        <?= field('Hora final', 'end_time', '14:00', ['type' => 'time']) ?>
      </div>
      <?= field('Motivo', 'reason', '', ['maxlength' => 190, 'placeholder' => 'Ex.: Natal, férias, consulta médica']) ?>
      <button class="btn btn-primary" type="submit">Bloquear agenda</button>
    </form>
  </div>
  <div class="card">
    <h3>Próximos bloqueios</h3>
    <?php if (!$rows): ?><p class="muted">Nenhum bloqueio futuro.</p><?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <div class="svc">
        <div><strong><?= e($r['bname'] ?? 'Toda a barbearia') ?></strong><div class="muted small"><?= e(fdate($r['starts_at'], 'd/m H:i')) ?> → <?= e(fdate($r['ends_at'], 'd/m H:i')) ?> <?= $r['reason'] ? '· ' . e($r['reason']) : '' ?></div></div>
        <form method="post" action="<?= e(url('/admin/folgas/' . $r['id'] . '/excluir')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit" data-confirm="Remover este bloqueio?">Remover</button></form>
      </div>
    <?php endforeach; ?>
  </div>
</div>
