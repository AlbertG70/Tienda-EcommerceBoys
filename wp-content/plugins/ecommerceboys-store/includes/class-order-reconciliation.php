<?php
/**
 * Daily Order Traceability & Cash Reconciliation Module
 * 
 * Implementa:
 * - [HU10] Trazabilidad y conciliación de pedidos (5 SP - Should - S4)
 * 
 * @package EcommerceBoysStore
 */

if (!defined('ABSPATH') && !defined('ECOMMERCEBOYS_STANDALONE')) {
    exit;
}

class EcommerceBoys_Order_Reconciliation {

    private $data_file;

    public function __construct() {
        $this->data_file = dirname(__DIR__, 4) . '/data/store_data.json';
    }

    /**
     * [HU10] Genera la hoja diaria de conciliación de pagos
     */
    public function get_daily_reconciliation_summary() {
        if (!file_exists($this->data_file)) return [];
        $data = json_decode(file_get_contents($this->data_file), true);
        $orders = $data['sample_orders'] ?? [];

        $total_cash = 0;
        $total_nequi = 0;
        $total_wompi = 0;
        $total_fiado = 0;
        $total_reconciled = 0;
        $total_pending_reconciliation = 0;
        $courier_breakdown = [];

        foreach ($orders as $ord) {
            $amt = (int)$ord['total'];
            $method = $ord['payment_method'];
            $is_reconciled = !empty($ord['payment_reconciled']);
            $courier = $ord['courier_name'] ?? 'Sin asignar';

            if ($method === 'efectivo') {
                $total_cash += $amt;
            } elseif ($method === 'wompi') {
                $total_wompi += $amt;
            } elseif ($method === 'fiado') {
                $total_fiado += $amt;
            } else {
                $total_nequi += $amt;
            }

            if ($is_reconciled) {
                $total_reconciled += $amt;
            } else {
                $total_pending_reconciliation += $amt;
            }

            if (!isset($courier_breakdown[$courier])) {
                $courier_breakdown[$courier] = [
                    'name' => $courier,
                    'orders_count' => 0,
                    'cash_collected' => 0,
                    'nequi_collected' => 0,
                    'wompi_prepaid' => 0,
                    'total' => 0
                ];
            }

            $courier_breakdown[$courier]['orders_count']++;
            if ($method === 'efectivo') {
                $courier_breakdown[$courier]['cash_collected'] += $amt;
            } elseif ($method === 'wompi') {
                $courier_breakdown[$courier]['wompi_prepaid'] += $amt;
            } elseif ($method === 'nequi') {
                $courier_breakdown[$courier]['nequi_collected'] += $amt;
            }
            $courier_breakdown[$courier]['total'] += $amt;
        }

        return [
            'total_sales' => $total_cash + $total_nequi + $total_wompi + $total_fiado,
            'total_cash_expected' => $total_cash,
            'total_nequi_transferred' => $total_nequi,
            'total_wompi_prepaid' => $total_wompi,
            'total_fiado' => $total_fiado,
            'total_reconciled' => $total_reconciled,
            'total_pending_reconciliation' => $total_pending_reconciliation,
            'courier_breakdown' => array_values($courier_breakdown),
            'orders' => $orders
        ];
    }

    /**
     * Marca un pedido como conciliado (efectivo ingresado en caja o comprobante Nequi verificado)
     */
    public function toggle_order_reconciliation($order_id) {
        if (!file_exists($this->data_file)) return false;
        $data = json_decode(file_get_contents($this->data_file), true);

        foreach ($data['sample_orders'] as &$ord) {
            if ($ord['id'] === $order_id) {
                $ord['payment_reconciled'] = !$ord['payment_reconciled'];
                file_put_contents($this->data_file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                return $ord['payment_reconciled'];
            }
        }
        return false;
    }
}
