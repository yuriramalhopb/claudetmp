<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\Photo;
use App\Models\Setting;
use App\Services\Hero;
use App\Support\Themes;

/** Escolha do tema de cores do site. */
final class AppearanceController extends Controller
{
    public function index(Request $request): Response
    {
        $current = (string) ($this->app->model(Setting::class)->get('theme') ?: Themes::DEFAULT);
        $settings = $this->app->model(Setting::class);
        return $this->adminView('appearance', [
            'title' => 'Aparência',
            'themes' => Themes::ALL,
            'current' => Themes::valid($current) ? $current : Themes::DEFAULT,
            'heroMode' => $settings->get('hero_mode') === 'art' ? 'art' : 'auto',
            'heroUploaded' => upload_url('hero', $settings->get('hero_image'), true),
            'heroPreview' => (new Hero($settings, $this->app->model(Photo::class)))->imageUrl(),
        ]);
    }

    /** Foto de capa da página inicial. */
    public function hero(Request $request): Response
    {
        $settings = $this->app->model(Setting::class);
        $old = $settings->get('hero_image');
        if ($file = $request->file('hero')) {
            try {
                $name = $this->app->uploader()->store($file, 'hero', 2400, 800);
            } catch (\RuntimeException $e) {
                $this->flash('error', $e->getMessage());
                return $this->redirect('/admin/aparencia');
            }
            $settings->set('hero_image', $name);
            $this->app->uploader()->delete('hero', $old);
        } elseif ($request->bool('remove_hero')) {
            $settings->set('hero_image', null);
            $this->app->uploader()->delete('hero', $old);
        }
        $settings->set('hero_mode', $request->input('hero_mode') === 'art' ? 'art' : 'auto');
        $this->app->audit('capa_alterada');
        $this->flash('success', 'Capa da página inicial atualizada.');
        return $this->redirect('/admin/aparencia');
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
