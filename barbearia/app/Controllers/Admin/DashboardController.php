<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\DB;
use App\Models\Appointment;

final class DashboardController extends AdminController
{
    public function index(): string
    {
        $own = $this->ownBarber();
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');
        $bw = $own ? ' AND a.barber_id = ' . (int)$own : '';

        $upcoming = DB::all(
            Appointment::BASE . " WHERE a.starts_at >= ? AND a.starts_at < ? AND a.status IN ('pending','confirmed','in_progress')" . $bw . ' ORDER BY a.starts_at LIMIT 10',
            [date('Y-m-d H:i:s', time() - 1800), $today . ' 23:59:59']
        );
        $todayCount = DB::one(
            "SELECT COUNT(*) AS total,
                    SUM(a.status = 'done') AS done,
                    SUM(a.status IN ('pending','confirmed','in_progress')) AS open,
                    SUM(a.status = 'no_show') AS noshow
             FROM appointments a WHERE a.starts_at >= ? AND a.starts_at < ? AND a.status <> 'cancelled'" . $bw,
            [$today . ' 00:00:00', date('Y-m-d', strtotime('+1 day')) . ' 00:00:00']
        );
        $data = [
            'title' => 'Painel',
            'nav' => 'dashboard',
            'upcoming' => $upcoming,
            'today' => $todayCount,
            'pendingConfirm' => (int)DB::val("SELECT COUNT(*) FROM appointments a WHERE a.status = 'pending' AND a.starts_at > ?" . $bw, [now()]),
            'needCheckout' => (int)DB::val("SELECT COUNT(*) FROM appointments a WHERE a.status IN ('pending','confirmed','in_progress') AND a.ends_at < ?" . $bw, [now()]),
            'isAdmin' => $this->isAdmin(),
            'ownBarber' => $own,
        ];

        if ($this->isAdmin()) {
            $data['revToday'] = (float)DB::val("SELECT COALESCE(SUM(amount),0) FROM cash_entries WHERE kind = 'in' AND occurred_on = ?", [$today]);
            $data['revMonth'] = (float)DB::val("SELECT COALESCE(SUM(amount),0) FROM cash_entries WHERE kind = 'in' AND occurred_on >= ?", [$monthStart]);
            $data['expMonth'] = (float)DB::val("SELECT COALESCE(SUM(amount),0) FROM cash_entries WHERE kind = 'out' AND occurred_on >= ?", [$monthStart]);
            $m = DB::one(
                "SELECT COUNT(*) AS done, COALESCE(AVG(paid_total),0) AS ticket FROM appointments WHERE status = 'done' AND completed_at >= ?",
                [$monthStart . ' 00:00:00']
            );
            $data['doneMonth'] = (int)$m['done'];
            $data['ticket'] = (float)$m['ticket'];
            $data['newCustomers'] = (int)DB::val('SELECT COUNT(*) FROM customers WHERE created_at >= ?', [$monthStart . ' 00:00:00']);
            $nm = DB::one(
                "SELECT SUM(status = 'no_show') AS ns, COUNT(*) AS total FROM appointments WHERE status IN ('done','no_show') AND starts_at >= ?",
                [$monthStart . ' 00:00:00']
            );
            $data['noShowRate'] = (int)$nm['total'] > 0 ? round((int)$nm['ns'] * 100 / (int)$nm['total'], 1) : 0.0;

            $series = [];
            foreach (DB::all("SELECT occurred_on AS d, SUM(amount) AS v FROM cash_entries WHERE kind = 'in' AND occurred_on >= ? GROUP BY occurred_on", [date('Y-m-d', strtotime('-13 days'))]) as $r) {
                $series[$r['d']] = (float)$r['v'];
            }
            $chart = [];
            for ($i = 13; $i >= 0; $i--) {
                $d = date('Y-m-d', strtotime("-$i days"));
                $chart[] = ['d' => $d, 'v' => $series[$d] ?? 0.0];
            }
            $data['chart'] = $chart;
            $data['lowStock'] = DB::all('SELECT name, stock, min_stock FROM products WHERE active = 1 AND stock <= min_stock ORDER BY stock LIMIT 6');
            $data['failedMsgs'] = (int)DB::val("SELECT COUNT(*) FROM message_queue WHERE status = 'failed' AND created_at >= ?", [date('Y-m-d H:i:s', time() - 7 * 86400)]);
            $data['manualMsgs'] = (int)DB::val("SELECT COUNT(*) FROM message_queue WHERE status = 'manual'");
            $r = DB::one('SELECT ROUND(AVG(rating),1) AS avg, COUNT(*) AS total FROM reviews WHERE published = 1');
            $data['rating'] = $r;
            $data['hiddenReviews'] = (int)DB::val('SELECT COUNT(*) FROM reviews WHERE published = 0');
        } else {
            $data['manualMsgs'] = (int)DB::val("SELECT COUNT(*) FROM message_queue WHERE status = 'manual'");
        }
        return $this->view('admin/dashboard', $data);
    }
}
