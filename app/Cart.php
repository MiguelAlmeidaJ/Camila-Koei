<?php
declare(strict_types=1);

final class Cart
{
    public static function replace(array $items): array
    {
        $clean = [];
        foreach ($items as $item) {
            $slug = preg_replace('/[^a-z0-9-]/', '', (string) ($item['id'] ?? ''));
            $quantity = max(0, min(20, (int) ($item['q'] ?? 0)));
            if ($slug !== '' && $quantity > 0) {
                $clean[$slug] = ['id' => $slug, 'q' => $quantity];
            }
        }
        $_SESSION['cart'] = array_values($clean);
        return self::details();
    }

    public static function details(): array
    {
        $items = $_SESSION['cart'] ?? [];
        $products = Catalog::indexed(array_column($items, 'id'));
        $detailed = [];
        $subtotal = 0.0;
        foreach ($items as $item) {
            $product = $products[$item['id']] ?? null;
            if (!$product) {
                continue;
            }
            $quantity = min((int) $item['q'], (int) $product['stock']);
            if ($quantity < 1) {
                continue;
            }
            $line = round((float) $product['price'] * $quantity, 2);
            $subtotal += $line;
            $detailed[] = ['product' => $product, 'quantity' => $quantity, 'line_total' => $line];
        }
        return ['items' => $detailed, 'subtotal' => round($subtotal, 2)];
    }
}

