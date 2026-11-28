<?php
/**
 * WhatsApp Order & Automated Response Templates Module
 * 
 * Implementa:
 * - [HU06] Pedido por WhatsApp desde el catálogo (8 SP - Must - S2)
 * - [HU07] Confirmación del pedido (5 SP - Must - S2)
 * - [HU09] Plantillas de respuesta automática (3 SP - Should - S2)
 * 
 * @package EcommerceBoysStore
 */

if (!defined('ABSPATH') && !defined('ECOMMERCEBOYS_STANDALONE')) {
    exit;
}

class EcommerceBoys_WhatsApp_Order {

    private $data_file;
    private $store_whatsapp;

    public function __construct() {
        $this->data_file = dirname(__DIR__, 4) . '/data/store_data.json';
        $this->load_store_info();
    }

    private function load_store_info() {
        if (file_exists($this->data_file)) {
            $data = json_decode(file_get_contents($this->data_file), true);
            $this->store_whatsapp = $data['store']['whatsapp_phone'] ?? '573001234567';
        }
    }

    /**
     * [HU06] Estructura el mensaje y URL de checkout para WhatsApp
     */
    public function create_whatsapp_checkout_url($order_data) {
        $msg = $this->build_whatsapp_message_text($order_data);
        $encoded_msg = rawurlencode($msg);
        return [
            'raw_message' => $msg,
            'whatsapp_url' => "https://wa.me/{$this->store_whatsapp}?text={$encoded_msg}",
            'order_id' => $order_data['id']
        ];
    }

    /**
     * Formatea el texto estructurado del pedido para el chat de WhatsApp
     */
    public function build_whatsapp_message_text($order) {
        $id = $order['id'];
        $cliente = $order['customer_name'] ?? 'Cliente';
        $telefono = $order['customer_phone'] ?? '';
        $barrio = $order['neighborhood'] ?? '';
        $direccion = $order['address'] ?? '';
        $notas = !empty($order['notes']) ? "\n📝 *Notas:* " . $order['notes'] : '';

        $zona_texto = ($order['zone'] === 'secondary') 
            ? "Zona Secundaria ($3.000 COP flete - 45-60 min)" 
            : "Zona Primaria Express (≤ 45 min - Envío GRATIS)";

        $metodo_pago = ($order['payment_method'] === 'nequi')
            ? "📱 Nequi (Al recibir)"
            : sprintf("💵 Efectivo (Paga con: $%s | Cambio a llevar: $%s)", 
                number_format($order['payment_details']['paying_with'] ?? $order['total']),
                number_format($order['payment_details']['change_due'] ?? 0)
            );

        $lineas_items = [];
        foreach ($order['items'] as $it) {
            $lineas_items[] = sprintf("  • %dx %s — $%s COP", 
                $it['qty'], 
                $it['name'], 
                number_format($it['price'] * $it['qty'])
            );
        }
        $items_str = implode("\n", $lineas_items);

        $descuento_str = ($order['discount'] > 0)
            ? sprintf("\n🎟️ *Descuento (%s):* -$%s COP", $order['coupon_applied'] ?? 'Cupón', number_format($order['discount']))
            : "";

        $puntos_str = (!empty($order['points_earned'])) 
            ? sprintf("\n⭐ *Puntos Ganados:* +%d pts", $order['points_earned'])
            : "";

        $text = "🛒 *NUEVO PEDIDO TIENDA ECOMMERCEBOYS* 🛒\n";
        $text .= "═══════════════════════\n";
        $text .= "🔖 *Pedido:* `{$id}`\n";
        $text .= "👤 *Cliente:* {$cliente}\n";
        $text .= "📞 *WhatsApp:* {$telefono}\n";
        $text .= "📍 *Dirección:* {$direccion} ({$barrio})\n";
        $text .= "🛵 *Cobertura:* {$zona_texto}{$notas}\n";
        $text .= "═══════════════════════\n";
        $text .= "📦 *PRODUCTOS SOLICITADOS:*\n{$items_str}\n";
        $text .= "═══════════════════════\n";
        $text .= sprintf("Subtotal: $%s COP\n", number_format($order['subtotal']));
        $text .= sprintf("Envío: $%s COP", number_format($order['shipping_fee']));
        $text .= "{$descuento_str}\n";
        $text .= "━━━━━━━━━━━━━━━━━━━━━━━\n";
        $text .= sprintf("💰 *TOTAL A PAGAR: $%s COP*\n", number_format($order['total']));
        $text .= "💳 *Método:* {$metodo_pago}{$puntos_str}\n";
        $text .= "═══════════════════════\n";
        $text .= "¡Hola Tienda EcommerceBoys! Acabo de armar este pedido en el catálogo web. ¿Me confirman recepción y tiempo de entrega? ¡Gracias!";

        return $text;
    }

