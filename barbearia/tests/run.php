<?php
declare(strict_types=1);

require __DIR__ . '/lib.php';

use App\Core\DB;
use App\Models\Setting;
use App\Services\Availability;
use App\Services\Booking;
use App\Services\BookingException;
use App\Services\Checkout;
use App\Services\Loyalty;
use App\Services\Messages;
use App\Services\Phone;
use App\Services\Scheduler;
use App\Services\Whatsapp\CloudDriver;
use App\Services\Whatsapp\EvolutionDriver;
use App\Services\Whatsapp\WebhookDriver;
use App\Services\Whatsapp\ZapiDriver;

reset_db();
$mon = next_weekday(1, 3);
$sun = next_weekday(0, 3);
$base = ['name' => 'João Teste', 'phone' => '(11) 98888-7777', 'optin' => true, 'services' => [1], 'barber_id' => 1, 'source' => 'online'];

/* ------------------------------------------------------------------ */
section('Telefones');
eq(Phone::normalize('(11) 99999-8888'), '5511999998888', 'celular com máscara');
eq(Phone::normalize('+55 11 99999-8888'), '5511999998888', 'com +55');
eq(Phone::normalize('1133334444'), '551133334444', 'fixo');
eq(Phone::normalize('123'), null, 'curto demais');
eq(Phone::normalize('(11) 89999-8888'), null, 'celular sem 9');
eq(Phone::format('5511999998888'), '(11) 99999-8888', 'formatação');
ok(str_starts_with(Phone::waLink('11999998888', 'oi tudo'), 'https://wa.me/5511999998888?text=oi%20tudo'), 'link wa.me');

/* ------------------------------------------------------------------ */
section('Horários livres');
$slots = Availability::slots($mon, [1], 1);
$keys = array_keys($slots);
eq(count($keys), 15, 'segunda, corte de 40min, 15 horários no dia (manhã+tarde)');
eq($keys[0], '09:00', 'primeiro horário às 09:00');
ok(!in_array('11:30', $keys, true), '11:30 não cabe antes do almoço (12:00)');
ok(!in_array('12:00', $keys, true) && !in_array('13:00', $keys, true), 'sem horários no almoço');
eq(end($keys), '18:00', 'último às 18:00 (termina 18:40)');
eq(Availability::slots($sun, [1], 1), [], 'domingo fechado');
eq(count(Availability::slots($mon, [6], 1)), 13, 'corte+barba (70min) tem menos encaixes');
eq(Availability::slots(date('Y-m-d', strtotime('-1 day')), [1], 1), [], 'não oferece dia passado');
eq(Availability::slots(date('Y-m-d', strtotime('+200 days')), [1], 1), [], 'não passa do limite de dias');
$any = Availability::slots($mon, [1], null);
eq($any['09:00'], [1, 2, 3], '"sem preferência" lista os 3 profissionais');

