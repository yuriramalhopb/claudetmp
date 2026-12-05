<?php
use App\Controllers\DashboardController as D;

require __DIR__ . '/_helpers.php';
require __DIR__ . '/_models.php';
$since = date('Y-m-d H:i:s', time() - 86400);
$sec24 = (int) \App\Core\Db::val("SELECT COUNT(*) FROM audit_log WHERE action IN ('login.falha','login.bloqueado','acesso.negado') AND created_at >= ?", [$since]);
$chg24 = (int) \App\Core\Db::val("SELECT COUNT(DISTINCT change_id) FROM audit_log WHERE action='usuario.alterado' AND result='ok' AND created_at >= ?", [$since]);
$fail24 = (int) \App\Core\Db::val("SELECT COUNT(DISTINCT change_id) FROM audit_log WHERE action='usuario.falha' AND created_at >= ?", [$since]);
$tiles = [
    ['Active Directory', $adOnline ? 'ONLINE' : 'OFFLINE', $adOnline ? number_format($ad['enabled'], 0, ',', '.') . ' contas ativas' : 'sem conexão', $adOnline ? 'ok' : 'bad', $adOnline ? '✓' : '✕'],
    ['Trilha de auditoria', $chain['ok'] ? 'ÍNTEGRA' : 'ADULTERADA', number_format($chain['checked'], 0, ',', '.') . ' registros verificados', $chain['ok'] ? 'ok' : 'bad', $chain['ok'] ? '✓' : '✕'],
    ['Alterações · 24 h', (string) $chg24, $fail24 ? $fail24 . ' recusada(s) pelo AD' : 'nenhuma recusa do AD', $fail24 ? 'bad' : 'ok', $fail24 ? '✕' : '✓'],
    ['Segurança · 24 h', (string) $sec24, $sec24 ? 'logins inválidos / acessos negados' : 'sem ocorrências', $sec24 >= 5 ? 'bad' : ($sec24 ? 'warn' : 'ok'), $sec24 >= 5 ? '✕' : ($sec24 ? '!' : '✓')],
    ['Fila de e-mails', $queue ? (string) $queue : 'EM DIA', $queue ? 'avisos não entregues' : ($mailLog ? 'modo log (não sai da máquina)' : 'SMTP'), $queue ? 'bad' : ($mailLog ? 'warn' : 'ok'), $queue ? '✕' : ($mailLog ? '!' : '✓')],
    ['Destinatários', (string) $nRec, $rec['visible'] . ' visíveis · ' . $rec['hidden'] . ' ocultos (CCO)', $nRec ? 'ok' : 'bad', $nRec ? '✓' : '✕'],
];
$bad = count(array_filter($tiles, static fn($t) => $t[3] === 'bad')); $warn = count(array_filter($tiles, static fn($t) => $t[3] === 'warn'));
?>
<div class="tv" role="region" aria-label="Painel de sala de operações">
  <div class="tv-h">
    <div><div class="tv-o">ALTERARAD · SALA DE OPERAÇÕES</div><div class="tv-s <?= $bad ? 'bad' : ($warn ? 'warn' : 'ok') ?>"><?= $bad ? '✕ ' . $bad . ' item(ns) crítico(s)' : ($warn ? '! ' . $warn . ' item(ns) em atenção' : '✓ Tudo operando normalmente') ?></div></div>
    <div class="tv-c"><b><?= e(date('H:i')) ?></b><span><?= e(date('d/m/Y')) ?></span></div>
  </div>
  <div class="tv-g">
    <?php foreach ($tiles as [$t, $v, $s, $c, $i]): ?>
      <section class="tv-t <?= $c ?>"><div class="tl"><span class="ic"><?= $i ?></span><?= e($t) ?></div><div class="tvv"><?= e($v) ?></div><div class="ts"><?= e($s) ?></div></section>
    <?php endforeach; ?>
  </div>
  <div class="tv-k" aria-label="Últimos eventos">
    <span class="kl">AO VIVO</span>
    <?php foreach (array_slice($feed, 0, 6) as $r): [$cl, $lab] = $ev[$r['action']] ?? ['info', $r['action']]; ?>
      <span class="ki <?= $cl ?>"><b><?= e(fmt_dt($r['created_at'], 'H:i')) ?></b> <?= e($lab) ?> · <?= e($r['actor_sam']) ?><?= $r['target_sam'] ? ' → ' . e($r['target_sam']) : '' ?></span>
    <?php endforeach; ?>
  </div>
</div>
