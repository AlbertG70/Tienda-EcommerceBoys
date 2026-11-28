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

    public function __construct($data_file = null) {
        $this->data_file = $data_file ?: (dirname(__DIR__, 4) . '/data/store_data.json');
        if (file_exists($this->data_file)) {
            $data = json_decode(file_get_contents($this->data_file), true);
            $this->first_discount = $data['store']['first_purchase_discount'] ?? 5000;
            $this->min_order_amount = $data['store']['first_purchase_min_order'] ?? 25000;
        }
    }

    /**
     * Normaliza números celulares colombianos (ej: 3012345678 -> 573012345678).
     */
    public function normalize_phone($phone): string {
        $digits = preg_replace('/\D/', '', (string)$phone);
        if ($digits === '') {
            return '';
        }
        if (strlen($digits) === 10 && $digits[0] === '3') {
            return '57' . $digits;
        }
        return $digits;
    }

    /**
     * Verifica si un cliente ya redimió un cupón de primera compra.
     */
    public function has_redeemed_first_purchase_coupon($phone_number): bool {
        $norm = $this->normalize_phone($phone_number);
        if ($norm === '' || !file_exists($this->data_file)) {
            return false;
        }
        $data = function_exists('ecommerceboys_load_store_data')
            ? ecommerceboys_load_store_data($this->data_file)
            : (json_decode(file_get_contents($this->data_file), true) ?: []);

        $redeemed = $data['redeemed_coupons'] ?? [];
        if (isset($redeemed[$norm])) {
            return true;
        }

        foreach (($data['sample_orders'] ?? []) as $ord) {
            $ord_phone = $this->normalize_phone($ord['customer_phone'] ?? '');
            if ($ord_phone === $norm && !empty($ord['coupon_applied'])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Registra la redención de un cupón para evitar doble uso en servidor.
     */
    public function mark_coupon_redeemed($phone_number, $coupon_code, $order_id): void {
        $norm = $this->normalize_phone($phone_number);
        if ($norm === '' || !file_exists($this->data_file)) {
            return;
        }
        $data = function_exists('ecommerceboys_load_store_data')
            ? ecommerceboys_load_store_data($this->data_file)
            : (json_decode(file_get_contents($this->data_file), true) ?: []);

        if (!isset($data['redeemed_coupons']) || !is_array($data['redeemed_coupons'])) {
            $data['redeemed_coupons'] = [];
        }
        $data['redeemed_coupons'][$norm] = [
            'coupon' => strtoupper(trim((string)$coupon_code)),
            'order_id' => (string)$order_id,
            'redeemed_at' => date('c'),
        ];
        if (function_exists('ecommerceboys_save_store_data')) {
            ecommerceboys_save_store_data($this->data_file, $data);
        } else {
            file_put_contents($this->data_file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }

    /**
     * [HU17] Validación y aplicación de cupón de primera compra ($5.000 COP)
     */
    public function apply_coupon($coupon_code, $cart_subtotal, $customer_phone = null) {
        $code = strtoupper(trim((string)$coupon_code));
        $valid_codes = ['PRIMERACOMPRA5K', 'BIENVENIDA5K', 'VECINO5K'];

        if (!in_array($code, $valid_codes, true)) {
            return [
                'valid' => false,
                'discount' => 0,
                'message' => 'El código ingresado no es válido o ya caducó.'
            ];
        }

        if ($customer_phone !== null && trim((string)$customer_phone) !== '' && $this->has_redeemed_first_purchase_coupon($customer_phone)) {
            return [
                'valid' => false,
                'discount' => 0,
                'message' => 'Este número de WhatsApp ya utilizó el beneficio de primera compra.'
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
        return (int)floor(max(0, (int)$total_order_amount) / $this->points_ratio);
    }

    /**
     * [HU18] Consulta real y persistente de saldo de puntos por número de WhatsApp
     */
    public function get_customer_points($phone_number) {
        $norm = $this->normalize_phone($phone_number);
        $points = 0;
        $customer_name = '';

        if ($norm !== '' && file_exists($this->data_file)) {
            $data = function_exists('ecommerceboys_load_store_data')
                ? ecommerceboys_load_store_data($this->data_file)
                : (json_decode(file_get_contents($this->data_file), true) ?: []);

            if (isset($data['loyalty_accounts'][$norm])) {
                $points = (int)($data['loyalty_accounts'][$norm]['points'] ?? 0);
                $customer_name = (string)($data['loyalty_accounts'][$norm]['name'] ?? '');
            } else {
                // Calcular histórico desde pedidos previos si existen para ese teléfono
                foreach (($data['sample_orders'] ?? []) as $ord) {
                    if ($this->normalize_phone($ord['customer_phone'] ?? '') === $norm) {
                        $points += (int)($ord['points_earned'] ?? $this->calculate_points_earned($ord['total'] ?? 0));
                        if ($customer_name === '' && !empty($ord['customer_name'])) {
                            $customer_name = (string)$ord['customer_name'];
                        }
                    }
                }
            }
        }

        return [
            'phone' => $phone_number,
            'normalized_phone' => $norm,
            'customer_name' => $customer_name,
            'points' => $points,
            'available_rewards' => $this->get_redemption_catalog($points)
        ];
    }

    /**
     * Acredita puntos reales al saldo del cliente en `store_data.json`.
     */
    public function credit_customer_points($phone_number, string $customer_name, int $points_to_add): int {
        $norm = $this->normalize_phone($phone_number);
        if ($norm === '' || $points_to_add <= 0 || !file_exists($this->data_file)) {
            return 0;
        }
        $data = function_exists('ecommerceboys_load_store_data')
            ? ecommerceboys_load_store_data($this->data_file)
            : (json_decode(file_get_contents($this->data_file), true) ?: []);

        if (!isset($data['loyalty_accounts']) || !is_array($data['loyalty_accounts'])) {
            $data['loyalty_accounts'] = [];
        }
        $current = (int)($data['loyalty_accounts'][$norm]['points'] ?? 0);
        $new_total = $current + $points_to_add;
        $data['loyalty_accounts'][$norm] = [
            'phone' => $norm,
            'name' => $customer_name ?: ($data['loyalty_accounts'][$norm]['name'] ?? 'Vecino'),
            'points' => $new_total,
            'updated_at' => date('c'),
        ];

        if (function_exists('ecommerceboys_save_store_data')) {
            ecommerceboys_save_store_data($this->data_file, $data);
        } else {
            file_put_contents($this->data_file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        return $new_total;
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
