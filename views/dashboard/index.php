<?php
use App\Controllers\DashboardController as D;
use App\Directory\AttributeCatalog;
use App\Services\Treemap;

$pl = static fn(int $n, string $one, string $many): string => $n . ' ' . ($n === 1 ? $one : $many);
$phrase = ['1' => 'Hoje', '7' => 'Nos últimos 7 dias', '30' => 'Nos últimos 30 dias'][$p];
$prevPhrase = ['1' => 'ontem', '7' => 'nos 7 dias anteriores', '30' => 'nos 30 dias anteriores'][$p];
$dow = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
$mon = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
$mon3 = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
$today = strtotime('today');
$delta = static function (int $a, int $b) use ($prevPhrase): string {
    $d = $a - $b;
    return $d === 0 ? "= igual a {$prevPhrase} ({$b})" : ($d > 0 ? "▲ {$d} a mais que {$prevPhrase} ({$b})" : '▼ ' . abs($d) . " a menos que {$prevPhrase} ({$b})");
};

// ---------- calendário ----------
$cellP = 16; $cell = 13; $lx = 26; $ty = 14;
$calFrom = strtotime($cal['__from']); unset($cal['__from']);
$maxCal = max(1, ...array_values($cal ?: [0]));
$lvl = static fn(int $n, int $max): string => $n === 0 ? 'h0' : 'h' . min(4, max(1, (int) ceil($n / $max * 4)));
$calTotal = array_sum($cal);

// ---------- treemap ----------
$TW = 440; $TH = 250;
$tiles = Treemap::layout(array_map(static fn($r) => ['label' => AttributeCatalog::label($r['label']), 'value' => (int) $r['value']], $attrs), 0, 0, $TW, $TH);
$maxTile = max(1, ...array_column($tiles ?: [['value' => 1]], 'value'));

// ---------- operadores ----------
$opsTotal = max(1, array_sum(array_column($ops, 'n')));
$shown = array_slice($ops, 0, 4);
if (count($ops) > 4) {
    $shown[] = ['sam' => '', 'name' => 'Outros', 'n' => array_sum(array_column(array_slice($ops, 4), 'n'))];
}

$titles = [
    'usuario.alterado' => 'alterou', 'usuario.falha' => 'não conseguiu gravar', 'usuario.alterar' => 'teve a alteração negada em',
    'destinatario.criado' => 'adicionou o destinatário', 'destinatario.alterado' => 'alterou o destinatário', 'destinatario.removido' => 'removeu o destinatário',
];
$dayLabel = static function (string $dt) use ($dow, $today): string {
    $d = strtotime(substr($dt, 0, 10));
    $diff = (int) round(($today - $d) / 86400);
    return $diff === 0 ? 'Hoje' : ($diff === 1 ? 'Ontem' : date('d/m', $d) . ' · ' . $dow[(int) date('w', $d)]);
};
?>
<section class="hero">
  <div class="hero-top">
    <div class="hero-date"><?= e(ucfirst($dow[(int) date('w')]) . ', ' . date('j') . ' de ' . $mon[(int) date('n') - 1] . ' de ' . date('Y')) ?></div>
    <nav class="seg" aria-label="Período">
      <?php foreach (D::PERIODS as $k => $label): ?><a href="?<?= e(http_build_query(['p' => $k, 'f' => $f])) ?>" class="<?= (string) $k === $p ? 'on' : '' ?>"><?= e($label) ?></a><?php endforeach; ?>
    </nav>
  </div>
  <h2>
    <?php if ($now['changes'] === 0): ?>
      <?= e($phrase) ?>, <span class="n">ninguém</span> alterou nenhuma conta.
    <?php else: ?>
      <?= e($phrase) ?>, o time N2 fez <span class="n"><?= e($pl($now['changes'], 'alteração', 'alterações')) ?></span> em <span class="n"><?= e($pl($now['accounts'], 'conta', 'contas')) ?></span>.
    <?php endif; ?>
    <?php if ($now['fails'] === 0): ?>O AD <span class="n ok">não recusou</span> nenhuma gravação<?php else: ?>O AD <span class="n bad">recusou <?= e($pl($now['fails'], 'gravação', 'gravações')) ?></span><?php endif; ?>
    e houve <span class="n<?= $now['suspicious'] ? ' bad' : ' ok' ?>"><?= e($pl($now['suspicious'], 'tentativa suspeita', 'tentativas suspeitas')) ?></span> de acesso.
  </h2>
  <div class="hero-sub">
    <span class="delta">Alterações <?= e($delta($now['changes'], $prev['changes'])) ?></span>
    <span class="chip <?= $adOnline ? 'ok' : 'erro' ?>"><?= $adOnline ? '✓ AD conectado' : '✕ AD fora do ar' ?> · <?= number_format($ad['enabled'], 0, ',', '.') ?> ativos</span>
    <span class="chip <?= $chain['ok'] ? 'ok' : 'erro' ?>"><?= $chain['ok'] ? '✓ Auditoria íntegra · ' . number_format($chain['checked'], 0, ',', '.') . ' registros' : '✕ Auditoria ADULTERADA no #' . (int) $chain['broken_id'] ?></span>
    <span class="chip info">✉ <?= $now['mails'] ?> aviso(s) enviado(s) · <?= $rec['visible'] ?> visível(is) + <?= $rec['hidden'] ?> oculto(s)</span>
  </div>
