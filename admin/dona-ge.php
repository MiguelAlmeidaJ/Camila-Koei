<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
AdminAuth::requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf($_POST);
    $include = match ($_POST['action'] ?? null) {
        'add' => true,
        'remove' => false,
        default => null,
    };
    if ($include === null) {
        http_response_code(400);
        exit;
    }
    $id = (int) ($_POST['id'] ?? 0);
    if (AdminCatalog::updateCollection($id, $include)) {
        flash('success', $include ? 'Produto incluído na coleção.' : 'Produto retirado da coleção.');
    } else {
        flash('error', 'O vínculo já foi atualizado ou o produto não está disponível. Confira a lista.');
    }
    header('Location: /admin/dona-ge', true, 303);
    exit;
}

$products = AdminCatalog::all();
$members = array_filter($products, static fn(array $product): bool => $product['dona_ge_mode'] !== 'none');
$available = array_filter($products, static fn(array $product): bool => $product['dona_ge_mode'] === 'none');
AdminLayout::header('Coleção Dona Gê', 'dona-ge');
?>
<div class="toolbar">
    <a class="admin-btn" href="/admin/produto?colecao=dona-ge">Cadastrar peça exclusiva</a>
    <a class="admin-btn secondary" href="/dona-ge" target="_blank" rel="noopener">Ver coleção na loja</a>
</div>
<section class="admin-card">
    <div class="card-head"><h2>Vincular produto existente</h2></div>
    <?php if ($available): ?>
        <form class="collection-link-form" method="post">
            <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
            <input type="hidden" name="action" value="add">
            <label>Produto do catálogo
                <select class="admin-select" name="id" required>
                    <option value="">Selecione um produto</option>
                    <?php foreach ($available as $product): ?>
                        <option value="<?= (int) $product['id'] ?>"><?= h($product['name']) ?><?= !$product['active'] ? ' · Oculto' : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="admin-btn secondary" type="submit">Vincular produto</button>
        </form>
    <?php else: ?>
        <p>Todos os produtos cadastrados já estão vinculados.</p>
    <?php endif; ?>
</section>
<section class="admin-card">
    <div class="card-head"><h2>Peças da coleção</h2><span><?= count($members) ?></span></div>
    <?php if (!$members): ?>
        <p class="empty">Vincule um produto do catálogo ou cadastre uma peça exclusiva.</p>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Produto</th><th>Exibição</th><th>Situação</th><th>Ações</th></tr></thead>
                <tbody>
                    <?php foreach ($members as $product): $exclusive = $product['dona_ge_mode'] === 'exclusive'; ?>
                        <tr>
                            <td><div class="product-cell"><img src="/<?= h($product['image']) ?>" alt=""><div><strong><?= h($product['name']) ?></strong><br><small><?= Catalog::formatPrice((float) $product['price']) ?></small></div></div></td>
                            <td><?= $exclusive ? 'Só na coleção' : 'Na loja e na coleção' ?></td>
                            <td><span class="badge <?= $product['active'] ? 'ok' : 'off' ?>"><?= !$product['active'] ? 'Oculto' : ((int) $product['stock'] > 0 ? 'Ativo' : 'Esgotado') ?></span></td>
                            <td><div class="actions">
                                <a class="admin-btn secondary small" href="/admin/produto?id=<?= (int) $product['id'] ?>">Editar</a>
                                <form method="post">
                                    <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                    <button class="admin-btn secondary small" type="submit" data-confirm="<?= $exclusive ? 'Retirar e ocultar esta peça exclusiva?' : 'Retirar este produto da coleção?' ?>">Retirar</button>
                                </form>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php AdminLayout::footer(); ?>
