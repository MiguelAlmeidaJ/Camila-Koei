<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        jsonResponse(['error' => 'Método não permitido.'], 405);
    }
    $data = requestJson();
    requireCsrf($data);
    $postalCode = preg_replace('/\D/', '', (string) ($data['postal_code'] ?? ''));
    if (strlen($postalCode) !== 8) {
        throw new InvalidArgumentException('Informe um CEP com 8 números.');
    }
    jsonResponse(MelhorEnvio::quote($postalCode));
} catch (InvalidArgumentException $error) {
    jsonResponse(['error' => $error->getMessage()], 422);
} catch (Throwable $error) {
    error_log('Melhor Envio: ' . $error->getMessage());
    jsonResponse(['error' => 'Não foi possível calcular o frete agora. Tente novamente.'], 502);
}

