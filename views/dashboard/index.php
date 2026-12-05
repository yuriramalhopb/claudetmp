<?php
use App\Controllers\DashboardController as D;
use App\Directory\AttributeCatalog;
use App\Services\Sankey;

$pl = static fn(int $n, string $one, string $many): string => $n . ' ' . ($n === 1 ? $one : $many);
$prevName = ['1' => 'ontem', '7' => 'os 7 dias anteriores', '30' => 'os 30 dias anteriores'][$p];
$trunc = static fn(string $s, int $n): string => mb_strlen($s) > $n ? mb_substr($s, 0, $n - 1) . '…' : $s;
$ev = [
    'usuario.alterado' => ['info', 'Alteração'], 'usuario.falha' => ['erro', 'Falha no AD'], 'usuario.alterar' => ['negado', 'Negado'],
    'login.falha' => ['erro', 'Login inválido'], 'login.bloqueado' => ['negado', 'Bloqueio'], 'acesso.negado' => ['negado', 'Acesso negado'],
    'destinatario.criado' => ['info', 'Destinatário +'], 'destinatario.alterado' => ['info', 'Destinatário ~'], 'destinatario.removido' => ['info', 'Destinatário −'],
];
$mailLog = env('MAIL_DRIVER', 'log') !== 'smtp';
$nRec = $rec['visible'] + $rec['hidden'];

// variação contra o período anterior, em linguagem corrida
$vs = static function (int $a, int $b) use ($prevName): string {
    if ($a === $b) { return 'igual a ' . $prevName; }
    return ($a > $b ? 'mais ' : 'menos ') . ($b === 0 ? 'do que nada em ' : round(abs($a - $b) / $b * 100) . '% do que em ') . $prevName;
};

// ---------- relógio de 24 h ----------
$hmax = max(1, ...$hours); $hsum = array_sum($hours);
$cx = 160; $cy = 160; $r0 = 50; $r1 = 122;
$pol = static fn(float $r, float $deg): string => round($cx + $r * cos(deg2rad($deg - 90)), 1) . ' ' . round($cy + $r * sin(deg2rad($deg - 90)), 1);
$wedge = static function (int $h, float $r) use ($r0, $pol): string {
    $a0 = $h * 15 + 1; $a1 = $h * 15 + 14;
    return 'M' . $pol($r0, $a0) . 'L' . $pol($r, $a0) . 'A' . $r . ' ' . $r . ' 0 0 1 ' . $pol($r, $a1) . 'L' . $pol($r0, $a1) . 'A' . $r0 . ' ' . $r0 . ' 0 0 0 ' . $pol($r0, $a0) . 'Z';
};
$offN = 0; foreach ($hours as $h => $v) { if ($h < 7 || $h >= 20) { $offN += $v; } }

// ---------- mapa de calor ----------
$cell = 20; $pitch = 23; $lw = 132; $hy = 4;
$hrows = $heat['rows']; $hn = count($heat['days']);
$HW = $lw + $hn * $pitch; $HH = $hy + max(1, count($hrows)) * $pitch + 22;
$lvl = static fn(int $n): int => $n === 0 ? 0 : (int) max(1, ceil($n / $heat['max'] * 5));
?>
<div class="dash-top">
  <div>
    <h1>Fluxo de alterações</h1>
    <p class="lede">
      <?php if ($now['changes'] === 0): ?>Nenhuma alteração <?= $days === 1 ? 'hoje' : 'nos últimos ' . $days . ' dias' ?>.
      <?php else: ?><?= $days === 1 ? 'Hoje' : 'Nos últimos ' . $days . ' dias' ?>, <b><?= $pl($now['operators'], 'operador fez', 'operadores fizeram') ?></b>
        <b><?= $pl($now['changes'], 'alteração', 'alterações') ?></b> em <b><?= $pl($now['accounts'], 'conta', 'contas') ?></b>
        (<?= e($vs($now['changes'], $prev['changes'])) ?>).<?php endif; ?>
      <?php if ($now['fails']): ?> O AD recusou <b class="neg"><?= $pl($now['fails'], 'gravação', 'gravações') ?></b>.<?php endif; ?>
      <?php if ($now['suspicious']): ?> Houve <b class="neg"><?= $pl($now['suspicious'], 'evento', 'eventos') ?> de segurança</b>.<?php endif; ?>
      <?php if ($now['offhours']): ?> <?= $now['offhours'] ?> fora do horário comercial.<?php endif; ?>
    </p>
  </div>
  <div class="toolbar">
    <nav class="seg" aria-label="Período">
      <?php foreach (D::PERIODS as $k => $label): ?><a href="?<?= e(http_build_query(['p' => $k, 'f' => $f])) ?>" class="<?= (string) $k === $p ? 'on' : '' ?>"><?= e($label) ?></a><?php endforeach; ?>
    </nav>
    <a class="btn" href="<?= e(url('/auditoria/exportar')) ?>">Exportar CSV</a>
  </div>
