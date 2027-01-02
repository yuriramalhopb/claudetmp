<?php
declare(strict_types=1);

/** Escapa texto para HTML. Use SEMPRE ao imprimir dados nas views. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** Texto com quebras de linha preservadas (já escapado). */
function nl2br_e(?string $value): string
{
    return nl2br(e($value), false);
}

/** Converte links http(s) em <a> com segurança (texto escapado antes). */
function linkify(?string $value): string
{
    $html = nl2br_e($value);
    return (string) preg_replace_callback(
        '#\bhttps?://[^\s<]{3,300}#i',
        static fn ($m) => '<a href="' . $m[0] . '" target="_blank" rel="noopener noreferrer nofollow">' . $m[0] . '</a>',
        $html
    );
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . ltrim($path, '/');
    $v = is_file($file) ? substr(md5((string) filemtime($file)), 0, 8) : '1';
    return '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

function upload_url(string $folder, ?string $file, bool $thumb = false): ?string
{
    if ($file === null || $file === '' || !preg_match('/^[a-f0-9]{32}\.jpg$/', $file)) {
        return null;
    }
    return '/uploads/' . $folder . '/' . ($thumb ? 'thumbs/' : '') . $file;
}

function avatar_url(?array $user): string
{
    return upload_url('avatars', $user['photo'] ?? null) ?? '/assets/img/avatar.svg';
}

function display_name(array $user): string
{
    return (string) (($user['nickname'] ?? '') !== '' && $user['nickname'] !== null ? $user['nickname'] : $user['name']);
}

const MESES = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
const MESES_CURTOS = ['', 'JAN', 'FEV', 'MAR', 'ABR', 'MAI', 'JUN', 'JUL', 'AGO', 'SET', 'OUT', 'NOV', 'DEZ'];
const DIAS_SEMANA = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'];

function date_br(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return '';
    }
    $out = date('d', $ts) . ' de ' . MESES[(int) date('n', $ts)] . ' de ' . date('Y', $ts);
    if ($withTime && date('H:i', $ts) !== '00:00') {
        $out .= ' às ' . date('H\hi', $ts);
    }
    return $out;
}

function weekday_br(string $date): string
{
    return DIAS_SEMANA[(int) date('w', (int) strtotime($date))];
}

function month_short(string $date): string
{
    return MESES_CURTOS[(int) date('n', (int) strtotime($date))];
}

function month_year_br(string $date): string
{
    $ts = (int) strtotime($date);
    return ucfirst(MESES[(int) date('n', $ts)]) . ' ' . date('Y', $ts);
}

function excerpt(?string $text, int $len = 140): string
{
    $text = trim((string) preg_replace('/\s+/', ' ', (string) $text));
    return mb_strlen($text) > $len ? mb_substr($text, 0, $len - 1) . '…' : $text;
}

/** Valor para <input type="datetime-local">. */
function dt_input(?string $value): string
{
    return $value ? date('Y-m-d\TH:i', (int) strtotime($value)) : '';
}

function active(string $current, string $prefix): string
{
    $match = $prefix === '/' ? $current === '/' : str_starts_with($current, $prefix);
    return $match ? ' is-active' : '';
}

function whatsapp_link(?string $phone): ?string
{
    $digits = preg_replace('/\D/', '', (string) $phone);
    if (strlen($digits) < 10) {
        return null;
    }
    if (strlen($digits) <= 11) {
        $digits = '55' . $digits;
    }
    return 'https://wa.me/' . $digits;
}

/** Valor antigo do formulário (após erro de validação) ou valor padrão. */
function old(array $old, string $key, mixed $default = ''): string
{
    return (string) ($old[$key] ?? $default ?? '');
}

function field_error(array $errors, string $key): string
{
    return isset($errors[$key][0]) ? '<p class="field-error">' . e($errors[$key][0]) . '</p>' : '';
}

