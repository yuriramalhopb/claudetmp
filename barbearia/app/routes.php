<?php
declare(strict_types=1);

/** @var \App\Core\Router $router */

use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\Admin\AccountController;
use App\Controllers\Admin\AppointmentController;
use App\Controllers\Admin\AuditController;
use App\Controllers\Admin\BarberController;
use App\Controllers\Admin\CustomerController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\FinanceController;
use App\Controllers\Admin\GalleryController;
use App\Controllers\Admin\ProductController;
use App\Controllers\Admin\ReportController;
use App\Controllers\Admin\ReviewController;
use App\Controllers\Admin\ServiceController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\TimeOffController;
use App\Controllers\Admin\UserController;
use App\Controllers\Admin\WhatsappController;
use App\Controllers\BookingController;
use App\Controllers\InstallController;
use App\Controllers\SiteController;

const STAFF = [];                            // qualquer usuário logado
const ADM = ['admin'];
const FRONT = ['admin', 'reception'];        // administrador e recepção
const OPS = ['admin', 'reception', 'barber'];

/* ------------------------------------------------------------------ público */
$router->get('/', [SiteController::class, 'home']);
$router->get('/privacidade', [SiteController::class, 'privacy']);
$router->get('/api/ping', [SiteController::class, 'ping']);
$router->get('/cron/{token}', [SiteController::class, 'cron']);

$router->get('/instalar', [InstallController::class, 'form']);
$router->post('/instalar', [InstallController::class, 'run']);

$router->get('/agendar', [BookingController::class, 'form']);
$router->get('/api/slots', [BookingController::class, 'slots']);
$router->get('/api/days', [BookingController::class, 'days']);
$router->post('/api/agendar', [BookingController::class, 'store']);
$router->get('/agendamento/{token}', [BookingController::class, 'show']);
$router->post('/agendamento/{token}/cancelar', [BookingController::class, 'cancel']);
$router->get('/agendamento/{token}/remarcar', [BookingController::class, 'rescheduleForm']);
$router->post('/agendamento/{token}/remarcar', [BookingController::class, 'reschedule']);
$router->get('/agendamento/{token}/calendario.ics', [BookingController::class, 'ics']);
$router->get('/avaliar/{token}', [BookingController::class, 'reviewForm']);
$router->post('/avaliar/{token}', [BookingController::class, 'reviewStore']);

