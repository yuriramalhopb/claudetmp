<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\DB;
use App\Services\Uploader;

final class GalleryController extends AdminController
{
    public function index(): string
    {
        return $this->view('admin/gallery', [
            'title' => 'Galeria de cortes',
            'nav' => 'galeria',
            'rows' => DB::all('SELECT * FROM gallery ORDER BY sort_order, id DESC'),
        ]);
    }

    public function upload(): never
    {
        $files = $this->normalize($this->req->files['photos'] ?? null);
        if (!$files) {
            $this->fail('Escolha uma ou mais fotos.', '/admin/galeria');
        }
        $ok = 0;
        $errors = [];
        foreach (array_slice($files, 0, 12) as $f) {
            try {
                $name = Uploader::image($f, 'gallery', 1400);
                DB::insert('gallery', ['image' => $name, 'caption' => mb_substr($this->req->str('caption'), 0, 190) ?: null]);
                $ok++;
            } catch (\RuntimeException $e) {
                $errors[] = $e->getMessage();
            }
        }
        if ($ok) {
            Audit::log('gallery.upload', null, null, $ok . ' fotos');
            flash('ok', $ok . ' foto(s) enviada(s).');
        }
        if ($errors) {
            flash('error', implode(' ', array_unique($errors)));
        }
        $this->redirect('/admin/galeria');
    }

    public function delete(int $id): never
    {
        $img = DB::val('SELECT image FROM gallery WHERE id = ?', [$id]);
        DB::delete('gallery', $id);
        Uploader::delete($img ? (string)$img : null);
        flash('ok', 'Foto removida.');
        $this->redirect('/admin/galeria');
    }

    /** @return array<int,array> lista de arquivos no formato simples do $_FILES */
    private function normalize(?array $f): array
    {
        if (!$f || !isset($f['name'])) {
            return [];
        }
        if (!is_array($f['name'])) {
            return $f['error'] === UPLOAD_ERR_NO_FILE ? [] : [$f];
        }
        $out = [];
        foreach ($f['name'] as $i => $_) {
            if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $out[] = ['name' => $f['name'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
        return $out;
    }
}
