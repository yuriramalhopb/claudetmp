<?php
declare(strict_types=1);

namespace Lnk\Nucleo;

use Lnk\Auth\Autenticacao;
use Lnk\Rede\IpCliente;

/** Renderiza os arquivos de app/views; dentro deles, $this é esta classe. */
final class Visao
{
    public function __construct(
        public readonly Config $config,
        public readonly Sessao $sessao,
        public readonly Autenticacao $auth,
        public readonly IpCliente $ip,
        public readonly Requisicao $req,
    ) {}

    public function render(string $nome, array $dados = [], int $status = 200): void
    {
        http_response_code($status);
        ob_start();
        $this->parcial($nome, $dados);
        $conteudo = ob_get_clean();
        $this->parcial('layout', $dados + ['conteudo' => $conteudo]);
    }

    public function mensagem(string $titulo, string $texto, int $status = 200): void
    {
        $this->render('mensagem', ['titulo' => $titulo, 'texto' => $texto], $status);
    }

    public function json(int $status, array $dados): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function parcial(string $nome, array $dados = []): void
    {
        extract($dados);
        require dirname(__DIR__, 2) . "/views/$nome.php";
    }

    public function ir(string $destino): void
    {
        header('Location: ' . $destino, true, 303);
    }

    public function e(mixed $v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function url(string $rota = '', array $params = []): string
    {
        return $this->config->url($rota, $params);
    }

    public function data(?string $dataHora, bool $comHora = true): string
    {
        return $dataHora ? date($comHora ? 'd/m/Y H:i:s' : 'd/m/Y', strtotime($dataHora)) : '—';
    }

    public function num(int|string|null $n): string
    {
        return number_format((int) $n, 0, ',', '.');
    }

    public function csrf(): string
    {
        return '<input type="hidden" name="csrf" value="' . $this->sessao->csrf() . '">';
    }

    public function linkPagina(int $numero): string
    {
        return '?' . http_build_query(['p' => $numero] + $this->req->todosGet());
    }
}
