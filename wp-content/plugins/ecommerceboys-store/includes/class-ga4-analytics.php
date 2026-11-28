<?php
/**
 * Google Analytics 4 (GA4) Enhanced Ecommerce, Consent Mode v2 & Measurement Protocol Module
 *
 * Implementa:
 * - [HU20] Seguimiento GA4 Enhanced Ecommerce (cliente + servidor)
 * - Configuración dinámica de Measurement ID (G-XXXXXXXXXX), GTM y API Secret
 * - Google Consent Mode v2 alineado con Ley 1581 de 2012 (Habeas Data)
 * - Telemetría local persistente para análisis de embudo, productos, búsquedas y UTM
 * - Despacho Server-Side vía GA4 Measurement Protocol (/mp/collect y /debug/mp/collect)
 *
 * @package EcommerceBoysStore
 */

if (!defined('ABSPATH') && !defined('ECOMMERCEBOYS_STANDALONE')) {
    exit;
}

class EcommerceBoys_GA4_Analytics {

    private $data_file;
    private $events_file;
    private $max_recent_events = 150;
    private $max_tracked_sessions = 500;

    public function __construct($data_file = null, $events_file = null) {
        $root_dir = dirname(__DIR__, 4);
        $this->data_file = $data_file ?: ($root_dir . '/data/store_data.json');
        $this->events_file = $events_file ?: ($root_dir . '/data/analytics_events.json');
    }

    /**
     * Valores por defecto para la configuración de GA4.
     */
    public function get_default_config() {
        return [
            'enabled' => true,
            'measurement_id' => 'G-ECOMMERCEBOYS2026',
            'gtm_id' => '',
            'google_ads_id' => '',
            'google_ads_conversion_label' => '',
            'api_secret' => '',
            'debug_mode' => false,
            'consent_mode_enabled' => true,
            'server_side_mp_enabled' => true,
            'anonymize_ip' => true,
            'track_internal_traffic' => false,
            'currency' => 'COP',
            'funnel_view_mode' => 'hybrid'
        ];
    }

    /**
     * Retorna la configuración completa (incluyendo api_secret para uso server-side).
     */
    public function get_config() {
        $defaults = $this->get_default_config();
        $store_data = $this->read_json_file($this->data_file);
        $saved = $store_data['ga4_config'] ?? [];
        if (!is_array($saved)) {
            $saved = [];
        }
        $cfg = array_merge($defaults, $saved);

        // Overrides opcionales vía variables de entorno (Railway)
        $env_mid = getenv('GA4_MEASUREMENT_ID');
        if (is_string($env_mid) && trim($env_mid) !== '' && $this->is_valid_measurement_id($env_mid)) {
            $cfg['measurement_id'] = strtoupper(trim($env_mid));
        }
        $env_gtm = getenv('GA4_GTM_ID');
        if (is_string($env_gtm) && trim($env_gtm) !== '' && $this->is_valid_gtm_id($env_gtm)) {
            $cfg['gtm_id'] = strtoupper(trim($env_gtm));
        }
        $env_secret = getenv('GA4_API_SECRET');
        if (is_string($env_secret) && trim($env_secret) !== '') {
            $cfg['api_secret'] = trim($env_secret);
        }
        $env_ads = getenv('GOOGLE_ADS_ID');
        if (is_string($env_ads) && trim($env_ads) !== '' && $this->is_valid_google_ads_id($env_ads)) {
            $cfg['google_ads_id'] = strtoupper(trim($env_ads));
        }
        $env_ads_label = getenv('GOOGLE_ADS_CONVERSION_LABEL');
        if (is_string($env_ads_label) && trim($env_ads_label) !== '') {
            $cfg['google_ads_conversion_label'] = trim($env_ads_label);
        }

        return $cfg;
    }

    /**
     * Retorna la configuración pública segura para el navegador (sin api_secret).
     */
    public function get_public_config() {
        $cfg = $this->get_config();
        return [
            'enabled' => !empty($cfg['enabled']),
            'measurement_id' => (string)$cfg['measurement_id'],
            'gtm_id' => (string)$cfg['gtm_id'],
            'google_ads_id' => (string)($cfg['google_ads_id'] ?? ''),
            'google_ads_conversion_label' => (string)($cfg['google_ads_conversion_label'] ?? ''),
            'debug_mode' => !empty($cfg['debug_mode']),
            'consent_mode_enabled' => !empty($cfg['consent_mode_enabled']),
            'server_side_mp_enabled' => !empty($cfg['server_side_mp_enabled']),
            'anonymize_ip' => !empty($cfg['anonymize_ip']),
            'currency' => (string)($cfg['currency'] ?: 'COP'),
            'funnel_view_mode' => (string)($cfg['funnel_view_mode'] ?: 'hybrid'),
            'has_api_secret' => !empty($cfg['api_secret']),
            'is_demo_id' => $this->is_demo_measurement_id($cfg['measurement_id']),
            'endpoint' => '/api/analytics.php'
        ];
    }

    public function is_valid_measurement_id($id) {
        return preg_match('/^G-[A-Z0-9]{6,20}$/i', trim((string)$id)) === 1;
    }

    public function is_valid_gtm_id($id) {
        $clean = trim((string)$id);
        return $clean === '' || preg_match('/^GTM-[A-Z0-9]{5,12}$/i', $clean) === 1;
    }

    public function is_valid_google_ads_id($id) {
        $clean = trim((string)$id);
        return $clean === '' || preg_match('/^AW-[0-9]{6,15}$/i', $clean) === 1;
    }

    public function is_demo_measurement_id($id) {
        $upper = strtoupper(trim((string)$id));
        return $upper === '' || in_array($upper, ['G-ECOMMERCEBOYS2026', 'G-XXXXXXXXXX', 'G-DEMO123456'], true);
    }

