<?php
/**
 * Portal Móvil para Repartidores Aliados — Tienda Los Duques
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
                if ($voucher_ref !== '') {
                    if (!preg_match('/^[A-Za-z0-9\-_]{4,80}$/', $voucher_ref)) {
                        $action_error = 'La referencia de comprobante Nequi debe tener entre 4 y 80 caracteres alfanuméricos.';
                        break;
                    }
                    if (!isset($ord['payment_details']) || !is_array($ord['payment_details'])) {
                        $ord['payment_details'] = [];
                    }
                    $ord['payment_details']['voucher_ref'] = $voucher_ref;
                }
                if ($payment_reconciled) {
                    $ord['payment_reconciled'] = true;
                    $ord['reconciled_at'] = date('c');
                    $ord['reconciled_by'] = (string)($current_courier['id'] ?? 'courier');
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

// Turn stats para el header y courier bar
$count_route  = count(array_filter($my_orders, fn($o) => ($o['status'] ?? '') === 'out_for_delivery'));
$count_prep   = count(array_filter($my_orders, fn($o) => ($o['status'] ?? '') === 'pending' || ($o['status'] ?? '') === 'preparing'));
$count_done   = count(array_filter($my_orders, fn($o) => ($o['status'] ?? '') === 'delivered'));
$total_turn_orders = count($my_orders);
$total_turn_amount = array_sum(array_column($my_orders, 'total'));

// Iniciales del mensajero
$courier_name = (string)($current_courier['name'] ?? 'C');
$name_parts = explode(' ', trim($courier_name));
$courier_initials = strtoupper(
    substr($name_parts[0] ?? 'C', 0, 1) .
    substr($name_parts[1] ?? '', 0, 1)
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>Portal Repartidor — Tienda Los Duques</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/courier.css?v=2.0">
</head>
<body>

  <!-- ── Header sticky con stats de turno ───────────────── -->
  <header class="courier-header">
    <div class="container hrow">
      <div class="courier-brand">
        <div class="courier-mark">EB</div>
        <div>
          <div class="courier-brand-title">Portal Repartidor</div>
          <div class="courier-brand-sub">Tienda Los Duques · flota aliada</div>
        </div>
      </div>
      <div class="hstats">
        <span class="hstat"><b><?php echo $total_turn_orders; ?></b> encomiendas hoy</span>
        <span class="hstat"><b>$<?php echo number_format($total_turn_amount); ?></b> recaudo del turno</span>
        <form method="POST" action="" style="margin:0;">
          <input type="hidden" name="eb_auth_action" value="logout">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
          <button type="submit" class="btn-logout">Cerrar turno</button>
        </form>
      </div>
    </div>
  </header>

  <div class="container">

    <!-- ── Courier bar con avatar e iniciales ─────────────── -->
    <div class="courier-bar">
      <div class="cwho">
        <div class="avatar"><?php echo htmlspecialchars($courier_initials, ENT_QUOTES, 'UTF-8'); ?></div>
        <div>
          <span class="cwho-name"><?php echo htmlspecialchars($courier_name, ENT_QUOTES, 'UTF-8'); ?></span>
          <span class="cwho-sub"><?php echo htmlspecialchars((string)($current_courier['vehicle'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> · Placa: <?php echo htmlspecialchars((string)($current_courier['plate'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
      </div>
      <div class="cmeta">
        <div class="cmeta-item">En ruta<b><?php echo $count_route; ?></b></div>
        <div class="cmeta-item">En alistamiento<b><?php echo $count_prep; ?></b></div>
        <div class="cmeta-item">Entregadas<b><?php echo $count_done; ?></b></div>
      </div>
    </div>

    <?php if ($action_error !== ''): ?>
      <div class="alert alert-error">
        <?php echo htmlspecialchars($action_error, ENT_QUOTES, 'UTF-8'); ?>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
      <div class="alert alert-success">
        ✓ Estado del pedido y cobro actualizados con éxito.
      </div>
    <?php endif; ?>

    <!-- ── Grid de entregas ───────────────────────────────── -->
    <div class="section-label">Entregas asignadas</div>

    <?php if (empty($my_orders)): ?>
      <div class="empty-state">
        <h3>Sin entregas pendientes</h3>
        <p>Descansa o avisa en la tienda cuando estés listo para la próxima ruta.</p>
      </div>
    <?php else: ?>
      <div class="delivery-grid">
        <?php foreach ($my_orders as $ord):
          $is_delivered = ($ord['status'] === 'delivered');
          $is_transit   = ($ord['status'] === 'out_for_delivery');
          $address_encoded = urlencode($ord['address'] . ', ' . $ord['neighborhood'] . ', Cartagena, Colombia');
          $gmaps_url = "https://www.google.com/maps/dir/?api=1&destination={$address_encoded}";
          $wa_text   = urlencode('¡Hola! Soy tu mensajero de Tienda Los Duques. Voy en camino con tu pedido.');
          $wa_phone  = preg_replace('/\D/', '', (string)($ord['customer_phone'] ?? ''));
          $wa_url    = "https://wa.me/{$wa_phone}?text={$wa_text}";

          if ($is_delivered) {
              $card_class  = 'done';
              $badge_class = 'b-done';
              $badge_label = 'Entregado';
          } elseif ($is_transit) {
              $card_class  = 'route';
              $badge_class = 'b-route';
              $badge_label = 'En camino';
          } else {
              $card_class  = 'prep';
              $badge_class = 'b-prep';
              $badge_label = 'En alistamiento';
          }
        ?>
        <div class="dcard <?php echo $card_class; ?>">
          <div class="dcard-pad">

            <!-- top -->
            <div class="dcard-top">
              <span class="oid"><?php echo htmlspecialchars($ord['id']); ?></span>
              <span class="badge <?php echo $badge_class; ?>"><i></i><?php echo $badge_label; ?></span>
            </div>

            <!-- zona -->
            <div style="font-size:11px;color:var(--faint);margin-bottom:8px;">
              <?php echo $ord['zone'] === 'secondary' ? 'Zona 2 ($3.000 COP)' : 'Zona 1 — Express ≤ 45 min'; ?>
            </div>

            <!-- cliente -->
            <div class="client-block">
              <b><?php echo htmlspecialchars($ord['customer_name']); ?></b>
              <div class="client-addr"><?php echo htmlspecialchars($ord['address']); ?> · <?php echo htmlspecialchars($ord['neighborhood']); ?></div>
            </div>

            <?php if (!empty($ord['notes'])): ?>
            <div class="client-note">
              Nota del cliente: <?php echo htmlspecialchars($ord['notes']); ?>
            </div>
            <?php endif; ?>

            <!-- cobro -->
            <div class="pay-block">
              <?php if ($ord['payment_method'] === 'efectivo'): ?>
                <div class="pay-label">Cobro en efectivo</div>
                <div class="pay-amount">$<?php echo number_format($ord['total']); ?> COP</div>
                <div class="pay-change">
                  Llevar cambio de $<?php echo number_format($ord['payment_details']['change_due'] ?? 0); ?> — paga con $<?php echo number_format($ord['payment_details']['paying_with'] ?? $ord['total']); ?>
                </div>
              <?php else: ?>
                <div class="pay-label">Cobro por Nequi</div>
                <div class="pay-amount">$<?php echo number_format($ord['total']); ?> COP</div>
                <?php if (!empty($ord['payment_details']['voucher_ref'])): ?>
                  <div class="pay-nequi">Comprobante registrado: <b><?php echo htmlspecialchars($ord['payment_details']['voucher_ref']); ?></b></div>
                <?php else: ?>
                  <div class="pay-nequi">Verificar transferencia al <b>300 123 4567</b> antes de entregar.</div>
                <?php endif; ?>
              <?php endif; ?>
            </div>

            <!-- acciones -->
            <div class="dcard-acts" style="margin-top:auto;">
              <a href="<?php echo htmlspecialchars($gmaps_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="btn btn-ghost">Ver ruta (Maps)</a>
              <a href="<?php echo htmlspecialchars($wa_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="btn btn-ghost">WhatsApp cliente</a>

              <?php if (!$is_delivered): ?>

                <?php if (!$is_transit): ?>
                <form method="POST" action="index.php" style="display:contents;">
                  <input type="hidden" name="action" value="update_order">
                  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                  <input type="hidden" name="order_id" value="<?php echo htmlspecialchars((string)$ord['id'], ENT_QUOTES, 'UTF-8'); ?>">
                  <input type="hidden" name="new_status" value="out_for_delivery">
                  <button type="submit" class="btn btn-ghost btn-wide">Salí a despacho — iniciar carrera</button>
                </form>
                <?php endif; ?>

                <button
                  type="button"
                  class="btn btn-primary btn-wide"
                  onclick="openDeliverModal(<?php echo htmlspecialchars(json_encode((string)$ord['id']), ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars(json_encode(number_format($ord['total'])), ENT_QUOTES, 'UTF-8'); ?>, <?php echo htmlspecialchars(json_encode((string)$ord['payment_method']), ENT_QUOTES, 'UTF-8'); ?>)"
                >
                  Confirmar entrega y cobro
                </button>

              <?php else: ?>
                <div class="done-line btn-wide">Entrega y cobro finalizados correctamente</div>
              <?php endif; ?>
            </div>

          </div>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </div><!-- /.container -->

  <!-- ── Modal de confirmación ──────────────────────────── -->
  <div class="modal-backdrop" id="deliverModal">
    <div class="modal-box">
      <h4>Confirmar entrega y cobro</h4>
      <div class="modal-sub" id="modalDeliverSub">Pedido: <strong id="modalDeliverId"></strong></div>

      <form method="POST" action="index.php">
        <input type="hidden" name="action" value="update_order">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="order_id" id="modalInputOrderId">
        <input type="hidden" name="new_status" value="delivered">
        <input type="hidden" name="payment_reconciled" value="1">

        <div class="modal-amount-box">
          <div class="modal-amount-label">Total recaudado en mano</div>
          <div class="modal-amount-val" id="modalDeliverAmount">$0 COP</div>
        </div>

        <div class="modal-field" id="modalNequiBox" style="display:none;">
          <label>Número o referencia de comprobante Nequi</label>
          <input type="text" name="voucher_ref" placeholder="Ej: M1234567 / NQ-998">
        </div>

        <div class="modal-actions">
          <button type="button" onclick="closeDeliverModal()" class="mbtn mbtn-ghost">Cancelar</button>
          <button type="submit" class="mbtn mbtn-primary">Confirmar entrega</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    function openDeliverModal(orderId, totalFormatted, paymentMethod) {
      document.getElementById('modalInputOrderId').value = orderId;
      document.getElementById('modalDeliverId').textContent = orderId;
      document.getElementById('modalDeliverAmount').textContent = '$' + totalFormatted + ' COP';
      document.getElementById('modalNequiBox').style.display = paymentMethod === 'nequi' ? 'block' : 'none';
      document.getElementById('deliverModal').classList.add('active');
    }
    function closeDeliverModal() {
      document.getElementById('deliverModal').classList.remove('active');
    }
  </script>

</body>
</html>
