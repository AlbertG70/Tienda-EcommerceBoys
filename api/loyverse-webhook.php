<?php
/**
 * Loyverse POS Real-Time Webhook Listener
 * 
 * Escucha eventos directos desde la nube de Loyverse POS:
 * - inventory.updated: Ajuste en tiempo real de stock físico en mostrador.
 * - receipt.created: Venta física en caja registradora de la tienda.
 * 
 * @package EcommerceBoysStore
 */

if (!defined('ABSPATH') && !defined('ECOMMERCEBOYS_STANDALONE')) {
    define('ECOMMERCEBOYS_STANDALONE', true);
}
require_once dirname(__DIR__) . '/wp-content/plugins/ecommerceboys-store/includes/security.php';

ecommerceboys_send_security_headers(true, 'DENY');
header('Content-Type: application/json; charset=utf-8');

$data_file = dirname(__DIR__) . '/data/store_data.json';
if (!file_exists($data_file)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Base de datos no disponible']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $configured = is_string(getenv('LOYVERSE_WEBHOOK_SECRET')) && trim((string)getenv('LOYVERSE_WEBHOOK_SECRET')) !== '';
    echo json_encode([
        'status' => 'success',
        'configured' => $configured,
        'message' => 'Loyverse POS Webhook endpoint activo.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Método HTTP no permitido']);
    exit;
}

$webhook_secret = getenv('LOYVERSE_WEBHOOK_SECRET');
if (!is_string($webhook_secret) || trim($webhook_secret) === '') {
    http_response_code(503);
    echo json_encode([
        'status' => 'error',
        'message' => 'Webhook no configurado: define la variable de entorno LOYVERSE_WEBHOOK_SECRET.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw_payload = (string)file_get_contents('php://input');
$signature = trim((string)($_SERVER['HTTP_X_LOYVERSE_SIGNATURE'] ?? ''));
$secret = trim($webhook_secret);
$expected_base64 = base64_encode(hash_hmac('sha256', $raw_payload, $secret, true));
$expected_hex = hash_hmac('sha256', $raw_payload, $secret);

if ($signature === '' || (!hash_equals($expected_base64, $signature) && !hash_equals($expected_hex, strtolower($signature)))) {
    http_response_code(401);
    echo json_encode([
        'status' => 'error',
        'message' => 'Firma X-Loyverse-Signature inválida o ausente.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$event = json_decode($raw_payload, true);
if (!is_array($event) || !isset($event['items']) || !is_array($event['items'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Payload JSON de Loyverse inválido']);
    exit;
}

$store_data = ecommerceboys_load_store_data($data_file);
$updated_count = 0;

foreach ($event['items'] as $item) {
    if (!is_array($item)) {
        continue;
    }
    $sku = (string)($item['sku'] ?? '');
    $new_stock = isset($item['in_stock']) ? max(0, (int)$item['in_stock']) : null;

    if ($sku !== '' && $new_stock !== null && isset($store_data['products']) && is_array($store_data['products'])) {
        foreach ($store_data['products'] as &$prod) {
            if (($prod['sku'] ?? '') === $sku) {
                $prod['stock'] = $new_stock;
                $prod['stock_status'] = [
                    'code' => ($new_stock > 3) ? 'in_stock' : (($new_stock > 0) ? 'low_stock' : 'out_of_stock'),
                    'label' => ($new_stock > 3) ? 'Disponible' : (($new_stock > 0) ? "¡Últimas {$new_stock} unidades!" : 'Agotado'),
                    'badge_class' => ($new_stock > 3) ? 'badge-success' : (($new_stock > 0) ? 'badge-warning' : 'badge-danger'),
                    'purchasable' => ($new_stock > 0)
                ];
                $updated_count++;
            }
        }
        unset($prod);
    }
}

ecommerceboys_save_store_data($data_file, $store_data);
echo json_encode([
    'status' => 'success',
    'message' => "Webhook procesado exitosamente. {$updated_count} productos actualizados en tiempo real.",
    'timestamp' => date('c')
], JSON_UNESCAPED_UNICODE);