function selected(mixed $a, mixed $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

function checked(mixed $value): string
{
    return $value ? ' checked' : '';
}

/** Monta query string preservando filtros (para paginação). */
function query_with(array $params): string
{
    $q = http_build_query(array_filter($params, static fn ($v) => $v !== '' && $v !== null && $v !== 0));
    return $q === '' ? '' : '?' . $q;
}

/** Ícones de traço (SVG embutido, herdam a cor do texto). */
function icon(string $name): string
{
    static $paths = [
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="1"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'pin' => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'money' => '<rect x="3" y="6" width="18" height="12" rx="1"/><circle cx="12" cy="12" r="3"/><path d="M6 9v.01M18 15v.01"/>',
        'route' => '<circle cx="6" cy="19" r="2.5"/><circle cx="18" cy="5" r="2.5"/><path d="M8.5 19H16a3.5 3.5 0 0 0 0-7H8a3.5 3.5 0 0 1 0-7h7.5"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.5-3.8 3.2-6 6.5-6s6 2.2 6.5 6M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.3c2 .8 3.2 2.8 3.5 5.7"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c.6-4.4 3.9-7 8-7s7.4 2.6 8 7"/>',
        'camera' => '<path d="M3 8h4l2-3h6l2 3h4v12H3z"/><circle cx="12" cy="13.5" r="3.5"/>',
        'home' => '<path d="M3 11l9-8 9 8M5.5 9.5V21h13V9.5"/>',
        'trophy' => '<path d="M7 3h10v6a5 5 0 0 1-10 0zM7 5H3.5a3.5 4 0 0 0 4 4.5M17 5h3.5a3.5 4 0 0 1-4 4.5M12 14v4M8 21h8M9.5 18h5"/>',
        'mountain' => '<path d="M2 20l7-13 4 7 2.5-4L22 20z"/>',
        'map' => '<path d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15M15 6v15"/>',
        'flag' => '<path d="M5 22V3M5 4h13l-2.5 4L18 12H5"/>',
        'shield' => '<path d="M12 3l8 3v6c0 4.8-3.3 7.8-8 9-4.700-1.2-8-4.200-8-9V6z"/><path d="M8.500 12l2.5 2.500 4.500-5"/>',
        'book' => '<path d="M4 4h6a2 2 0 0 1 2 2v14a2 2 0 0 0-2-2H4zM20 4h-6a2 2 0 0 0-2 2v14a2 2 0 0 1 2-2h6z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="1"/><path d="M3 7l9 6 9-6"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="1"/><circle cx="8.500" cy="9.500" r="1.500"/><path d="M4 18l5-5 3.500 3.500L16 13l4 4"/>',
        'tv' => '<rect x="2" y="4" width="20" height="13" rx="1"/><path d="M8 21h8M12 17v4"/>',
        'arrow' => '<path d="M4 12h15M13 6l6 6-6 6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'logout' => '<path d="M10 4H4v16h6M15 8l4 4-4 4M19 12H9"/>',
        'share' => '<path d="M12 15V3M8 7l4-4 4 4M6 11H4v10h16V11h-2"/>',
        'phone' => '<rect x="6" y="2" width="12" height="20" rx="2"/><path d="M10.5 18h3"/>',
        'laptop' => '<path d="M5 5h14v10H5zM2 19h20"/>',
        'bell' => '<path d="M6 10a6 6 0 0 1 12 0c0 6 2.5 7 2.5 7h-17S6 16 6 10M10 21h4"/>',
        'alert' => '<path d="M12 3l10 18H2zM12 10v5M12 18v.01"/>',
        'download' => '<path d="M12 3v12M7 11l5 5 5-5M4 21h16"/>',
        'print' => '<path d="M7 8V3h10v5M7 18H3V8h18v10h-4M7 14h10v7H7z"/>',
        'heart' => '<path d="M12 20S3.5 14.8 3.5 8.8A4.3 4.3 0 0 1 12 7a4.3 4.3 0 0 1 8.5 1.8C20.5 14.8 12 20 12 20z"/>',
        'comment' => '<path d="M4 4h16v13H9l-5 4z"/>',
        'lock' => '<rect x="5" y="11" width="14" height="10" rx="1"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'check' => '<path d="M4 12l5 5L20 6"/>',
        'refresh' => '<path d="M20 5v6h-6M4 19v-6h6M5.5 9a7 7 0 0 1 12-2l2.5 4M18.5 15a7 7 0 0 1-12 2L4 13"/>',
        'clipboard' => '<path d="M9 4H5v17h14V4h-4M9 2h6v4H9zM8 11h8M8 15h8"/>',
        'gear' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.200 4.200l2.100 2.100M17.700 17.700l2.100 2.100M2 12h3M19 12h3M4.200 19.800l2.100-2.100M17.700 6.300l2.100-2.100"/>',
    ];
    return '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . ($paths[$name] ?? $paths['flag']) . '</svg>';
}

/** Medidor visual de dificuldade (leve → extremo). */
function level_meter(?string $level): string
{
    if (!$level || !isset(\App\Models\Event::LEVELS[$level])) {
        return '';
    }
    return '<span class="level level-' . e($level) . '" role="img" aria-label="Nível ' . e(\App\Models\Event::LEVELS[$level]) . '"><i></i><i></i><i></i><i></i></span>';
}

/** Número de placa do trilheiro (ex.: #007). */
function plate(int $id): string
{
    return '#' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);
}

/** "em 12 dias", "amanhã", "hoje" (para textos sem JavaScript). */
function days_until(string $date): string
{
    $d = (int) round((strtotime(date('Y-m-d', (int) strtotime($date))) - strtotime('today')) / 86400);
    return match (true) {
        $d < 0 => 'realizada',
        $d === 0 => 'é hoje!',
        $d === 1 => 'amanhã',
        default => "em {$d} dias",
    };
}

/** 5400 → "1h 30min". */
function duration_br(int $seconds): string
{
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    return $h > 0 ? sprintf('%dh %02dmin', $h, $m) : sprintf('%dmin', max(1, $m));
}
