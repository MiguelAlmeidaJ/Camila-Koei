<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}
$input = $method === 'POST' ? $_POST : $_GET;
$order = OrderService::forViewer($input['pedido'] ?? null);
$orderId = $order['public_id'] ?? '';
$accountUrl = '/minha-conta' . ($orderId !== '' ? '?pedido=' . rawurlencode($orderId) : '');
$customer = CustomerAccount::current();
$guest = $order && !$order['user_id'];
$canRegister = $guest && !$customer && in_array($order['status'], AdminOrders::PURCHASE_STATUSES, true);
$registering = $canRegister && ($method === 'POST' ? ($input['action'] ?? '') === 'register' : isset($input['cadastro']));
$error = '';
$email = is_string($input['email'] ?? null) ? trim($input['email']) : ($guest ? $order['customer_email'] : '');

if ($method === 'POST') {
    if (!validCsrf($input)) {
        http_response_code(403);
        $error = 'A sessão expirou. Atualize a página e tente novamente.';
    } else {
        try {
            $password = is_string($input['password'] ?? null) ? $input['password'] : '';
            $location = '/minha-conta';
            switch ($input['action'] ?? '') {
                case 'logout':
                    CustomerAccount::logout();
                    break;
                case 'login':
                    if ($customer) {
                        break;
                    }
                    CustomerAccount::login($email, $password);
                    $customer = CustomerAccount::current();
                    if ($guest && $customer) {
                        CustomerAccount::attach($order, $customer);
                        $location = OrderService::pageUrl($orderId);
                    }
                    break;
                case 'register':
                    if (!$registering) {
                        throw new InvalidArgumentException('Abra um pedido pago nesta sessão para criar sua conta.');
                    }
                    CustomerAccount::registerForOrder($order, $password);
                    $location = OrderService::pageUrl($orderId);
                    break;
                case 'attach':
                    if (!$customer || !$guest) {
                        throw new InvalidArgumentException('Este pedido não está disponível para vinculação.');
                    }
                    CustomerAccount::attach($order, $customer);
                    $location = OrderService::pageUrl($orderId);
                    break;
                default:
                    throw new InvalidArgumentException('Ação inválida.');
            }
            header('Location: ' . $location, true, 303);
            exit;
        } catch (InvalidArgumentException $exception) {
            http_response_code($exception->getCode() === 429 ? 429 : 422);
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log('Conta do cliente: ' . $exception->getCode());
            http_response_code(500);
            $error = 'Não foi possível acessar sua conta agora. Tente novamente.';
        }
    }
}

$title = $customer ? 'Meus pedidos' : ($registering ? 'Crie sua conta' : 'Entre na sua conta');
require __DIR__ . '/../app/views/order-page-start.php';
?>
<h1><?= h($title) ?></h1>
<?php if ($error !== ''): ?><p class="order-error" role="alert"><?= h($error) ?></p><?php endif; ?>
<?php if ($customer): ?>
    <p>Olá, <?= h($customer['name']) ?>.</p>
    <?php if ($guest): ?>
        <form class="order-form" method="post" action="<?= h($accountUrl) ?>">
            <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
            <input type="hidden" name="pedido" value="<?= h($orderId) ?>">
            <div><button class="order-btn" name="action" value="attach">Vincular pedido #<?= h($orderId) ?></button></div>
        </form>
    <?php endif; ?>
    <?php $orders = CustomerAccount::orders((int) $customer['id']); ?>
    <?php if ($orders): ?>
        <ul class="order-list">
            <?php foreach ($orders as $entry): ?>
                <li>
                    <a class="order-link" href="<?= h(OrderService::pageUrl($entry['public_id'])) ?>">Pedido #<?= h($entry['public_id']) ?></a>
                    <span><?= h(OrderService::statusLabel($entry['status'])) ?></span>
                    <strong>R$ <?= number_format((float) $entry['total'], 2, ',', '.') ?></strong>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>Seus pedidos vinculados aparecerão aqui.</p>
    <?php endif; ?>
    <form class="order-actions" method="post" action="/minha-conta">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <button class="order-btn secondary" name="action" value="logout">Sair da conta</button>
        <a class="order-link" href="/loja">Voltar para a loja</a>
    </form>
<?php else: ?>
    <?php if ($registering): ?>
        <p>Use uma senha para acompanhar o pedido #<?= h($orderId) ?> com o e-mail <strong><?= h($order['customer_email']) ?></strong>.</p>
    <?php else: ?>
        <p>Entre com o e-mail que você usou na compra para consultar seus pedidos.</p>
    <?php endif; ?>
    <form class="order-form" method="post" action="<?= h($accountUrl) ?>">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="pedido" value="<?= h($orderId) ?>">
        <?php if (!$registering): ?>
            <label>E-mail<input type="email" name="email" value="<?= h($email) ?>" autocomplete="username" maxlength="190" required></label>
        <?php endif; ?>
        <label>Senha<input type="password" name="password" autocomplete="<?= $registering ? 'new-password' : 'current-password' ?>" maxlength="72"<?= $registering ? ' minlength="12"' : '' ?> required></label>
        <?php if ($registering): ?><small>Use pelo menos 12 caracteres.</small><?php endif; ?>
        <div class="order-actions">
            <button class="order-btn" name="action" value="<?= $registering ? 'register' : 'login' ?>"><?= $registering ? 'Criar conta' : 'Entrar' ?></button>
            <?php if ($canRegister): ?><a class="order-link" href="<?= h($accountUrl . ($registering ? '' : '&cadastro=1')) ?>"><?= $registering ? 'Já tenho conta' : 'Criar conta' ?></a><?php endif; ?>
        </div>
    </form>
    <?php if (!$guest): ?><p>O cadastro está disponível na confirmação do seu primeiro pedido pago.</p><?php endif; ?>
    <p><a class="order-link" href="<?= h($guest ? OrderService::pageUrl($orderId) : '/loja') ?>"><?= $guest ? 'Voltar ao pedido' : 'Voltar para a loja' ?></a></p>
<?php endif; ?>
</div>
</main>
</body>
</html>
