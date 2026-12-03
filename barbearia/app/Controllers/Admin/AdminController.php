<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\HttpException;

abstract class AdminController extends Controller
{
    protected string $layout = 'layouts/admin';

    protected function isAdmin(): bool
    {
        return Auth::is('admin');
    }

    /** Barbeiro logado (null para admin/recepção, que veem tudo). */
    protected function ownBarber(): ?int
    {
        return Auth::barberId();
    }

    /** Barbeiro só mexe no que é dele. */
    protected function authorizeAppointment(array $a): void
    {
        $own = $this->ownBarber();
        if ($own !== null && (int)$a['barber_id'] !== $own) {
            throw new HttpException(403, 'Este agendamento é de outro profissional.');
        }
    }

    protected function dateParam(string $key = 'data', ?string $default = null): string
    {
        $d = $this->req->str($key);
        return is_valid_date($d) ? $d : ($default ?? date('Y-m-d'));
    }
}
