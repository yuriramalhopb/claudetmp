<?php
declare(strict_types=1);

namespace App\Support;

/**
 * Temas de cores disponíveis. As cores completas ficam no CSS (data-theme);
 * aqui ficam nome, descrição e as cores principais (prévia, barra do celular, e-mails).
 */
final class Themes
{
    public const DEFAULT = 'barro';

    public const ALL = [
        'barro' => ['label' => 'Barro', 'desc' => 'Laranja e amarelo sobre marrom escuro (o original).', 'bg' => '#14110f', 'card' => '#231e1a', 'primary' => '#ff7a1a', 'accent' => '#ffd23f', 'text' => '#f3ece4'],
        'pato' => ['label' => 'Pato', 'desc' => 'Preto e amarelo — o amarelo do pato em destaque.', 'bg' => '#0c0c0c', 'card' => '#1c1c1c', 'primary' => '#ffcc00', 'accent' => '#ff9f1c', 'text' => '#f6f6f6'],
        'mata' => ['label' => 'Mata', 'desc' => 'Verde floresta, com cara de trilha no mato.', 'bg' => '#0d1410', 'card' => '#17231d', 'primary' => '#7cc242', 'accent' => '#f2c94c', 'text' => '#edf5ef'],
        'enduro' => ['label' => 'Enduro', 'desc' => 'Azul noite com detalhes em ciano.', 'bg' => '#0a1020', 'card' => '#141f37', 'primary' => '#3b82f6', 'accent' => '#22d3ee', 'text' => '#edf2fc'],
        'racing' => ['label' => 'Racing', 'desc' => 'Vermelho e grafite, estilo competição.', 'bg' => '#111214', 'card' => '#1e2024', 'primary' => '#e63946', 'accent' => '#ffb703', 'text' => '#f3f3f4'],
        'claro' => ['label' => 'Claro', 'desc' => 'Fundo claro com laranja queimado — mais leve.', 'bg' => '#f6f4f1', 'card' => '#ffffff', 'primary' => '#e2580b', 'accent' => '#b45309', 'text' => '#1f1a17'],
    ];

    public static function valid(?string $key): bool
    {
        return $key !== null && isset(self::ALL[$key]);
    }

    public static function get(string $key): array
    {
        return self::ALL[self::valid($key) ? $key : self::DEFAULT];
    }
}
