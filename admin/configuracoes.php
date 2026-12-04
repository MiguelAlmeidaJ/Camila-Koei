<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
AdminAuth::requireDev();

$socialUrl = AdminLayout::url('configuracoes');
$maintenanceUrl = AdminLayout::url('configuracoes', ['aba' => 'manutencao']);
$maintenance = ($_GET['aba'] ?? null) === 'manutencao';
$contacts = null;
$submitted = null;
$migrations = [];
$error = '';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $action = $_POST['action'] ?? null;
    $maintenance = $action === 'migrate';
    requireCsrf($_POST);
    try {
        if ($action === 'save_contacts') {
            $submitted = [];
            foreach (StoreContacts::EMPTY as $field => $default) {
                $value = $_POST[$field] ?? $default;
                if (!is_string($value) || strlen($value) > 512) {
                    throw new InvalidArgumentException('Confira os valores dos campos de contato.');
                }
                $submitted[$field] = trim($value);
            }
            if (StoreContacts::get() === null) {
                throw new RuntimeException('Aplique a migração de contatos na aba Manutenção.');
            }
            StoreContacts::save($submitted);
            flash('success', 'Contatos atualizados no site.');
        } elseif ($action === 'migrate') {
            $count = AdminMigrations::runPending();
            flash('success', match ($count) {
                0 => 'Nenhuma migração pendente.',
                1 => '1 migração aplicada.',
                default => "$count migrações aplicadas.",
            });
        } else {
            throw new InvalidArgumentException('Ação inválida.');
        }
        header('Location: ' . ($maintenance ? $maintenanceUrl : $socialUrl), true, 303);
        exit;
    } catch (PDOException $exception) {
        error_log('Configurações: ' . $exception->getMessage());
        http_response_code(500);
        $error = 'O banco de dados recusou a operação. Confira o log do servidor.';
    } catch (InvalidArgumentException | RuntimeException $exception) {
        http_response_code(422);
        $error = $exception->getMessage();
    }
} elseif ($method !== 'GET') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

try {
    if ($maintenance) {
        $migrations = AdminMigrations::status();
    } else {
        $contacts = StoreContacts::get();
    }
} catch (PDOException $exception) {
    error_log('Configurações: ' . $exception->getMessage());
    http_response_code(500);
    $error = 'Não foi possível consultar o banco de dados. Confira o log do servidor.';
}

AdminLayout::header('Configurações', 'settings');
?>
<nav class="settings-tabs" aria-label="Seções de Configurações">
    <a href="<?= h($socialUrl) ?>"<?= !$maintenance ? ' aria-current="page"' : '' ?>>Redes Sociais</a>
    <a href="<?= h($maintenanceUrl) ?>"<?= $maintenance ? ' aria-current="page"' : '' ?>>Manutenção</a>
</nav>
<?php if ($error !== ''): ?><div class="admin-alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
<?php if (!$maintenance): ?>
    <section class="admin-card settings-card" aria-labelledby="contatos">
        <div class="card-head"><h2 id="contatos">Contatos da loja</h2></div>
        <?php if ($contacts === null): ?>
            <p>Para configurar os contatos, aplique a migração <code>007_store_contacts.sql</code> em <a class="admin-link" href="<?= h($maintenanceUrl) ?>">Manutenção</a>.</p>
        <?php else: ?>
            <p>Campos em branco ficam ocultos no site. Para as redes sociais, informe o perfil ou cole o link.</p>
            <?php $values = ($submitted ?? []) + $contacts; ?>
            <form class="admin-form" action="<?= h($socialUrl) ?>" method="post">
                <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                <input type="hidden" name="action" value="save_contacts">
                <label>WhatsApp
                    <input class="admin-input" type="tel" name="whatsapp" autocomplete="tel" maxlength="40" placeholder="+55 (32) 99999-9999" value="<?= h($values['whatsapp']) ?>">
                </label>
                <label>E-mail de contato
                    <input class="admin-input" type="email" name="email" autocomplete="email" maxlength="254" value="<?= h($values['email']) ?>">
                </label>
                <label>Instagram
                    <input class="admin-input" name="instagram" maxlength="512" placeholder="@perfil" value="<?= h($values['instagram']) ?>">
                </label>
                <label>TikTok
                    <input class="admin-input" name="tiktok" maxlength="512" placeholder="@perfil" value="<?= h($values['tiktok']) ?>">
                </label>
                <div class="full"><button class="admin-btn" type="submit">Salvar contatos</button></div>
            </form>
        <?php endif; ?>
    </section>
<?php else: ?>
    <?php
    $pending = count(array_filter($migrations, static fn(array $entry): bool => $entry['state'] !== 'applied'));
    $states = [
        'applied' => ['Aplicada', 'ok'],
        'pending' => ['Pendente', 'warn'],
        'running' => ['Execução iniciada', 'warn'],
        'failed' => ['Falhou', 'off'],
    ];
    ?>
    <section class="admin-card settings-card" aria-labelledby="migracoes">
        <div class="card-head">
            <h2 id="migracoes">Migrações do banco de dados</h2>
            <?php if ($pending): ?>
                <form action="<?= h($maintenanceUrl) ?>" method="post">
                    <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                    <input type="hidden" name="action" value="migrate">
                    <button class="admin-btn" type="submit" data-confirm="Aplicar as migrações pendentes no banco de dados?">Executar pendentes (<?= $pending ?>)</button>
                </form>
            <?php endif; ?>
        </div>
        <?php if ($migrations): ?>
            <p><?= $pending ? 'As migrações são executadas em ordem numérica.' : 'Todas as migrações disponíveis estão aplicadas.' ?></p>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th scope="col">Arquivo</th><th scope="col">Status</th><th scope="col">Último registro</th></tr></thead>
                    <tbody>
                        <?php foreach ($migrations as $entry): ?>
                            <?php [$label, $style] = $states[$entry['state']]; ?>
                            <tr>
                                <td><code><?= h($entry['filename']) ?></code></td>
                                <td><span class="badge <?= h($style) ?>"><?= h($label) ?></span></td>
                                <td><?= h($entry['updated_at'] ?? '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php elseif ($error === ''): ?>
            <p>Nenhum arquivo de migração disponível.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php AdminLayout::footer(); ?>
