<?php
/**
 * Shipping Zones & Last-Mile Delivery SLAs Module
 * 
 * Implementa:
 * - [HU11] Despacho zona primaria ≤ 45 min (8 SP - Must - S2)
 * - [HU12] Despacho zona secundaria — tarifa plana $3.000 (5 SP - Must - S3)
 * 
 * @package EcommerceBoysStore
 */

if (!defined('ABSPATH') && !defined('ECOMMERCEBOYS_STANDALONE')) {
    exit;
}

class EcommerceBoys_Shipping_Zones {

    private $zones;

    public function __construct() {
        $data_file = dirname(__DIR__, 4) . '/data/store_data.json';
        if (file_exists($data_file)) {
            $data = json_decode(file_get_contents($data_file), true);
            $this->zones = $data['shipping_zones'] ?? [];
        }
    }

    /**
     * Obtiene la configuración de zonas de despacho
     */
    public function get_zones() {
        return $this->zones;
    }

    /**
     * Evalúa y devuelve el costo y SLA de envío según el barrio seleccionado
     */
    public function calculate_shipping($neighborhood, $zone_key = null) {
        if ($zone_key === 'secondary' || $this->is_in_zone('secondary', $neighborhood)) {
            return [
                'zone' => 'secondary',
                'name' => $this->zones['secondary']['name'] ?? 'Zona Secundaria',
                'cost' => (int)($this->zones['secondary']['cost'] ?? 3000),
                'max_time_min' => (int)($this->zones['secondary']['max_time_min'] ?? 60),
                'sla_label' => '45 a 60 minutos',
                'fee_label' => '$3.000 COP (Tarifa Plana)',
                'is_free' => false
            ];
        }

        // Por defecto o asignación explícita: Zona Primaria
        return [
            'zone' => 'primary',
            'name' => $this->zones['primary']['name'] ?? 'Zona Primaria Express',
            'cost' => (int)($this->zones['primary']['cost'] ?? 0),
            'max_time_min' => (int)($this->zones['primary']['max_time_min'] ?? 45),
            'sla_label' => '≤ 45 minutos (Garantizado)',
            'fee_label' => '¡Envío GRATIS!',
            'is_free' => true
        ];
    }

    /**
     * Verifica si un barrio pertenece a una zona específica
     */
    private function is_in_zone($zone_key, $neighborhood) {
        if (empty($neighborhood) || empty($this->zones[$zone_key]['neighborhoods'])) {
            return false;
        }

        foreach ($this->zones[$zone_key]['neighborhoods'] as $nb) {
            if (stripos($neighborhood, trim($nb)) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * [HU11] Verifica cumplimiento de la promesa SLA de 45 min
     */
    public function verify_sla_status($elapsed_minutes, $target_minutes = 45) {
        $pct = ($elapsed_minutes / $target_minutes) * 100;

        if ($elapsed_minutes <= 25) {
            $badge = 'success';
            $text = 'En tiempo óptimo';
        } elseif ($elapsed_minutes <= 35) {
            $badge = 'warning';
            $text = 'Atención: Tiempo intermedio';
        } elseif ($elapsed_minutes <= $target_minutes) {
            $badge = 'warning';
            $text = 'Urgente: Próximo al límite SLA';
        } else {
            $badge = 'danger';
            $text = 'SLA Excedido (> 45 min)';
        }

        return [
            'elapsed' => $elapsed_minutes,
            'target' => $target_minutes,
            'percentage' => min(100, round($pct)),
            'badge' => $badge,
            'status_text' => $text,
            'compliant' => ($elapsed_minutes <= $target_minutes)
        ];
    }
}
