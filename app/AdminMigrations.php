<?php
declare(strict_types=1);

final class AdminMigrations
{
    public static function status(): array
    {
        return self::entries(Database::connection());
    }

    public static function runPending(): int
    {
        // Só esta conexão pode executar os arquivos SQL com múltiplas instruções.
        $db = Database::migrationConnection();
        if ((int) $db->query("SELECT GET_LOCK(SHA2(CONCAT('camila-koei:migrations:', DATABASE()), 256), 0)")->fetchColumn() !== 1) {
            throw new RuntimeException('Já existe uma execução de migrações em andamento. Atualize esta página em instantes.');
        }

        $applied = 0;
        try {
            $actor = $db->prepare("SELECT 1 FROM users WHERE id = ? AND role = 'dev' AND active = 1 AND admin_session_version = ?");
            $actor->execute([AdminAuth::id(), AdminAuth::sessionVersion()]);
            if (!$actor->fetchColumn()) {
                throw new RuntimeException('Seu acesso mudou. Entre novamente para executar migrações.');
            }
            $db->exec('SET SESSION lock_wait_timeout = 10, innodb_lock_wait_timeout = 10');
            $db->exec("
                CREATE TABLE IF NOT EXISTS schema_migrations (
                    filename VARCHAR(190) NOT NULL PRIMARY KEY,
                    state ENUM('running', 'failed', 'applied') NOT NULL,
                    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $record = $db->prepare('
                INSERT INTO schema_migrations (filename, state) VALUES (?, ?)
                ON DUPLICATE KEY UPDATE state = ?, updated_at = CURRENT_TIMESTAMP
            ');
            foreach (self::entries($db) as $entry) {
                if ($entry['state'] === 'applied') {
                    continue;
                }
                $file = $entry['filename'];
                $record->execute([$file, 'running', 'running']);
                try {
                    $sql = file_get_contents(self::directory() . '/' . $file);
                    if ($sql === false || trim($sql) === '') {
                        throw new RuntimeException('Arquivo SQL vazio ou ilegível.');
                    }
                    $result = $db->query($sql);
                    while ($result->nextRowset()) {
                        // O servidor pode retornar erros em qualquer instrução do arquivo.
                    }
                    $result->closeCursor();
                    $record->execute([$file, 'applied', 'applied']);
                    $applied++;
                } catch (Throwable $error) {
                    error_log("Migração $file: " . $error->getMessage());
                    try {
                        $record->execute([$file, 'failed', 'failed']);
                    } catch (PDOException $recordError) {
                        error_log("Registro da migração $file: " . $recordError->getCode());
                    }
                    throw new RuntimeException("A migração $file falhou. Confira o log do servidor antes de tentar novamente.");
                }
            }
        } finally {
            $db->query("SELECT RELEASE_LOCK(SHA2(CONCAT('camila-koei:migrations:', DATABASE()), 256))")->closeCursor();
        }
        AdminAuth::audit('admin.migrations_applied', null, null, ['count' => $applied]);
        return $applied;
    }

    private static function entries(PDO $db): array
    {
        $historyExists = $db->query("SELECT EXISTS (
            SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'schema_migrations'
        )")->fetchColumn();
        $history = $historyExists ? $db->query('SELECT filename, state, updated_at FROM schema_migrations')
            ->fetchAll(PDO::FETCH_UNIQUE) : [];
        $legacy = self::installedSchema($db);
        $entries = [];
        foreach (glob(self::directory() . '/*.sql') ?: [] as $path) {
            $name = basename($path);
            if (!preg_match('/\A[0-9]{3,}_[a-z0-9_]+\.sql\z/', $name) || is_link($path) || !is_file($path)) {
                continue;
            }
            $entries[] = [
                'filename' => $name,
                'state' => $history[$name]['state'] ?? (!empty($legacy[$name]) ? 'applied' : 'pending'),
                'updated_at' => $history[$name]['updated_at'] ?? null,
            ];
        }
        usort($entries, static fn(array $a, array $b): int => strnatcmp($a['filename'], $b['filename']));
        return $entries;
    }

    private static function installedSchema(PDO $db): array
    {
        // Reconhece instalações feitas pelo schema.sql, backup ou phpMyAdmin.
        return $db->query("
            SELECT
                (SELECT COUNT(*) = 3 FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME IN ('role','active','last_login_at'))
                AND (SELECT COUNT(*) = 2 FROM information_schema.TABLES
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('login_attempts','admin_audit_log')) AS `002_admin.sql`,
                EXISTS(SELECT 1 FROM information_schema.TABLES
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_google_accounts') AS `003_admin_google.sql`,
                EXISTS(SELECT 1 FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'dona_ge_mode') AS `004_dona_ge.sql`,
                EXISTS(SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
                    WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND CONSTRAINT_NAME = 'fk_products_category')
                    AND EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                        AND TABLE_NAME = 'product_categories' AND COLUMN_NAME = 'filter_key') AS `005_product_categories.sql`,
                (SELECT COUNT(*) = 2 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'
                    AND (COLUMN_NAME = 'admin_session_version' OR (COLUMN_NAME = 'role' AND COLUMN_TYPE LIKE '%''dev''%')))
                AND EXISTS(SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE()
                    AND TABLE_NAME = 'admin_audit_log' AND CONSTRAINT_NAME = 'fk_audit_admin' AND DELETE_RULE = 'SET NULL') AS `006_admin_users.sql`,
                (SELECT COUNT(*) = 5 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'store_contacts'
                    AND COLUMN_NAME IN ('id','whatsapp','instagram','tiktok','email')) AS `007_store_contacts.sql`,
                (SELECT COUNT(*) = 3 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'
                    AND COLUMN_NAME IN ('payment_method','checkout_key','mp_checkout_url')) AS `008_customer_checkout.sql`,
                (SELECT COUNT(*) = 2 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'store_settings'
                    AND COLUMN_NAME IN ('setting_key','setting_value')) AS `009_store_settings.sql`
        ")->fetch();
    }

    private static function directory(): string
    {
        return ROOT_PATH . '/database/migrations';
    }
}
