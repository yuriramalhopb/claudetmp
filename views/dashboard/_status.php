<?php /** Faixas de erro e pílulas de estado/alertas. Usa: $adOnline $chain $ad $queue $mailLog $rec $nRec $attention $trunc */ ?>
<?php if (!$adOnline): ?><div class="banner" role="alert">✕ Não foi possível conectar ao Active Directory. Alterações estão indisponíveis até a conexão voltar.</div><?php endif; ?>
<?php if (!$chain['ok']): ?><div class="banner" role="alert">✕ A trilha de auditoria foi adulterada a partir do registro #<?= (int) $chain['broken_id'] ?>. Acione a segurança da informação.</div><?php endif; ?>

<div class="pills" aria-label="Estado do ambiente e alertas">
  <span class="pill <?= $adOnline ? 'ok' : 'bad' ?>"><i><?= $adOnline ? '✓' : '✕' ?></i>AD <?= $adOnline ? number_format($ad['enabled'], 0, ',', '.') . ' ativos' : 'sem conexão' ?></span>
  <span class="pill <?= $chain['ok'] ? 'ok' : 'bad' ?>"><i><?= $chain['ok'] ? '✓' : '✕' ?></i>Auditoria <?= $chain['ok'] ? 'íntegra · ' . number_format($chain['checked'], 0, ',', '.') . ' registros' : 'adulterada' ?></span>
  <span class="pill <?= $queue ? 'warn' : 'ok' ?>"><i><?= $queue ? '!' : '✓' ?></i>E-mails <?= $queue ? $queue . ' pendente(s)' : 'em dia' ?><?= $mailLog ? ' · modo log' : '' ?></span>
  <span class="pill <?= $nRec ? 'ok' : 'bad' ?>"><i><?= $nRec ? '✓' : '✕' ?></i><?= $nRec ? $rec['visible'] . ' Para · ' . $rec['hidden'] . ' CCO' : 'sem destinatários' ?></span>
  <?php foreach ($attention as $a): $k = $a['level'] === 'bad' ? 'bad' : ($a['level'] === 'warn' ? 'warn' : 'info'); ?>
    <a class="pill <?= $k ?> link" href="<?= e(url($a['href'])) ?>"><i><?= $k === 'bad' ? '✕' : ($k === 'warn' ? '!' : 'i') ?></i><?= e($trunc($a['text'], 74)) ?></a>
  <?php endforeach; ?>
</div>

