<?php
declare(strict_types=1);
require_once __DIR__ . '/../app/bootstrap.php';
AdminAuth::requireAdmin();

$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'recent';
if (!isset(AdminCustomers::SORT[$sort])) {
    $sort = 'recent';
}
$page = max(1, min(1_000_000, (int) ($_GET['page'] ?? 1)));
$customers = AdminCustomers::list($search, $sort, $page);
$total = (int) ($customers[0]['total_customers'] ?? 0);
$lastPage = max(1, (int) ceil($total / AdminCustomers::PAGE_SIZE));
$pageUrl = static fn(int $number): string => AdminLayout::url('clientes', [
    'q' => $search, 'sort' => $sort, 'page' => $number,
]);
$storeTimezone = new DateTimeZone('America/Sao_Paulo');

AdminLayout::header('Clientes', 'customers');
?>
<div class="toolbar">
    <form method="get" class="customer-filters">
                <input class="admin-input" type="search" name="q" aria-label="Buscar por nome ou e-mail" placeholder="Nome ou e-mail" value="<?= h($search) ?>">
        <select class="admin-select" name="sort" aria-label="Ordenar clientes">
            <?php foreach (AdminCustomers::SORT as $key => [$label]): ?>
                <option value="<?= h($key) ?>"<?= $sort === $key ? ' selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="admin-btn secondary" type="submit">Filtrar</button>
    </form>
</div>

<section class="admin-card">
    <div class="card-head">
        <h2>Clientes com compras confirmadas</h2>
        <?php if ($total): ?><span><?= number_format($total, 0, ',', '.') ?> <?= $total === 1 ? 'cliente' : 'clientes' ?></span><?php endif; ?>
    </div>
    <?php if (!$customers): ?>
        <p class="empty"><?= $search === '' && $page === 1 ? 'Os clientes aparecerão aqui após a primeira compra confirmada.' : 'Nenhum cliente encontrado nesta página.' ?></p>
    <?php else: ?>
        <div class="admin-table-wrap customer-table-wrap">
            <table class="admin-table customer-table" role="table">
                <thead role="rowgroup"><tr role="row">
                    <th scope="col" role="columnheader">Cliente</th>
                    <th scope="col" role="columnheader">Última compra</th>
                    <th scope="col" role="columnheader">Compras</th>
                    <th scope="col" role="columnheader"><span class="admin-sr-only">Ações</span></th>
                </tr></thead>
                <tbody role="rowgroup">
                    <?php foreach ($customers as $customer):
                        $lastPurchase = (new DateTimeImmutable('@' . $customer['purchase_timestamp']))->setTimezone($storeTimezone);
                        $count = (int) $customer['purchase_count'];
                        ?>
                        <tr role="row">
                            <td role="cell" class="customer-identity">
                                <strong><?= h($customer['customer_name']) ?></strong>
                                <small><?= h($customer['email']) ?></small>
                            </td>
                            <td role="cell">
                                <span class="customer-mobile-label" aria-hidden="true">Última compra</span>
                                <strong><?= h(AdminCustomers::recency((int) $customer['days_since_purchase'])) ?></strong>
                                <small><time datetime="<?= h($lastPurchase->format('Y-m-d')) ?>"><?= h($lastPurchase->format('d/m/Y')) ?></time></small>
                            </td>
                            <td role="cell">
                                <span class="customer-mobile-label" aria-hidden="true">Compras</span>
                                <span class="badge"><?= number_format($count, 0, ',', '.') ?> <?= $count === 1 ? 'compra' : 'compras' ?></span>
                            </td>
                            <td role="cell" class="customer-orders">
                                <a class="admin-btn secondary small" href="<?= h(AdminLayout::url('pedidos', ['customer' => $customer['email']])) ?>" aria-label="Ver pedidos de <?= h($customer['customer_name']) ?>">Ver pedidos</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if ($lastPage > 1 || $page > 1): ?>
        <nav class="customer-pagination" aria-label="Páginas de clientes">
            <?php if ($page > 1): ?><a class="admin-btn secondary small" href="<?= h($pageUrl($page - 1)) ?>">Anterior</a><?php endif; ?>
            <span aria-current="page">Página <?= $page ?><?= $customers ? ' de ' . $lastPage : '' ?></span>
            <?php if ($page < $lastPage): ?><a class="admin-btn secondary small" href="<?= h($pageUrl($page + 1)) ?>">Próxima</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
<?php AdminLayout::footer(); ?>
