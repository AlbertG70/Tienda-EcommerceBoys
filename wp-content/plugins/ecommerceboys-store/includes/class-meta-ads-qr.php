<?php
/**
 * Meta Ads Tracking, Meta CAPI (Server-Side), Google Ads SEM Specs & Barrio QR Flyers Module
 * 
 * Implementa:
 * - [HU15] Meta Ads geolocalizado (radio 1,5 km) & CAPI Server-Side
 * - [HU16] Volantes con código QR en el barrio
 * - [SEM] Estrategia de búsqueda local en Google Ads
 * 
 * @package EcommerceBoysStore
 */

if (!defined('ABSPATH') && !defined('ECOMMERCEBOYS_STANDALONE')) {
    exit;
}

class EcommerceBoys_Meta_Ads_QR {

    private $pixel_id = '1234567890123456';
    private $capi_token = '';
    private $capi_enabled = true;
    private $store_data;

    public function __construct() {
        $data_file = dirname(__DIR__, 4) . '/data/store_data.json';
        if (file_exists($data_file)) {
            $this->store_data = json_decode(file_get_contents($data_file), true);
            $meta_cfg = $this->store_data['meta_config'] ?? [];
            if (!empty($meta_cfg['pixel_id'])) {
                $this->pixel_id = (string)$meta_cfg['pixel_id'];
            }
            if (!empty($meta_cfg['capi_access_token'])) {
                $this->capi_token = (string)$meta_cfg['capi_access_token'];
            }
            if (isset($meta_cfg['capi_enabled'])) {
                $this->capi_enabled = !empty($meta_cfg['capi_enabled']);
            }
        }
        $env_pixel = getenv('META_PIXEL_ID');
        if (is_string($env_pixel) && trim($env_pixel) !== '') {
            $this->pixel_id = trim($env_pixel);
        }
        $env_token = getenv('META_CAPI_TOKEN');
        if (is_string($env_token) && trim($env_token) !== '') {
            $this->capi_token = trim($env_token);
        }
    }

    public function get_pixel_id(): string {
        return $this->pixel_id;
    }

