<?php
declare(strict_types=1);
/**
 * Testes (sem PHPUnit). Usa um banco MySQL DESCARTÁVEL — o nome precisa terminar em _test:
 *   DB_NAME=alterarad_test AD_DRIVER=mock APP_KEY=teste php tests/run.php
 */
require dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Db;
use App\Core\Env;
use App\Directory\{AttributeCatalog, DirectoryFactory, MockDirectory};
use App\Services\{Audit, Notifier, UserEditor};

if (!str_ends_with((string) env('DB_NAME'), '_test')) {
    fwrite(STDERR, "Recusado: DB_NAME precisa terminar em _test (os testes apagam tabelas).\n");
    exit(2);
}
Env::set('AD_DRIVER', 'mock'); Env::set('APP_ENV', 'development'); Env::set('MAIL_DRIVER', 'log'); Env::set('APP_KEY', 'chave-de-teste');
Env::set('PROTECTED_USERS', 'administrator');

$fail = 0; $n = 0;
function check(string $name, bool $ok, string $extra = ''): void
{
    global $fail, $n;
    $n++;
    if (!$ok) { $fail++; }
    echo ($ok ? '  ok   ' : '  FAIL ') . $name . ($ok ? '' : "  {$extra}") . "\n";
}

// ---- banco limpo
shell_exec('php ' . escapeshellarg(BASE_PATH . '/bin/migrate.php') . ' >/dev/null');
foreach (['audit_log', 'mail_queue', 'notify_recipients', 'login_attempts', 'app_cache', 'demo_ad_users'] as $t) { Db::exec("TRUNCATE TABLE {$t}"); }
$mk = static function (string $sam, string $first, string $last, array $groups = []) {
    $a = ['givenName' => $first, 'sn' => $last, 'displayName' => "$first $last", 'sAMAccountName' => $sam, 'userPrincipalName' => "$sam@empresa.local", 'mail' => "$sam@empresa.com.br", 'title' => 'Analista', 'st' => 'SP'];
    Db::exec('INSERT INTO demo_ad_users (sam, dn, enabled, attrs, groups_, created, changed) VALUES (?,?,1,?,?,NOW(),NOW())',
        [$sam, "CN=$first $last,OU=U,DC=e,DC=l", json_encode($a), json_encode($groups)]);
};
$mk('carla.nunes', 'Carla', 'Nunes', ['AlterarAD-N2']); $mk('rafael.lima', 'Rafael', 'Lima', ['AlterarAD-N3']);
$mk('ana.silva', 'Ana', 'Silva'); $mk('bia.souza', 'Bia', 'Souza'); $mk('administrator', 'Admin', 'Dominio');
$dir = DirectoryFactory::get();
$login = static function (string $sam) use ($dir) {
    $u = $dir->find($sam);
    $_SESSION['user'] = ['sam' => $sam, 'name' => $u['attrs']['displayName'], 'dn' => $u['dn'], 'level' => $dir->levelOf($u['dn']), 'mail' => ''];
};
$form = static function (string $sam, array $over = [], array $post = []): array {
    $u = DirectoryFactory::get()->find($sam);
    return $post + ['f' => $over + $u['attrs'], 'version' => UserEditor::version($u), 'reason' => 'Motivo de teste válido', 'ticket' => 'CH-1'];
};

echo "Catálogo\n";
check('e-mail inválido', AttributeCatalog::validate('mail', 'a@b') !== null);
check('e-mail válido', AttributeCatalog::validate('mail', 'ana@empresa.com.br') === null);
check('e-mail com vírgula (injeção de cabeçalho)', AttributeCatalog::validate('mail', "a@b.com,c@d.com") !== null);
check('sAMAccountName > 20', AttributeCatalog::validate('sAMAccountName', str_repeat('a', 21)) !== null);
check('sAMAccountName termina em ponto', AttributeCatalog::validate('sAMAccountName', 'ana.') !== null);
check('UF normaliza maiúscula', AttributeCatalog::normalize('st', ' sp ') === 'SP');
check('CEP normaliza', AttributeCatalog::normalize('postalCode', '01310100') === '01310-100');
check('obrigatório vazio', AttributeCatalog::validate('sn', '') !== null);
check('atributo fora da lista', AttributeCatalog::validate('userAccountControl', '512') !== null);

echo "Níveis N2/N3\n";
check('N2 detectado', $dir->levelOf($dir->find('carla.nunes')['dn']) === 'N2');
check('N3 detectado', $dir->levelOf($dir->find('rafael.lima')['dn']) === 'N3');
check('sem grupo = null', $dir->levelOf($dir->find('ana.silva')['dn']) === null);

