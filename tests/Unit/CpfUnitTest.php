<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\CpfLookup;
use App\Support\Cpf;
use Tests\TestCase;

final class CpfUnitTest extends TestCase
{
    public function testValidaDigitosVerificadores(): void
    {
        $this->assertTrue(Cpf::isValid('529.982.247-25'));
        $this->assertTrue(Cpf::isValid('52998224725'));
        $this->assertTrue(Cpf::isValid('111.444.777-35'));
        $this->assertFalse(Cpf::isValid('529.982.247-24'), 'dígito errado');
        $this->assertFalse(Cpf::isValid('111.111.111-11'), 'sequência repetida');
        $this->assertFalse(Cpf::isValid('123'), 'curto');
        $this->assertFalse(Cpf::isValid('529982247250'), '12 dígitos');
        $this->assertFalse(Cpf::isValid(''));
    }

    public function testFormatoEMascara(): void
    {
        $this->assertSame('529.982.247-25', Cpf::format('52998224725'));
        $this->assertSame('***.982.247-**', Cpf::mask('529.982.247-25'));
        $this->assertSame('***', Cpf::mask('1'));
    }

    private function lookup(int $status, string $body, ?array &$called = null): CpfLookup
    {
        return new CpfLookup('https://api.exemplo.test/cpf/{cpf}', 'tok', function (string $url, string $token) use ($status, $body, &$called): array {
            $called = [$url, $token];
            return [$status, $body];
        });
    }

    public function testConsultaTraduzRespostaDoSerpro(): void
    {
        $called = null;
        $r = $this->lookup(200, '{"ni":"52998224725","nome":"MARIA DA SILVA","nascimento":"25091977","situacao":{"codigo":"0","descricao":"Regular"}}', $called)
            ->lookup('529.982.247-25');
        $this->assertSame(['https://api.exemplo.test/cpf/52998224725', 'tok'], $called);
        $this->assertSame('Maria Da Silva', $r['name']);
        $this->assertSame('1977-09-25', $r['birth_date']);
        $this->assertTrue($r['regular']);
    }

    public function testSituacaoIrregularNaoEConsideradaRegular(): void
    {
        $r = $this->lookup(200, '{"nome":"FULANO","nascimento":"01012000","situacao":{"descricao":"Suspensa"}}')->lookup('52998224725');
        $this->assertFalse($r['regular']);
        $this->assertSame('Suspensa', $r['situation']);
    }

    public function testCpfInvalidoNaoChamaOProvedor(): void
    {
        $called = null;
        $this->assertThrows(fn () => $this->lookup(200, '{}', $called)->lookup('11111111111'));
        $this->assertSame(null, $called, 'não gasta consulta com CPF inválido');
    }

    public function testErrosDoProvedorViramMensagemSegura(): void
    {
        $e = $this->assertThrows(fn () => $this->lookup(404, '')->lookup('52998224725'));
        $this->assertContains('não encontrado', $e->getMessage());
        $e = $this->assertThrows(fn () => $this->lookup(403, '{"token":"segredo"}')->lookup('52998224725'));
        $this->assertNotContains('segredo', $e->getMessage());
        $this->assertThrows(fn () => $this->lookup(500, 'erro')->lookup('52998224725'));
        $this->assertThrows(fn () => $this->lookup(200, '{"nome":""}')->lookup('52998224725'));
    }

    public function testDatasEmVariosFormatos(): void
    {
        $this->assertSame('1977-09-25', CpfLookup::parseDate('25091977'));
        $this->assertSame('1977-09-25', CpfLookup::parseDate('25/09/1977'));
        $this->assertSame('1977-09-25', CpfLookup::parseDate('1977-09-25'));
        $this->assertSame(null, CpfLookup::parseDate('31022000'), 'dia inexistente');
        $this->assertSame(null, CpfLookup::parseDate(''));
    }

    public function testSoConfiguradoComHttpsEMarcador(): void
    {
        $this->assertTrue((new CpfLookup('https://x.test/{cpf}', 't'))->isConfigured());
        $this->assertFalse((new CpfLookup('', ''))->isConfigured());
        $this->assertFalse((new CpfLookup('http://x.test/{cpf}', 't'))->isConfigured(), 'só https');
        $this->assertFalse((new CpfLookup('https://x.test/cpf', 't'))->isConfigured(), 'sem {cpf}');
        $this->assertFalse((new CpfLookup('https://x.test/{cpf}', ''))->isConfigured(), 'sem token');
    }
}
