<?php
declare(strict_types=1);

final class AdminLayout
{
    public static function url(string $screen, array $params = []): string
    {
        $path = $screen === 'inicio' ? '/admin' : '/admin/' . $screen;
        return $params ? $path . '?' . http_build_query($params) : $path;
    }

    public static function header(string $title, string $active = ''): void
    {
        $flash = takeFlash();
        $nav = [
            'dashboard' => ['inicio', 'Visão geral'],
            'products' => ['produtos', 'Produtos'],
            'categories' => ['categorias', 'Categorias'],
            'dona-ge' => ['dona-ge', 'Coleção Dona Gê'],
            'orders' => ['pedidos', 'Pedidos'],
            'customers' => ['clientes', 'Clientes'],
            'texts' => ['textos-editaveis', 'Textos Editáveis'],
        ];
        if (AdminAuth::isDev()) {
            $nav['users'] = ['usuarios', 'Usuários'];
            $nav['settings'] = ['configuracoes', 'Configurações'];
        }
        if (GoogleAdminAuth::enabled()) {
            $nav['access'] = ['acesso', 'Meu acesso'];
        }
        ?>
<!doctype html><html lang="pt-BR"><head><link rel="icon" href="/favicon.ico?v=1" type="image/x-icon" sizes="16x16 32x32 48x48"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($title) ?> · Painel Camila Koei</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?= h(self::asset('/assets/css/admin.css')) ?>"></head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar"><?php self::navigation($nav, $active); ?></aside>
    <dialog class="admin-drawer" id="admin-drawer" aria-label="Menu do painel">
        <div class="admin-drawer-inner">
            <?php self::navigation($nav, $active, true); ?>
        </div>
    </dialog>
    <main class="admin-main">
        <header class="admin-top">
            <div><p>Administração</p><h1><?= h($title) ?></h1></div>
            <button class="admin-menu" type="button" aria-controls="admin-drawer" aria-expanded="false">
                <?php self::icon('menu'); ?><span>Menu</span>
            </button>
        </header>
<?php if ($flash): ?><div class="admin-alert <?= h($flash['type']) ?>" role="status"><?= h($flash['message']) ?></div><?php endif; ?>
        <?php
    }

    public static function footer(): void
    {
        ?></main></div><script src="<?= h(self::asset('/assets/js/admin.js')) ?>" defer></script></body></html><?php
    }

    private static function asset(string $path): string
    {
        return $path . '?v=' . substr(hash_file('sha256', ROOT_PATH . $path), 0, 12);
    }

    private static function navigation(array $nav, string $active, bool $drawer = false): void
    {
        ?>
<div class="admin-sidebar-head">
    <a class="admin-brand" href="<?= h(self::url('inicio')) ?>" aria-label="Camila Koei, painel da loja">
        <span class="admin-brand-mark"><img src="/assets/logo/coelho-escuro.svg" alt=""></span>
        <span class="admin-brand-copy"><strong>Camila Koei</strong><small>Painel da loja</small></span>
    </a>
    <?php if ($drawer): ?>
        <form method="dialog">
            <button class="admin-sidebar-control" type="submit" aria-label="Fechar menu" autofocus><?php self::icon('close'); ?></button>
        </form>
    <?php else: ?>
        <button class="admin-sidebar-control" type="button" data-sidebar-toggle hidden aria-controls="admin-sidebar" aria-expanded="true" aria-label="Recolher menu" title="Recolher menu"><?php self::icon('collapse'); ?></button>
    <?php endif; ?>
</div>
<nav class="admin-navigation" aria-label="Navegação do painel">
    <?php foreach ($nav as $key => [$screen, $label]): ?>
        <a class="admin-nav-link" href="<?= h(self::url($screen)) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>>
            <?php self::icon($key); ?><span class="admin-nav-label"><?= h($label) ?></span>
        </a>
    <?php endforeach; ?>
</nav>
<div class="admin-user">
    <div class="admin-profile">
        <span class="admin-profile-icon"><?php self::icon('profile'); ?></span>
        <span class="admin-profile-name"><?= h(AdminAuth::name()) ?></span>
    </div>
    <div class="admin-sidebar-actions">
        <a class="admin-nav-link" href="/" target="_blank" rel="noopener">
            <?php self::icon('store'); ?><span class="admin-nav-label">Ver loja</span>
        </a>
        <form method="post" action="/admin/logout">
            <input type="hidden" name="csrf" value="<?= h(csrfToken()) ?>">
            <button class="admin-nav-link" type="submit"><?php self::icon('logout'); ?><span class="admin-nav-label">Sair</span></button>
        </form>
    </div>
</div>
        <?php
    }

