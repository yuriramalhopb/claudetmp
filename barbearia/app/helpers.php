<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Session;
use App\Models\Setting;

function load_env(string $file): void
{
    if (!is_file($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $v = trim($v);
        if (strlen($v) >= 2 && (($v[0] === '"' && substr($v, -1) === '"') || ($v[0] === "'" && substr($v, -1) === "'"))) {
            $v = substr($v, 1, -1);
        }
        $_ENV[trim($k)] = $v;
    }
}

function env(string $key, ?string $default = null): ?string
{
    $v = getenv($key);
    if ($v === false) {
        $v = $_ENV[$key] ?? null;
    }
    return ($v === null || $v === '') ? $default : (string)$v;
}

function e(mixed $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function base_path_url(): string
{
    $p = parse_url((string)env('APP_URL', ''), PHP_URL_PATH);
    return rtrim((string)$p, '/');
}

function url(string $path = ''): string
{
    return base_path_url() . '/' . ltrim($path, '/');
}

/** URL absoluta (para links enviados por WhatsApp). */
function abs_url(string $path = ''): string
{
    $root = rtrim((string)env('APP_URL', ''), '/');
    if ($root === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $root = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
    return $root . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? (string)filemtime($file) : '1';
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function upload_url(?string $file): string
{
    return $file ? url('uploads/' . $file) : '';
}

function money(float|int|string|null $v): string
{
    return 'R$ ' . number_format((float)$v, 2, ',', '.');
}

function num(float|int|string|null $v, int $dec = 2): string
{
    return number_format((float)$v, $dec, ',', '.');
}

/** "1.234,56" / "12,5" / "12.5" -> float */
function parse_money(string $s): float
{
    $s = trim(str_replace(['R$', ' '], '', $s));
    if ($s === '') {
        return 0.0;
    }
    if (str_contains($s, ',')) {
        $s = str_replace('.', '', $s);
        $s = str_replace(',', '.', $s);
    }
    return is_numeric($s) ? round((float)$s, 2) : 0.0;
}

function fdate(?string $d, string $fmt = 'd/m/Y'): string
{
    if (!$d) {
        return '';
    }
    $t = strtotime($d);
    return $t ? date($fmt, $t) : '';
}

function ftime(?string $d): string
{
    return $d && ($t = strtotime($d)) ? date('H:i', $t) : '';
}

const WEEKDAYS = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
const WEEKDAYS_SHORT = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
const MONTHS = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

function weekday_name(string $date): string
{
    return WEEKDAYS[(int)date('w', strtotime($date))];
}

function long_date(string $date): string
{
    $t = strtotime($date);
    return ucfirst(WEEKDAYS[(int)date('w', $t)]) . ', ' . date('d', $t) . ' de ' . MONTHS[(int)date('n', $t)];
}

const STATUS_LABELS = [
    'pending' => 'Pendente',
    'confirmed' => 'Confirmado',
    'in_progress' => 'Em atendimento',
    'done' => 'Concluído',
    'no_show' => 'Faltou',
    'cancelled' => 'Cancelado',
];

const PAYMENT_METHODS = [
    'dinheiro' => 'Dinheiro',
    'pix' => 'Pix',
    'debito' => 'Cartão de débito',
    'credito' => 'Cartão de crédito',
    'outro' => 'Outro',
];

function status_label(string $s): string
{
    return STATUS_LABELS[$s] ?? $s;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function setting(string $key, ?string $default = null): ?string
{
    return Setting::get($key, $default);
}

function flash(string $type, string $message): void
{
    Session::push('flash', ['type' => $type, 'msg' => $message]);
}

function old(string $key, mixed $default = ''): mixed
{
    $old = Session::get('old', []);
    return $old[$key] ?? $default;
}

function is_app(): bool
{
    return str_contains($_SERVER['HTTP_USER_AGENT'] ?? '', 'BarbeariaApp');
}

function wa_link(string $phone, string $text = ''): string
{
    return \App\Services\Phone::waLink($phone, $text);
}

/** Campos de formulário compactos. */
function field(string $label, string $name, mixed $value = '', array $attr = []): string
{
    $type = $attr['type'] ?? 'text';
    unset($attr['type']);
    $extra = '';
    foreach ($attr as $k => $v) {
        $extra .= $v === true ? ' ' . e($k) : ' ' . e($k) . '="' . e($v) . '"';
    }
    $val = old($name, $value);
    return '<label class="field"><span>' . e($label) . '</span><input type="' . e($type) . '" name="' . e($name) . '" value="' . e($val) . '"' . $extra . '></label>';
}

function area(string $label, string $name, mixed $value = '', int $rows = 3, array $attr = []): string
{
    $extra = '';
    foreach ($attr as $k => $v) {
        $extra .= ' ' . e($k) . '="' . e($v) . '"';
    }
    return '<label class="field"><span>' . e($label) . '</span><textarea name="' . e($name) . '" rows="' . $rows . '"' . $extra . '>' . e(old($name, $value)) . '</textarea></label>';
}

function select(string $label, string $name, array $options, mixed $value = '', array $attr = []): string
{
    $extra = '';
    foreach ($attr as $k => $v) {
        $extra .= ' ' . e($k) . '="' . e($v) . '"';
    }
    $cur = (string)old($name, $value);
    $html = '<label class="field"><span>' . e($label) . '</span><select name="' . e($name) . '"' . $extra . '>';
    foreach ($options as $k => $v) {
        $html .= '<option value="' . e($k) . '"' . ((string)$k === $cur ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    return $html . '</select></label>';
}

function check(string $label, string $name, bool $checked = false, string $value = '1'): string
{
    $old = Session::get('old', []);
    if ($old) {
        $checked = isset($old[$name]);
    }
    return '<label class="check"><input type="checkbox" name="' . e($name) . '" value="' . e($value) . '"' . ($checked ? ' checked' : '') . '> <span>' . e($label) . '</span></label>';
}

function partial(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require APP_PATH . '/Views/' . $name . '.php';
}

function star_html(float $rating): string
{
    $full = (int)round($rating);
    return str_repeat('★', $full) . str_repeat('☆', max(0, 5 - $full));
}

function csv_cell(mixed $v): string
{
    $s = (string)$v;
    // Evita injeção de fórmulas no Excel/Sheets
    if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        $s = "'" . $s;
    }
    return $s;
}

function send_csv(string $filename, array $header, array $rows): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9_.-]/i', '_', $filename) . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, array_map('csv_cell', $header), ';');
    foreach ($rows as $r) {
        fputcsv($out, array_map('csv_cell', $r), ';');
    }
    fclose($out);
    exit;
}

function is_valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

function is_valid_time(string $t): bool
{
    return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
}
