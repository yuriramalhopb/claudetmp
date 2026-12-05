<?php
use App\Controllers\DashboardController as D;
use App\Directory\AttributeCatalog;

$pl = static fn(int $n, string $one, string $many): string => $n . ' ' . ($n === 1 ? $one : $many);
$prevName = ['1' => 'ontem', '7' => '7 dias ant.', '30' => '30 dias ant.'][$p];

$delta = static function (int $a, int $b, bool $moreIsBad) use ($prevName): string {
    if ($a === $b) { return '<span class="delta flat">— igual</span> <span>vs ' . e($prevName) . '</span>'; }
    $up = $a > $b;
    $txt = $b === 0 ? 'novo' : round(abs($a - $b) / $b * 100) . '%';
    $cls = ($up ? 'up-' : 'dn-') . ($moreIsBad ? ($up ? 'bad' : 'good') : 'neutral');
    return '<span class="delta ' . $cls . '">' . ($up ? '▲ ' : '▼ ') . e((string) $txt) . '</span> <span>vs ' . e($prevName) . '</span>';
};
$sparkSvg = static function (array $v, bool $bad = false): string {
    $n = count($v); $max = max(1, ...$v); $pts = [];
    foreach ($v as $i => $y) { $pts[] = round($i * 74 / ($n - 1), 1) . ',' . round(23 - ($y / $max) * 20, 1); }
    $last = explode(',', end($pts));
    return '<svg class="spark' . ($bad ? ' bad' : '') . '" viewBox="0 0 76 26" aria-hidden="true"><polyline points="' . implode(' ', $pts) . '"/><circle cx="' . $last[0] . '" cy="' . $last[1] . '" r="2.4"/></svg>';
};

// ---------- gráfico de linha ----------
$W = 760; $H = 270; $L = 34; $R = 10; $T = 10; $B = 26;
$n = count($series['labels']);
$maxV = max(4, ...$series['changes'], ...$series['security']);
$step = 1; foreach ([1, 2, 5, 10, 20, 25, 50, 100, 200, 500] as $s) { $step = $s; if ($maxV / $s <= 5) { break; } }
$yMax = (int) ceil($maxV / $step) * $step;
$px = static fn(int $i): float => $L + $i * (($W - $L - $R) / max(1, $n - 1));
$py = static fn(float $v): float => $T + ($H - $T - $B) * (1 - $v / $yMax);
$path = static function (array $v) use ($px, $py): string { $d = ''; foreach ($v as $i => $y) { $d .= ($i ? 'L' : 'M') . round($px($i), 1) . ' ' . round($py($y), 1) . ' '; } return trim($d); };
$every = $n <= 8 ? 1 : ($n <= 24 ? 3 : 5);
$hitW = ($W - $L - $R) / max(1, $n - 1);

// ---------- barras ----------
$maxAttr = max(1, ...array_map(static fn($r) => (int) $r['value'], $attrs ?: [['value' => 1]]));
$bw = 190;

$ev = [
    'usuario.alterado' => ['info', 'Alteração'], 'usuario.falha' => ['erro', 'Falha no AD'], 'usuario.alterar' => ['negado', 'Negado'],
    'login.falha' => ['erro', 'Login inválido'], 'login.bloqueado' => ['negado', 'Bloqueio'], 'acesso.negado' => ['negado', 'Acesso negado'],
    'destinatario.criado' => ['info', 'Destinatário +'], 'destinatario.alterado' => ['info', 'Destinatário ~'], 'destinatario.removido' => ['info', 'Destinatário −'],
];
$problems = !$adOnline || !$chain['ok'];
$mailLog = env('MAIL_DRIVER', 'log') !== 'smtp';
?>
<div class="dash-head">
  <div>
    <div class="crumb"><a href="<?= e(url('/')) ?>">Início</a> / Visão geral</div>
    <h1>Visão geral do diretório</h1>
  </div>
  <div class="toolbar">
    <span class="stamp">Atualizado às <?= e(date('H:i')) ?></span>
    <nav class="seg" aria-label="Período">
      <?php foreach (D::PERIODS as $k => $label): ?><a href="?<?= e(http_build_query(['p' => $k, 'f' => $f])) ?>" class="<?= (string) $k === $p ? 'on' : '' ?>"><?= e($label) ?></a><?php endforeach; ?>
    </nav>
    <a class="btn" href="<?= e(url('/auditoria/exportar')) ?>">Exportar auditoria (CSV)</a>
  </div>
</div>