$router->get('/login', [AuthController::class, 'form']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout'], STAFF);

/* ------------------------------------------------------------------ app Android */
$router->get('/api/app/poll', [ApiController::class, 'poll'], STAFF);

/* ------------------------------------------------------------------ painel */
$router->get('/admin', [DashboardController::class, 'index'], OPS);

// Agenda e agendamentos
$router->get('/admin/agenda', [AppointmentController::class, 'agenda'], OPS);
$router->get('/admin/agendamentos', [AppointmentController::class, 'index'], OPS);
$router->get('/admin/agendamentos/novo', [AppointmentController::class, 'create'], OPS);
$router->post('/admin/agendamentos', [AppointmentController::class, 'store'], OPS);
$router->get('/admin/agendamentos/{id}', [AppointmentController::class, 'show'], OPS);
$router->post('/admin/agendamentos/{id}/status', [AppointmentController::class, 'status'], OPS);
$router->post('/admin/agendamentos/{id}/pagamento', [AppointmentController::class, 'checkout'], OPS);
$router->post('/admin/agendamentos/{id}/remarcar', [AppointmentController::class, 'reschedule'], OPS);
$router->post('/admin/agendamentos/{id}/notas', [AppointmentController::class, 'notes'], OPS);
$router->post('/admin/agendamentos/{id}/mensagem', [AppointmentController::class, 'message'], FRONT);
$router->get('/admin/api/slots', [AppointmentController::class, 'slots'], OPS);
$router->get('/admin/api/clientes', [AppointmentController::class, 'customers'], OPS);

// Clientes
$router->get('/admin/clientes', [CustomerController::class, 'index'], OPS);
$router->get('/admin/clientes/novo', [CustomerController::class, 'create'], FRONT);
$router->post('/admin/clientes', [CustomerController::class, 'store'], FRONT);
$router->get('/admin/clientes/{id}', [CustomerController::class, 'show'], OPS);
$router->get('/admin/clientes/{id}/editar', [CustomerController::class, 'edit'], FRONT);
$router->post('/admin/clientes/{id}', [CustomerController::class, 'update'], FRONT);
$router->post('/admin/clientes/{id}/excluir', [CustomerController::class, 'delete'], ADM);
$router->post('/admin/clientes/{id}/mensagem', [CustomerController::class, 'message'], FRONT);

// Catálogo e equipe
$router->get('/admin/servicos', [ServiceController::class, 'index'], FRONT);
$router->get('/admin/servicos/novo', [ServiceController::class, 'create'], ADM);
$router->post('/admin/servicos', [ServiceController::class, 'store'], ADM);
$router->get('/admin/servicos/{id}/editar', [ServiceController::class, 'edit'], ADM);
$router->post('/admin/servicos/{id}', [ServiceController::class, 'update'], ADM);
$router->post('/admin/servicos/{id}/excluir', [ServiceController::class, 'delete'], ADM);

$router->get('/admin/equipe', [BarberController::class, 'index'], FRONT);
$router->get('/admin/equipe/novo', [BarberController::class, 'create'], ADM);
$router->post('/admin/equipe', [BarberController::class, 'store'], ADM);
$router->get('/admin/equipe/{id}/editar', [BarberController::class, 'edit'], ADM);
$router->post('/admin/equipe/{id}', [BarberController::class, 'update'], ADM);
$router->post('/admin/equipe/{id}/excluir', [BarberController::class, 'delete'], ADM);

$router->get('/admin/folgas', [TimeOffController::class, 'index'], FRONT);
$router->post('/admin/folgas', [TimeOffController::class, 'store'], FRONT);
$router->post('/admin/folgas/{id}/excluir', [TimeOffController::class, 'delete'], FRONT);

// Produtos e vendas
$router->get('/admin/produtos', [ProductController::class, 'index'], FRONT);
$router->get('/admin/produtos/novo', [ProductController::class, 'create'], ADM);
$router->post('/admin/produtos', [ProductController::class, 'store'], ADM);
$router->get('/admin/produtos/{id}/editar', [ProductController::class, 'edit'], ADM);
$router->post('/admin/produtos/{id}', [ProductController::class, 'update'], ADM);
$router->post('/admin/produtos/{id}/excluir', [ProductController::class, 'delete'], ADM);
$router->post('/admin/produtos/{id}/estoque', [ProductController::class, 'stock'], FRONT);
$router->get('/admin/vendas', [ProductController::class, 'sales'], FRONT);
$router->post('/admin/vendas', [ProductController::class, 'sell'], FRONT);

// Financeiro (só administrador); comissões também para o barbeiro ver as dele
$router->get('/admin/financeiro', [FinanceController::class, 'index'], ADM);
$router->post('/admin/financeiro', [FinanceController::class, 'store'], ADM);
$router->post('/admin/financeiro/{id}/excluir', [FinanceController::class, 'delete'], ADM);
$router->get('/admin/comissoes', [FinanceController::class, 'commissions'], OPS);
$router->post('/admin/comissoes/pagar', [FinanceController::class, 'payCommission'], ADM);
$router->get('/admin/relatorios', [ReportController::class, 'index'], ADM);

// WhatsApp
$router->get('/admin/whatsapp', [WhatsappController::class, 'index'], FRONT);
$router->get('/admin/whatsapp/fila', [WhatsappController::class, 'queue'], FRONT);
$router->post('/admin/whatsapp/fila/{id}/reenviar', [WhatsappController::class, 'retry'], FRONT);
$router->post('/admin/whatsapp/fila/{id}/cancelar', [WhatsappController::class, 'cancel'], FRONT);
$router->post('/admin/whatsapp/fila/{id}/enviado', [WhatsappController::class, 'markSent'], FRONT);
$router->post('/admin/whatsapp/enviar-agora', [WhatsappController::class, 'sendNow'], FRONT);
$router->get('/admin/whatsapp/modelos', [WhatsappController::class, 'templates'], ADM);
$router->post('/admin/whatsapp/modelos', [WhatsappController::class, 'saveTemplates'], ADM);
$router->post('/admin/whatsapp/modelos/{code}/restaurar', [WhatsappController::class, 'resetTemplate'], ADM);
$router->get('/admin/whatsapp/campanha', [WhatsappController::class, 'campaign'], ADM);
$router->post('/admin/whatsapp/campanha', [WhatsappController::class, 'sendCampaign'], ADM);
$router->get('/admin/whatsapp/config', [WhatsappController::class, 'config'], ADM);
$router->post('/admin/whatsapp/config', [WhatsappController::class, 'saveConfig'], ADM);
$router->post('/admin/whatsapp/teste', [WhatsappController::class, 'test'], ADM);

// Conteúdo e sistema
$router->get('/admin/avaliacoes', [ReviewController::class, 'index'], FRONT);
$router->post('/admin/avaliacoes/{id}/publicar', [ReviewController::class, 'toggle'], ADM);
$router->get('/admin/galeria', [GalleryController::class, 'index'], FRONT);
$router->post('/admin/galeria', [GalleryController::class, 'upload'], FRONT);
$router->post('/admin/galeria/{id}/excluir', [GalleryController::class, 'delete'], FRONT);
$router->get('/admin/configuracoes', [SettingsController::class, 'index'], ADM);
$router->post('/admin/configuracoes', [SettingsController::class, 'save'], ADM);
$router->get('/admin/usuarios', [UserController::class, 'index'], ADM);
$router->get('/admin/usuarios/novo', [UserController::class, 'create'], ADM);
$router->post('/admin/usuarios', [UserController::class, 'store'], ADM);
$router->get('/admin/usuarios/{id}/editar', [UserController::class, 'edit'], ADM);
$router->post('/admin/usuarios/{id}', [UserController::class, 'update'], ADM);
$router->get('/admin/auditoria', [AuditController::class, 'index'], ADM);
$router->get('/admin/conta', [AccountController::class, 'index'], OPS);
$router->post('/admin/conta', [AccountController::class, 'update'], OPS);