</div>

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

<section class="pn flow" aria-labelledby="h-flow">
  <div class="pn-h"><h2 id="h-flow">Quem altera, o quê e em quem</h2><span class="muted">cada faixa é um conjunto de alterações · largura = quantidade</span></div>
  <?php if (!$flow['nodes']): ?><p class="muted empty">Sem alterações no período para desenhar o fluxo.</p><?php else: ?>
  <svg class="sk" viewBox="0 -24 <?= Sankey::W ?> <?= Sankey::H + 28 ?>" role="img" aria-label="Diagrama de fluxo de <?= (int) $flow['total'] ?> alterações: operadores, atributos e contas. Os mesmos dados estão no mapa de calor e na linha do tempo.">
    <text class="colh" x="182" y="-8" text-anchor="end">QUEM ALTERA</text>
    <text class="colh" x="500" y="-8">O QUÊ</text>
    <text class="colh" x="796" y="-8">EM QUEM</text>
    <?php foreach ($flow['links'] as $l): ?>
      <path class="lk c<?= $l['ci'] ?>" d="<?= $l['d'] ?>" stroke-width="<?= $l['w'] ?>" data-tip="<?= e($l['tip']) ?>"/>
    <?php endforeach; ?>
    <?php foreach ($flow['nodes'] as $nd): $lab = $nd['col'] === 1 && !$nd['other'] ? AttributeCatalog::label($nd['label']) : $nd['label']; $my = $nd['y'] + $nd['h'] / 2; ?>
      <rect class="nd n<?= $nd['col'] ?> c<?= $nd['ci'] ?>" x="<?= $nd['x'] ?>" y="<?= $nd['y'] ?>" width="<?= $nd['w'] ?>" height="<?= $nd['h'] ?>" rx="3" data-tip="<?= e($lab . ': ' . $pl((int) $nd['value'], 'alteração', 'alterações')) ?>"/>
      <?php if ($nd['col'] === 0): ?>
        <text class="nl" x="<?= $nd['x'] - 9 ?>" y="<?= round($my - 1, 1) ?>" text-anchor="end"><?= e($trunc($lab, 24)) ?></text>
        <text class="nv" x="<?= $nd['x'] - 9 ?>" y="<?= round($my + 13, 1) ?>" text-anchor="end"><?= (int) $nd['value'] ?></text>
      <?php else: ?>
        <text class="nl halo" x="<?= $nd['x'] + $nd['w'] + 8 ?>" y="<?= round($my + 4, 1) ?>"><?= e($trunc($lab, $nd['col'] === 1 ? 22 : 24)) ?> <tspan class="nv"><?= (int) $nd['value'] ?></tspan></text>
      <?php endif; ?>
    <?php endforeach; ?>
  </svg>
  <?php endif; ?>
</section>

