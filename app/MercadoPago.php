<?php
declare(strict_types=1);

final class MercadoPago
{
    private const API = 'https://api.mercadopago.com';
    public const MISSING_TOKEN = 1001;
    public const INVALID_APP_URL = 1002;
    public const MISSING_WEBHOOK_SECRET = 1003;

    public static function requireCheckoutConfiguration(): void
    {
        self::token();
        if (env('APP_ENV', 'production') === 'production') {
            if (parse_url(appUrl(), PHP_URL_SCHEME) !== 'https') {
                throw new RuntimeException('O checkout em produção requer APP_URL HTTPS.', self::INVALID_APP_URL);
            }
            if (self::webhookSecret(false) === '') {
                throw new RuntimeException('Configure o segredo do webhook de pagamento.', self::MISSING_WEBHOOK_SECRET);
            }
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
            'payment_methods' => [
                'excluded_payment_types' => [['id' => 'ticket'], ['id' => 'digital_currency']],
            ],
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

    public static function payment(string $id, bool $pix = false): array
    {
        return ApiClient::request('GET', self::API . '/v1/payments/' . rawurlencode($id), [
            'Authorization: Bearer ' . self::token($pix),
        ]);
    }

    public static function validSignature(string $dataId, bool $pix = false): bool
    {
        $secret = self::webhookSecret($pix);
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

    private static function webhookSecret(bool $pix): string
    {
        return (string) ($pix && env('MERCADO_PAGO_PIX_ACCESS_TOKEN')
            ? env('MERCADO_PAGO_PIX_WEBHOOK_SECRET', '')
            : env('MERCADO_PAGO_WEBHOOK_SECRET', ''));
    }

    private static function token(bool $pix = false): string
    {
        $token = (string) (($pix ? env('MERCADO_PAGO_PIX_ACCESS_TOKEN') : null) ?: env('MERCADO_PAGO_ACCESS_TOKEN', ''));
        if ($token === '') {
            throw new RuntimeException('Configure o Access Token para iniciar o pagamento.', self::MISSING_TOKEN);
        }
        return $token;
    }
}

