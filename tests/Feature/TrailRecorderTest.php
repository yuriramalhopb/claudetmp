<?php
declare(strict_types=1);

namespace Tests\Feature;

final class TrailRecorderTest extends FeatureTestCase
{
    /** Linha reta para o norte: ~11 m entre pontos, 5 s entre eles. */
    private function points(int $n = 120): array
    {
        $start = (time() - 3600) * 1000;
        $points = [];
        for ($i = 0; $i < $n; $i++) {
            $points[] = [-23.1 + $i * 0.0001, -46.55, 800 + $i, $start + $i * 5000];
        }
        return $points;
    }

    private function api(string $path, string $body, string $token = '', string $type = 'application/json'): array
    {
        $headers = ['Content-Type: ' . $type];
        if ($token !== '') {
            $headers[] = 'X-Ducks-Token: ' . $token;
        }
        $res = file_get_contents(self::$base . $path, false, stream_context_create(['http' => [
            'method' => 'POST', 'header' => implode("\r\n", $headers), 'content' => $body, 'ignore_errors' => true,
        ]]));
        preg_match('#\s(\d{3})#', $http_response_header[0], $m);
        return [(int) $m[1], json_decode((string) $res, true) ?: [], implode("\n", $http_response_header)];
    }

    private function token(string $email): string
    {
        [$status, $data] = $this->api('/api/entrar', json_encode(['email' => $email, 'password' => 'Senha1234', 'device' => 'teste']));
        $this->assertSame(200, $status, 'login do app');
        return (string) $data['token'];
    }

    public function testLoginDoAppNaoUsaSessaoERecusaSenhaErrada(): void
    {
        $this->member('app1@teste.local');
        [$status, $data] = $this->api('/api/entrar', json_encode(['email' => 'app1@teste.local', 'password' => 'errada']));
        $this->assertSame(401, $status);
        $this->assertTrue(empty($data['token']));
        [$status, $data, $headers] = $this->api('/api/entrar', json_encode(['email' => 'app1@teste.local', 'password' => 'Senha1234']));
        $this->assertSame(200, $status);
        $this->assertSame(64, strlen($data['token']));
        $this->assertNotContains('Set-Cookie', $headers, 'API sem cookies');
        [$status] = $this->api('/api/trilhas', '{}', str_repeat('a', 64));
        $this->assertSame(401, $status, 'token inventado');
    }

    public function testEnvioAprovacaoEPrivacidade(): void
    {
        $this->member('app2@teste.local');
        $token = $this->token('app2@teste.local');
        $body = json_encode(['client_id' => '11111111-2222-3333-4444-555555555555', 'name' => '<b>Volta do Morro</b>', 'points' => $this->points()]);
        [$status, $data] = $this->api('/api/trilhas', $body, $token);
        $this->assertSame(201, $status);
        $id = (int) $data['id'];
        [, $again] = $this->api('/api/trilhas', $body, $token);
        $this->assertSame($id, (int) $again['id'], 'reenvio não duplica');

        $this->assertSame(404, $this->http()->get('/trilhas-gravadas/' . $id)->status, 'pendente não é pública');
        $this->assertNotContains('Volta do Morro', $this->http()->get('/trilhas-gravadas')->body);

        $owner = $this->login('app2@teste.local');
        $page = $owner->get('/trilhas-gravadas/' . $id);
        $this->assertSame(200, $page->status);
        $this->assertContains('&lt;b&gt;Volta do Morro', $page->body, 'título escapado');
        $gpx = $owner->get('/trilhas-gravadas/' . $id . '/percurso.gpx')->body;
        $this->assertNotContains('lat="-23.100000"', $gpx, 'partida escondida');
        $this->assertNotContains('lat="-23.088100"', $gpx, 'chegada escondida');
        $this->assertContains('lat="-23.094', $gpx);

        $this->member('app3@teste.local');
        $this->assertSame(404, $this->login('app3@teste.local')->get('/trilhas-gravadas/' . $id)->status, 'pendente de outro');

        $admin = $this->admin();
        $admin->post('/admin/gravadas/' . $id . '/aprovar', [], '/admin/gravadas');
        $public = $this->http()->get('/trilhas-gravadas/' . $id);
        $this->assertSame(200, $public->status);
        $this->assertNotContains('data-track', $public->body, 'visitante não recebe o percurso');
        $this->assertContains('Volta do Morro', $this->http()->get('/trilhas-gravadas')->body);
        $this->assertSame(403, $this->login('app3@teste.local')->post('/trilhas-gravadas/' . $id . '/excluir', [], '/minha-conta', false)->status, 'só o dono ou admin excluem');
        $owner->post('/trilhas-gravadas/' . $id . '/excluir', [], '/minha-conta');
        $this->assertSame(404, $this->http()->get('/trilhas-gravadas/' . $id)->status);
    }

