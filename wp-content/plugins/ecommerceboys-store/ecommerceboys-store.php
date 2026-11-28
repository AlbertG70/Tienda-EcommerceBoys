<?php
/**
 * Plugin Name: Tienda Los Duques Core — E-commerce Barrial & WhatsApp Express
 * Plugin URI:  https://github.com/AlbertG70/Tienda-EcommerceBoys
 * Description: Solución integral de comercio electrónico para tiendas de barrio: Sincronización POS Loyverse, Catálogo Mobile-First, Combos Familiares, Pedidos y Checkout por WhatsApp, Pagos contra entrega (Efectivo y Nequi), Despacho zonificado (≤45 min y tarifa $3.000), Red de mensajería aliada, Empaques estandarizados ($800), Cupones, Fidelización, Pauta Meta Ads 1.5km, Volantes QR, Tablero de KPIs y Criterios de Expansión.
 * Version:     1.0.0
 * Author:      EcommerceBoys Team (Alberto Galvis & Colaboradores)
 * Author URI:  https://github.com/AlbertG70/Tienda-EcommerceBoys
 * License:     GPL-2.0+
 * Text Domain: ecommerceboys-store
 */

if (!defined('ABSPATH')) {
    define('ECOMMERCEBOYS_STANDALONE', true);
}

// Carga de módulos principales
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/class-loyverse-pos.php';
require_once __DIR__ . '/includes/class-family-combos.php';
require_once __DIR__ . '/includes/class-whatsapp-order.php';
require_once __DIR__ . '/includes/class-payment-cod-nequi.php';
require_once __DIR__ . '/includes/class-payment-wompi.php';
require_once __DIR__ . '/includes/class-shipping-zones.php';
require_once __DIR__ . '/includes/class-courier-dispatch.php';
require_once __DIR__ . '/includes/class-marketing-coupons.php';
require_once __DIR__ . '/includes/class-meta-ads-qr.php';
require_once __DIR__ . '/includes/class-order-reconciliation.php';
require_once __DIR__ . '/includes/class-ga4-analytics.php';
require_once __DIR__ . '/includes/class-kpi-analytics.php';

class EcommerceBoys_Store_Plugin {

    private static $instance = null;
    public $pos;
    public $combos;
    public $whatsapp;
    public $payment;
    public $wompi;
    public $shipping;
    public $couriers;
    public $coupons;
    public $marketing;
    public $reconciliation;
    public $ga4;
    public $analytics;

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        $this->pos = new EcommerceBoys_Loyverse_POS();
        $this->combos = new EcommerceBoys_Family_Combos();
        $this->whatsapp = new EcommerceBoys_WhatsApp_Order();
        $this->payment = new EcommerceBoys_Payment_COD_Nequi();
        $this->wompi = new EcommerceBoys_Payment_Wompi();
        $this->shipping = new EcommerceBoys_Shipping_Zones();
        $this->couriers = new EcommerceBoys_Courier_Dispatch();
        $this->coupons = new EcommerceBoys_Marketing_Coupons();
        $this->marketing = new EcommerceBoys_Meta_Ads_QR();
        $this->reconciliation = new EcommerceBoys_Order_Reconciliation();
        $this->ga4 = new EcommerceBoys_GA4_Analytics();
        $this->analytics = new EcommerceBoys_KPI_Analytics();

        if (function_exists('add_action')) {
            add_action('admin_menu', [$this, 'register_admin_menus']);
            add_action('wp_enqueue_scripts', [$this, 'enqueue_store_assets']);
            add_shortcode('ecommerceboys_catalog', [$this, 'render_catalog_shortcode']);
        }
    }

    public function register_admin_menus() {
        if (function_exists('add_menu_page')) {
            add_menu_page(
                'Tienda Los Duques',
                'Tienda Los Duques',
                'manage_options',
                'ecommerceboys-dashboard',
                [$this, 'render_admin_dashboard'],
                'dashicons-store',
                56
            );
        }
    }

    public function render_admin_dashboard() {
        echo '<div class="wrap">';
        echo '<h1>Tienda Los Duques — Centro de Control Operativo</h1>';
        echo '<p>Accede al panel integral de operaciones, conciliación, KPIs y mensajería en: <a href="' . site_url('/admin/') . '" target="_blank" class="button button-primary">Abrir Centro Operativo Completo</a></p>';
        echo '</div>';
    }

    public function enqueue_store_assets() {
        if (function_exists('wp_enqueue_style')) {
            wp_enqueue_style('ecommerceboys-style', plugins_url('/assets/css/store.css', __FILE__), [], '1.0.0');
            wp_enqueue_script('ecommerceboys-app', plugins_url('/assets/js/store.js', __FILE__), ['jquery'], '1.0.0', true);
        }
    }

    public function render_catalog_shortcode($atts) {
        ob_start();
        include dirname(__DIR__, 2) . '/public/index.php';
        return ob_get_clean();
    }
}

// Inicializar singleton
function ecommerceboys_init() {
    return EcommerceBoys_Store_Plugin::get_instance();
}
ecommerceboys_init();