echo "Auditoria encadeada\n";
$login('carla.nunes');
Audit::log(['action' => 'teste.a']); Audit::log(['action' => 'teste.b', 'new_value' => 'x']); Audit::log(['action' => 'teste.c']);
check('cadeia íntegra', Audit::verify()['ok'] === true);
$id = (int) Db::val("SELECT id FROM audit_log WHERE action='teste.b'");
Db::exec("UPDATE audit_log SET new_value='adulterado' WHERE id = ?", [$id]);
$v = Audit::verify();
check('edição direta no banco é detectada', $v['ok'] === false && $v['broken_id'] === $id, json_encode($v));
Db::exec("UPDATE audit_log SET new_value='x' WHERE id = ?", [$id]);
Db::exec("DELETE FROM audit_log WHERE action='teste.b'");
check('remoção de linha é detectada', Audit::verify()['ok'] === false);
Db::exec('TRUNCATE TABLE audit_log');

echo "Edição pelo N2\n";
Db::exec("INSERT INTO notify_recipients (name,email,hidden,active,created_by,created_at) VALUES ('Vis','visivel@empresa.com.br',0,1,'t',NOW()),('Oc','oculto@empresa.com.br',1,1,'t',NOW()),('Pausado','pausado@empresa.com.br',0,0,'t',NOW())");
foreach (glob(BASE_PATH . '/storage/mails/*.eml') ?: [] as $f) { unlink($f); }
$login('carla.nunes');
$r = UserEditor::save('ana.silva', $form('ana.silva', ['sn' => 'Silva Costa', 'displayName' => 'Ana Silva Costa', 'mail' => 'ana.costa@empresa.com.br']));
check('salva com sucesso', $r['ok'], json_encode($r['errors']));
check('3 atributos gravados no AD', count($r['changes']) === 3);
$after = $dir->find('ana.silva')['attrs'];
check('AD refletiu a alteração', $after['sn'] === 'Silva Costa' && $after['mail'] === 'ana.costa@empresa.com.br');
check('auditoria: 1 linha por atributo com de→para', (int) Db::val("SELECT COUNT(*) FROM audit_log WHERE action='usuario.alterado' AND change_id=? AND old_value IS NOT NULL", [$r['change_id']]) === 3);
$row = Db::one("SELECT * FROM audit_log WHERE action='usuario.alterado' AND attribute='sn'");
check('auditoria guarda quem, motivo, chamado', $row['actor_sam'] === 'carla.nunes' && $row['actor_level'] === 'N2' && $row['ticket'] === 'CH-1' && $row['old_value'] === 'Silva' && $row['new_value'] === 'Silva Costa');
check('cadeia continua íntegra', Audit::verify()['ok']);
$q = Db::one("SELECT * FROM mail_queue WHERE change_id = ?", [$r['change_id']]);
check('e-mail enfileirado e enviado', $q && $q['status'] === 'sent');
check('visíveis em Para, ocultos em CCO, pausado fora', json_decode($q['to_addrs']) === ['visivel@empresa.com.br'] && json_decode($q['bcc_addrs']) === ['oculto@empresa.com.br']);
$eml = file_get_contents(array_values(glob(BASE_PATH . '/storage/mails/*.eml'))[0]);
[$head] = explode("\r\n\r\n", $eml, 2);
check('CCO não aparece nos cabeçalhos do e-mail', !str_contains(preg_replace('/^X-Envelope-Bcc:.*$/m', '', $head), 'oculto@empresa'));
check('Para contém só o visível', str_contains($head, 'To: visivel@empresa.com.br'));