    /**
     * Valida y persiste la configuración GA4 en store_data.json.
     */
    public function save_config($input) {
        if (!is_array($input)) {
            return ['success' => false, 'message' => 'Datos de configuración inválidos.'];
        }

        $current = $this->get_config();
        $enabled = !empty($input['enabled']);
        $measurement_id = strtoupper(trim((string)($input['measurement_id'] ?? $current['measurement_id'])));
        $gtm_id = strtoupper(trim((string)($input['gtm_id'] ?? $current['gtm_id'])));
        $google_ads_id = strtoupper(trim((string)($input['google_ads_id'] ?? ($current['google_ads_id'] ?? ''))));
        $google_ads_label = trim((string)($input['google_ads_conversion_label'] ?? ($current['google_ads_conversion_label'] ?? '')));

        if ($enabled && !$this->is_valid_measurement_id($measurement_id)) {
            return [
                'success' => false,
                'message' => 'El ID de medición debe tener formato GA4 válido (ej: G-XXXXXXXXXX).'
            ];
        }

        if (!$this->is_valid_gtm_id($gtm_id)) {
            return [
                'success' => false,
                'message' => 'El ID de Google Tag Manager debe tener formato GTM-XXXXXXX o quedar vacío.'
            ];
        }

        if (!$this->is_valid_google_ads_id($google_ads_id)) {
            return [
                'success' => false,
                'message' => 'El ID de Google Ads (SEM) debe tener formato AW-XXXXXXXXXX o quedar vacío.'
            ];
        }

        $api_secret = $current['api_secret'];
        if (!empty($input['clear_api_secret'])) {
            $api_secret = '';
        } elseif (isset($input['api_secret']) && trim((string)$input['api_secret']) !== '') {
            $api_secret = trim((string)$input['api_secret']);
        }

        $allowed_modes = ['live', 'baseline', 'hybrid'];
        $funnel_mode = (string)($input['funnel_view_mode'] ?? $current['funnel_view_mode']);
        if (!in_array($funnel_mode, $allowed_modes, true)) {
            $funnel_mode = 'hybrid';
        }

        $new_config = [
            'enabled' => $enabled,
            'measurement_id' => $measurement_id,
            'gtm_id' => $gtm_id,
            'google_ads_id' => $google_ads_id,
            'google_ads_conversion_label' => $google_ads_label,
            'api_secret' => $api_secret,
            'debug_mode' => !empty($input['debug_mode']),
            'consent_mode_enabled' => !empty($input['consent_mode_enabled']),
            'server_side_mp_enabled' => !empty($input['server_side_mp_enabled']),
            'anonymize_ip' => isset($input['anonymize_ip']) ? !empty($input['anonymize_ip']) : true,
            'track_internal_traffic' => !empty($input['track_internal_traffic']),
            'currency' => 'COP',
            'funnel_view_mode' => $funnel_mode
        ];

        $store_data = $this->read_json_file($this->data_file);
        if (empty($store_data)) {
            return ['success' => false, 'message' => 'No se pudo leer la base de datos de la tienda.'];
        }

        $store_data['ga4_config'] = $new_config;
        if (!$this->write_json_file($this->data_file, $store_data)) {
            return ['success' => false, 'message' => 'Error al guardar la configuración en disco.'];
        }

        return [
            'success' => true,
            'message' => 'Configuración de Google Analytics 4 guardada correctamente.',
            'config' => $this->get_public_config()
        ];
    }

