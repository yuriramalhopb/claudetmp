<?php
$wa = (string)setting('shop_whatsapp', '');
$st = $a['status'];
?>
<section class="section">
  <div class="container narrow">
    <div class="card">
      <div class="row between">
        <h1 style="margin:0">Seu horário</h1>
        <span class="badge <?= e($st) ?>"><?= e(status_label($st)) ?></span>
      </div>
      <p class="muted">Olá, <?= e(explode(' ', $a['cname'])[0]) ?>!</p>
      <div class="svc"><span>📅 Data</span><strong><?= e(long_date(substr($a['starts_at'], 0, 10))) ?> às <?= e(ftime($a['starts_at'])) ?></strong></div>
      <div class="svc"><span>💈 Serviços</span><strong><?= e($a['services_names']) ?></strong></div>
      <div class="svc"><span>👤 Profissional</span><strong><?= e($a['bname']) ?></strong></div>
      <div class="svc"><span>💰 Valor</span><strong><?= e(money((float)$a['services_total'] - (float)$a['discount'])) ?></strong></div>
      <?php if (setting('shop_address')): ?><div class="svc"><span>📍 Local</span><strong><?= e((string)setting('shop_address')) ?></strong></div><?php endif; ?>

      <?php if ($st === 'pending'): ?><div class="flash info">Aguardando confirmação da barbearia. Você receberá um aviso no WhatsApp.</div><?php endif; ?>
      <?php if ($st === 'cancelled'): ?><div class="flash error">Este agendamento foi cancelado. <a href="<?= e(url('/agendar')) ?>">Agendar de novo</a></div><?php endif; ?>

      <?php if (in_array($st, ['pending', 'confirmed'], true)): ?>
        <div class="row mt">
          <a class="btn btn-sm" href="<?= e(url('/agendamento/' . $a['token'] . '/calendario.ics')) ?>">Adicionar ao calendário</a>
          <?php if (setting('shop_maps_url')): ?><a class="btn btn-sm" href="<?= e((string)setting('shop_maps_url')) ?>" target="_blank" rel="noopener">Como chegar</a><?php endif; ?>
          <?php if ($wa !== ''): ?><a class="btn btn-sm" href="<?= e(wa_link($wa)) ?>" target="_blank" rel="noopener">Falar no WhatsApp</a><?php endif; ?>
        </div>
        <?php if ($canChange): ?>
          <div class="row mt">
            <a class="btn" href="<?= e(url('/agendamento/' . $a['token'] . '/remarcar')) ?>">Remarcar</a>
            <form method="post" action="<?= e(url('/agendamento/' . $a['token'] . '/cancelar')) ?>" class="inline-form">
              <?= csrf_field() ?>
              <button class="btn btn-danger" type="submit" data-confirm="Cancelar este horário?">Cancelar horário</button>
            </form>
          </div>
        <?php else: ?>
          <p class="muted small mt">Para alterar com menos de <?= (int)setting('cancel_limit_hours') ?>h de antecedência, fale com a gente pelo WhatsApp.</p>
        <?php endif; ?>
      <?php endif; ?>

      <?php if ($st === 'done' && !$review): ?>
        <p class="mt"><a class="btn btn-primary" href="<?= e(url('/avaliar/' . $a['token'])) ?>">Avaliar atendimento</a></p>
      <?php endif; ?>
    </div>

    <?php if ($loyalty['enabled']): ?>
      <div class="card mt">
        <h3>Cartão fidelidade</h3>
        <p class="muted small">A cada <?= (int)$loyalty['goal'] ?> atendimentos: <strong><?= e($loyalty['reward']) ?></strong>.</p>
        <div class="loyalty-bar"><i style="width:<?= (int)round($loyalty['cycle'] * 100 / $loyalty['goal']) ?>%"></i></div>
        <p class="small mt"><?= (int)$loyalty['cycle'] ?> de <?= (int)$loyalty['goal'] ?><?= $loyalty['available'] > 0 ? ' · 🎁 <strong>você tem um brinde disponível!</strong>' : '' ?></p>
      </div>
    <?php endif; ?>
  </div>
</section>
