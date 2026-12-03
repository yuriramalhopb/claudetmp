<div class="page-head">
  <h1>Equipe e horários</h1>
  <?php if (\App\Core\Auth::is('admin')): ?><a class="btn btn-primary" href="<?= e(url('/admin/equipe/novo')) ?>">+ Novo profissional</a><?php endif; ?>
</div>
<div class="grid c3">
  <?php foreach ($rows as $b): ?>
    <div class="card team-card" style="<?= $b['active'] ? '' : 'opacity:.6' ?>">
      <?php if ($b['photo']): ?><img class="avatar" src="<?= e(upload_url($b['photo'])) ?>" alt=""><?php else: ?><div class="avatar"><?= e(mb_substr($b['name'], 0, 1)) ?></div><?php endif; ?>
      <h3><?= e($b['name']) ?></h3>
      <p class="muted small"><?= (int)$b['services_count'] ?> serviços · <?= (int)$b['hours_count'] ?> turnos/semana<br>Comissão <?= e(num($b['commission_pct'], 1)) ?>%<?= $b['accepts_online'] ? '' : ' · não aceita agendamento online' ?><?= $b['active'] ? '' : ' · INATIVO' ?></p>
      <?php if (\App\Core\Auth::is('admin')): ?>
        <div class="row" style="justify-content:center">
          <a class="btn btn-sm" href="<?= e(url('/admin/equipe/' . $b['id'] . '/editar')) ?>">Editar</a>
          <form method="post" action="<?= e(url('/admin/equipe/' . $b['id'] . '/excluir')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit" data-confirm="Excluir (ou desativar, se tiver histórico) <?= e($b['name']) ?>?">Excluir</button></form>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php if (!$rows): ?><p class="muted">Nenhum profissional cadastrado.</p><?php endif; ?>
<p class="muted small mt">Folgas, férias e feriados ficam em <a href="<?= e(url('/admin/folgas')) ?>">Folgas e feriados</a>.</p>
