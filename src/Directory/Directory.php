<?php
declare(strict_types=1);

namespace App\Directory;

interface Directory
{
    /** Valida login+senha NO AD (bind com as credenciais do próprio usuário). Retorna o perfil ou null. */
    public function authenticate(string $login, string $password): ?array;

    /** 'N2' | 'N3' | null — pertencimento (inclusive aninhado) aos grupos configurados. N3 (acesso total) prevalece sobre N2. */
    public function levelOf(string $dn): ?string;

    /** @return array{rows:list<array>,truncated:bool} */
    public function search(string $query, int $limit = 500): array;

    /** Usuário completo (atributos do catálogo + metadados) ou null. */
    public function find(string $sam): ?array;

    public function isSamTaken(string $sam, string $exceptDn): bool;

    /** @param array<string,string> $changes atributo => novo valor ('' = limpar). Lança DirectoryException. */
    public function update(string $dn, array $changes): void;

    /** @return array{total:int,enabled:int,disabled:int} */
    public function stats(): array;

    /**
     * Qualidade do cadastro das contas ATIVAS: quantas estão sem cada atributo.
     * @param list<string> $attrs atributos do catálogo
     * @return array{total:int,missing:array<string,int>}
     */
    public function quality(array $attrs): array;

    /** Contas ativas sem o atributo (vazio ou ausente). @return array{rows:list<array>,truncated:bool} */
    public function searchMissing(string $attr, int $limit = 500): array;

    public function ping(): bool;
}
