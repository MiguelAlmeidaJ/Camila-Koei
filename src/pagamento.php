<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

$order = OrderService::forViewer($_GET['order'] ?? null);
$poll = ($_GET['format'] ?? '') === 'status';
$orderId = $order['public_id'] ?? '';
$isPix = ($order['payment_method'] ?? null) === 'pix';
$paymentId = !$isPix && !$poll && isset($_GET['payment_id']) ? $_GET['payment_id'] : ($order['mp_payment_id'] ?? '');
$payment = [];
if ($order && is_string($paymentId) && preg_match('/\A[0-9]{1,24}\z/', $paymentId)
    && (in_array($order['status'], OrderService::RESERVED, true)
        || (!$isPix && in_array($order['status'], ['payment_failed', 'cancelled'], true)))
    && (!$poll || time() - ($_SESSION['payment_refreshed_at'][$orderId] ?? 0) >= 15)) {
    $_SESSION['payment_refreshed_at'][$orderId] = time();
    $_SESSION['payment_refreshed_at'] = array_slice($_SESSION['payment_refreshed_at'], -20, null, true);
    try {
        $verified = MercadoPago::payment($paymentId, $isPix);
        if (($verified['external_reference'] ?? '') === $orderId && (string) ($verified['id'] ?? '') === $paymentId) {
            OrderService::applyPayment($verified);
            $order = OrderService::forViewer($orderId);
            $payment = $verified;
        }
    } catch (Throwable $error) {
        error_log('Consulta Mercado Pago: ' . $error->getCode());
    }
}
if ($poll) {
    jsonResponse($order ? ['status' => $order['status']] : ['error' => 'Pedido indisponível.'], $order ? 200 : 404);
}
if ($order && isset($_GET['payment_id'])) {
    header('Location: ' . OrderService::pageUrl($orderId), true, 303);
    exit;
}

$status = $order['status'] ?? '';
$pending = in_array($status, OrderService::RESERVED, true);
$confirmed = in_array($status, AdminOrders::PURCHASE_STATUSES, true);
$customer = CustomerAccount::current();
$checkoutUrl = $order['mp_checkout_url'] ?? (OrderService::sessionCheckout($orderId)['checkout_url'] ?? '');
$canRetry = $checkoutUrl !== '' && !$isPix && in_array($status, ['pending_payment', 'payment_failed'], true);
$accountUrl = '/minha-conta?' . http_build_query(['pedido' => $orderId]);
$title = match (true) {
    !$order => 'Pedido indisponível',
    $confirmed => 'Obrigada pela compra!',
    $pending && $isPix => 'Pague com Pix',
    default => OrderService::statusLabel($status),
};
if (!$order) {
    http_response_code(404);
}

$pix = $payment['point_of_interaction']['transaction_data'] ?? [];
$expiresAt = isset($payment['date_of_expiration']) ? strtotime($payment['date_of_expiration']) : false;
$expired = $expiresAt !== false && $expiresAt <= time();
$pixCode = is_string($pix['qr_code'] ?? null) && strlen($pix['qr_code']) <= 2048 ? $pix['qr_code'] : '';
$qrImage = '';
if ($pixCode !== '' && !$expired && is_string($pix['qr_code_base64'] ?? null) && strlen($pix['qr_code_base64']) < 500000) {
    $raw = base64_decode($pix['qr_code_base64'], true);
    if ($raw !== false && (str_starts_with($raw, "\x89PNG\r\n\x1a\n") || str_starts_with($raw, "\xff\xd8\xff"))) {
        $qrImage = 'data:image/' . ($raw[0] === "\x89" ? 'png' : 'jpeg') . ';base64,' . base64_encode($raw);
    }
}

