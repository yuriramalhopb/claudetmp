<?php
/**
 * baixar-aulas.php — lista os links de aulas (vídeo/PDF) de uma página e baixa os marcados.
 * Uso (PHP 8+, na sua máquina):   php -S 127.0.0.1:8000 baixar-aulas.php
 * Abra: http://127.0.0.1:8000
 * Só aceita acesso local. Para uso pessoal, com conteúdo da sua própria assinatura.
 */
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Somente acesso local.');
}
set_time_limit(0);
ini_set('output_buffering', '0');
ini_set('zlib.output_compression', '0');

const EXT = 'mp4|mkv|webm|mp3|pdf|zip|rar';

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function extrair(string $txt): array {
    $txt = str_replace(['\\/', '\\u0026'], ['/', '&'], $txt);
    $txt = html_entity_decode($txt, ENT_QUOTES);
    preg_match_all('~https?://[^\s"\'<>\\\\)]+~i', $txt, $m);
    $out = [];
    foreach (array_unique($m[0]) as $u) {
        $path = parse_url($u, PHP_URL_PATH) ?? '';
        if (preg_match('~\.(' . EXT . ')$~i', $path)) $out[] = $u;
    }
    return $out;
}

function nome(string $u, int $i): string {
    $b = rawurldecode(basename(parse_url($u, PHP_URL_PATH) ?? ''));
    $b = preg_replace('~[^\w.\- ()]+~u', '_', $b);
    return sprintf('%03d_%s', $i + 1, $b ?: 'arquivo');
}

function baixar(string $u, string $dest, string $cookie, string $dom): array {
    for ($i = 0; $i < 6; $i++) {
        $host = parse_url($u, PHP_URL_HOST) ?: '';
        $loc = null;
        $fp = fopen($dest . '.part', 'wb');
        $ch = curl_init($u);
        curl_setopt_array($ch, [
            CURLOPT_FILE => $fp,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_CONNECTTIMEOUT => 30,
            CURLOPT_USERAGENT => 'Mozilla/5.0',
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_HEADERFUNCTION => function ($c, $l) use (&$loc) {
                if (stripos($l, 'location:') === 0) $loc = trim(substr($l, 9));
                return strlen($l);
            },
        ]);
        // cookie só vai para o domínio informado (não vaza para CDN em redirect)
        if ($cookie !== '' && $dom !== '' && ($host === $dom || str_ends_with($host, '.' . $dom))) {
            curl_setopt($ch, CURLOPT_COOKIE, $cookie);
        }
        curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        fclose($fp);

        if ($code >= 300 && $code < 400 && $loc) {
            if (str_starts_with($loc, '//')) $loc = 'https:' . $loc;
            elseif (str_starts_with($loc, '/')) $loc = parse_url($u, PHP_URL_SCHEME) . '://' . $host . $loc;
            $u = $loc;
            continue;
        }
        if ($code === 200 && $err === '') {
            rename($dest . '.part', $dest);
            return [true, ''];
        }
        @unlink($dest . '.part');
        return [false, $err ?: "HTTP $code"];
    }
    return [false, 'redirecionamentos demais'];
}

$acao = $_POST['acao'] ?? '';
$cookie = trim($_POST['cookie'] ?? '');
$dom = trim($_POST['dominio'] ?? 'estrategiaconcursos.com.br');
$pasta = preg_replace('~[^\w\- ]+~u', '_', trim($_POST['pasta'] ?? 'curso')) ?: 'curso';
?>
<!doctype html>
<meta charset="utf-8">
<title>Baixar aulas</title>
<style>
 body{font:15px system-ui;max-width:900px;margin:2rem auto;padding:0 1rem}
 textarea,input[type=text]{width:100%;box-sizing:border-box}
 label{display:block;margin:.8rem 0 .2rem;font-weight:600}
 li{list-style:none;word-break:break-all;margin:.2rem 0}
 .ok{color:#080}.erro{color:#b00}.skip{color:#888}
</style>
<h2>Baixar aulas</h2>
<?php

if ($acao === 'listar') {
    $links = extrair($_POST['fonte'] ?? '');
    if (!$links) {
        echo '<p class="erro">Nenhum link de ' . h(str_replace('|', '/', EXT)) . ' encontrado. Se o botão de download só gera o link ao clicar, cole o HTML depois de clicar, ou use o console do navegador.</p>';
    } else {
        echo '<p>' . count($links) . ' arquivo(s) encontrado(s). Tudo marcado:</p>';
        echo '<form method="post"><input type="hidden" name="acao" value="baixar">';
        foreach (['cookie' => $cookie, 'dominio' => $dom, 'pasta' => $pasta] as $k => $v) {
            echo '<input type="hidden" name="' . $k . '" value="' . h($v) . '">';
        }
        echo '<p><label style="display:inline"><input type="checkbox" checked onclick="document.querySelectorAll(\'.c\').forEach(c=>c.checked=this.checked)"> marcar/desmarcar todos</label></p><ul>';
        foreach ($links as $i => $u) {
            echo '<li><label style="font-weight:400;display:inline"><input class="c" type="checkbox" checked name="u[' . $i . ']" value="' . h($u) . '"> ' . h(nome($u, $i)) . '</label></li>';
        }
        echo '</ul><button>Baixar marcados</button></form>';
    }
    echo '<p><a href="/">← voltar</a></p>';

} elseif ($acao === 'baixar') {
    $dir = __DIR__ . '/downloads/' . $pasta;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    echo '<p>Salvando em <code>' . h($dir) . '</code></p><ul>';
    $n = 0;
    foreach (($_POST['u'] ?? []) as $i => $u) {
        $i = (int)$i;
        if (!preg_match('~^https?://~i', $u)) continue;
        $dest = $dir . '/' . nome($u, $i);
        if (is_file($dest) && filesize($dest) > 0) {
            echo '<li class="skip">já existe: ' . h(basename($dest)) . '</li>';
        } else {
            echo '<li>baixando ' . h(basename($dest)) . ' … '; flush();
            [$ok, $msg] = baixar($u, $dest, $cookie, $dom);
            echo $ok ? '<span class="ok">ok</span>' : '<span class="erro">falhou (' . h($msg) . ')</span>';
            echo '</li>';
            $n++;
            sleep(2); // pausa leve entre downloads
        }
        flush();
    }
    echo '</ul><p>Pronto. Se algum falhou, rode de novo: os já baixados são pulados.</p><p><a href="/">← voltar</a></p>';

} else {
?>
<form method="post">
 <input type="hidden" name="acao" value="listar">
 <label>HTML da página do curso/disciplina (ou links, um por linha)</label>
 <textarea name="fonte" rows="10" required placeholder="Cole aqui o HTML (F12 → Elements → clique direito em <html> → Copy → Copy outerHTML)"></textarea>
 <label>Cookie da sua sessão (opcional, só se os links não baixarem sem login)</label>
 <input type="text" name="cookie" placeholder="F12 → Network → qualquer requisição → Request Headers → cookie">
 <label>Domínio que recebe o cookie</label>
 <input type="text" name="dominio" value="estrategiaconcursos.com.br">
 <label>Nome da pasta (dentro de ./downloads)</label>
 <input type="text" name="pasta" value="curso">
 <p><button>Listar arquivos</button></p>
</form>
<?php } ?>
