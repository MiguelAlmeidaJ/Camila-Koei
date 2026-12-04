<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
AdminAuth::requireAdmin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        requireCsrf($_POST);
        AdminCatalog::toggle((int) ($_POST['id'] ?? 0));
        flash('success', 'Visibilidade do produto atualizada.');
    } catch (Throwable $e) { flash('error', $e->getMessage()); }
    header('Location: /admin/produtos'); exit;
}
$search = trim((string) ($_GET['q'] ?? ''));
$products = AdminCatalog::all($search);
AdminLayout::header('Produtos', 'products');
?>
<div class="toolbar"><form method="get"><input class="admin-input" type="search" name="q" value="<?= h($search) ?>" placeholder="Buscar por nome, slug ou categoria"><button class="admin-btn secondary" type="submit">Buscar</button></form><a class="admin-btn" href="/admin/produto">Cadastrar produto</a></div>
<section class="admin-card"><div class="card-head"><h2>Catálogo</h2><span><?= count($products) ?> produtos</span></div><?php if (!$products): ?><div class="empty">Nenhum produto encontrado.</div><?php else: ?><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Produto</th><th>Categoria</th><th>Preço</th><th>Estoque</th><th>Situação</th><th></th></tr></thead><tbody><?php foreach($products as $product): ?><tr><td><div class="product-cell"><img src="/<?= h($product['image']) ?>" alt=""><div><strong><?= h($product['name']) ?></strong><br><small><?= h($product['slug']) ?></small></div></div></td><td><?= h($product['category']) ?></td><td>R$ <?= number_format((float)$product['price'],2,',','.') ?></td><td><span class="badge <?= (int)$product['stock'] <= 3 ? 'warn' : 'ok' ?>"><?= (int)$product['stock'] ?></span></td><td><span class="badge <?= $product['active'] ? 'ok' : 'off' ?>"><?= $product['active'] ? 'Ativo' : 'Oculto' ?></span></td><td><div class="actions"><a class="admin-btn secondary small" href="/admin/produto?id=<?= (int)$product['id'] ?>">Editar</a><form method="post"><input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$product['id'] ?>"><button class="admin-btn secondary small" type="submit" data-confirm="<?= $product['active'] ? 'Ocultar este produto da loja?' : 'Publicar este produto na loja?' ?>"><?= $product['active'] ? 'Ocultar' : 'Publicar' ?></button></form></div></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<?php AdminLayout::footer();