require __DIR__ . '/../app/views/order-page-start.php';
?>
<h1><?= h($title) ?></h1>
<?php if ($order): ?>
    <dl class="order-details">
        <div class="order-detail"><dt>Pedido</dt><dd>#<?= h($orderId) ?></dd></div>
        <div class="order-detail"><dt>Status</dt><dd><?= h(OrderService::statusLabel($status)) ?></dd></div>
        <div class="order-detail"><dt>Total</dt><dd>R$ <?= number_format((float) $order['total'], 2, ',', '.') ?></dd></div>
    </dl>
    <?php if ($pending && $isPix && $pixCode !== '' && !$expired): ?>
        <section aria-labelledby="pix-title">
            <h2 id="pix-title">QR Code e Pix copia e cola</h2>
            <p>Escaneie o QR Code com o app do seu banco ou copie o código Pix.</p>
            <?php if ($qrImage !== ''): ?><img class="order-qr" src="<?= h($qrImage) ?>" alt="QR Code para pagamento do pedido" width="224" height="224"><?php endif; ?>
            <label class="order-field">Código Pix <input id="pix-code" value="<?= h($pixCode) ?>" readonly></label>
            <div class="order-actions"><button class="order-btn" id="copy-pix" type="button" hidden>Copiar código Pix</button> <span id="copy-status" role="status"></span></div>
            <?php if ($expiresAt !== false): ?><p>Válido até <?= h((new DateTimeImmutable('@' . $expiresAt))->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format('d/m/Y \à\s H:i')) ?>, horário de Brasília.</p><?php endif; ?>
        </section>
    <?php elseif ($pending && $isPix): ?>
        <p><?= $expired ? 'O código Pix venceu. Aguarde a atualização do status antes de iniciar outro pedido.' : 'Não foi possível mostrar o código Pix agora. Use o botão abaixo para atualizar.' ?></p>
    <?php elseif ($status === 'paid_stock_issue'): ?>
        <p>Recebemos o pagamento e estamos conferindo a disponibilidade das peças.</p>
    <?php elseif ($pending): ?>
        <p>A confirmação do Mercado Pago pode levar alguns instantes.</p>
    <?php endif; ?>
    <?php if ($pending): ?>
        <p data-order-status="<?= h($status) ?>" data-status-url="<?= h(OrderService::pageUrl($orderId) . '&format=status') ?>">Esta página acompanha a atualização do pagamento.</p>
    <?php endif; ?>
    <?php if ($confirmed && !$customer && !$order['user_id']): ?>
        <section aria-labelledby="acompanhar">
            <h2 id="acompanhar">Acompanhe seu pedido</h2>
            <p>Crie sua conta com o e-mail da compra para acompanhar o envio. Se já tem conta, entre para vincular este pedido.</p>
            <div class="order-actions">
                <a class="order-btn" href="<?= h($accountUrl . '&cadastro=1') ?>">Criar conta</a>
                <a class="order-btn secondary" href="<?= h($accountUrl) ?>">Já tenho conta</a>
            </div>
        </section>
    <?php endif; ?>
    <div class="order-actions">
        <?php if ($pending): ?><a class="order-btn secondary" href="<?= h(OrderService::pageUrl($orderId)) ?>">Atualizar status</a><?php endif; ?>
        <?php if ($canRetry): ?><a class="order-btn secondary" href="<?= h($checkoutUrl) ?>">Voltar ao pagamento</a><?php endif; ?>
        <?php if (!$canRetry && in_array($status, ['payment_failed', 'payment_error', 'cancelled'], true)): ?>
            <a class="order-btn secondary" href="/checkout">Voltar ao checkout</a>
        <?php endif; ?>
        <?php if ($customer): ?><a class="order-btn secondary" href="<?= h($order['user_id'] ? '/minha-conta' : $accountUrl) ?>">Meus pedidos</a><?php endif; ?>
        <a class="order-link" href="/loja">Voltar para a loja</a>
    </div>
<?php else: ?>
    <p>Abra o pedido no navegador em que você comprou ou entre na sua conta para acompanhar.</p>
    <div class="order-actions"><a class="order-btn" href="/minha-conta">Entrar na minha conta</a><a class="order-link" href="/loja">Voltar para a loja</a></div>
<?php endif; ?>
</div>
</main>
<script src="/assets/js/order-payment.js" defer></script>
</body>
</html>
