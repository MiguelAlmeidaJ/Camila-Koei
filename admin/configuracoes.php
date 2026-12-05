<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
AdminAuth::requireDev();

$tabs = ['loja' => 'Infos Loja', 'seo' => 'SEO', 'redes-sociais' => 'Redes Sociais', 'manutencao' => 'Manutenção'];
$tab = is_string($_GET['aba'] ?? null) && isset($tabs[$_GET['aba']]) ? $_GET['aba'] : 'loja';
$tabUrl = static fn(string $key): string => AdminLayout::url('configuracoes', $key === 'loja' ? [] : ['aba' => $key]);
$socialUrl = $tabUrl('redes-sociais');
$maintenanceUrl = AdminLayout::url('configuracoes', ['aba' => 'manutencao']);
$contacts = null;
$settings = null;
$submitted = null;
$migrations = [];
$error = '';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $action = $_POST['action'] ?? null;
    requireCsrf($_POST);
    try {
        if ($action === 'save_store' || $action === 'save_seo') {
            $tab = $action === 'save_store' ? 'loja' : 'seo';
            $submitted = array_intersect_key($_POST, StoreSettings::FIELDS[$tab]);
            if (StoreSettings::get() === null) {
                throw new RuntimeException('Aplique a migração de configurações na aba Manutenção.');
            }
            StoreSettings::save($tab, $submitted);
            flash('success', $tab === 'loja' ? 'Informações da loja atualizadas.' : 'Configurações de SEO atualizadas.');
        } elseif ($action === 'save_contacts') {
            $tab = 'redes-sociais';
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
            $tab = 'manutencao';
            $count = AdminMigrations::runPending();
            flash('success', match ($count) {
                0 => 'Nenhuma migração pendente.',
                1 => '1 migração aplicada.',
                default => "$count migrações aplicadas.",
            });
        } else {
            throw new InvalidArgumentException('Ação inválida.');
        }
        header('Location: ' . $tabUrl($tab), true, 303);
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
    if ($tab === 'manutencao') {
        $migrations = AdminMigrations::status();
    } elseif ($tab === 'redes-sociais') {
        $contacts = StoreContacts::get();
    } else {
        $settings = StoreSettings::get();
    }
} catch (PDOException $exception) {
    error_log('Configurações: ' . $exception->getMessage());
    http_response_code(500);
    $error = 'Não foi possível consultar o banco de dados. Confira o log do servidor.';
}

AdminLayout::header('Configurações', 'settings');
?>
<nav class="settings-tabs" aria-label="Seções de Configurações">
    <?php foreach ($tabs as $key => $label): ?>
        <a href="<?= h($tabUrl($key)) ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
</nav>
<?php if ($error !== ''): ?><div class="admin-alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
<?php if (isset(StoreSettings::FIELDS[$tab])): ?>
    <section class="admin-card settings-card" aria-labelledby="dados-configuracao">
        <div class="card-head"><h2 id="dados-configuracao"><?= $tab === 'loja' ? 'Informações da loja' : 'Busca e compartilhamento' ?></h2></div>
        <?php if ($settings === null): ?>
            <p>Para liberar estes campos, aplique <code>009_store_settings.sql</code> em <a class="admin-link" href="<?= h($maintenanceUrl) ?>">Manutenção</a>.</p>
        <?php else: ?>
            <p><?= $tab === 'loja'
                ? 'Os dados preenchidos serão públicos. O CNPJ aparece no rodapé e o endereço na página de Contato.'
                : 'O nome identifica a loja. O título e a descrição complementam a página inicial e a imagem é usada em compartilhamentos.' ?></p>
            <form class="admin-form" action="<?= h($tabUrl($tab)) ?>" method="post">
                <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                <input type="hidden" name="action" value="<?= $tab === 'loja' ? 'save_store' : 'save_seo' ?>">
                <?php foreach (StoreSettings::FIELDS[$tab] as $key => [$label, $limit]): ?>
                    <?php
                    $value = $submitted[$key] ?? $settings[$key] ?? '';
                    $value = is_string($value) ? $value : '';
                    $wide = in_array($key, ['site_description', 'share_image'], true);
                    ?>
                    <label<?= $wide ? ' class="full"' : '' ?>><?= h($label) ?>
                        <?php if ($key === 'site_description'): ?>
                            <textarea class="admin-textarea" name="<?= h($key) ?>" maxlength="<?= $limit ?>" rows="3"><?= h($value) ?></textarea>
                            <small>Resuma o que a loja vende e o que a diferencia.</small>
                        <?php else: ?>
                            <input class="admin-input" name="<?= h($key) ?>" maxlength="<?= $limit ?>" value="<?= h($value) ?>"<?= $key === 'postal_code' ? ' inputmode="numeric" placeholder="00000-000"' : '' ?>>
                            <?php if ($key === 'share_image'): ?><small>Use uma URL HTTPS ou um caminho de imagem em /assets/.</small><?php endif; ?>
                            <?php if ($key === 'home_title'): ?><small>Em branco, usa o nome do site.</small><?php endif; ?>
                        <?php endif; ?>
                    </label>
                <?php endforeach; ?>
                <div class="full"><button class="admin-btn" type="submit"><?= $tab === 'loja' ? 'Salvar informações' : 'Salvar SEO' ?></button></div>
            </form>
        <?php endif; ?>
    </section>
<?php elseif ($tab === 'redes-sociais'): ?>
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
