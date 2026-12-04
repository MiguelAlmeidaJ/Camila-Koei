<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
AdminAuth::requireAdmin();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        requireCsrf($_POST);
        AdminOrders::setStatus($id, (string) ($_POST['status'] ?? ''));
        flash('success', 'Status do pedido atualizado.');
    } catch (Throwable $e) { flash('error', $e->getMessage()); }
    header('Location: /admin/pedido?id=' . $id); exit;
}
$order = AdminOrders::find($id);
if (!$order) { http_response_code(404); exit('Pedido não encontrado.'); }
AdminLayout::header('Pedido #' . $order['public_id'], 'orders');
?>
<div class="order-layout"><div><section class="admin-card" style="margin-top:0"><div class="card-head"><h2>Itens</h2><span class="badge"><?= h(AdminOrders::STATUSES[$order['status']] ?? $order['status']) ?></span></div><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Produto</th><th>Qtd.</th><th>Unitário</th><th>Total</th></tr></thead><tbody><?php foreach($order['items'] as $item): ?><tr><td><?= h($item['product_name']) ?><br><small><?= h($item['product_slug']) ?></small></td><td><?= (int)$item['quantity'] ?></td><td>R$ <?= number_format((float)$item['unit_price'],2,',','.') ?></td><td>R$ <?= number_format((float)$item['line_total'],2,',','.') ?></td></tr><?php endforeach; ?></tbody></table></div><div class="detail-list" style="margin-top:20px"><div><span>Subtotal</span><strong>R$ <?= number_format((float)$order['subtotal'],2,',','.') ?></strong></div><div><span>Frete</span><strong>R$ <?= number_format((float)$order['shipping_amount'],2,',','.') ?></strong></div><div><span>Total</span><strong>R$ <?= number_format((float)$order['total'],2,',','.') ?></strong></div></div></section>
<section class="admin-card"><div class="card-head"><h2>Cliente e entrega</h2></div><div class="detail-list"><div><span>Nome</span><strong><?= h($order['customer_name']) ?></strong></div><div><span>E-mail</span><a class="admin-link" href="mailto:<?= h($order['customer_email']) ?>"><?= h($order['customer_email']) ?></a></div><div><span>Telefone</span><strong><?= h($order['customer_phone']) ?></strong></div><div><span>Endereço</span><strong style="text-align:right"><?= h($order['address_line']) ?>, <?= h($order['address_number']) ?><?= $order['address_extra'] ? ' · '.h($order['address_extra']) : '' ?><br><?= h($order['city']) ?>/<?= h($order['state']) ?> · <?= h($order['postal_code']) ?></strong></div><div><span>Envio</span><strong><?= h($order['shipping_service']) ?></strong></div><div><span>Presente</span><strong><?= $order['gift'] ? 'Sim' : 'Não' ?></strong></div></div></section></div>
<aside><section class="admin-card" style="margin-top:0"><div class="card-head"><h2>Atualizar</h2></div><form method="post" style="display:grid;gap:14px;margin-top:18px"><input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><label>Status<select class="admin-select" name="status"><?php foreach(AdminOrders::STATUSES as $key=>$label): ?><option value="<?= h($key) ?>" <?= $order['status']===$key?'selected':'' ?>><?= h($label) ?></option><?php endforeach; ?></select></label><button class="admin-btn" type="submit">Salvar status</button></form></section>
<section class="admin-card"><div class="card-head"><h2>Pagamento</h2></div><div class="detail-list" style="margin-top:18px"><div><span>Mercado Pago</span><strong><?= h($order['mp_payment_id'] ?: '—') ?></strong></div><div><span>Preferência</span><strong><?= h($order['mp_preference_id'] ?: '—') ?></strong></div><div><span>Pago em</span><strong><?= $order['paid_at'] ? date('d/m/Y H:i',strtotime($order['paid_at'])) : '—' ?></strong></div><div><span>Criado em</span><strong><?= date('d/m/Y H:i',strtotime($order['created_at'])) ?></strong></div></div></section></aside></div>
<?php AdminLayout::footer();

