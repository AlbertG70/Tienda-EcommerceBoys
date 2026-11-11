<?php
/**
 * Family Combos & Categories Management Module
 * 
 * Implementa:
 * - [HU03] Categorías y combos familiares (5 SP - Should - S1)
 * 
 * @package EcommerceBoysStore
 */

if (!defined('ABSPATH') && !defined('ECOMMERCEBOYS_STANDALONE')) {
    exit;
}

class EcommerceBoys_Family_Combos {

    private $data_file;

    public function __construct() {
        $this->data_file = dirname(__DIR__, 4) . '/data/store_data.json';
    }

    /**
     * Obtiene todos los combos familiares activos con cálculo de ahorro
     */
    public function get_active_combos() {
        if (!file_exists($this->data_file)) return [];
        $data = json_decode(file_get_contents($this->data_file), true);
        $combos = [];

        foreach ($data['products'] as $product) {
            if (!empty($product['is_combo'])) {
                $savings_amount = ($product['original_price'] ?? $product['price']) - $product['price'];
                $savings_pct = ($product['original_price'] > 0) 
                    ? round(($savings_amount / $product['original_price']) * 100) 
                    : 0;

                $product['savings_amount'] = $savings_amount;
                $product['savings_pct'] = $savings_pct;
                $product['savings_badge'] = sprintf('Ahorras $%s COP (-%d%%)', number_format($savings_amount), $savings_pct);
                $combos[] = $product;
            }
        }

        return $combos;
    }

    /**
     * Valida y calcula el ahorro total del carrito proveniente de combos familiares
     */
    public function calculate_cart_combo_savings($cart_items) {
        $total_combo_savings = 0;
        $combos = $this->get_active_combos();
        $combo_map = [];
        foreach ($combos as $c) {
            $combo_map[$c['id']] = $c;
        }

        foreach ($cart_items as $item) {
            if (isset($combo_map[$item['id']])) {
                $c = $combo_map[$item['id']];
                $total_combo_savings += ($c['savings_amount'] * (int)$item['qty']);
            }
        }

        return $total_combo_savings;
    }
}