    /**
     * Renderiza el snippet oficial de GA4 (+ GTM opcional) para el <head> con recolección siempre activa.
     */
    public function render_head_snippet($context = 'store') {
        $cfg = $this->get_config();
        $pub = $this->get_public_config();
        $pub_json = json_encode($pub, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $html = "  <!-- [HU20] Google Analytics 4 (GA4) Config & Enhanced Ecommerce -->\n";

        if (!empty($cfg['enabled']) && $this->is_valid_measurement_id($cfg['measurement_id'])) {
            $mid_escaped = htmlspecialchars($cfg['measurement_id'], ENT_QUOTES, 'UTF-8');
            $mid_js = json_encode($cfg['measurement_id']);
            $debug_js = !empty($cfg['debug_mode']) ? 'true' : 'false';
            $anon_js = !empty($cfg['anonymize_ip']) ? 'true' : 'false';
            $traffic_type = ($context !== 'store') ? 'internal' : 'customer';

            $html .= "  <script async src=\"https://www.googletagmanager.com/gtag/js?id={$mid_escaped}\"></script>\n";
            $html .= "  <script>\n";
            $html .= "    window.ECOMMERCEBOYS_GA4_CONFIG = {$pub_json};\n";
            $html .= "    window.dataLayer = window.dataLayer || [];\n";
            $html .= "    function gtag(){dataLayer.push(arguments);}\n";
            if (!empty($cfg['consent_mode_enabled']) && $context === 'store') {
                $html .= "    gtag('consent', 'default', {\n";
                $html .= "      'analytics_storage': 'denied',\n";
                $html .= "      'ad_storage': 'denied',\n";
                $html .= "      'ad_user_data': 'denied',\n";
                $html .= "      'ad_personalization': 'denied',\n";
                $html .= "      'wait_for_update': 500\n";
                $html .= "    });\n";
            }
            $html .= "    gtag('js', new Date());\n";
            $html .= "    gtag('config', {$mid_js}, {\n";
            $html .= "      'currency': 'COP',\n";
            $html .= "      'country': 'CO',\n";
            $html .= "      'anonymize_ip': {$anon_js},\n";
            $html .= "      'debug_mode': {$debug_js},\n";
            $html .= "      'traffic_type': '{$traffic_type}'\n";
            $html .= "    });\n";
            if (!empty($cfg['google_ads_id']) && $this->is_valid_google_ads_id($cfg['google_ads_id'])) {
                $ads_js = json_encode($cfg['google_ads_id']);
                $html .= "    gtag('config', {$ads_js});\n";
            }
            $html .= "  </script>\n";

            if (!empty($cfg['gtm_id']) && $this->is_valid_gtm_id($cfg['gtm_id'])) {
                $gtm_js = json_encode($cfg['gtm_id']);
                $html .= "  <!-- Google Tag Manager -->\n";
                $html .= "  <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':\n";
                $html .= "  new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],\n";
                $html .= "  j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=\n";
                $html .= "  'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);\n";
                $html .= "  })(window,document,'script','dataLayer',{$gtm_js});</script>\n";
            }
        } else {
            $html .= "  <script>\n";
            $html .= "    window.ECOMMERCEBOYS_GA4_CONFIG = {$pub_json};\n";
            $html .= "    window.dataLayer = window.dataLayer || [];\n";
            $html .= "    function gtag(){dataLayer.push(arguments);}\n";
            $html .= "  </script>\n";
        }

        return $html;
    }

    /**
     * Registra un evento GA4 en la telemetría local y opcionalmente lo despacha por Measurement Protocol.
     */
    public function record_event($payload, $dispatch_mp = true) {
        $cfg = $this->get_config();
        if (empty($cfg['enabled'])) {
            return ['success' => false, 'status' => 'disabled', 'message' => 'GA4 está deshabilitado.'];
        }

        if (!is_array($payload)) {
            return ['success' => false, 'status' => 'invalid_payload', 'message' => 'Payload inválido.'];
        }

        $event_name = $this->sanitize_event_name($payload['event_name'] ?? '');
        if ($event_name === '') {
            return ['success' => false, 'status' => 'invalid_event', 'message' => 'Nombre de evento GA4 inválido.'];
        }

        $params = isset($payload['params']) && is_array($payload['params']) ? $payload['params'] : [];
        $client_id = $this->sanitize_id($payload['client_id'] ?? '', 'web.' . time() . '.' . mt_rand(1000, 9999));
        $session_id = $this->sanitize_id($payload['session_id'] ?? '', (string)time());
        $utm = isset($payload['utm']) && is_array($payload['utm']) ? $this->sanitize_utm($payload['utm']) : $this->empty_utm();
        $page_path = substr((string)($payload['page_path'] ?? '/'), 0, 200);
        $device_type = $this->detect_device_type($payload['device_type'] ?? null);
        $timestamp = date('c');
        $day_key = date('Y-m-d');

        // Despacho Server-Side vía Measurement Protocol (si aplica)
        $mp_result = ['status' => 'skipped_client_event'];
        if ($dispatch_mp && !empty($cfg['server_side_mp_enabled'])) {
            $mp_result = $this->send_measurement_protocol_event($event_name, $params, $client_id, $session_id, false);
        }

        // Guardar y agregar en data/analytics_events.json
        $store = $this->read_events_store();
        $store['updated_at'] = $timestamp;
        $store['totals']['total_events'] = ($store['totals']['total_events'] ?? 0) + 1;

        if (isset($store['totals'][$event_name])) {
            $store['totals'][$event_name]++;
        } else {
            $store['totals'][$event_name] = ($store['totals'][$event_name] ?? 0) + 1;
        }

        // Dispositivo y día
        $store['devices'][$device_type] = ($store['devices'][$device_type] ?? 0) + 1;
        if (!isset($store['daily'][$day_key])) {
            $store['daily'][$day_key] = [
                'events' => 0,
                'view_item_list' => 0,
                'view_item' => 0,
                'add_to_cart' => 0,
                'begin_checkout' => 0,
                'purchase' => 0,
                'revenue_cop' => 0
            ];
        }
        $store['daily'][$day_key]['events']++;
        if (isset($store['daily'][$day_key][$event_name])) {
            $store['daily'][$day_key][$event_name]++;
        }

        // Seguimiento de sesión por etapa del embudo
        $this->update_session_funnel($store, $session_id, $event_name, $timestamp, $utm);

        // Atribución de fuentes de tráfico (UTM / Referido)
        $this->update_traffic_sources($store, $utm, $event_name, $params, $session_id);

        // Agregaciones específicas por tipo de evento GA4
        $this->update_event_specific_aggregates($store, $event_name, $params, $day_key);

        // Registro en DebugView local (buffer circular de últimos N eventos)
        $recent_entry = [
            'id' => 'ga4_' . substr(md5($timestamp . $event_name . $client_id . mt_rand()), 0, 10),
            'timestamp' => $timestamp,
            'event_name' => $event_name,
            'client_id' => $client_id,
            'session_id' => $session_id,
            'page_path' => $page_path,
            'device' => $device_type,
            'utm_source' => $utm['source'] ?: 'directo',
            'utm_medium' => $utm['medium'] ?: '(none)',
            'utm_campaign' => $utm['campaign'] ?: '',
            'params' => $this->compact_params_for_log($params),
            'mp_status' => $mp_result['status'] ?? 'local_only'
        ];
        array_unshift($store['recent_events'], $recent_entry);
        if (count($store['recent_events']) > $this->max_recent_events) {
            $store['recent_events'] = array_slice($store['recent_events'], 0, $this->max_recent_events);
        }

        $this->write_json_file($this->events_file, $store);

        return [
            'success' => true,
            'event_id' => $recent_entry['id'],
            'event_name' => $event_name,
            'mp' => $mp_result
        ];
    }

    /**
     * Registra un lote de eventos en una sola petición.
     */
    public function record_batch($events) {
        if (!is_array($events)) {
            return ['success' => false, 'recorded' => 0];
        }
        $recorded = 0;
        $results = [];
        foreach (array_slice($events, 0, 20) as $ev) {
            $res = $this->record_event($ev, true);
            if (!empty($res['success'])) {
                $recorded++;
            }
            $results[] = $res;
        }
        return ['success' => true, 'recorded' => $recorded, 'results' => $results];
    }

    /**
     * Envía un evento a Google Analytics 4 Measurement Protocol v2.
     */
    public function send_measurement_protocol_event($event_name, $params = [], $client_id = null, $session_id = null, $use_debug_endpoint = false) {
        $cfg = $this->get_config();
        $measurement_id = trim((string)($cfg['measurement_id'] ?? ''));
        $api_secret = trim((string)($cfg['api_secret'] ?? ''));

        if ($this->is_demo_measurement_id($measurement_id) || $api_secret === '') {
            return [
                'status' => 'local_only',
                'sent' => false,
                'reason' => $this->is_demo_measurement_id($measurement_id)
                    ? 'ID de medición en modo demostración'
                    : 'Falta configurar API Secret de Measurement Protocol'
            ];
        }

        $endpoint = $use_debug_endpoint
            ? 'https://www.google-analytics.com/debug/mp/collect'
            : 'https://www.google-analytics.com/mp/collect';

        $url = $endpoint . '?' . http_build_query([
            'measurement_id' => $measurement_id,
            'api_secret' => $api_secret
        ]);

        $clean_params = $this->sanitize_mp_params($params);
        if ($session_id) {
            $clean_params['session_id'] = (string)$session_id;
        }
        if (!isset($clean_params['engagement_time_msec'])) {
            $clean_params['engagement_time_msec'] = 100;
        }
        if (!empty($cfg['debug_mode'])) {
            $clean_params['debug_mode'] = 1;
        }

        $body = json_encode([
            'client_id' => $client_id ?: ('srv.' . time() . '.' . mt_rand(1000, 9999)),
            'non_personalized_ads' => false,
            'events' => [
                [
                    'name' => $this->sanitize_event_name($event_name),
                    'params' => $clean_params
                ]
            ]
        ], JSON_UNESCAPED_UNICODE);

        $response = $this->http_post_json($url, $body);
        if (!$response['ok']) {
            return [
                'status' => 'mp_error',
                'sent' => false,
                'http_code' => $response['http_code'],
                'error' => $response['error']
            ];
        }

        $decoded = json_decode($response['body'], true);
        return [
            'status' => $use_debug_endpoint ? 'mp_debug_validated' : 'mp_sent',
            'sent' => true,
            'http_code' => $response['http_code'],
            'validation_messages' => $decoded['validationMessages'] ?? []
        ];
    }

    /**
     * Ejecuta un evento diagnóstico desde el panel administrativo.
     */
    public function send_test_diagnostic_event() {
        $cfg = $this->get_config();
        $test_params = [
            'currency' => 'COP',
            'value' => 1000,
            'diagnostic_source' => 'admin_panel',
            'store_name' => 'Tienda Los Duques'
        ];

        $local = $this->record_event([
            'event_name' => 'ga4_diagnostics_test',
            'client_id' => 'admin.diag.' . date('Ymd'),
            'session_id' => 'diag_' . time(),
            'page_path' => '/admin/',
            'device_type' => 'desktop',
            'utm' => ['source' => 'admin_test', 'medium' => 'diagnostic', 'campaign' => 'ga4_check'],
            'params' => $test_params
        ], false);

        $mp_debug = $this->send_measurement_protocol_event(
            'ga4_diagnostics_test',
            $test_params,
            'admin.diag.' . date('Ymd'),
            'diag_' . time(),
            true
        );

        return [
            'success' => !empty($local['success']),
            'measurement_id' => $cfg['measurement_id'],
            'is_demo_id' => $this->is_demo_measurement_id($cfg['measurement_id']),
            'has_api_secret' => !empty($cfg['api_secret']),
            'local_recorded' => $local,
            'measurement_protocol_debug' => $mp_debug
        ];
    }

    /**
     * Genera el reporte completo de analítica GA4 para el dashboard administrativo.
     */
    public function get_dashboard_report() {
        $store = $this->read_events_store();
        $totals = $store['totals'] ?? [];

        $funnel_live = $this->build_funnel_from_counts(
            (int)($totals['view_item_list'] ?? 0),
            (int)($totals['view_item'] ?? 0),
            (int)($totals['add_to_cart'] ?? 0),
            (int)($totals['begin_checkout'] ?? 0),
            (int)($totals['purchase'] ?? 0),
            true,
            $store
        );

        // Top productos ordenados por vistas y luego añadidos al carrito
        $products = array_values($store['products'] ?? []);
        usort($products, function ($a, $b) {
            $score_a = ($a['purchases'] ?? 0) * 100 + ($a['add_to_cart'] ?? 0) * 10 + ($a['views'] ?? 0);
            $score_b = ($b['purchases'] ?? 0) * 100 + ($b['add_to_cart'] ?? 0) * 10 + ($b['views'] ?? 0);
            return $score_b <=> $score_a;
        });

        // Búsquedas más frecuentes y búsquedas sin resultados
        $searches = array_values($store['searches'] ?? []);
        usort($searches, function ($a, $b) {
            return ($b['count'] ?? 0) <=> ($a['count'] ?? 0);
        });
        $zero_result_searches = array_values(array_filter($searches, function ($s) {
            return ($s['zero_results_count'] ?? 0) > 0;
        }));

        // Fuentes de tráfico / UTM
        $sources = array_values($store['traffic_sources'] ?? []);
        usort($sources, function ($a, $b) {
            return ($b['events'] ?? 0) <=> ($a['events'] ?? 0);
        });

        // Serie diaria (últimos 7 días ordenados)
        $daily = $store['daily'] ?? [];
        ksort($daily);
        if (count($daily) > 7) {
            $daily = array_slice($daily, -7, 7, true);
        }

        return [
            'config' => $this->get_public_config(),
            'updated_at' => $store['updated_at'] ?? null,
            'totals' => $totals,
            'unique_sessions' => count($store['sessions'] ?? []),
            'funnel_live' => $funnel_live,
            'top_products' => array_slice($products, 0, 10),
            'top_searches' => array_slice($searches, 0, 10),
            'zero_result_searches' => array_slice($zero_result_searches, 0, 8),
            'traffic_sources' => array_slice($sources, 0, 10),
            'payment_methods' => $store['payment_methods'] ?? ['efectivo' => 0, 'nequi' => 0, 'fiado' => 0],
            'shipping_zones' => $store['shipping_zones'] ?? ['primary' => 0, 'secondary' => 0, 'gps_detected' => 0],
            'devices' => $store['devices'] ?? ['mobile' => 0, 'desktop' => 0],
            'coupons' => $store['coupons'] ?? [],
            'daily' => $daily,
            'recent_events' => array_slice($store['recent_events'] ?? [], 0, 30)
        ];
    }

    /**
     * Construye métricas del embudo GA4 de 5 etapas a partir de conteos dados.
     */
    public function build_funnel_from_counts($catalog_views, $product_views, $cart_adds, $checkout_starts, $purchases, $is_live = false, $store = null) {
        $base = max($catalog_views, 1);
        $has_data = ($catalog_views + $product_views + $cart_adds + $checkout_starts + $purchases) > 0;

        $pct = function ($val) use ($base, $has_data) {
            if (!$has_data) return 0.0;
            return min(100.0, round(($val / $base) * 100, 1));
        };
        $step_conv = function ($next, $curr) {
            if ($curr <= 0) return 0.0;
            return min(100.0, round(($next / $curr) * 100, 1));
        };

        $steps = [
            [
                'name' => '1. Visita al Catálogo',
                'event' => 'view_item_list',
                'count' => $catalog_views,
                'pct_from_top' => $has_data ? 100.0 : 0.0,
                'pct_step_conversion' => $step_conv($product_views, $catalog_views)
            ],
            [
                'name' => '2. Vista de Producto / Combo',
                'event' => 'view_item',
                'count' => $product_views,
                'pct_from_top' => $pct($product_views),
                'pct_step_conversion' => $step_conv($cart_adds, $product_views)
            ],
            [
                'name' => '3. Añadido al Carrito',
                'event' => 'add_to_cart',
                'count' => $cart_adds,
                'pct_from_top' => $pct($cart_adds),
                'pct_step_conversion' => $step_conv($checkout_starts, $cart_adds)
            ],
            [
                'name' => '4. Inicio de Checkout',
                'event' => 'begin_checkout',
                'count' => $checkout_starts,
                'pct_from_top' => $pct($checkout_starts),
                'pct_step_conversion' => $step_conv($purchases, $checkout_starts)
            ],
            [
                'name' => '5. Pedido Enviado por WhatsApp',
                'event' => $is_live ? 'purchase' : 'purchase_whatsapp',
                'count' => $purchases,
                'pct_from_top' => $pct($purchases),
                'pct_step_conversion' => $has_data && $purchases > 0 ? 100.0 : 0.0
            ]
        ];

        $global_conv = $has_data ? round(($purchases / $base) * 100, 2) : 0.0;
        $checkout_abandon = ($checkout_starts > 0)
            ? max(0.0, round((($checkout_starts - $purchases) / $checkout_starts) * 100, 1))
            : 0.0;

        $insights = $is_live
            ? $this->generate_live_insights($catalog_views, $product_views, $cart_adds, $checkout_starts, $purchases, $store)
            : [
                'El 44% de los carritos no inician checkout: Se recomienda activar banners de envío gratis en compras > $25.000.',
                'El 75.4% de quienes inician checkout completan el pedido por WhatsApp: Excelente fluidez y baja fricción conversacional.',
                'El 38% del tráfico llega de enlaces con UTM de volantes QR barriales y pauta geolocalizada.'
            ];

        return [
            'mode' => $is_live ? 'live' : 'baseline',
            'has_data' => $has_data,
            'steps' => $steps,
            'global_conversion_rate' => $global_conv,
            'abandonment_at_checkout_pct' => $checkout_abandon,
            'optimization_insights' => $insights
        ];
    }

    /**
     * Genera recomendaciones automáticas basadas en la telemetría real capturada.
     */
    private function generate_live_insights($catalog_views, $product_views, $cart_adds, $checkout_starts, $purchases, $store) {
        if (($catalog_views + $product_views + $cart_adds + $checkout_starts + $purchases) === 0) {
            return [
                'Aún no hay eventos registrados en la telemetría en vivo. Navega por el catálogo o envía un evento de prueba para analizar el embudo real.'
            ];
        }

        $insights = [];
        if ($catalog_views > 0 && $product_views === 0) {
            $insights[] = 'Los visitantes exploran el catálogo sin abrir la ficha detallada de producto (view_item). Destaca imágenes o botones de detalle en las tarjetas.';
        } elseif ($product_views > 0 && $cart_adds > 0) {
            $v2c = round(($cart_adds / $product_views) * 100, 1);
            $insights[] = "Conversión de vista de producto a carrito (view_item → add_to_cart): {$v2c}%.";
        }

        if ($cart_adds > 0 && $checkout_starts < $cart_adds) {
            $drop_pct = round((($cart_adds - $checkout_starts) / $cart_adds) * 100, 1);
            $insights[] = "El {$drop_pct}% de los eventos de carrito aún no pasan a apertura de checkout: refuerza el llamado a la acción en la barra flotante.";
        }

        if ($checkout_starts > 0) {
            $close_rate = round(($purchases / $checkout_starts) * 100, 1);
            $insights[] = "Tasa de cierre en checkout WhatsApp (begin_checkout → purchase): {$close_rate}%.";
        }

        $searches = $store['searches'] ?? [];
        $zero_terms = [];
        foreach ($searches as $s) {
            if (($s['zero_results_count'] ?? 0) > 0) {
                $zero_terms[] = $s['term'];
            }
        }
        if (!empty($zero_terms)) {
            $insights[] = 'Demanda insatisfecha detectada en búsquedas sin resultados: ' . implode(', ', array_slice($zero_terms, 0, 4)) . '.';
        }

        return $insights ?: ['Monitoreo GA4 en vivo activo y capturando eventos del catálogo en tiempo real.'];
    }

    /**
     * Exporta los eventos recientes y métricas en CSV UTF-8 con BOM para Excel.
     */
    public function export_csv() {
        $store = $this->read_events_store();
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Timestamp', 'Evento GA4', 'Client ID', 'Session ID', 'Ruta', 'Dispositivo', 'UTM Source', 'UTM Medium', 'UTM Campaign', 'Estado MP', 'Parametros']);

        foreach (($store['recent_events'] ?? []) as $ev) {
            fputcsv($out, [
                $ev['timestamp'] ?? '',
                $ev['event_name'] ?? '',
                $ev['client_id'] ?? '',
                $ev['session_id'] ?? '',
                $ev['page_path'] ?? '',
                $ev['device'] ?? '',
                $ev['utm_source'] ?? '',
                $ev['utm_medium'] ?? '',
                $ev['utm_campaign'] ?? '',
                $ev['mp_status'] ?? '',
                json_encode($ev['params'] ?? [], JSON_UNESCAPED_UNICODE)
            ]);
        }

        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);
        return $csv;
    }

