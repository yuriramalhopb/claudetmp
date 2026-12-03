<?php $v = fn(string $k) => $s[$k] ?? ''; ?>
<div class="page-head"><h1>Configurações</h1></div>
<form method="post" action="<?= e(url('/admin/configuracoes')) ?>" class="grid c2" data-nodisable>
  <?= csrf_field() ?>
  <div class="card">
    <h3>Barbearia</h3>
    <?= field('Nome', 'shop_name', $v('shop_name'), ['required' => true]) ?>
    <?= field('Frase de destaque (topo do site)', 'shop_tagline', $v('shop_tagline')) ?>
    <?= area('Sobre', 'shop_about', $v('shop_about'), 3) ?>
    <?= field('Endereço', 'shop_address', $v('shop_address')) ?>
    <?= field('Link do mapa (Google Maps, https://…)', 'shop_maps_url', $v('shop_maps_url'), ['type' => 'url']) ?>
    <?= field('Telefone fixo', 'shop_phone', $v('shop_phone')) ?>
    <?= field('WhatsApp da barbearia (botão do site e dos links)', 'shop_whatsapp', $v('shop_whatsapp') !== '' ? \App\Services\Phone::format($v('shop_whatsapp')) : '', ['type' => 'tel', 'data-phone' => true]) ?>
    <?= field('Instagram (sem @)', 'shop_instagram', $v('shop_instagram')) ?>
    <?= area('Horário de funcionamento (texto exibido no site)', 'shop_hours_text', $v('shop_hours_text'), 4) ?>
    <label class="field"><span>Cor da marca</span><input type="color" name="brand_color" value="<?= e($v('brand_color')) ?>"></label>
  </div>

  <div>
    <div class="card mb">
      <h3>Regras de agendamento</h3>
      <?= select('Intervalo entre horários', 'slot_step', ['10' => '10 minutos', '15' => '15 minutos', '20' => '20 minutos', '30' => '30 minutos', '45' => '45 minutos', '60' => '60 minutos'], $v('slot_step')) ?>
      <?= field('Antecedência mínima para agendar (minutos)', 'min_notice_min', $v('min_notice_min'), ['type' => 'number', 'min' => 0]) ?>
      <?= field('Agendar até quantos dias à frente', 'max_days_ahead', $v('max_days_ahead'), ['type' => 'number', 'min' => 1, 'max' => 180]) ?>
      <?= field('Cliente pode cancelar/remarcar até X horas antes', 'cancel_limit_hours', $v('cancel_limit_hours'), ['type' => 'number', 'min' => 0, 'max' => 72]) ?>
      <?= field('Máximo de agendamentos em aberto por cliente', 'max_active_per_phone', $v('max_active_per_phone'), ['type' => 'number', 'min' => 1, 'max' => 20]) ?>
      <?= check('Confirmar automaticamente os agendamentos feitos pelo site/app (desmarque para aprovar um a um)', 'auto_confirm', $v('auto_confirm') === '1') ?>
    </div>

    <div class="card mb">
      <h3>Mensagens automáticas</h3>
      <div class="grid c2">
        <?= field('Lembrete 1: horas antes (0 desliga)', 'reminder1_hours', $v('reminder1_hours'), ['type' => 'number', 'min' => 0, 'max' => 168]) ?>
        <?= field('Lembrete 2: horas antes (0 desliga)', 'reminder2_hours', $v('reminder2_hours'), ['type' => 'number', 'min' => 0, 'max' => 48]) ?>
      </div>
      <?= check('Pedir avaliação depois do atendimento', 'review_enabled', $v('review_enabled') === '1') ?>
      <?= field('Pedir avaliação X minutos depois de concluir', 'review_delay_min', $v('review_delay_min'), ['type' => 'number', 'min' => 0]) ?>
      <?= check('Parabéns de aniversário', 'birthday_enabled', $v('birthday_enabled') === '1') ?>
      <?= field('Chamar cliente sumido após X dias (0 desliga)', 'reactivation_days', $v('reactivation_days'), ['type' => 'number', 'min' => 0, 'max' => 365]) ?>
      <div class="grid c2">
        <?= field('Silêncio a partir de', 'quiet_start', $v('quiet_start'), ['type' => 'time']) ?>
        <?= field('Silêncio até', 'quiet_end', $v('quiet_end'), ['type' => 'time']) ?>
      </div>
      <p class="hint">No horário de silêncio não saem mensagens de aniversário, clientes sumidos, avaliação e campanhas.</p>
      <?= check('Avisar a equipe por WhatsApp quando entrar/cancelar agendamento online', 'staff_notify', $v('staff_notify') === '1') ?>
      <?= field('WhatsApp extra para esses avisos (dono/recepção)', 'staff_notify_phone', $v('staff_notify_phone') !== '' ? \App\Services\Phone::format($v('staff_notify_phone')) : '', ['type' => 'tel', 'data-phone' => true]) ?>
    </div>

    <div class="card">
      <h3>Cartão fidelidade</h3>
      <?= check('Ativar fidelidade', 'loyalty_enabled', $v('loyalty_enabled') === '1') ?>
      <?= field('A cada quantos atendimentos o cliente ganha o brinde', 'loyalty_goal', $v('loyalty_goal'), ['type' => 'number', 'min' => 2, 'max' => 100]) ?>
      <?= field('Brinde', 'loyalty_reward', $v('loyalty_reward')) ?>
    </div>
  </div>
  <div style="grid-column:1/-1"><button class="btn btn-primary" type="submit">Salvar configurações</button></div>
</form>
