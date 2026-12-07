<?php
/**
 * Resolvedor de equações em PHP (sem eval, parser próprio).
 * Uso CLI:  php resolver.php "4x + 10 = 180 - 20"
 * Uso web:  php -S localhost:8000 resolver.php
 *
 * Suporta: + - * / ^ ( ), multiplicação implícita (4x, 2(x+1)),
 * sin cos tan asin acos atan sqrt cbrt log(base10) ln exp abs, pi, e.
 * Uma variável (qualquer letra). Linear/quadrática: resolução exata.
 * Demais (cúbica, trigonométrica, exponencial...): busca numérica de raízes.
 */

const FUNCS = ['asin', 'acos', 'atan', 'sqrt', 'cbrt', 'sin', 'cos', 'tan', 'log', 'ln', 'exp', 'abs'];

// ---------- Tokenizer ----------
function tokenize(string $s): array
{
    $s = str_replace([',', '−', '×', '÷', '**'], ['.', '-', '*', '/', '^'], strtolower($s));
    $t = [];
    $i = 0;
    $n = strlen($s);
    while ($i < $n) {
        $c = $s[$i];
        if (ctype_space($c)) { $i++; continue; }
        if (ctype_digit($c) || $c === '.') {
            preg_match('/\G\d*\.?\d+(?:e[+-]?\d+(?![a-z]))?|\G\d+\.?/', $s, $m, 0, $i);
            if (!$m) throw new Exception("Número inválido perto de '" . substr($s, $i, 5) . "'");
            $t[] = ['num', (float)$m[0]];
            $i += strlen($m[0]);
            continue;
        }
        if (ctype_alpha($c)) {
            $found = false;
            foreach (array_merge(FUNCS, ['pi']) as $w) {
                if (substr($s, $i, strlen($w)) === $w) {
                    $t[] = [$w === 'pi' ? 'const' : 'func', $w];
                    $i += strlen($w);
                    $found = true;
                    break;
                }
            }
            if ($found) continue;
            $t[] = $c === 'e' ? ['const', 'e'] : ['var', $c];
            $i++;
            continue;
        }
        if (strpos('+-*/^()=', $c) !== false) { $t[] = ['op', $c]; $i++; continue; }
        throw new Exception("Caractere inválido: '$c'");
    }
    return $t;
}

// ---------- Parser (descida recursiva -> AST) ----------
class Parser
{
    private int $p = 0;
    public array $vars = [];
    public function __construct(private array $t) {}

    public function parse(): array
    {
        if (!$this->t) throw new Exception('Expressão vazia');
        $r = $this->expr();
        if ($this->p < count($this->t)) throw new Exception('Expressão inválida (sobrou algo no final)');
        return $r;
    }
    private function peek() { return $this->t[$this->p] ?? null; }
    private function isOp($v): bool { $k = $this->peek(); return $k && $k[0] === 'op' && $k[1] === $v; }

    private function expr(): array
    {
        $l = $this->term();
        while ($this->isOp('+') || $this->isOp('-')) {
            $op = $this->t[$this->p++][1];
            $l = [$op, $l, $this->term()];
        }
        return $l;
    }
    private function term(): array
    {
        $l = $this->unary();
        while (true) {
            if ($this->isOp('*') || $this->isOp('/')) {
                $op = $this->t[$this->p++][1];
                $l = [$op, $l, $this->unary()];
            } elseif (($k = $this->peek()) && ($k[0] !== 'op' || $k[1] === '(')) {
                $l = ['*', $l, $this->unary()]; // implícita: 4x, 2(x+1), x sin(x)
            } else break;
        }
        return $l;
    }
    private function unary(): array
    {
        if ($this->isOp('-')) { $this->p++; return ['neg', $this->unary()]; }
        if ($this->isOp('+')) { $this->p++; return $this->unary(); }
        return $this->power();
    }
    private function power(): array
    {
        $b = $this->atom();
        if ($this->isOp('^')) { $this->p++; return ['^', $b, $this->unary()]; }
        return $b;
    }
    private function atom(): array
    {
        $k = $this->t[$this->p++] ?? null;
        if (!$k) throw new Exception('Expressão incompleta');
        switch ($k[0]) {
            case 'num': return ['num', $k[1]];
            case 'const': return ['num', $k[1] === 'pi' ? M_PI : M_E];
            case 'var': $this->vars[$k[1]] = true; return ['var'];
            case 'func':
                if (!$this->isOp('(')) { // permite "sin x"
                    return ['f', $k[1], $this->power()];
                }
                $this->p++;
                $a = $this->expr();
                if (!$this->isOp(')')) throw new Exception("Faltou fechar ')'");
                $this->p++;
                return ['f', $k[1], $a];
            case 'op':
                if ($k[1] === '(') {
                    $a = $this->expr();
                    if (!$this->isOp(')')) throw new Exception("Faltou fechar ')'");
                    $this->p++;
                    return $a;
                }
        }
        throw new Exception("Símbolo inesperado '" . $k[1] . "'");
    }
}

