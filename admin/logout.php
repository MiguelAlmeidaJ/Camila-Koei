<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
requireCsrf($_POST);
if (AdminAuth::check()) { AdminAuth::audit('admin.logout'); }
AdminAuth::logout();
header('Location: /admin/login');

