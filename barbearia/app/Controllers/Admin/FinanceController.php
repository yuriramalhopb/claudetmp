<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\DB;
use App\Core\HttpException;
use App\Services\Checkout;

final class FinanceController extends AdminController
{
    public const CATEGORIES = [
        'in' => ['servico' => 'Serviços', 'produto' => 'Produtos', 'gorjeta' => 'Gorjetas', 'outros' => 'Outras entradas'],
        'out' => ['aluguel' => 'Aluguel', 'compra' => 'Compra de produtos/insumos', 'comissao' => 'Comissões', 'salario' => 'Salários', 'contas' => 'Água, luz, internet', 'marketing' => 'Marketing', 'impostos' => 'Impostos', 'manutencao' => 'Manutenção', 'outros' => 'Outras saídas'],
    ];

    public function index(): string
    {
        $from = $this->dateParam('de', date('Y-m-01'));
        $to = $this->dateParam('ate', date('Y-m-d'));
        $kind = $this->req->str('tipo');
        $sql = ' FROM cash_entries e LEFT JOIN barbers b ON b.id = e.barber_id WHERE e.occurred_on BETWEEN ? AND ?';
        $params = [$from, $to];
        if (in_array($kind, ['in', 'out'], true)) {
            $sql .= ' AND e.kind = ?';
            $params[] = $kind;
        }
        $rows = DB::all('SELECT e.*, b.name AS bname' . $sql . ' ORDER BY e.occurred_on DESC, e.id DESC LIMIT 1000', $params);
        $sum = DB::one("SELECT COALESCE(SUM(CASE WHEN kind='in' THEN amount END),0) AS inflow, COALESCE(SUM(CASE WHEN kind='out' THEN amount END),0) AS outflow FROM cash_entries WHERE occurred_on BETWEEN ? AND ?", [$from, $to]);
        $byMethod = DB::all("SELECT COALESCE(method,'—') AS method, SUM(amount) AS total FROM cash_entries WHERE kind='in' AND occurred_on BETWEEN ? AND ? GROUP BY method ORDER BY total DESC", [$from, $to]);
        $byCategory = DB::all('SELECT kind, category, SUM(amount) AS total FROM cash_entries WHERE occurred_on BETWEEN ? AND ? GROUP BY kind, category ORDER BY kind, total DESC', [$from, $to]);

        if ($this->req->str('export') === 'csv') {
            Audit::log('finance.export', null, null, "$from a $to");
            send_csv("financeiro-$from-$to.csv", ['Data', 'Tipo', 'Categoria', 'Descrição', 'Valor', 'Forma', 'Profissional'],
                array_map(static fn($r) => [fdate($r['occurred_on']), $r['kind'] === 'in' ? 'Entrada' : 'Saída', $r['category'], $r['description'], num($r['amount']), $r['method'], $r['bname']], $rows));
        }
        return $this->view('admin/finance', [
            'title' => 'Financeiro', 'nav' => 'financeiro', 'rows' => $rows, 'from' => $from, 'to' => $to, 'kind' => $kind,
            'sum' => $sum, 'byMethod' => $byMethod, 'byCategory' => $byCategory, 'categories' => self::CATEGORIES,
            'barbers' => DB::all('SELECT id, name FROM barbers WHERE active = 1 ORDER BY name'),
        ]);
    }

    public function store(): never
    {
        $kind = $this->req->str('kind') === 'in' ? 'in' : 'out';
        $cat = $this->req->str('category');
        if (!isset(self::CATEGORIES[$kind][$cat])) {
            $this->fail('Escolha a categoria.', '/admin/financeiro');
        }
        $amount = $this->req->money('amount');
        if ($amount <= 0 || $amount > 9999999) {
            $this->fail('Informe um valor maior que zero.', '/admin/financeiro');
        }
        $date = $this->dateParam('date');
        $id = Checkout::cash($kind, $cat, $this->req->str('description') ?: null, $amount, $this->req->str('method') ?: null, $date, $this->req->int('barber_id') ?: null);
        Audit::log('cash.create', 'cash', $id, $kind . ' ' . $amount);
        flash('ok', 'Lançamento registrado.');
        $this->redirect('/admin/financeiro');
    }

    public function delete(int $id): never
    {
        $e = DB::one('SELECT * FROM cash_entries WHERE id = ?', [$id]) ?? throw new HttpException(404);
        if ($e['appointment_id'] || $e['sale_id']) {
            $this->fail('Este lançamento veio de um atendimento/venda. Para desfazer, reabra o atendimento.', '/admin/financeiro');
        }
        DB::delete('cash_entries', $id);
        Audit::log('cash.delete', 'cash', $id, $e['kind'] . ' ' . $e['amount']);
        flash('ok', 'Lançamento excluído.');
        $this->back('/admin/financeiro');
    }

    /* ------------------------------------------------------------ comissões */

    public function commissions(): string
    {
        $from = $this->dateParam('de', date('Y-m-01'));
        $to = $this->dateParam('ate', date('Y-m-d'));
        $own = $this->ownBarber();
        $rows = DB::all(
            "SELECT b.id, b.name, b.commission_pct,
                    COUNT(a.id) AS cnt, COALESCE(SUM(a.paid_total),0) AS base,
                    COALESCE(SUM(a.paid_total * a.commission_pct / 100),0) AS commission, COALESCE(SUM(a.tip),0) AS tips
             FROM barbers b LEFT JOIN appointments a ON a.barber_id = b.id AND a.status = 'done' AND a.completed_at >= ? AND a.completed_at < ?
             " . ($own ? 'WHERE b.id = ' . (int)$own : 'WHERE b.active = 1') . ' GROUP BY b.id, b.name, b.commission_pct ORDER BY b.name',
            [$from . ' 00:00:00', date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00']
        );
        $paid = [];
        foreach (DB::all("SELECT barber_id, SUM(amount) AS total FROM cash_entries WHERE kind = 'out' AND category = 'comissao' AND occurred_on BETWEEN ? AND ? AND barber_id IS NOT NULL GROUP BY barber_id", [$from, $to]) as $r) {
            $paid[(int)$r['barber_id']] = (float)$r['total'];
        }
        return $this->view('admin/commissions', [
            'title' => 'Comissões', 'nav' => 'comissoes', 'rows' => $rows, 'paid' => $paid, 'from' => $from, 'to' => $to, 'canPay' => $this->isAdmin(),
        ]);
    }

    public function payCommission(): never
    {
        $barber = $this->req->int('barber_id');
        $amount = $this->req->money('amount');
        $name = DB::val('SELECT name FROM barbers WHERE id = ?', [$barber]);
        if (!$name || $amount <= 0) {
            $this->fail('Informe o profissional e um valor maior que zero.', '/admin/comissoes');
        }
        $id = Checkout::cash('out', 'comissao', 'Pagamento de comissão — ' . $name, $amount, $this->req->str('method', 'pix'), date('Y-m-d'), $barber);
        Audit::log('commission.pay', 'cash', $id, $name . ' ' . $amount);
        flash('ok', 'Pagamento de comissão registrado no caixa.');
        $this->back('/admin/comissoes');
    }
}
