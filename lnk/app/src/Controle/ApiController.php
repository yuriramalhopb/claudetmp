<?php
declare(strict_types=1);

namespace Lnk\Controle;

use Lnk\Nucleo\{DominioExterno, ErroHttp, ErroValidacao};

/** API para outros sistemas. Autenticação: Authorization: Bearer <token>. */
final class ApiController extends Controller
{
    public function encurtar(): void
    {
        if (!$this->app->req->ehPost()) {
            throw new ErroHttp(405, 'Método não permitido', 'Use POST.');
        }
        $this->autenticar();
        $dados = $this->app->req->dados();
        try {
            $chave = $this->app->servicoLink->criar(
                $dados['url'] ?? '',
                $dados['keyword'] ?? '',
                $dados['titulo'] ?? '',
                $dados['valida_ate'] ?? '',
                ($dados['confirmar'] ?? '') === '1'
            );
        } catch (DominioExterno $ex) {
            $this->json(422, ['erro' => $ex->getMessage(), 'confirmar' => 'envie confirmar=1']);
            return;
        } catch (ErroValidacao $ex) {
            $this->json(422, ['erro' => $ex->getMessage()]);
            return;
        }
        $this->json(201, ['keyword' => $chave, 'shorturl' => $this->app->config->urlCurta($chave)]);
    }

    public function consultar(): void
    {
        $this->autenticar();
        $link = $this->app->links->buscar($this->app->req->get('k'))
            ?? throw new ErroHttp(404, 'Não encontrada', 'Essa URL curta não existe.');
        $regra = $this->app->regras->vigente($link['keyword']);
        $this->json(200, [
            'keyword'  => $link['keyword'],
            'shorturl' => $this->app->config->urlCurta($link['keyword']),
            'url'      => $link['url'],
            'titulo'   => $link['title'],
            'criada'   => $link['timestamp'],
            'acessos'  => (int) $link['clicks'],
            'situacao' => $regra ? ($regra['tipo'] === 'bloqueio' ? 'bloqueada' : 'inativa') : 'ativa',
        ]);
    }

    private function autenticar(): void
    {
        $token = $this->app->req->tokenApi();
        $t = $token !== '' ? $this->app->tokens->autenticar($token) : null;
        if (!$t) {
            throw new ErroHttp(401, 'Não autorizado', 'Token ausente, inválido ou desativado.');
        }
        $this->app->auditoria->usuario = 'api:' . $t['nome'];
    }

    private function json(int $status, array $dados): void
    {
        $this->app->visao->json($status, $dados);
    }
}
