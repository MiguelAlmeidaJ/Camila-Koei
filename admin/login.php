<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
header('Cache-Control: no-store');
if (!AdminAuth::hasAdmin()) { header('Location: /admin/setup'); exit; }
if (AdminAuth::check()) { header('Location: /admin'); exit; }
$notice = takeFlash();
$error = $notice['message'] ?? '';
$next = AdminAuth::nextPath($_POST['next'] ?? $_GET['next'] ?? null);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        requireCsrf($_POST);
        if (!AdminAuth::login((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''))) {
            throw new RuntimeException('E-mail ou senha inválidos.');
        }
        header('Location: ' . $next); exit;
    } catch (Throwable $e) { $error = $e->getMessage(); }
}
AdminLayout::authPage('Entrar no painel');
if ($error): ?><div class="auth-error" role="alert"><?= h($error) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>"><input type="hidden" name="next" value="<?= h($next) ?>">
<label>E-mail<input class="admin-input" type="email" name="email" required autocomplete="username" autofocus value="<?= h($_POST['email'] ?? '') ?>"></label>
<label>Senha<input class="admin-input" type="password" name="password" required autocomplete="current-password"></label>
<button class="admin-btn" type="submit">Entrar</button></form>
<?php if (GoogleAdminAuth::enabled()): ?>
    <form method="post" action="/admin/google" class="google-form">
        <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
        <input type="hidden" name="next" value="<?= h($next) ?>">
        <input type="hidden" name="action" value="login">
        <button class="google-button" type="submit"><img src="/assets/logo/google-g.png" alt="">Entrar com Google</button>
    </form>
<?php endif; ?>
<?php AdminLayout::authEnd();

