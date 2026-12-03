<?php
declare(strict_types=1);

namespace App\Services;

/** Upload seguro de imagens: valida pelo conteúdo, reduz e recodifica (remove EXIF e código embutido). */
final class Uploader
{
    private const MAX_BYTES = 8 * 1024 * 1024;

    /** @return string nome do arquivo salvo em public/uploads */
    public static function image(array $file, string $prefix = 'img', int $maxDim = 1600): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Não foi possível enviar o arquivo (código ' . (int)($file['error'] ?? -1) . ').');
        }
        if (($file['size'] ?? 0) > self::MAX_BYTES) {
            throw new \RuntimeException('Imagem muito grande (máximo 8 MB).');
        }
        $tmp = (string)$file['tmp_name'];
        if (!is_uploaded_file($tmp) && !(PHP_SAPI === 'cli' && is_file($tmp))) {
            throw new \RuntimeException('Upload inválido.');
        }
        $mime = (string)(new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $info = @getimagesize($tmp);
        if (!$info || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new \RuntimeException('Envie uma imagem JPG, PNG ou WebP.');
        }
        [$w, $h] = $info;
        if ($w < 1 || $h < 1 || $w * $h > 40_000_000) {
            throw new \RuntimeException('Resolução da imagem inválida.');
        }
        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($tmp),
            'image/png' => @imagecreatefrompng($tmp),
            default => @imagecreatefromwebp($tmp),
        };
        if (!$src) {
            throw new \RuntimeException('Não foi possível ler a imagem.');
        }
        $scale = min(1.0, $maxDim / max($w, $h));
        $nw = max(1, (int)round($w * $scale));
        $nh = max(1, (int)round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $name = preg_replace('/[^a-z0-9]/i', '', $prefix) . '-' . bin2hex(random_bytes(10)) . '.jpg';
        $dir = BASE_PATH . '/public/uploads';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (!imagejpeg($dst, $dir . '/' . $name, 85)) {
            throw new \RuntimeException('Falha ao salvar a imagem (pasta public/uploads sem permissão de escrita?).');
        }
        return $name;
    }

    public static function delete(?string $name): void
    {
        if ($name && preg_match('/^[a-z0-9]+-[a-f0-9]{20}\.jpg$/', $name)) {
            @unlink(BASE_PATH . '/public/uploads/' . $name);
        }
    }
}