    /**
     * Reinicia el almacenamiento de telemetría local.
     */
    public function reset_telemetry() {
        $empty = $this->get_empty_events_store();
        $ok = $this->write_json_file($this->events_file, $empty);
        return ['success' => $ok, 'message' => $ok ? 'Telemetría local reiniciada.' : 'No se pudo reiniciar la telemetría.'];
    }

    // =========================================================
    // HELPERS PRIVADOS
    // =========================================================

    private function update_session_funnel(&$store, $session_id, $event_name, $timestamp, $utm) {
        if (!isset($store['sessions'][$session_id])) {
            $store['sessions'][$session_id] = [
                'first_seen' => $timestamp,
                'last_seen' => $timestamp,
                'source' => $utm['source'] ?: 'directo',
                'steps' => []
            ];
            if (count($store['sessions']) > $this->max_tracked_sessions) {
                $store['sessions'] = array_slice($store['sessions'], -$this->max_tracked_sessions, null, true);
            }
        }
        $store['sessions'][$session_id]['last_seen'] = $timestamp;
        $store['sessions'][$session_id]['steps'][$event_name] = true;
    }

    private function update_traffic_sources(&$store, $utm, $event_name, $params, $session_id) {
        $src = $utm['source'] ?: ($utm['ref'] ? 'referido_vecino' : 'directo');
        $med = $utm['medium'] ?: ($utm['ref'] ? 'whatsapp_ref' : '(none)');
        $camp = $utm['campaign'] ?: '-';
        $key = "{$src}|{$med}|{$camp}";

        if (!isset($store['traffic_sources'][$key])) {
            $store['traffic_sources'][$key] = [
                'source' => $src,
                'medium' => $med,
                'campaign' => $camp,
                'events' => 0,
                'sessions' => [],
                'sessions_count' => 0,
                'purchases' => 0,
                'revenue_cop' => 0
            ];
        }

        $store['traffic_sources'][$key]['events']++;
        if (!in_array($session_id, $store['traffic_sources'][$key]['sessions'], true)) {
            if (count($store['traffic_sources'][$key]['sessions']) < 500) {
                $store['traffic_sources'][$key]['sessions'][] = $session_id;
            }
            $store['traffic_sources'][$key]['sessions_count']++;
        }

        if ($event_name === 'purchase') {
            $store['traffic_sources'][$key]['purchases']++;
            $store['traffic_sources'][$key]['revenue_cop'] += (int)round((float)($params['value'] ?? 0));
        }
    }