<?php foreach (\App\Core\Session::pullFlash() as [$t, $m]): ?><div class="flash flash-<?= e($t) ?>" role="status"><?= e($m) ?></div><?php endforeach; ?>
<?php if (!$adOnline): ?><div class="banner" role="alert">✕ Não foi possível conectar ao Active Directory. Alterações estão indisponíveis até a conexão voltar.</div><?php endif; ?>
<?php if (!$chain['ok']): ?><div class="banner" role="alert">✕ A trilha de auditoria foi adulterada a partir do registro #<?= (int) $chain['broken_id'] ?>. Acione a segurança da informação.</div><?php endif; ?>

<section class="card scorecard" aria-label="Indicadores do período">
  <div class="metric"><div class="m-label">Alterações realizadas</div><?= $sparkSvg($spark['changes']) ?><div class="m-val"><?= $now['changes'] ?></div>
    <div class="m-foot"><?= $delta($now['changes'], $prev['changes'], false) ?></div></div>
  <div class="metric"><div class="m-label">Contas alteradas</div><?= $sparkSvg($spark['accounts']) ?><div class="m-val"><?= $now['accounts'] ?></div>
    <div class="m-foot"><?= $delta($now['accounts'], $prev['accounts'], false) ?></div></div>
  <div class="metric"><div class="m-label">Falhas de gravação no AD</div><?= $sparkSvg($spark['fails'], true) ?><div class="m-val"><?= $now['fails'] ?></div>
    <div class="m-foot"><?= $delta($now['fails'], $prev['fails'], true) ?></div></div>
  <div class="metric"><div class="m-label">Acessos suspeitos</div><?= $sparkSvg($spark['suspicious'], true) ?><div class="m-val"><?= $now['suspicious'] ?></div>
    <div class="m-foot"><?= $delta($now['suspicious'], $prev['suspicious'], true) ?></div></div>
  <div class="metric"><div class="m-label">Avisos por e-mail enviados</div><?= $sparkSvg($spark['mails']) ?><div class="m-val"><?= $now['mails'] ?></div>
    <div class="m-foot"><?= $queue ? '<span class="delta up-bad">' . $queue . ' pendente(s)</span>' : '<span>fila vazia</span>' ?></div></div>
</section>

