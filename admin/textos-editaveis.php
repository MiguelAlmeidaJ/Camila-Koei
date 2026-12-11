<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
AdminAuth::requireAdmin();

$error = '';
$value = StoreSettings::ANNOUNCEMENT_DEFAULT;
$available = false;
try {
    $settings = StoreSettings::get();
    $available = $settings !== null;
    $value = $settings['announcement'] ?? $value;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        requireCsrf($_POST);
        if (!$available) {
            throw new RuntimeException('Solicite a aplicação da migração 009_store_settings.sql.');
        }
        $submitted = $_POST['announcement'] ?? null;
        if (!is_string($submitted)) {
            throw new InvalidArgumentException('Informe um texto válido.');
        }
        $value = $submitted;
        StoreSettings::save('textos', ['announcement' => $value]);
        flash('success', 'Texto atualizado no site.');
        header('Location: ' . AdminLayout::url('textos-editaveis'), true, 303);
        exit;
    } elseif ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET, POST');
        http_response_code(405);
        exit;
    }
} catch (PDOException $exception) {
    error_log('Textos editáveis: ' . $exception->getMessage());
    http_response_code(500);
    $error = 'Não foi possível acessar as configurações da loja.';
} catch (InvalidArgumentException | RuntimeException $exception) {
    http_response_code(422);
    $error = $exception->getMessage();
}
AdminLayout::header('Textos Editáveis', 'texts');
?>
<?php if ($error !== ''): ?><div class="admin-alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
<section class="admin-card settings-card">
    <div class="card-head"><h2>Barra de anúncio</h2></div>
    <p>Edite a mensagem exibida acima do cabeçalho da loja. Deixe em branco para ocultar a barra.</p>
    <?php if (!$available): ?>
        <p>É necessário aplicar a migração 009_store_settings.sql na manutenção do painel.</p>
    <?php else: ?>
        <form class="admin-form" action="<?= h(AdminLayout::url('textos-editaveis')) ?>" method="post">
            <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
            <label class="full">Mensagem
                <textarea class="admin-textarea" name="announcement" maxlength="240" rows="3"><?= h($value) ?></textarea>
                <small>Até 240 caracteres.</small>
            </label>
            <div class="full"><button class="admin-btn" type="submit">Salvar texto</button></div>
        </form>
    <?php endif; ?>
</section>
<?php AdminLayout::footer(); ?>
