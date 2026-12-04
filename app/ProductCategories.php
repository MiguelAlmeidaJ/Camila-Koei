<?php
declare(strict_types=1);

final class ProductCategories
{
    public static function all(): array
    {
        return Database::connection()->query(
            'SELECT c.id, c.name, c.filter_key, COUNT(p.id) AS product_count FROM product_categories c
             LEFT JOIN products p ON p.category = c.name GROUP BY c.id, c.name, c.filter_key ORDER BY c.name'
        )->fetchAll();
    }

    public static function find(int $id): array
    {
        $query = Database::connection()->prepare('SELECT id, name FROM product_categories WHERE id = ?');
        $query->execute([$id]);
        return $query->fetch() ?: [];
    }

    public static function save(int $id, string $name): void
    {
        $name = trim($name);
        if (!preg_match('/\A[^\p{C}]{1,100}\z/u', $name)) {
            throw new InvalidArgumentException('Informe um nome de categoria com até 100 caracteres.');
        }

        $db = Database::connection();
        try {
            if ($id > 0) {
                $db->beginTransaction();
                $lock = $db->prepare('SELECT name FROM product_categories WHERE id = ? FOR UPDATE');
                $lock->execute([$id]);
                if ($lock->fetchColumn() === false) {
                    throw new InvalidArgumentException('Categoria não encontrada.');
                }
                $db->prepare('UPDATE product_categories SET name = ? WHERE id = ?')->execute([$name, $id]);
                // The foreign key comparison is case-insensitive. Keep the exact new spelling on products.
                $db->prepare('UPDATE products SET category = ? WHERE category = ? AND BINARY category <> BINARY ?')
                    ->execute([$name, $name, $name]);
                $db->commit();
                AdminAuth::audit('category.updated', 'product_category', (string) $id);
            } else {
                $db->prepare('INSERT INTO product_categories (name) VALUES (?)')->execute([$name]);
                AdminAuth::audit('category.created', 'product_category', $db->lastInsertId());
            }
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if ($error instanceof PDOException && ($error->errorInfo[1] ?? null) === 1062) {
                throw new InvalidArgumentException('Já existe uma categoria com esse nome.');
            }
            throw $error;
        }
    }

    public static function delete(int $id): void
    {
        $query = Database::connection()->prepare('DELETE FROM product_categories WHERE id = ?');
        try {
            $query->execute([$id]);
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1451) {
                throw new InvalidArgumentException('Mova os produtos para outra categoria antes de excluir esta.');
            }
            throw $error;
        }
        if (!$query->rowCount()) {
            throw new InvalidArgumentException('Categoria não encontrada.');
        }
        AdminAuth::audit('category.deleted', 'product_category', (string) $id);
    }
}
