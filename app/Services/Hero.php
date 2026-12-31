<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Photo;
use App\Models\Setting;

/**
 * Foto de capa da página inicial. Modos (Painel > Aparência):
 *  auto   - a imagem enviada pelo admin; sem ela, a foto mais recente da galeria
 *  art    - sempre a ilustração
 */
final class Hero
{
    public function __construct(private readonly Setting $settings, private readonly Photo $photos)
    {
    }

    public function imageUrl(): ?string
    {
        if ($this->settings->get('hero_mode') === 'art') {
            return null;
        }
        if ($url = upload_url('hero', $this->settings->get('hero_image'))) {
            return $url;
        }
        $latest = $this->photos->latest(1)[0] ?? null;
        return $latest ? upload_url('photos', $latest['filename']) : null;
    }
}
