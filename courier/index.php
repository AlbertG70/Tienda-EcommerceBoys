<?php
/**
 * Portal Móvil para Repartidores Aliados — Tienda EcommerceBoys
 * 
 * Implementa:
 * - [HU13] Flota de 3 mensajeros aliados independientes (Carlos, Andrés, Luisa)
 * - [HU11] Despacho express y cumplimiento de SLA (≤ 45 min)
 * - [HU08] Validación de cobro en efectivo y confirmación Nequi
 * - Trazabilidad en tiempo real con Google Maps / Waze
 * 
 * @package EcommerceBoysStore
 */

if (!defined('ABSPATH') && !defined('ECOMMERCEBOYS_STANDALONE')) {
    define('ECOMMERCEBOYS_STANDALONE', true);
}
require_once dirname(__DIR__) . '/wp-content/plugins/ecommerceboys-store/includes/security.php';

$data_file = dirname(__DIR__) . '/data/store_data.json';
$data = ecommerceboys_load_store_data($data_file);
$current_courier = ecommerceboys_require_courier_auth($data);
$csrf_token = ecommerceboys_csrf_token();

$orders = $data['sample_orders'] ?? [];
$action_error = '';

// Manejo de cambio de estado de pedido vía POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_order') {
    $submitted_csrf = $_POST['csrf_token'] ?? '';
    if (!ecommerceboys_verify_csrf_token(is_string($submitted_csrf) ? $submitted_csrf : null)) {
        $action_error = 'Token de seguridad inválido o expirado. Recarga e intenta nuevamente.';
    } else {
        $order_id = trim((string)($_POST['order_id'] ?? ''));
        $new_status = trim((string)($_POST['new_status'] ?? ''));
        $allowed_statuses = ['out_for_delivery', 'delivered'];
        $payment_reconciled = !empty($_POST['payment_reconciled']);
        $voucher_ref = substr(trim((string)($_POST['voucher_ref'] ?? '')), 0, 80);

        if ($order_id !== '' && in_array($new_status, $allowed_statuses, true)) {
            $updated = false;
            foreach ($data['sample_orders'] as &$ord) {
                if (($ord['id'] ?? '') !== $order_id) {
                    continue;
                }
                $assigned_to = $ord['courier_id'] ?? '';
                $can_manage = ($assigned_to === $current_courier['id']) || (empty($assigned_to) && ($ord['status'] ?? '') !== 'delivered');
                if (!$can_manage) {
                    $action_error = 'No tienes autorización para modificar este pedido.';
                    break;
                }
                if (empty($assigned_to)) {
                    $ord['courier_id'] = $current_courier['id'];
                    $ord['courier_name'] = $current_courier['name'];
                }
                $ord['status'] = $new_status;
                if ($payment_reconciled) {
                    $ord['payment_reconciled'] = true;
                }
                if ($voucher_ref !== '' && isset($ord['payment_details'])) {
                    $ord['payment_details']['voucher_ref'] = $voucher_ref;
                }
                $updated = true;
                break;
            }
            unset($ord);

            if ($updated) {
                ecommerceboys_save_store_data($data_file, $data);
                header('Location: index.php?updated=1', true, 303);
                exit;
            } elseif ($action_error === '') {
                $action_error = 'Pedido no encontrado.';
            }
        } else {
            $action_error = 'Solicitud de actualización de estado no válida.';
        }
    }
}

