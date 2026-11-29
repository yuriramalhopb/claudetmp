<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Cpf;
use RuntimeException;

/**
 * Consulta nome e data de nascimento de um CPF em um provedor autorizado.
 *
 * Não existe consulta pública e gratuita de CPF: os dados vêm da Receita Federal por meio de
 * serviços contratados (ex.: API "Consulta CPF" do Serpro, que é o padrão aqui). Configure
 * CPF_LOOKUP_URL e CPF_LOOKUP_TOKEN no .env. A URL deve ter o marcador {cpf}.
 *
 * Resposta esperada (formato do Serpro):
 *   {"ni":"40442820135","nome":"Nome Completo","nascimento":"25091977","situacao":{"codigo":"0","descricao":"Regular"}}
 * O JSON aceita também "nascimento" como "dd/mm/aaaa" ou "aaaa-mm-dd".
 */
final class CpfLookup
{
    /** @var callable(string, string): array{0:int,1:string}  (url, token) => [status HTTP, corpo] */
    private $http;

    /** Detalhe técnico do último erro do provedor (para o log; nunca vai para o usuário). */
    public ?string $lastError = null;

    /** @param string|\Closure(bool): string $token token fixo, ou função que entrega o token (true = renovar) */
    public function __construct(private readonly string $url, private readonly mixed $token, ?callable $http = null, private readonly int $timeout = 10)
    {
        $this->http = $http ?? [$this, 'curl'];
    }

    private function token(bool $refresh = false): string
    {
        return $this->token instanceof \Closure ? (string) ($this->token)($refresh) : (string) $this->token;
    }

    public function isConfigured(): bool
    {
        return $this->url !== '' && ($this->token instanceof \Closure || $this->token !== '') && str_contains($this->url, '{cpf}') && str_starts_with($this->url, 'https://');
    }

    /**
     * @return array{cpf:string,name:string,birth_date:?string,situation:string,regular:bool}
     * @throws RuntimeException com mensagem segura para mostrar ao usuário
     */
    public function lookup(string $cpf): array
    {
        $cpf = Cpf::digits($cpf);
        if (!Cpf::isValid($cpf)) {
            throw new RuntimeException('CPF inválido.');
        }
        if (!$this->isConfigured()) {
            throw new RuntimeException('Consulta de CPF não configurada.');
        }
        $url = str_replace('{cpf}', $cpf, $this->url);
        $this->lastError = null;
        [$status, $body] = ($this->http)($url, $this->token());
        if (($status === 401 || $status === 403) && $this->token instanceof \Closure) {
            // token vencido antes da hora: renova uma vez e tenta de novo
            [$status, $body] = ($this->http)($url, $this->token(true));
        }
        if ($status < 200 || $status >= 300) {
            $this->lastError = "HTTP {$status}: " . mb_substr($body, 0, 300);
        }

        if ($status === 404) {
            throw new RuntimeException('CPF não encontrado na base da Receita Federal.');
        }
        if ($status === 401 || $status === 403) {
            throw new RuntimeException('Consulta de CPF indisponível no momento (credencial recusada pelo provedor).');
        }
        if ($status === 429) {
            throw new RuntimeException('Consulta de CPF indisponível no momento (limite do provedor). Tente mais tarde.');
        }
        $json = json_decode($body, true);
        if ($status < 200 || $status >= 300 || !is_array($json)) {
            throw new RuntimeException('Não foi possível consultar o CPF agora. Preencha os dados manualmente.');
        }
        return $this->parse($cpf, $json);
    }

    private function parse(string $cpf, array $json): array
    {
        $name = trim((string) ($json['nome'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('O provedor não retornou o nome para este CPF.');
        }
        $situation = $json['situacao']['descricao'] ?? $json['situacao'] ?? '';
        $situation = is_string($situation) ? trim($situation) : '';
        return [
            'cpf' => $cpf,
            'name' => mb_convert_case(mb_strtolower($name), MB_CASE_TITLE),
            'birth_date' => self::parseDate((string) ($json['nascimento'] ?? '')),
            'situation' => $situation,
            // sem informação de situação, não bloqueia; com informação, só "Regular" é aceito
            'regular' => $situation === '' || mb_strtolower($situation) === 'regular',
        ];
    }

    /** "25091977", "25/09/1977" ou "1977-09-25" => "1977-09-25" (ou null se não for uma data real). */
    public static function parseDate(string $raw): ?string
    {
        $raw = trim($raw);
        foreach (['dmY' => '/^\d{8}$/', 'd/m/Y' => '#^\d{2}/\d{2}/\d{4}$#', 'Y-m-d' => '/^\d{4}-\d{2}-\d{2}$/'] as $format => $pattern) {
            if (preg_match($pattern, $raw)) {
                $d = \DateTimeImmutable::createFromFormat('!' . $format, $raw);
                if ($d !== false && $d->format($format) === $raw) {
                    return $d->format('Y-m-d');
                }
            }
        }
        return null;
    }

    /** @return array{0:int,1:string} */
    private function curl(string $url, string $token): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: Bearer ' . $token],
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return [$status, is_string($body) ? $body : ''];
    }
}
