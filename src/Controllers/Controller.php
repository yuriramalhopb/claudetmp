<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpError;
use App\Core\View;
use App\Services\Auth;

abstract class Controller
{
    protected function view(string $view, array $data = [], int $status = 200): void
    {
        View::render($view, $data + ['user' => Auth::user(), 'isN2' => Auth::isN2()], 'layout', $status);
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . url($path));
        exit;
    }

    protected function requireN2(): void
    {
        if (!Auth::isN2()) {
            throw new HttpError(403, 'Somente o grupo N2 pode fazer isso.');
        }
    }

    protected function input(string $key, string $default = ''): string
    {
        $v = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($v) ? trim($v) : $default;
    }
}
