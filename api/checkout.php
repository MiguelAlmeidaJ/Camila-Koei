<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        jsonResponse(['error' => 'Método não permitido.'], 405);
    }
    $data = requestJson();
    requireCsrf($data);
    jsonResponse(OrderService::create($data), 201);
} catch (InvalidArgumentException $error) {
    jsonResponse(['error' => $error->getMessage()], 422);
} catch (Throwable $error) {
    error_log('Checkout: ' . $error->getMessage());
    jsonResponse(['error' => 'Não foi possível abrir o pagamento agora. Tente novamente.'], 502);
}

