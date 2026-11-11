<?php
/**
 * Courier Fleet Dispatch & Standardized Packaging Module
 * 
 * Implementa:
 * - [HU13] Red de 3 mensajeros aliados independientes (5 SP - Should - S3)
 * - [HU14] Empaques estandarizados ($800/pedido) (3 SP - Should - S3)
 * 
 * @package EcommerceBoysStore
 */

if (!defined('ABSPATH') && !defined('ECOMMERCEBOYS_STANDALONE')) {
    exit;
}

class EcommerceBoys_Courier_Dispatch {

    private $data_file;
    private $packaging_cost_unit = 800; // [HU14] $800 COP por pedido

    public function __construct() {
        $this->data_file = dirname(__DIR__, 4) . '/data/store_data.json';
        if (file_exists($this->data_file)) {
            $data = json_decode(file_get_contents($this->data_file), true);
            $this->packaging_cost_unit = $data['store']['packaging_cost_unit'] ?? 800;
        }
    }

    /**
     * [HU13] Lista los 3 mensajeros aliados independientes
     */
    public function get_couriers() {
        if (!file_exists($this->data_file)) return [];
        $data = json_decode(file_get_contents($this->data_file), true);
        return $data['couriers'] ?? [];
    }

    /**
     * [HU13] Asigna un pedido a uno de los 3 mensajeros aliados y actualiza estado
     */
    public function assign_courier_to_order($order_id, $courier_id) {
        if (!file_exists($this->data_file)) return false;
        $data = json_decode(file_get_contents($this->data_file), true);

        $courier_found = null;
        foreach ($data['couriers'] as &$c) {
            if ($c['id'] === $courier_id) {
                $c['active_deliveries']++;
                $courier_found = $c;
            }
        }

        $order_found = null;
        foreach ($data['sample_orders'] as &$ord) {
            if ($ord['id'] === $order_id) {
                $ord['courier_id'] = $courier_id;
                $ord['courier_name'] = $courier_found['name'] ?? 'Mensajero Asignado';
                $ord['status'] = 'out_for_delivery';
                $order_found = $ord;
                break;
            }
        }

        file_put_contents($this->data_file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return [
            'success' => true,
            'order' => $order_found,
            'courier' => $courier_found,
            'whatsapp_dispatch_url' => $this->generate_courier_whatsapp_sheet($order_found, $courier_found)
        ];
    }

    /**
     * [HU13] Genera hoja de ruta digital para enviar al WhatsApp del mensajero
     */
    public function generate_courier_whatsapp_sheet($order, $courier) {
        if (!$order || !$courier) return '';

        $phone = $courier['phone'] ?? '';
        $cliente = $order['customer_name'] ?? 'Cliente';
        $dir = $order['address'] ?? '';
        $barrio = $order['neighborhood'] ?? '';
        $id = $order['id'] ?? '';
        $tel_cliente = $order['customer_phone'] ?? '';
        $total = number_format($order['total'] ?? 0);

        $pago_info = ($order['payment_method'] === 'nequi') 
            ? "📱 NEQUI: Verificar comprobante por $" . $total . " COP"
            : sprintf("💵 EFECTIVO: Cobrar $%s COP (Llevar cambio de $%s COP)", 
                $total, 
                number_format($order['payment_details']['change_due'] ?? 0)
              );

        $msg = "🛵 *HOJA DE RUTA — MENSAJERO ALIADO* 🛵\n";
        $msg .= "Hola {$courier['name']}, tienes asignado el pedido:\n";
        $msg .= "🔖 *Pedido:* `{$id}`\n";
        $msg .= "👤 *Cliente:* {$cliente} (Tel: {$tel_cliente})\n";
        $msg .= "📍 *Dirección:* {$dir} - Barrio: {$barrio}\n";
        $msg .= "💰 *Cobro:* {$pago_info}\n";
        if (!empty($order['notes'])) {
            $msg .= "📝 *Nota Cliente:* {$order['notes']}\n";
        }
        $msg .= "📦 *Checklist Empaque:* Verificado conforme norma $800/pedido\n";
        $msg .= "¡Maneja con precaución y avísanos al entregar!";

        return "https://wa.me/{$phone}?text=" . rawurlencode($msg);
    }

    /**
     * [HU14] Checklist operativo de embalaje estandarizado
     */
    public function get_packaging_checklist() {
        return [
            'unit_cost_cop' => $this->packaging_cost_unit,
            'rules' => [
                '1. Separación estricta: Productos de aseo/químicos en bolsa sellada aparte de alimentos.',
                '2. Protección de frágiles: Huevos, botellas de vidrio y galletas en la parte superior.',
                '3. Cadena de frío: Lácteos y carnes frías empacados de último justo antes de la salida.',
                '4. Sellado de seguridad: Cinta de garantía con logotipo de Tienda EcommerceBoys.',
                '5. Gasto asignado: $800 COP cargado automáticamente al costo operativo del pedido.'
            ]
        ];
    }
}
