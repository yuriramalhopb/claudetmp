<?php
use App\Controllers\DashboardController as D;
use App\Directory\AttributeCatalog;

require __DIR__ . '/_helpers.php';
require __DIR__ . '/_models.php';

$w = \App\Services\Stats::window($days);
$de = date('d/m/Y', strtotime($w['start'])); $ate = date('d/m/Y', strtotime($w['end']) - 86400);
$cod = 'RA-' . date('Ymd') . '-' . $days . 'D';
$tot = array_sum(array_column($attrs, 'value')) ?: 1; $amax = max(1, ...array_column($attrs ?: [['value' => 0]], 'value'));
$top = $attrs[0] ?? null; $busy = $ops[0] ?? null;
$hmax = max(1, ...$hours); $peak = array_search(max($hours), $hours, true);
$ok = $adOnline && $chain['ok'] && !$queue && $nRec;
$smax = max(1, ...$series['changes']); $nb = count($series['changes']);
?>
<div class="ex-bar"><a class="btn btn-primary" href="#" data-print>Imprimir / salvar PDF</a>
  <nav class="seg" aria-label="Período"><?php foreach (D::PERIODS as $k => $label): ?><a href="?<?= e(http_build_query(['modelo' => 'executivo', 'p' => $k])) ?>" class="<?= (string) $k === $p ? 'on' : '' ?>"><?= e($label) ?></a><?php endforeach; ?></nav></div>
