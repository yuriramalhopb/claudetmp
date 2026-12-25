<?php
declare(strict_types=1);

namespace Lnk\Controle;

use Lnk\Nucleo\ErroHttp;

/** QR code de uma URL curta em SVG, para material impresso. */
final class QrController extends Controller
{
    public function baixar(): void
    {
        $link = $this->app->links->buscar($this->app->req->get('k')) ?? throw new ErroHttp(404, 'URL não encontrada');
        require_once __DIR__ . '/../../lib/phpqrcode/qrlib.php';
        $svg = \QRcode::svg($this->app->config->urlCurta($link['keyword']), 'qr', false, QR_ECLEVEL_M, 1024);
        // Fundo branco, para o código continuar legível sobre qualquer cor.
        $svg = preg_replace('/(<svg[^>]*viewBox="(-?\d+) (-?\d+) (\d+) (\d+)"[^>]*>)/', '$1<rect x="$2" y="$3" width="$4" height="$5" fill="#ffffff"/>', $svg, 1);

        header('Content-Type: image/svg+xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="qr-' . preg_replace('/[^A-Za-z0-9_-]/', '_', $link['keyword']) . '.svg"');
        echo $svg;
    }
}
