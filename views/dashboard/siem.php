<?php
use App\Controllers\DashboardController as D;
use App\Directory\AttributeCatalog;

require __DIR__ . '/_helpers.php';
require __DIR__ . '/_models.php';

$labels = ['action' => 'evento', 'result' => 'resultado', 'actor_sam' => 'operador', 'target_sam' => 'alvo', 'ip' => 'origem'];
$tot = array_map(static fn($i) => $hist['ok'][$i] + $hist['erro'][$i] + $hist['negado'][$i], array_keys($hist['labels']));
$mx = max(1, ...$tot); $n = count($tot);
$W = 1000; $H = 150; $L = 30; $B = 18; $bw = ($W - $L) / $n;
$sum = ['ok' => array_sum($hist['ok']), 'erro' => array_sum($hist['erro']), 'negado' => array_sum($hist['negado'])];
?>
<div class="sx">
  <form class="sx-q" method="get" action="" role="search">
    <input type="hidden" name="modelo" value="siem"><input type="hidden" name="p" value="<?= e($p) ?>">
    <span class="idx">index=alterarad</span>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="filtrar por operador, alvo, evento, resultado, origem (ex.: login.falha, rafael.lima, 10.30.1.146)" aria-label="Buscar eventos" autocomplete="off">
    <button class="btn btn-primary" type="submit">Buscar</button>
    <?php if ($q !== ''): ?><a class="btn" href="?<?= e(http_build_query(['modelo' => 'siem', 'p' => $p])) ?>">Limpar</a><?php endif; ?>
    <nav class="sx-rng" aria-label="Período"><?php foreach (D::PERIODS as $k => $label): ?><a href="?<?= e(http_build_query(['modelo' => 'siem', 'p' => $k, 'q' => $q])) ?>" class="<?= (string) $k === $p ? 'on' : '' ?>"><?= e((string) $k === '1' ? 'Hoje' : 'Últimos ' . $label) ?></a><?php endforeach; ?></nav>
  </form>

  <div class="sx-sum"><b><?= number_format($ev['total'], 0, ',', '.') ?></b> eventos <?= $q !== '' ? 'para <code>' . e($q) . '</code> ' : '' ?>· <?= e(D::PERIODS[$p]) ?>
    <span class="ch ok">● <?= $sum['ok'] ?> ok</span><span class="ch bad">● <?= $sum['erro'] ?> erro</span><span class="ch warn">● <?= $sum['negado'] ?> negado</span>
    <?php if (!$adOnline || !$chain['ok']): ?><span class="ch bad">⚠ <?= !$adOnline ? 'AD sem conexão' : 'auditoria adulterada' ?></span><?php endif; ?></div>

  <section class="sx-h" aria-label="Linha do tempo de eventos">
    <svg viewBox="0 -8 <?= $W ?> <?= $H + 8 ?>" role="img" aria-label="Histograma de eventos por <?= $days === 1 ? 'hora' : 'dia' ?>, empilhado por resultado">
      <?php foreach ([0, .5, 1] as $g): $y = round(($H - $B) * (1 - $g), 1); ?><line class="gl" x1="<?= $L ?>" x2="<?= $W ?>" y1="<?= $y ?>" y2="<?= $y ?>"/><text x="<?= $L - 5 ?>" y="<?= $y + 4 ?>" text-anchor="end"><?= (int) round($mx * $g) ?></text><?php endforeach; ?>
      <?php foreach ($tot as $i => $t): $x = round($L + $i * $bw + 1, 1); $w = round(max(2, $bw - 2), 1); $y = $H - $B;
        foreach (['ok', 'erro', 'negado'] as $k): $h = $hist[$k][$i] / $mx * ($H - $B - 4); if ($h <= 0) { continue; } $y -= $h; ?>
        <rect class="b <?= $k ?>" x="<?= $x ?>" y="<?= round($y, 1) ?>" width="<?= $w ?>" height="<?= round($h, 1) ?>" data-tip="<?= e($hist['tips'][$i] . ' · ' . $hist[$k][$i] . ' ' . $k . ' (total ' . $t . ')') ?>"/>
      <?php endforeach; endforeach; ?>
      <?php $step = (int) ceil($n / 12); foreach ($hist['labels'] as $i => $lab): if ($i % $step === 0): ?><text x="<?= round($L + $i * $bw + $bw / 2, 1) ?>" y="<?= $H - 3 ?>" text-anchor="middle"><?= e($lab) ?></text><?php endif; endforeach; ?>
    </svg>
  </section>

  <div class="sx-body">
    <aside class="sx-f" aria-label="Campos">
      <h2>CAMPOS</h2>
      <?php foreach ($facets as $f => $vals): ?>
        <details open><summary><?= e($labels[$f]) ?> <em><?= count($vals) ?></em></summary>
          <?php $fm = max(1, ...array_column($vals ?: [['c' => 0]], 'c')); foreach ($vals as $v): ?>
            <a href="?<?= e(http_build_query(['modelo' => 'siem', 'p' => $p, 'q' => $v['v']])) ?>" class="fv"><span><?= e($trunc($v['v'], 22)) ?></span><b><?= $v['c'] ?></b>
              <svg viewBox="0 0 100 3" preserveAspectRatio="none" aria-hidden="true"><rect class="t" width="100" height="3"/><rect class="f" width="<?= round($v['c'] / $fm * 100) ?>" height="3"/></svg></a>
          <?php endforeach; if (!$vals): ?><span class="mu">—</span><?php endif; ?>
        </details>
      <?php endforeach; ?>
    </aside>

    <section class="sx-e" aria-label="Eventos">
      <div class="sx-eh"><b>Eventos</b><span class="mu">mostrando <?= count($ev['rows']) ?> de <?= number_format($ev['total'], 0, ',', '.') ?> · mais recentes primeiro · clique para ver os campos</span>
        <a class="small" href="<?= e(url('/auditoria')) ?>">Auditoria completa →</a></div>
      <?php foreach ($ev['rows'] as $r): $cls = $r['result'] === 'ok' ? 'ok' : ($r['result'] === 'erro' ? 'bad' : 'warn'); ?>
        <details class="ln">
          <summary><span class="sev <?= $cls ?>"></span><time class="ts"><?= e(fmt_dt($r['created_at'], 'd/m H:i:s')) ?></time>
            <code><span class="k">evento</span>=<span class="v"><?= e($r['action']) ?></span> <span class="k">resultado</span>=<span class="v <?= $cls ?>"><?= e($r['result']) ?></span> <span class="k">operador</span>=<span class="v"><?= e($r['actor_sam']) ?></span><?= $r['target_sam'] ? ' <span class="k">alvo</span>=<span class="v">' . e($r['target_sam']) . '</span>' : '' ?><?= $r['attribute'] ? ' <span class="k">atributo</span>=<span class="v">' . e($r['attribute']) . '</span>' : '' ?> <span class="k">origem</span>=<span class="v"><?= e($r['ip']) ?></span></code></summary>
          <dl class="fl">
            <dt>id</dt><dd>#<?= (int) $r['id'] ?></dd><dt>horário</dt><dd><?= e(fmt_dt($r['created_at'], 'd/m/Y H:i:s')) ?></dd>
            <dt>operador</dt><dd><?= e($r['actor_name'] ?: $r['actor_sam']) ?> <?= $r['actor_level'] ? '(' . e($r['actor_level']) . ')' : '' ?></dd>
            <?php if ($r['target_sam']): ?><dt>alvo</dt><dd><a href="<?= e(url('/usuarios/' . rawurlencode($r['target_sam']))) ?>"><?= e($r['target_sam']) ?></a></dd><?php endif; ?>
            <?php if ($r['attribute']): ?><dt>atributo</dt><dd><?= e(AttributeCatalog::label($r['attribute'])) ?></dd><dt>de → para</dt><dd><del><?= e((string) ($r['old_value'] ?? '')) ?: '∅' ?></del> → <ins><?= e((string) ($r['new_value'] ?? '')) ?: '∅' ?></ins></dd><?php endif; ?>
            <?php if ($r['reason']): ?><dt>justificativa</dt><dd><?= e($r['reason']) ?><?= $r['ticket'] ? ' · ' . e($r['ticket']) : '' ?></dd><?php endif; ?>
            <?php if ($r['detail']): ?><dt>detalhe</dt><dd><?= e($r['detail']) ?></dd><?php endif; ?>
            <dt>origem</dt><dd><?= e($r['ip']) ?></dd><dt>hash</dt><dd class="mono"><?= e(substr($r['row_hash'], 0, 24)) ?>…</dd>
          </dl>
        </details>
      <?php endforeach; if (!$ev['rows']): ?><p class="mu empty">Nenhum evento encontrado.</p><?php endif; ?>
    </section>
  </div>
</div>
