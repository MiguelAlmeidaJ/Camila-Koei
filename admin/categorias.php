<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
AdminAuth::requireAdmin();

$error = '';
$id = max(0, (int) ($_GET['editar'] ?? 0));
$category = $id ? ProductCategories::find($id) : [];
if ($id && !$category) {
    http_response_code(404);
    $error = 'Categoria não encontrada.';
    $id = 0;
}
$name = $category['name'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf($_POST);
    $id = max(0, (int) ($_POST['id'] ?? 0));
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'delete') {
            ProductCategories::delete($id);
            flash('success', 'Categoria excluída.');
        } elseif ($action === 'save') {
            $name = is_string($_POST['name'] ?? null) ? $_POST['name'] : '';
            ProductCategories::save($id, $name);
            flash('success', $id ? 'Categoria atualizada.' : 'Categoria cadastrada.');
        } else {
            throw new InvalidArgumentException('Ação inválida.');
        }
        header('Location: /admin/categorias', true, 303);
        exit;
    } catch (InvalidArgumentException $exception) {
        http_response_code(422);
        $error = $exception->getMessage();
    }
    if ($action === 'delete') {
        $id = 0;
        $name = '';
    }
}

$categories = ProductCategories::all();
AdminLayout::header('Categorias', 'categories');
?>
<?php if ($error !== ''): ?><div class="admin-alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
<section class="admin-card">
    <div class="card-head"><h2><?= $id ? 'Editar categoria' : 'Nova categoria' ?></h2></div>
    <form method="post" action="/admin/categorias" class="collection-link-form">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= $id ?>">
        <label>Nome da categoria
            <input class="admin-input" name="name" maxlength="100" value="<?= h($name) ?>" required>
        </label>
        <button class="admin-btn" type="submit"><?= $id ? 'Salvar alterações' : 'Cadastrar categoria' ?></button>
        <?php if ($id): ?><a class="admin-btn secondary" href="/admin/categorias">Cancelar</a><?php endif; ?>
    </form>
</section>
<section class="admin-card">
    <div class="card-head"><h2>Categorias cadastradas</h2></div>
    <?php if (!$categories): ?>
        <p class="empty">Cadastre uma categoria para usar no formulário de produto.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Categoria</th><th>Produtos</th><th>Ações</th></tr></thead>
                <tbody>
                    <?php foreach ($categories as $entry): ?>
                        <tr>
                            <td><strong><?= h($entry['name']) ?></strong></td>
                            <td><?= (int) $entry['product_count'] ?></td>
                            <td><div class="actions category-actions">
                                <a class="admin-btn secondary small" href="/admin/categorias?editar=<?= (int) $entry['id'] ?>" aria-label="Editar <?= h($entry['name']) ?>">Editar</a>
                                <?php if ((int) $entry['product_count'] === 0): ?>
                                    <form method="post" action="/admin/categorias">
                                        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $entry['id'] ?>">
                                        <button class="admin-btn secondary small" type="submit" aria-label="Excluir <?= h($entry['name']) ?>" data-confirm="Excluir esta categoria?">Excluir</button>
                                    </form>
                                <?php endif; ?>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php AdminLayout::footer(); ?>