<div class="row-a">
  <section class="card">
    <div class="card-h"><h2>Alterações e eventos de segurança</h2><span class="muted"><?= $days === 1 ? 'por hora, hoje' : 'por dia, ' . e(D::PERIODS[$p]) ?></span></div>
    <svg class="chart" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Gráfico de linhas: alterações e eventos de segurança no período. Os valores estão na tabela abaixo.">
      <?php for ($t = 0; $t <= $yMax; $t += $step): ?>
        <line class="<?= $t === 0 ? 'axis-l' : 'grid-l' ?>" x1="<?= $L ?>" x2="<?= $W - $R ?>" y1="<?= round($py($t), 1) ?>" y2="<?= round($py($t), 1) ?>"/>
        <text x="<?= $L - 8 ?>" y="<?= round($py($t) + 4, 1) ?>" text-anchor="end"><?= $t ?></text>
      <?php endfor; ?>
      <path class="area" d="<?= $path($series['changes']) ?> L<?= round($px($n - 1), 1) ?> <?= round($py(0), 1) ?> L<?= round($px(0), 1) ?> <?= round($py(0), 1) ?> Z"/>
      <path class="ln1" d="<?= $path($series['changes']) ?>"/>
      <path class="ln2" d="<?= $path($series['security']) ?>"/>
      <?php foreach ($series['labels'] as $i => $lab): if ($i % $every === 0 || $i === $n - 1 && $every === 1): ?>
        <text x="<?= round($px($i), 1) ?>" y="<?= $H - 8 ?>" text-anchor="middle"><?= e($lab) ?></text>
      <?php endif; endforeach; ?>
      <?php foreach ($series['labels'] as $i => $lab): ?>
        <g class="pt">
          <line class="guide" x1="<?= round($px($i), 1) ?>" x2="<?= round($px($i), 1) ?>" y1="<?= $T ?>" y2="<?= $H - $B ?>"/>
          <circle class="dot dot1" cx="<?= round($px($i), 1) ?>" cy="<?= round($py($series['changes'][$i]), 1) ?>" r="4"/>
          <circle class="dot dot2" cx="<?= round($px($i), 1) ?>" cy="<?= round($py($series['security'][$i]), 1) ?>" r="4"/>
          <rect class="hit" x="<?= round($px($i) - $hitW / 2, 1) ?>" y="<?= $T ?>" width="<?= round($hitW, 1) ?>" height="<?= $H - $T - $B ?>" data-tip="<?= e($series['tips'][$i] . ' · Alterações: ' . $series['changes'][$i] . ' · Segurança: ' . $series['security'][$i]) ?>"/>
        </g>
      <?php endforeach; ?>
    </svg>
    <div class="legend"><span><i></i>Alterações (<?= array_sum($series['changes']) ?>)</span><span><i class="l2"></i>Eventos de segurança (<?= array_sum($series['security']) ?>)</span></div>
    <details class="table-view"><summary class="muted small">Ver como tabela</summary>
      <div class="table-wrap"><table><thead><tr><th><?= $days === 1 ? 'Hora' : 'Dia' ?></th><th class="num">Alterações</th><th class="num">Eventos de segurança</th></tr></thead><tbody>
      <?php foreach (array_reverse(array_keys($series['labels'])) as $i): ?><tr><td><?= e($series['tips'][$i]) ?></td><td class="num"><?= $series['changes'][$i] ?></td><td class="num"><?= $series['security'][$i] ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </details>
  </section>

  <section class="card">
    <div class="card-h"><h2>Estado do ambiente</h2></div>
    <ul class="health">
      <li><span class="dot-s <?= $adOnline ? 'ok' : 'bad' ?>" aria-hidden="true"><?= $adOnline ? '✓' : '✕' ?></span><div><div class="h-t">Active Directory</div><div class="h-d"><?= $adOnline ? 'Conta de serviço conectada' : 'Sem conexão' ?></div></div><div class="h-v"><?= number_format($ad['enabled'], 0, ',', '.') ?> ativos<br><span class="muted"><?= number_format($ad['disabled'], 0, ',', '.') ?> desativados</span></div></li>
      <li><span class="dot-s <?= $chain['ok'] ? 'ok' : 'bad' ?>" aria-hidden="true"><?= $chain['ok'] ? '✓' : '✕' ?></span><div><div class="h-t">Trilha de auditoria</div><div class="h-d"><?= $chain['ok'] ? 'Cadeia HMAC íntegra' : 'Adulterada no #' . (int) $chain['broken_id'] ?></div></div><div class="h-v"><?= number_format($chain['checked'], 0, ',', '.') ?><br><span class="muted">registros</span></div></li>
      <li><span class="dot-s <?= $queue ? 'warn' : 'ok' ?>" aria-hidden="true"><?= $queue ? '!' : '✓' ?></span><div><div class="h-t">Fila de e-mails</div><div class="h-d"><?= $queue ? 'Há avisos sem entregar' : 'Tudo entregue' ?></div></div><div class="h-v"><?= $queue ?><br><span class="muted">pendentes</span></div></li>
      <li><span class="dot-s <?= ($rec['visible'] + $rec['hidden']) ? 'ok' : 'bad' ?>" aria-hidden="true"><?= ($rec['visible'] + $rec['hidden']) ? '✓' : '✕' ?></span><div><div class="h-t">Destinatários dos avisos</div><div class="h-d"><?= ($rec['visible'] + $rec['hidden']) ? 'Cadastrados manualmente' : 'Nenhum ativo' ?></div></div><div class="h-v"><?= $rec['visible'] ?> Para<br><span class="muted"><?= $rec['hidden'] ?> CCO</span></div></li>
      <li><span class="dot-s <?= $mailLog ? 'warn' : 'ok' ?>" aria-hidden="true"><?= $mailLog ? '!' : '✓' ?></span><div><div class="h-t">Envio de e-mail</div><div class="h-d"><?= $mailLog ? 'Modo log: não sai da máquina' : 'SMTP configurado' ?></div></div><div class="h-v"><?= $mailLog ? 'LOG' : 'SMTP' ?></div></li>
    </ul>
  </section>
</div>

