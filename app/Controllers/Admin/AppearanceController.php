<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\Setting;
use App\Support\Themes;

/** Escolha do tema de cores do site. */
final class AppearanceController extends Controller
{
    public function index(Request $request): Response
    {
        $current = (string) ($this->app->model(Setting::class)->get('theme') ?: Themes::DEFAULT);
        return $this->adminView('appearance', ['title' => 'Aparência', 'themes' => Themes::ALL, 'current' => Themes::valid($current) ? $current : Themes::DEFAULT]);
    }

    public function update(Request $request): Response
    {
        $theme = $request->input('theme');
        if (!Themes::valid($theme)) {
            $this->flash('error', 'Tema inválido.');
            return $this->redirect('/admin/aparencia');
        }
        $this->app->model(Setting::class)->set('theme', $theme);
        $this->app->audit('tema_alterado', $theme);
        $this->flash('success', 'Tema "' . Themes::get($theme)['label'] . '" aplicado no site inteiro.');
        return $this->redirect('/admin/aparencia');
    }
}