    private function update_event_specific_aggregates(&$store, $event_name, $params, $day_key) {
        // Items de e-commerce
        $items = isset($params['items']) && is_array($params['items']) ? $params['items'] : [];
        if (in_array($event_name, ['view_item', 'add_to_cart', 'purchase'], true)) {
            // Compatibilidad si viene item suelto o dentro de items[]
            if (empty($items) && !empty($params['item_id'])) {
                $items = [[
                    'item_id' => $params['item_id'],
                    'item_name' => $params['item_name'] ?? $params['item_id'],
                    'item_category' => $params['item_category'] ?? 'general',
                    'price' => $params['price'] ?? 0,
                    'quantity' => $params['quantity'] ?? 1
                ]];
            }
            foreach ($items as $it) {
                if (!is_array($it) || empty($it['item_id'])) continue;
                $pid = substr((string)$it['item_id'], 0, 80);
                if (!isset($store['products'][$pid])) {
                    $store['products'][$pid] = [
                        'id' => $pid,
                        'name' => substr((string)($it['item_name'] ?? $pid), 0, 120),
                        'category' => substr((string)($it['item_category'] ?? 'general'), 0, 50),
                        'views' => 0,
                        'add_to_cart' => 0,
                        'purchases' => 0,
                        'revenue_cop' => 0
                    ];
                }
                $qty = max(1, (int)($it['quantity'] ?? 1));
                $price = max(0, (int)round((float)($it['price'] ?? 0)));
                if ($event_name === 'view_item') {
                    $store['products'][$pid]['views']++;
                } elseif ($event_name === 'add_to_cart') {
                    $store['products'][$pid]['add_to_cart'] += $qty;
                } elseif ($event_name === 'purchase') {
                    $store['products'][$pid]['purchases'] += $qty;
                    $store['products'][$pid]['revenue_cop'] += ($price * $qty);
                }
            }
        }

        if ($event_name === 'purchase') {
            $val = max(0, (int)round((float)($params['value'] ?? 0)));
            $store['totals']['revenue_cop'] = ($store['totals']['revenue_cop'] ?? 0) + $val;
            $store['daily'][$day_key]['revenue_cop'] = ($store['daily'][$day_key]['revenue_cop'] ?? 0) + $val;

            if (!empty($params['payment_type'])) {
                $pm = strtolower((string)$params['payment_type']);
                if (isset($store['payment_methods'][$pm])) {
                    $store['payment_methods'][$pm]++;
                }
            }
            if (!empty($params['shipping_tier'])) {
                $sz = strtolower((string)$params['shipping_tier']);
                if (isset($store['shipping_zones'][$sz])) {
                    $store['shipping_zones'][$sz]++;
                }
            }
            if (!empty($params['coupon'])) {
                $cp = strtoupper(substr((string)$params['coupon'], 0, 40));
                $store['coupons'][$cp] = ($store['coupons'][$cp] ?? 0) + 1;
            }
        }

        if ($event_name === 'add_payment_info' && !empty($params['payment_type'])) {
            $pm = strtolower((string)$params['payment_type']);
            if (!isset($store['payment_methods'][$pm])) {
                $store['payment_methods'][$pm] = 0;
            }
            // Contabilizamos intención solo si no viene duplicada en purchase; mantenemos desglose aparte
            $store['totals']['payment_selections'] = ($store['totals']['payment_selections'] ?? 0) + 1;
        }

        if ($event_name === 'add_shipping_info') {
            if (!empty($params['gps_detected'])) {
                $store['shipping_zones']['gps_detected'] = ($store['shipping_zones']['gps_detected'] ?? 0) + 1;
            }
        }

        if ($event_name === 'search' && !empty($params['search_term'])) {
            $term = mb_strtolower(trim(substr((string)$params['search_term'], 0, 80)), 'UTF-8');
            if ($term !== '') {
                if (!isset($store['searches'][$term])) {
                    $store['searches'][$term] = [
                        'term' => $term,
                        'count' => 0,
                        'voice_count' => 0,
                        'zero_results_count' => 0,
                        'last_results_count' => 0
                    ];
                }
                $store['searches'][$term]['count']++;
                if (($params['search_method'] ?? '') === 'voice') {
                    $store['searches'][$term]['voice_count']++;
                    $store['totals']['voice_search'] = ($store['totals']['voice_search'] ?? 0) + 1;
                }
                if (isset($params['results_count'])) {
                    $rc = (int)$params['results_count'];
                    $store['searches'][$term]['last_results_count'] = $rc;
                    if ($rc === 0) {
                        $store['searches'][$term]['zero_results_count']++;
                    }
                }
            }
        }
    }

