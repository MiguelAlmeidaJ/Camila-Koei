<?php
declare(strict_types=1);

final class OrderService
{
    public const RESERVED = ['pending_payment', 'payment_pending'];
    private const RELEASED = ['cancelled', 'payment_failed', 'payment_error'];

    public static function create(array $data): array
    {
        foreach (['name', 'email', 'phone', 'postal_code', 'number', 'address', 'city', 'state', 'shipping_id'] as $field) {
            if (!is_string($data[$field] ?? null) || trim($data[$field]) === '') {
                throw new InvalidArgumentException('Preencha todos os campos obrigatórios.');
            }
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Informe um e-mail válido.');
        }
        $postalCode = preg_replace('/\D/', '', (string) $data['postal_code']);
        if (strlen($postalCode) !== 8 || !preg_match('/^[a-z]{2}$/i', trim($data['state']))) {
            throw new InvalidArgumentException('Informe um CEP com 8 números e a sigla do estado.');
        }
        $attempt = $data['checkout_attempt'] ?? '';
        if (!is_string($attempt) || !preg_match('/\A[a-f0-9]{32}\z/', $attempt)) {
            throw new InvalidArgumentException('Atualize a página do checkout para continuar.');
        }
        $quoteId = (string) ($data['shipping_quote_id'] ?? '');
        $attemptKey = hash_hmac('sha256', $attempt, csrfToken());
        $db = Database::connection();
        $previous = $db->prepare('SELECT * FROM orders WHERE checkout_key = ?');
        $previous->execute([$attemptKey]);
        if ($order = $previous->fetch()) {
            self::rememberCheckout($attemptKey, $order['public_id']);
            return self::startPayment($order);
        }
        MercadoPago::requireCheckoutConfiguration();
        $cart = Cart::details();
        if ($cart['items'] === []) {
            throw new InvalidArgumentException('Sua sacola está vazia.');
        }
        $shipping = MelhorEnvio::selected((string) $data['shipping_id'], $quoteId, $postalCode, $cart);
        $db->beginTransaction();
        try {
            usort($cart['items'], static fn(array $a, array $b): int => $a['product']['id'] <=> $b['product']['id']);
            $lock = $db->prepare('SELECT * FROM products WHERE id = ? FOR UPDATE');
            foreach ($cart['items'] as $item) {
                $lock->execute([$item['product']['id']]);
                $current = $lock->fetch();
                if (!$current || !(int) $current['active'] || (int) $current['stock'] < (int) $item['quantity']) {
                    throw new InvalidArgumentException('Uma das peças acabou de esgotar. Revise sua sacola.');
                }
                foreach (['slug', 'name', 'price', 'weight', 'width', 'height', 'length'] as $field) {
                    if ($current[$field] !== $item['product'][$field]) {
                        throw new InvalidArgumentException('Uma das peças mudou. Revise sua sacola e recalcule o frete.');
                    }
                }
            }
            $publicId = strtoupper(bin2hex(random_bytes(5)));
            $total = round($cart['subtotal'] + (float) $shipping['price'], 2);
            $insert = $db->prepare("INSERT INTO orders
                (public_id, user_id, status, customer_name, customer_email, customer_phone, postal_code,
                 address_line, address_number, address_extra, city, state, gift, subtotal, shipping_amount,
                 shipping_service, shipping_quote_id, total, checkout_key)
                VALUES (?, ?, 'pending_payment', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $insert->execute([
                $publicId, CustomerAccount::current()['id'] ?? null, trim($data['name']), strtolower(trim($data['email'])), trim($data['phone']),
                $postalCode, trim($data['address']), trim($data['number']), trim((string) ($data['extra'] ?? '')),
                trim($data['city']), strtoupper(trim($data['state'])), (int) !empty($data['gift']), $cart['subtotal'], $shipping['price'],
                trim($shipping['company'] . ' ' . $shipping['name']), $shipping['id'], $total, $attemptKey,
            ]);
            $orderId = (int) $db->lastInsertId();
            $itemInsert = $db->prepare('INSERT INTO order_items (order_id, product_id, product_slug, product_name, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $reserve = $db->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
            foreach ($cart['items'] as $item) {
                $p = $item['product'];
                $itemInsert->execute([$orderId, $p['id'], $p['slug'], $p['name'], $item['quantity'], $p['price'], $item['line_total']]);
                $reserve->execute([$item['quantity'], $p['id']]);
            }
            $db->commit();
        } catch (Throwable $error) {
            $db->rollBack();
            throw $error;
        }

        self::rememberCheckout($attemptKey, $publicId);
        return self::startPayment(self::findByPublicId($publicId));
    }

    private static function startPayment(array $order): array
    {
        $return = ['order' => $order['public_id'], 'checkout_url' => self::pageUrl($order['public_id'])];
        if (!in_array($order['status'], self::RESERVED, true) || $order['mp_payment_id'] || $order['payment_method'] === 'pix') {
            return $return;
        }
        if ($order['mp_checkout_url']) {
            $return['checkout_url'] = $order['mp_checkout_url'];
            return $return;
        }
        MercadoPago::requireCheckoutConfiguration();
        try {
            $preference = MercadoPago::createPreference($order, self::items((int) $order['id']));
            Database::connection()->prepare('UPDATE orders SET mp_preference_id = ?, mp_checkout_url = ? WHERE id = ?')
                ->execute([$preference['id'], $preference['checkout_url'], $order['id']]);
            $return['checkout_url'] = $preference['checkout_url'];
            return $return;
        } catch (RuntimeException $error) {
            $code = $error->getCode();
            if (is_int($code) && $code >= 400 && $code < 500 && !in_array($code, [408, 409, 429], true)) {
                self::releaseReservation((int) $order['id'], 'payment_error');
            }
            throw $error;
        }
    }

    private static function rememberCheckout(string $key, string $publicId): void
    {
        $_SESSION['checkout_payments'][$key] = ['order' => $publicId];
        $_SESSION['checkout_payments'] = array_slice($_SESSION['checkout_payments'], -20, null, true);
    }

    public static function applyPayment(array $payment): void
    {
        $publicId = (string) ($payment['external_reference'] ?? '');
        $paymentId = (string) ($payment['id'] ?? '');
        if ($publicId === '' || !ctype_digit($paymentId)) {
            return;
        }
        $status = match ($payment['status'] ?? '') {
            'approved' => 'paid',
            'pending', 'in_process', 'authorized', 'in_mediation' => 'payment_pending',
            'rejected' => 'payment_failed',
            'cancelled', 'expired' => 'cancelled',
            'refunded' => 'refunded',
            'charged_back' => 'charged_back',
            default => null,
        };
        if ($status === null) {
            return;
        }
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $query = $db->prepare('SELECT * FROM orders WHERE public_id = ? FOR UPDATE');
            $query->execute([$publicId]);
            $order = $query->fetch();
            if (!$order || !self::canApplyPayment($order, $payment, $paymentId, $status)) {
                $db->rollBack();
                return;
            }
            $wasReserved = in_array($order['status'], self::RESERVED, true);
            $isApproved = $status === 'paid';
            if ($isApproved && in_array($order['status'], self::RELEASED, true)
                && !self::reserveAgain($db, (int) $order['id'])) {
                $status = 'paid_stock_issue';
            }
            $update = $db->prepare('UPDATE orders SET status = ?, mp_payment_id = ?, paid_at = IF(? = "paid", COALESCE(paid_at, NOW()), paid_at) WHERE id = ?');
            $update->execute([$status, $paymentId, $isApproved ? 'paid' : $status, $order['id']]);
            if ($wasReserved && in_array($status, ['payment_failed', 'cancelled', 'refunded', 'charged_back'], true)) {
                self::restoreStock($db, (int) $order['id']);
            }
            $db->commit();
        } catch (Throwable $error) {
            $db->rollBack();
            throw $error;
        }
    }

    private static function canApplyPayment(array $order, array $payment, string $paymentId, string $status): bool
    {
        if (($payment['currency_id'] ?? '') !== 'BRL' || !is_numeric($payment['transaction_amount'] ?? null)
            || round((float) $payment['transaction_amount'], 2) !== (float) $order['total']) {
            return false;
        }
        if (($order['payment_method'] ?? null) === 'pix'
            && (($payment['payment_method_id'] ?? '') !== 'pix'
                || ($order['mp_payment_id'] && $order['mp_payment_id'] !== $paymentId))) {
            return false;
        }
        if (in_array($order['status'], ['refunded', 'charged_back'], true)) {
            return false;
        }
        if ($order['paid_at'] || in_array($order['status'], ['paid', 'paid_stock_issue', 'preparing', 'shipped', 'delivered'], true)) {
            return $order['mp_payment_id'] === $paymentId && in_array($status, ['refunded', 'charged_back'], true);
        }
        if ($status === 'paid') {
            return true;
        }
        return in_array($order['status'], self::RESERVED, true)
            && (!$order['mp_payment_id'] || $order['mp_payment_id'] === $paymentId);
    }

    private static function reserveAgain(PDO $db, int $orderId): bool
    {
        $items = $db->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ? ORDER BY product_id');
        $items->execute([$orderId]);
        $db->exec('SAVEPOINT stock_reservation');
        $reserve = $db->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
        foreach ($items->fetchAll() as $item) {
            $reserve->execute([$item['quantity'], $item['product_id'], $item['quantity']]);
            if ($reserve->rowCount() !== 1) {
                $db->exec('ROLLBACK TO SAVEPOINT stock_reservation');
                return false;
            }
        }
        return true;
    }

    private static function restoreStock(PDO $db, int $orderId): void
    {
        $restore = $db->prepare('UPDATE products p JOIN order_items oi ON oi.product_id = p.id SET p.stock = p.stock + oi.quantity WHERE oi.order_id = ?');
        $restore->execute([$orderId]);
    }

    public static function findByPublicId(string $id): array
    {
        $query = Database::connection()->prepare('SELECT * FROM orders WHERE public_id = ?');
        $query->execute([$id]);
        return $query->fetch() ?: [];
    }

    public static function pageUrl(string $id): string
    {
        return '/pagamento?order=' . rawurlencode($id);
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'pending_payment', 'payment_pending' => 'Aguardando pagamento',
            'paid', 'paid_stock_issue' => 'Pagamento confirmado',
            'preparing' => 'Em preparação',
            'shipped' => 'Enviado',
            'delivered' => 'Entregue',
            'payment_failed', 'payment_error' => 'Pagamento não concluído',
            'cancelled' => 'Cancelado',
            'refunded' => 'Reembolsado',
            'charged_back' => 'Pagamento contestado',
            default => 'Pedido recebido',
        };
    }

    public static function sessionCheckout(string $id): ?array
    {
        foreach ($_SESSION['checkout_payments'] ?? [] as $entry) {
            if ($entry['order'] === $id) {
                return $entry;
            }
        }
        return null;
    }

    public static function forViewer(mixed $id): array
    {
        if (!is_string($id) || !preg_match('/\A[0-9a-f]{10}\z/i', $id)) {
            return [];
        }
        $order = self::findByPublicId(strtoupper($id));
        if (!$order) {
            return [];
        }
        $owner = (int) $order['user_id'];
        if ($owner > 0 ? $owner === (int) (CustomerAccount::current()['id'] ?? 0) : self::sessionCheckout($order['public_id']) !== null) {
            return $order;
        }
        return [];
    }

    private static function items(int $orderId): array
    {
        $query = Database::connection()->prepare('SELECT * FROM order_items WHERE order_id = ?');
        $query->execute([$orderId]);
        return $query->fetchAll();
    }

    private static function releaseReservation(int $orderId, string $status): void
    {
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $query = $db->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
            $query->execute([$orderId]);
            $order = $query->fetch();
            if ($order && in_array($order['status'], self::RESERVED, true)) {
                self::restoreStock($db, $orderId);
                $update = $db->prepare('UPDATE orders SET status = ? WHERE id = ?');
                $update->execute([$status, $orderId]);
            }
            $db->commit();
        } catch (Throwable $error) {
            $db->rollBack();
            throw $error;
        }
    }
}