function ev(array $n, float $x): float
{
    switch ($n[0]) {
        case 'num': return $n[1];
        case 'var': return $x;
        case 'neg': return -ev($n[1], $x);
        case '+': return ev($n[1], $x) + ev($n[2], $x);
        case '-': return ev($n[1], $x) - ev($n[2], $x);
        case '*': return ev($n[1], $x) * ev($n[2], $x);
        case '/': $d = ev($n[2], $x); return $d == 0 ? NAN : ev($n[1], $x) / $d;
        case '^':
            $b = ev($n[1], $x); $e = ev($n[2], $x);
            if ($b < 0 && floor($e) != $e) {
                // raiz ímpar de negativo (ex.: x^(1/3))
                $inv = 1 / $e;
                if (abs($inv - round($inv)) < 1e-12 && ((int)round($inv)) % 2 != 0) return -pow(-$b, $e);
                return NAN;
            }
            return pow($b, $e);
        case 'f':
            $a = ev($n[2], $x);
            return match ($n[1]) {
                'sin' => sin($a), 'cos' => cos($a), 'tan' => tan($a),
                'asin' => asin($a), 'acos' => acos($a), 'atan' => atan($a),
                'sqrt' => $a < 0 ? NAN : sqrt($a),
                'cbrt' => $a < 0 ? -pow(-$a, 1 / 3) : pow($a, 1 / 3),
                'log' => $a <= 0 ? NAN : log10($a),
                'ln' => $a <= 0 ? NAN : log($a),
                'exp' => exp($a), 'abs' => abs($a),
            };
    }
    return NAN;
}

// ---------- Formatação ----------
function fmt(float $v): string
{
    if (abs($v) < 1e-10) return '0';
    $r = round($v, 8);
    $s = rtrim(rtrim(number_format($r, 8, ',', ''), '0'), ',');
    return $s === '-0' ? '0' : $s;
}
function frac(float $v): ?string
{
    if (abs($v - round($v)) < 1e-9) return null;
    for ($d = 2; $d <= 1000; $d++) {
        $nu = $v * $d;
        if (abs($nu - round($nu)) < 1e-9) return round($nu) . '/' . $d;
    }
    return null;
}
function fmtFrac(float $v): string
{
    $f = frac($v);
    return fmt($v) . ($f ? " (= $f)" : '');
}

