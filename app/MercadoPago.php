<?php
declare(strict_types=1);

final class MercadoPago
{
    private const API = 'https://api.mercadopago.com';

    public static function requireCheckoutConfiguration(): void
    {
        self::token();
        if (env('APP_ENV', 'production') === 'production'
            && (parse_url(appUrl(), PHP_URL_SCHEME) !== 'https' || !env('MERCADO_PAGO_WEBHOOK_SECRET'))) {
            throw new RuntimeException('O checkout em produção requer APP_URL HTTPS e o segredo do webhook.');
        }
    }

    public static function createPreference(array $order, array $items): array
    {
        $token = self::token();
        $preferenceItems = array_map(static fn(array $item): array => [
            'id' => (string) $item['product_slug'],
            'title' => (string) $item['product_name'],
            'quantity' => (int) $item['quantity'],
            'currency_id' => 'BRL',
            'unit_price' => (float) $item['unit_price'],
        ], $items);
        if ((float) $order['shipping_amount'] > 0) {
            $preferenceItems[] = [
                'id' => 'frete', 'title' => 'Frete - ' . $order['shipping_service'],
                'quantity' => 1, 'currency_id' => 'BRL', 'unit_price' => (float) $order['shipping_amount'],
            ];
        }
        $returnUrl = appUrl('pagamento?order=' . rawurlencode($order['public_id']));
        $payload = [
            'items' => $preferenceItems,
            'payer' => ['name' => $order['customer_name'], 'email' => $order['customer_email']],
            'external_reference' => (string) $order['public_id'],
            'back_urls' => [
                'success' => $returnUrl,
                'pending' => $returnUrl,
                'failure' => $returnUrl,
            ],
            'statement_descriptor' => 'CAMILA KOEI',
        ];
        if (parse_url($returnUrl, PHP_URL_SCHEME) === 'https') {
            $payload['auto_return'] = 'approved';
        }
        $preference = ApiClient::request('POST', self::API . '/checkout/preferences', [
            'Authorization: Bearer ' . $token,
        ], $payload);
        $url = $preference['init_point'] ?? '';
        if (empty($preference['id']) || !is_string($url) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            throw new RuntimeException('O Mercado Pago não retornou uma preferência de pagamento válida.');
        }
        return ['id' => (string) $preference['id'], 'checkout_url' => $url];
    }

    public static function payment(string $id): array
    {
        return ApiClient::request('GET', self::API . '/v1/payments/' . rawurlencode($id), [
            'Authorization: Bearer ' . self::token(),
        ]);
    }

    public static function validSignature(string $dataId): bool
    {
        $secret = (string) env('MERCADO_PAGO_WEBHOOK_SECRET', '');
        $signature = (string) ($_SERVER['HTTP_X_SIGNATURE'] ?? '');
        $requestId = (string) ($_SERVER['HTTP_X_REQUEST_ID'] ?? '');
        preg_match('/(?:^|,)\s*ts=(\d+)\s*(?:,|$)/', $signature, $ts);
        preg_match('/(?:^|,)\s*v1=([a-f0-9]{64})\s*(?:,|$)/i', $signature, $v1);
        if ($secret === '' || $requestId === '' || empty($ts[1]) || empty($v1[1])) {
            return false;
        }
        $manifest = "id:{$dataId};request-id:{$requestId};ts:{$ts[1]};";
        return hash_equals(strtolower($v1[1]), hash_hmac('sha256', $manifest, $secret));
    }

    private static function token(): string
    {
        $token = (string) env('MERCADO_PAGO_ACCESS_TOKEN', '');
        if ($token === '') {
            throw new RuntimeException('Configure MERCADO_PAGO_ACCESS_TOKEN para iniciar o pagamento.');
        }
        return $token;
    }
}