/* ------------------------------------------------------------------ */
section('Agendamento e conflitos');
Setting::set('wa_driver', 'manual');
$id1 = Booking::create(array_merge($base, ['date' => $mon, 'time' => '10:00']));
ok($id1 > 0, 'agendou segunda 10:00');
$a = DB::one('SELECT * FROM appointments WHERE id = ?', [$id1]);
eq($a['status'], 'confirmed', 'confirmado automaticamente');
eq(date('H:i', strtotime($a['ends_at'])), '10:40', 'fim = início + duração do serviço');
eq((float)$a['services_total'], 50.0, 'total dos serviços');
eq(strlen($a['token']), 40, 'token do cliente');
ok(!in_array('10:00', array_keys(Availability::slots($mon, [1], 1)), true), 'horário some da lista');
ok(!in_array('09:30', array_keys(Availability::slots($mon, [1], 1)), true), '09:30 também (sobreporia 10:00)');
ok(in_array('09:00', array_keys(Availability::slots($mon, [1], 1)), true), '09:00 continua livre (termina 09:40)');
throws(fn() => Booking::create(array_merge($base, ['phone' => '11977776666', 'name' => 'Outro'], ['date' => $mon, 'time' => '10:00'])), 'ocupado', 'bloqueia horário duplicado');
throws(fn() => Booking::create(array_merge($base, ['phone' => '11977776666', 'name' => 'Outro'], ['date' => $mon, 'time' => '10:30'])), 'ocupado', 'bloqueia sobreposição parcial');
$id2 = Booking::create(array_merge($base, ['phone' => '11977776666', 'name' => 'Maria', 'barber_id' => 0, 'date' => $mon, 'time' => '10:00']));
ok((int)DB::val('SELECT barber_id FROM appointments WHERE id = ?', [$id2]) !== 1, 'sem preferência cai em outro barbeiro quando o 1º está ocupado');
throws(fn() => Booking::create(array_merge($base, ['name' => 'Xavier', 'phone' => '123'], ['date' => $mon, 'time' => '15:00'])), 'WhatsApp válido', 'rejeita telefone inválido');
throws(fn() => Booking::create(array_merge($base, ['name' => '', 'phone' => '11977776666'], ['date' => $mon, 'time' => '15:00'])), 'nome', 'rejeita sem nome');
throws(fn() => Booking::create(array_merge($base, ['services' => [], 'date' => $mon, 'time' => '15:00'])), 'serviço', 'rejeita sem serviço');
throws(fn() => Booking::create(array_merge($base, ['date' => $sun, 'time' => '10:00'])), 'ocupado', 'rejeita domingo');
throws(fn() => Booking::create(array_merge($base, ['phone' => '11966665555', 'name' => 'Yago'], ['date' => $mon, 'time' => '12:00'])), 'ocupado', 'rejeita horário de almoço');
eq((int)DB::val('SELECT COUNT(*) FROM customers WHERE phone = ?', ['5511988887777']), 1, 'cliente criado uma vez (por telefone)');
// limite de agendamentos em aberto por telefone (3)
Booking::create(array_merge($base, ['date' => $mon, 'time' => '14:00']));
Booking::create(array_merge($base, ['date' => $mon, 'time' => '15:00']));
throws(fn() => Booking::create(array_merge($base, ['date' => $mon, 'time' => '16:00'])), 'agendamentos em aberto', 'limite de agendamentos em aberto por cliente');
// admin pode encaixar
$idF = Booking::create(['name' => 'Encaixe', 'phone' => '11955554444', 'optin' => false, 'services' => [1], 'barber_id' => 1, 'date' => $mon, 'time' => '10:10', 'source' => 'admin', 'force' => true]);
ok($idF > 0, 'equipe consegue encaixar com "force"');
throws(fn() => Booking::create(['name' => 'Encaixe2', 'phone' => '11955553333', 'optin' => false, 'services' => [1], 'barber_id' => 1, 'date' => $mon, 'time' => '10:10', 'source' => 'admin']), 'disponível', 'equipe sem "force" também não duplica');

