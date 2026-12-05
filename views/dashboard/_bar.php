<?php
/** Cabeçalho comum dos modelos: título, resumo em frase, seletor de modelo e período. Usa: $m $p $f $days $now $prev */
use App\Controllers\DashboardController as D;

$pl ??= static fn(int $n, string $one, string $many): string => $n . ' ' . ($n === 1 ? $one : $many);
$trunc ??= static fn(string $s, int $n): string => mb_strlen($s) > $n ? mb_substr($s, 0, $n - 1) . '…' : $s;
$ev ??= [
    'usuario.alterado' => ['info', 'Alteração'], 'usuario.falha' => ['erro', 'Falha no AD'], 'usuario.alterar' => ['negado', 'Negado'],
    'login.falha' => ['erro', 'Login inválido'], 'login.bloqueado' => ['negado', 'Bloqueio'], 'acesso.negado' => ['negado', 'Acesso negado'],
    'destinatario.criado' => ['info', 'Destinatário +'], 'destinatario.alterado' => ['info', 'Destinatário ~'], 'destinatario.removido' => ['info', 'Destinatário −'],
];
$prevName = ['1' => 'ontem', '7' => 'os 7 dias anteriores', '30' => 'os 30 dias anteriores'][$p];
$vs = static function (int $a, int $b) use ($prevName): string {
    if ($a === $b) { return 'igual a ' . $prevName; }
    return ($a > $b ? 'mais ' : 'menos ') . ($b === 0 ? 'do que nada em ' : round(abs($a - $b) / $b * 100) . '% do que em ') . $prevName;
};
$mailLog = env('MAIL_DRIVER', 'log') !== 'smtp';
$nRec = $rec['visible'] + $rec['hidden'];
$titles = D::MODELS[$m];
?>
<nav class="modelbar" aria-label="Modelo do painel">
  <span class="mb-l">Modelo do painel</span>
  <?php foreach (D::MODELS as $k => [$label, $desc]): ?>
    <a href="?<?= e(http_build_query(['modelo' => $k, 'p' => $p])) ?>" class="<?= $k === $m ? 'on' : '' ?>" title="<?= e($desc) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
<div class="dash-top">
  <div>
    <h1>Visão geral · <?= e($titles[0]) ?></h1>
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
      <?php foreach (D::PERIODS as $k => $label): ?><a href="?<?= e(http_build_query(['modelo' => $m, 'p' => $k, 'f' => $f])) ?>" class="<?= (string) $k === $p ? 'on' : '' ?>"><?= e($label) ?></a><?php endforeach; ?>
    </nav>
    <a class="btn" href="<?= e(url('/auditoria/exportar')) ?>">Exportar CSV</a>
  </div>
</div>
