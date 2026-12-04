<?php
declare(strict_types=1);

final class MelhorEnvio
{
    private const QUOTE_TTL = 900;

    public static function quote(string $postalCode): array
    {
        $token = (string) env('MELHOR_ENVIO_TOKEN', '');
        if ($token === '') {
            throw new RuntimeException('O cálculo de frete está temporariamente indisponível.');
        }
        $cart = Cart::details();
        if ($cart['items'] === []) {
            throw new InvalidArgumentException('Sua sacola está vazia.');
        }
        $products = self::products($cart);
        $origin = preg_replace('/\D/', '', (string) env('STORE_POSTAL_CODE', ''));
        if (strlen($origin) !== 8) {
            throw new RuntimeException('Configure um CEP de origem válido.');
        }
        $base = rtrim((string) env('MELHOR_ENVIO_BASE_URL', 'https://melhorenvio.com.br'), '/');
        $response = ApiClient::request('POST', $base . '/api/v2/me/shipment/calculate', [
            'Authorization: Bearer ' . $token,
            'User-Agent: ' . env('MELHOR_ENVIO_USER_AGENT', ''),
        ], [
            'from' => ['postal_code' => $origin],
            'to' => ['postal_code' => $postalCode],
            'products' => $products,
            'options' => ['receipt' => false, 'own_hand' => false],
        ]);

        $quotes = [];
        foreach ($response as $quote) {
            if (!is_array($quote) || !empty($quote['error']) || empty($quote['id'])) {
                continue;
            }
            $price = $quote['custom_price'] ?? $quote['price'] ?? null;
            $days = $quote['custom_delivery_time'] ?? $quote['delivery_time'] ?? null;
            if (!is_numeric($price) || (float) $price < 0 || !is_numeric($days) || (int) $days < 0) {
                continue;
            }
            $quotes[] = [
                'id' => (string) $quote['id'],
                'name' => (string) ($quote['name'] ?? 'Envio'),
                'company' => (string) ($quote['company']['name'] ?? ''),
                'price' => round((float) $price, 2),
                'delivery_time' => (int) $days,
            ];
        }
        $quoteId = bin2hex(random_bytes(16));
        $now = time();
        $recent = array_filter($_SESSION['shipping_quote_sets'] ?? [], static fn(array $set): bool => $set['expires'] > $now);
        $_SESSION['shipping_quote_sets'] = array_slice($recent, -7, null, true);
        $_SESSION['shipping_quote_sets'][$quoteId] = [
            'expires' => $now + self::QUOTE_TTL,
            'postal_code' => $postalCode,
            'products' => $products,
            'quotes' => $quotes,
        ];
        return ['quote_id' => $quoteId, 'quotes' => $quotes];
    }

    public static function selected(string $id, string $quoteId, string $postalCode, array $cart): array
    {
        if ($id === 'pickup') {
            return ['id' => 'pickup', 'name' => 'Retirada no ateliê', 'company' => '', 'price' => 0.0, 'delivery_time' => 0];
        }
        $set = $_SESSION['shipping_quote_sets'][$quoteId] ?? null;
        if ($set && $set['expires'] > time() && $set['postal_code'] === $postalCode && $set['products'] === self::products($cart)) {
            foreach ($set['quotes'] as $quote) {
                if ($quote['id'] === $id) {
                    return $quote;
                }
            }
        }
        throw new InvalidArgumentException('A cotação mudou ou expirou. Calcule e selecione novamente o frete.');
    }

    private static function products(array $cart): array
    {
        $products = [];
        foreach ($cart['items'] as $item) {
            $product = $item['product'];
            $products[$product['slug']] = [
                'id' => (string) $product['slug'],
                'width' => (float) $product['width'],
                'height' => (float) $product['height'],
                'length' => (float) $product['length'],
                'weight' => (float) $product['weight'],
                'insurance_value' => (float) $product['price'],
                'quantity' => (int) $item['quantity'],
            ];
        }
        ksort($products);
        return array_values($products);
    }
}