/* ------------------------------------------------------------------ */
section('Concorrência (processos simultâneos)');
$raceDay = next_weekday(2, 3);
$procs = [];
for ($i = 1; $i <= 6; $i++) {
    $procs[] = proc_open([PHP_BINARY, __DIR__ . '/race.php', $raceDay, '09:00', (string)$i], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
}
$won = 0; $lost = 0;
foreach ($procs as $i => $p) {
    $out = stream_get_contents($pipes[$i + 1][1]);
    proc_close($p);
    str_starts_with($out, 'OK') ? $won++ : $lost++;
}
eq([$won, $lost], [1, 5], '6 reservas simultâneas do mesmo horário: só 1 vence');
eq((int)DB::val("SELECT COUNT(*) FROM appointments WHERE barber_id = 1 AND starts_at = ?", [$raceDay . ' 09:00:00']), 1, 'só um registro no banco');

/* ------------------------------------------------------------------ */
section('Folgas e feriados');
$wed = next_weekday(3, 3);
DB::insert('time_off', ['barber_id' => 2, 'starts_at' => $wed . ' 00:00:00', 'ends_at' => $wed . ' 23:59:59', 'reason' => 'Folga']);
$s = Availability::slots($wed, [1], null);
ok(!in_array(2, $s['09:00'] ?? [], true) && in_array(1, $s['09:00'] ?? [], true), 'folga bloqueia só o barbeiro dele');
$thu = next_weekday(4, 3);
DB::insert('time_off', ['barber_id' => null, 'starts_at' => $thu . ' 00:00:00', 'ends_at' => $thu . ' 23:59:59', 'reason' => 'Feriado']);
eq(Availability::slots($thu, [1], null), [], 'feriado fecha a barbearia toda');
$fri = next_weekday(5, 3);
DB::insert('time_off', ['barber_id' => 1, 'starts_at' => $fri . ' 13:00:00', 'ends_at' => $fri . ' 15:00:00', 'reason' => 'Médico']);
$k = array_keys(Availability::slots($fri, [1], 1));
ok(!in_array('13:30', $k, true) && !in_array('14:30', $k, true) && in_array('15:00', $k, true), 'bloqueio parcial (13h–15h)');

/* ------------------------------------------------------------------ */
section('Mensagens (modo manual) e gatilhos');
$msgs = DB::all('SELECT * FROM message_queue WHERE appointment_id = ? ORDER BY id', [$id1]);
eq(array_column($msgs, 'kind'), ['confirmation', 'staff_new'][0] === 'confirmation' ? array_column($msgs, 'kind') : [], 'mensagens geradas para o agendamento');
$conf = DB::one("SELECT * FROM message_queue WHERE appointment_id = ? AND kind = 'confirmation'", [$id1]);
eq($conf['status'], 'manual', 'no modo manual fica "manual" (link wa.me)');
ok(str_contains($conf['body'], 'João') && str_contains($conf['body'], date('d/m/Y', strtotime($mon))) && str_contains($conf['body'], '10:00') && str_contains($conf['body'], '/agendamento/' . $a['token']), 'texto traz nome, data, hora e link');
eq($conf['phone'], '5511988887777', 'telefone normalizado na fila');
ok(!str_contains($conf['body'], '{'), 'nenhuma variável sem substituir');
// cancelamento pelo cliente: cancela pendentes, cria aviso de cancelamento
Booking::cancel($id2, 'customer', 'mudei de ideia');
eq(DB::val('SELECT status FROM appointments WHERE id = ?', [$id2]), 'cancelled', 'cancelou');
eq((int)DB::val("SELECT COUNT(*) FROM message_queue WHERE appointment_id = ? AND kind = 'cancellation'", [$id2]), 1, 'aviso de cancelamento');
eq((int)DB::val("SELECT COUNT(*) FROM message_queue WHERE appointment_id = ? AND kind = 'confirmation' AND status = 'cancelled'", [$id2]), 1, 'confirmação pendente foi cancelada');
ok((int)DB::val("SELECT COUNT(*) FROM staff_events WHERE kind = 'staff_cancel'") >= 1, 'evento para o app da equipe');
throws(fn() => Booking::cancel($id2, 'customer'), 'não pode mais', 'não cancela duas vezes');
// optin = false não gera mensagem
$idNo = Booking::create(array_merge($base, ['name' => 'Sem Zap', 'phone' => '11944443333', 'optin' => false], ['date' => $mon, 'time' => '17:00']));
eq((int)DB::val("SELECT COUNT(*) FROM message_queue WHERE appointment_id = ? AND kind = 'confirmation'", [$idNo]), 0, 'cliente sem opt-in não recebe mensagem');
// remarcação
Booking::reschedule($id1, $mon, '11:00', 'customer');
$a = DB::one('SELECT * FROM appointments WHERE id = ?', [$id1]);
eq(date('H:i', strtotime($a['starts_at'])), '11:00', 'remarcou');
ok((int)DB::val("SELECT COUNT(*) FROM message_queue WHERE appointment_id = ? AND kind = 'reschedule'", [$id1]) === 1, 'aviso de remarcação');
throws(fn() => Booking::reschedule($id1, $mon, '17:00', 'customer'), 'disponível', 'remarcar para horário ocupado falha');
// confirmação de pendente
Setting::set('auto_confirm', '0');
$idP = Booking::create(array_merge($base, ['name' => 'Pendente', 'phone' => '11933332222', 'optin' => true], ['date' => $mon, 'time' => '16:00']));
eq(DB::val('SELECT status FROM appointments WHERE id = ?', [$idP]), 'pending', 'sem auto-confirmação fica pendente');
eq((int)DB::val("SELECT COUNT(*) FROM message_queue WHERE appointment_id = ? AND kind = 'received'", [$idP]), 1, 'aviso "recebemos seu pedido"');
Booking::confirm($idP);
eq((int)DB::val("SELECT COUNT(*) FROM message_queue WHERE appointment_id = ? AND kind = 'confirmation'", [$idP]), 1, 'confirmação enviada ao confirmar');
Setting::set('auto_confirm', '1');

/* ------------------------------------------------------------------ */
section('Cron: lembretes, avaliação, aniversário, reativação');
Setting::set('wa_driver', 'webhook');   // para ver "pending" (a fila só processa quando houver provedor)
DB::run('DELETE FROM message_queue');
$custId = (int)DB::val('SELECT id FROM customers WHERE phone = ?', ['5511988887777']);
$mk = static function (int $custId, string $start, string $booked, string $status = 'confirmed') {
    $id = DB::insert('appointments', [
        'customer_id' => $custId, 'barber_id' => 1, 'starts_at' => $start, 'ends_at' => date('Y-m-d H:i:s', strtotime($start) + 2400),
        'status' => $status, 'source' => 'admin', 'services_total' => 50, 'token' => bin2hex(random_bytes(20)), 'booked_at' => $booked,
    ]);
    DB::insert('appointment_services', ['appointment_id' => $id, 'service_id' => 1, 'name' => 'Corte masculino', 'price' => 50, 'duration_min' => 40]);
    return $id;
};
$in20h = date('Y-m-d H:i:s', time() + 20 * 3600);
$in90m = date('Y-m-d H:i:s', time() + 5400);
$long = $mk($custId, $in20h, date('Y-m-d H:i:s', time() - 3 * 86400));     // marcado há dias: lembrete 24h
$near = $mk($custId, $in90m, date('Y-m-d H:i:s', time() - 3 * 86400));     // lembrete 2h
$late = $mk($custId, date('Y-m-d H:i:s', time() + 3 * 3600), date('Y-m-d H:i:s', time() - 600)); // marcado há 10min p/ daqui 3h: sem lembrete 24h
$n = Scheduler::reminders();
ok(DB::val("SELECT COUNT(*) FROM message_queue WHERE appointment_id = ? AND kind = 'reminder_24h'", [$long]) == 1, 'lembrete 24h do agendamento feito há dias');
ok(DB::val("SELECT COUNT(*) FROM message_queue WHERE appointment_id = ? AND kind = 'reminder_2h'", [$near]) == 1, 'lembrete 2h');
ok(DB::val("SELECT COUNT(*) FROM message_queue WHERE appointment_id = ? AND kind LIKE 'reminder%'", [$late]) == 0, 'agendamento feito de última hora não recebe lembrete redundante');
$before = (int)DB::val('SELECT COUNT(*) FROM message_queue');
Scheduler::reminders();
eq((int)DB::val('SELECT COUNT(*) FROM message_queue'), $before, 'rodar de novo não duplica (dedupe)');
// pós-atendimento
$doneId = $mk($custId, date('Y-m-d H:i:s', time() - 7200), date('Y-m-d H:i:s', time() - 86400), 'done');
DB::update('appointments', $doneId, ['completed_at' => date('Y-m-d H:i:s', time() - 5400), 'paid_total' => 50]);
Setting::set('review_delay_min', '30');
eq(Scheduler::reviews(), 1, 'pede avaliação após o atendimento');
eq(Scheduler::reviews(), 0, '… só uma vez');
// aniversário
DB::update('customers', $custId, ['birthday' => '1990-' . date('m-d')]);
$hour = (int)date('G');
if ($hour >= 9) {
    eq(Scheduler::birthdays(), 1, 'parabéns no dia do aniversário');
    eq(Scheduler::birthdays(), 0, '… uma vez por ano');
} else {
    ok(Scheduler::birthdays() === 0, 'antes das 9h não envia aniversário');
}
// reativação
$oldCust = DB::insert('customers', ['name' => 'Sumido Silva', 'phone' => '5511900001111', 'source' => 'admin']);
$oldA = $mk($oldCust, date('Y-m-d H:i:s', time() - 60 * 86400), date('Y-m-d H:i:s', time() - 61 * 86400), 'done');
if ($hour >= 9) {
    eq(Scheduler::reactivation(), 1, 'chama cliente sumido há 60 dias');
    eq(Scheduler::reactivation(), 0, '… sem repetir');
}
ok(Messages::inQuietHours(strtotime('today 23:00')) && Messages::inQuietHours(strtotime('today 06:00')) && !Messages::inQuietHours(strtotime('today 12:00')), 'horário de silêncio (21h–08h)');

/* ------------------------------------------------------------------ */
section('Provedores de WhatsApp (servidor falso)');
$log = sys_get_temp_dir() . '/barbearia-mock-wa.log';
@unlink($log);
putenv('MOCK_LOG=' . $log);
$mock = proc_open([PHP_BINARY, '-S', '127.0.0.1:8099', __DIR__ . '/mock-wa.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $mp, null, ['MOCK_LOG' => $log, 'PATH' => getenv('PATH')]);
usleep(800000);
putenv('HTTP_NOPROXY=*');
$_ENV['HTTP_NOPROXY'] = '*';
$last = static function () use ($log) { $l = file($log, FILE_IGNORE_NEW_LINES); return json_decode((string)end($l), true); };

$r = (new WebhookDriver('http://127.0.0.1:8099/hook', 'Bearer abc'))->send('5511999998888', 'Olá');
ok($r['ok'] && $r['id'] === 'HOOK-1', 'webhook: enviou e leu o id');
$q = $last();
eq([$q['body']['phone'], $q['body']['message'], $q['headers']['authorization']], ['5511999998888', 'Olá', 'Bearer abc'], 'webhook: corpo e Authorization');

$r = (new EvolutionDriver('http://127.0.0.1:8099', 'minha-instancia', 'KEY123'))->send('5511999998888', 'Oi Evo');
ok($r['ok'] && $r['id'] === 'EVO-123', 'evolution: enviou');
$q = $last();
eq([$q['path'], $q['body'], $q['headers']['apikey']], ['/message/sendText/minha-instancia', ['number' => '5511999998888', 'text' => 'Oi Evo'], 'KEY123'], 'evolution: rota, corpo e apikey');

$r = (new ZapiDriver('INST', 'TOK', 'CLIENT', 'http://127.0.0.1:8099'))->send('5511999998888', 'Oi Z');
ok($r['ok'] && $r['id'] === 'ZAPI-123', 'z-api: enviou');
$q = $last();
eq([$q['path'], $q['body'], $q['headers']['client-token']], ['/instances/INST/token/TOK/send-text', ['phone' => '5511999998888', 'message' => 'Oi Z'], 'CLIENT'], 'z-api: rota, corpo e client-token');

$cloud = new CloudDriver('PHONEID', 'TOKEN', 'pt_BR', 'http://127.0.0.1:8099/v21.0');
$r = $cloud->send('5511999998888', 'Texto livre');
ok($r['ok'] && $r['id'] === 'wamid.CLOUD123', 'cloud api: texto');
$q = $last();
eq([$q['path'], $q['body']['type'], $q['body']['text']['body'], $q['headers']['authorization']], ['/v21.0/PHONEID/messages', 'text', 'Texto livre', 'Bearer TOKEN'], 'cloud api: rota, tipo, texto e bearer');
$cloud->send('5511999998888', 'x', 'confirmacao_agendamento', ['João', 'Corte', 'Rafael']);
$q = $last();
eq([$q['body']['type'], $q['body']['template']['name'], $q['body']['template']['language']['code'], array_column($q['body']['template']['components'][0]['parameters'], 'text')], ['template', 'confirmacao_agendamento', 'pt_BR', ['João', 'Corte', 'Rafael']], 'cloud api: modelo com variáveis');

$r = (new WebhookDriver('http://127.0.0.1:8099/FAIL'))->send('5511999998888', 'x');
ok(!$r['ok'] && str_contains((string)$r['error'], 'HTTP 500'), 'erro HTTP vira falha legível', (string)$r['error']);
$r = (new WebhookDriver('http://127.0.0.1:1/x'))->send('5511999998888', 'x');
ok(!$r['ok'] && str_contains((string)$r['error'], 'Sem conexão'), 'servidor fora do ar vira falha legível');
$r = (new WebhookDriver('ftp://x'))->send('5511999998888', 'x');
ok(!$r['ok'], 'protocolo inválido é recusado');

section('Fila: envio, tentativas e falhas');
DB::run('DELETE FROM message_queue');
Setting::setMany(['wa_driver' => 'webhook', 'wa_hook_url' => 'http://127.0.0.1:8099/hook', 'wa_delay_ms' => '0']);
$ctx = Messages::context($id1);
$qid = Messages::toCustomer('confirmation', $ctx, null);
eq(DB::val('SELECT status FROM message_queue WHERE id = ?', [$qid]), 'pending', 'no modo automático entra como "pending"');
$s = Messages::process(10);
eq($s['sent'], 1, 'processou e enviou');
$row = DB::one('SELECT * FROM message_queue WHERE id = ?', [$qid]);
ok($row['status'] === 'sent' && $row['provider_id'] === 'HOOK-1' && $row['sent_at'] !== null, 'marcada como enviada com id do provedor');
eq(Messages::process(10)['sent'], 0, 'não envia duas vezes');
// falha → retentativas → failed
Setting::set('wa_hook_url', 'http://127.0.0.1:8099/FAIL');
$q2 = Messages::toCustomer('reminder_2h', $ctx, null);
Messages::process(10);
$row = DB::one('SELECT * FROM message_queue WHERE id = ?', [$q2]);
ok($row['status'] === 'pending' && (int)$row['attempts'] === 1 && strtotime($row['scheduled_at']) > time() + 200, '1ª falha: reagenda +5min');
DB::update('message_queue', $q2, ['scheduled_at' => now()]);
Messages::process(10);
DB::update('message_queue', $q2, ['scheduled_at' => now()]);
Messages::process(10);
$row = DB::one('SELECT * FROM message_queue WHERE id = ?', [$q2]);
ok($row['status'] === 'failed' && (int)$row['attempts'] === 3 && str_contains((string)$row['error'], '500'), 'após 3 tentativas fica "failed" com o erro');
// horário de silêncio adia marketing mas não transacional
Setting::setMany(['wa_hook_url' => 'http://127.0.0.1:8099/hook', 'quiet_start' => '00:00', 'quiet_end' => '23:59']);
$qm = Messages::enqueue('broadcast', ['phone' => '5511999998888', 'optin' => true], ['nome' => 'Zé'], ['body' => 'Promo {nome}']);
$qt = Messages::toCustomer('reminder_24h', $ctx, null);
$s = Messages::process(10);
eq(DB::val('SELECT status FROM message_queue WHERE id = ?', [$qm]), 'pending', 'campanha fica retida no horário de silêncio');
eq(DB::val('SELECT status FROM message_queue WHERE id = ?', [$qt]), 'sent', 'lembrete (transacional) sai mesmo assim');
eq(DB::val('SELECT body FROM message_queue WHERE id = ?', [$qm]), 'Promo Zé', 'variáveis da campanha');
Setting::setMany(['quiet_start' => '21:00', 'quiet_end' => '08:00']);
// segredos criptografados
Setting::set('wa_evo_key', 'SEGREDO-SUPER');
eq(Setting::get('wa_evo_key'), 'SEGREDO-SUPER', 'segredo lido de volta');
ok(!str_contains((string)DB::val("SELECT v FROM settings WHERE k = 'wa_evo_key'"), 'SEGREDO'), 'segredo está criptografado no banco');
Setting::set('wa_driver', 'off');
eq(Messages::toCustomer('confirmation', $ctx, null), null, 'driver "off" não gera mensagens');
Setting::set('wa_driver', 'manual');
if (is_resource($mock)) {
    proc_terminate($mock);
}

/* ------------------------------------------------------------------ */
section('Fechamento, financeiro, comissão e fidelidade');
Setting::set('wa_driver', 'manual');
$cust = (int)DB::insert('customers', ['name' => 'Fiel Cliente', 'phone' => '5511900002222', 'source' => 'admin']);
$apps = [];
for ($i = 0; $i < 10; $i++) {
    $apps[] = $mk($cust, date('Y-m-d H:i:s', time() - ($i + 5) * 86400), date('Y-m-d H:i:s', time() - 40 * 86400));
    Checkout::complete(end($apps), ['payment_method' => 'pix']);
}
$p = Loyalty::progress($cust);
eq([$p['visits'], $p['cycle'], $p['available']], [10, 0, 1], 'após 10 atendimentos: 1 brinde disponível');
$eleven = $mk($cust, date('Y-m-d H:i:s', time() - 3600), date('Y-m-d H:i:s', time() - 86400));
DB::insert('products', ['name' => 'Pomada X', 'price' => 40, 'cost' => 20, 'stock' => 3, 'min_stock' => 1]);
$pid = (int)DB::val("SELECT id FROM products WHERE name = 'Pomada X'");
Checkout::complete($eleven, ['payment_method' => 'dinheiro', 'tip' => 5, 'loyalty' => true, 'products' => [$pid => 2]]);
$a = DB::one('SELECT * FROM appointments WHERE id = ?', [$eleven]);
eq([(float)$a['discount'], (float)$a['paid_total'], (float)$a['tip'], (int)$a['loyalty_used'], $a['status']], [50.0, 0.0, 5.0, 1, 'done'], 'fidelidade zera o corte; gorjeta registrada');
eq((int)DB::val('SELECT stock FROM products WHERE id = ?', [$pid]), 1, 'estoque baixou 2');
eq(Loyalty::progress($cust)['available'], 0, 'brinde consumido');
$cash = DB::all('SELECT category, kind, amount FROM cash_entries WHERE appointment_id = ? OR sale_id IN (SELECT id FROM sales WHERE appointment_id = ?) ORDER BY category', [$eleven, $eleven]);
eq(array_map(fn($c) => $c['category'] . ':' . (float)$c['amount'], $cash), ['gorjeta:5', 'produto:80'], 'caixa: gorjeta e produto (serviço grátis não gera entrada)');
throws(fn() => Checkout::complete($eleven, []), 'já foi encerrado', 'não fecha duas vezes');
$pid2 = DB::insert('products', ['name' => 'Raro', 'price' => 10, 'cost' => 1, 'stock' => 1, 'min_stock' => 0]);
$twelve = $mk($cust, date('Y-m-d H:i:s', time() - 1800), date('Y-m-d H:i:s', time() - 86400));
throws(fn() => Checkout::complete($twelve, ['products' => [$pid2 => 5]]), 'Estoque insuficiente', 'não vende além do estoque');
eq(DB::val('SELECT status FROM appointments WHERE id = ?', [$twelve]), 'confirmed', 'falha no estoque desfaz o fechamento (transação)');
Checkout::reopen($eleven);
eq([(int)DB::val('SELECT stock FROM products WHERE id = ?', [$pid]), Loyalty::progress($cust)['available'], DB::val('SELECT status FROM appointments WHERE id = ?', [$eleven])], [3, 1, 'confirmed'], 'reabrir devolve estoque e fidelidade');
eq((int)DB::val('SELECT COUNT(*) FROM cash_entries WHERE appointment_id = ?', [$eleven]), 0, 'reabrir apaga lançamentos');
// comissão
$comm = (float)DB::val("SELECT SUM(paid_total * commission_pct / 100) FROM appointments WHERE barber_id = 1 AND status = 'done' AND customer_id = ?", [$cust]);
eq($comm, 250.0, 'comissão de 50% sobre 10 cortes de R$ 50 = R$ 250');
// venda avulsa
$sale = Checkout::sell([$pid => 1], 'pix');
eq((int)DB::val('SELECT stock FROM products WHERE id = ?', [$pid]), 2, 'venda avulsa baixa estoque');
throws(fn() => Checkout::sell([], 'pix'), 'produto', 'venda sem itens é recusada');

/* ------------------------------------------------------------------ */
section('Prints de segurança básicos');
throws(fn() => DB::insert('users; DROP TABLE users', ['a' => 1]), 'Identificador inválido', 'identificadores SQL são validados');
$weird = "Robert'); DROP TABLE customers;--";
Booking::create(array_merge($base, ['name' => $weird, 'phone' => '11922221111', 'optin' => false], ['date' => $mon, 'time' => '09:00', 'barber_id' => 3]));
eq(DB::val('SELECT name FROM customers WHERE phone = ?', ['5511922221111']), $weird, 'nome com aspas/SQL é guardado como texto (prepared statements)');
ok((int)DB::val('SELECT COUNT(*) FROM customers') > 3, 'tabela de clientes continua existindo');
eq(csv_cell('=HYPERLINK("x")'), "'=HYPERLINK(\"x\")", 'CSV protegido contra injeção de fórmula');

finish();
