<?php
declare(strict_types=1);

final class CustomerAccount
{
    public static function current(): ?array
    {
        $id = (int) ($_SESSION['customer_user_id'] ?? 0);
        if (!$id) {
            return null;
        }
        $query = Database::connection()->prepare("SELECT id, name, email, phone FROM users WHERE id = ? AND role = 'customer' AND active = 1");
        $query->execute([$id]);
        return $query->fetch() ?: null;
    }

    public static function login(string $email, string $password): void
    {
        $email = strtolower(trim($email));
        if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || strlen($password) > 72) {
            throw new InvalidArgumentException('E-mail ou senha inválidos.');
        }
        $db = Database::connection();
        $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        $db->exec('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
        $attempts = $db->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip_address = ? AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
        $attempts->execute([$email, $ip]);
        if ((int) $attempts->fetchColumn() >= 5) {
            throw new InvalidArgumentException('Muitas tentativas. Tente novamente em 15 minutos.', 429);
        }
        $query = $db->prepare("SELECT id, password_hash FROM users WHERE email = ? AND role = 'customer' AND active = 1");
        $query->execute([$email]);
        $user = $query->fetch();
        $verified = password_verify($password, $user['password_hash'] ?? '$2y$12$abcdefghijklmnopqrstuu3OZ5T1pN8VQwH7l4YIP0XqaQ2Y7E1y');
        if (!$user || !$verified) {
            $db->prepare('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)')->execute([$email, $ip]);
            throw new InvalidArgumentException('E-mail ou senha inválidos.');
        }
        $db->prepare('DELETE FROM login_attempts WHERE email = ? AND ip_address = ?')->execute([$email, $ip]);
        self::start((int) $user['id']);
    }

    public static function registerForOrder(array $order, string $password): void
    {
        if ($order['user_id'] || !OrderService::sessionCheckout($order['public_id'])
            || !in_array($order['status'], AdminOrders::PURCHASE_STATUSES, true)) {
            throw new InvalidArgumentException('A criação da conta fica disponível após a confirmação do pagamento.');
        }
        if (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new InvalidArgumentException('Use uma senha de pelo menos 12 caracteres e até 72 bytes.');
        }
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $db->prepare("INSERT INTO users (name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'customer')")
                ->execute([$order['customer_name'], $order['customer_email'], $order['customer_phone'], password_hash($password, PASSWORD_DEFAULT)]);
            $id = (int) $db->lastInsertId();
            self::attach($order, ['id' => $id, 'email' => $order['customer_email']], true);
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if ($error instanceof PDOException && ($error->errorInfo[1] ?? null) === 1062) {
                throw new InvalidArgumentException('Já existe uma conta com esse e-mail. Entre para vincular o pedido.');
            }
            throw $error;
        }
        self::start($id);
    }

    public static function attach(array $order, array $customer, bool $requirePaid = false): void
    {
        if (strcasecmp($order['customer_email'], $customer['email']) !== 0 || !OrderService::sessionCheckout($order['public_id'])) {
            throw new InvalidArgumentException('Entre com o e-mail usado no pedido para vinculá-lo.');
        }
        $statuses = $requirePaid ? AdminOrders::PURCHASE_STATUSES : [];
        $condition = $statuses ? ' AND status IN (' . implode(',', array_fill(0, count($statuses), '?')) . ')' : '';
        $attach = Database::connection()->prepare('UPDATE orders SET user_id = ? WHERE id = ? AND user_id IS NULL' . $condition);
        $attach->execute([$customer['id'], $order['id'], ...$statuses]);
        if ($attach->rowCount() !== 1) {
            throw new InvalidArgumentException('Este pedido não está disponível para vinculação.');
        }
    }

    public static function orders(int $id): array
    {
        $query = Database::connection()->prepare('SELECT public_id, status, total, created_at FROM orders WHERE user_id = ? ORDER BY id DESC');
        $query->execute([$id]);
        return $query->fetchAll();
    }

    public static function logout(): void
    {
        unset($_SESSION['customer_user_id']);
        session_regenerate_id(true);
        csrfToken(true);
    }

    private static function start(int $id): void
    {
        session_regenerate_id(true);
        $_SESSION['customer_user_id'] = $id;
        csrfToken(true);
    }
}
