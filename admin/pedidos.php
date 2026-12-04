<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
AdminAuth::requireAdmin();
$status = (string) ($_GET['status'] ?? '');
$search = trim((string) ($_GET['q'] ?? ''));
$customer = is_string($_GET['customer'] ?? null) ? trim($_GET['customer']) : '';
$orders = AdminOrders::all($status, $search, $customer);
AdminLayout::header('Pedidos', 'orders');
?>
<?php if ($customer !== ''): ?>
    <div class="admin-customer-context"><span>Pedidos de <strong><?= h($customer) ?></strong></span><a class="admin-link" href="<?= h(AdminLayout::url('clientes', [])) ?>">Voltar aos clientes</a></div>
<?php endif; ?>
<div class="toolbar"><form method="get"><?php if ($customer !== ''): ?><input type="hidden" name="customer" value="<?= h($customer) ?>"><?php endif; ?><input class="admin-input" type="search" name="q" value="<?= h($search) ?>" placeholder="Número, cliente ou e-mail"><select class="admin-select" name="status"><option value="">Todos os status</option><?php foreach(AdminOrders::STATUSES as $key=>$label): ?><option value="<?= h($key) ?>" <?= $status===$key?'selected':'' ?>><?= h($label) ?></option><?php endforeach; ?></select><button class="admin-btn secondary" type="submit">Filtrar</button></form></div>
<section class="admin-card"><div class="card-head"><h2>Pedidos da loja</h2><span><?= count($orders) ?> resultados</span></div><?php if (!$orders): ?><div class="empty">Nenhum pedido encontrado.</div><?php else: ?><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Pedido</th><th>Cliente</th><th>Status</th><th>Entrega</th><th>Total</th><th>Data</th><th></th></tr></thead><tbody><?php foreach($orders as $order): ?><tr><td><strong>#<?= h($order['public_id']) ?></strong></td><td><?= h($order['customer_name']) ?><br><small><?= h($order['customer_email']) ?></small></td><td><span class="badge"><?= h(AdminOrders::STATUSES[$order['status']] ?? $order['status']) ?></span></td><td><?= h($order['shipping_service']) ?></td><td>R$ <?= number_format((float)$order['total'],2,',','.') ?></td><td><?= date('d/m/Y H:i',strtotime($order['created_at'])) ?></td><td><a class="admin-btn secondary small" href="<?= h(AdminLayout::url('pedido', ['id' => (int) $order['id']])) ?>">Abrir</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<?php AdminLayout::footer();

