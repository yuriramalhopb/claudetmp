<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\DB;
use App\Core\HttpException;

final class ServiceController extends AdminController
{
    public function index(): string
    {
        return $this->view('admin/services', [
            'title' => 'Serviços',
            'nav' => 'servicos',
            'rows' => DB::all('SELECT * FROM services ORDER BY active DESC, category, sort_order, name'),
        ]);
    }

    public function create(): string
    {
        return $this->view('admin/service-form', ['title' => 'Novo serviço', 'nav' => 'servicos', 's' => null, 'categories' => $this->categories()]);
    }

    public function store(): never
    {
        $data = $this->validated('/admin/servicos/novo');
        $id = DB::insert('services', $data);
        // Novo serviço já fica disponível para todos os profissionais (ajuste em Equipe).
        DB::run('INSERT IGNORE INTO barber_services (barber_id, service_id) SELECT id, ? FROM barbers', [$id]);
        Audit::log('service.create', 'service', $id, $data['name']);
        flash('ok', 'Serviço criado e liberado para todos os profissionais.');
        $this->redirect('/admin/servicos');
    }

    public function edit(int $id): string
    {
        $s = DB::one('SELECT * FROM services WHERE id = ?', [$id]) ?? throw new HttpException(404);
        return $this->view('admin/service-form', ['title' => 'Editar serviço', 'nav' => 'servicos', 's' => $s, 'categories' => $this->categories()]);
    }

    public function update(int $id): never
    {
        DB::one('SELECT id FROM services WHERE id = ?', [$id]) ?? throw new HttpException(404);
        DB::update('services', $id, $this->validated('/admin/servicos/' . $id . '/editar'));
        Audit::log('service.update', 'service', $id);
        flash('ok', 'Serviço atualizado.');
        $this->redirect('/admin/servicos');
    }

    public function delete(int $id): never
    {
        DB::delete('services', $id);
        Audit::log('service.delete', 'service', $id);
        flash('ok', 'Serviço excluído (o histórico de atendimentos continua guardado).');
        $this->redirect('/admin/servicos');
    }

    private function categories(): array
    {
        return array_column(DB::all('SELECT DISTINCT category FROM services ORDER BY category'), 'category');
    }

    private function validated(string $url): array
    {
        $name = $this->req->str('name');
        $dur = $this->req->int('duration_min');
        if (mb_strlen($name) < 2) {
            $this->fail('Informe o nome do serviço.', $url);
        }
        if ($dur < 5 || $dur > 600) {
            $this->fail('A duração deve ficar entre 5 e 600 minutos.', $url);
        }
        $price = $this->req->money('price');
        if ($price < 0 || $price > 99999) {
            $this->fail('Preço inválido.', $url);
        }
        return [
            'category' => mb_substr($this->req->str('category', 'Cabelo') ?: 'Cabelo', 0, 60),
            'name' => mb_substr($name, 0, 120),
            'description' => mb_substr($this->req->str('description'), 0, 300) ?: null,
            'duration_min' => $dur,
            'price' => $price,
            'online' => $this->req->bool('online') ? 1 : 0,
            'active' => $this->req->bool('active') ? 1 : 0,
            'sort_order' => $this->req->int('sort_order'),
        ];
    }
}
