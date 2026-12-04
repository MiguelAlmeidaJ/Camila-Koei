<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
AdminAuth::requireAdmin();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$exclusive = $id === 0 && ($_POST['colecao'] ?? $_GET['colecao'] ?? null) === 'dona-ge';
$product = $id ? AdminCatalog::find($id) : [];
if ($id && !$product) { http_response_code(404); exit('Produto não encontrado.'); }
$categories = ProductCategories::all();
$selectedCategory = (int) ($product['category_id'] ?? 0);
if ($exclusive && $_SERVER['REQUEST_METHOD'] === 'GET') {
    foreach ($categories as $category) {
        if ($category['filter_key'] === 'dona-ge') {
            $selectedCategory = (int) $category['id'];
            break;
        }
    }
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        requireCsrf($_POST);
        $id = AdminCatalog::save($_POST, $_FILES['image'] ?? [], $exclusive);
        flash('success', 'Produto salvo com sucesso.');
        header('Location: ' . ($exclusive ? '/admin/dona-ge' : '/admin/produto?id=' . $id), true, 303); exit;
    } catch (Throwable $e) {
        $error = $e->getMessage();
        $selectedCategory = (int) ($_POST['category_id'] ?? 0);
        $product = array_merge($product, ['active' => 0], $_POST);
    }
}
if (!in_array($selectedCategory, array_map('intval', array_column($categories, 'id')), true)) {
    $selectedCategory = 0;
}
$value = static fn(string $key, mixed $default=''): string => h($product[$key] ?? $default);
AdminLayout::header($id ? 'Editar produto' : ($exclusive ? 'Nova peça exclusiva' : 'Novo produto'), $exclusive ? 'dona-ge' : 'products');
?>
<?php if ($error): ?><div class="admin-alert error"><?= h($error) ?></div><?php endif; ?>
<form class="admin-card admin-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="current_image" value="<?= $value('image') ?>">
<?php if ($exclusive): ?><input type="hidden" name="colecao" value="dona-ge"><p class="full auth-note">Esta peça será exibida somente na Coleção Dona Gê quando for publicada.</p><?php endif; ?>
<label>Nome do produto<input class="admin-input" name="name" required value="<?= $value('name') ?>"></label><label>Slug da URL<input class="admin-input" name="slug" value="<?= $value('slug') ?>" placeholder="gerado pelo nome se vazio"></label>
<div class="product-category-field">
    <div class="product-category-heading">
        <label for="product-category">Categoria</label>
        <a class="admin-link" href="/admin/categorias">Gerenciar categorias</a>
    </div>
    <select class="admin-select" id="product-category" name="category_id" required>
        <option value="" disabled<?= $selectedCategory ? '' : ' selected' ?>>Selecione uma categoria</option>
        <?php foreach ($categories as $category): ?>
            <option value="<?= (int) $category['id'] ?>"<?= $selectedCategory === (int) $category['id'] ? ' selected' : '' ?>><?= h($category['name']) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<label>Frase curta<input class="admin-input" name="note" value="<?= $value('note') ?>"></label>
<label>Preço (R$)<input class="admin-input" name="price" inputmode="decimal" required value="<?= $value('price') ?>"></label><label>Estoque<input class="admin-input" type="number" min="0" name="stock" required value="<?= $value('stock',0) ?>"></label>
<div class="dimensions"><label>Peso (kg)<input class="admin-input" name="weight" inputmode="decimal" required value="<?= $value('weight','0.500') ?>"></label><label>Largura (cm)<input class="admin-input" name="width" inputmode="decimal" required value="<?= $value('width','15') ?>"></label><label>Altura (cm)<input class="admin-input" name="height" inputmode="decimal" required value="<?= $value('height','15') ?>"></label><label>Comprimento (cm)<input class="admin-input" name="length" inputmode="decimal" required value="<?= $value('length','20') ?>"></label></div>
<label class="full">Imagem (JPG, PNG ou WebP; até 8 MB)<input class="admin-input" type="file" name="image" accept="image/jpeg,image/png,image/webp" <?= $id ? '' : 'required' ?>></label><?php if (!empty($product['image'])): ?><div class="full"><img class="preview" src="/<?= h($product['image']) ?>" alt="Imagem atual"></div><?php endif; ?>
<label class="check"><input type="checkbox" name="active" value="1" <?= !isset($product['active']) || !empty($product['active']) ? 'checked' : '' ?>>Produto visível na loja</label>
<div class="actions full"><button class="admin-btn" type="submit">Salvar produto</button><a class="admin-btn secondary" href="<?= $exclusive ? '/admin/dona-ge' : '/admin/produtos' ?>">Voltar</a></div></form>
<?php AdminLayout::footer();

