<?php
declare(strict_types=1);

namespace App\Directory;

/**
 * Active Directory real via LDAPS.
 * - Login: bind com as credenciais do PRÓPRIO usuário (a senha nunca é guardada).
 * - Leitura/gravação: conta de serviço com permissão delegada só nos atributos do catálogo.
 */
final class LdapDirectory implements Directory
{
    private const CHAIN = '1.2.840.113556.1.4.1941'; // LDAP_MATCHING_RULE_IN_CHAIN (grupos aninhados)
    private const USER_FILTER = '(&(objectCategory=person)(objectClass=user)';
    private const META = ['distinguishedName', 'userAccountControl', 'whenCreated', 'whenChanged', 'lastLogonTimestamp', 'memberOf'];

    private $svc = null;

    private function open()
    {
        if (!extension_loaded('ldap')) {
            throw new DirectoryException('Extensão PHP ldap não instalada.');
        }
        if (!env_bool('LDAP_TLS_VERIFY', true)) {
            putenv('LDAPTLS_REQCERT=never');
        }
        if (env('LDAP_CA_FILE')) {
            ldap_set_option(null, LDAP_OPT_X_TLS_CACERTFILE, (string) env('LDAP_CA_FILE'));
        }
        $host = (string) env('LDAP_HOST');
        $uri = str_contains($host, '://') ? $host : 'ldaps://' . $host . ':' . env('LDAP_PORT', '636');
        $c = ldap_connect($uri);
        if (!$c) {
            throw new DirectoryException('Não foi possível conectar ao controlador de domínio.');
        }
        ldap_set_option($c, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($c, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($c, LDAP_OPT_NETWORK_TIMEOUT, 5);
        ldap_set_option($c, LDAP_OPT_TIMELIMIT, 15);
        return $c;
    }

    private function svc()
    {
        if ($this->svc === null) {
            $c = $this->open();
            if (!@ldap_bind($c, (string) env('LDAP_SERVICE_USER'), (string) env('LDAP_SERVICE_PASS'))) {
                throw new DirectoryException('Falha no bind da conta de serviço: ' . ldap_error($c));
            }
            $this->svc = $c;
        }
        return $this->svc;
    }

    private function base(): string
    {
        return (string) (env('LDAP_USERS_DN') ?: env('LDAP_BASE_DN'));
    }

    private static function esc(string $v): string
    {
        return ldap_escape($v, '', LDAP_ESCAPE_FILTER);
    }

    /** @return list<array> */
    private function query(string $filter, int $limit = 0, ?string $base = null, bool $readOnlyBase = false): array
    {
        $attrs = array_merge(AttributeCatalog::keys(), self::META);
        $fn = $readOnlyBase ? 'ldap_read' : 'ldap_search';
        $res = @$fn($this->svc(), $base ?? $this->base(), $filter, $attrs, 0, $limit);
        if ($res === false) {
            throw new DirectoryException('Erro na consulta LDAP: ' . ldap_error($this->svc()));
        }
        $entries = ldap_get_entries($this->svc(), $res);
        $out = [];
        for ($i = 0; $i < ($entries['count'] ?? 0); $i++) {
            $out[] = $this->parse($entries[$i]);
        }
        return $out;
    }

    private function parse(array $e): array
    {
        $attrs = [];
        foreach (AttributeCatalog::keys() as $k) {
            $v = (string) ($e[strtolower($k)][0] ?? '');
            $attrs[$k] = str_replace("\r\n", "\n", $v);
        }
        $uac = (int) ($e['useraccountcontrol'][0] ?? 0);
        $groups = [];
        for ($i = 0; $i < (int) ($e['memberof']['count'] ?? 0); $i++) {
            if (preg_match('/^CN=([^,]+)/i', $e['memberof'][$i], $m)) {
                $groups[] = stripslashes($m[1]);
            }
        }
        $ts = (int) ($e['lastlogontimestamp'][0] ?? 0);
        return [
            'sam' => $attrs['sAMAccountName'], 'dn' => $e['dn'], 'enabled' => !($uac & 2), 'attrs' => $attrs,
            'created' => self::adTime($e['whencreated'][0] ?? null),
            'changed' => self::adTime($e['whenchanged'][0] ?? null),
            'last_logon' => $ts > 0 ? date('Y-m-d H:i:s', intdiv($ts, 10000000) - 11644473600) : null,
            'groups' => $groups,
        ];
    }

    private static function adTime(?string $v): ?string
    {
        if (!$v || !preg_match('/^(\d{14})/', $v, $m)) {
            return null;
        }
        $d = \DateTime::createFromFormat('YmdHis', $m[1], new \DateTimeZone('UTC'));
        return $d ? $d->setTimezone(new \DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i:s') : null;
    }

    public function authenticate(string $login, string $password): ?array
    {
        if ($login === '' || $password === '' || strlen($login) > 256) {
            return null; // senha vazia viraria bind anônimo e "passaria"
        }
        $e = self::esc($login);
        $rows = $this->query(self::USER_FILTER . "(|(sAMAccountName={$e})(userPrincipalName={$e})))", 2);
        if (count($rows) !== 1 || !$rows[0]['enabled']) {
            return null;
        }
        $c = $this->open();
        $ok = @ldap_bind($c, $rows[0]['dn'], $password);
        @ldap_unbind($c);
        return $ok ? $rows[0] : null;
    }

    public function levelOf(string $dn): ?string
    {
        foreach (['N3' => 'LDAP_GROUP_N3', 'N2' => 'LDAP_GROUP_N2'] as $level => $envKey) {
            $group = (string) env($envKey);
            if ($group === '') {
                continue;
            }
            $res = @ldap_read($this->svc(), $dn, '(memberOf:' . self::CHAIN . ':=' . self::esc($group) . ')', ['distinguishedName']);
            if ($res && ldap_count_entries($this->svc(), $res) > 0) {
                return $level;
            }
        }
        return null;
    }

    public function search(string $query, int $limit = 500): array
    {
        $q = self::esc($query);
        $f = $q === ''
            ? self::USER_FILTER . ')'
            : self::USER_FILTER . "(|(displayName=*{$q}*)(sAMAccountName=*{$q}*)(mail=*{$q}*)(department=*{$q}*)(title=*{$q}*)))";
        $rows = $this->query($f, $limit + 1);
        usort($rows, static fn($a, $b) => strcasecmp($a['attrs']['displayName'], $b['attrs']['displayName']));
        return ['rows' => array_slice($rows, 0, $limit), 'truncated' => count($rows) > $limit];
    }

    public function find(string $sam): ?array
    {
        return $this->query(self::USER_FILTER . '(sAMAccountName=' . self::esc($sam) . '))', 2)[0] ?? null;
    }

    public function isSamTaken(string $sam, string $exceptDn): bool
    {
        foreach ($this->query('(sAMAccountName=' . self::esc($sam) . ')', 5, (string) env('LDAP_BASE_DN')) as $r) {
            if (strcasecmp($r['dn'], $exceptDn) !== 0) {
                return true;
            }
        }
        return false;
    }

    public function update(string $dn, array $changes): void
    {
        $mods = [];
        foreach ($changes as $attr => $value) {
            if (!isset(AttributeCatalog::FIELDS[$attr])) {
                throw new DirectoryException("Atributo {$attr} não permitido.");
            }
            $mods[] = $value === ''
                ? ['attrib' => $attr, 'modtype' => LDAP_MODIFY_BATCH_REMOVE_ALL]
                : ['attrib' => $attr, 'modtype' => LDAP_MODIFY_BATCH_REPLACE, 'values' => [str_replace("\n", "\r\n", $value)]];
        }
        if (!$mods) {
            return;
        }
        if (!@ldap_modify_batch($this->svc(), $dn, $mods)) {
            throw new DirectoryException('O AD recusou a alteração: ' . ldap_error($this->svc()) . ' (código ' . ldap_errno($this->svc()) . ')');
        }
    }

    /** Contagem paginada (o AD limita 1000 objetos por consulta sem paginação). */
    private function countFilter(string $filter): int
    {
        $c = $this->svc();
        $cookie = '';
        $n = 0;
        do {
            $res = @ldap_search($c, $this->base(), $filter, ['cn'], 1, -1, -1, LDAP_DEREF_NEVER,
                [['oid' => LDAP_CONTROL_PAGEDRESULTS, 'iscritical' => false, 'value' => ['size' => 500, 'cookie' => $cookie]]]);
            if (!$res) {
                return $n;
            }
            $n += ldap_count_entries($c, $res);
            ldap_parse_result($c, $res, $code, $matched, $msg, $refs, $ctrls);
            $cookie = $ctrls[LDAP_CONTROL_PAGEDRESULTS]['value']['cookie'] ?? '';
        } while ($cookie !== '');
        return $n;
    }

    private const ENABLED = '(!(userAccountControl:1.2.840.113556.1.4.803:=2))';

    public function stats(): array
    {
        $enabled = $this->countFilter(self::USER_FILTER . self::ENABLED . ')');
        $disabled = $this->countFilter(self::USER_FILTER . '(userAccountControl:1.2.840.113556.1.4.803:=2))');
        return ['total' => $enabled + $disabled, 'enabled' => $enabled, 'disabled' => $disabled];
    }

    public function quality(array $attrs): array
    {
        $missing = [];
        foreach (array_intersect($attrs, AttributeCatalog::keys()) as $a) {
            $missing[$a] = $this->countFilter(self::USER_FILTER . self::ENABLED . "(!({$a}=*)))");
        }
        return ['total' => $this->countFilter(self::USER_FILTER . self::ENABLED . ')'), 'missing' => $missing];
    }

    public function searchMissing(string $attr, int $limit = 500): array
    {
        if (!in_array($attr, AttributeCatalog::keys(), true)) {
            return ['rows' => [], 'truncated' => false];
        }
        $rows = $this->query(self::USER_FILTER . self::ENABLED . "(!({$attr}=*)))", $limit + 1);
        usort($rows, static fn($a, $b) => strcasecmp($a['attrs']['displayName'], $b['attrs']['displayName']));
        return ['rows' => array_slice($rows, 0, $limit), 'truncated' => count($rows) > $limit];
    }

    public function ping(): bool
    {
        try {
            $this->svc();
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