<div class="duo">
  <section class="pn clock" aria-labelledby="h-clock">
    <div class="pn-h"><h2 id="h-clock">Relógio das alterações</h2><span class="muted"><?= e(D::PERIODS[$p]) ?></span></div>
    <svg class="rad" viewBox="0 0 320 320" role="img" aria-label="Alterações por hora do dia. <?= $hsum ?> no total, <?= $offN ?> fora do horário comercial.">
      <circle class="ring" cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $r1 ?>"/>
      <circle class="ring" cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= round($r0 + ($r1 - $r0) / 2) ?>"/>
      <?php foreach ($hours as $h => $v): $off = $h < 7 || $h >= 20; $rr = $r0 + 3 + ($r1 - $r0 - 3) * $v / $hmax; ?>
        <path class="trk" d="<?= $wedge($h, $r1) ?>"/>
        <?php if ($v): ?><path class="wd <?= $off ? 'off' : 'biz' ?>" d="<?= $wedge($h, round($rr, 1)) ?>"/><?php endif; ?>
        <path class="hit" d="<?= $wedge($h, $r1 + 6) ?>" data-tip="<?= e(sprintf('%02dh–%02dh · %s%s', $h, ($h + 1) % 24, $pl($v, 'alteração', 'alterações'), $off ? ' · fora do horário' : '')) ?>"/>
      <?php endforeach; ?>
      <?php foreach ([0, 6, 12, 18] as $h): ?>
        <text class="hl" x="<?= explode(' ', $pol($r1 + 17, $h * 15 + 7.5))[0] ?>" y="<?= (float) explode(' ', $pol($r1 + 17, $h * 15 + 7.5))[1] + 4 ?>" text-anchor="middle"><?= $h ?>h</text>
      <?php endforeach; ?>
      <text class="cn" x="<?= $cx ?>" y="<?= $cy + 6 ?>" text-anchor="middle"><?= $hsum ?></text>
      <text class="cs" x="<?= $cx ?>" y="<?= $cy + 24 ?>" text-anchor="middle">alterações</text>
    </svg>
    <div class="legend"><span><i class="sw biz"></i>Horário comercial</span><span><i class="sw off"></i>Fora do horário (<?= $offN ?>)</span></div>
  </section>

  <section class="pn heat" aria-labelledby="h-heat">
    <div class="pn-h"><h2 id="h-heat">Atributos por dia</h2><span class="muted">últimos 30 dias · mais claro = menos, mais escuro = mais</span></div>
    <?php if (!$hrows): ?><p class="muted empty">Sem alterações nos últimos 30 dias.</p><?php else: ?>
    <svg class="hm" viewBox="0 0 <?= $HW ?> <?= $HH ?>" role="img" aria-label="Mapa de calor: alterações por atributo e dia nos últimos 30 dias">
      <?php foreach ($hrows as $ri => $r): $y = $hy + $ri * $pitch; $lab = AttributeCatalog::label($r['attr']); ?>
        <text class="rl" x="<?= $lw - 12 ?>" y="<?= $y + 14 ?>" text-anchor="end"><?= e($trunc($lab, 19)) ?></text>
        <?php foreach ($r['days'] as $di => $n): ?>
          <rect class="cl l<?= $lvl($n) ?>" x="<?= $lw + $di * $pitch ?>" y="<?= $y ?>" width="<?= $cell ?>" height="<?= $cell ?>" rx="4" data-tip="<?= e($lab . ' · ' . date('d/m', strtotime($heat['days'][$di])) . ' · ' . $pl($n, 'alteração', 'alterações')) ?>"/>
        <?php endforeach; ?>
      <?php endforeach; ?>
      <?php foreach ($heat['days'] as $di => $d): if ($di % 5 === 4 || $di === 0): ?>
        <text class="rl" x="<?= $lw + $di * $pitch + $cell / 2 ?>" y="<?= $HH - 4 ?>" text-anchor="middle"><?= e(date('d/m', strtotime($d))) ?></text>
      <?php endif; endforeach; ?>
    </svg>
    <div class="legend scale"><span>menos</span><i class="sw l1"></i><i class="sw l2"></i><i class="sw l3"></i><i class="sw l4"></i><i class="sw l5"></i><span>mais</span></div>
    <?php endif; ?>
  </section>
</div>

<section class="pn rail-pn" aria-labelledby="h-rail">
  <div class="pn-h"><h2 id="h-rail">Rastro recente</h2>
    <div class="chips-f" role="group" aria-label="Filtrar rastro"><?php foreach (D::FILTERS as $k => $label): ?><a href="?<?= e(http_build_query(['p' => $p, 'f' => $k])) ?>" class="<?= $k === $f ? 'on' : '' ?>"><?= e($label) ?></a><?php endforeach; ?></div>
    <a class="small" href="<?= e(url('/auditoria')) ?>">Auditoria completa →</a></div>
  <?php if (!$feed): ?><p class="muted empty">Nenhuma ocorrência para esse filtro.</p><?php endif; ?>
  <ol class="rail">
    <?php foreach ($feed as $r): [$cls, $lab] = $ev[$r['action']] ?? ['info', $r['action']]; $who = $r['actor_name'] ?: $r['actor_sam']; ?>
      <li class="rl-<?= $cls ?>">
        <time class="rt" datetime="<?= e($r['created_at']) ?>"><b><?= e(fmt_dt($r['created_at'], 'H:i')) ?></b><span><?= e(fmt_dt($r['created_at'], 'd/m')) ?></span></time>
        <span class="rd" aria-hidden="true"><?= $cls === 'erro' ? '✕' : ($cls === 'negado' ? '!' : '●') ?></span>
        <div class="rb">
          <div class="rh"><span class="chip <?= $cls ?>"><?= e($lab) ?></span> <b><?= e($who) ?></b>
            <?= $r['actor_level'] ? '<span class="lvl-b ' . strtolower($r['actor_level']) . '">' . e($r['actor_level']) . '</span>' : '' ?>
            <?php if ($r['target_sam']): ?><span class="muted">→</span> <a class="mono" href="<?= e(url('/usuarios/' . rawurlencode($r['target_sam']))) ?>"><?= e($r['target_sam']) ?></a><?php endif; ?>
            <span class="rip mono"><?= e($r['ip']) ?></span></div>
          <div class="rm">
            <?php if (!empty($r['attrs'])): foreach ($r['attrs'] as $a): ?><span class="tag-attr"><?= e($a) ?></span><?php endforeach; ?>
              <?php if ($r['reason']): ?><span class="why"><?= e($r['reason']) ?><?= $r['ticket'] ? ' · ' . e($r['ticket']) : '' ?></span><?php endif; ?>
            <?php else: ?><span class="muted"><?= e($r['detail'] ?: (string) ($r['new_value'] ?? $r['old_value'] ?? '')) ?></span><?php endif; ?>
          </div>
        </div>
      </li>
    <?php endforeach; ?>
  </ol>
</section>
