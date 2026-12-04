<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
if (AdminAuth::hasAdmin()) { header('Location: /admin/login'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        requireCsrf($_POST);
        AdminAuth::createFirst((string) ($_POST['name'] ?? ''), (string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''), (string) ($_POST['setup_token'] ?? ''));
        flash('success', 'Administrador criado. Bem-vinda ao painel!');
        header('Location: /admin'); exit;
    } catch (Throwable $e) { $error = $e->getMessage(); }
}
AdminLayout::authPage('Criar acesso inicial', 'Configuração única');
if ($error): ?><div class="auth-error"><?= h($error) ?></div><?php endif; ?>
<p class="auth-note">Este formulário é encerrado automaticamente depois que o primeiro administrador é criado.</p>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
<label>Seu nome<input class="admin-input" name="name" required autocomplete="name" value="<?= h($_POST['name'] ?? '') ?>"></label>
<label>E-mail administrativo<input class="admin-input" type="email" name="email" required autocomplete="email" value="<?= h($_POST['email'] ?? '') ?>"></label>
<label>Senha<input class="admin-input" type="password" name="password" required minlength="12" autocomplete="new-password"><small>12+ caracteres, com maiúscula, minúscula e número.</small></label>
<label>Token de configuração<input class="admin-input" type="password" name="setup_token" required></label>
<button class="admin-btn" type="submit">Criar administrador</button></form>
<?php AdminLayout::authEnd();

