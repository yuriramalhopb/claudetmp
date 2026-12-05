<?php
use App\Controllers\DashboardController as D;
use App\Directory\AttributeCatalog;

require __DIR__ . '/_bar.php';
$bar = static fn(int $v, int $max, int $w = 26): string => str_repeat('█', $v ? max(1, (int) round($v / max(1, $max) * $w)) : 0) . str_repeat('░', $w - ($v ? max(1, (int) round($v / max(1, $max) * $w)) : 0));
$dl = static function (int $a, int $b): string {
    if ($a === $b) { return '='; }
    return ($a > $b ? '▲' : '▼') . ($b ? round(abs($a - $b) / $b * 100) . '%' : 'novo');
};
$blocks = ['▁', '▂', '▃', '▄', '▅', '▆', '▇', '█'];
$hmax = max(1, ...$hours);
$amax = max(1, ...array_column($attrs ?: [['value' => 0]], 'value'));
$omax = max(1, ...array_column($ops ?: [['n' => 0]], 'n'));
$tag = ['info' => ['OK', 'ok'], 'erro' => ['ERR', 'bad'], 'negado' => ['NEG', 'warn']];
?>
<div class="mt" role="region" aria-label="Painel em modo terminal">
  <div class="mt-bar"><i></i><i></i><i></i><span>alterarad — monitor — <?= e(D::PERIODS[$p]) ?></span></div>
  <div class="mt-body">
    <div class="mt-c"><span class="pr">alterarad@ad:~$</span> resumo --periodo=<?= e(['1' => '1d', '7' => '7d', '30' => '30d'][$p]) ?></div>
    <div class="mt-sum">
      <?php foreach ([['alteracoes', $now['changes'], $prev['changes'], false], ['contas', $now['accounts'], $prev['accounts'], false], ['operadores', $now['operators'], $prev['operators'], false],
                      ['falhas_ad', $now['fails'], $prev['fails'], true], ['seguranca', $now['suspicious'], $prev['suspicious'], true], ['fora_horario', $now['offhours'], $prev['offhours'], true], ['avisos_env', $now['mails'], $prev['mails'], false]] as [$l, $a, $b, $bad]): ?>
        <div><span class="k"><?= $l ?></span><b class="v"><?= $a ?></b><span class="d <?= $a === $b ? '' : ($bad ? ($a > $b ? 'bad' : 'ok') : '') ?>"><?= e($dl($a, $b)) ?></span></div>
      <?php endforeach; ?>
    </div>

    <div class="mt-c h"># atributos mais alterados</div>
    <?php foreach (array_slice($attrs, 0, 8) as $r): ?>
      <div class="mt-r"><span><?= e($trunc(AttributeCatalog::label($r['label']), 20)) ?></span><span class="bar"><?= $bar((int) $r['value'], $amax) ?></span><b><?= (int) $r['value'] ?></b></div>
    <?php endforeach; if (!$attrs): ?><div class="mt-c dim">(sem dados no período)</div><?php endif; ?>

    <div class="mt-c h"># operadores</div>
    <?php foreach ($ops as $o): ?>
      <div class="mt-r"><span><?= e($trunc($o['sam'], 20)) ?> <em><?= e($o['level'] ?: '--') ?></em></span><span class="bar acc"><?= $bar((int) $o['n'], $omax) ?></span><b><?= (int) $o['n'] ?></b><span class="dim"><?= e(fmt_dt($o['last'], 'd/m H:i')) ?></span></div>
    <?php endforeach; if (!$ops): ?><div class="mt-c dim">(sem dados no período)</div><?php endif; ?>

    <div class="mt-c h"># alterações por hora do dia</div>
    <div class="mt-c spark"><?php foreach ($hours as $h => $v): ?><span class="<?= $h < 7 || $h >= 20 ? 'off' : '' ?>" title="<?= sprintf('%02dh: %d', $h, $v) ?>"><?= $blocks[$v ? max(0, min(7, (int) round($v / $hmax * 7))) : 0] ?></span><?php endforeach; ?></div>
    <div class="mt-c dim ruler">0       6       12      18      23 &nbsp;(laranja = fora do horário)</div>

    <div class="mt-c h"># ambiente</div>
    <div class="mt-c"><span class="<?= $adOnline ? 'ok' : 'bad' ?>">[<?= $adOnline ? ' OK ' : 'FAIL' ?>]</span> active_directory .... <?= $adOnline ? $ad['enabled'] . ' ativos / ' . $ad['disabled'] . ' desativados' : 'sem conexão' ?></div>
    <div class="mt-c"><span class="<?= $chain['ok'] ? 'ok' : 'bad' ?>">[<?= $chain['ok'] ? ' OK ' : 'FAIL' ?>]</span> trilha_auditoria ... <?= $chain['ok'] ? 'cadeia HMAC íntegra, ' . $chain['checked'] . ' registros' : 'ADULTERADA no #' . (int) $chain['broken_id'] ?></div>
    <div class="mt-c"><span class="<?= $queue ? 'warn' : 'ok' ?>">[<?= $queue ? 'WARN' : ' OK ' ?>]</span> fila_email ......... <?= $queue ? $queue . ' pendente(s)' : 'vazia' ?> <?= $mailLog ? '(driver=log)' : '(driver=smtp)' ?></div>
    <div class="mt-c"><span class="<?= $nRec ? 'ok' : 'bad' ?>">[<?= $nRec ? ' OK ' : 'FAIL' ?>]</span> destinatarios ...... <?= $rec['visible'] ?> para, <?= $rec['hidden'] ?> cco</div>
    <?php foreach ($attention as $a): ?><div class="mt-c"><span class="<?= $a['level'] === 'bad' ? 'bad' : ($a['level'] === 'warn' ? 'warn' : 'inf') ?>">[<?= $a['level'] === 'bad' ? 'CRIT' : ($a['level'] === 'warn' ? 'WARN' : 'INFO') ?>]</span> <a href="<?= e(url($a['href'])) ?>"><?= e($a['text']) ?></a></div><?php endforeach; ?>

    <div class="mt-c h"># log</div>
    <?php foreach ($feed as $r): [$c, $lab] = $ev[$r['action']] ?? ['info', $r['action']]; [$t, $cls] = $tag[$c]; ?>
      <div class="mt-lg"><span class="dim"><?= e(fmt_dt($r['created_at'], 'd/m H:i:s')) ?></span><span class="<?= $cls ?>">[<?= $t ?>]</span><span><?= e($r['actor_sam']) ?><?= $r['target_sam'] ? ' → ' . e($r['target_sam']) : '' ?></span>
        <span class="dim"><?= !empty($r['attrs']) ? e(implode(',', $r['attrs'])) . ($r['ticket'] ? ' · ' . e($r['ticket']) : '') : e($lab . ($r['detail'] ? ': ' . $r['detail'] : '')) ?> <em><?= e($r['ip']) ?></em></span></div>
    <?php endforeach; ?>
    <div class="mt-c"><span class="pr">alterarad@ad:~$</span> <span class="cur"></span></div>
  </div>
</div>
