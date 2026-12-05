<?php
use App\Directory\AttributeCatalog;

$initials = static fn(string $n): string => mb_strtoupper(mb_substr($n, 0, 1) . mb_substr((string) strrchr(' ' . $n, ' '), 1, 1));

// ---------- gráfico de colunas empilhadas (14 dias) ----------
$W = 640; $H = 300; $L = 30; $B = 26; $T = 8; $R = 4;
$maxTotal = max(4, ...array_map(static fn($d) => $d['changes'] + $d['errors'] + $d['denied'], $daily));
$step = $maxTotal <= 8 ? 2 : (int) ceil($maxTotal / 4 / 5) * 5;
$yMax = (int) ceil($maxTotal / $step) * $step;
$plotH = $H - $B - $T;
$band = ($W - $L - $R) / count($daily);
$bw = min(28, $band - 10);
$y = static fn(float $v): float => $T + $plotH - ($v / $yMax) * $plotH;
$series = [['changes', 'bar-1', 'Alterações'], ['errors', 'bar-2', 'Falhas no AD'], ['denied', 'bar-3', 'Acessos negados']];

// ---------- mapa de calor ----------
$maxHeat = max(1, ...array_map('max', $heat));
$lvl = static fn(int $n): string => $n === 0 ? 'h0' : 'h' . min(4, max(1, (int) ceil($n / $maxHeat * 4)));
$dows = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
$order = [1, 2, 3, 4, 5, 6, 0];

$maxAttr = max(1, ...array_map(static fn($r) => (int) $r['n'], $topAttrs ?: [['n' => 1]]));
$titles = [
    'usuario.alterado' => 'alterou', 'usuario.falha' => 'falhou ao gravar', 'usuario.alterar' => 'teve alteração negada em', 'login.ok' => 'entrou', 'login.falha' => 'errou a senha',
    'login.bloqueado' => 'foi bloqueado no login', 'acesso.negado' => 'teve acesso negado', 'destinatario.criado' => 'adicionou destinatário', 'destinatario.alterado' => 'alterou destinatário',
    'destinatario.removido' => 'removeu destinatário', 'email.teste' => 'enviou e-mail de teste', 'auditoria.exportada' => 'exportou a auditoria',
];
$glyph = static fn(array $r): string => match (true) {
    $r['result'] === 'erro' => '!', $r['result'] === 'negado' => '⊘', $r['action'] === 'usuario.alterado' => '✎', str_starts_with($r['action'], 'destinatario') => '✉', default => '●',
};
?>
<section class="card status-strip" aria-label="Estado do sistema">
  <span class="chip <?= $adOnline ? 'ok' : 'erro' ?>"><?= $adOnline ? '✓ AD conectado' : '✕ AD fora do ar' ?></span>
  <span class="chip <?= $chain['ok'] ? 'ok' : 'erro' ?>"><?= $chain['ok'] ? '✓ Trilha de auditoria íntegra (' . number_format($chain['checked'], 0, ',', '.') . ' registros)' : '✕ Trilha ADULTERADA no registro #' . (int) $chain['broken_id'] ?></span>
  <span class="chip <?= $kpi['mail_pending'] ? 'warn' : 'ok' ?>"><?= $kpi['mail_pending'] ? '! ' . $kpi['mail_pending'] . ' e-mail(s) na fila' : '✓ Fila de e-mails vazia' ?></span>
  <span class="chip info">E-mail: <?= e(env('MAIL_DRIVER', 'log') === 'smtp' ? 'SMTP' : 'modo log') ?></span>
  <?php if (!$kpi['rec_visible'] && !$kpi['rec_hidden']): ?><span class="chip erro">✕ Nenhum destinatário cadastrado</span><?php endif; ?>
</section>

