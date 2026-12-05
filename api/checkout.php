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
    $reference = strtoupper(bin2hex(random_bytes(4)));
    $reason = match (true) {
        $error instanceof PDOException => 'banco SQLSTATE=' . $error->getCode() . ' codigo=' . (int) ($error->errorInfo[1] ?? 0),
        $error instanceof ExternalApiException => 'servico_externo HTTP=' . $error->getCode() . ' curl=' . $error->curlCode
            . ' causas=' . implode(',', array_slice($error->causeCodes, 0, 5)),
        $error->getCode() === MercadoPago::MISSING_TOKEN => 'access_token_ausente',
        $error->getCode() === MercadoPago::INVALID_APP_URL => 'app_url_sem_https',
        $error->getCode() === MercadoPago::MISSING_WEBHOOK_SECRET => 'segredo_webhook_ausente',
        $error instanceof Error && !function_exists('curl_init') => 'php_curl_ausente',
        default => get_class($error) . ' codigo=' . $error->getCode(),
    };
    error_log("Checkout $reference fluxo=checkout_pro $reason");
    jsonResponse(['error' => "Não foi possível abrir o pagamento. Código de atendimento: $reference."], 502);
}

