<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;
use App\Directory\AttributeCatalog;
use App\Directory\DirectoryException;
use App\Directory\DirectoryFactory;

final class UserEditor
{
    public static function version(array $user): string
    {
        return sha1(json_encode($user['attrs'], JSON_UNESCAPED_UNICODE));
    }

    public static function isProtected(array $user): bool
    {
        $list = array_filter(array_map('trim', explode(',', strtolower((string) env('PROTECTED_USERS', 'administrator,krbtgt,guest')))));
        return in_array(strtolower($user['sam']), $list, true);
    }

    /** null = pode editar; senão o motivo. */
    public static function blockReason(array $user): ?string
    {
        if (!Auth::canEdit()) {
            return 'Seu usuário não pertence aos grupos que alteram contas.';
        }
        if (Auth::isFull()) {
            return null; // N3: acesso total (inclusive contas protegidas e a própria conta; tudo fica auditado e avisado)
        }
        if (self::isProtected($user)) {
            return 'Conta protegida: só o N3 (acesso total) pode alterá-la.';
        }
        if (!env_bool('ALLOW_SELF_EDIT', false) && strcasecmp($user['sam'], (string) Auth::user()['sam']) === 0) {
            return 'Você não pode alterar a própria conta (separação de funções). Peça a outra pessoa ou ao N3.';
        }
        return null;
    }

    /**
     * @param array<string,mixed> $post
     * @return array{ok:bool,errors:list<string>,changes:list<array{attr:string,old:string,new:string}>,values:array<string,string>}
     */
    public static function save(string $sam, array $post): array
    {
        $dir = DirectoryFactory::get();
        $user = $dir->find($sam);
        $res = ['ok' => false, 'errors' => [], 'changes' => [], 'values' => []];
        if (!$user) {
            $res['errors'][] = 'Usuário não encontrado no AD.';
            return $res;
        }
        if ($why = self::blockReason($user)) {
            Audit::log(['action' => 'usuario.alterar', 'result' => 'negado', 'target_sam' => $user['sam'], 'target_dn' => $user['dn'], 'detail' => $why]);
            $res['errors'][] = $why;
            return $res;
        }

        // normaliza só atributos do catálogo
        $new = [];
        foreach (AttributeCatalog::keys() as $k) {
            $new[$k] = AttributeCatalog::normalize($k, (string) ($post['f'][$k] ?? ''));
        }
        $res['values'] = $new;

        $reason = trim((string) ($post['reason'] ?? ''));
        $ticket = trim((string) ($post['ticket'] ?? ''));
        if (mb_strlen($reason) < 10) {
            $res['errors'][] = 'Informe a justificativa (mínimo 10 caracteres).';
        }
        if ($ticket !== '' && !preg_match('/^[A-Za-z0-9._\/#-]{1,40}$/', $ticket)) {
            $res['errors'][] = 'Número do chamado inválido.';
        }
        if (!hash_equals(self::version($user), (string) ($post['version'] ?? ''))) {
            $res['errors'][] = 'Este usuário foi alterado por outra pessoa depois que você abriu a tela. Recarregue e refaça.';
            return $res;
        }

        $changes = [];
        foreach ($new as $k => $v) {
            if ($v === $user['attrs'][$k]) {
                continue;
            }
            if ($err = AttributeCatalog::validate($k, $v)) {
                $res['errors'][] = $err;
                continue;
            }
            $changes[$k] = ['attr' => $k, 'old' => $user['attrs'][$k], 'new' => $v];
        }
        if (!$changes && !$res['errors']) {
            $res['errors'][] = 'Nenhuma alteração para gravar.';
        }
        if (isset($changes['sAMAccountName'])) {
            if (empty($post['confirm_sam'])) {
                $res['errors'][] = 'Alterar o logon (sAMAccountName) derruba sessões e mapeamentos do usuário: marque a confirmação.';
            } elseif ($dir->isSamTaken($changes['sAMAccountName']['new'], $user['dn'])) {
                $res['errors'][] = 'Já existe outra conta com esse logon no AD.';
            }
        }
        if (isset($changes['mail']) && $changes['mail']['new'] !== '') {
            foreach ($dir->search($changes['mail']['new'], 5)['rows'] as $o) {
                if ($o['sam'] !== $user['sam'] && strcasecmp($o['attrs']['mail'], $changes['mail']['new']) === 0) {
                    $res['errors'][] = "O e-mail já está em uso por {$o['sam']}.";
                    break;
                }
            }
        }
        if ($res['errors']) {
            return $res;
        }

        $changeId = Audit::newChangeId();
        $ctx = ['change_id' => $changeId, 'target_sam' => $user['sam'], 'target_dn' => $user['dn'], 'reason' => $reason, 'ticket' => $ticket ?: null];
        $list = array_values($changes);
        $info = ['Usuário alterado' => $user['attrs']['displayName'] . ' (' . $user['sam'] . ')', 'Justificativa' => $reason] + ($ticket ? ['Chamado' => $ticket] : []);

        try {
            $dir->update($user['dn'], array_map(static fn($c) => $c['new'], $changes));
            $after = $dir->find($changes['sAMAccountName']['new'] ?? $user['sam']);
            foreach ($changes as $k => $c) {
                $okRead = $after && $after['attrs'][$k] === $c['new'];
                Audit::log($ctx + ['action' => 'usuario.alterado', 'result' => $okRead ? 'ok' : 'erro', 'attribute' => $k, 'old_value' => $c['old'], 'new_value' => $c['new'],
                    'detail' => $okRead ? null : 'Gravou, mas a releitura do AD não confere com o valor enviado.']);
            }
            Db::exec('DELETE FROM app_cache WHERE k = "ad_quality"');
            Notifier::notify('usuario.alterado', 'Usuário alterado: ' . $user['sam'], $info, $list, $changeId);
            $res['ok'] = true;
            $res['changes'] = $list;
            $res['change_id'] = $changeId;
        } catch (DirectoryException $e) {
            Audit::log($ctx + ['action' => 'usuario.falha', 'result' => 'erro', 'detail' => $e->getMessage(), 'new_value' => json_encode(array_map(static fn($c) => $c['new'], $changes), JSON_UNESCAPED_UNICODE)]);
            Notifier::notify('usuario.falha', 'FALHA ao gravar no AD: ' . $user['sam'], $info + ['Erro do AD' => $e->getMessage()], $list, $changeId);
            $res['errors'][] = 'O AD recusou a gravação: ' . $e->getMessage();
        }
        return $res;
    }
}
