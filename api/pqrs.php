<?php
/**
 * Canal Formal de PQRS, Derecho de Retracto, Reversión de Pago y Derechos ARCO (Ley 1480 & Ley 1581)
 *
 * Endpoints:
 * - GET  /api/pqrs.php?action=list   -> Lista solicitudes (solo Admin / Caja)
 * - POST /api/pqrs.php               -> Radica una nueva solicitud PQRS / Retracto / ARCO
 * - POST /api/pqrs.php?action=resolve-> Marca radicado como respondido (solo Admin + CSRF)
 *
 * @package EcommerceBoysStore
 */

if (!class_exists('EcommerceBoys_Store_Plugin')) {
    require_once dirname(__DIR__) . '/wp-content/plugins/ecommerceboys-store/ecommerceboys-store.php';
}

ecommerceboys_send_security_headers(true, 'DENY');
header('Content-Type: application/json; charset=utf-8');

$data_file = dirname(__DIR__) . '/data/store_data.json';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    ecommerceboys_require_api_admin(['admin', 'caja'], false);
    $data = ecommerceboys_load_store_data($data_file);
    echo json_encode([
        'success' => true,
        'pqrs' => $data['pqrs_requests'] ?? []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    $action = $_GET['action'] ?? ($payload['action'] ?? 'create');

    if ($action === 'resolve') {
        ecommerceboys_require_api_admin(['admin'], true);
        $ticket_id = trim((string)($payload['id'] ?? ''));
        $response_note = substr(trim((string)($payload['response_note'] ?? 'Solicitud atendida conforme a Ley 1480/1581.')), 0, 500);
        if ($ticket_id === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Radicado requerido.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $data = ecommerceboys_load_store_data($data_file);
        $updated = false;
        foreach ($data['pqrs_requests'] as &$req) {
            if (($req['id'] ?? '') === $ticket_id) {
                $req['status'] = 'resolved';
                $req['response_note'] = $response_note;
                $req['resolved_at'] = date('c');
                $updated = true;
                break;
            }
        }
        unset($req);
        if (!$updated) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Radicado PQRS no encontrado.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        ecommerceboys_save_store_data($data_file, $data);
        echo json_encode(['success' => true, 'message' => 'Radicado actualizado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Creación pública de PQRS / Retracto / ARCO
    if (empty($payload['habeas_accepted'])) {
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'message' => 'Debes autorizar el tratamiento de tus datos (Ley 1581 de 2012) para tramitar tu solicitud.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $allowed_types = ['peticion', 'queja', 'reclamo', 'retracto', 'reversion', 'arco_habeas'];
    $type = strtolower(trim((string)($payload['type'] ?? 'peticion')));
    if (!in_array($type, $allowed_types, true)) {
        $type = 'peticion';
    }

    $name = substr(trim((string)($payload['name'] ?? '')), 0, 120);
    $phone = substr(trim((string)($payload['phone'] ?? '')), 0, 30);
    $email = substr(trim((string)($payload['email'] ?? '')), 0, 120);
    $order_id = substr(trim((string)($payload['order_id'] ?? '')), 0, 40);
    $description = substr(trim((string)($payload['description'] ?? '')), 0, 1200);

    if ($name === '' || $phone === '' || $description === '') {
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'message' => 'Nombre, teléfono de contacto y descripción de la solicitud son obligatorios.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $radicado = 'PQRS-' . date('ym') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    $record = [
        'id' => $radicado,
        'type' => $type,
        'name' => $name,
        'phone' => $phone,
        'email' => $email,
        'order_id' => $order_id,
        'description' => $description,
        'status' => 'open',
        'habeas_consent' => true,
        'created_at' => date('c'),
        'sla_due_at' => date('c', strtotime('+15 days')),
    ];

    $data = ecommerceboys_load_store_data($data_file);
    if (!isset($data['pqrs_requests']) || !is_array($data['pqrs_requests'])) {
        $data['pqrs_requests'] = [];
    }
    array_unshift($data['pqrs_requests'], $record);
    if (count($data['pqrs_requests']) > 200) {
        $data['pqrs_requests'] = array_slice($data['pqrs_requests'], 0, 200);
    }
    ecommerceboys_save_store_data($data_file, $data);

    echo json_encode([
        'success' => true,
        'radicado' => $radicado,
        'record' => $record,
        'message' => "Tu solicitud fue radicada con el código {$radicado}. Respuesta máxima dentro de los términos de ley (15 días hábiles; retracto/reversión según Ley 1480 de 2011)."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Método no permitido.'], JSON_UNESCAPED_UNICODE);
