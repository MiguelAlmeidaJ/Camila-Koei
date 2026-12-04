<?php
declare(strict_types=1);

final class AdminAuth
{
    private const IDLE_TIMEOUT = 1800;
    private const ABSOLUTE_TIMEOUT = 28800;
    private const MAX_ATTEMPTS = 5;
    private static ?array $currentUser = null;

    public static function hasAdmin(): bool
    {
        return (bool) Database::connection()->query("SELECT EXISTS(SELECT 1 FROM users WHERE role IN ('admin', 'dev'))")->fetchColumn();
    }

    public static function createFirst(string $name, string $email, string $password, string $setupToken = ''): void
    {
        self::validateSetupToken($setupToken);
        self::validateIdentity($name, $email);
        $passwordHash = self::hashNewPassword($password);
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $db->query("SELECT id FROM users WHERE role IN ('admin', 'dev') FOR UPDATE")->fetchAll();
            if (self::hasAdmin()) {
                throw new RuntimeException('O administrador inicial já foi criado.');
            }
            $statement = $db->prepare("INSERT INTO users (name, email, password_hash, role, active) VALUES (?, ?, ?, 'dev', 1)");
            $statement->execute([trim($name), strtolower(trim($email)), $passwordHash]);
            $id = (int) $db->lastInsertId();
            $db->commit();
            self::startSession($id, 1);
            self::audit('admin.created', 'user', (string) $id, ['email' => strtolower(trim($email))]);
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
    }