// Filtrar pedidos del mensajero autenticado o disponibles sin asignar
$my_orders = [];
foreach ($orders as $ord) {
    if (($ord['courier_id'] ?? '') === $current_courier['id'] || (empty($ord['courier_id']) && ($ord['status'] ?? '') !== 'delivered')) {
        $my_orders[] = $ord;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>Portal Repartidor — Tienda EcommerceBoys</title>
  <link rel="stylesheet" href="assets/courier.css?v=1.4">
</head>
<body>

  <!-- Header Repartidor -->
  <header class="courier-header">
    <div class="header-row">
      <div class="courier-brand">
        <span>🛵</span>
        <span>Portal Repartidor</span>
      </div>
      <div class="courier-badge">
        <?php echo count($my_orders); ?> Encomiendas
      </div>
    </div>
  </header>

  <main class="container">

    <!-- Mensajero Autenticado -->
    <div class="courier-selector-card">
      <div>
        <div class="courier-info-title">👤 <?php echo htmlspecialchars((string)($current_courier['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="courier-info-sub"><?php echo htmlspecialchars((string)($current_courier['vehicle'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> · Placa: <?php echo htmlspecialchars((string)($current_courier['plate'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
      </div>
      <form method="POST" action="" style="margin: 0;">
        <input type="hidden" name="eb_auth_action" value="logout">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit" style="padding: 8px 12px; border-radius: 8px; border: 1px solid #cbd5e1; font-weight: 700; font-size: 0.8rem; background: #f8fafc; color: #334155; cursor: pointer;">
          🚪 Cerrar Turno
        </button>
      </form>
    </div>

    <?php if ($action_error !== ''): ?>
      <div style="background: #fef2f2; color: #b91c1c; padding: 12px; border-radius: 10px; margin-bottom: 14px; font-size: 0.85rem; font-weight: 700; text-align: center;">
        ⚠️ <?php echo htmlspecialchars($action_error, ENT_QUOTES, 'UTF-8'); ?>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
      <div style="background: #dcfce7; color: #15803d; padding: 12px; border-radius: 10px; margin-bottom: 14px; font-size: 0.85rem; font-weight: 800; text-align: center;">
        ✓ ¡Estado del pedido y cobro actualizados con éxito!
      </div>
    <?php endif; ?>

    <!-- Lista de Entregas Asignadas -->
    <?php if (empty($my_orders)): ?>
      <div style="background: #fff; border-radius: 16px; padding: 40px 20px; text-align: center; border: 1px solid #e2e8f0;">
        <div style="font-size: 3rem; margin-bottom: 10px;">🎉</div>
        <h3 style="font-size: 1.15rem; font-weight: 800; color: #0f172a;">¡No tienes entregas pendientes!</h3>
        <p style="font-size: 0.85rem; color: #64748b; margin-top: 6px;">Descansa o avisa en la tienda cuando estés listo para la próxima ruta.</p>
      </div>
    <?php else: ?>
      <?php foreach ($my_orders as $ord): 
        $is_delivered = ($ord['status'] === 'delivered');
        $is_transit = ($ord['status'] === 'out_for_delivery');
        $address_encoded = urlencode($ord['address'] . ', ' . $ord['neighborhood'] . ', Barranquilla, Colombia');
        $gmaps_url = "https://www.google.com/maps/dir/?api=1&destination={$address_encoded}";
      ?>
      <div class="delivery-card <?php echo $is_transit ? 'active-route' : ''; ?>">
        
        <div class="card-top">
          <div>
            <span class="order-id"><?php echo htmlspecialchars($ord['id']); ?></span>
            <div style="font-size: 0.72rem; color: #64748b;">Promesa: <?php echo $ord['zone'] === 'secondary' ? 'Zona 2 ($3.000 COP)' : 'Zona 1 (≤ 45 min Express)'; ?></div>
          </div>
          <span class="order-badge-status" style="<?php echo $is_delivered ? 'background: #dcfce7; color: #15803d;' : ($is_transit ? 'background: #fef3c7; color: #b45309;' : 'background: #e0f2fe; color: #0369a1;'); ?>">
            <?php 
              if ($is_delivered) echo '✓ Entregado';
              elseif ($is_transit) echo '🛵 En Camino';
              else echo '📦 En Alistamiento';
            ?>
          </span>
        </div>

        <div class="client-box">
          <div class="client-name"><?php echo htmlspecialchars($ord['customer_name']); ?></div>
          <div class="client-address">📍 <?php echo htmlspecialchars($ord['address']); ?></div>
          <div class="client-neighborhood">Barrio: <strong><?php echo htmlspecialchars($ord['neighborhood']); ?></strong></div>
          <?php if (!empty($ord['notes'])): ?>
            <div class="client-notes">📝 <strong>Nota del cliente:</strong> <?php echo htmlspecialchars($ord['notes']); ?></div>
          <?php endif; ?>
        </div>

        <div class="payment-box">
          <div class="payment-title">Cobro al Recibir (Contra Entrega):</div>
          <div class="payment-amount">$<?php echo number_format($ord['total']); ?> COP</div>
          <div class="payment-instruction">
            <?php if ($ord['payment_method'] === 'efectivo'): ?>
              💵 Efectivo — Cliente paga con $<?php echo number_format($ord['payment_details']['paying_with'] ?? $ord['total']); ?> COP.<br>
              <strong style="color: #dc2626; font-size: 0.95rem;">LLEVAR CAMBIO DE: $<?php echo number_format($ord['payment_details']['change_due'] ?? 0); ?> COP</strong>
            <?php else: ?>
              📱 Nequi — Verificar comprobante por $<?php echo number_format($ord['total']); ?> COP al teléfono 300 123 4567.
            <?php endif; ?>
          </div>
        </div>

        <!-- Botones de Acción Operativa -->
        <div class="btn-action-grid">
          <a href="<?php echo htmlspecialchars($gmaps_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="btn-courier btn-maps">
            <span>🗺️ Ruta Maps / Waze</span>
          </a>
          <a href="https://wa.me/<?php echo htmlspecialchars(preg_replace('/\D/', '', (string)($ord['customer_phone'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>?text=<?php echo urlencode('¡Hola! Soy tu mensajero de Tienda EcommerceBoys. Voy en camino con tu pedido.'); ?>" target="_blank" class="btn-courier btn-whatsapp">
            <span>💬 WhatsApp Cliente</span>
          </a>

          <?php if (!$is_delivered): ?>
            <?php if (!$is_transit): ?>
              <form method="POST" action="index.php" style="grid-column: span 2;">
                <input type="hidden" name="action" value="update_order">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="order_id" value="<?php echo htmlspecialchars((string)$ord['id'], ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="new_status" value="out_for_delivery">
                <button type="submit" class="btn-courier btn-status-transit" style="width: 100%;">
                  🛵 Salí a Despacho (Iniciar Carrera)
                </button>
              </form>
            <?php endif; ?>

            <button type="button" class="btn-courier btn-status-delivered" onclick="openDeliverModal(<?php echo htmlspecialchars(json_encode((string)$ord['id']), ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars(json_encode(number_format($ord['total'])), ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars(json_encode((string)$ord['payment_method']), ENT_QUOTES, 'UTF-8'); ?>)">
              ✅ Entregar Pedido y Confirmar Cobro
            </button>
          <?php else: ?>
            <div style="grid-column: span 2; text-align: center; font-size: 0.85rem; color: #16a34a; font-weight: 800; padding: 8px;">
              ✓ Entrega y cobro finalizados correctamente
            </div>
          <?php endif; ?>
        </div>

      </div>
      <?php endforeach; ?>
    <?php endif; ?>

  </main>

  <!-- Modal de Confirmación de Entrega y Cobro -->
  <div class="modal-courier" id="deliverModal">
    <div class="modal-content">
      <h3 style="font-size: 1.2rem; font-weight: 900; margin-bottom: 8px;">Confirmar Entrega y Cobro</h3>
      <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 14px;" id="modalDeliverSub">
        Pedido: <strong id="modalDeliverId"></strong>
      </p>

      <form method="POST" action="index.php">
        <input type="hidden" name="action" value="update_order">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="order_id" id="modalInputOrderId">
        <input type="hidden" name="new_status" value="delivered">
        <input type="hidden" name="payment_reconciled" value="1">

        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px; margin-bottom: 14px;">
          <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #475569; margin-bottom: 4px;">
            Total recaudado en mano:
          </label>
          <div style="font-size: 1.4rem; font-weight: 900; color: #16a34a;" id="modalDeliverAmount">$0 COP</div>
        </div>

        <div id="modalNequiBox" style="display: none; margin-bottom: 14px;">
          <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 4px;">
            Número o Referencia de Comprobante Nequi:
          </label>
          <input type="text" name="voucher_ref" placeholder="Ej: M1234567 / NQ-998" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.9rem;">
        </div>

        <div style="display: flex; gap: 10px; margin-top: 18px;">
          <button type="button" onclick="closeDeliverModal()" style="flex: 1; padding: 12px; border-radius: 10px; border: 1px solid #cbd5e1; background: #fff; font-weight: 700; cursor: pointer;">
            Cancelar
          </button>
          <button type="submit" style="flex: 2; padding: 12px; border-radius: 10px; border: none; background: #16a34a; color: #fff; font-weight: 900; cursor: pointer;">
            ✓ Confirmar Entrega
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function openDeliverModal(orderId, totalFormatted, paymentMethod) {
      document.getElementById('modalInputOrderId').value = orderId;
      document.getElementById('modalDeliverId').textContent = orderId;
      document.getElementById('modalDeliverAmount').textContent = '$' + totalFormatted + ' COP';
      
      const nequiBox = document.getElementById('modalNequiBox');
      if (paymentMethod === 'nequi') {
        nequiBox.style.display = 'block';
      } else {
        nequiBox.style.display = 'none';
      }

      document.getElementById('deliverModal').classList.add('active');
    }

    function closeDeliverModal() {
      document.getElementById('deliverModal').classList.remove('active');
    }
  </script>

</body>
</html>