<div class="row-b">
  <section class="card">
    <div class="card-h"><h2>Atributos mais alterados</h2><span class="muted"><?= e(D::PERIODS[$p]) ?></span></div>
    <?php if (!$attrs): ?><p class="muted">Sem alterações no período.</p><?php else: $rows = array_slice($attrs, 0, 7); ?>
    <svg class="chart bars" viewBox="0 0 380 <?= count($rows) * 30 ?>" role="img" aria-label="Atributos mais alterados no período">
      <?php foreach ($rows as $i => $r): $y = $i * 30; $lab = AttributeCatalog::label($r['label']); ?>
        <text class="lab" x="0" y="<?= $y + 18 ?>"><?= e(mb_strlen($lab) > 17 ? mb_substr($lab, 0, 16) . '…' : $lab) ?></text>
        <rect class="trk" x="122" y="<?= $y + 7 ?>" width="<?= $bw ?>" height="12" rx="3"/>
        <rect class="bar" x="122" y="<?= $y + 7 ?>" width="<?= round($r['value'] / $maxAttr * $bw, 1) ?>" height="12" rx="3" data-tip="<?= e($lab . ': ' . $pl((int) $r['value'], 'alteração', 'alterações')) ?>"/>
        <text class="val" x="378" y="<?= $y + 18 ?>" text-anchor="end"><?= (int) $r['value'] ?></text>
      <?php endforeach; ?>
    </svg>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="card-h"><h2>Operadores</h2><span class="muted"><?= e(D::PERIODS[$p]) ?></span></div>
    <?php if (!$ops): ?><p class="muted">Sem alterações no período.</p><?php else: ?>
    <div class="table-wrap"><table class="ops-t"><thead><tr><th>Operador</th><th>Nível</th><th class="num">Alt.</th><th>Última</th></tr></thead><tbody>
      <?php foreach ($ops as $o): ?>
      <tr><td><b><?= e($o['name'] ?: $o['sam']) ?></b><br><span class="muted small mono"><?= e($o['sam']) ?></span></td>
        <td><span class="lvl-b <?= strtolower((string) $o['level']) ?>"><?= e($o['level'] ?: '—') ?></span></td>
        <td class="num"><b><?= (int) $o['n'] ?></b></td><td class="small muted"><?= e(fmt_dt($o['last'], 'd/m H:i')) ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="card-h"><h2>Alertas e pontos de atenção</h2><span class="muted"><?= $attention ? count($attention) : 'nenhum' ?></span></div>
    <?php if (!$attention): ?><div class="all-ok">✓ Nada exige atenção no período.</div><?php endif; ?>
    <ul class="alerts">
      <?php foreach ($attention as $a): ?>
        <li><span class="chip <?= $a['level'] === 'bad' ? 'erro' : ($a['level'] === 'warn' ? 'warn' : 'info') ?>"><?= $a['level'] === 'bad' ? 'Crítico' : ($a['level'] === 'warn' ? 'Alerta' : 'Info') ?></span>
          <a href="<?= e(url($a['href'])) ?>"><?= e($a['text']) ?></a></li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>

<section class="card">
  <div class="card-h"><h2>Atividade recente</h2><a class="small" href="<?= e(url('/auditoria')) ?>">Abrir auditoria completa →</a></div>
  <nav class="tabs" aria-label="Filtrar atividade"><?php foreach (D::FILTERS as $k => $label): ?><a href="?<?= e(http_build_query(['p' => $p, 'f' => $k])) ?>" class="<?= $k === $f ? 'on' : '' ?>"><?= e($label) ?></a><?php endforeach; ?></nav>
  <div class="table-wrap"><table class="act">
    <thead><tr><th>Data/hora</th><th>Evento</th><th>Operador</th><th>Alvo</th><th>Detalhe</th><th>Origem</th></tr></thead>
    <tbody>
    <?php foreach ($feed as $r): [$cls, $lab] = $ev[$r['action']] ?? ['info', $r['action']]; ?>
      <tr>
        <td class="mono"><?= e(fmt_dt($r['created_at'], 'd/m H:i:s')) ?></td>
        <td><span class="chip <?= $cls ?>"><?= e($lab) ?></span></td>
        <td><?= e($r['actor_name'] ?: $r['actor_sam']) ?><?= $r['actor_level'] ? ' <span class="lvl-b ' . strtolower($r['actor_level']) . '">' . e($r['actor_level']) . '</span>' : '' ?></td>
        <td><?= $r['target_sam'] ? '<a href="' . e(url('/usuarios/' . rawurlencode($r['target_sam']))) . '" class="mono">' . e($r['target_sam']) . '</a>' : '<span class="muted">—</span>' ?></td>
        <td class="detail">
          <?php if (!empty($r['attrs'])): foreach ($r['attrs'] as $a): ?><span class="tag-attr"><?= e($a) ?></span><?php endforeach; ?>
            <?php if ($r['reason']): ?><div class="why" title="<?= e($r['reason']) ?>"><?= e($r['reason']) ?><?= $r['ticket'] ? ' · ' . e($r['ticket']) : '' ?></div><?php endif; ?>
          <?php else: ?><span class="muted"><?= e($r['detail'] ?: (string) ($r['new_value'] ?? $r['old_value'] ?? '—')) ?></span><?php endif; ?>
        </td>
        <td class="mono muted"><?= e($r['ip']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$feed): ?><tr><td colspan="6" class="muted">Nenhuma ocorrência para esse filtro.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
