<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Totp;
use App\Models\ApiToken;
use App\Models\User;
use App\Services\TrailImporter;

/**
 * API do app "Ducks GPS". Não usa cookies nem sessão: o app se identifica com o
 * cabeçalho X-Ducks-Token, por isso estas rotas não passam pela verificação CSRF.
 */
final class ApiController extends Controller
{
    private const MAX_BODY = 8 * 1024 * 1024;

    public function login(Request $request): Response
    {
        $this->throttle('api-login', 30, 900);
        $data = $this->json();
        $email = is_string($data['email'] ?? null) ? $data['email'] : '';
        $password = is_string($data['password'] ?? null) ? $data['password'] : '';
        $check = $this->auth->verifyCredentials($email, $password, $request->ip());
        if (!$check['ok']) {
            return Response::json(['error' => $check['error']], 401);
        }
        $user = $check['user'];
        if ($user['status'] !== 'approved') {
            return Response::json(['error' => 'Seu cadastro ainda está aguardando aprovação.'], 403);
        }
        if (!empty($user['totp_enabled_at'])) {
            $code = is_string($data['code'] ?? null) ? trim($data['code']) : '';
            if ($code === '') {
                return Response::json(['error' => 'Digite o código de 6 dígitos do autenticador.', 'need_code' => true], 401);
            }
            if (!$this->app->limiter->attempt('2fa:' . $user['id'], 5, 900)) {
                return Response::json(['error' => 'Muitas tentativas. Aguarde 15 minutos.', 'need_code' => true], 429);
            }
            $step = Totp::verify(
                $this->app->crypto()->decrypt((string) $user['totp_secret']),
                $code,
                $user['totp_last_step'] !== null ? (int) $user['totp_last_step'] : null
            );
            if ($step === null) {
                return Response::json(['error' => 'Código inválido.', 'need_code' => true], 401);
            }
            $this->app->model(User::class)->setTotpStep((int) $user['id'], $step);
        }
        $device = is_string($data['device'] ?? null) ? $data['device'] : '';
        $token = $this->app->model(ApiToken::class)->issue($user, $device);
        $this->app->model(\App\Models\AuditLog::class)->record((int) $user['id'], 'app_login', mb_substr($device, 0, 80), $request->ip());
        return Response::json(['token' => $token, 'name' => display_name($user)]);
    }

    public function logout(Request $request): Response
    {
        $this->app->model(ApiToken::class)->revoke((string) $request->header('X-Ducks-Token'));
        return Response::json(['ok' => true]);
    }

    /** Recebe uma gravação do app (JSON com os pontos). */
    public function upload(Request $request): Response
    {
        $user = $this->user($request);
        $data = $this->json();
        $clientId = $this->clientId($data['client_id'] ?? null);
        if (!is_array($data['points'] ?? null)) {
            return Response::json(['error' => 'Gravação sem pontos.'], 422);
        }
        try {
            $id = (new TrailImporter($this->app))->fromPoints(
                $user,
                is_string($data['name'] ?? null) ? $data['name'] : '',
                '',
                $data['points'],
                'app',
                $clientId
            );
        } catch (\RuntimeException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        }
        return $this->created($id);
    }

    /** Recebe um arquivo GPX compartilhado com o app a partir de outro aplicativo. */
    public function uploadGpx(Request $request): Response
    {
        $user = $this->user($request);
        $body = $this->body();
        $tmp = (string) tempnam(sys_get_temp_dir(), 'gpx');
        try {
            file_put_contents($tmp, $body);
            $id = (new TrailImporter($this->app))->fromGpx($user, $request->query('name'), '', $tmp, $this->clientId($request->query('client_id')));
        } catch (\RuntimeException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        } finally {
            @unlink($tmp);
        }
        return $this->created($id);
    }

    private function created(int $id): Response
    {
        return Response::json(['id' => $id, 'url' => $this->app->config->get('app.url') . '/trilhas-gravadas/' . $id], 201);
    }

    private function user(Request $request): array
    {
        $user = $this->app->model(ApiToken::class)->user((string) $request->header('X-Ducks-Token'));
        if ($user === null) {
            throw new HttpException(401, 'Sessão do app expirada. Entre novamente.');
        }
        if ($user['status'] !== 'approved') {
            throw new HttpException(403, 'Seu cadastro ainda está aguardando aprovação.');
        }
        if (!$this->app->limiter->attempt('api-upload:' . $user['id'], 30, 3600)) {
            throw new HttpException(429);
        }
        return $user;
    }

    private function body(): string
    {
        $body = (string) file_get_contents('php://input', false, null, 0, self::MAX_BODY + 1);
        if ($body === '' || strlen($body) > self::MAX_BODY) {
            throw new HttpException(413, 'Envio vazio ou grande demais.');
        }
        return $body;
    }

    private function json(): array
    {
        $data = json_decode($this->body(), true, 8);
        if (!is_array($data)) {
            throw new HttpException(400);
        }
        return $data;
    }

    private function clientId(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^[a-f0-9-]{36}$/i', $value) ? strtolower($value) : null;
    }
}