    public static function login(string $email, string $password): bool
    {
        $email = strtolower(trim($email));
        $ip = self::ip();
        self::purgeAttempts();
        $attempts = Database::connection()->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip_address = ? AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
        $attempts->execute([$email, $ip]);
        if ((int) $attempts->fetchColumn() >= self::MAX_ATTEMPTS) {
            throw new RuntimeException('Muitas tentativas. Aguarde 15 minutos e tente novamente.', 429);
        }

        $query = Database::connection()->prepare("SELECT id, password_hash, admin_session_version FROM users WHERE email = ? AND role IN ('admin', 'dev') AND active = 1 LIMIT 1");
        $query->execute([$email]);
        $user = $query->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $insert = Database::connection()->prepare('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)');
            $insert->execute([$email, $ip]);
            password_verify($password, '$2y$12$abcdefghijklmnopqrstuu3OZ5T1pN8VQwH7l4YIP0XqaQ2Y7E1y');
            return false;
        }
        if (password_needs_rehash($user['password_hash'], self::algorithm())) {
            $updateHash = Database::connection()->prepare('UPDATE users SET password_hash = ? WHERE id = ? AND admin_session_version = ?');
            $updateHash->execute([self::hash($password), $user['id'], $user['admin_session_version']]);
        }
        Database::connection()->prepare('DELETE FROM login_attempts WHERE email = ? AND ip_address = ?')->execute([$email, $ip]);
        return self::completeLogin($user, 'admin.login');
    }

    public static function loginWithGoogle(string $subject): bool
    {
        $query = Database::connection()->prepare("
            SELECT u.id, u.admin_session_version
            FROM users u JOIN admin_google_accounts g ON g.user_id = u.id
            WHERE g.google_sub = ? AND u.role IN ('admin', 'dev') AND u.active = 1
        ");
        $query->execute([$subject]);
        $user = $query->fetch();
        if (!$user) {
            return false;
        }
        return self::completeLogin($user, 'admin.google_login');
    }

    public static function nextPath(mixed $value): string
    {
        return is_string($value) && preg_match('~\A/admin(?:/[a-z0-9-]+)*/?(?:\?[^\x00-\x20#]*)?\z~i', $value)
            ? $value
            : '/admin';
    }

    private static function completeLogin(array $user, string $action): bool
    {
        $id = (int) $user['id'];
        $version = (int) $user['admin_session_version'];
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $query = $db->prepare("SELECT admin_session_version FROM users
                WHERE id = ? AND active = 1 AND role IN ('admin', 'dev') FOR UPDATE");
            $query->execute([$id]);
            if ((int) $query->fetchColumn() !== $version) {
                $db->rollBack();
                return false;
            }
            $db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$id]);
            self::writeAudit($id, $action, null, null, []);
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
        self::startSession($id, $version);
        return true;
    }

    public static function check(): bool
    {
        if (empty($_SESSION['admin_user_id']) || empty($_SESSION['admin_started_at']) || empty($_SESSION['admin_last_seen'])) {
            return false;
        }
        $now = time();
        if ($now - (int) $_SESSION['admin_last_seen'] > self::IDLE_TIMEOUT || $now - (int) $_SESSION['admin_started_at'] > self::ABSOLUTE_TIMEOUT) {
            self::logout();
            return false;
        }
        if (self::$currentUser === null) {
            $query = Database::connection()->prepare("
                SELECT name, role, admin_session_version FROM users
                WHERE id = ? AND active = 1 AND role IN ('admin', 'dev')
            ");
            $query->execute([self::id()]);
            $user = $query->fetch();
            if (!$user || (int) $user['admin_session_version'] !== self::sessionVersion()) {
                self::logout();
                return false;
            }
            self::$currentUser = $user;
        }
        $_SESSION['admin_last_seen'] = $now;
        return true;
    }

    public static function requireAdmin(): void
    {
        header('Cache-Control: no-store');
        if (!self::check()) {
            $next = rawurlencode((string) ($_SERVER['REQUEST_URI'] ?? '/admin'));
            header('Location: /admin/login?next=' . $next);
            exit;
        }
    }

    public static function logout(): void
    {
        self::$currentUser = null;
        unset($_SESSION['admin_user_id'], $_SESSION['admin_name'], $_SESSION['admin_session_version'], $_SESSION['admin_started_at'], $_SESSION['admin_last_seen']);
        unset($_SESSION['admin_google_flow']);
        session_regenerate_id(true);
        csrfToken(true);
    }

    public static function id(): int
    {
        return (int) ($_SESSION['admin_user_id'] ?? 0);
    }

    public static function sessionVersion(): int
    {
        return (int) ($_SESSION['admin_session_version'] ?? 1);
    }

    public static function name(): string
    {
        return (string) (self::$currentUser['name'] ?? 'Administrador');
    }

    public static function isDev(): bool
    {
        return (self::$currentUser['role'] ?? null) === 'dev';
    }

    public static function requireDev(): void
    {
        self::requireAdmin();
        if (!self::isDev()) {
            http_response_code(403);
            AdminLayout::header('Acesso restrito');
            echo '<div class="admin-alert error" role="alert">Somente usuários com perfil Dev podem gerenciar usuários.</div>';
            AdminLayout::footer();
            exit;
        }
    }

    public static function audit(string $action, ?string $entityType = null, ?string $entityId = null, array $details = []): void
    {
        if (self::id() > 0) {
            self::writeAudit(self::id(), $action, $entityType, $entityId, $details);
        }
    }

    private static function writeAudit(int $id, string $action, ?string $entityType, ?string $entityId, array $details): void
    {
        $statement = Database::connection()->prepare('INSERT INTO admin_audit_log (admin_user_id, action, entity_type, entity_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)');
        $statement->execute([$id, $action, $entityType, $entityId, $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null, self::ip()]);
    }

    private static function startSession(int $id, int $version): void
    {
        session_regenerate_id(true);
        self::$currentUser = null;
        $_SESSION['admin_user_id'] = $id;
        $_SESSION['admin_session_version'] = $version;
        $_SESSION['admin_started_at'] = time();
        $_SESSION['admin_last_seen'] = time();
        unset($_SESSION['csrf'], $_SESSION['admin_google_flow']);
        csrfToken();
    }

    public static function validateIdentity(string $name, string $email): void
    {
        if (preg_match('/\A.{2,160}\z/us', trim($name)) !== 1 || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Informe nome e e-mail válidos.');
        }
    }

    public static function hashNewPassword(string $password): string
    {
        if (strlen($password) < 12 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password)) {
            throw new InvalidArgumentException('A senha deve ter ao menos 12 caracteres, com maiúscula, minúscula e número.');
        }
        if (strlen($password) > 72 || str_contains($password, "\0")) {
            throw new InvalidArgumentException('Use uma senha válida de até 72 bytes.');
        }
        return self::hash($password);
    }

    private static function validateSetupToken(string $provided): void
    {
        $expected = (string) env('ADMIN_SETUP_TOKEN', '');
        if ($expected === '' || !hash_equals($expected, $provided)) {
            throw new RuntimeException('Token de configuração inválido.');
        }
    }

    private static function algorithm(): string|int
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }

    private static function hash(string $password): string
    {
        return password_hash($password, self::algorithm());
    }

    private static function purgeAttempts(): void
    {
        Database::connection()->exec('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    }

    private static function ip(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
    }
}

