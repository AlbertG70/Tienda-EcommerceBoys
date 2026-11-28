<?php
/**
 * Google Analytics 4 (GA4) Telemetry & Configuration Endpoint
 *
 * Endpoints:
 * - GET  /api/analytics.php?action=report      -> Reporte completo GA4 en vivo
 * - GET  /api/analytics.php?action=config      -> Configuración pública GA4
 * - GET  /api/analytics.php?action=export_csv  -> Exportación CSV de eventos GA4
 * - POST /api/analytics.php                    -> Registra evento(s) GA4, guarda config o dispara diagnóstico
 *
 * @package EcommerceBoysStore
 */

if (!class_exists('EcommerceBoys_Store_Plugin')) {
    require_once dirname(__DIR__) . '/wp-content/plugins/ecommerceboys-store/ecommerceboys-store.php';
}

ecommerceboys_send_security_headers(true, 'DENY');

$plugin = EcommerceBoys_Store_Plugin::get_instance();
$ga4 = $plugin->ga4;

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $action = $_GET['action'] ?? 'report';

    if ($action === 'config') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'success',
            'config' => $ga4->get_public_config()
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'export_csv') {
        ecommerceboys_require_api_admin(['admin'], false);
        $filename = 'ga4_ecommerceboys_' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $ga4->export_csv();
        exit;
    }

    header('Content-Type: application/json; charset=utf-8');

    if ($action === 'report') {
        ecommerceboys_require_api_admin(['admin', 'caja'], false);
        echo json_encode([
            'status' => 'success',
            'report' => $ga4->get_dashboard_report()
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Acción GET no soportada']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    $action = $_GET['action'] ?? ($payload['action'] ?? '');
    if ($action === '' && isset($payload['events']) && is_array($payload['events'])) {
        $action = 'batch';
    } elseif ($action === '' && !empty($payload['event_name'])) {
        $action = 'track';
    }

    switch ($action) {
        case 'track':
            $res = $ga4->record_event($payload, true);
            if (empty($res['success']) && ($res['status'] ?? '') !== 'disabled') {
                http_response_code(400);
            }
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;

        case 'batch':
            $res = $ga4->record_batch($payload['events'] ?? []);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;

        case 'save_config':
            ecommerceboys_require_api_admin(['admin'], true);
            $cfg_input = isset($payload['config']) && is_array($payload['config']) ? $payload['config'] : $payload;
            $res = $ga4->save_config($cfg_input);
            if (empty($res['success'])) {
                http_response_code(400);
            }
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;

        case 'test_event':
            ecommerceboys_require_api_admin(['admin', 'caja'], true);
            $res = $ga4->send_test_diagnostic_event();
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;

        case 'reset_telemetry':
            ecommerceboys_require_api_admin(['admin'], true);
            $res = $ga4->reset_telemetry();
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            exit;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Acción POST no válida o evento faltante.'], JSON_UNESCAPED_UNICODE);
            exit;
    }
}

http_response_code(405);
echo json_encode(['status' => 'error', 'message' => 'Método HTTP no permitido']);
