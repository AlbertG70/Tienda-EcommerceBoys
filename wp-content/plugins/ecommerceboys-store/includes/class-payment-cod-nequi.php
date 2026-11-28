<?php
/**
 * Cash on Delivery & Nequi Payment Gateways Module
 * 
 * Implementa:
 * - [HU08] Pago contra entrega (efectivo / Nequi) (5 SP - Must - S2)
 * 
 * @package EcommerceBoysStore
 */

if (!defined('ABSPATH') && !defined('ECOMMERCEBOYS_STANDALONE')) {
    exit;
}

class EcommerceBoys_Payment_COD_Nequi {

    private $nequi_phone;
    private $nequi_qr_url;

    public function __construct() {
        $data_file = dirname(__DIR__, 4) . '/data/store_data.json';
        if (file_exists($data_file)) {
            $data = json_decode(file_get_contents($data_file), true);
            $this->nequi_phone = $data['store']['nequi_phone'] ?? '3001234567';
            $this->nequi_qr_url = $data['store']['nequi_qr_url'] ?? 'assets/img/nequi_qr_tienda.png';
        }
    }

    /**
     * Valida y procesa los datos del método de pago contra entrega
     */
    public function process_payment_selection($method, $total_amount, $paying_with = null) {
        $total = (int)$total_amount;

        if ($method === 'efectivo') {
            $paying_with_int = (int)$paying_with;
            if ($paying_with_int < $total) {
                $paying_with_int = $total; // Pago exacto si no especifica más
            }
            $change_due = $paying_with_int - $total;

            return [
                'method' => 'efectivo',
                'title' => 'Efectivo Contra Entrega',
                'paying_with' => $paying_with_int,
                'change_due' => $change_due,
                'instructions' => sprintf('Pagas en efectivo al recibir. Pagas con $%s COP. El mensajero llevará $%s COP de cambio.', 
                    number_format($paying_with_int), 
                    number_format($change_due)
                ),
                'verified' => false
            ];
        } elseif ($method === 'nequi') {
            return [
                'method' => 'nequi',
                'title' => 'Nequi Contra Entrega',
                'nequi_phone' => $this->nequi_phone,
                'nequi_qr_url' => $this->nequi_qr_url,
                'instructions' => sprintf('Transfiere $%s COP al Nequi %s al recibir tus productos y muéstrale el comprobante digital al mensajero.', 
                    number_format($total), 
                    $this->nequi_phone
                ),
                'verified' => false
            ];
        } elseif ($method === 'fiado') {
            return [
                'method' => 'fiado',
                'title' => 'Mi Cuenta Vecino (Fiado Digital)',
                'instructions' => 'Pago cargado a tu cupo vecino autorizado para corte quincenal (días 15 y 30).',
                'verified' => false
            ];
        } elseif ($method === 'wompi') {
            return [
                'method' => 'wompi',
                'title' => 'Pago en Línea Wompi (Sandbox)',
                'instructions' => 'Pago anticipado procesado mediante pasarela Wompi (Tarjeta, Nequi o PSE).',
                'verified' => false
            ];
        }

        return [
            'method' => 'desconocido',
            'title' => 'Método no válido',
            'error' => 'Seleccione Efectivo, Nequi, Fiado o Wompi'
        ];
    }
}
