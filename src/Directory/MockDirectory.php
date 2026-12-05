<?php
declare(strict_types=1);

namespace App\Directory;

use App\Core\Db;

/** "AD" de demonstração guardado em MySQL (tabela demo_ad_users). Nunca roda em produção. */
class MockDirectory implements Directory
{
    public function authenticate(string $login, string $password): ?array
    {
        $demo = (string) env('DEMO_PASSWORD', '');
        if ($demo === '' || $password === '' || !hash_equals($demo, $password)) {
            return null;
        }
        $row = Db::one('SELECT sam FROM demo_ad_users WHERE enabled = 1 AND (sam = ? OR JSON_UNQUOTE(JSON_EXTRACT(attrs, "$.userPrincipalName")) = ?)', [$login, $login]);
        return $row ? $this->find($row['sam']) : null;
    }

    public function levelOf(string $dn): ?string
    {
        $row = Db::one('SELECT groups_ FROM demo_ad_users WHERE dn = ?', [$dn]);
        $g = $row ? json_decode($row['groups_'], true) : [];
        return in_array('AlterarAD-N3', $g, true) ? 'N3' : (in_array('AlterarAD-N2', $g, true) ? 'N2' : null);
    }

    public function search(string $query, int $limit = 500): array
    {
        $q = '%' . addcslashes($query, '%_\\') . '%';
        $rows = Db::all(
            'SELECT sam FROM demo_ad_users
              WHERE ? = "%%" OR sam LIKE ? OR JSON_UNQUOTE(JSON_EXTRACT(attrs, "$.displayName")) LIKE ? OR JSON_UNQUOTE(JSON_EXTRACT(attrs, "$.mail")) LIKE ?
                 OR JSON_UNQUOTE(JSON_EXTRACT(attrs, "$.department")) LIKE ? OR JSON_UNQUOTE(JSON_EXTRACT(attrs, "$.title")) LIKE ?
              ORDER BY JSON_UNQUOTE(JSON_EXTRACT(attrs, "$.displayName")) LIMIT ' . ($limit + 1),
            [$q, $q, $q, $q, $q, $q]
        );
        $truncated = count($rows) > $limit;
        $out = [];
        foreach (array_slice($rows, 0, $limit) as $r) {
            $out[] = $this->find($r['sam']);
        }
        return ['rows' => $out, 'truncated' => $truncated];
    }

    public function find(string $sam): ?array
    {
        $r = Db::one('SELECT * FROM demo_ad_users WHERE sam = ?', [$sam]);
        if (!$r) {
            return null;
        }
        $attrs = json_decode($r['attrs'], true) ?: [];
        $out = [];
        foreach (AttributeCatalog::keys() as $k) {
            $out[$k] = (string) ($attrs[$k] ?? '');
        }
        $out['sAMAccountName'] = $r['sam'];
        return [
            'sam' => $r['sam'], 'dn' => $r['dn'], 'enabled' => (bool) $r['enabled'], 'attrs' => $out,
            'created' => $r['created'], 'changed' => $r['changed'], 'last_logon' => $r['last_logon'],
            'groups' => json_decode($r['groups_'], true) ?: [],
        ];
    }

    public function isSamTaken(string $sam, string $exceptDn): bool
    {
        return (int) Db::val('SELECT COUNT(*) FROM demo_ad_users WHERE LOWER(sam) = LOWER(?) AND dn <> ?', [$sam, $exceptDn]) > 0;
    }

    public function update(string $dn, array $changes): void
    {
        $r = Db::one('SELECT * FROM demo_ad_users WHERE dn = ?', [$dn]);
        if (!$r) {
            throw new DirectoryException('Objeto não encontrado no diretório.');
        }
        $attrs = json_decode($r['attrs'], true) ?: [];
        $sam = $r['sam'];
        foreach ($changes as $k => $v) {
            if (!isset(AttributeCatalog::FIELDS[$k])) {
                throw new DirectoryException("Atributo {$k} não permitido.");
            }
            if ($k === 'sAMAccountName') {
                $sam = $v;
            }
            $attrs[$k] = $v;
        }
        if (isset($changes['displayName']) || isset($changes['sAMAccountName'])) {
            // o DN muda apenas com renomear o CN; aqui mantemos o DN (igual ao AD ao editar só atributos)
        }
        $attrs['sAMAccountName'] = $sam;
        Db::exec('UPDATE demo_ad_users SET sam = ?, attrs = ?, changed = NOW() WHERE dn = ?', [$sam, json_encode($attrs, JSON_UNESCAPED_UNICODE), $dn]);
    }

    public function stats(): array
    {
        $r = Db::one('SELECT COUNT(*) t, SUM(enabled = 1) e FROM demo_ad_users');
        return ['total' => (int) $r['t'], 'enabled' => (int) $r['e'], 'disabled' => (int) $r['t'] - (int) $r['e']];
    }

    private static function emptyAttr(string $attr): string
    {
        $path = '$."' . $attr . '"';
        return "(JSON_EXTRACT(attrs, '{$path}') IS NULL OR JSON_UNQUOTE(JSON_EXTRACT(attrs, '{$path}')) IN ('', 'null'))";
    }

    public function quality(array $attrs): array
    {
        $missing = [];
        foreach (array_intersect($attrs, AttributeCatalog::keys()) as $a) {
            $missing[$a] = (int) Db::val('SELECT COUNT(*) FROM demo_ad_users WHERE enabled = 1 AND ' . self::emptyAttr($a));
        }
        return ['total' => (int) Db::val('SELECT COUNT(*) FROM demo_ad_users WHERE enabled = 1'), 'missing' => $missing];
    }

    public function searchMissing(string $attr, int $limit = 500): array
    {
        if (!in_array($attr, AttributeCatalog::keys(), true)) {
            return ['rows' => [], 'truncated' => false];
        }
        $rows = Db::all('SELECT sam FROM demo_ad_users WHERE enabled = 1 AND ' . self::emptyAttr($attr) . ' ORDER BY JSON_UNQUOTE(JSON_EXTRACT(attrs, "$.displayName")) LIMIT ' . ($limit + 1));
        return ['rows' => array_map(fn($r) => $this->find($r['sam']), array_slice($rows, 0, $limit)), 'truncated' => count($rows) > $limit];
    }

    public function ping(): bool
    {
        return true;
    }
}
