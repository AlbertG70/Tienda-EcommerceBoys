<?php
/**
 * Monthly KPIs, Conversion Funnel GA4 & 2.0 km Expansion Module
 * 
 * Implementa:
 * - [HU19] Tablero mensual de KPIs (8 SP - Should - S4)
 * - [HU20] Optimización del embudo de conversión (5 SP - Should - S4)
 * - [HU21] Criterios de expansión del radio a 2,0 km (3 SP - Could - S4)
 * 
 * @package EcommerceBoysStore
 */

if (!defined('ABSPATH') && !defined('ECOMMERCEBOYS_STANDALONE')) {
    exit;
}

class EcommerceBoys_KPI_Analytics {

    private $data_file;

    public function __construct() {
        $this->data_file = dirname(__DIR__, 4) . '/data/store_data.json';
    }

    /**
     * [HU19] Retorna los indicadores clave de rendimiento (KPIs) mensuales
     */
    public function get_monthly_kpis() {
        if (!file_exists($this->data_file)) return [];
        $data = json_decode(file_get_contents($this->data_file), true);
        return $data['monthly_kpis'] ?? [];
    }

    /**
     * [HU20] Análisis del Embudo de Conversión (GA4 Enhanced Ecommerce)
     */
    public function get_conversion_funnel_metrics() {
        // Métricas simuladas basadas en tráfico real de tienda barrial mensual
        $catalog_views = 3450;
        $product_views = 2180;
        $cart_adds = 960;
        $checkout_starts = 520;
        $whatsapp_orders = 392;

        return [
            'steps' => [
                [
                    'name' => '1. Visita al Catálogo',
                    'event' => 'view_item_list',
                    'count' => $catalog_views,
                    'pct_from_top' => 100.0,
                    'pct_step_conversion' => round(($product_views / $catalog_views) * 100, 1)
                ],
                [
                    'name' => '2. Vista de Producto / Combo',
                    'event' => 'view_item',
                    'count' => $product_views,
                    'pct_from_top' => round(($product_views / $catalog_views) * 100, 1),
                    'pct_step_conversion' => round(($cart_adds / $product_views) * 100, 1)
                ],
                [
                    'name' => '3. Añadido al Carrito',
                    'event' => 'add_to_cart',
                    'count' => $cart_adds,
                    'pct_from_top' => round(($cart_adds / $catalog_views) * 100, 1),
                    'pct_step_conversion' => round(($checkout_starts / $cart_adds) * 100, 1)
                ],
                [
                    'name' => '4. Inicio de Checkout',
                    'event' => 'begin_checkout',
                    'count' => $checkout_starts,
                    'pct_from_top' => round(($checkout_starts / $catalog_views) * 100, 1),
                    'pct_step_conversion' => round(($whatsapp_orders / $checkout_starts) * 100, 1)
                ],
                [
                    'name' => '5. Pedido Enviado por WhatsApp',
                    'event' => 'purchase_whatsapp',
                    'count' => $whatsapp_orders,
                    'pct_from_top' => round(($whatsapp_orders / $catalog_views) * 100, 1),
                    'pct_step_conversion' => 100.0
                ]
            ],
            'global_conversion_rate' => round(($whatsapp_orders / $catalog_views) * 100, 2),
            'abandonment_at_checkout_pct' => round((($checkout_starts - $whatsapp_orders) / $checkout_starts) * 100, 1),
            'optimization_insights' => [
                'El 44% de los carritos no inician checkout: Se recomienda activar banners de envío gratis en compras > $25.000.',
                'El 75.4% de quienes inician checkout completan el pedido por WhatsApp: Excelente fluidez y baja fricción conversacional.',
                'El 38% del tráfico llega de enlaces con UTM de volantes QR barriales y pauta geolocalizada.'
            ]
        ];
    }

    /**
     * [HU21] Evaluador y simulador de Criterios de Expansión del Radio a 2,0 km
     */
    public function evaluate_expansion_readiness($custom_sla = null, $custom_courier_load = null, $custom_rating = null) {
        $kpis = $this->get_monthly_kpis();
        $eval = $kpis['expansion_evaluation'] ?? [];

        $sla = $custom_sla !== null ? (float)$custom_sla : (float)($eval['current_sla_pct'] ?? 94.2);
        $courier_load = $custom_courier_load !== null ? (float)$custom_courier_load : (float)($eval['current_courier_load_pct'] ?? 62.5);
        $rating = $custom_rating !== null ? (float)$custom_rating : (float)($eval['customer_rating_avg'] ?? 4.82);

        $sla_ok = ($sla >= 90.0);
        $courier_ok = ($courier_load < 75.0);
        $rating_ok = ($rating >= 4.7);

        $passed_criteria = 0;
        if ($sla_ok) $passed_criteria++;
        if ($courier_ok) $passed_criteria++;
        if ($rating_ok) $passed_criteria++;

        if ($passed_criteria === 3) {
            $verdict = 'LISTO_PARA_EXPANSION';
            $badge = 'success';
            $summary = 'La operación cumple todos los requisitos de calidad y capacidad para expandir el radio a 2.0 km.';
        } elseif ($passed_criteria === 2) {
            $verdict = 'EN_OBSERVACION';
            $badge = 'warning';
            $summary = 'Se cumplen 2 de 3 criterios. Se recomienda reforzar la red de mensajería antes de ampliar el radio.';
        } else {
            $verdict = 'NO_APTO';
            $badge = 'danger';
            $summary = 'Riesgo operativo alto. Ampliar la zona degradaría el tiempo de entrega de 45 min en la zona primaria.';
        }

        return [
            'target_radius' => '2.0 km',
            'verdict' => $verdict,
            'badge' => $badge,
            'summary' => $summary,
            'criteria' => [
                [
                    'name' => '1. Cumplimiento de entregas ≤ 45 min (SLA)',
                    'threshold' => '≥ 90.0%',
                    'current' => $sla . '%',
                    'passed' => $sla_ok
                ],
                [
                    'name' => '2. Capacidad de los 3 mensajeros aliados en horas pico',
                    'threshold' => '< 75.0% ocupación',
                    'current' => $courier_load . '%',
                    'passed' => $courier_ok
                ],
                [
                    'name' => '3. Calificación promedio de satisfacción del cliente',
                    'threshold' => '≥ 4.7 / 5.0',
                    'current' => $rating . ' / 5.0',
                    'passed' => $rating_ok
                ]
            ]
        ];
    }
}