    /**
     * [HU07] Registro y Confirmación del Pedido
     */
    public function register_and_confirm_order($order_payload) {
        if (!file_exists($this->data_file)) return false;
        $data = json_decode(file_get_contents($this->data_file), true);

        // Generación de ID correlativo
        $timestamp_num = date('dHi');
        $order_id = 'EB-' . date('ym') . '-' . substr(str_shuffle('0123456789'), 0, 3);
        $order_payload['id'] = $order_id;
        $order_payload['timestamp'] = date('c');
        $order_payload['status'] = 'in_preparation';
        $order_payload['elapsed_minutes'] = 0;
        $order_payload['target_minutes'] = ($order_payload['zone'] === 'secondary') ? 60 : 45;
        $order_payload['packaging_cost'] = 800; // [HU14]
        $order_payload['payment_reconciled'] = false; // [HU10]

        // Cálculo de puntos [HU18]: 1 punto por cada $1.000 COP
        $order_payload['points_earned'] = (int)floor($order_payload['total'] / 1000);

        // Descontar inventario [HU05]
        require_once __DIR__ . '/class-loyverse-pos.php';
        $pos = new EcommerceBoys_Loyverse_POS();
        $pos->deduct_stock_on_order($order_payload['items']);

        // Insertar en listado de pedidos
        array_unshift($data['sample_orders'], $order_payload);

        file_put_contents($this->data_file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // [HU20] Registrar evento de compra server-side en GA4 (Measurement Protocol + telemetría local)
        require_once __DIR__ . '/class-ga4-analytics.php';
        $ga4 = new EcommerceBoys_GA4_Analytics($this->data_file);
        $ga4_items = array_map(function ($it) {
            return [
                'item_id' => $it['id'] ?? '',
                'item_name' => $it['name'] ?? '',
                'price' => (float)($it['price'] ?? 0),
                'quantity' => (int)($it['qty'] ?? 1)
            ];
        }, $order_payload['items'] ?? []);
        $ga4->record_event([
            'event_name' => 'purchase',
            'client_id' => 'wa_srv.' . preg_replace('/\D/', '', (string)($order_payload['customer_phone'] ?? '0')),
            'session_id' => 'srv_' . date('YmdH'),
            'page_path' => '/api/whatsapp-order',
            'params' => [
                'transaction_id' => $order_id,
                'value' => (float)($order_payload['total'] ?? 0),
                'shipping' => (float)($order_payload['shipping_fee'] ?? 0),
                'discount' => (float)($order_payload['discount'] ?? 0),
                'coupon' => $order_payload['coupon_applied'] ?? null,
                'currency' => 'COP',
                'payment_type' => $order_payload['payment_method'] ?? 'efectivo',
                'shipping_tier' => $order_payload['zone'] ?? 'primary',
                'source_channel' => 'whatsapp_server',
                'items' => $ga4_items
            ]
        ], true);

        $checkout_res = $this->create_whatsapp_checkout_url($order_payload);
        return [
            'success' => true,
            'order' => $order_payload,
            'whatsapp_url' => $checkout_res['whatsapp_url'],
            'raw_message' => $checkout_res['raw_message']
        ];
    }

    /**
     * [HU09] Plantillas de Respuesta Automática para WhatsApp Business
     */
    public function get_automated_templates() {
        return [
            'T1_RECIBIDO' => [
                'id' => 'T1_RECIBIDO',
                'stage' => 'Pedido Recibido',
                'title' => '1. Confirmación de Recepción y Alistamiento',
                'template' => "¡Hola {cliente}! 👋 Hemos recibido tu pedido *{id_pedido}* en *Tienda EcommerceBoys*.\n\nYa lo estamos empacando con mucho cuidado. 🛒 Tu tiempo estimado de entrega es de *{tiempo_est}*. Te avisaremos cuando el mensajero salga hacia tu dirección: {direccion}. ¡Gracias por preferirnos!"
            ],
            'T2_ASIGNADO' => [
                'id' => 'T2_ASIGNADO',
                'stage' => 'Mensajero Asignado',
                'title' => '2. Mensajero Asignado y Hoja de Ruta',
                'template' => "Hola {cliente}, tu pedido *{id_pedido}* fue asignado a nuestro mensajero aliado *{mensajero}* ({vehiculo}). Estará saliendo en breve hacia tu casa. 🛵💨"
            ],
            'T3_EN_CAMINO' => [
                'id' => 'T3_EN_CAMINO',
                'stage' => 'En Camino',
                'title' => '3. Pedido en Despacho Express',
                'template' => "¡{cliente}, tu pedido va en camino! 🚀 {mensajero} se dirige a {direccion}. Por favor mantén a mano tu medio de pago ({metodo_pago}). Tiempo estimado de llegada: 10-15 minutos."
            ],
            'T4_EN_PUERTA' => [
                'id' => 'T4_EN_PUERTA',
                'stage' => 'En Puerta',
                'title' => '4. Mensajero en la Puerta del Cliente',
                'template' => "¡Llegamos! 🔔 Nuestro mensajero *{mensajero}* está afuera de tu dirección ({direccion}).\n\nTotal a cancelar: *$" . "{total} COP* ({detalle_pago})."
            ],
            'T5_COMPLETADO' => [
                'id' => 'T5_COMPLETADO',
                'stage' => 'Entrega Completada',
                'title' => '5. Agradecimiento y Acumulación de Puntos',
                'template' => "¡Pedido *{id_pedido}* entregado con éxito! 🎉 Muchas gracias por apoyar el comercio de tu barrio con *Tienda EcommerceBoys*.\n\n⭐ Has acumulado *{puntos} puntos* en tu cuenta WhatsApp. ¿Qué tal estuvo nuestro servicio hoy? Califícanos del 1 al 5 respondiendo a este mensaje. ¡Feliz día!"
            ]
        ];
    }

    /**
     * Renderiza una plantilla con los datos dinámicos del pedido
     */
    public function render_template($template_id, $order) {
        $templates = $this->get_automated_templates();
        if (!isset($templates[$template_id])) return '';

        $text = $templates[$template_id]['template'];

        $substitutions = [
            '{cliente}' => $order['customer_name'] ?? 'Vecino(a)',
            '{id_pedido}' => $order['id'] ?? '#EB-000',
            '{direccion}' => $order['address'] ?? 'tu dirección',
            '{barrio}' => $order['neighborhood'] ?? '',
            '{total}' => number_format($order['total'] ?? 0),
            '{tiempo_est}' => ($order['zone'] === 'secondary') ? '45 a 60 minutos' : '≤ 45 minutos',
            '{mensajero}' => $order['courier_name'] ?? 'nuestro mensajero aliado',
            '{vehiculo}' => 'Moto Aliada',
            '{metodo_pago}' => ($order['payment_method'] === 'nequi') ? 'Nequi' : 'Efectivo',
            '{detalle_pago}' => ($order['payment_method'] === 'nequi') 
                ? 'Transferir a Nequi: 300 123 4567' 
                : sprintf('Lleva cambio de $%s COP', number_format($order['payment_details']['change_due'] ?? 0)),
            '{puntos}' => $order['points_earned'] ?? (int)floor(($order['total'] ?? 0) / 1000)
        ];

        return str_replace(array_keys($substitutions), array_values($substitutions), $text);
    }
}