// ---------- Solver ----------
function numericRoots(array $f): array
{
    $roots = [];
    $add = function (float $r) use (&$roots, $f) {
        if (!is_finite($r)) return;
        $v = ev($f, $r);
        $scale = max(1.0, abs($r));
        if (is_nan($v) || abs($v) > 1e-6 * $scale) return;
        foreach ($roots as $q) if (abs($q - $r) < 1e-6) return;
        $roots[] = $r;
    };
    $lo = -1000.0; $hi = 1000.0; $step = 0.01;
    $px = $lo; $pv = ev($f, $px);
    $pp = NAN; // |f| anterior ao anterior (para achar mínimos = raízes duplas)
    $pav = NAN;
    for ($x = $lo + $step; $x <= $hi + 1e-9; $x += $step) {
        $v = ev($f, $x);
        if (is_finite($v) && is_finite($pv)) {
            if ($v == 0.0) $add($x);
            elseif ($pv * $v < 0) {
                $a = $px; $b = $x; $fa = $pv;
                for ($k = 0; $k < 200; $k++) {
                    $m = ($a + $b) / 2; $fm = ev($f, $m);
                    if (!is_finite($fm)) break;
                    if ($fa * $fm <= 0) $b = $m; else { $a = $m; $fa = $fm; }
                }
                $add(($a + $b) / 2);
            }
            // mínimo local de |f| (raiz de multiplicidade par)
            if (is_finite($pp) && abs($pv) < $pp && abs($pv) <= abs($v) && abs($pv) < 1e-3) {
                $a = $px - $step; $b = $x;
                for ($k = 0; $k < 120; $k++) {
                    $m1 = $a + ($b - $a) / 3; $m2 = $b - ($b - $a) / 3;
                    if (abs(ev($f, $m1)) < abs(ev($f, $m2))) $b = $m2; else $a = $m1;
                }
                $add(($a + $b) / 2);
            }
        }
        $pp = is_finite($pv) ? abs($pv) : NAN;
        $px = $x; $pv = $v;
    }
    sort($roots);
    return $roots;
}

function solve(string $input): array
{
    $out = [];
    $parts = explode('=', $input);
    if (count($parts) > 2) throw new Exception("Use apenas um '='");
    if (count($parts) === 1) $parts[] = '0';
    $lp = new Parser(tokenize($parts[0]));
    $rp = new Parser(tokenize($parts[1]));
    $L = $lp->parse();
    $R = $rp->parse();
    $vars = array_keys($lp->vars + $rp->vars);
    if (count($vars) > 1) throw new Exception('Só resolvo equações com 1 variável (achei: ' . implode(', ', $vars) . ')');
    $v = $vars[0] ?? 'x';
    $f = ['-', $L, $R];

    $out[] = "Equação: " . trim($input);
    $out[] = "Variável: $v";

    // Tenta tratar como polinômio de grau <= 2
    $c = ev($f, 0);
    $f1 = ev($f, 1); $fm1 = ev($f, -1);
    $a = ($f1 + $fm1) / 2 - $c;
    $b = ($f1 - $fm1) / 2;
    $isPoly = is_finite($c) && is_finite($f1) && is_finite($fm1);
    if ($isPoly) {
        foreach ([2.0, -3.0, 5.7, 11.0, -0.37] as $t) {
            $e = ev($f, $t);
            $p = $a * $t * $t + $b * $t + $c;
            if (!is_finite($e) || abs($e - $p) > 1e-7 * max(1.0, abs($e), abs($p))) { $isPoly = false; break; }
        }
    }

    if ($isPoly) {
        $ar = round($a, 10); $br = round($b, 10); $cr = round($c, 10);
        if ($ar == 0 && $br == 0) {
            $out[] = $cr == 0 ? "Resultado: infinitas soluções (identidade)" : "Resultado: sem solução (equação impossível)";
            return $out;
        }
        if ($ar == 0) {
            $out[] = "Tipo: 1º grau";
            $out[] = "Passo 1: passa tudo pro mesmo lado → " . fmt($br) . "$v " . ($cr < 0 ? '- ' : '+ ') . fmt(abs($cr)) . " = 0";
            $out[] = "Passo 2: isola o termo → " . fmt($br) . "$v = " . fmt(-$cr);
            $out[] = "Passo 3: divide por " . fmt($br) . " → $v = " . fmt(-$cr) . " / " . fmt($br);
            $out[] = "Resultado: $v = " . fmtFrac(-$cr / $br);
            return $out;
        }
        $out[] = "Tipo: 2º grau";
        $out[] = "Forma padrão: " . fmt($ar) . "{$v}² " . ($br < 0 ? '- ' : '+ ') . fmt(abs($br)) . "$v " . ($cr < 0 ? '- ' : '+ ') . fmt(abs($cr)) . " = 0";
        $d = $br * $br - 4 * $ar * $cr;
        $out[] = "Delta = b² - 4ac = " . fmt($d);
        if (abs($d) < 1e-10) {
            $out[] = "Resultado: $v = " . fmtFrac(-$br / (2 * $ar)) . " (raiz dupla)";
        } elseif ($d > 0) {
            $s = sqrt($d);
            $r = [(-$br + $s) / (2 * $ar), (-$br - $s) / (2 * $ar)];
            sort($r);
            $out[] = "Resultado: {$v}₁ = " . fmtFrac($r[0]) . " ; {$v}₂ = " . fmtFrac($r[1]);
        } else {
            $re = -$br / (2 * $ar); $im = sqrt(-$d) / (2 * abs($ar));
            $out[] = "Resultado: sem raízes reais. Complexas: $v = " . fmt($re) . " ± " . fmt($im) . "i";
        }
        return $out;
    }

    $out[] = "Tipo: não-polinomial ou grau ≥ 3 → busca numérica em [-1000, 1000]";
    $roots = numericRoots($f);
    if (!$roots) {
        $out[] = "Resultado: nenhuma raiz real encontrada nesse intervalo";
    } else {
        $total = count($roots);
        if ($total > 10) {
            usort($roots, fn($p, $q) => abs($p) <=> abs($q));
            $roots = array_slice($roots, 0, 10);
            sort($roots);
            $out[] = "Resultado: $total raízes no intervalo (provavelmente periódica). As 10 mais perto de 0:";
        } else {
            $out[] = "Resultado:";
        }
        foreach ($roots as $i => $r) $out[] = "  {$v}" . ($i + 1) . " = " . fmt($r);
    }
    return $out;
}