    public function testArquivoGpxDeOutroAplicativoETrilhaCurta(): void
    {
        $this->member('app4@teste.local');
        $token = $this->token('app4@teste.local');
        $xml = '<?xml version="1.0"?><gpx version="1.1"><trk><name>Do Wikiloc</name><trkseg>';
        foreach ($this->points() as $p) {
            $xml .= sprintf('<trkpt lat="%F" lon="%F"><ele>%d</ele><time>%s</time></trkpt>', $p[0], $p[1], $p[2], gmdate('Y-m-d\TH:i:s\Z', (int) ($p[3] / 1000)));
        }
        $xml .= '</trkseg></trk></gpx>';
        [$status, $data] = $this->api('/api/gpx?name=', $xml, $token, 'application/gpx+xml');
        $this->assertSame(201, $status);
        $this->assertContains('Do Wikiloc', $this->login('app4@teste.local')->get('/trilhas-gravadas/' . $data['id'])->body);
        [$status] = $this->api('/api/gpx?name=Lixo', 'isto nao e gpx', $token, 'application/gpx+xml');
        $this->assertSame(422, $status);
        [$status, $err] = $this->api('/api/trilhas', json_encode(['name' => 'Curtinha', 'points' => $this->points(10)]), $token);
        $this->assertSame(422, $status);
        $this->assertContains('curta', $err['error']);
    }

    public function testArquivoAcimaDoLimiteDoServidorExplicaOMotivo(): void
    {
        $this->member('app6@teste.local');
        $h = $this->login('app6@teste.local');
        $limit = (int) ini_get('upload_max_filesize') * 1024 * 1024;
        $big = $this->file('<gpx>' . str_repeat(' ', $limit + 1024), 'grande.gpx', 'application/gpx+xml');
        $h->post('/trilhas-gravadas/enviar', ['title' => 'Grande demais', 'gpx' => $big], '/trilhas-gravadas/enviar');
        $this->assertContains('limite de envio', $h->flashText());
    }

    public function testMapaGeralMostraTrilhasDaGaleraSoParaTrilheiros(): void
    {
        $this->member('app7@teste.local');
        $token = $this->token('app7@teste.local');
        [, $data] = $this->api('/api/trilhas', json_encode(['name' => 'Segredo do Vale', 'points' => $this->points()]), $token);
        $member = $this->login('app7@teste.local');
        $this->assertNotContains('Segredo do Vale', $member->get('/mapa')->body, 'pendente fica fora do mapa');
        $this->admin()->post('/admin/gravadas/' . $data['id'] . '/aprovar', [], '/admin/gravadas');
        $this->assertContains('Segredo do Vale', $member->get('/mapa')->body);
        $this->assertNotContains('Segredo do Vale', $this->http()->get('/mapa')->body, 'visitante não recebe o percurso');
        $this->member('app8@teste.local', 'pending');
        $this->assertNotContains('Segredo do Vale', $this->login('app8@teste.local')->get('/mapa')->body, 'cadastro pendente também não');
    }

    public function testRankingDeAnoNovoMostraOAnoAnterior(): void
    {
        $u = $this->member('ano@teste.local');
        self::$app->db->execute('DELETE FROM event_rsvps');
        $last = (int) date('Y') - 1;
        $id = $this->createEvent(['title' => 'Trilha do ano passado', 'start_at' => $last . '-06-10T08:00']);
        self::$app->db->insert('event_rsvps', ['event_id' => $id, 'user_id' => (int) $u['id'], 'created_at' => date('Y-m-d H:i:s')]);
        $body = $this->http()->get('/ranking')->body;
        $this->assertContains('ainda não tem trilhas concluídas', $body);
        $this->assertContains('/trilheiros/' . $u['id'], $body);
        $this->assertNotContains('ainda não tem trilhas concluídas', $this->http()->get('/ranking?ano=' . $last)->body, 'ano escolhido não avisa');
    }

    public function testTrocarSenhaDerrubaOToken(): void
    {
        $this->member('app5@teste.local');
        $token = $this->token('app5@teste.local');
        self::$app->db->execute('UPDATE users SET session_version = session_version + 1 WHERE email = ?', ['app5@teste.local']);
        [$status] = $this->api('/api/trilhas', json_encode(['name' => 'Depois', 'points' => $this->points()]), $token);
        $this->assertSame(401, $status);
    }
}
