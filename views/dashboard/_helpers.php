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
