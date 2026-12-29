<?php
namespace App\Services;

class ProductOptions
{
    public const GROUPS = ['sizes', 'sauces', 'extras', 'exclusions'];

    public static function defaults(array $product, array $settings): array
    {
        $names = match ($product['id']) {
            'burger' => [
                'sizes' => ['Pequeño', 'Mediano', 'Grande'], 'sauces' => ['BBQ', 'Picante', 'Ajo', 'Mostaza y miel'],
                'extras' => ['Extra queso', 'Tocineta', 'Carne adicional'], 'exclusions' => ['Sin cebolla', 'Sin salsas'],
            ],
            'hotdog' => [
                'sizes' => ['Pequeño', 'Mediano', 'Grande'], 'sauces' => ['BBQ', 'Picante', 'Ajo', 'Mostaza y miel'],
                'extras' => ['Extra queso', 'Tocineta'], 'exclusions' => ['Sin cebolla', 'Sin salsas'],
            ],
            'pizza' => [
                'sizes' => ['Pequeño', 'Mediano', 'Grande'], 'sauces' => ['Ajo'],
                'extras' => ['Extra queso', 'Tocineta'], 'exclusions' => ['Sin salsas'],
            ],
            'fries', 'tequenos' => [
                'sizes' => [], 'sauces' => ['BBQ', 'Picante', 'Ajo'], 'extras' => [], 'exclusions' => ['Sin salsas'],
            ],
            'sundae' => [
                'sizes' => ['Pequeño', 'Mediano', 'Grande'], 'sauces' => [], 'extras' => ['Topping de chocolate'], 'exclusions' => [],
            ],
            default => [],
        };
        $result = [];
        foreach (self::GROUPS as $group) {
            $available = $group === 'exclusions' ? $settings[$group] : array_column($settings[$group], 'name');
            $result[$group] = array_values(array_intersect($available, $names[$group] ?? []));
        }
        return $result;
    }

    public static function allowedNames(array $settings, string $group): array
    {
        return $group === 'exclusions' ? $settings[$group] : array_column($settings[$group], 'name');
    }
}
