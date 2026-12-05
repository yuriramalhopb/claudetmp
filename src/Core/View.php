<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $view, array $data = [], string $layout = 'layout', int $status = 200): void
    {
        http_response_code($status);
        $content = self::capture($view, $data);
        if ($layout === '') {
            echo $content;
            return;
        }
        echo self::capture($layout, $data + ['content' => $content]);
    }

    private static function capture(string $view, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require BASE_PATH . '/views/' . $view . '.php';
        return (string) ob_get_clean();
    }
}
