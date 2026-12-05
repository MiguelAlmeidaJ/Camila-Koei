<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    jsonResponse(['error' => 'Método não permitido.'], 405);
}

$payload = requestJson();
$pix = ($_GET['pix'] ?? '') === '1';
// O PHP converte o ponto de data.id na query string em sublinhado.
$dataId = (string) ($_GET['data_id'] ?? '');
if ($dataId === '' || !MercadoPago::validSignature($dataId, $pix)
    || (string) ($payload['data']['id'] ?? '') !== $dataId) {
    jsonResponse(['error' => 'Assinatura inválida.'], 401);
}

if (($payload['type'] ?? '') !== 'payment') {
    jsonResponse(['received' => true]);
}
if (!ctype_digit($dataId)) {
    jsonResponse(['error' => 'Identificador de pagamento inválido.'], 400);
}

try {
    // A entrega pode ser repetida após falhas. O estado é obtido na API a cada entrega.
    OrderService::applyPayment(MercadoPago::payment($dataId, $pix));
    $db = Database::connection();
    $eventId = (string) ($payload['id'] ?? $_SERVER['HTTP_X_REQUEST_ID']);
    $insert = $db->prepare('INSERT IGNORE INTO webhook_events (provider, event_id, payload) VALUES ("mercado_pago", ?, ?)');
    $insert->execute([$eventId, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    jsonResponse(['received' => true]);
} catch (Throwable $error) {
    error_log('Mercado Pago webhook: ' . $error->getMessage());
    jsonResponse(['error' => 'Não foi possível processar o evento.'], 500);
}

