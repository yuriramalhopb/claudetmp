<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;

/** Monta e envia o e-mail de cada evento para os destinatários cadastrados manualmente. */
final class Notifier
{
    public const EVENTS = [
        'usuario.alterado' => 'Usuário alterado',
        'usuario.falha' => 'Falha ao gravar no AD',
        'acesso.negado' => 'Acesso negado',
        'destinatario.criado' => 'Destinatário adicionado',
        'destinatario.alterado' => 'Destinatário alterado',
        'destinatario.removido' => 'Destinatário removido',
        'teste' => 'E-mail de teste',
    ];

    /**
     * @param array<string,string> $info  campos do cabeçalho (rótulo => valor)
     * @param list<array{attr:string,old:string,new:string}> $changes
     * @param array<string,mixed> $actorOverride
     */
    public static function notify(string $event, string $title, array $info, array $changes = [], ?string $changeId = null, array $actorOverride = []): void
    {
        $recipients = Db::all('SELECT email, hidden FROM notify_recipients WHERE active = 1 ORDER BY id');
        if (!$recipients) {
            return;
        }
        $to = array_column(array_filter($recipients, static fn($r) => !$r['hidden']), 'email');
        $bcc = array_column(array_filter($recipients, static fn($r) => (bool) $r['hidden']), 'email');

        $actor = $actorOverride + (Auth::user() ?? []);
        $actorLabel = ($actor['actor_name'] ?? $actor['name'] ?? '') . ' (' . ($actor['actor_sam'] ?? $actor['sam'] ?? '-') . ')';
        $meta = ['Quem fez' => $actorLabel, 'Quando' => date('d/m/Y H:i:s'), 'IP' => Auth::ip()] + $info;
        if ($changeId) {
            $meta['Protocolo'] = $changeId;
        }
        $subject = '[AlterarAD] ' . $title;
        $html = self::render('mail/event', compact('title', 'meta', 'changes'));
        $text = $title . "\n" . str_repeat('=', mb_strlen($title)) . "\n";
        foreach ($meta as $k => $v) {
            $text .= "{$k}: {$v}\n";
        }
        foreach ($changes as $c) {
            $text .= "\n{$c['attr']}\n  de:   " . ($c['old'] === '' ? '(vazio)' : $c['old']) . "\n  para: " . ($c['new'] === '' ? '(vazio)' : $c['new']) . "\n";
        }

        $id = Db::insert(
            'INSERT INTO mail_queue (change_id, event, to_addrs, bcc_addrs, subject, body_html, body_text, created_at) VALUES (?,?,?,?,?,?,?,NOW())',
            [$changeId, $event, json_encode($to), json_encode($bcc), $subject, $html, $text]
        );
        self::deliver($id);
    }

    public static function deliver(int $id): bool
    {
        $m = Db::one('SELECT * FROM mail_queue WHERE id = ?', [$id]);
        if (!$m || $m['status'] === 'sent') {
            return false;
        }
        try {
            Mailer::send(json_decode($m['to_addrs'], true) ?: [], json_decode($m['bcc_addrs'], true) ?: [], $m['subject'], $m['body_html'], $m['body_text']);
            Db::exec("UPDATE mail_queue SET status='sent', attempts=attempts+1, sent_at=NOW(), last_error=NULL WHERE id=?", [$id]);
            return true;
        } catch (\Throwable $e) {
            $status = ((int) $m['attempts'] + 1) >= 5 ? 'failed' : 'pending';
            Db::exec('UPDATE mail_queue SET status=?, attempts=attempts+1, last_error=? WHERE id=?', [$status, mb_substr($e->getMessage(), 0, 500), $id]);
            return false;
        }
    }

    /** Reenvia pendentes (usado pelo botão da tela e por bin/send-mail.php). */
    public static function flush(): int
    {
        $n = 0;
        foreach (Db::all("SELECT id FROM mail_queue WHERE status = 'pending' ORDER BY id LIMIT 100") as $r) {
            $n += self::deliver((int) $r['id']) ? 1 : 0;
        }
        return $n;
    }

    private static function render(string $view, array $vars): string
    {
        extract($vars, EXTR_SKIP);
        ob_start();
        require BASE_PATH . '/views/' . $view . '.php';
        return (string) ob_get_clean();
    }
}