    /**
     * [HU15] Renderiza el snippet del Pixel de Meta para el catálogo
     */
    public function render_meta_pixel_script() {
        $pid = htmlspecialchars($this->pixel_id, ENT_QUOTES, 'UTF-8');
        return <<<HTML
<!-- Meta Pixel Code [HU15] -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '{$pid}');
fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id={$pid}&ev=PageView&noscript=1"
/></noscript>
<!-- End Meta Pixel Code -->
HTML;
    }

    /**
     * [HU15] Especificaciones de campaña publicitaria geolocalizada a 1.5 km
     */
    public function get_geo_campaign_specs() {
        $store = $this->store_data['store'] ?? [];
        return [
            'campaign_name' => 'Meta_Ads_Hiperlocal_Barrio_1.5km',
            'objective' => 'Conversions / Traffic to WhatsApp & Web Catalog',
            'location_targeting' => [
                'type' => 'Radius Around Physical Store',
                'latitude' => $store['geo_lat'] ?? 10.4197,
                'longitude' => $store['geo_lng'] ?? -75.5356,
                'radius' => '1.5 km',
                'neighborhoods_covered' => ['Pie de la Popa', 'Manga', 'Getsemaní', 'Torices', 'Lo Amador', 'El Espinal']
            ],
            'demographics' => [
                'age' => '22 - 62',
                'interests' => ['Compras de víveres', 'Cocina casera', 'Supermercados locales', 'Hogar y familia']
            ],
            'ad_copies' => [
                'Ad 1 (Incentivo)' => '¿Se te olvidó el mercado? 🛒 Pide en Tienda Los Duques y te llega en menos de 45 min a la puerta de tu casa. ¡Aprovecha $5.000 COP de descuento en tu primer pedido con el cupón PRIMERACOMPRA5K!',
                'Ad 2 (Combos)' => 'Ahorra hasta $6.100 COP con nuestros Combos Familiares. 🥖🥛 Huevos, leche, arroz y aseo sin filas y con precios de mostrador garantizados.',
                'Ad 3 (Cero Riesgo)' => 'Pagas únicamente cuando recibas en tu casa: Efectivo, Nequi o Wompi Online. ¡Pide fácil por WhatsApp!'
            ]
        ];
    }

    /**
     * [SEM] Ficha técnica de campaña de búsqueda local en Google Ads
     */
    public function get_sem_campaign_specs(): array {
        return [
            'campaign_name' => 'Google_Search_Hiperlocal_Cartagena_1.5km',
            'network' => 'Red de Búsqueda + Google Maps Local',
            'bidding_strategy' => 'Maximizar conversiones (CPA objetivo)',
            'location_targeting' => 'Radio 2.5 km alrededor de Pie de la Popa, Cartagena',
            'keywords' => [
                'tienda a domicilio pie de la popa',
                'supermercado domicilio cartagena 45 min',
                'abarrotes a domicilio manga cartagena',
                'comprar arroz leche huevos domicilio cartagena',
                'drogueria botiquin domicilio cartagena'
            ],
            'negative_keywords' => ['mayorista', 'empleo', 'gratis sin compra', 'bogota', 'medellin'],
            'extensions' => ['Extensión de ubicación (Cartagena)', 'Extensión de llamada / WhatsApp', 'Enlaces de sitio (Combos, Abarrotes, Farmacia)']
        ];
    }

    /**
     * [HU16] Generador de URL y parámetros para el volante físico con código QR
     */
    public function get_flyer_qr_payload($base_url = 'http://localhost:8000') {
        $utm_params = http_build_query([
            'utm_source' => 'volante',
            'utm_medium' => 'offline_qr',
            'utm_campaign' => 'barrio_pie_de_la_popa',
            'utm_content' => 'cupon_5k'
        ]);

        $target_url = "{$base_url}/?{$utm_params}";
        $qr_api_url = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($target_url);

        return [
            'target_url' => $target_url,
            'qr_image_url' => $qr_api_url,
            'headline' => '¡Tu Tienda de Barrio Ahora a un Clic!',
            'subheadline' => 'Pide tu mercado por WhatsApp y recíbelo en menos de 45 minutos.',
            'offer_callout' => '¡$5.000 COP DE REGALO EN TU PRIMERA COMPRA!',
            'coupon_code' => 'PRIMERACOMPRA5K',
            'whatsapp_phone' => $this->store_data['store']['whatsapp_display'] ?? '+57 300 123 4567'
        ];
    }

    /**
     * [CAPI] Envío de Eventos del Lado del Servidor (Meta Conversions API)
     * Envía POST real a Meta Graph API cuando existe token productivo; de lo contrario opera en modo sandbox.
     */
    public function send_meta_capi_event($event_name, $user_data = [], $custom_data = []) {
        $event_id = $custom_data['order_id'] ?? ('evt_' . time() . '_' . rand(100, 999));
        $payload = [
            'data' => [
                [
                    'event_name' => $event_name,
                    'event_time' => time(),
                    'event_id' => $event_id,
                    'action_source' => 'website',
                    'user_data' => [
                        'ph' => !empty($user_data['phone']) ? [hash('sha256', preg_replace('/\D/', '', (string)$user_data['phone']))] : [],
                        'client_ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                        'client_user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Mozilla/5.0'
                    ],
                    'custom_data' => $custom_data
                ]
            ]
        ];

        $is_demo_pixel = ($this->pixel_id === '' || $this->pixel_id === '1234567890123456');
        if (!$this->capi_enabled || $this->capi_token === '' || $is_demo_pixel) {
            return [
                'status' => 'sandbox_simulated',
                'sent_remote' => false,
                'event_name' => $event_name,
                'event_id' => $event_id,
                'channel' => 'Meta Conversions API (Server-Side Sandbox)',
                'deduplication_ready' => true
            ];
        }

        $url = "https://graph.facebook.com/v19.0/{$this->pixel_id}/events?access_token=" . urlencode($this->capi_token);
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE);

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 2,
                CURLOPT_CONNECTTIMEOUT => 2
            ]);
            $res = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);

            return [
                'status' => ($res !== false && $code >= 200 && $code < 300) ? 'dispatched' : 'capi_error',
                'sent_remote' => ($res !== false && $code >= 200 && $code < 300),
                'http_code' => $code,
                'event_name' => $event_name,
                'event_id' => $event_id,
                'error' => $err ?: null,
                'channel' => 'Meta Conversions API (Graph v19.0)',
                'deduplication_ready' => true
            ];
        }

        return [
            'status' => 'sandbox_simulated',
            'sent_remote' => false,
            'event_name' => $event_name,
            'event_id' => $event_id,
            'channel' => 'Meta Conversions API (cURL unavailable)',
            'deduplication_ready' => true
        ];
    }
}
