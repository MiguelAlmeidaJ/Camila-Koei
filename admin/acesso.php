<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
AdminAuth::requireAdmin();
if (!GoogleAdminAuth::enabled()) {
    header('Location: /admin');
    exit;
}

$adminId = AdminAuth::id();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf($_POST);
    GoogleAdminAuth::unlink($adminId);
    unset($_SESSION['admin_google_flow']);
    flash('success', 'Conta Google desvinculada.');
    header('Location: /admin/acesso', true, 303);
    exit;
}

$linkedEmail = GoogleAdminAuth::linkedEmail($adminId);
AdminLayout::header('Meu acesso', 'access');
?>
<section class="admin-card access-card">
    <div class="card-head"><h2>Conta Google</h2></div>
    <?php if ($linkedEmail): ?>
        <p>Você pode entrar no painel com <strong><?= h($linkedEmail) ?></strong> ou com sua senha.</p>
        <form method="post" action="/admin/acesso">
            <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
            <button class="admin-btn secondary" type="submit">Desvincular conta Google</button>
        </form>
    <?php else: ?>
        <p>Vincule uma conta Google para usá-la no próximo login do painel.</p>
        <form method="post" action="/admin/google">
            <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
            <input type="hidden" name="action" value="link">
            <button class="google-button" type="submit"><img src="/assets/logo/google-g.png" alt="">Vincular conta Google</button>
        </form>
    <?php endif; ?>
</section>
<?php AdminLayout::footer(); ?>