</section>

<div class="dash">
  <div class="stack">
    <section class="card">
      <div class="card-h"><h2>Seis meses de alterações</h2><span class="muted"><?= $pl($calTotal, 'alteração', 'alterações') ?> · cada quadrado é um dia</span></div>
      <svg class="chart cal" viewBox="0 0 <?= $lx + D::CAL_WEEKS * $cellP ?> <?= $ty + 7 * $cellP ?>" role="img" aria-label="Calendário de alterações por dia nas últimas <?= D::CAL_WEEKS ?> semanas, <?= $calTotal ?> no total. O detalhe está no livro de ocorrências abaixo e na Auditoria.">
        <?php foreach ([1 => 'seg', 3 => 'qua', 5 => 'sex'] as $r => $lab): ?><text x="<?= $lx - 6 ?>" y="<?= $ty + $r * $cellP + 10 ?>" text-anchor="end"><?= $lab ?></text><?php endforeach; ?>
        <?php $lastMonth = -1;
        for ($w = 0; $w < D::CAL_WEEKS; $w++):
            $wk = strtotime("+{$w} week", $calFrom);
            $m = (int) date('n', $wk);
            if ($m !== $lastMonth): $lastMonth = $m; ?><text x="<?= $lx + $w * $cellP ?>" y="9"><?= $mon3[$m - 1] ?></text><?php endif;
            for ($d = 0; $d < 7; $d++):
                $ts = strtotime("+{$d} day", $wk);
                if ($ts > $today) { continue; }
                $key = date('Y-m-d', $ts); $n = $cal[$key] ?? 0; ?>
          <rect class="<?= $lvl($n, $maxCal) ?>" x="<?= $lx + $w * $cellP ?>" y="<?= $ty + $d * $cellP ?>" width="<?= $cell ?>" height="<?= $cell ?>" rx="3" data-tip="<?= e(date('d/m/Y', $ts) . ' · ' . $dow[$d] . ' · ' . $pl($n, 'alteração', 'alterações')) ?>"/>
        <?php endfor; endfor; ?>
      </svg>
      <div class="legend"><span>menos</span><span><i class="i-heat h-0"></i><i class="i-heat h-a"></i><i class="i-heat h-b"></i><i class="i-heat h-c"></i><i class="i-heat h-d"></i></span><span>mais</span></div>
    </section>

    <section class="card">
      <div class="card-h"><h2>Livro de ocorrências</h2>
        <nav class="chips" aria-label="Filtrar"><?php foreach (D::FILTERS as $k => $label): ?><a href="?<?= e(http_build_query(['p' => $p, 'f' => $k])) ?>" class="<?= $k === $f ? 'on' : '' ?>"><?= e($label) ?></a><?php endforeach; ?></nav>
      </div>
      <div class="ledger">
      <?php $lastDay = ''; foreach ($feed as $r):
          $dl = $dayLabel($r['created_at']);
          if ($dl !== $lastDay): $lastDay = $dl; ?><div class="day-sep"><?= e($dl) ?></div><?php endif;
          $who = '<b>' . e($r['actor_name'] ?: $r['actor_sam']) . '</b>';
          $target = $r['target_sam'] ? ' <a href="' . e(url('/usuarios/' . rawurlencode($r['target_sam']))) . '">' . e($r['target_sam']) . '</a>' : '';
          $what = match ($r['action']) {
              'login.falha' => 'Login inválido para <b>' . e($r['actor_sam']) . '</b> · <span class="mono">' . e($r['ip']) . '</span>',
              'login.bloqueado' => '<b>' . e($r['actor_sam']) . '</b> bloqueado por excesso de tentativas · <span class="mono">' . e($r['ip']) . '</span>',
              'acesso.negado' => $who . ' autenticou, mas não está nos grupos N2/N3',
              default => $who . ' ' . e($titles[$r['action']] ?? $r['action']) . $target . (str_starts_with($r['action'], 'destinatario') ? ' <span class="muted">' . e((string) ($r['new_value'] ?? $r['old_value'])) . '</span>' : ''),
          }; ?>
        <div class="entry">
          <time><?= e(date('H:i', strtotime($r['created_at']))) ?></time>
          <div>
            <div class="what"><?= $what ?></div>
            <?php if (!empty($r['attrs'])): ?><div class="tags"><?php foreach ($r['attrs'] as $a): ?><span class="tag-attr"><?= e($a) ?></span><?php endforeach; ?></div><?php endif; ?>
            <?php if ($r['reason'] && $r['action'] === 'usuario.alterado'): ?><div class="why">“<?= e($r['reason']) ?>”<?= $r['ticket'] ? ' · ' . e($r['ticket']) : '' ?></div><?php endif; ?>
          </div>
          <?php if ($r['result'] !== 'ok'): ?><span class="chip <?= e($r['result']) ?>"><?= $r['result'] === 'erro' ? '✕ erro' : '⊘ negado' ?></span><?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if (!$feed): ?><p class="muted">Nada por aqui.</p><?php endif; ?>
      </div>
      <a class="more" href="<?= e(url('/auditoria')) ?>">Abrir a Auditoria completa →</a>
    </section>
  </div>

  <div class="stack">
    <section class="card">
      <div class="card-h"><h2>Atenção</h2><span class="muted"><?= $attention ? count($attention) . ' ponto(s)' : 'tudo em ordem' ?></span></div>
      <?php if (!$attention): ?><div class="attn-ok">✓ Nada exige atenção no período.</div><?php endif; ?>
      <ul class="attn">
        <?php foreach ($attention as $a): ?>
        <li class="<?= e($a['level']) ?>"><span class="ic" aria-hidden="true"><?= $a['level'] === 'info' ? 'i' : '!' ?></span><a href="<?= e(url($a['href'])) ?>"><?= e($a['text']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </section>

    <section class="card">
      <div class="card-h"><h2>O que mais mudamos</h2><span class="muted"><?= e(D::PERIODS[$p]) ?> · área = nº de alterações</span></div>
      <?php if (!$tiles): ?><p class="muted">Sem alterações no período.</p><?php else: ?>
      <svg class="chart tm" viewBox="0 0 <?= $TW ?> <?= $TH ?>" role="img" aria-label="Treemap dos atributos mais alterados. Os valores estão na tabela abaixo.">
        <?php foreach ($tiles as $t):
            $ratio = $t['value'] / $maxTile; $cls = $ratio >= .75 ? 't4' : ($ratio >= .5 ? 't3' : ($ratio >= .25 ? 't2' : 't1'));
            $tx = $cls === 't4' ? 'tw' : 'tx'; ?>
          <rect class="<?= $cls ?>" x="<?= round($t['x'], 1) ?>" y="<?= round($t['y'], 1) ?>" width="<?= round($t['w'], 1) ?>" height="<?= round($t['h'], 1) ?>" rx="6" data-tip="<?= e($t['label'] . ': ' . $pl($t['value'], 'alteração', 'alterações')) ?>"/>
          <?php if ($t['w'] >= 64 && $t['h'] >= 36): $max = (int) floor(($t['w'] - 14) / 6.4); ?>
            <text class="<?= $tx ?>" x="<?= round($t['x'] + 10, 1) ?>" y="<?= round($t['y'] + 20, 1) ?>"><?= e(mb_strlen($t['label']) > $max ? mb_substr($t['label'], 0, $max - 1) . '…' : $t['label']) ?></text>
            <?php if ($t['h'] >= 58): ?><text class="v <?= $tx ?>" x="<?= round($t['x'] + 10, 1) ?>" y="<?= round($t['y'] + 44, 1) ?>"><?= (int) $t['value'] ?></text><?php endif; ?>
          <?php endif; ?>
        <?php endforeach; ?>
      </svg>
      <details class="table-view"><summary class="muted small">Ver como tabela</summary>
        <div class="table-wrap"><table><thead><tr><th>Atributo</th><th class="num">Alterações</th></tr></thead><tbody>
        <?php foreach ($attrs as $r): ?><tr><td><?= e(AttributeCatalog::label($r['label'])) ?></td><td class="num"><?= (int) $r['value'] ?></td></tr><?php endforeach; ?>
        </tbody></table></div></details>
      <?php endif; ?>
    </section>

    <section class="card">
      <div class="card-h"><h2>Quem alterou</h2><span class="muted"><?= e(D::PERIODS[$p]) ?> · grupo N2</span></div>
      <?php if (!$ops): ?><p class="muted">Sem alterações no período.</p><?php else: ?>
      <div class="share"><svg viewBox="0 0 100 18" preserveAspectRatio="none" role="img" aria-label="Participação de cada operador nas alterações">
        <?php $x = 0; foreach ($shown as $i => $o): $w = $o['n'] / $opsTotal * 100; ?>
          <rect class="s<?= $o['sam'] === '' ? 5 : $i + 1 ?>" x="<?= round($x, 2) ?>" y="0" width="<?= round(max(0, $w - 0.8), 2) ?>" height="18" data-tip="<?= e($o['name'] . ': ' . $pl((int) $o['n'], 'alteração', 'alterações')) ?>"/>
        <?php $x += $w; endforeach; ?>
      </svg></div>
      <ul class="share-l">
        <?php foreach ($shown as $i => $o): ?>
        <li><span class="sw sw-<?= $o['sam'] === '' ? 5 : $i + 1 ?>"></span><span class="grow"><?= e($o['name'] ?: $o['sam']) ?></span><b><?= (int) $o['n'] ?></b><span class="muted small"><?= round($o['n'] / $opsTotal * 100) ?>%</span></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
  </div>
</div>
