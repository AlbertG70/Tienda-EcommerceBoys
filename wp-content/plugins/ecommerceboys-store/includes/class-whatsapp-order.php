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

        if ($order['payment_method'] === 'nequi') {
            $metodo_pago = "📱 Nequi (Al recibir)";
        } elseif ($order['payment_method'] === 'fiado') {
            $metodo_pago = "🤝 Mi Cuenta Vecino (Fiado Digital - Corte 15/30)";
        } elseif ($order['payment_method'] === 'wompi') {
            $w_status = strtoupper((string)($order['payment_status'] ?? 'PENDING'));
            $metodo_pago = ($w_status === 'APPROVED')
                ? "💳 Wompi Online (PAGADO POR ADELANTADO ✓)"
                : "💳 Wompi Online (Pago en validación)";
        } else {
            $metodo_pago = sprintf("💵 Efectivo (Paga con: $%s | Cambio a llevar: $%s)", 
                number_format($order['payment_details']['paying_with'] ?? $order['total']),
                number_format($order['payment_details']['change_due'] ?? 0)
            );
        }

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

        $text = "🛒 *NUEVO PEDIDO TIENDA LOS DUQUES* 🛒\n";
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
        $text .= "¡Hola Tienda Los Duques! Acabo de armar este pedido en el catálogo web. ¿Me confirman recepción y tiempo de entrega? ¡Gracias!";

        return $text;
    }

    /**
     * Valida precios, stock, cupones, fiado y consentimiento Habeas Data en servidor,
     * registra el pedido de forma atómica y genera la sesión Wompi Sandbox si aplica.
     */
    public function validate_and_register_public_order(array $input): array {
        if (!file_exists($this->data_file)) {
            return ['success' => false, 'http_code' => 500, 'message' => 'Base de datos de la tienda no disponible.'];
        }

        if (empty($input['habeas_accepted'])) {
            return [
                'success' => false,
                'http_code' => 422,
                'message' => 'Debes aceptar la Política de Tratamiento de Datos Personales (Ley 1581 de 2012) y los Términos y Condiciones (Ley 1480 de 2011).'
            ];
        }

        $customer_name = trim((string)($input['customer_name'] ?? ''));
        $customer_phone = trim((string)($input['customer_phone'] ?? ''));
        $address = trim((string)($input['address'] ?? ''));
        $neighborhood = trim((string)($input['neighborhood'] ?? ''));
        $notes = substr(trim((string)($input['notes'] ?? '')), 0, 240);
        $zone = (($input['zone'] ?? 'primary') === 'secondary') ? 'secondary' : 'primary';
        $payment_method = strtolower(trim((string)($input['payment_method'] ?? 'efectivo')));
        if (!in_array($payment_method, ['efectivo', 'nequi', 'fiado', 'wompi'], true)) {
            return ['success' => false, 'http_code' => 422, 'message' => 'Método de pago no permitido.'];
        }

        if ($customer_name === '' || $customer_phone === '' || $address === '') {
            return ['success' => false, 'http_code' => 422, 'message' => 'Nombre, teléfono WhatsApp y dirección exacta son obligatorios.'];
        }

        $raw_items = $input['items'] ?? [];
        if (!is_array($raw_items) || empty($raw_items)) {
            return ['success' => false, 'http_code' => 422, 'message' => 'La canasta está vacía.'];
        }

        $data = function_exists('ecommerceboys_load_store_data')
            ? ecommerceboys_load_store_data($this->data_file)
            : (json_decode(file_get_contents($this->data_file), true) ?: []);

        $products_by_id = [];
        foreach (($data['products'] ?? []) as $p) {
            $products_by_id[$p['id']] = $p;
        }

        // Recalcular ítems y precios exclusivamente desde el catálogo del servidor
        $validated_items = [];
        $subtotal = 0;
        foreach ($raw_items as $req_item) {
            if (!is_array($req_item)) continue;
            $pid = (string)($req_item['id'] ?? '');
            $qty = max(1, (int)($req_item['qty'] ?? 1));
            if ($pid === '' || !isset($products_by_id[$pid])) {
                return ['success' => false, 'http_code' => 422, 'message' => "Producto no encontrado en el catálogo: {$pid}"];
            }
            $prod = $products_by_id[$pid];
            if ((int)($prod['stock'] ?? 0) < $qty) {
                return ['success' => false, 'http_code' => 422, 'message' => "Stock insuficiente para {$prod['name']} (disponible: " . (int)($prod['stock'] ?? 0) . ")."];
            }
            $unit_price = (int)($prod['counter_price'] ?? $prod['price'] ?? 0);
            $validated_items[] = [
                'id' => $prod['id'],
                'name' => $prod['name'],
                'price' => $unit_price,
                'qty' => $qty,
            ];
            $subtotal += ($unit_price * $qty);
        }

        if (empty($validated_items)) {
            return ['success' => false, 'http_code' => 422, 'message' => 'No se encontraron productos válidos en la orden.'];
        }

        // Calcular envío en servidor
        require_once __DIR__ . '/class-shipping-zones.php';
        $shipping_mod = new EcommerceBoys_Shipping_Zones();
        $shipping_info = $shipping_mod->calculate_shipping($neighborhood, $zone);
        $shipping_fee = (int)($shipping_info['cost'] ?? 0);

        // Validar cupón en servidor (uso único por teléfono + mínimo)
        require_once __DIR__ . '/class-marketing-coupons.php';
        $coupons_mod = new EcommerceBoys_Marketing_Coupons($this->data_file);
        $discount = 0;
        $coupon_applied = null;
        $requested_coupon = trim((string)($input['coupon_code'] ?? ($input['coupon_applied'] ?? '')));
        if ($requested_coupon !== '') {
            $coupon_res = $coupons_mod->apply_coupon($requested_coupon, $subtotal, $customer_phone);
            if (empty($coupon_res['valid'])) {
                return ['success' => false, 'http_code' => 422, 'message' => $coupon_res['message'] ?? 'Cupón inválido.'];
            }
            $discount = (int)$coupon_res['discount'];
            $coupon_applied = $coupon_res['code'];
        }

        $total = max(0, $subtotal + $shipping_fee - $discount);

        // Validar cupo de Fiado Digital si aplica
        if ($payment_method === 'fiado') {
            $norm_phone = $coupons_mod->normalize_phone($customer_phone);
            $fiado_client = null;
            foreach (($data['fiado_digital']['authorized_clients'] ?? []) as $fc) {
                if ($coupons_mod->normalize_phone($fc['phone'] ?? '') === $norm_phone && ($fc['status'] ?? '') === 'active') {
                    $fiado_client = $fc;
                    break;
                }
            }
            if ($fiado_client === null) {
                return [
                    'success' => false,
                    'http_code' => 422,
                    'message' => 'Tu número aún no está habilitado para Fiado Digital (Cuenta Vecino). Elige Efectivo, Nequi o Wompi Online.'
                ];
            }
            $available = (int)($fiado_client['available_credit_cop'] ?? 0);
            if ($total > $available) {
                return [
                    'success' => false,
                    'http_code' => 422,
                    'message' => sprintf('Cupo de Fiado Digital insuficiente (disponible: $%s COP, pedido: $%s COP).', number_format($available), number_format($total))
                ];
            }
        }

        $paying_with = ($payment_method === 'efectivo') ? (int)($input['paying_with'] ?? $total) : $total;
        if ($paying_with < $total) {
            $paying_with = $total;
        }
        $change_due = ($payment_method === 'efectivo') ? max(0, $paying_with - $total) : 0;

        $ip = function_exists('ecommerceboys_get_client_ip') ? ecommerceboys_get_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $order_payload = [
            'customer_name' => $customer_name,
            'customer_phone' => $customer_phone,
            'zone' => $zone,
            'neighborhood' => $neighborhood !== '' ? $neighborhood : ($zone === 'primary' ? 'Pie de la Popa' : 'Centro Histórico'),
            'address' => $address,
            'notes' => $notes,
            'items' => $validated_items,
            'subtotal' => $subtotal,
            'shipping_fee' => $shipping_fee,
            'discount' => $discount,
            'coupon_applied' => $coupon_applied,
            'total' => $total,
            'payment_method' => $payment_method,
            'payment_status' => ($payment_method === 'wompi') ? 'PENDING' : 'COD_PENDING',
            'is_subscription' => !empty($input['is_subscription']),
            'referrer_phone' => !empty($input['referrer_phone']) ? trim((string)$input['referrer_phone']) : null,
            'payment_details' => [
                'paying_with' => $paying_with,
                'change_due' => $change_due,
            ],
            'habeas_consent' => [
                'accepted' => true,
                'policy_version' => $data['store']['legal']['policy_version'] ?? 'v1.0-2026',
                'timestamp' => date('c'),
                'ip_hash' => hash('sha256', $ip),
            ],
        ];

        $res = $this->register_and_confirm_order($order_payload);
        if (!$res || empty($res['success'])) {
            return ['success' => false, 'http_code' => 500, 'message' => 'No se pudo registrar el pedido.'];
        }

        if ($coupon_applied !== null) {
            $coupons_mod->mark_coupon_redeemed($customer_phone, $coupon_applied, $res['order']['id']);
        }
        $points_balance = $coupons_mod->credit_customer_points($customer_phone, $customer_name, (int)$res['order']['points_earned']);
        $res['loyalty_points_balance'] = $points_balance;

        // Si es pago adelantado con Wompi, crear sesión sandbox/checkout
        if ($payment_method === 'wompi') {
            require_once __DIR__ . '/class-payment-wompi.php';
            $wompi = new EcommerceBoys_Payment_Wompi($this->data_file);
            $wompi_session = $wompi->create_sandbox_checkout($res['order']['id'], $total, [
                'name' => $customer_name,
                'phone' => $customer_phone,
            ]);
            $res['wompi_checkout'] = $wompi_session;
        }

        return $res;
    }

    /**
     * [HU07] Registro y Confirmación del Pedido
     */
    public function register_and_confirm_order($order_payload) {
        if (!file_exists($this->data_file)) return false;
        $data = function_exists('ecommerceboys_load_store_data')
            ? ecommerceboys_load_store_data($this->data_file)
            : (json_decode(file_get_contents($this->data_file), true) ?: []);

        // Generación de ID correlativo
        $order_id = 'EB-' . date('ym') . '-' . substr(str_shuffle('0123456789'), 0, 3);
        $order_payload['id'] = $order_id;
        $order_payload['timestamp'] = date('c');
        $order_payload['status'] = 'in_preparation';
        $order_payload['elapsed_minutes'] = 0;
        $order_payload['target_minutes'] = (($order_payload['zone'] ?? 'primary') === 'secondary') ? 60 : 45;
        $order_payload['packaging_cost'] = 800; // [HU14]
        $order_payload['payment_reconciled'] = false; // [HU10]

        // Cálculo de puntos [HU18]: 1 punto por cada $1.000 COP
        $order_payload['points_earned'] = (int)floor(($order_payload['total'] ?? 0) / 1000);

        // Descontar inventario [HU05]
        require_once __DIR__ . '/class-loyverse-pos.php';
        $pos = new EcommerceBoys_Loyverse_POS();
        $pos->deduct_stock_on_order($order_payload['items']);

        // Recargar datos tras descuento de stock para no sobrescribir inventario
        $data = function_exists('ecommerceboys_load_store_data')
            ? ecommerceboys_load_store_data($this->data_file)
            : (json_decode(file_get_contents($this->data_file), true) ?: []);

        // Si es Fiado Digital, actualizar saldo consumido del cliente autorizado
        if (($order_payload['payment_method'] ?? '') === 'fiado' && !empty($data['fiado_digital']['authorized_clients'])) {
            require_once __DIR__ . '/class-marketing-coupons.php';
            $coupons_mod = new EcommerceBoys_Marketing_Coupons($this->data_file);
            $norm_phone = $coupons_mod->normalize_phone($order_payload['customer_phone'] ?? '');
            foreach ($data['fiado_digital']['authorized_clients'] as &$fc) {
                if ($coupons_mod->normalize_phone($fc['phone'] ?? '') === $norm_phone) {
                    $fc['current_balance_cop'] = (int)($fc['current_balance_cop'] ?? 0) + (int)$order_payload['total'];
                    $fc['available_credit_cop'] = max(0, (int)($fc['credit_limit_cop'] ?? 0) - $fc['current_balance_cop']);
                    break;
                }
            }
            unset($fc);
        }

        // Insertar en listado de pedidos
        if (!isset($data['sample_orders']) || !is_array($data['sample_orders'])) {
            $data['sample_orders'] = [];
        }
        array_unshift($data['sample_orders'], $order_payload);

        if (function_exists('ecommerceboys_save_store_data')) {
            ecommerceboys_save_store_data($this->data_file, $data);
        } else {
            file_put_contents($this->data_file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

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
            'page_path' => '/api/orders.php',
            'params' => [
                'transaction_id' => $order_id,
                'value' => (float)($order_payload['total'] ?? 0),
                'shipping' => (float)($order_payload['shipping_fee'] ?? 0),
                'discount' => (float)($order_payload['discount'] ?? 0),
                'coupon' => $order_payload['coupon_applied'] ?? null,
                'currency' => 'COP',
                'payment_type' => $order_payload['payment_method'] ?? 'efectivo',
                'shipping_tier' => $order_payload['zone'] ?? 'primary',
                'source_channel' => 'server_checkout',
                'items' => $ga4_items
            ]
        ], true);

        // [HU15] Meta Conversions API (Server-Side)
        require_once __DIR__ . '/class-meta-ads-qr.php';
        $meta = new EcommerceBoys_Meta_Ads_QR();
        $meta_capi_res = $meta->send_meta_capi_event('Purchase', [
            'phone' => $order_payload['customer_phone'] ?? ''
        ], [
            'order_id' => $order_id,
            'value' => (float)($order_payload['total'] ?? 0),
            'currency' => 'COP',
            'content_type' => 'product'
        ]);

        $checkout_res = $this->create_whatsapp_checkout_url($order_payload);
        return [
            'success' => true,
            'order' => $order_payload,
            'whatsapp_url' => $checkout_res['whatsapp_url'],
            'raw_message' => $checkout_res['raw_message'],
            'meta_capi' => $meta_capi_res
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
                'template' => "¡Hola {cliente}! 👋 Hemos recibido tu pedido *{id_pedido}* en *Tienda Los Duques*.\n\nYa lo estamos empacando con mucho cuidado. 🛒 Tu tiempo estimado de entrega es de *{tiempo_est}*. Te avisaremos cuando el mensajero salga hacia tu dirección: {direccion}. ¡Gracias por preferirnos!"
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
                'template' => "¡Pedido *{id_pedido}* entregado con éxito! 🎉 Muchas gracias por apoyar el comercio de tu barrio con *Tienda Los Duques*.\n\n⭐ Has acumulado *{puntos} puntos* en tu cuenta WhatsApp. ¿Qué tal estuvo nuestro servicio hoy? Califícanos del 1 al 5 respondiendo a este mensaje. ¡Feliz día!"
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

        $pm = $order['payment_method'] ?? 'efectivo';
        $metodo_label = match ($pm) {
            'nequi' => 'Nequi',
            'fiado' => 'Fiado Digital (Cuenta Vecino)',
            'wompi' => 'Wompi Online',
            default => 'Efectivo',
        };
        $detalle_pago = match ($pm) {
            'nequi' => 'Transferir a Nequi: 300 123 4567',
            'fiado' => 'Cargado a Cuenta Vecino (Corte 15/30)',
            'wompi' => (($order['payment_status'] ?? '') === 'APPROVED') ? 'Pagado por adelantado vía Wompi' : 'Pendiente verificación Wompi',
            default => sprintf('Lleva cambio de $%s COP', number_format($order['payment_details']['change_due'] ?? 0)),
        };

        $substitutions = [
            '{cliente}' => $order['customer_name'] ?? 'Vecino(a)',
            '{id_pedido}' => $order['id'] ?? '#EB-000',
            '{direccion}' => $order['address'] ?? 'tu dirección',
            '{barrio}' => $order['neighborhood'] ?? '',
            '{total}' => number_format($order['total'] ?? 0),
            '{tiempo_est}' => ($order['zone'] === 'secondary') ? '45 a 60 minutos' : '≤ 45 minutos',
            '{mensajero}' => $order['courier_name'] ?? 'nuestro mensajero aliado',
            '{vehiculo}' => 'Moto Aliada',
            '{metodo_pago}' => $metodo_label,
            '{detalle_pago}' => $detalle_pago,
            '{puntos}' => $order['points_earned'] ?? (int)floor(($order['total'] ?? 0) / 1000)
        ];

        return str_replace(array_keys($substitutions), array_values($substitutions), $text);
    }
}
