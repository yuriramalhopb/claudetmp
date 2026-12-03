<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Services\Installer;

/** Assistente de instalação pelo navegador (some depois de instalado). */
final class InstallController extends Controller
{
    public function form(): string
    {
        if (Installer::installed()) {
            throw new HttpException(404);
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        return $this->view('site/install', [
            'title' => 'Instalação',
            'defaultUrl' => ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path_url(),
            'checks' => [
                'PHP 8.1 ou mais novo' => version_compare(PHP_VERSION, '8.1.0', '>='),
                'Extensão pdo_mysql' => extension_loaded('pdo_mysql'),
                'Extensão mbstring' => extension_loaded('mbstring'),
                'Extensão curl (envio do WhatsApp)' => extension_loaded('curl'),
                'Extensão sodium (criptografia)' => extension_loaded('sodium'),
                'Extensão gd (fotos)' => extension_loaded('gd'),
                'Pasta storage gravável' => is_writable(STORAGE_PATH),
                'Pasta public/uploads gravável' => is_writable(BASE_PATH . '/public/uploads'),
            ],
        ]);
    }

    public function run(): never
    {
        if (Installer::installed()) {
            throw new HttpException(404);
        }
        if ($this->req->str('admin_pass') !== (string)$this->req->input('admin_pass2', '')) {
            $this->fail('As senhas não conferem.', '/instalar');
        }
        try {
            Installer::run([
                'db_host' => $this->req->str('db_host', '127.0.0.1'),
                'db_port' => $this->req->str('db_port', '3306'),
                'db_name' => $this->req->str('db_name'),
                'db_user' => $this->req->str('db_user'),
                'db_pass' => (string)$this->req->input('db_pass', ''),
                'admin_name' => $this->req->str('admin_name'),
                'admin_email' => $this->req->str('admin_email'),
                'admin_pass' => (string)$this->req->input('admin_pass', ''),
                'shop_name' => $this->req->str('shop_name'),
                'app_url' => $this->req->str('app_url'),
                'demo' => $this->req->bool('demo'),
            ]);
        } catch (\RuntimeException $e) {
            $this->fail($e->getMessage(), '/instalar');
        }
        flash('ok', 'Instalado! Entre com o e-mail e a senha que você acabou de criar.');
        $this->redirect('/login');
    }
}
