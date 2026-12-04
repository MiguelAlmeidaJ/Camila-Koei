<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
if (!GoogleAdminAuth::enabled()) {
    header('Location: /admin/login');
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST') {
    requireCsrf($_POST);
    $action = $_POST['action'] ?? null;
    if ($action === 'link') {
        AdminAuth::requireAdmin();
        $location = GoogleAdminAuth::start(AdminAuth::id(), '/admin/acesso');
    } elseif ($action === 'login' && !AdminAuth::check()) {
        $location = GoogleAdminAuth::start(null, AdminAuth::nextPath($_POST['next'] ?? null));
    } else {
        $location = '/admin';
    }
    header('Location: ' . $location, true, 303);
    exit;
}
if ($method !== 'GET') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

$loggedIn = AdminAuth::check();
$flow = GoogleAdminAuth::consume($_GET['state'] ?? null);
$target = $loggedIn ? '/admin/acesso' : '/admin/login';
$code = $_GET['code'] ?? null;
$message = 'Não foi possível concluir o acesso com Google. Tente novamente.';
if ($flow && !$loggedIn && $flow['admin_id'] === null) {
    $target .= '?' . http_build_query(['next' => $flow['next']]);
}
if ($flow && ($loggedIn ? AdminAuth::id() : null) === $flow['admin_id'] && is_string($code) && $code !== '' && strlen($code) <= 4096) {
    try {
        $identity = GoogleAdminAuth::identity($code, $flow['verifier']);
        if ($loggedIn) {
            if (GoogleAdminAuth::link(AdminAuth::id(), $identity)) {
                flash('success', 'Conta Google vinculada.');
                header('Location: /admin/acesso', true, 303);
                exit;
            }
            $message = 'Já existe um vínculo para esta conta Google ou para este acesso do painel.';
        } elseif (AdminAuth::loginWithGoogle($identity['subject'])) {
            header('Location: ' . $flow['next'], true, 303);
            exit;
        } else {
            $message = 'Entre com sua senha e vincule esta conta Google em Meu acesso para usá-la no painel.';
        }
    } catch (Throwable $error) {
        error_log('Acesso Google: ' . get_class($error) . ' (' . $error->getCode() . ')');
    }
}
flash('error', $message);
header('Location: ' . $target, true, 303);
