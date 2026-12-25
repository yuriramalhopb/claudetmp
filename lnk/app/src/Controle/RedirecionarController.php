<?php
declare(strict_types=1);

namespace Lnk\Controle;

use Throwable;

final class RedirecionarController extends Controller
{
    public function redirecionar(string $keyword): void
    {
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');

        $link = $this->app->links->buscar($keyword);
        if (!$link) {
            $this->app->visao->mensagem('Endereço não encontrado', 'Esta URL curta não existe.', 404);
            return;
        }

        // Se a consulta de bloqueio falhar, a exceção sobe: nunca libera sem conferir.
        if ($regra = $this->app->regras->vigente($link['keyword'])) {
            $bloqueada = $regra['tipo'] === 'bloqueio';
            $this->app->auditoria->registrar($bloqueada ? 'acesso_bloqueado' : 'acesso_inativo', $link['keyword']);
            $bloqueada
                ? $this->app->visao->mensagem('URL bloqueada', 'Este endereço foi bloqueado pelo administrador.', 403)
                : $this->app->visao->mensagem('URL inativa', 'Este endereço não está mais disponível.', 410);
            return;
        }

        if ($this->app->req->metodo() !== 'HEAD') {
            try {
                $this->app->acessos->registrar($link['keyword'], $this->app->ip, $this->app->req);
            } catch (Throwable $ex) {
                // Falha no registro não derruba o redirecionamento, mas fica no log do servidor.
                error_log('lnk: falha ao registrar acesso: ' . $ex->getMessage());
            }
        }

        // 302 (e não 301): o navegador não guarda, então bloqueio vale na hora e todo acesso é contado.
        header('Location: ' . str_replace(["\r", "\n", "\0"], '', $link['url']), true, 302);
    }
}