$login('carla.nunes');
$r = UserEditor::save('ana.silva', $form('ana.silva', ['title' => 'Gerente'], ['reason' => 'curto']));
check('justificativa curta é recusada', !$r['ok']);
$r = UserEditor::save('ana.silva', $form('ana.silva'));
check('sem alteração é recusado', !$r['ok']);
$stale = $form('ana.silva', ['title' => 'Diretor']);
$dir->update($dir->find('ana.silva')['dn'], ['title' => 'Outro']); // outra pessoa mexeu
$r = UserEditor::save('ana.silva', $stale);
check('conflito de versão (edição concorrente) é recusado', !$r['ok'] && str_contains(implode(' ', $r['errors']), 'outra pessoa'));
$r = UserEditor::save('ana.silva', $form('ana.silva', ['sAMAccountName' => 'bia.souza']));
check('logon duplicado / sem confirmação é recusado', !$r['ok']);
$r = UserEditor::save('ana.silva', $form('ana.silva', ['sAMAccountName' => 'bia.souza'], ['confirm_sam' => '1']));
check('logon já existente é recusado mesmo confirmado', !$r['ok'] && str_contains(implode(' ', $r['errors']), 'Já existe'));
$r = UserEditor::save('ana.silva', $form('ana.silva', ['sAMAccountName' => 'ana.costa', 'userPrincipalName' => 'ana.costa@empresa.local'], ['confirm_sam' => '1']));
check('troca de logon confirmada funciona', $r['ok'] && $dir->find('ana.costa') !== null, json_encode($r['errors']));
$r = UserEditor::save('administrator', $form('administrator', ['title' => 'x']));
check('conta protegida não edita', !$r['ok']);
$r = UserEditor::save('carla.nunes', $form('carla.nunes', ['title' => 'x']));
check('N2 não edita a própria conta', !$r['ok']);
check('tentativa negada foi auditada', (int) Db::val("SELECT COUNT(*) FROM audit_log WHERE action='usuario.alterar' AND result='negado'") === 2);
$r = UserEditor::save('bia.souza', ['f' => ['sn' => 'Souza'] + ['userAccountControl' => '512'], 'version' => 'x', 'reason' => 'Motivo de teste válido']);
check('atributo fora da lista no POST é ignorado', !array_key_exists('userAccountControl', $r['values']));

echo "N3 (acesso total)\n";
$login('rafael.lima');
$r = UserEditor::save('bia.souza', $form('bia.souza', ['title' => 'Coordenadora']));
check('N3 altera usuário', $r['ok'] && $dir->find('bia.souza')['attrs']['title'] === 'Coordenadora', json_encode($r['errors']));
$r = UserEditor::save('administrator', $form('administrator', ['title' => 'Admin do domínio']));
check('N3 altera conta protegida', $r['ok']);
$r = UserEditor::save('rafael.lima', $form('rafael.lima', ['title' => 'Arquiteto de Segurança']));
check('N3 altera a própria conta', $r['ok']);
check('N3 é "full"', App\Services\Auth::isFull() && App\Services\Auth::canEdit());
$mk('duplo.grupo', 'Duplo', 'Grupo', ['AlterarAD-N2', 'AlterarAD-N3']);
check('em N2 e N3 ao mesmo tempo prevalece o N3', $dir->levelOf($dir->find('duplo.grupo')['dn']) === 'N3');

echo "N2 (altera usuários, sem acesso total)\n";
$login('carla.nunes');
check('N2 não é full, mas altera', !App\Services\Auth::isFull() && App\Services\Auth::canEdit());
$denied = false;
try { (new App\Controllers\NotificationController())->store(); } catch (App\Core\HttpError $e) { $denied = $e->status === 403; }
check('N2 não gerencia destinatários (403)', $denied);
$denied = false;
try { (new App\Controllers\NotificationController())->delete(['id' => '1']); } catch (App\Core\HttpError $e) { $denied = $e->status === 403; }
check('N2 não remove destinatário (403)', $denied);
$r = UserEditor::save('administrator', $form('administrator', ['title' => 'x']));
check('N2 continua sem editar conta protegida', !$r['ok']);

echo "Falha do AD\n";
$login('carla.nunes');
$bad = new class extends MockDirectory { public function update(string $dn, array $changes): void { throw new App\Directory\DirectoryException('Insufficient access (50)'); } };
DirectoryFactory::set($bad);
$r = UserEditor::save('bia.souza', $form('bia.souza', ['title' => 'Gerente']));
check('falha vira erro para o usuário', !$r['ok']);
check('falha auditada e avisada por e-mail', (int) Db::val("SELECT COUNT(*) FROM audit_log WHERE action='usuario.falha' AND result='erro'") === 1 && (int) Db::val("SELECT COUNT(*) FROM mail_queue WHERE event='usuario.falha'") === 1);
check('AD não foi alterado na falha', $dir->find('bia.souza')['attrs']['title'] === 'Coordenadora');

echo "\nQualidade do cadastro\n";
DirectoryFactory::set(new MockDirectory());
$dir = DirectoryFactory::get();
$q = $dir->quality(['mail', 'title']);
check('quality devolve total e faltantes por atributo', isset($q['total'], $q['missing']['mail'], $q['missing']['title']) && $q['total'] > 0);
$miss = $dir->searchMissing('mail');
check('searchMissing coerente com quality', count($miss['rows']) === min(500, $q['missing']['mail']));
check('searchMissing recusa atributo fora do catálogo', (function () use ($dir) { try { $dir->searchMissing('userPassword'); return false; } catch (Throwable $e) { return true; } })() || $dir->searchMissing('userPassword')['rows'] === []);

echo "\n{$n} verificações, {$fail} falha(s).\n";
exit($fail ? 1 : 0);
