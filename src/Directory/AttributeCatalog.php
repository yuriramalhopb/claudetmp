<?php
declare(strict_types=1);

namespace App\Directory;

/**
 * Lista branca dos atributos que o sistema consegue ler/alterar.
 * Qualquer atributo fora daqui é ignorado, mesmo que venha no POST.
 */
final class AttributeCatalog
{
    public const FIELDS = [
        'givenName'           => ['label' => 'Nome',                      'section' => 'Identidade',  'max' => 64,   'type' => 'text', 'required' => true],
        'sn'                  => ['label' => 'Sobrenome',                 'section' => 'Identidade',  'max' => 64,   'type' => 'text', 'required' => true],
        'displayName'         => ['label' => 'Nome de exibição',          'section' => 'Identidade',  'max' => 256,  'type' => 'text', 'required' => true],
        'initials'            => ['label' => 'Iniciais',                  'section' => 'Identidade',  'max' => 6,    'type' => 'text'],
        'sAMAccountName'      => ['label' => 'Logon (sAMAccountName)',    'section' => 'Conta',       'max' => 20,   'type' => 'sam',   'required' => true, 'sensitive' => true],
        'userPrincipalName'   => ['label' => 'UPN (logon@domínio)',       'section' => 'Conta',       'max' => 256,  'type' => 'upn',   'required' => true, 'sensitive' => true],
        'mail'                => ['label' => 'E-mail',                    'section' => 'Conta',       'max' => 256,  'type' => 'email'],
        'telephoneNumber'     => ['label' => 'Telefone',                  'section' => 'Contato',     'max' => 32,   'type' => 'phone'],
        'mobile'              => ['label' => 'Celular',                   'section' => 'Contato',     'max' => 32,   'type' => 'phone'],
        'title'               => ['label' => 'Cargo',                     'section' => 'Organização', 'max' => 128,  'type' => 'text'],
        'department'          => ['label' => 'Departamento',              'section' => 'Organização', 'max' => 64,   'type' => 'text'],
        'company'             => ['label' => 'Empresa',                   'section' => 'Organização', 'max' => 64,   'type' => 'text'],
        'physicalDeliveryOfficeName' => ['label' => 'Escritório',         'section' => 'Organização', 'max' => 128,  'type' => 'text'],
        'employeeID'          => ['label' => 'Matrícula',                 'section' => 'Organização', 'max' => 16,   'type' => 'text'],
        'description'         => ['label' => 'Descrição',                 'section' => 'Organização', 'max' => 1024, 'type' => 'text'],
        'streetAddress'       => ['label' => 'Endereço',                  'section' => 'Endereço',    'max' => 1024, 'type' => 'multiline'],
        'l'                   => ['label' => 'Cidade',                    'section' => 'Endereço',    'max' => 128,  'type' => 'text'],
        'st'                  => ['label' => 'Estado (UF)',               'section' => 'Endereço',    'max' => 2,    'type' => 'uf'],
        'postalCode'          => ['label' => 'CEP',                       'section' => 'Endereço',    'max' => 9,    'type' => 'cep'],
    ];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::FIELDS);
    }

    public static function label(string $key): string
    {
        return self::FIELDS[$key]['label'] ?? $key;
    }

    /** @return array<string,list<string>> seção => atributos */
    public static function sections(): array
    {
        $out = [];
        foreach (self::FIELDS as $k => $f) {
            $out[$f['section']][] = $k;
        }
        return $out;
    }

    public static function normalize(string $key, string $raw): string
    {
        $type = self::FIELDS[$key]['type'] ?? 'text';
        $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $raw) ?? '';
        if ($type === 'multiline') {
            $lines = array_map(static fn($l) => trim(preg_replace('/[ \t]+/', ' ', $l) ?? ''), preg_split('/\R/u', $v) ?: []);
            return trim(implode("\n", $lines));
        }
        $v = trim(preg_replace('/\s+/u', ' ', $v) ?? '');
        return match ($type) {
            'uf' => strtoupper($v),
            'email', 'upn' => $v, // maiúsculas/minúsculas preservadas: o AD é case-insensitive
            'cep' => preg_match('/^\d{8}$/', $v) ? substr($v, 0, 5) . '-' . substr($v, 5) : $v,
            default => $v,
        };
    }

    public static function validate(string $key, string $value): ?string
    {
        $f = self::FIELDS[$key] ?? null;
        if ($f === null) {
            return 'Atributo não permitido.';
        }
        $label = $f['label'];
        if ($value === '') {
            return !empty($f['required']) ? "{$label} é obrigatório." : null;
        }
        if (mb_strlen($value) > $f['max']) {
            return "{$label}: no máximo {$f['max']} caracteres.";
        }
        switch ($f['type']) {
            case 'sam':
                if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,19}$/', $value) || str_ends_with($value, '.')) {
                    return "{$label}: use letras, números, ponto, hífen ou sublinhado (até 20), sem terminar em ponto.";
                }
                break;
            case 'email':
                if (!filter_var($value, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n,;<>]/', $value)) {
                    return "{$label}: endereço inválido.";
                }
                break;
            case 'upn':
                if (!preg_match('/^[^@\s]+@([A-Za-z0-9-]+\.)+[A-Za-z0-9-]{2,}$|^[^@\s]+@[A-Za-z0-9-]+$/', $value)) {
                    return "{$label}: use o formato logon@dominio.";
                }
                $suffixes = array_filter(array_map('trim', explode(',', strtolower((string) env('UPN_SUFFIXES', '')))));
                if ($suffixes && !in_array(strtolower(substr(strrchr($value, '@'), 1)), $suffixes, true)) {
                    return "{$label}: sufixo não permitido (aceitos: " . implode(', ', $suffixes) . ').';
                }
                break;
            case 'phone':
                if (!preg_match('/^[0-9+()\-\s.ext]{6,32}$/i', $value)) {
                    return "{$label}: telefone inválido.";
                }
                break;
            case 'uf':
                if (!in_array($value, ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'], true)) {
                    return "{$label}: sigla de estado inválida.";
                }
                break;
            case 'cep':
                if (!preg_match('/^\d{5}-\d{3}$/', $value)) {
                    return "{$label}: use o formato 00000-000.";
                }
                break;
        }
        return null;
    }
}
