<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\DB;

final class ReportController extends AdminController
{
    public function index(): string
    {
        $from = $this->dateParam('de', date('Y-m-01'));
        $to = $this->dateParam('ate', date('Y-m-d'));
        $a = $from . ' 00:00:00';
        $b = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00';

        $barbers = DB::all(
            "SELECT b.name, COUNT(a.id) AS cnt, COALESCE(SUM(a.paid_total),0) AS revenue, COALESCE(AVG(a.paid_total),0) AS ticket,
                    (SELECT ROUND(AVG(r.rating),1) FROM reviews r WHERE r.barber_id = b.id AND r.created_at >= ? AND r.created_at < ?) AS rating
             FROM barbers b LEFT JOIN appointments a ON a.barber_id = b.id AND a.status = 'done' AND a.completed_at >= ? AND a.completed_at < ?
             GROUP BY b.id, b.name ORDER BY revenue DESC",
            [$a, $b, $a, $b]
        );
        $services = DB::all(
            "SELECT s.name, COUNT(*) AS cnt, SUM(s.price) AS revenue FROM appointment_services s JOIN appointments a ON a.id = s.appointment_id
             WHERE a.status = 'done' AND a.completed_at >= ? AND a.completed_at < ? GROUP BY s.name ORDER BY cnt DESC LIMIT 20",
            [$a, $b]
        );
        $status = DB::all('SELECT status, COUNT(*) AS cnt FROM appointments WHERE starts_at >= ? AND starts_at < ? GROUP BY status', [$a, $b]);
        $weekdays = DB::all(
            "SELECT DAYOFWEEK(starts_at) - 1 AS wd, COUNT(*) AS cnt FROM appointments WHERE status = 'done' AND starts_at >= ? AND starts_at < ? GROUP BY wd ORDER BY wd",
            [$a, $b]
        );
        $hoursTop = DB::all(
            "SELECT HOUR(starts_at) AS h, COUNT(*) AS cnt FROM appointments WHERE status = 'done' AND starts_at >= ? AND starts_at < ? GROUP BY h ORDER BY h",
            [$a, $b]
        );
        $customers = DB::one(
            "SELECT COUNT(DISTINCT a.customer_id) AS active,
                    COUNT(DISTINCT CASE WHEN c.created_at >= ? AND c.created_at < ? THEN a.customer_id END) AS fresh
             FROM appointments a JOIN customers c ON c.id = a.customer_id WHERE a.status = 'done' AND a.completed_at >= ? AND a.completed_at < ?",
            [$a, $b, $a, $b]
        );
        $top = DB::all(
            "SELECT c.id, c.name, COUNT(*) AS cnt, SUM(a.paid_total) AS spent FROM appointments a JOIN customers c ON c.id = a.customer_id
             WHERE a.status = 'done' AND a.completed_at >= ? AND a.completed_at < ? GROUP BY c.id, c.name ORDER BY spent DESC LIMIT 10",
            [$a, $b]
        );
        $daily = DB::all("SELECT occurred_on AS d, SUM(amount) AS v FROM cash_entries WHERE kind = 'in' AND occurred_on BETWEEN ? AND ? GROUP BY occurred_on ORDER BY occurred_on", [$from, $to]);
        $products = DB::all(
            'SELECT i.name, SUM(i.qty) AS qty, SUM(i.qty * i.unit_price) AS revenue FROM sale_items i JOIN sales s ON s.id = i.sale_id
             WHERE s.created_at >= ? AND s.created_at < ? GROUP BY i.name ORDER BY qty DESC LIMIT 10',
            [$a, $b]
        );

        if (($e = $this->req->str('export')) !== '') {
            Audit::log('report.export', null, null, $e);
            if ($e === 'barbeiros') {
                send_csv("relatorio-profissionais-$from-$to.csv", ['Profissional', 'Atendimentos', 'Faturamento', 'Ticket médio', 'Nota'], array_map(static fn($r) => [$r['name'], $r['cnt'], num($r['revenue']), num($r['ticket']), $r['rating']], $barbers));
            }
            if ($e === 'servicos') {
                send_csv("relatorio-servicos-$from-$to.csv", ['Serviço', 'Qtde', 'Valor'], array_map(static fn($r) => [$r['name'], $r['cnt'], num($r['revenue'])], $services));
            }
            if ($e === 'atendimentos') {
                $rows = DB::all(\App\Models\Appointment::BASE . ' WHERE a.starts_at >= ? AND a.starts_at < ? ORDER BY a.starts_at', [$a, $b]);
                send_csv("atendimentos-$from-$to.csv", ['Data', 'Hora', 'Cliente', 'Profissional', 'Serviços', 'Status', 'Valor', 'Forma'], array_map(static fn($r) => [fdate($r['starts_at']), ftime($r['starts_at']), $r['cname'], $r['bname'], $r['services_names'], status_label($r['status']), num($r['paid_total'] ?? $r['services_total']), $r['payment_method']], $rows));
            }
        }
        return $this->view('admin/reports', compact('barbers', 'services', 'status', 'weekdays', 'hoursTop', 'customers', 'top', 'daily', 'products', 'from', 'to') + ['title' => 'Relatórios', 'nav' => 'relatorios']);
    }
}
