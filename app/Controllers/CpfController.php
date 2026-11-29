<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\CpfLookup;
use App\Services\SerproToken;
use App\Support\Cpf;

/**
 * POST /cpf/consultar — usado pelo botão "Buscar dados" do cadastro.
 * Valida os dígitos (de graça) e, se houver provedor configurado, traz nome e nascimento.
 */
final class CpfController extends Controller
{
    /** Quanto tempo o resultado da consulta vale para o cadastro (segundos). */
    public const TTL = 900;

    public function lookup(Request $request): Response
    {
        $cpf = Cpf::digits($request->input('cpf'));
        if (!Cpf::isValid($cpf)) {
            return Response::json(['valid' => false, 'message' => 'CPF inválido. Confira os números.'], 422);
        }

        $lookup = self::service($this->app);
        if (!$lookup->isConfigured()) {
            return Response::json(['valid' => true, 'found' => false, 'message' => 'CPF válido. Preencha o restante dos dados.']);
        }

        // cada consulta custa dinheiro e expõe dado pessoal: limite por IP
        $key = 'cpf-lookup:' . $request->ip();
        if (!$this->app->limiter->attempt($key, 10, 3600)) {
            return Response::json(['valid' => true, 'found' => false, 'message' => 'Muitas consultas. Tente de novo mais tarde ou preencha manualmente.'], 429);
        }

        try {
            $data = $lookup->lookup($cpf);
        } catch (\RuntimeException $e) {
            if ($lookup->lastError !== null) {
                $this->app->logger->error('Consulta de CPF falhou', ['cpf' => Cpf::mask($cpf), 'provedor' => $lookup->lastError]);
            }
            return Response::json(['valid' => true, 'found' => false, 'message' => $e->getMessage()]);
        }
        if (!$data['regular']) {
            $this->app->audit('cpf_irregular', 'Consulta de ' . Cpf::mask($cpf) . ': ' . $data['situation']);
            return Response::json(['valid' => true, 'found' => false, 'message' => 'Este CPF não está regular na Receita Federal (' . $data['situation'] . ').']);
        }

        // o cadastro só confia em nome/nascimento que vieram daqui (não no que o navegador enviar depois)
        $this->session->set('cpf_lookup', ['cpf' => $cpf, 'name' => $data['name'], 'birth_date' => $data['birth_date'], 'at' => time()]);
        return Response::json([
            'valid' => true,
            'found' => true,
            'name' => $data['name'],
            'birth_date' => $data['birth_date'],
            'message' => 'Dados encontrados. Confira se são seus.',
        ]);
    }

    public static function service(\App\Core\App $app): CpfLookup
    {
        $key = (string) $app->config->get('cpf.lookup_key', '');
        $secret = (string) $app->config->get('cpf.lookup_secret', '');
        if ($key !== '' && $secret !== '') {
            // com Consumer Key/Secret o token é pedido e renovado sozinho (dura ~1 h)
            $tokens = new SerproToken($key, $secret, (string) $app->config->get('cpf.token_url'), BASE_PATH . '/storage/private/cpf-token.json');
            return new CpfLookup((string) $app->config->get('cpf.lookup_url', ''), static fn (bool $refresh): string => $tokens->get($refresh));
        }
        return new CpfLookup((string) $app->config->get('cpf.lookup_url', ''), (string) $app->config->get('cpf.lookup_token', ''));
    }
}
