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
        View::render($view, $data + ['user' => Auth::user(), 'canEdit' => Auth::canEdit(), 'isFull' => Auth::isFull()], 'layout', $status);
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . url($path));
        exit;
    }

    protected function requireEdit(): void
    {
        if (!Auth::canEdit()) {
            throw new HttpError(403, 'Você não tem permissão para alterar usuários.');
        }
    }

    protected function requireFull(): void
    {
        if (!Auth::isFull()) {
            throw new HttpError(403, 'Somente o grupo N3 (acesso total) pode fazer isso.');
        }
    }

    protected function input(string $key, string $default = ''): string
    {
        $v = $_POST[$key] ?? $_GET[$key] ?? $default;
        return is_string($v) ? trim($v) : $default;
    }
}
