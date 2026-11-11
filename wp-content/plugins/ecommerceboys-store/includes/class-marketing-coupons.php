<?php
/**
 * Marketing Incentives & WhatsApp Loyalty Points Module
 * 
 * Implementa:
 * - [HU17] Incentivo de $5.000 en primera compra (3 SP - Must - S3)
 * - [HU18] Programa de puntos por WhatsApp (8 SP - Could - S4)
 * 
 * @package EcommerceBoysStore
 */

if (!defined('ABSPATH') && !defined('ECOMMERCEBOYS_STANDALONE')) {
    exit;
}

class EcommerceBoys_Marketing_Coupons {

    private $first_discount = 5000;
    private $min_order_amount = 25000;
    private $points_ratio = 1000; // 1 punto por cada $1.000 COP
    private $data_file;

    public function __construct() {
        $this->data_file = dirname(__DIR__, 4) . '/data/store_data.json';
        if (file_exists($this->data_file)) {
            $data = json_decode(file_get_contents($this->data_file), true);
            $this->first_discount = $data['store']['first_purchase_discount'] ?? 5000;
            $this->min_order_amount = $data['store']['first_purchase_min_order'] ?? 25000;
        }
    }

    /**
     * [HU17] Validación y aplicación de cupón de primera compra ($5.000 COP)
     */
    public function apply_coupon($coupon_code, $cart_subtotal, $customer_phone = null) {
        $code = strtoupper(trim($coupon_code));
        $valid_codes = ['PRIMERACOMPRA5K', 'BIENVENIDA5K', 'VECINO5K'];

        if (!in_array($code, $valid_codes)) {
            return [
                'valid' => false,
                'discount' => 0,
                'message' => 'El código ingresado no es válido o ya caducó.'
            ];
        }

        if ($cart_subtotal < $this->min_order_amount) {
            return [
                'valid' => false,
                'discount' => 0,
                'message' => sprintf('Este cupón requiere una compra mínima de $%s COP (Subtotal actual: $%s COP).',
                    number_format($this->min_order_amount),
                    number_format($cart_subtotal)
                )
            ];
        }

        return [
            'valid' => true,
            'code' => $code,
            'discount' => $this->first_discount,
            'message' => sprintf('¡Felicidades! Se ha aplicado un descuento de $%s COP a tu primera compra.', 
                number_format($this->first_discount)
            )
        ];
    }

    /**
     * [HU18] Cálculo de puntos ganados por compra
     */
    public function calculate_points_earned($total_order_amount) {
        return (int)floor($total_order_amount / $this->points_ratio);
    }

    /**
     * [HU18] Consulta simulada de saldo de puntos por número de WhatsApp
     */
    public function get_customer_points($phone_number) {
        // En una tienda de barrio, el celular es la llave del cliente
        $clean_phone = preg_replace('/\D/', '', $phone_number);
        $seed = !empty($clean_phone) ? (int)substr($clean_phone, -4) : 45;
        $mock_points = ($seed % 150) + 15; // Genera entre 15 y 165 puntos

        return [
            'phone' => $phone_number,
            'points' => $mock_points,
            'available_rewards' => $this->get_redemption_catalog($mock_points)
        ];
    }

    /**
     * Catálogo de recompensas canjeables por puntos
     */
    public function get_redemption_catalog($current_points = 0) {
        $rewards = [
            [
                'id' => 'REWARD-25',
                'points_needed' => 25,
                'title' => 'Descuento de $1.500 COP en tu orden',
                'discount_value' => 1500,
                'unlocked' => ($current_points >= 25)
            ],
            [
                'id' => 'REWARD-50',
                'points_needed' => 50,
                'title' => 'Descuento de $3.500 COP en tu orden',
                'discount_value' => 3500,
                'unlocked' => ($current_points >= 50)
            ],
            [
                'id' => 'REWARD-100',
                'points_needed' => 100,
                'title' => 'Descuento de $8.000 COP o Gaseosa 1.5L Gratis',
                'discount_value' => 8000,
                'unlocked' => ($current_points >= 100)
            ]
        ];
        return $rewards;
    }
}