// ---------- Entrada/Saída ----------
if (PHP_SAPI === 'cli') {
    $eqs = array_slice($argv, 1);
    if (!$eqs) {
        $line = trim((string)fgets(STDIN));
        if ($line !== '') $eqs = [$line];
    }
    if (!$eqs) { fwrite(STDERR, "Uso: php resolver.php \"4x + 10 = 180 - 20\"\n"); exit(1); }
    foreach ($eqs as $eq) {
        try { echo implode("\n", solve($eq)), "\n\n"; }
        catch (Exception $e) { echo "Erro: ", $e->getMessage(), "\n\n"; }
    }
    return;
}

// Web
$eq = $_POST['eq'] ?? '';
$res = '';
if ($eq !== '') {
    try { $res = implode("\n", solve($eq)); }
    catch (Exception $e) { $res = 'Erro: ' . $e->getMessage(); }
}
?><!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Resolvedor de equações</title>
<style>
body{font-family:system-ui,sans-serif;max-width:640px;margin:40px auto;padding:0 16px;background:#f6f7f9;color:#222}
input[type=text]{width:100%;padding:12px;font-size:18px;border:1px solid #bbb;border-radius:8px;box-sizing:border-box}
button{margin-top:10px;padding:10px 20px;font-size:16px;border:0;border-radius:8px;background:#2563eb;color:#fff;cursor:pointer}
pre{background:#fff;padding:16px;border-radius:8px;border:1px solid #ddd;white-space:pre-wrap;font-size:16px}
small{color:#666}
</style></head><body>
<h1>Resolvedor de equações</h1>
<form method="post">
<input type="text" name="eq" value="<?= htmlspecialchars($eq) ?>" placeholder="ex.: 4x + 10 = 180 - 20" autofocus>
<button>Resolver</button>
</form>
<?php if ($res !== ''): ?><pre><?= htmlspecialchars($res) ?></pre><?php endif; ?>
<small>Ex.: x^2 - 5x + 6 = 0 · 2(x+3) = 20 · x^3 - 2x - 5 = 0 · sin(x) = 0.5 · e^x = 10</small>
</body></html>
