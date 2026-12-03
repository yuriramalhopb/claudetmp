<?php $driverLabel = \App\Services\Whatsapp::DRIVERS[$mode] ?? $mode; ?>
<div class="page-head">
  <h1>WhatsApp</h1>
  <div class="row">
    <a class="btn" href="<?= e(url('/admin/whatsapp/fila')) ?>">Fila de mensagens</a>
    <?php if (\App\Core\Auth::is('admin')): ?>
      <a class="btn" href="<?= e(url('/admin/whatsapp/modelos')) ?>">Modelos</a>
      <a class="btn" href="<?= e(url('/admin/whatsapp/campanha')) ?>">Campanha</a>
      <a class="btn btn-primary" href="<?= e(url('/admin/whatsapp/config')) ?>">Configurar envio</a>
    <?php endif; ?>
  </div>
</div>

<div class="grid c3 mb">
  <div class="card kpi"><div class="l">Modo de envio</div><div class="v" style="font-size:1.05rem"><?= e($driverLabel) ?></div></div>
  <div class="card kpi"><div class="l">Enviadas</div><div class="v"><?= (int)$counts['sent'] ?></div><div class="muted small"><?= (int)$counts['pending'] ?> na fila · <?= (int)$counts['failed'] ?> com erro</div></div>
  <div class="card kpi"><div class="l">Cron (lembretes automáticos)</div>
    <div class="v" style="font-size:1.05rem"><?= $cronOk ? '✅ Rodando' : '⚠️ Parado' ?></div>
    <div class="muted small"><?= $cronLast ? 'Última execução: ' . e(fdate($cronLast, 'd/m H:i')) : 'Nunca executou' ?></div></div>
</div>

<?php if ($mode === 'manual' && $manual): ?>
<div class="card mb">
  <h3>Prontas para enviar (<?= count($manual) ?>)</h3>
  <p class="muted small">Clique em "Enviar" — o WhatsApp abre com a mensagem pronta. Depois marque como enviada.</p>
  <?php foreach ($manual as $m): ?>
    <div class="svc">
      <div><strong><?= e((string)($m['cname'] ?? \App\Services\Phone::format($m['phone']))) ?></strong> <span class="badge"><?= e(\App\Services\Messages::DEFAULTS[$m['kind']][0] ?? $m['kind']) ?></span>
        <div class="muted small"><?= e(mb_strimwidth($m['body'], 0, 110, '…')) ?></div></div>
      <div class="row" style="flex-wrap:nowrap">
        <a class="btn btn-sm btn-ok" href="<?= e(wa_link($m['phone'], $m['body'])) ?>" target="_blank" rel="noopener">Enviar</a>
        <form method="post" action="<?= e(url('/admin/whatsapp/fila/' . $m['id'] . '/enviado')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-sm" type="submit">Marcar enviada</button></form>
        <form method="post" action="<?= e(url('/admin/whatsapp/fila/' . $m['id'] . '/cancelar')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-sm btn-ghost" type="submit">Descartar</button></form>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($failed): ?>
<div class="card mb">
  <h3>Erros recentes</h3>
  <?php foreach ($failed as $m): ?>
    <div class="svc"><div><strong><?= e((string)($m['cname'] ?? \App\Services\Phone::format($m['phone']))) ?></strong> · <?= e(\App\Services\Messages::DEFAULTS[$m['kind']][0] ?? $m['kind']) ?><div class="small" style="color:var(--bad)"><?= e((string)$m['error']) ?></div></div>
      <form method="post" action="<?= e(url('/admin/whatsapp/fila/' . $m['id'] . '/reenviar')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-sm" type="submit">Tentar de novo</button></form></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!in_array($mode, ['off', 'manual'], true)): ?>
<div class="card mb">
  <form method="post" action="<?= e(url('/admin/whatsapp/enviar-agora')) ?>" class="row">
    <?= csrf_field() ?>
    <button class="btn btn-primary" type="submit">Enviar a fila agora</button>
    <span class="muted small">O envio normal acontece sozinho pelo cron.</span>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <h3>Como o envio automático funciona</h3>
  <p>O sistema coloca as mensagens (confirmação, lembretes, avaliação, aniversário...) numa fila. Quem envia é o <strong>cron</strong>, que precisa rodar a cada minuto no servidor:</p>
  <p><strong>Opção A — cron do servidor (recomendado):</strong></p>
  <pre style="overflow:auto;background:var(--surface2);padding:10px;border-radius:8px"><code>* * * * * php <?= e($cronPath) ?> &gt;/dev/null 2&gt;&amp;1</code></pre>
  <p><strong>Opção B — hospedagem sem cron:</strong> use um serviço gratuito (ex.: cron-job.org) para abrir esta URL a cada minuto:</p>
  <pre style="overflow:auto;background:var(--surface2);padding:10px;border-radius:8px"><code><?= e(abs_url('/cron/' . ($cronToken ?: 'DEFINA-CRON_TOKEN-NO-.ENV'))) ?></code></pre>
</div>
