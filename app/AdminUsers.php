<?php
declare(strict_types=1);

final class AdminUsers
{
    public const ROLES = ['admin' => 'Admin', 'dev' => 'Dev'];

    public static function all(): array
    {
        return Database::connection()->query("
            SELECT id, name, email, role, active
            FROM users WHERE role IN ('admin', 'dev') ORDER BY name, id
        ")->fetchAll();
    }

    public static function find(int $id): array
    {
        $query = Database::connection()->prepare("
            SELECT id, name, email, role, active FROM users WHERE id = ? AND role IN ('admin', 'dev')
        ");
        $query->execute([$id]);
        return $query->fetch() ?: [];
    }

    public static function save(int $id, string $name, string $email, string $role, bool $active, string $password): void
    {
        $name = trim($name);
        $email = strtolower(trim($email));
        AdminAuth::validateIdentity($name, $email);
        if (!isset(self::ROLES[$role])) {
            throw new InvalidArgumentException('Selecione um perfil válido.');
        }
        if ($id === AdminAuth::id() && ($role !== 'dev' || !$active)) {
            throw new InvalidArgumentException('Mantenha seu próprio acesso ativo como Dev.');
        }
        $hash = $id === 0 || $password !== '' ? AdminAuth::hashNewPassword($password) : null;

        try {
            self::modify($id, static function (PDO $db, array $target) use ($id, $name, $email, $role, $active, $hash): void {
                if ($id === 0) {
                    $db->prepare('INSERT INTO users (name, email, role, active, password_hash) VALUES (?, ?, ?, ?, ?)')
                        ->execute([$name, $email, $role, (int) $active, $hash]);
                    AdminAuth::audit('admin.user_created', 'user', $db->lastInsertId(), ['role' => $role]);
                    return;
                }

                $emailChanged = $email !== $target['email'];
                $revoke = $hash !== null || $emailChanged || $role !== $target['role'] || $active !== (bool) $target['active'];
                $db->prepare('
                    UPDATE users SET name = ?, email = ?, role = ?, active = ?,
                        password_hash = COALESCE(?, password_hash), admin_session_version = admin_session_version + ?
                    WHERE id = ?
                ')->execute([$name, $email, $role, (int) $active, $hash, (int) $revoke, $id]);
                if ($emailChanged) {
                    $db->prepare('DELETE FROM admin_google_accounts WHERE user_id = ?')->execute([$id]);
                }
                AdminAuth::audit('admin.user_updated', 'user', (string) $id, ['role' => $role, 'active' => $active]);
            });
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) !== 1062) {
                throw $error;
            }
            throw new InvalidArgumentException('Já existe uma conta com este e-mail.');
        }
    }

    public static function delete(int $id): void
    {
        if ($id <= 0 || $id === AdminAuth::id()) {
            throw new InvalidArgumentException('Escolha outra conta do painel para excluir.');
        }
        self::modify($id, static function (PDO $db, array $target) use ($id): void {
            $db->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            AdminAuth::audit('admin.user_deleted', 'user', (string) $id, ['role' => $target['role']]);
        });
    }

    private static function modify(int $id, Closure $change): void
    {
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $actorId = AdminAuth::id();
            $query = $db->prepare('
                SELECT id, email, role, active, admin_session_version
                FROM users WHERE id IN (?, ?) ORDER BY id FOR UPDATE
            ');
            $query->execute([$actorId, $id]);
            $users = array_column($query->fetchAll(), null, 'id');
            $actor = $users[$actorId] ?? [];
            if (($actor['role'] ?? null) !== 'dev' || !(bool) $actor['active']
                || (int) $actor['admin_session_version'] !== AdminAuth::sessionVersion()) {
                throw new InvalidArgumentException('Seu acesso mudou. Entre novamente para gerenciar usuários.');
            }
            $target = $users[$id] ?? [];
            if ($id !== 0 && !isset(self::ROLES[$target['role'] ?? ''])) {
                throw new InvalidArgumentException('Usuário do painel não encontrado.');
            }
            $change($db, $target);
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
    }
}