<div class="grid g-kpi">
  <div class="card kpi"><i class="k-bar"></i><div class="k-label">Alterações hoje</div><div class="k-val"><?= $kpi['today'] ?></div><div class="k-sub"><?= $kpi['week'] ?> nos últimos 7 dias</div></div>
  <div class="card kpi good"><i class="k-bar"></i><div class="k-label">Usuários no AD</div><div class="k-val"><?= number_format($ad['total'], 0, ',', '.') ?></div><div class="k-sub"><?= number_format($ad['enabled'], 0, ',', '.') ?> ativos · <?= number_format($ad['disabled'], 0, ',', '.') ?> desativados</div></div>
  <div class="card kpi <?= $kpi['fails24'] ? 'warn' : 'good' ?>"><i class="k-bar"></i><div class="k-label">Falhas e negações (24 h)</div><div class="k-val"><?= $kpi['fails24'] ?></div><div class="k-sub">erros no AD, logins inválidos, acessos negados</div></div>
  <div class="card kpi"><i class="k-bar"></i><div class="k-label">E-mails de aviso (24 h)</div><div class="k-val"><?= $kpi['mail_sent24'] ?></div><div class="k-sub"><?= $kpi['mail_pending'] ?> pendente(s)</div></div>
  <div class="card kpi"><i class="k-bar"></i><div class="k-label">Destinatários ativos</div><div class="k-val"><?= $kpi['rec_visible'] + $kpi['rec_hidden'] ?></div><div class="k-sub"><?= $kpi['rec_visible'] ?> visíveis · <?= $kpi['rec_hidden'] ?> ocultos (CCO)</div></div>
</div>

<div class="grid g-main">
  <section class="card">
    <div class="card-h"><h2>Atividade nos últimos 14 dias</h2><span class="muted">por tipo de evento</span></div>
    <svg class="chart" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Gráfico de colunas: alterações, falhas e acessos negados por dia nos últimos 14 dias. Os valores também estão na tabela abaixo.">
      <?php for ($t = 0; $t <= $yMax; $t += $step): ?>
        <line class="grid-l" x1="<?= $L ?>" x2="<?= $W - $R ?>" y1="<?= round($y($t), 1) ?>" y2="<?= round($y($t), 1) ?>"/>
        <text x="<?= $L - 6 ?>" y="<?= round($y($t) + 4, 1) ?>" text-anchor="end"><?= $t ?></text>
      <?php endfor; ?>
      <?php foreach ($daily as $i => $d):
          $x = $L + $i * $band + ($band - $bw) / 2;
          $acc = 0;
          foreach ($series as [$key, $cls, $name]):
              $v = $d[$key];
              if ($v <= 0) { continue; }
              $y1 = $y($acc + $v); $h = $y($acc) - $y1 - 2; $acc += $v; ?>
        <rect class="<?= $cls ?>" x="<?= round($x, 1) ?>" y="<?= round($y1, 1) ?>" width="<?= round($bw, 1) ?>" height="<?= round(max(2, $h), 1) ?>" rx="3" data-tip="<?= e($d['label'] . ' · ' . $name . ': ' . $v) ?>" tabindex="0"/>
      <?php endforeach; ?>
        <text x="<?= round($x + $bw / 2, 1) ?>" y="<?= $H - 8 ?>" text-anchor="middle"><?= e($d['label']) ?></text>
      <?php endforeach; ?>
    </svg>
    <div class="legend">
      <?php foreach ($series as [$key, $cls, $name]): ?><span><i class="i-<?= (int) substr($cls, -1) ?>"></i><?= e($name) ?> (<?= array_sum(array_column($daily, $key)) ?>)</span><?php endforeach; ?>
    </div>
    <details class="table-view"><summary class="muted small">Ver como tabela</summary>
      <div class="table-wrap"><table><thead><tr><th>Dia</th><th class="num">Alterações</th><th class="num">Falhas no AD</th><th class="num">Acessos negados</th></tr></thead><tbody>
      <?php foreach (array_reverse($daily) as $d): ?><tr><td><?= e($d['label']) ?></td><td class="num"><?= $d['changes'] ?></td><td class="num"><?= $d['errors'] ?></td><td class="num"><?= $d['denied'] ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </details>
  </section>

  <section class="card">
    <div class="card-h"><h2>Atividade recente</h2><a href="<?= e(url('/auditoria')) ?>" class="small">ver tudo →</a></div>
    <ol class="timeline">
      <?php foreach ($feed as $r): ?>
      <li class="tl-<?= e($r['result']) ?>">
        <span class="tl-dot" aria-hidden="true"><?= $glyph($r) ?></span>
        <div>
          <div class="tl-t"><?= e($r['actor_name'] ?: $r['actor_sam']) ?> <span class="muted"><?= e($titles[$r['action']] ?? $r['action']) ?></span><?= $r['target_sam'] ? ' ' . e($r['target_sam']) : '' ?></div>
          <div class="tl-m"><?= e(fmt_dt($r['created_at'], 'd/m H:i')) ?><?= !empty($r['attrs']) ? ' · ' . e($r['attrs']) : '' ?><?= $r['result'] !== 'ok' ? ' · ' . e($r['result'] === 'erro' ? 'erro' : 'negado') : '' ?></div>
        </div>
      </li>
      <?php endforeach; ?>
    </ol>
  </section>
