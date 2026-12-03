<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\DB;
use App\Core\HttpException;
use App\Services\BookingException;
use App\Services\Checkout;

final class ProductController extends AdminController
{
    public function index(): string
    {
        return $this->view('admin/products', [
            'title' => 'Produtos e estoque',
            'nav' => 'produtos',
            'rows' => DB::all('SELECT * FROM products ORDER BY active DESC, name'),
            'isAdmin' => $this->isAdmin(),
        ]);
    }

    public function create(): string
    {
        return $this->view('admin/product-form', ['title' => 'Novo produto', 'nav' => 'produtos', 'p' => null]);
    }

    public function store(): never
    {
        $id = DB::insert('products', $this->validated('/admin/produtos/novo'));
        Audit::log('product.create', 'product', $id);
        flash('ok', 'Produto cadastrado.');
        $this->redirect('/admin/produtos');
    }

    public function edit(int $id): string
    {
        $p = DB::one('SELECT * FROM products WHERE id = ?', [$id]) ?? throw new HttpException(404);
        return $this->view('admin/product-form', ['title' => 'Editar produto', 'nav' => 'produtos', 'p' => $p]);
    }

    public function update(int $id): never
    {
        DB::one('SELECT id FROM products WHERE id = ?', [$id]) ?? throw new HttpException(404);
        DB::update('products', $id, $this->validated('/admin/produtos/' . $id . '/editar'));
        Audit::log('product.update', 'product', $id);
        flash('ok', 'Produto atualizado.');
        $this->redirect('/admin/produtos');
    }

    public function delete(int $id): never
    {
        if ((int)DB::val('SELECT COUNT(*) FROM sale_items WHERE product_id = ?', [$id]) > 0) {
            DB::update('products', $id, ['active' => 0]);
            flash('ok', 'O produto já teve vendas, então foi apenas desativado.');
        } else {
            DB::delete('products', $id);
            flash('ok', 'Produto excluído.');
        }
        $this->redirect('/admin/produtos');
    }

    /** Entrada/saída manual de estoque (delta positivo ou negativo). */
    public function stock(int $id): never
    {
        $delta = $this->req->int('delta');
        if ($delta === 0) {
            $this->back('/admin/produtos');
        }
        $changed = DB::run('UPDATE products SET stock = stock + ? WHERE id = ? AND stock + ? >= 0', [$delta, $id, $delta]);
        if ($changed < 1) {
            flash('error', 'O estoque não pode ficar negativo.');
        } else {
            Audit::log('product.stock', 'product', $id, ($delta > 0 ? '+' : '') . $delta);
            flash('ok', 'Estoque ajustado.');
        }
        $this->redirect('/admin/produtos');
    }

    /* ------------------------------------------------------------ vendas de balcão */

    public function sales(): string
    {
        return $this->view('admin/sales', [
            'title' => 'Vendas de produtos',
            'nav' => 'vendas',
            'products' => DB::all('SELECT id, name, price, stock FROM products WHERE active = 1 AND stock > 0 ORDER BY name'),
            'barbers' => DB::all('SELECT id, name FROM barbers WHERE active = 1 ORDER BY sort_order, name'),
            'recent' => DB::all(
                "SELECT s.*, c.name AS cname, b.name AS bname,
                        (SELECT GROUP_CONCAT(CONCAT(i.qty, 'x ', i.name) SEPARATOR ', ') FROM sale_items i WHERE i.sale_id = s.id) AS items
                 FROM sales s LEFT JOIN customers c ON c.id = s.customer_id LEFT JOIN barbers b ON b.id = s.barber_id
                 ORDER BY s.id DESC LIMIT 30"
            ),
        ]);
    }

    public function sell(): never
    {
        $products = [];
        foreach ((array)$this->req->input('products', []) as $pid => $qty) {
            if ((int)$qty > 0) {
                $products[(int)$pid] = (int)$qty;
            }
        }
        $customer = null;
        if (($phone = $this->req->str('customer_phone')) !== '') {
            $n = \App\Services\Phone::normalize($phone);
            $customer = $n ? (DB::val('SELECT id FROM customers WHERE phone = ?', [$n]) ?: null) : null;
            if (!$customer) {
                $this->fail('Cliente não encontrado com esse WhatsApp. Deixe em branco para venda sem cliente.', '/admin/vendas');
            }
        }
        try {
            $id = Checkout::sell($products, $this->req->str('payment_method', 'dinheiro'), $customer ? (int)$customer : null, $this->req->int('barber_id') ?: null);
            flash('ok', 'Venda #' . $id . ' registrada.');
        } catch (BookingException $e) {
            $this->fail($e->getMessage(), '/admin/vendas');
        }
        $this->redirect('/admin/vendas');
    }

    private function validated(string $url): array
    {
        $name = $this->req->str('name');
        if (mb_strlen($name) < 2) {
            $this->fail('Informe o nome do produto.', $url);
        }
        $price = $this->req->money('price');
        $cost = $this->req->money('cost');
        if ($price < 0 || $cost < 0) {
            $this->fail('Preço e custo não podem ser negativos.', $url);
        }
        return [
            'name' => mb_substr($name, 0, 120),
            'sku' => mb_substr($this->req->str('sku'), 0, 60) ?: null,
            'price' => $price,
            'cost' => $cost,
            'stock' => max(0, $this->req->int('stock')),
            'min_stock' => max(0, $this->req->int('min_stock')),
            'active' => $this->req->bool('active') ? 1 : 0,
        ];
    }
}