    private function get_empty_events_store() {
        return [
            'schema_version' => 1,
            'updated_at' => null,
            'totals' => [
                'total_events' => 0,
                'page_view' => 0,
                'view_item_list' => 0,
                'select_item' => 0,
                'view_item' => 0,
                'search' => 0,
                'voice_search' => 0,
                'add_to_cart' => 0,
                'remove_from_cart' => 0,
                'view_cart' => 0,
                'begin_checkout' => 0,
                'add_shipping_info' => 0,
                'add_payment_info' => 0,
                'select_promotion' => 0,
                'purchase' => 0,
                'generate_lead' => 0,
                'sign_up' => 0,
                'revenue_cop' => 0
            ],
            'sessions' => [],
            'products' => [],
            'searches' => [],
            'traffic_sources' => [],
            'payment_methods' => [
                'efectivo' => 0,
                'nequi' => 0,
                'fiado' => 0
            ],
            'shipping_zones' => [
                'primary' => 0,
                'secondary' => 0,
                'gps_detected' => 0
            ],
            'devices' => [
                'mobile' => 0,
                'desktop' => 0
            ],
            'coupons' => [],
            'daily' => [],
            'recent_events' => []
        ];
    }

    private function read_events_store() {
        $empty = $this->get_empty_events_store();
        if (!file_exists($this->events_file)) {
            return $empty;
        }
        $data = $this->read_json_file($this->events_file);
        if (empty($data) || !is_array($data)) {
            return $empty;
        }
        return array_replace_recursive($empty, [
            'schema_version' => $data['schema_version'] ?? 1,
            'updated_at' => $data['updated_at'] ?? null,
            'totals' => array_merge($empty['totals'], $data['totals'] ?? []),
            'sessions' => $data['sessions'] ?? [],
            'products' => $data['products'] ?? [],
            'searches' => $data['searches'] ?? [],
            'traffic_sources' => $data['traffic_sources'] ?? [],
            'payment_methods' => array_merge($empty['payment_methods'], $data['payment_methods'] ?? []),
            'shipping_zones' => array_merge($empty['shipping_zones'], $data['shipping_zones'] ?? []),
            'devices' => array_merge($empty['devices'], $data['devices'] ?? []),
            'coupons' => $data['coupons'] ?? [],
            'daily' => $data['daily'] ?? [],
            'recent_events' => $data['recent_events'] ?? []
        ]);
    }

