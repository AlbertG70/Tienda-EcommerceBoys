<?php
/**
 * Wompi Colombia Webhook Listener
 *
 * Verifica la firma SHA-256 X-Event-Checksum y actualiza el estado de pago
 * de las transacciones y órdenes en data/store_data.json.
 *
 * @package EcommerceBoysStore
 */

if (!class_exists('EcommerceBoys_Store_Plugin')) {
    require_once dirname(__DIR__) . '/wp-content/plugins/ecommerceboys-store/ecommerceboys-store.php';
}

ecommerceboys_send_security_headers(true, 'DENY');
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Payload JSON inválido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$checksum = $_SERVER['HTTP_X_EVENT_CHECKSUM'] ?? null;
$plugin = EcommerceBoys_Store_Plugin::get_instance();
$res = $plugin->wompi->handle_webhook($payload, is_string($checksum) ? $checksum : null);

http_response_code((int)($res['http_code'] ?? 200));
echo json_encode($res, JSON_UNESCAPED_UNICODE);
