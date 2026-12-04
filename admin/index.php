<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
if (!AdminAuth::hasAdmin()) { header('Location: /admin/setup'); exit; }
AdminAuth::requireAdmin();
$data = AdminOrders::dashboard();
AdminLayout::header('Visão geral', 'dashboard');
?>
<section class="admin-grid"><div class="stat"><span>Pedidos</span><strong><?= $data['orders'] ?></strong></div><div class="stat"><span>Aguardando pagamento</span><strong><?= $data['pending'] ?></strong></div><div class="stat"><span>Total recebido</span><strong class="money">R$ <?= number_format($data['paid_total'],2,',','.') ?></strong></div><div class="stat"><span>Estoque baixo</span><strong><?= $data['low_stock'] ?></strong></div></section>
<section class="admin-card"><div class="card-head"><h2>Pedidos recentes</h2><a class="admin-btn secondary small" href="<?= h(AdminLayout::url('pedidos', [])) ?>">Ver todos</a></div><?php if (!$data['recent']): ?><div class="empty">Os novos pedidos aparecerão aqui.</div><?php else: ?><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Pedido</th><th>Cliente</th><th>Status</th><th>Total</th><th>Data</th></tr></thead><tbody><?php foreach($data['recent'] as $order): ?><tr><td><a class="admin-link" href="<?= h(AdminLayout::url('pedido', ['id' => (int) $order['id']])) ?>">#<?= h($order['public_id']) ?></a></td><td><?= h($order['customer_name']) ?></td><td><span class="badge"><?= h(AdminOrders::STATUSES[$order['status']] ?? $order['status']) ?></span></td><td>R$ <?= number_format((float)$order['total'],2,',','.') ?></td><td><?= date('d/m/Y H:i',strtotime($order['created_at'])) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<?php AdminLayout::footer();

