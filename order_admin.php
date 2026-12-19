<?php
declare(strict_types=1);
require __DIR__ . '/app.php';
require __DIR__ . '/order_service.php';

$configuredToken = getenv('PIZZA_HOUSE_ADMIN_TOKEN');
$providedToken = (string)($_SERVER['HTTP_X_PIZZA_HOUSE_TOKEN'] ?? '');
if (!is_string($configuredToken) || $configuredToken === '' || $providedToken === '' || !hash_equals($configuredToken, $providedToken)) {
    http_response_code(403);
    exit('Forbidden.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
$payload = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($payload)) {
    http_response_code(422);
    exit('Invalid order event.');
}
$orderId = filter_var($payload['order_id'] ?? null, FILTER_VALIDATE_INT);
$event = (string)($payload['event'] ?? '');
if (!$orderId || !in_array($event, ['complete', 'refund', 'cancel'], true)) {
    http_response_code(422);
    exit('Invalid order event.');
}

try {
    process_order_event($pdo, $orderId, $event);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true, 'order_id' => $orderId]);
} catch (AppValidationException $error) {
    http_response_code(422);
    exit(h($error->getMessage()));
} catch (Throwable $error) {
    error_log('Pizza House order update failed: ' . $error->getMessage());
    http_response_code(500);
    exit('The order status could not be updated.');
}
