<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'PUT' || $_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = requestJson();
        requireCsrf($data);
        jsonResponse(Cart::replace($data['items'] ?? []));
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        jsonResponse(Cart::details());
    }
    jsonResponse(['error' => 'Método não permitido.'], 405);
} catch (Throwable $error) {
    jsonResponse(['error' => $error->getMessage()], 422);
}

