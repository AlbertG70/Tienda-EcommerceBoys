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

header('Content-Type: application/json; charset=utf-8');

$data_file = dirname(__DIR__) . '/data/store_data.json';
if (!file_exists($data_file)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Base de datos no disponible']);
    exit;
}

$raw_payload = file_get_contents('php://input');
$event = json_decode($raw_payload, true);

// Registro de auditoría
$log_entry = [
    'timestamp' => date('c'),
    'event_type' => $event['event_type'] ?? 'inventory.updated',
    'remote_ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
];

$store_data = json_decode(file_get_contents($data_file), true);

if ($event && isset($event['items'])) {
    $updated_count = 0;
    foreach ($event['items'] as $item) {
        $sku = $item['sku'] ?? '';
        $new_stock = isset($item['in_stock']) ? (int)$item['in_stock'] : null;

        if ($sku && $new_stock !== null) {
            foreach ($store_data['products'] as &$prod) {
                if ($prod['sku'] === $sku) {
                    $prod['stock'] = $new_stock;
                    // Actualizar semáforo
                    $prod['stock_status'] = [
                        'code' => ($new_stock > 3) ? 'in_stock' : (($new_stock > 0) ? 'low_stock' : 'out_of_stock'),
                        'label' => ($new_stock > 3) ? 'Disponible' : (($new_stock > 0) ? "¡Últimas {$new_stock} unidades!" : 'Agotado'),
                        'badge_class' => ($new_stock > 3) ? 'badge-success' : (($new_stock > 0) ? 'badge-warning' : 'badge-danger'),
                        'purchasable' => ($new_stock > 0)
                    ];
                    $updated_count++;
                }
            }
        }
    }
    file_put_contents($data_file, json_encode($store_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    echo json_encode([
        'status' => 'success',
        'message' => "Webhook procesado exitosamente. {$updated_count} productos actualizados en tiempo real.",
        'audit' => $log_entry
    ]);
    exit;
}

// Respuesta de prueba / handshake
echo json_encode([
    'status' => 'success',
    'message' => 'Loyverse POS Webhook endpoint activo y listo para recibir eventos.',
    'audit' => $log_entry
]);