</div>

<div class="grid g-sub">
  <section class="card">
    <div class="card-h"><h2>Quando alteramos</h2><span class="muted">30 dias · dia × hora</span></div>
    <svg class="chart heat" viewBox="0 0 400 168" role="img" aria-label="Mapa de calor das alterações por dia da semana e hora">
      <?php foreach ($order as $ri => $dw): ?>
        <text x="26" y="<?= 14 + $ri * 20 ?>" text-anchor="end"><?= $dows[$dw] ?></text>
        <?php for ($h = 0; $h < 24; $h++): $n = $heat[$dw][$h]; ?>
          <rect class="<?= $lvl($n) ?>" x="<?= 32 + $h * 15.2 ?>" y="<?= 2 + $ri * 20 ?>" width="13.2" height="17" rx="3" data-tip="<?= e($dows[$dw] . ' ' . sprintf('%02d', $h) . 'h · ' . $n . ' alteraç' . ($n === 1 ? 'ão' : 'ões')) ?>"/>
        <?php endfor; ?>
      <?php endforeach; ?>
      <?php for ($h = 0; $h < 24; $h += 3): ?><text x="<?= 32 + $h * 15.2 + 6 ?>" y="162" text-anchor="middle"><?= sprintf('%02d', $h) ?>h</text><?php endfor; ?>
    </svg>
    <div class="legend"><span>menos</span><span><i class="i-heat h-a"></i><i class="i-heat h-b"></i><i class="i-heat h-c"></i><i class="i-heat h-d"></i></span><span>mais</span></div>
  </section>

  <section class="card">
    <div class="card-h"><h2>Atributos mais alterados</h2><span class="muted">30 dias</span></div>
    <?php if (!$topAttrs): ?><p class="muted">Ainda não há alterações.</p><?php endif; ?>
    <?php foreach ($topAttrs as $r): ?>
      <div class="hbar"><span><?= e(AttributeCatalog::label($r['attribute'])) ?></span><progress max="<?= $maxAttr ?>" value="<?= (int) $r['n'] ?>" aria-label="<?= e(AttributeCatalog::label($r['attribute'])) ?>"></progress><b><?= (int) $r['n'] ?></b></div>
    <?php endforeach; ?>
  </section>

  <section class="card">
    <div class="card-h"><h2>Quem mais altera</h2><span class="muted">30 dias · grupo N2</span></div>
    <ul class="ops">
      <?php foreach ($ops as $o): ?>
      <li><span class="avatar" aria-hidden="true"><?= e($initials($o['actor_name'] ?: $o['actor_sam'])) ?></span>
        <span class="grow"><b><?= e($o['actor_name'] ?: $o['actor_sam']) ?></b><span class="muted small"><?= e($o['actor_sam']) ?></span></span>
        <b><?= (int) $o['n'] ?></b></li>
      <?php endforeach; ?>
      <?php if (!$ops): ?><li class="muted">Sem dados ainda.</li><?php endif; ?>
    </ul>
  </section>
</div>
