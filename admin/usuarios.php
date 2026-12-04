<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
AdminAuth::requireDev();

$url = AdminLayout::url('usuarios');
$id = 0;
$error = '';
$showForm = isset($_GET['novo']);
$user = ['name' => '', 'email' => '', 'role' => 'admin', 'active' => true];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    requireCsrf($_POST);
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $action = $_POST['action'] ?? null;
    try {
        if ($id === false) {
            throw new InvalidArgumentException('Usuário inválido.');
        }
        if ($action === 'delete') {
            AdminUsers::delete($id);
            flash('success', 'Usuário excluído.');
        } elseif ($action === 'save') {
            $showForm = true;
            $user = [
                'name' => is_string($_POST['name'] ?? null) ? $_POST['name'] : '',
                'email' => is_string($_POST['email'] ?? null) ? $_POST['email'] : '',
                'role' => is_string($_POST['role'] ?? null) ? $_POST['role'] : '',
                'active' => ($_POST['active'] ?? null) === '1',
            ];
            if (!in_array($_POST['active'] ?? null, ['0', '1'], true) || !is_string($_POST['password'] ?? null)) {
                throw new InvalidArgumentException('Confira o status e a senha.');
            }
            AdminUsers::save($id, $user['name'], $user['email'], $user['role'], $user['active'], $_POST['password']);
            flash('success', $id ? 'Usuário atualizado.' : 'Usuário cadastrado.');
        } else {
            throw new InvalidArgumentException('Ação inválida.');
        }
        header('Location: ' . $url, true, 303);
        exit;
    } catch (InvalidArgumentException $exception) {
        http_response_code(422);
        $error = $exception->getMessage();
    }
} elseif ($method === 'GET' && isset($_GET['editar'])) {
    $id = filter_var($_GET['editar'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $entry = $id === false ? [] : AdminUsers::find($id);
    if (!$entry) {
        http_response_code(404);
        $error = 'Usuário do painel não encontrado.';
        $showForm = false;
    } else {
        $user = $entry;
        $showForm = true;
    }
} elseif ($method !== 'GET') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

$ownAccount = $id === AdminAuth::id();
$users = AdminUsers::all();
AdminLayout::header('Usuários', 'users');
?>
<?php if ($error !== ''): ?><div class="admin-alert error" role="alert"><?= h($error) ?></div><?php endif; ?>
<?php if ($showForm): ?>
    <section class="admin-card" id="usuario">
        <div class="card-head"><h2><?= $id ? 'Editar usuário' : 'Novo usuário' ?></h2></div>
        <form method="post" action="<?= h($url) ?>" class="admin-form user-form">
            <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= (int) $id ?>">
            <input type="hidden" name="action" value="save">
            <label>Nome
                <input class="admin-input" name="name" maxlength="160" autocomplete="name" value="<?= h($user['name']) ?>" required>
            </label>
            <label>E-mail
                <input class="admin-input" type="email" name="email" maxlength="190" autocomplete="email" value="<?= h($user['email']) ?>" required>
            </label>
            <label>Perfil
                <select class="admin-select" name="role">
                    <?php foreach (AdminUsers::ROLES as $role => $label): ?>
                        <?php if ($ownAccount && $role !== 'dev') continue; ?>
                        <option value="<?= h($role) ?>"<?= $user['role'] === $role ? ' selected' : '' ?>><?= h($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Status
                <select class="admin-select" name="active">
                    <option value="1"<?= $user['active'] ? ' selected' : '' ?>>Ativo</option>
                    <?php if (!$ownAccount): ?><option value="0"<?= !$user['active'] ? ' selected' : '' ?>>Inativo</option><?php endif; ?>
                </select>
            </label>
            <label class="full"><?= $id ? 'Nova senha' : 'Senha' ?>
                <input class="admin-input" type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" aria-describedby="senha-dica"<?= $id ? '' : ' required' ?>>
                <small id="senha-dica"><?= $id ? 'Deixe em branco para manter a senha atual. ' : '' ?>Use pelo menos 12 caracteres, com maiúscula, minúscula e número.</small>
            </label>
            <div class="actions user-actions full">
                <button class="admin-btn" type="submit"><?= $id ? 'Salvar alterações' : 'Criar usuário' ?></button>
                <a class="admin-btn secondary" href="<?= h($url) ?>">Cancelar</a>
            </div>
        </form>
    </section>
<?php endif; ?>
<section class="admin-card">
    <div class="card-head">
        <h2>Acessos ao painel</h2>
        <a class="admin-btn" href="<?= h(AdminLayout::url('usuarios', ['novo' => 1]) . '#usuario') ?>">Novo usuário</a>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th scope="col">Usuário</th><th scope="col">Perfil</th><th scope="col">Status</th><th scope="col">Ações</th></tr></thead>
            <tbody>
                <?php foreach ($users as $entry): ?>
                    <tr>
                        <td class="user-identity">
                            <strong><?= h($entry['name']) ?></strong>
                            <?php if ((int) $entry['id'] === AdminAuth::id()): ?><span class="badge">Você</span><?php endif; ?>
                            <small><?= h($entry['email']) ?></small>
                        </td>
                        <td><span class="badge<?= $entry['role'] === 'dev' ? ' warn' : '' ?>"><?= h(AdminUsers::ROLES[$entry['role']]) ?></span></td>
                        <td><span class="badge <?= $entry['active'] ? 'ok' : 'off' ?>"><?= $entry['active'] ? 'Ativo' : 'Inativo' ?></span></td>
                        <td><div class="actions user-actions">
                            <a class="admin-btn secondary small" href="<?= h(AdminLayout::url('usuarios', ['editar' => $entry['id']]) . '#usuario') ?>" aria-label="Editar <?= h($entry['name']) ?>">Editar</a>
                            <?php if ((int) $entry['id'] !== AdminAuth::id()): ?>
                                <form method="post" action="<?= h($url) ?>">
                                    <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $entry['id'] ?>">
                                    <button class="admin-btn secondary small" type="submit" aria-label="Excluir <?= h($entry['name']) ?>" data-confirm="Excluir o acesso de <?= h($entry['name']) ?>?">Excluir</button>
                                </form>
                            <?php endif; ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php AdminLayout::footer(); ?>
