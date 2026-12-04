<?php
declare(strict_types=1);

final class Catalog
{
    public static function all(): array
    {
        $rows = Database::connection()->query(
            "SELECT p.slug AS id, c.name AS cat, p.name AS nome, p.image AS img, p.note AS nota,
                    p.price, p.stock, p.weight, p.width, p.height, p.length, p.dona_ge_mode,
                    COALESCE(NULLIF(c.filter_key, 'dona-ge'), CONCAT('categoria-', c.id)) AS cat_key
             FROM products p JOIN product_categories c ON c.name = p.category
             WHERE p.active = 1 ORDER BY p.id"
        )->fetchAll();
        return array_map([self::class, 'normalize'], $rows);
    }

    public static function indexed(array $slugs): array
    {
        $slugs = array_values(array_unique(array_filter(array_map('strval', $slugs))));
        if ($slugs === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($slugs), '?'));
        $statement = Database::connection()->prepare("SELECT * FROM products WHERE active = 1 AND slug IN ({$marks})");
        $statement->execute($slugs);
        $result = [];
        foreach ($statement->fetchAll() as $row) {
            $result[$row['slug']] = $row;
        }
        return $result;
    }

    public static function formatPrice(float $price): string
    {
        return 'R$ ' . number_format($price, 2, ',', '.');
    }

    public static function collection(array $catalog): array
    {
        return array_values(array_filter($catalog, static fn(array $product): bool =>
            in_array($product['dona_ge_mode'] ?? 'none', ['shared', 'exclusive'], true)));
    }

    public static function general(array $catalog): array
    {
        return array_values(array_filter($catalog, static fn(array $product): bool =>
            ($product['dona_ge_mode'] ?? 'none') !== 'exclusive'));
    }

    private static function normalize(array $row): array
    {
        foreach (['price', 'weight', 'width', 'height', 'length'] as $key) {
            $row[$key] = (float) $row[$key];
        }
        $row['stock'] = (int) $row['stock'];
        return $row;
    }
}

