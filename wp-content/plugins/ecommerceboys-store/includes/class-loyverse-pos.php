<?php
/**
 * Loyverse POS & Digital Inventory Integration Module
 * 
 * Implementa:
 * - [HU01] POS Loyverse e inventario digital (8 SP - Must - S1)
 * - [HU04] Paridad de precios con el mostrador (3 SP - Must - S1)
 * - [HU05] Sincronización de disponibilidad (5 SP - Should - S1)
 * 
 * @package EcommerceBoysStore
 */

if (!defined('ABSPATH') && !defined('ECOMMERCEBOYS_STANDALONE')) {
    exit;
}

class EcommerceBoys_Loyverse_POS {

    private $api_token;
    private $store_id;
    private $api_base_url = 'https://api.loyverse.com/v1.0';
    private $data_file;

    public function __construct() {
        $this->data_file = dirname(__DIR__, 4) . '/data/store_data.json';
        $this->load_config();
    }

    private function load_config() {
        if (file_exists($this->data_file)) {
            $data = json_decode(file_get_contents($this->data_file), true);
            $this->api_token = $data['store']['loyverse_api_token'] ?? 'demo_loyverse_token';
            $this->store_id = $data['store']['loyverse_store_id'] ?? 'STORE-BARRANQUILLA-01';
        }
    }

    /**
     * [HU01] Sincronización bidireccional de inventario con Loyverse POS
     * Permite sincronizar stock físico vs catálogo digital
     */
    public function sync_inventory($force_demo = false) {
        $sync_log = [
            'timestamp' => date('c'),
            'store_id' => $this->store_id,
            'source' => 'Loyverse POS API',
            'status' => 'success',
            'items_updated' => 0,
            'discrepancies_detected' => 0,
            'log' => []
        ];

        if (!file_exists($this->data_file)) {
            $sync_log['status'] = 'error';
            $sync_log['message'] = 'Archivo de base de datos no encontrado';
            return $sync_log;
        }

        $store_data = json_decode(file_get_contents($this->data_file), true);
        $products = &$store_data['products'];

        // En producción se realiza cURL a $this->api_base_url . '/items' y '/inventory'
        // Simulación o procesamiento de respuesta Loyverse
        foreach ($products as &$p) {
            $sync_log['items_updated']++;
            // [HU04] Verificación de paridad de precios
            if (!isset($p['counter_price']) || $p['counter_price'] !== $p['price']) {
                $sync_log['discrepancies_detected']++;
                $sync_log['log'][] = sprintf(
                    'Corrección de paridad en %s: precio web ($%s) ajustado al mostrador ($%s)',
                    $p['name'],
                    number_format($p['price']),
                    number_format($p['counter_price'] ?? $p['price'])
                );
                $p['price'] = $p['counter_price'] ?? $p['price'];
            }

            // [HU05] Sincronización de disponibilidad
            $p['stock_status'] = $this->determine_stock_status($p['stock']);
        }

        file_put_contents($this->data_file, json_encode($store_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return $sync_log;
    }

    /**
     * [HU04] Auditoría de Paridad de Precios con el mostrador
     */
    public function audit_price_parity() {
        if (!file_exists($this->data_file)) return [];
        $data = json_decode(file_get_contents($this->data_file), true);
        $results = [];

        foreach ($data['products'] as $prod) {
            $web_price = (int)$prod['price'];
            $counter_price = (int)($prod['counter_price'] ?? $prod['price']);
            $is_parity = ($web_price === $counter_price);

            $results[] = [
                'id' => $prod['id'],
                'sku' => $prod['sku'],
                'name' => $prod['name'],
                'category' => $prod['category'],
                'web_price' => $web_price,
                'counter_price' => $counter_price,
                'difference' => $web_price - $counter_price,
                'in_parity' => $is_parity,
                'status_badge' => $is_parity ? 'PARIDAD 100%' : 'DESFASE DETECTADO'
            ];
        }

        return $results;
    }

    /**
     * [HU05] Determinación de semáforo de disponibilidad
     */
    public function determine_stock_status($stock_quantity) {
        $qty = (int)$stock_quantity;
        if ($qty <= 0) {
            return [
                'code' => 'out_of_stock',
                'label' => 'Agotado',
                'badge_class' => 'badge-danger',
                'purchasable' => false
            ];
        } elseif ($qty <= 3) {
            return [
                'code' => 'low_stock',
                'label' => sprintf('¡Últimas %d unidades!', $qty),
                'badge_class' => 'badge-warning',
                'purchasable' => true
            ];
        } else {
            return [
                'code' => 'in_stock',
                'label' => 'Disponible',
                'badge_class' => 'badge-success',
                'purchasable' => true
            ];
        }
    }

    /**
     * Actualiza stock tras confirmación de pedido
     */
    public function deduct_stock_on_order($order_items) {
        if (!file_exists($this->data_file)) return false;
        $store_data = json_decode(file_get_contents($this->data_file), true);

        foreach ($order_items as $order_item) {
            foreach ($store_data['products'] as &$p) {
                if ($p['id'] === $order_item['id']) {
                    $p['stock'] = max(0, $p['stock'] - (int)$order_item['qty']);
                    $p['stock_status'] = $this->determine_stock_status($p['stock']);
                }
            }
        }

        file_put_contents($this->data_file, json_encode($store_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return true;
    }
}
