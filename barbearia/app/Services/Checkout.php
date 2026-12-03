<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\DB;

/** Fechamento de atendimento (pagamento, comissão, estoque) e vendas avulsas. */
final class Checkout
{
    /**
     * @param array{payment_method?:string,discount?:float,tip?:float,loyalty?:bool,products?:array<int,int>} $in
     */
    public static function complete(int $apptId, array $in): void
    {
        $method = self::method($in['payment_method'] ?? 'dinheiro');
        DB::tx(function () use ($apptId, $in, $method): void {
            $a = DB::one('SELECT * FROM appointments WHERE id = ? FOR UPDATE', [$apptId]);
            if (!$a) {
                throw new BookingException('Agendamento não encontrado.');
            }
            if (in_array($a['status'], ['done', 'cancelled'], true)) {
                throw new BookingException('Este atendimento já foi encerrado.');
            }
            $total = (float)$a['services_total'];
            $discount = max(0.0, min($total, (float)($in['discount'] ?? 0)));
            $loyalty = 0;
            if (!empty($in['loyalty'])) {
                $p = Loyalty::progress((int)$a['customer_id']);
                if ($p['enabled'] && $p['available'] > 0) {
                    $first = (float)DB::val('SELECT price FROM appointment_services WHERE appointment_id = ? ORDER BY id LIMIT 1', [$apptId]);
                    $discount = max($discount, min($total, $first));
                    $loyalty = 1;
                    DB::run('UPDATE customers SET loyalty_redeemed = loyalty_redeemed + 1 WHERE id = ?', [$a['customer_id']]);
                }
            }
            $net = round($total - $discount, 2);
            $tip = max(0.0, round((float)($in['tip'] ?? 0), 2));
            $pct = (float)DB::val('SELECT commission_pct FROM barbers WHERE id = ?', [$a['barber_id']]);
            $today = date('Y-m-d');

            DB::update('appointments', $apptId, [
                'status' => 'done',
                'discount' => $discount,
                'tip' => $tip,
                'paid_total' => $net,
                'payment_method' => $method,
                'commission_pct' => $pct,
                'loyalty_used' => $loyalty,
                'completed_at' => now(),
            ]);
            if ($net > 0) {
                self::cash('in', 'servico', 'Atendimento #' . $apptId, $net, $method, $today, (int)$a['barber_id'], $apptId, null);
            }
            if ($tip > 0) {
                self::cash('in', 'gorjeta', 'Gorjeta atendimento #' . $apptId, $tip, $method, $today, (int)$a['barber_id'], $apptId, null);
            }
            $products = array_filter($in['products'] ?? [], static fn($q) => (int)$q > 0);
            if ($products) {
                self::createSale($products, $method, (int)$a['customer_id'], (int)$a['barber_id'], $apptId);
            }
        });
        Audit::log('appointment.checkout', 'appointment', $apptId);
    }

    /** Venda avulsa de produtos (balcão). */
    public static function sell(array $products, string $method, ?int $customerId = null, ?int $barberId = null): int
    {
        $products = array_filter($products, static fn($q) => (int)$q > 0);
        if (!$products) {
            throw new BookingException('Escolha pelo menos um produto.');
        }
        $method = self::method($method);
        $id = DB::tx(fn() => self::createSale($products, $method, $customerId, $barberId, null));
        Audit::log('sale.create', 'sale', $id);
        return $id;
    }

    /** Desfaz um fechamento (apaga lançamentos, devolve estoque e fidelidade). */
    public static function reopen(int $apptId): void
    {
        DB::tx(function () use ($apptId): void {
            $a = DB::one('SELECT * FROM appointments WHERE id = ? FOR UPDATE', [$apptId]);
            if (!$a || $a['status'] !== 'done') {
                throw new BookingException('Só atendimentos concluídos podem ser reabertos.');
            }
            foreach (DB::all('SELECT id FROM sales WHERE appointment_id = ?', [$apptId]) as $s) {
                foreach (DB::all('SELECT product_id, qty FROM sale_items WHERE sale_id = ?', [$s['id']]) as $it) {
                    if ($it['product_id']) {
                        DB::run('UPDATE products SET stock = stock + ? WHERE id = ?', [$it['qty'], $it['product_id']]);
                    }
                }
                DB::run('DELETE FROM cash_entries WHERE sale_id = ?', [$s['id']]);
                DB::delete('sales', (int)$s['id']);
            }
            DB::run('DELETE FROM cash_entries WHERE appointment_id = ?', [$apptId]);
            if ($a['loyalty_used']) {
                DB::run('UPDATE customers SET loyalty_redeemed = GREATEST(0, loyalty_redeemed - 1) WHERE id = ?', [$a['customer_id']]);
            }
            DB::update('appointments', $apptId, [
                'status' => 'confirmed', 'discount' => 0, 'tip' => 0, 'paid_total' => null, 'payment_method' => null,
                'commission_pct' => null, 'loyalty_used' => 0, 'completed_at' => null,
            ]);
        });
        Audit::log('appointment.reopen', 'appointment', $apptId);
    }

    public static function cash(string $kind, string $category, ?string $desc, float $amount, ?string $method, string $date, ?int $barberId = null, ?int $apptId = null, ?int $saleId = null): int
    {
        return DB::insert('cash_entries', [
            'kind' => $kind,
            'category' => $category,
            'description' => $desc !== null ? mb_substr($desc, 0, 255) : null,
            'amount' => round($amount, 2),
            'method' => $method,
            'occurred_on' => $date,
            'barber_id' => $barberId,
            'appointment_id' => $apptId,
            'sale_id' => $saleId,
            'created_by' => Auth::id(),
        ]);
    }

    /** @param array<int,int|string> $products id => quantidade */
    private static function createSale(array $products, string $method, ?int $customerId, ?int $barberId, ?int $apptId): int
    {
        $lines = [];
        $total = 0.0;
        foreach ($products as $pid => $qty) {
            $qty = (int)$qty;
            $p = DB::one('SELECT * FROM products WHERE id = ? AND active = 1 FOR UPDATE', [(int)$pid]);
            if (!$p) {
                throw new BookingException('Produto não encontrado.');
            }
            if ((int)$p['stock'] < $qty) {
                throw new BookingException('Estoque insuficiente de "' . $p['name'] . '" (restam ' . $p['stock'] . ').');
            }
            $lines[] = [$p, $qty];
            $total += (float)$p['price'] * $qty;
        }
        $total = round($total, 2);
        $saleId = DB::insert('sales', [
            'appointment_id' => $apptId,
            'customer_id' => $customerId,
            'barber_id' => $barberId,
            'total' => $total,
            'payment_method' => $method,
            'created_by' => Auth::id(),
        ]);
        foreach ($lines as [$p, $qty]) {
            DB::insert('sale_items', ['sale_id' => $saleId, 'product_id' => $p['id'], 'name' => $p['name'], 'qty' => $qty, 'unit_price' => $p['price']]);
            DB::run('UPDATE products SET stock = stock - ? WHERE id = ?', [$qty, $p['id']]);
        }
        self::cash('in', 'produto', 'Venda #' . $saleId, $total, $method, date('Y-m-d'), $barberId, $apptId, $saleId);
        return $saleId;
    }

    private static function method(string $m): string
    {
        return isset(PAYMENT_METHODS[$m]) ? $m : 'dinheiro';
    }
}