    private function read_json_file($path) {
        if (!file_exists($path)) {
            return [];
        }
        $content = @file_get_contents($path);
        if ($content === false || $content === '') {
            return [];
        }
        $decoded = json_decode($content, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function write_json_file($path, $data) {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return false;
        }
        $fp = @fopen($path, 'c+');
        if (!$fp) {
            return @file_put_contents($path, $json, LOCK_EX) !== false;
        }
        if (flock($fp, LOCK_EX)) {
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, $json);
            fflush($fp);
            flock($fp, LOCK_UN);
            fclose($fp);
            return true;
        }
        fclose($fp);
        return false;
    }

    private function sanitize_event_name($name) {
        $clean = preg_replace('/[^a-zA-Z0-9_]/', '_', trim((string)$name));
        if ($clean === '' || !preg_match('/^[a-zA-Z]/', $clean)) {
            return '';
        }
        return substr($clean, 0, 40);
    }

    private function sanitize_id($val, $fallback) {
        $clean = preg_replace('/[^a-zA-Z0-9._-]/', '', trim((string)$val));
        return $clean !== '' ? substr($clean, 0, 80) : $fallback;
    }

    private function empty_utm() {
        return ['source' => '', 'medium' => '', 'campaign' => '', 'content' => '', 'ref' => ''];
    }

