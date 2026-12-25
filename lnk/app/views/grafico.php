<?php
/* Barras de acessos. Recebe $dias = ['AAAA-MM-DD' => total], 'AAAA-MM' com $mensal, ou 0..23 com $horas. */
$mensal = $mensal ?? false;
$horas = $horas ?? false;
$nomeia = fn (int|string $d, bool $curto) => match (true) {
    $horas  => $curto ? "{$d}h" : "Das {$d}h às " . ($d + 1) . 'h',
    $mensal => date('m/Y', strtotime("$d-01")),
    default => date($curto ? 'd/m' : 'd/m/Y', strtotime($d)),
};
$unidade = $horas ? 'hora' : ($mensal ? 'mês' : 'dia');
$cada = $horas ? 3 : max(1, (int) ceil(count($dias) / 7));
$max = max(1, max($dias));
$passo = 10 ** floor(log10($max));
$teto = (int) max(4, ceil($max / $passo) * $passo);
$teto += $teto % 2; // o meio do eixo precisa ser inteiro
$L = 900; $A = 220; $esq = 48; $topo = 12; $base = 26;
$alt = $A - $topo - $base;
$largura = ($L - $esq) / count($dias);
$i = 0;
?>
<figure class="grafico">
  <svg viewBox="0 0 <?= $L ?> <?= $A ?>" role="img" aria-label="Acessos por <?= $unidade ?>">
    <?php foreach ([0, 0.5, 1] as $f): $y = $topo + $alt * (1 - $f); ?>
      <line class="grade" x1="<?= $esq ?>" x2="<?= $L ?>" y1="<?= $y ?>" y2="<?= $y ?>"/>
      <text x="<?= $esq - 8 ?>" y="<?= $y + 4 ?>" text-anchor="end"><?= $this->num((int) round($teto * $f)) ?></text>
    <?php endforeach ?>
    <?php foreach ($dias as $dia => $n):
        $w = max(1, min(24, $largura - 2));
        $x = $esq + $i * $largura + ($largura - $w) / 2;
        $h = $n ? max(2, $alt * $n / $teto) : 0;
        $y = $topo + $alt - $h;
        $r = min(4, $h, $w / 2);
        $rotulo = $nomeia($dia, false) . ': ' . $this->num($n) . ($n === 1 ? ' acesso' : ' acessos');
    ?>
      <g class="dia" data-dica="<?= $this->e($rotulo) ?>">
        <rect class="alvo" x="<?= $esq + $i * $largura ?>" y="<?= $topo ?>" width="<?= $largura ?>" height="<?= $alt ?>"><title><?= $this->e($rotulo) ?></title></rect>
        <?php if ($h): ?>
          <path class="barra" d="M<?= $x ?>,<?= $y + $h ?> v<?= $r - $h ?> q0,<?= -$r ?> <?= $r ?>,<?= -$r ?> h<?= $w - 2 * $r ?> q<?= $r ?>,0 <?= $r ?>,<?= $r ?> v<?= $h - $r ?> z"/>
        <?php endif ?>
      </g>
      <?php if (($horas ? $i : count($dias) - 1 - $i) % $cada === 0): // em datas, o último sempre tem rótulo ?>
        <text x="<?= min($L - 22, $x + $w / 2) ?>" y="<?= $A - 8 ?>" text-anchor="middle"><?= $nomeia($dia, true) ?></text>
      <?php endif ?>
    <?php $i++; endforeach ?>
  </svg>
  <details>
    <summary>Ver em tabela</summary>
    <table>
      <tr><th><?= mb_convert_case($unidade, MB_CASE_TITLE) ?></th><th class="num">Acessos</th></tr>
      <?php foreach ($horas ? $dias : array_reverse($dias, true) as $dia => $n): ?>
        <tr><td><?= $nomeia($dia, false) ?></td><td class="num"><?= $this->num($n) ?></td></tr>
      <?php endforeach ?>
    </table>
  </details>
</figure>
