<?php
declare(strict_types=1);

final class AdminOrders
{
    public const PURCHASE_STATUSES = ['paid', 'paid_stock_issue', 'preparing', 'shipped', 'delivered'];

    public const STATUSES = [
        'pending_payment' => 'Aguardando pagamento', 'payment_pending' => 'Pagamento em análise',
        'paid' => 'Pago', 'preparing' => 'Em preparação', 'shipped' => 'Enviado',
        'delivered' => 'Entregue', 'payment_failed' => 'Pagamento recusado',
        'payment_error' => 'Erro no pagamento', 'paid_stock_issue' => 'Pago · revisar estoque',
        'cancelled' => 'Cancelado', 'refunded' => 'Reembolsado', 'charged_back' => 'Pagamento contestado',
    ];

    public static function all(string $status = '', string $search = '', string $customer = ''): array
    {
        $where = []; $params = [];
        if ($status !== '' && isset(self::STATUSES[$status])) { $where[] = 'status = ?'; $params[] = $status; }
        if ($customer !== '') {
            $where[] = 'LOWER(TRIM(customer_email)) COLLATE utf8mb4_0900_as_cs = ?';
            $params[] = $customer;
        }
        if ($search !== '') {
            $where[] = '(public_id LIKE ? OR customer_name LIKE ? OR customer_email LIKE ?)';
            $like = '%' . $search . '%'; array_push($params, $like, $like, $like);
        }
        $sql = 'SELECT * FROM orders' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY created_at DESC LIMIT 250';
        $query = Database::connection()->prepare($sql); $query->execute($params);
        return $query->fetchAll();
    }

    public static function find(int $id): array
    {
        $query = Database::connection()->prepare('SELECT * FROM orders WHERE id = ?'); $query->execute([$id]);
        $order = $query->fetch() ?: [];
        if ($order) {
            $items = Database::connection()->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
            $items->execute([$id]); $order['items'] = $items->fetchAll();
        }
        return $order;
    }

    public static function setStatus(int $id, string $status): void
    {
        if (!isset(self::STATUSES[$status])) { throw new InvalidArgumentException('Status inválido.'); }
        $db = Database::connection(); $db->beginTransaction();
        try {
            $query = $db->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE'); $query->execute([$id]);
            $order = $query->fetch();
            if (!$order) { throw new RuntimeException('Pedido não encontrado.'); }
            $reserved = in_array($order['status'], ['pending_payment', 'payment_pending'], true);
            if ($reserved && $status === 'cancelled') {
                $db->prepare('UPDATE products p JOIN order_items oi ON oi.product_id=p.id SET p.stock=p.stock+oi.quantity WHERE oi.order_id=?')->execute([$id]);
            }
            $db->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
            $db->commit();
            AdminAuth::audit('order.status_changed', 'order', (string) $id, ['from' => $order['status'], 'to' => $status]);
        } catch (Throwable $error) {
            if ($db->inTransaction()) { $db->rollBack(); }
            throw $error;
        }
    }

    public static function dashboard(): array
    {
        $db = Database::connection();
        return [
            'orders' => (int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
            'pending' => (int) $db->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending_payment','payment_pending')")->fetchColumn(),
            'paid_total' => (float) $db->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status IN ('paid','preparing','shipped','delivered')")->fetchColumn(),
            'low_stock' => (int) $db->query('SELECT COUNT(*) FROM products WHERE active=1 AND stock <= 3')->fetchColumn(),
            'recent' => $db->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 6')->fetchAll(),
        ];
    }
}