    private function sanitize_utm($utm) {
        return [
            'source' => substr(preg_replace('/[^a-zA-Z0-9._-]/', '', (string)($utm['source'] ?? '')), 0, 60),
            'medium' => substr(preg_replace('/[^a-zA-Z0-9._-]/', '', (string)($utm['medium'] ?? '')), 0, 60),
            'campaign' => substr(preg_replace('/[^a-zA-Z0-9._-]/', '', (string)($utm['campaign'] ?? '')), 0, 80),
            'content' => substr(preg_replace('/[^a-zA-Z0-9._-]/', '', (string)($utm['content'] ?? '')), 0, 80),
            'ref' => substr(preg_replace('/[^a-zA-Z0-9._-]/', '', (string)($utm['ref'] ?? '')), 0, 30)
        ];
    }

    private function detect_device_type($explicit = null) {
        if ($explicit === 'mobile' || $explicit === 'desktop') {
            return $explicit;
        }
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        return preg_match('/Mobile|Android|iPhone|iPad|IEMobile|Opera Mini/i', $ua) ? 'mobile' : 'desktop';
    }

    private function compact_params_for_log($params) {
        $out = [];
        foreach ($params as $k => $v) {
            $key = substr(preg_replace('/[^a-zA-Z0-9_]/', '_', (string)$k), 0, 40);
            if ($key === '') continue;
            if ($key === 'items' && is_array($v)) {
                $out['items_count'] = count($v);
                $out['items_preview'] = array_slice(array_map(function ($it) {
                    return [
                        'id' => $it['item_id'] ?? '',
                        'name' => $it['item_name'] ?? '',
                        'qty' => $it['quantity'] ?? 1,
                        'price' => $it['price'] ?? 0
                    ];
                }, $v), 0, 3);
            } elseif (is_scalar($v)) {
                $out[$key] = is_string($v) ? substr($v, 0, 120) : $v;
            }
        }
        return $out;
    }

    private function sanitize_mp_params($params) {
        $clean = [];
        foreach ($params as $k => $v) {
            $key = substr(preg_replace('/[^a-zA-Z0-9_]/', '_', (string)$k), 0, 40);
            if ($key === '') continue;
            if ($key === 'items' && is_array($v)) {
                $clean['items'] = array_slice(array_map(function ($it) {
                    return array_filter([
                        'item_id' => isset($it['item_id']) ? substr((string)$it['item_id'], 0, 100) : null,
                        'item_name' => isset($it['item_name']) ? substr((string)$it['item_name'], 0, 100) : null,
                        'item_brand' => isset($it['item_brand']) ? substr((string)$it['item_brand'], 0, 80) : null,
                        'item_category' => isset($it['item_category']) ? substr((string)$it['item_category'], 0, 80) : null,
                        'price' => isset($it['price']) ? (float)$it['price'] : null,
                        'quantity' => isset($it['quantity']) ? (int)$it['quantity'] : 1
                    ], function ($val) { return $val !== null; });
                }, $v), 0, 50);
            } elseif (is_bool($v)) {
                $clean[$key] = $v ? 1 : 0;
            } elseif (is_int($v) || is_float($v)) {
                $clean[$key] = $v;
            } elseif (is_string($v) && $v !== '') {
                $clean[$key] = substr($v, 0, 100);
            }
        }
        return $clean;
    }

    private function http_post_json($url, $body) {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 3,
                CURLOPT_CONNECTTIMEOUT => 2
            ]);
            $res = curl_exec($ch);
            $err = curl_error($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return [
                'ok' => ($res !== false && $code >= 200 && $code < 300),
                'http_code' => $code,
                'body' => (string)$res,
                'error' => $err ?: null
            ];
        }

        if (ini_get('allow_url_fopen')) {
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\n",
                    'content' => $body,
                    'timeout' => 3,
                    'ignore_errors' => true
                ]
            ]);
            $res = @file_get_contents($url, false, $ctx);
            return [
                'ok' => $res !== false,
                'http_code' => $res !== false ? 200 : 0,
                'body' => (string)$res,
                'error' => $res === false ? 'HTTP request failed' : null
            ];
        }

        return [
            'ok' => false,
            'http_code' => 0,
            'body' => '',
            'error' => 'No HTTP client available (curl/allow_url_fopen)'
        ];
    }
}
