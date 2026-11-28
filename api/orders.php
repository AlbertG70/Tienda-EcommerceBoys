<?php
/**
 * Public Orders, Coupon Validation, Loyalty Points & Wompi Sandbox Endpoint
 *
 * Endpoints:
 * - GET  /api/orders.php?action=points&phone=...     -> Consulta real de puntos WhatsApp
 * - GET  /api/orders.php?action=wompi_config         -> Configuración pública Wompi
 * - POST /api/orders.php (action=validate_coupon)    -> Valida cupón en servidor
 * - POST /api/orders.php (action=create_order)       -> Crea pedido validado en servidor
 * - POST /api/orders.php (action=wompi_simulate)     -> Simula pago Wompi Sandbox en página
 *
 * @package EcommerceBoysStore
 */

if (!class_exists('EcommerceBoys_Store_Plugin')) {
    require_once dirname(__DIR__) . '/wp-content/plugins/ecommerceboys-store/ecommerceboys-store.php';
}

ecommerceboys_send_security_headers(true, 'DENY');
header('Content-Type: application/json; charset=utf-8');

$plugin = EcommerceBoys_Store_Plugin::get_instance();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $action = $_GET['action'] ?? '';
    if ($action === 'points') {
        $phone = trim((string)($_GET['phone'] ?? ''));
        if ($phone === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Ingresa un número de WhatsApp válido.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $res = $plugin->coupons->get_customer_points($phone);
        echo json_encode(array_merge(['success' => true], $res), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'wompi_config') {
        echo json_encode([
            'success' => true,
            'config' => $plugin->wompi->get_public_config()
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Acción GET no soportada.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    $action = $_GET['action'] ?? ($payload['action'] ?? 'create_order');

    switch ($action) {
        case 'validate_coupon':
            $code = (string)($payload['coupon_code'] ?? '');
            $subtotal = (int)($payload['subtotal'] ?? 0);
            $phone = $payload['customer_phone'] ?? null;
            $res = $plugin->coupons->apply_coupon($code, $subtotal, $phone);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;

        case 'create_order':
            $res = $plugin->whatsapp->validate_and_register_public_order($payload);
            if (empty($res['success'])) {
                http_response_code((int)($res['http_code'] ?? 422));
            }
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;

        case 'wompi_simulate':
            $reference = trim((string)($payload['reference'] ?? ''));
            $method_type = trim((string)($payload['payment_method_type'] ?? 'CARD'));
            $outcome = trim((string)($payload['outcome'] ?? 'APPROVED'));
            $label = trim((string)($payload['label'] ?? ''));
            if ($reference === '') {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Referencia Wompi requerida.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $res = $plugin->wompi->simulate_sandbox_payment($reference, $method_type, $outcome, ['label' => $label]);
            if (empty($res['success'])) {
                http_response_code(400);
            } else {
                // Regenerar URL de WhatsApp actualizada con el estado pagado
                $data = ecommerceboys_load_store_data(dirname(__DIR__) . '/data/store_data.json');
                foreach (($data['sample_orders'] ?? []) as $ord) {
                    if (($ord['id'] ?? '') === ($res['order_id'] ?? '')) {
                        $wa = $plugin->whatsapp->create_whatsapp_checkout_url($ord);
                        $res['whatsapp_url'] = $wa['whatsapp_url'];
                        $res['order'] = $ord;
                        break;
                    }
                }
            }
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Acción POST no soportada.'], JSON_UNESCAPED_UNICODE);
            exit;
    }
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Método HTTP no permitido.'], JSON_UNESCAPED_UNICODE);
