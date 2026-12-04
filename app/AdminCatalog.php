<?php
declare(strict_types=1);

final class AdminCatalog
{
    public static function all(string $search = ''): array
    {
        if ($search === '') {
            return Database::connection()->query('SELECT * FROM products ORDER BY active DESC, updated_at DESC')->fetchAll();
        }
        $query = Database::connection()->prepare('SELECT * FROM products WHERE name LIKE ? OR slug LIKE ? OR category LIKE ? ORDER BY active DESC, updated_at DESC');
        $like = '%' . $search . '%';
        $query->execute([$like, $like, $like]);
        return $query->fetchAll();
    }

    public static function find(int $id): array
    {
        $query = Database::connection()->prepare(
            'SELECT p.*, c.id AS category_id FROM products p JOIN product_categories c ON c.name = p.category WHERE p.id = ?'
        );
        $query->execute([$id]);
        return $query->fetch() ?: [];
    }

    public static function save(array $data, array $file, bool $exclusive = false): int
    {
        $id = (int) ($data['id'] ?? 0);
        $name = trim((string) ($data['name'] ?? ''));
        $slug = self::slugify(trim((string) ($data['slug'] ?? '')) ?: $name);
        $categoryId = filter_var($data['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $note = trim((string) ($data['note'] ?? ''));
        $price = self::decimal((string) ($data['price'] ?? '0'));
        $stock = max(0, (int) ($data['stock'] ?? 0));
        $weight = self::decimal((string) ($data['weight'] ?? '0'));
        $width = self::decimal((string) ($data['width'] ?? '0'));
        $height = self::decimal((string) ($data['height'] ?? '0'));
        $length = self::decimal((string) ($data['length'] ?? '0'));
        $active = !empty($data['active']) ? 1 : 0;
        if ($name === '' || $slug === '' || $price <= 0 || min($weight, $width, $height, $length) <= 0) {
            throw new InvalidArgumentException('Preencha nome, slug, preço, peso e dimensões com valores válidos.');
        }
        $category = $categoryId ? ProductCategories::find($categoryId) : [];
        if (!$category) {
            throw new InvalidArgumentException('Selecione uma categoria cadastrada.');
        }
        $existing = $id > 0 ? self::find($id) : [];
        if ($id > 0 && !$existing) {
            throw new RuntimeException('Produto não encontrado.');
        }
        $uploaded = self::upload($file);
        $image = $uploaded ?: ($id > 0 ? (string) $existing['image'] : '');
        if ($image === '') {
            throw new InvalidArgumentException('Envie uma imagem para o produto.');
        }
        $saved = false;
        try {
            if ($id > 0) {
                $query = Database::connection()->prepare('UPDATE products SET slug=?, name=?, category=?, image=?, note=?, price=?, stock=?, weight=?, width=?, height=?, length=?, active=? WHERE id=?');
                $query->execute([$slug, $name, $category['name'], $image, $note, $price, $stock, $weight, $width, $height, $length, $active, $id]);
                $saved = true;
                AdminAuth::audit('product.updated', 'product', (string) $id, ['slug' => $slug]);
                return $id;
            }
            $query = Database::connection()->prepare('INSERT INTO products (slug,name,category,image,note,price,stock,weight,width,height,length,active,dona_ge_mode) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $query->execute([$slug, $name, $category['name'], $image, $note, $price, $stock, $weight, $width, $height, $length, $active, $exclusive ? 'exclusive' : 'none']);
            $saved = true;
            $id = (int) Database::connection()->lastInsertId();
            AdminAuth::audit('product.created', 'product', (string) $id, ['slug' => $slug]);
            return $id;
        } catch (PDOException $error) {
            if ($uploaded && !$saved) {
                unlink(ROOT_PATH . '/' . $uploaded);
            }
            if (($error->errorInfo[1] ?? null) === 1452) {
                throw new InvalidArgumentException('Essa categoria mudou. Selecione uma categoria cadastrada.');
            }
            if (($error->errorInfo[1] ?? null) === 1062) {
                throw new InvalidArgumentException('Esse slug já está sendo usado por outro produto.');
            }
            throw $error;
        }
    }

    public static function toggle(int $id): void
    {
        $query = Database::connection()->prepare('UPDATE products SET active = NOT active WHERE id = ?');
        $query->execute([$id]);
        AdminAuth::audit('product.toggled', 'product', (string) $id);
    }

    public static function updateCollection(int $id, bool $include): bool
    {
        $sql = $include
            ? "UPDATE products SET dona_ge_mode = 'shared' WHERE id = ? AND dona_ge_mode = 'none'"
            : "UPDATE products SET active = IF(dona_ge_mode = 'exclusive', 0, active), dona_ge_mode = 'none' WHERE id = ? AND dona_ge_mode <> 'none'";
        $query = Database::connection()->prepare($sql);
        $query->execute([$id]);
        if ($query->rowCount() === 0) {
            return false;
        }
        AdminAuth::audit($include ? 'product.collection_added' : 'product.collection_removed', 'product', (string) $id);
        return true;
    }

    private static function upload(array $file): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || (int) ($file['size'] ?? 0) > 8 * 1024 * 1024) {
            throw new InvalidArgumentException('A imagem não pôde ser enviada ou ultrapassa 8 MB.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extensions[$mime])) {
            throw new InvalidArgumentException('Use uma imagem JPG, PNG ou WebP.');
        }
        $directory = ROOT_PATH . '/assets/uploads';
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Não foi possível criar a pasta de imagens.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        if (!move_uploaded_file((string) $file['tmp_name'], $directory . '/' . $name)) {
            throw new RuntimeException('Não foi possível salvar a imagem.');
        }
        return 'assets/uploads/' . $name;
    }

    private static function decimal(string $value): float
    {
        $value = trim($value);
        if (str_contains($value, ',')) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        }
        return round((float) $value, 3);
    }

    private static function slugify(string $value): string
    {
        $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', trim($value)) ?: $value;
        $value = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $value));
        return trim(substr($value, 0, 80), '-');
    }
}