<article class="ex" aria-label="Relatório executivo">
  <header class="ex-h">
    <div class="o">AlterarAD · Governança de identidade</div>
    <h1>Relatório de alterações no Active Directory</h1>
    <dl><div><dt>Período</dt><dd><?= $de ?> a <?= $ate ?></dd></div><div><dt>Código</dt><dd><?= e($cod) ?></dd></div><div><dt>Emitido em</dt><dd><?= e(date('d/m/Y H:i')) ?></dd></div><div><dt>Solicitante</dt><dd><?= e($user['name'] ?? '—') ?> (<?= e($user['level'] ?? '') ?>)</dd></div></dl>
  </header>

  <section>
    <h2><span>1</span> Resumo</h2>
    <p>No período, <b><?= $pl($now['operators'], 'operador realizou', 'operadores realizaram') ?></b> <b><?= $pl($now['changes'], 'alteração', 'alterações') ?></b> de perfil em <b><?= $pl($now['accounts'], 'conta', 'contas') ?></b> do diretório, <?= e($vs($now['changes'], $prev['changes'])) ?>.
      <?php if ($top): ?>O atributo mais alterado foi <b><?= e(AttributeCatalog::label($top['label'])) ?></b> (<?= round($top['value'] / $tot * 100) ?>% das mudanças de campo)<?= $busy ? ', e o operador mais ativo foi <b>' . e($busy['name'] ?: $busy['sam']) . '</b> com ' . $pl((int) $busy['n'], 'alteração', 'alterações') : '' ?>.<?php endif; ?>
      <?= $now['offhours'] ? 'Foram registradas ' . $pl($now['offhours'], 'alteração', 'alterações') . ' fora do horário comercial.' : 'Nenhuma alteração ocorreu fora do horário comercial.' ?>
      <?= $now['fails'] ? 'O AD recusou ' . $pl($now['fails'], 'gravação', 'gravações') . '.' : 'O AD não recusou nenhuma gravação.' ?>
      <?= $now['suspicious'] ? 'Foram detectados ' . $pl($now['suspicious'], 'evento', 'eventos') . ' de segurança (logins inválidos, bloqueios ou acessos negados).' : 'Não houve eventos de segurança.' ?></p>
    <table class="ex-k"><tbody><tr>
      <?php foreach ([['Alterações', $now['changes']], ['Contas alteradas', $now['accounts']], ['Operadores', $now['operators']], ['Falhas no AD', $now['fails']], ['Eventos de segurança', $now['suspicious']], ['Fora do horário', $now['offhours']]] as [$l, $v]): ?>
        <td><b><?= $v ?></b><span><?= e($l) ?></span></td><?php endforeach; ?></tr></tbody></table>
  </section>

  <section>
    <h2><span>2</span> Evolução</h2>
    <svg class="ex-c" viewBox="0 0 640 120" role="img" aria-label="Alterações por <?= $days === 1 ? 'hora' : 'dia' ?>">
      <?php $pt = 640 / $nb; foreach ($series['changes'] as $i => $v): $h = $v ? max(2, round($v / $smax * 92)) : 0; ?>
        <rect class="f" x="<?= round($i * $pt + $pt * .15, 1) ?>" y="<?= 100 - $h ?>" width="<?= round($pt * .7, 1) ?>" height="<?= $h ?>" data-tip="<?= e($series['tips'][$i] . ': ' . $v) ?>"/>
        <?php if ($i % (int) ceil($nb / 10) === 0): ?><text x="<?= round($i * $pt + $pt / 2, 1) ?>" y="115" text-anchor="middle"><?= e($series['labels'][$i]) ?></text><?php endif; ?>
      <?php endforeach; ?><line x1="0" x2="640" y1="100" y2="100"/>
    </svg>
    <p class="ex-n">Figura 1 — Alterações realizadas <?= $days === 1 ? 'por hora' : 'por dia' ?>. <?= $now['changes'] ? 'Pico de atividade às ' . sprintf('%02dh', $peak) . ' (' . $pl($hours[$peak], 'alteração', 'alterações') . ').' : '' ?></p>
  </section>

  <section class="ex-2">
    <div><h2><span>3</span> Atributos alterados</h2>
      <table class="ex-t"><thead><tr><th>Atributo</th><th class="num">Qtd.</th><th class="num">%</th><th></th></tr></thead><tbody>
        <?php foreach (array_slice($attrs, 0, 8) as $r): ?><tr><td><?= e(AttributeCatalog::label($r['label'])) ?></td><td class="num"><?= (int) $r['value'] ?></td><td class="num"><?= round($r['value'] / $tot * 100) ?>%</td>
          <td class="bar"><svg viewBox="0 0 100 8" preserveAspectRatio="none" aria-hidden="true"><rect class="f" width="<?= round($r['value'] / $amax * 100) ?>" height="8"/></svg></td></tr><?php endforeach; ?>
        <?php if (!$attrs): ?><tr><td colspan="4">Sem alterações no período.</td></tr><?php endif; ?></tbody></table></div>
    <div><h2><span>4</span> Operadores</h2>
      <table class="ex-t"><thead><tr><th>Operador</th><th>Nível</th><th class="num">Alterações</th><th>Última</th></tr></thead><tbody>
        <?php foreach ($ops as $o): ?><tr><td><?= e($o['name'] ?: $o['sam']) ?></td><td><?= e($o['level'] ?: '—') ?></td><td class="num"><?= (int) $o['n'] ?></td><td><?= e(fmt_dt($o['last'], 'd/m H:i')) ?></td></tr><?php endforeach; ?>
        <?php if (!$ops): ?><tr><td colspan="4">Sem alterações no período.</td></tr><?php endif; ?></tbody></table></div>
  </section>

  <section>
    <h2><span>5</span> Pontos de atenção</h2>
    <?php if (!$attention): ?><p>Nenhum ponto de atenção identificado no período.</p><?php endif; ?>
    <ol class="ex-a"><?php foreach ($attention as $a): ?><li><b class="<?= $a['level'] ?>"><?= $a['level'] === 'bad' ? 'Crítico' : ($a['level'] === 'warn' ? 'Alerta' : 'Informativo') ?></b> <?= e($a['text']) ?></li><?php endforeach; ?></ol>
  </section>

  <section>
    <h2><span>6</span> Conformidade e controles</h2>
    <table class="ex-t"><tbody>
      <tr><td>Integridade da trilha de auditoria</td><td><?= $chain['ok'] ? 'Íntegra — cadeia HMAC verificada em ' . number_format($chain['checked'], 0, ',', '.') . ' registros' : '<b class="bad">ADULTERADA a partir do registro #' . (int) $chain['broken_id'] . '</b>' ?></td></tr>
      <tr><td>Conexão com o Active Directory</td><td><?= $adOnline ? 'Ativa — ' . number_format($ad['enabled'], 0, ',', '.') . ' contas ativas, ' . number_format($ad['disabled'], 0, ',', '.') . ' desativadas' : '<b class="bad">Sem conexão</b>' ?></td></tr>
      <tr><td>Aviso por e-mail de cada alteração</td><td><?= $nRec ? $rec['visible'] . ' destinatário(s) visível(is) e ' . $rec['hidden'] . ' oculto(s) (CCO)' : '<b class="bad">Nenhum destinatário ativo</b>' ?>; <?= $queue ? '<b class="bad">' . $queue . ' aviso(s) não entregue(s)</b>' : 'fila sem pendências' ?></td></tr>
      <tr><td>Justificativa obrigatória</td><td>Toda alteração exige justificativa de, no mínimo, 10 caracteres, registrada com o valor anterior e o novo.</td></tr></tbody></table>
    <p class="ex-p"><b>Parecer:</b> <?= $ok ? 'os controles operaram normalmente no período, sem ressalvas.' : 'há itens que exigem providência — ver seções 5 e 6.' ?></p>
  </section>
  <footer class="ex-f"><span>AlterarAD · <?= e($cod) ?></span><span>Documento gerado automaticamente a partir da trilha de auditoria encadeada.</span></footer>
</article>
