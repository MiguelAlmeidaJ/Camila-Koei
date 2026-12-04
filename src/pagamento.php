<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
header('Cache-Control: no-store');
$orderId = strtoupper((string) ($_GET['order'] ?? ''));
$orderId = preg_match('/^[A-F0-9]{10}$/', $orderId) ? $orderId : '';
$order = $orderId !== '' ? OrderService::findByPublicId($orderId) : [];
$checkoutUrl = null;
foreach ($_SESSION['checkout_payments'] ?? [] as $checkout) {
    if ($checkout['order'] === $orderId) {
        $checkoutUrl = $checkout['checkout_url'];
        break;
    }
}
$paymentId = (string) ($_GET['payment_id'] ?? '');
if ($order && $checkoutUrl && ctype_digit($paymentId) && in_array($order['status'], ['pending_payment', 'payment_pending', 'payment_failed', 'cancelled'], true)) {
    try {
        $payment = MercadoPago::payment($paymentId);
        if ((string) ($payment['external_reference'] ?? '') === $orderId) {
            OrderService::applyPayment($payment);
            $order = OrderService::findByPublicId($orderId);
        }
    } catch (Throwable $error) {
        error_log('Mercado Pago retorno: ' . $error->getMessage());
    }
}

$status = $order['status'] ?? '';
[$title, $message] = match ($status) {
    'paid', 'preparing', 'shipped', 'delivered' => ['obrigada!', 'Seu pagamento foi confirmado.'],
    'paid_stock_issue' => ['pagamento confirmado', 'Vamos revisar a disponibilidade das peças do seu pedido.'],
    'pending_payment', 'payment_pending' => ['está quase!', 'Aguardamos a confirmação do pagamento pelo Mercado Pago.'],
    'payment_failed', 'payment_error' => ['vamos tentar de novo?', 'O pagamento não foi concluído. Você pode tentar novamente.'],
    'cancelled' => ['pedido cancelado', 'Este pedido foi cancelado.'],
    'refunded' => ['pagamento reembolsado', 'O Mercado Pago registrou o reembolso deste pagamento.'],
    'charged_back' => ['pagamento contestado', 'O Mercado Pago registrou uma contestação deste pagamento.'],
    default => ['pedido indisponível', 'Confira o número do pedido e tente novamente.'],
};
if (!$order) {
    http_response_code(404);
}
$canRetry = $checkoutUrl && in_array($status, ['payment_failed', 'pending_payment'], true);
?>
<!doctype html>
<html lang="pt-BR"><head><link rel="icon" href="/favicon.ico?v=1" type="image/x-icon" sizes="16x16 32x32 48x48"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pedido <?= htmlspecialchars($orderId) ?> · Camila Koei</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
<style>@font-face{font-family:Camila;src:url(assets/fontes/CamilaKoei-Regular.woff2)}*{box-sizing:border-box}body{margin:0;background:#FAF3E8;color:#2A1F17;font-family:'DM Sans',sans-serif}.card{max-width:680px;margin:10vh auto;padding:56px 32px;text-align:center}.hand{font-family:Camila,sans-serif;font-size:64px;line-height:1;color:#AE4E30}.btn{display:inline-flex;align-items:center;height:52px;margin-top:24px;padding:0 28px;border-radius:999px;background:#AE4E30;color:white;text-decoration:none;font-weight:700}</style></head>
<body><main class="card"><img src="assets/logo/coelho-escuro.svg" alt="" style="height:90px"><h1 class="hand"><?= h($title) ?></h1><p style="font-size:18px;line-height:1.7"><?= h($message) ?></p><?php if ($order): ?><p>Pedido <strong>#<?= h($orderId) ?></strong></p><?php endif; ?><?php if ($canRetry): ?><a class="btn" href="<?= h($checkoutUrl) ?>">Voltar ao pagamento</a> <?php endif; ?><a class="btn" href="loja">Voltar para a loja</a></main></body></html>

