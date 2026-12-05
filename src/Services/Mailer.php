<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Envio de e-mail sem dependências: driver "log" (grava .eml em storage/mails) ou "smtp" (socket nativo).
 * Destinatários ocultos vão só no envelope (RCPT TO) — nunca aparecem nos cabeçalhos.
 */
final class Mailer
{
    /** @param list<string> $to visíveis  @param list<string> $bcc ocultos */
    public static function send(array $to, array $bcc, string $subject, string $html, string $text): void
    {
        $from = self::clean((string) env('MAIL_FROM', 'alterarad@localhost'));
        $fromName = self::clean((string) env('MAIL_FROM_NAME', 'AlterarAD'));
        foreach (array_merge($to, $bcc) as $addr) {
            if (!filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('Endereço inválido: ' . $addr);
            }
        }
        $boundary = 'b' . bin2hex(random_bytes(8));
        $headers = [
            'Date: ' . date('r'),
            'From: ' . self::encodeWord($fromName) . " <{$from}>",
            // Sem destinatário visível, o "Para" é o próprio remetente (todos os reais ficam ocultos).
            'To: ' . implode(', ', $to ?: [$from]),
            'Subject: ' . self::encodeWord(self::clean($subject)),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@alterarad>',
            'MIME-Version: 1.0',
            'Auto-Submitted: auto-generated',
            "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
        ];
        $body = "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($text)) . "--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html)) . "--{$boundary}--\r\n";
        $raw = implode("\r\n", $headers) . "\r\n\r\n" . $body;

        if (env('MAIL_DRIVER', 'log') === 'smtp') {
            self::smtp($from, array_merge($to, $bcc), $raw);
        } else {
            $dir = rtrim((string) env('MAIL_LOG_DIR', BASE_PATH . '/storage/mails'), '/');
            @mkdir($dir, 0750, true);
            // o arquivo guarda também quem recebeu oculto (cabeçalho X-Envelope, só no modo log)
            file_put_contents($dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.eml',
                'X-Envelope-Bcc: ' . implode(', ', $bcc) . "\r\n" . $raw);
        }
    }

    private static function clean(string $s): string
    {
        return trim(preg_replace('/[\r\n]+/', ' ', $s) ?? '');
    }

    private static function encodeWord(string $s): string
    {
        return preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
    }

    /** @param list<string> $rcpts */
    private static function smtp(string $from, array $rcpts, string $raw): void
    {
        $host = (string) env('SMTP_HOST');
        $port = (int) env('SMTP_PORT', '587');
        $sec = (string) env('SMTP_SECURITY', 'tls');
        $fp = @stream_socket_client(($sec === 'ssl' ? 'ssl://' : 'tcp://') . "{$host}:{$port}", $errno, $errstr, 10);
        if (!$fp) {
            throw new \RuntimeException("SMTP: conexão falhou ({$errstr})");
        }
        stream_set_timeout($fp, 15);
        $read = function () use ($fp): string {
            $out = '';
            while (($l = fgets($fp, 1024)) !== false) {
                $out .= $l;
                if (strlen($l) < 4 || $l[3] === ' ') {
                    break;
                }
            }
            return $out;
        };
        $cmd = function (string $c, string $expect) use ($fp, $read): string {
            fwrite($fp, $c . "\r\n");
            $r = $read();
            if (!str_starts_with($r, $expect)) {
                throw new \RuntimeException('SMTP: ' . trim($r));
            }
            return $r;
        };
        try {
            if (!str_starts_with($read(), '220')) {
                throw new \RuntimeException('SMTP: banner inválido');
            }
            $cmd('EHLO alterarad', '250');
            if ($sec === 'tls') {
                $cmd('STARTTLS', '220');
                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('SMTP: falha no STARTTLS');
                }
                $cmd('EHLO alterarad', '250');
            }
            if (env('SMTP_USER')) {
                $cmd('AUTH LOGIN', '334');
                $cmd(base64_encode((string) env('SMTP_USER')), '334');
                $cmd(base64_encode((string) env('SMTP_PASS')), '235');
            }
            $cmd("MAIL FROM:<{$from}>", '250');
            foreach (array_unique($rcpts) as $r) {
                $cmd("RCPT TO:<{$r}>", '250');
            }
            $cmd('DATA', '354');
            $data = preg_replace('/^\./m', '..', $raw) ?? $raw;
            fwrite($fp, $data . "\r\n.\r\n");
            if (!str_starts_with($read(), '250')) {
                throw new \RuntimeException('SMTP: mensagem recusada');
            }
            @fwrite($fp, "QUIT\r\n");
        } finally {
            fclose($fp);
        }
    }
}
