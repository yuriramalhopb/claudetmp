<?php
declare(strict_types=1);

namespace Lnk\Nucleo;

use Lnk\Acesso\RegistroAcessos;
use Lnk\Auditoria\Auditoria;
use Lnk\Auth\{Autenticacao, Usuarios};
use Lnk\Controle;
use Lnk\Links\{GeradorChave, Links, Regras, ServicoLink};
use Lnk\Rede\IpCliente;
use Throwable;

/** Monta os objetos e direciona cada requisição ao controller. */
final class App
{
    public readonly Banco $banco;
    public readonly Requisicao $req;
    public readonly Sessao $sessao;
    public readonly IpCliente $ip;
    public readonly Visao $visao;
    public readonly Auditoria $auditoria;
    public readonly Usuarios $usuarios;
    public readonly Autenticacao $auth;
    public readonly Links $links;
    public readonly Regras $regras;
    public readonly ServicoLink $servicoLink;
    public readonly RegistroAcessos $acessos;

    public function __construct(public readonly Config $config, ?Requisicao $req = null)
    {
        date_default_timezone_set($config->get('TIMEZONE', 'America/Sao_Paulo'));

        $this->req    = $req ?? Requisicao::atual();
        $this->banco  = new Banco($config);
        $this->sessao = new Sessao($config);
        $this->ip     = new IpCliente(
            $this->req->servidor('REMOTE_ADDR'),
            $this->req->servidor('HTTP_X_FORWARDED_FOR'),
            $config->get('PROXIES_CONFIAVEIS')
        );
        $this->auditoria   = new Auditoria($this->banco, $this->ip, $this->req);
        $this->usuarios    = new Usuarios($this->banco);
        $this->auth        = new Autenticacao($this->usuarios, $this->sessao, $this->auditoria, $this->ip);
        $this->links       = new Links($this->banco);
        $this->regras      = new Regras($this->banco, $this->auditoria);
        $this->servicoLink = new ServicoLink(
            $this->links, $this->regras, new GeradorChave($this->banco), $this->auditoria, $this->ip, $config
        );
        $this->acessos = new RegistroAcessos($this->banco, $this->links);
        $this->visao   = new Visao($config, $this->sessao, $this->auth, $this->ip, $this->req);
    }

    public function executar(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'none'");

        try {
            $this->rotear();
        } catch (ErroHttp $ex) {
            $this->visao->mensagem($ex->titulo, $ex->getMessage(), $ex->status);
        } catch (Throwable $ex) {
            error_log('lnk: ' . $ex);
            http_response_code(503);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Serviço temporariamente indisponível.';
        }
    }

    private function rotear(): void
    {
        $caminho = $this->req->caminho();
        $base = $this->config->caminhoBase();
        if ($base !== '' && str_starts_with($caminho, $base)) {
            $caminho = substr($caminho, strlen($base));
        }
        $rota = trim($caminho, '/');

        if ($rota === 'robots.txt') {
            header('Content-Type: text/plain');
            echo "User-agent: *\nDisallow:\n";
            return;
        }
        if ($rota === 'favicon.ico') {
            http_response_code(204);
            return;
        }

        // Só "" e "_/..." são telas do sistema; todo o resto é URL curta.
        if (!in_array($rota, ['', 'index.php', '_'], true) && !str_starts_with($rota, '_/')) {
            // "chave+" abria as estatísticas no sistema antigo.
            if (preg_match('/^(.+?)\+(all)?$/', $rota, $m)) {
                $this->visao->ir($this->config->url('_/url', ['k' => $m[1]]));
                return;
            }
            (new Controle\RedirecionarController($this))->redirecionar($rota);
            return;
        }

        $redes = $this->config->get('REDES_PERMITIDAS');
        if ($redes !== '' && !IpCliente::naLista($this->ip->ip, $redes)) {
            throw new ErroHttp(403, 'Acesso restrito', 'Esta área só é acessível pela rede interna.');
        }

        $this->sessao->iniciar();
        header('Cache-Control: no-store');

        [$classe, $metodo, $livre] = match ($rota) {
            '', 'index.php'  => [Controle\EncurtarController::class, 'formulario', false],
            '_', '_/painel'  => [Controle\PainelController::class, 'indice', false],
            '_/login'        => [Controle\ContaController::class, 'login', true],
            '_/logout'       => [Controle\ContaController::class, 'logout', true],
            '_/senha'        => [Controle\ContaController::class, 'senha', false],
            '_/urls'         => [Controle\UrlController::class, 'lista', false],
            '_/url'          => [Controle\UrlController::class, 'detalhe', false],
            '_/acessos'      => [Controle\AcessoController::class, 'lista', false],
            '_/acessos.csv'  => [Controle\AcessoController::class, 'csv', false],
            '_/auditoria'    => [Controle\AuditoriaController::class, 'lista', false],
            '_/usuarios'     => [Controle\UsuarioController::class, 'lista', false],
            default          => throw new ErroHttp(404, 'Página não encontrada'),
        };

        if (!$livre && !$this->auth->usuario()) {
            $this->visao->ir($this->config->url('_/login'));
            return;
        }
        if ($this->req->ehPost()) {
            $this->sessao->csrfConferir($this->req->post('csrf'));
        }
        (new $classe($this))->$metodo();
    }
}