    private static function icon(string $name): void
    {
        $path = match ($name) {
            'dashboard' => 'M3.5 3.5h7v7h-7z M13.5 3.5h7v7h-7z M3.5 13.5h7v7h-7z M13.5 13.5h7v7h-7z',
            'products' => 'M4 7.5 12 3l8 4.5v9L12 21l-8-4.5z M4 7.5l8 4.5 8-4.5 M12 12v9 M8 5.25l8 4.5',
            'categories' => 'M3 5h7l2 2h8a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1Z M8 12h8 M8 15h5',
            'dona-ge' => 'M4 8h16 M5 12h14a7 7 0 0 1-14 0Z M9 19h6 M8 3l1 2 M12 2v3 M16 3l-1 2',
            'orders' => 'M6 3.5h12a1 1 0 0 1 1 1V21l-3.5-2-3.5 2-3.5-2L5 21V4.5a1 1 0 0 1 1-1Z M9 8h6 M9 12h6',
            'customers' => 'M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2 M13 7.5a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0Z M21 21v-2a4 4 0 0 0-3-3.9 M16.5 4.2a3.5 3.5 0 0 1 0 6.7',
            'users' => 'M4 4h16v16H4z M8 16a4 4 0 0 1 8 0 M14 9a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z',
            'texts' => 'M4 4h16v16H4z M7 8h10 M7 12h10 M7 16h6',
            'settings' => 'M4 7h6m4 0h6M4 17h10m4 0h2 M10 7a2 2 0 1 0 4 0 2 2 0 0 0-4 0Z M14 17a2 2 0 1 0 4 0 2 2 0 0 0-4 0Z',
            'access' => 'M12 22s7-3.5 7-9V5l-7-3-7 3v8c0 5.5 7 9 7 9Z M9.5 12l1.7 1.7 3.4-3.4',
            'profile' => 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
            'store' => 'M13 5h6v6 M19 5l-8 8 M10 5H6a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-4',
            'logout' => 'M10 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h5 M9 12h11 M16 8l4 4-4 4',
            'collapse' => 'M3.5 5.5a1.5 1.5 0 0 1 1.5-1.5h14a1.5 1.5 0 0 1 1.5 1.5v13A1.5 1.5 0 0 1 19 20H5a1.5 1.5 0 0 1-1.5-1.5Z M9 4v16 M15.5 9l-3 3 3 3',
            'close' => 'M6 6l12 12 M18 6 6 18',
            'menu' => 'M4 6h16 M4 12h16 M4 18h16',
        };
        ?><svg class="admin-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= h($path) ?>"/></svg><?php
    }

    public static function authPage(string $title, string $eyebrow = 'Painel da loja'): void
    {
        ?><!doctype html><html lang="pt-BR"><head><link rel="icon" href="/favicon.ico?v=1" type="image/x-icon" sizes="16x16 32x32 48x48"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h($title) ?> · Camila Koei</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?= h(self::asset('/assets/css/admin.css')) ?>"></head><body class="admin-auth"><main class="auth-card"><a href="/" class="auth-logo"><img src="/assets/logo/coelho-escuro.svg" alt="Camila Koei"></a><p class="eyebrow"><?= h($eyebrow) ?></p><h1><?= h($title) ?></h1><?php
    }

    public static function authEnd(): void
    {
        ?></main></body></html><?php
    }
}

