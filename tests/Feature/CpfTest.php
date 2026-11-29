<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Support\Cpf;

final class CpfTest extends FeatureTestCase
{
    private const BASE = ['password' => 'Senha1234', 'password_confirmation' => 'Senha1234', 'name' => 'Fulano de Tal',
        'phone' => '11988887777', 'city' => 'Atibaia', 'experience' => 'iniciante', 'lgpd' => '1'];

    public function testConsultaRecusaCpfInvalido(): void
    {
        $h = $this->http()->post('/cpf/consultar', ['cpf' => '111.111.111-11'], '/cadastro', false);
        $this->assertSame(422, $h->status);
        $this->assertSame(false, json_decode($h->body, true)['valid']);
    }

    public function testConsultaSemProvedorSoValidaOsDigitos(): void
    {
        $h = $this->http()->post('/cpf/consultar', ['cpf' => '529.982.247-25'], '/cadastro', false);
        $this->assertSame(200, $h->status);
        $j = json_decode($h->body, true);
        $this->assertTrue($j['valid']);
        $this->assertFalse($j['found'], 'sem CPF_LOOKUP_URL não há dados para trazer');
        $this->assertNotContains('"name"', $h->body);
    }

    public function testConsultaExigeCsrf(): void
    {
        $h = $this->http()->post('/cpf/consultar', ['cpf' => '52998224725'], null, false, false);
        $this->assertSame(419, $h->status);
    }

    public function testCadastroRecusaCpfInvalidoEGuardaCriptografado(): void
    {
        $h = $this->http()->post('/cadastro', ['email' => 'cpf1@teste.local', 'cpf' => '529.982.247-24'] + self::BASE);
        $this->assertContains('CPF inválido', $h->flashText());
        $this->assertSame(false, self::$app->model(User::class)->emailExists('cpf1@teste.local'));

        $h = $this->http()->post('/cadastro', ['email' => 'cpf2@teste.local', 'cpf' => '529.982.247-25'] + self::BASE);
        $u = self::$app->model(User::class)->findByEmail('cpf2@teste.local');
        $this->assertTrue($u !== null, 'cadastro com CPF válido');
        $this->assertNotContains('52998224725', (string) $u['cpf_enc'], 'CPF não fica em texto puro');
        $this->assertSame('52998224725', self::$app->crypto()->decrypt($u['cpf_enc']));
        $this->assertSame(User::cpfHash('52998224725', (string) self::$app->config->get('app.key')), $u['cpf_hash']);
        $this->assertSame(null, $u['cpf_verified_at'], 'sem consulta, o CPF não conta como verificado');
        $this->assertSame('Fulano de Tal', $u['name'], 'sem consulta, vale o nome digitado');
    }

    public function testCpfDuplicadoERecusadoMesmoFormatadoDiferente(): void
    {
        $this->http()->post('/cadastro', ['email' => 'cpf3@teste.local', 'cpf' => '52998224725'] + self::BASE);
        $h = $this->http()->post('/cadastro', ['email' => 'cpf4@teste.local', 'cpf' => '529.982.247-25'] + self::BASE);
        $this->assertContains('CPF já está cadastrado', $h->flashText());
        $this->assertSame(false, self::$app->model(User::class)->emailExists('cpf4@teste.local'));
    }

    public function testCadastroSemCpfContinuaFuncionando(): void
    {
        $this->http()->post('/cadastro', ['email' => 'cpf5@teste.local'] + self::BASE);
        $u = self::$app->model(User::class)->findByEmail('cpf5@teste.local');
        $this->assertTrue($u !== null);
        $this->assertSame(null, $u['cpf_hash']);
    }

    public function testFormularioTemCampoCpfEExportacaoNaoVazaHash(): void
    {
        $this->assertContains('name="cpf"', $this->http()->get('/cadastro')->body);

        $h = $this->http()->post('/cadastro', ['email' => 'cpf6@teste.local', 'cpf' => '111.444.777-35'] + self::BASE);
        $h->get('/minha-conta/meus-dados.json');
        $this->assertNotContains('cpf_hash', $h->body);
        $this->assertNotContains('cpf_enc', $h->body);
        $this->assertContains(Cpf::digits('111.444.777-35'), $h->body, 'o dono recebe o próprio CPF (LGPD)');
    }
}
