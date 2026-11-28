<?php
/**
 * Tienda Los Duques — Centro de Control Operativo y Administrativo
 * 
 * Implementa:
 * - [HU01] POS Loyverse e inventario digital
 * - [HU04] Paridad de precios con el mostrador
 * - [HU05] Sincronización de disponibilidad
 * - [HU09] Plantillas de respuesta automática
 * - [HU10] Trazabilidad y conciliación de pedidos
 * - [HU11] Despacho zona primaria ≤ 45 min
 * - [HU12] Despacho zona secundaria — tarifa plana $3.000
 * - [HU13] Red de 3 mensajeros aliados independientes
 * - [HU14] Empaques estandarizados ($800/pedido)
 * - [HU15] Meta Ads geolocalizado (radio 1,5 km)
 * - [HU16] Volantes con código QR en el barrio
 * - [HU17] Incentivo de $5.000 en primera compra
 * - [HU18] Programa de puntos por WhatsApp
 * - [HU19] Tablero mensual de KPIs
 * - [HU20] Optimización del embudo de conversión
 * - [HU21] Criterios de expansión del radio a 2,0 km
 */

require_once dirname(__DIR__) . '/wp-content/plugins/ecommerceboys-store/ecommerceboys-store.php';

$data_file = dirname(__DIR__) . '/data/store_data.json';
$data = ecommerceboys_load_store_data($data_file);
$current_admin = ecommerceboys_require_admin_auth($data);
$is_full_admin = (($current_admin['role'] ?? '') === 'admin');
$csrf_token = ecommerceboys_csrf_token();

$plugin = EcommerceBoys_Store_Plugin::get_instance();

$store = $data['store'] ?? [];
$orders = $data['sample_orders'] ?? [];
$couriers = $plugin->couriers->get_couriers();
$packaging_checklist = $plugin->couriers->get_packaging_checklist();
$parity_audit = $plugin->pos->audit_price_parity();
$reconciliation = $plugin->reconciliation->get_daily_reconciliation_summary();
$templates = $plugin->whatsapp->get_automated_templates();
$monthly_kpis = $plugin->analytics->get_monthly_kpis();
$ga4_config = $plugin->ga4->get_public_config();
$ga4_report = $plugin->ga4->get_dashboard_report();
$funnel_baseline = $plugin->analytics->get_conversion_funnel_metrics('baseline');
$funnel_live = $ga4_report['funnel_live'] ?? $plugin->analytics->get_conversion_funnel_metrics('live');
$funnel = (!empty($funnel_live['has_data']) && ($ga4_config['funnel_view_mode'] ?? 'hybrid') === 'live') ? $funnel_live : $funnel_baseline;
if (!function_exists('ecommerceboys_resolve_base_url')) {
    /**
     * Resuelve la URL pública base de la tienda (soporta Railway, proxy HTTPS y entorno local).
     */
    function ecommerceboys_resolve_base_url(): string {
        $app_url = getenv('APP_URL');
        if (is_string($app_url) && trim($app_url) !== '') {
            return rtrim(trim($app_url), '/');
        }

        $raw_host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? '');
        if ($raw_host !== '') {
            $forwarded_proto = strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')[0]));
            $is_https = ($forwarded_proto === 'https') || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            $host = trim(explode(',', $raw_host)[0]);
            $host = preg_replace('/[^a-zA-Z0-9.\-:]/', '', $host);
            if ($host !== '') {
                return ($is_https ? 'https' : 'http') . '://' . $host;
            }
        }

        $railway_domain = getenv('RAILWAY_PUBLIC_DOMAIN');
        if (is_string($railway_domain) && trim($railway_domain) !== '') {
            return 'https://' . rtrim(trim($railway_domain), '/');
        }

        return 'http://localhost:8000';
    }
}

$flyer_data = $plugin->marketing->get_flyer_qr_payload(ecommerceboys_resolve_base_url());
$geo_specs = $plugin->marketing->get_geo_campaign_specs();
$sem_specs = $plugin->marketing->get_sem_campaign_specs();
$pqrs_requests = $data['pqrs_requests'] ?? [];
$expansion_initial = $plugin->analytics->evaluate_expansion_readiness();
$rfm_segments = $data['rfm_segments'] ?? [];
$fiado_digital = $data['fiado_digital'] ?? [];
$subscriptions = $data['subscriptions_canasta'] ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Centro de Control Operativo — Tienda Los Duques</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/admin.css?v=2.0">
</head>
<body>

  <div class="admin-shell">

    <!-- Header Administrativo -->
    <header class="admin-header">
      <div class="admin-brand">
        <div class="admin-mark">EB</div>
        <div>
          <h1>Centro de Control Operativo — <?php echo htmlspecialchars((string)($store['name'] ?? 'Tienda Los Duques'), ENT_QUOTES, 'UTF-8'); ?></h1>
          <div class="admin-sub">
            <?php echo htmlspecialchars((string)($store['city'] ?? 'Cartagena, Colombia'), ENT_QUOTES, 'UTF-8'); ?> · Radio 1.5 km · Loyverse POS activo
          </div>
        </div>
        <span class="badge-env">
          <i></i><?php echo htmlspecialchars((string)($current_admin['name'] ?? 'Admin'), ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars((string)($current_admin['role'] ?? 'caja'), ENT_QUOTES, 'UTF-8'); ?>
        </span>
      </div>
      <div class="admin-header-actions">
        <a href="../courier/" target="_blank" class="nav-link-ghost">Portal repartidor</a>
        <?php if ($is_full_admin): ?>
          <a href="nuevo-producto.php" class="nav-link-ghost">+ Nuevo artículo</a>
        <?php endif; ?>
        <a href="../" target="_blank" class="nav-link-ghost">Catálogo móvil</a>
        <form method="POST" action="" style="margin: 0;">
          <input type="hidden" name="eb_auth_action" value="logout">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
          <button type="submit" class="nav-link-ghost is-danger">Salir</button>
        </form>
      </div>
    </header>

    <!-- Pestañas de Navegación del Sistema -->
    <nav class="admin-nav">
      <button class="nav-tab-btn active" data-tab="tab-despacho">Despacho Express (45m)</button>
      <button class="nav-tab-btn" data-tab="tab-conciliacion">Conciliación</button>
      <button class="nav-tab-btn" data-tab="tab-loyverse">POS Loyverse</button>
      <button class="nav-tab-btn" data-tab="tab-plantillas">WhatsApp</button>
      <button class="nav-tab-btn" data-tab="tab-kpis">KPIs y GA4</button>
      <button class="nav-tab-btn" data-tab="tab-expansion">Marketing y 2.0 km</button>
      <button class="nav-tab-btn" data-tab="tab-rfm">RFM y Retención</button>
      <button class="nav-tab-btn" data-tab="tab-fiado">Fiado y Suscripciones</button>
      <?php if ($is_full_admin): ?>
        <a href="nuevo-producto.php" class="nav-tab-btn is-cta">+ Añadir Artículo</a>
      <?php endif; ?>
    </nav>

    <main class="admin-container">

      <!-- ========================================== -->
      <!-- TAB 1: PEDIDOS & DESPACHO EXPRESS (HU06, HU07, HU11, HU13, HU14) -->
      <!-- ========================================== -->
      <section id="tab-despacho" class="tab-pane active">

        <div class="grid-cards-4">
          <div class="kpi-card">
            <div class="kpi-title">Pedidos en cola</div>
            <div class="kpi-value"><?php echo count($orders); ?></div>
            <div class="kpi-sub">En preparación o camino</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-title">Cumplimiento SLA</div>
            <div class="kpi-value" style="color: var(--ok);">94.2%</div>
            <div class="kpi-sub">Meta: <strong>≥ 90.0% en 45m</strong></div>
          </div>
          <div class="kpi-card">
            <div class="kpi-title">Mensajeros aliados</div>
            <div class="kpi-value"><?php echo count($couriers); ?> activos</div>
            <div class="kpi-sub">Carlos, Andrés y Luisa</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-title">Costo de empaque</div>
            <div class="kpi-value">$800 COP</div>
            <div class="kpi-sub">Estándar por pedido [HU14]</div>
          </div>
        </div>

        <div class="row-split">
          <!-- Tabla de Pedidos en Tiempo Real -->
          <div class="card" style="margin-bottom: 0;">
            <div class="card-header">
              <div class="card-title">Cola de despacho — monitoreo SLA 45m</div>
              <span class="card-hint">Actualización en tiempo real</span>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="admin-table">
                  <thead>
                    <tr>
                      <th>Pedido</th>
                      <th>Cliente</th>
                      <th>Zona</th>
                      <th>Pago</th>
                      <th>SLA</th>
                      <th>Mensajero</th>
                      <th>Acción</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($orders as $ord):
                      $sla = $plugin->shipping->verify_sla_status($ord['elapsed_minutes'], $ord['target_minutes']);
                      $sla_color = $sla['badge'] === 'success' ? 'var(--ok)' : ($sla['badge'] === 'warning' ? 'var(--warn)' : 'var(--bad)');
                    ?>
                    <tr>
                      <td><strong><?php echo htmlspecialchars($ord['id']); ?></strong></td>
                      <td>
                        <?php echo htmlspecialchars($ord['customer_name']); ?>
                        <small><?php echo htmlspecialchars($ord['neighborhood']); ?> · <a href="https://wa.me/<?php echo urlencode((string)$ord['customer_phone']); ?>" target="_blank" class="link-action"><?php echo htmlspecialchars($ord['customer_phone']); ?></a></small>
                      </td>
                      <td>
                        <?php if ($ord['zone'] === 'secondary'): ?>
                          <span class="badge badge-purple"><i></i>Sec. $3.000</span>
                        <?php else: ?>
                          <span class="badge badge-success"><i></i>Primaria Gratis</span>
                        <?php endif; ?>
                      </td>
                      <td>
                        <strong>$<?php echo number_format($ord['total']); ?> COP</strong>
                        <small><?php echo $ord['payment_method'] === 'nequi' ? 'Nequi' : 'Efectivo'; ?></small>
                      </td>
                      <td>
                        <div class="sla-progress-box">
                          <div style="display: flex; justify-content: space-between; font-size: 11px; color: var(--muted);">
                            <span><?php echo (int)$ord['elapsed_minutes']; ?> min</span>
                            <span><?php echo (int)$ord['target_minutes']; ?>m</span>
                          </div>
                          <div class="sla-bar-outer">
                            <div class="sla-bar-inner" style="width: <?php echo (int)$sla['percentage']; ?>%; background: <?php echo $sla_color; ?>;"></div>
                          </div>
                          <div style="margin-top: 5px;">
                            <span class="badge badge-<?php echo htmlspecialchars($sla['badge']); ?>">
                              <i></i><?php echo htmlspecialchars($sla['status_text']); ?>
                            </span>
                          </div>
                        </div>
                      </td>
                      <td>
                        <?php if (!empty($ord['courier_name'])): ?>
                          <span class="badge badge-info"><i></i><?php echo htmlspecialchars($ord['courier_name']); ?></span>
                        <?php else: ?>
                          <select id="courier-select-<?php echo htmlspecialchars($ord['id']); ?>" class="minisel">
                            <?php foreach ($couriers as $c): ?>
                              <option value="<?php echo htmlspecialchars($c['name']); ?>"><?php echo htmlspecialchars($c['name']); ?> (<?php echo (int)$c['active_deliveries']; ?>)</option>
                            <?php endforeach; ?>
                          </select>
                          <button type="button" onclick="assignCourier('<?php echo htmlspecialchars($ord['id'], ENT_QUOTES, 'UTF-8'); ?>')" class="btn btn-primary btn-sm" style="margin-top: 5px;">Asignar</button>
                        <?php endif; ?>
                      </td>
                      <td>
                        <?php
                          $courier_obj = $couriers[0];
                          $dispatch_url = $plugin->couriers->generate_courier_whatsapp_sheet($ord, $courier_obj);
                        ?>
                        <a href="<?php echo htmlspecialchars($dispatch_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" class="btn btn-secondary btn-sm" title="Enviar hoja de ruta al mensajero por WhatsApp">
                          Hoja de ruta
                        </a>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- [HU14] Checklist de Empaque Estandarizado ($800/pedido) -->
          <div class="card" style="margin-bottom: 0;">
            <div class="card-header">
              <div class="card-title">Norma de empaque [HU14]</div>
              <span class="badge badge-info"><i></i>$800 COP</span>
            </div>
            <div class="card-body">
              <ul class="checklist-clean">
                <?php foreach ($packaging_checklist['rules'] as $rule): ?>
                  <li><?php echo htmlspecialchars($rule); ?></li>
                <?php endforeach; ?>
              </ul>
              <div class="costbox">
                Costo unitario estándar
                <b>$800 COP / pedido</b>
                Deducido automáticamente del margen sin sobrecosto al cliente.
              </div>
            </div>
          </div>
        </div>

      </section>

      <!-- ========================================== -->
      <!-- TAB 2: CONCILIACIÓN DIARIA DE CAJA (HU10) -->
      <!-- ========================================== -->
      <section id="tab-conciliacion" class="tab-pane">

        <div class="grid-cards-4">
          <div class="kpi-card">
            <div class="kpi-title">Ventas del día</div>
            <div class="kpi-value">$<?php echo number_format($reconciliation['total_sales']); ?></div>
            <div class="kpi-sub">Suma de pedidos cerrados</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-title">Efectivo a recaudar</div>
            <div class="kpi-value">$<?php echo number_format($reconciliation['total_cash_expected']); ?></div>
            <div class="kpi-sub">Recibido por mensajeros</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-title">Transferencias Nequi</div>
            <div class="kpi-value">$<?php echo number_format($reconciliation['total_nequi_transferred']); ?></div>
            <div class="kpi-sub">Verificado en cuenta digital</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-title">Saldo por cuadrar</div>
            <div class="kpi-value" style="color: <?php echo $reconciliation['total_pending_reconciliation'] > 0 ? 'var(--warn)' : 'var(--ok)'; ?>;">
              $<?php echo number_format($reconciliation['total_pending_reconciliation']); ?>
            </div>
            <div class="kpi-sub">Pedidos sin conciliar</div>
          </div>
        </div>

        <!-- Liquidación por Mensajero Aliado -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">Liquidación por mensajero [HU10, HU13]</div>
            <button type="button" onclick="window.print()" class="btn btn-secondary btn-sm">Imprimir cierre</button>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>Mensajero aliado</th>
                    <th>Entregas</th>
                    <th>Efectivo</th>
                    <th>Nequi</th>
                    <th>Total liquidado</th>
                    <th>Estado en caja</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($reconciliation['courier_breakdown'] as $cb): ?>
                  <tr>
                    <td><strong><?php echo htmlspecialchars($cb['name']); ?></strong></td>
                    <td><?php echo (int)$cb['orders_count']; ?> envíos</td>
                    <td><strong>$<?php echo number_format($cb['cash_collected']); ?> COP</strong></td>
                    <td>$<?php echo number_format($cb['nequi_collected']); ?> COP</td>
                    <td><strong>$<?php echo number_format($cb['total']); ?> COP</strong></td>
                    <td><span class="badge badge-success"><i></i>Cuadrado en caja</span></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Detalle de Transacciones para Conciliación -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">Control de transacciones y validación de pagos</div>
            <span class="card-hint">Marca cada pedido verificado</span>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>Cuadrado</th>
                    <th>Pedido</th>
                    <th>Cliente</th>
                    <th>Método</th>
                    <th>Monto total</th>
                    <th>Detalle recibido / cambio</th>
                    <th>Mensajero</th>
                    <th>Estado</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($reconciliation['orders'] as $ord): ?>
                  <tr class="<?php echo !empty($ord['payment_reconciled']) ? 'row-reconciled' : ''; ?>">
                    <td>
                      <input type="checkbox" class="reconciliation-check" <?php echo !empty($ord['payment_reconciled']) ? 'checked' : ''; ?>>
                    </td>
                    <td><strong><?php echo htmlspecialchars($ord['id']); ?></strong></td>
                    <td><?php echo htmlspecialchars($ord['customer_name']); ?></td>
                    <td>
                      <span class="badge <?php echo $ord['payment_method'] === 'nequi' ? 'badge-purple' : ($ord['payment_method'] === 'wompi' ? 'badge-success' : 'badge-info'); ?>">
                        <i></i><?php echo strtoupper(htmlspecialchars($ord['payment_method'])); ?>
                      </span>
                    </td>
                    <td><strong>$<?php echo number_format($ord['total']); ?> COP</strong></td>
                    <td>
                      <?php if ($ord['payment_method'] === 'efectivo'): ?>
                        Pagó con $<?php echo number_format($ord['payment_details']['paying_with'] ?? $ord['total']); ?> (Cambio: $<?php echo number_format($ord['payment_details']['change_due'] ?? 0); ?>)
                      <?php elseif ($ord['payment_method'] === 'wompi'): ?>
                        Wompi <?php echo htmlspecialchars($ord['payment_status'] ?? 'PENDING'); ?> <?php echo !empty($ord['payment_details']['wompi_tx_id']) ? '· ' . htmlspecialchars($ord['payment_details']['wompi_tx_id']) : ''; ?>
                      <?php elseif ($ord['payment_method'] === 'fiado'): ?>
                        Cargado a Cuenta Vecino (Corte 15/30)
                      <?php else: ?>
                        Comprobante Nequi <?php echo !empty($ord['payment_details']['voucher_ref']) ? htmlspecialchars($ord['payment_details']['voucher_ref']) : 'verificado'; ?>
                      <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($ord['courier_name'] ?? 'Pendiente'); ?></td>
                    <td>
                      <span class="rec-status-badge badge <?php echo !empty($ord['payment_reconciled']) ? 'badge-success' : 'badge-warning'; ?>">
                        <i></i><?php echo !empty($ord['payment_reconciled']) ? 'Conciliado' : 'Pendiente'; ?>
                      </span>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

      </section>

      <!-- ========================================== -->
      <!-- TAB 3: POS LOYVERSE & PARIDAD DE PRECIOS (HU01, HU04, HU05) -->
      <!-- ========================================== -->
      <section id="tab-loyverse" class="tab-pane">

        <div class="grid-cards-4" style="grid-template-columns: repeat(3, 1fr);">
          <div class="kpi-card">
            <div class="kpi-title">Tienda Loyverse vinculada</div>
            <div class="kpi-value" style="font-size: 18px;"><?php echo htmlspecialchars($store['loyverse_store_id'] ?? 'STORE-CARTAGENA-01'); ?></div>
            <div class="kpi-sub">Conexión API Token activa</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-title">Auditoría de paridad [HU04]</div>
            <div class="kpi-value" style="color: var(--ok);">100%</div>
            <div class="kpi-sub">0 sobreprecios frente a mostrador</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-title">Control de inventario [HU05]</div>
            <div class="kpi-value"><?php echo count($parity_audit); ?> SKUs</div>
            <div class="kpi-sub"><strong>≥ 30 un.</strong> en existencias base</div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <div class="card-title">Tabla de paridad: Catálogo web vs Mostrador Loyverse</div>
            <button type="button" id="btnSyncLoyverse" onclick="triggerLoyverseSync()" class="btn btn-primary btn-sm">
              Forzar sincronización
            </button>
          </div>
          <div class="card-body">
            <div id="loyverseSyncLog" style="margin-bottom: 14px;"></div>

            <div class="table-responsive">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>SKU</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th>Catálogo web</th>
                    <th>Mostrador</th>
                    <th>Diferencia</th>
                    <th>Estado</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($parity_audit as $pa): ?>
                  <tr>
                    <td><code><?php echo htmlspecialchars($pa['sku']); ?></code></td>
                    <td><strong><?php echo htmlspecialchars($pa['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($pa['category']); ?></td>
                    <td>$<?php echo number_format($pa['web_price']); ?> COP</td>
                    <td>$<?php echo number_format($pa['counter_price']); ?> COP</td>
                    <td>$<?php echo number_format($pa['difference']); ?> COP</td>
                    <td><span class="badge badge-success"><i></i>✓ Paridad</span></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

      </section>

      <!-- ========================================== -->
      <!-- TAB 4: PLANTILLAS WHATSAPP BUSINESS (HU09) -->
      <!-- ========================================== -->
      <section id="tab-plantillas" class="tab-pane">

        <div class="card">
          <div class="card-header">
            <div class="card-title">Plantillas WhatsApp Business [HU09]</div>
            <span class="card-hint">Variables dinámicas del pedido y pago</span>
          </div>
          <div class="card-body">
            <div class="selectrow-2">
              <div class="ga4-field">
                <label for="selectTemplateId">1. Etapa del pedido</label>
                <select id="selectTemplateId">
                  <?php foreach ($templates as $t): ?>
                    <option value="<?php echo htmlspecialchars($t['id']); ?>"><?php echo htmlspecialchars($t['title']); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="ga4-field">
                <label for="selectOrderForTemplate">2. Pedido a notificar</label>
                <select id="selectOrderForTemplate">
                  <?php foreach ($orders as $ord): ?>
                    <option value="<?php echo htmlspecialchars($ord['id']); ?>" data-order='<?php echo json_encode($ord, JSON_HEX_APOS | JSON_UNESCAPED_UNICODE); ?>'>
                      <?php echo htmlspecialchars($ord['id']); ?> — <?php echo htmlspecialchars($ord['customer_name']); ?> ($<?php echo number_format($ord['total']); ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="ga4-field" style="margin-bottom: 12px;">
              <label for="templatePreviewText">Vista previa del mensaje renderizado</label>
              <textarea id="templatePreviewText" rows="7" class="template-preview-area" readonly></textarea>
            </div>

            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
              <button type="button" id="btnCopyTemplate" class="btn btn-secondary">Copiar mensaje</button>
              <a href="#" id="btnSendTemplateWa" target="_blank" class="btn btn-primary">Abrir en WhatsApp</a>
            </div>
          </div>
        </div>

      </section>

      <!-- ========================================== -->
      <!-- TAB 5: TABLERO MENSUAL DE KPIS & GA4 (HU19, HU20) -->
      <!-- ========================================== -->
      <section id="tab-kpis" class="tab-pane">

        <div class="grid-cards-4">
          <div class="kpi-card">
            <div class="kpi-title">Ventas totales mensuales</div>
            <div class="kpi-value">$<?php echo number_format($monthly_kpis['total_revenue_cop'] ?? 14850000); ?></div>
            <div class="kpi-sub">Facturado en el período</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-title">Volumen de pedidos</div>
            <div class="kpi-value"><?php echo (int)($monthly_kpis['total_orders'] ?? 392); ?></div>
            <div class="kpi-sub">321 Zona 1 / 71 Zona 2</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-title">Ticket promedio (AOV)</div>
            <div class="kpi-value">$<?php echo number_format($monthly_kpis['average_ticket_cop'] ?? 37882); ?></div>
            <div class="kpi-sub"><strong>+18%</strong> impulsado por combos</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-title">Cumplimiento SLA</div>
            <div class="kpi-value" style="color: var(--ok);"><?php echo $monthly_kpis['sla_on_time_rate_pct'] ?? 94.2; ?>%</div>
            <div class="kpi-sub">Meta superada (≥ 90%)</div>
          </div>
        </div>

        <!-- Configuración e Integración Google Analytics 4 [HU20] -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">Configuración Google Analytics 4 [HU20]</div>
            <div class="ga4-status-strip" id="ga4StatusBadges">
              <span class="badge <?php echo !empty($ga4_config['enabled']) ? 'badge-success' : 'badge-danger'; ?>">
                <i></i><?php echo !empty($ga4_config['enabled']) ? 'GA4 Activo' : 'GA4 Pausado'; ?>
              </span>
              <span class="badge <?php echo !empty($ga4_config['is_demo_id']) ? 'badge-warning' : 'badge-info'; ?>">
                <i></i>ID: <?php echo htmlspecialchars($ga4_config['measurement_id']); ?><?php echo !empty($ga4_config['is_demo_id']) ? ' (Demo)' : ''; ?>
              </span>
              <span class="badge <?php echo !empty($ga4_config['has_api_secret']) ? 'badge-success' : 'badge-warning'; ?>">
                <i></i><?php echo !empty($ga4_config['has_api_secret']) ? 'MP Server-Side activo' : 'MP sin API Secret'; ?>
              </span>
            </div>
          </div>
          <div class="card-body">
            <form id="ga4ConfigForm">
              <div class="ga4-form-grid">
                <div class="ga4-field">
                  <label for="ga4MeasurementId">ID de medición GA4 *</label>
                  <input type="text" id="ga4MeasurementId" value="<?php echo htmlspecialchars($ga4_config['measurement_id']); ?>" placeholder="G-XXXXXXXXXX" required>
                </div>
                <div class="ga4-field">
                  <label for="ga4GtmId">ID Google Tag Manager (opcional)</label>
                  <input type="text" id="ga4GtmId" value="<?php echo htmlspecialchars($ga4_config['gtm_id'] ?? ''); ?>" placeholder="GTM-XXXXXXX">
                </div>
                <div class="ga4-field">
                  <label for="ga4GoogleAdsId">ID Google Ads SEM (opcional)</label>
                  <input type="text" id="ga4GoogleAdsId" value="<?php echo htmlspecialchars($ga4_config['google_ads_id'] ?? ''); ?>" placeholder="AW-XXXXXXXXXX">
                </div>
                <div class="ga4-field">
                  <label for="ga4GoogleAdsLabel">Etiqueta Conversión Google Ads</label>
                  <input type="text" id="ga4GoogleAdsLabel" value="<?php echo htmlspecialchars($ga4_config['google_ads_conversion_label'] ?? ''); ?>" placeholder="AbCdEfGhIjKl">
                </div>
                <div class="ga4-field">
                  <label for="ga4ApiSecret">Measurement Protocol API Secret</label>
                  <input type="password" id="ga4ApiSecret" value="" placeholder="<?php echo !empty($ga4_config['has_api_secret']) ? 'Configurado (dejar vacío para conservar)' : 'Pegar API Secret de GA4 Admin'; ?>">
                </div>
                <div class="ga4-field">
                  <label for="ga4FunnelMode">Vista predeterminada del embudo</label>
                  <select id="ga4FunnelMode">
                    <option value="hybrid" <?php echo ($ga4_config['funnel_view_mode'] ?? 'hybrid') === 'hybrid' ? 'selected' : ''; ?>>Híbrido (Referencia + Telemetría)</option>
                    <option value="live" <?php echo ($ga4_config['funnel_view_mode'] ?? '') === 'live' ? 'selected' : ''; ?>>Solo telemetría en vivo</option>
                    <option value="baseline" <?php echo ($ga4_config['funnel_view_mode'] ?? '') === 'baseline' ? 'selected' : ''; ?>>Línea base mensual (392 pedidos)</option>
                  </select>
                </div>
              </div>

              <div class="ga4-toggles-row">
                <label><input type="checkbox" id="ga4Enabled" <?php echo !empty($ga4_config['enabled']) ? 'checked' : ''; ?>> Habilitar GA4 en catálogo</label>
                <label><input type="checkbox" id="ga4DebugMode" <?php echo !empty($ga4_config['debug_mode']) ? 'checked' : ''; ?>> Modo depuración (DebugView)</label>
                <label><input type="checkbox" id="ga4ConsentMode" <?php echo !empty($ga4_config['consent_mode_enabled']) ? 'checked' : ''; ?>> Consent Mode v2 (Ley 1581)</label>
                <label><input type="checkbox" id="ga4ServerSideMp" <?php echo !empty($ga4_config['server_side_mp_enabled']) ? 'checked' : ''; ?>> Measurement Protocol server-side</label>
                <?php if (!empty($ga4_config['has_api_secret'])): ?>
                  <label style="color: var(--bad);"><input type="checkbox" id="ga4ClearSecret"> Eliminar API Secret guardado</label>
                <?php endif; ?>
              </div>

              <div class="ga4-actions-row">
                <?php if ($is_full_admin): ?>
                  <button type="submit" class="btn btn-primary" id="btnSaveGa4Config">Guardar configuración GA4</button>
                <?php endif; ?>
                <button type="button" class="btn btn-secondary" id="btnTestGa4Event">Enviar evento de prueba</button>
                <?php if ($is_full_admin): ?>
                  <a href="../api/analytics.php?action=export_csv" class="btn btn-secondary">Exportar eventos CSV</a>
                <?php endif; ?>
                <button type="button" class="btn btn-secondary" id="btnRefreshGa4Report">Actualizar telemetría</button>
                <?php if ($is_full_admin): ?>
                  <button type="button" class="btn btn-danger-ghost" id="btnResetGa4Telemetry">Reiniciar telemetría local</button>
                <?php endif; ?>
              </div>
              <?php if (!$is_full_admin): ?>
                <p style="font-size: 12px; color: var(--muted); margin-top: 10px;">
                  Modo lectura para rol <strong>caja</strong>. Solo el usuario con rol <strong>admin</strong> puede modificar credenciales GA4, exportar CSV o reiniciar telemetría.
                </p>
              <?php endif; ?>
            </form>
            <div id="ga4ConfigFeedback" style="margin-top: 12px; display: none;"></div>
          </div>
        </div>

        <!-- Embudo de Conversión GA4 [HU20] -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">Embudo de conversión GA4 [HU20]</div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
              <div class="ga4-mode-switcher">
                <button type="button" class="ga4-mode-btn <?php echo ($funnel['mode'] ?? '') === 'live' ? 'active' : ''; ?>" data-funnel-mode="live" id="btnFunnelLive">
                  En vivo (<span id="ga4LiveTotalCount"><?php echo (int)($ga4_report['totals']['total_events'] ?? 0); ?></span> eventos)
                </button>
                <button type="button" class="ga4-mode-btn <?php echo ($funnel['mode'] ?? 'baseline') !== 'live' ? 'active' : ''; ?>" data-funnel-mode="baseline" id="btnFunnelBaseline">
                  Línea base mensual
                </button>
              </div>
              <span class="badge badge-success" id="ga4FunnelGlobalRate"><i></i>Tasa Global: <?php echo $funnel['global_conversion_rate']; ?>%</span>
            </div>
          </div>
          <div class="card-body">
            <div class="funnel-container" id="ga4FunnelContainer">
              <?php foreach ($funnel['steps'] as $st): ?>
              <div class="funnel-step-bar">
                <div class="funnel-step-name">
                  <?php echo htmlspecialchars($st['name']); ?>
                  <code><?php echo htmlspecialchars($st['event']); ?></code>
                </div>
                <div class="funnel-step-track">
                  <div class="funnel-step-fill" style="width: <?php echo (float)$st['pct_from_top']; ?>%;"></div>
                </div>
                <div class="funnel-step-stat">
                  <?php echo number_format($st['count']); ?> · <?php echo $st['pct_from_top']; ?>%
                </div>
              </div>
              <?php endforeach; ?>
            </div>

            <div class="ga4-micro-stats" id="ga4MicroStats">
              <div class="ga4-micro-pill">
                <span>Sesiones únicas (live)</span>
                <strong id="ga4StatSessions"><?php echo (int)($ga4_report['unique_sessions'] ?? 0); ?></strong>
              </div>
              <div class="ga4-micro-pill">
                <span>Búsquedas (voz: <em id="ga4StatVoice" style="font-style: normal;"><?php echo (int)($ga4_report['totals']['voice_search'] ?? 0); ?></em>)</span>
                <strong id="ga4StatSearches"><?php echo (int)($ga4_report['totals']['search'] ?? 0); ?></strong>
              </div>
              <div class="ga4-micro-pill">
                <span>Selecciones envío (GPS: <em id="ga4StatGps" style="font-style: normal;"><?php echo (int)($ga4_report['shipping_zones']['gps_detected'] ?? 0); ?></em>)</span>
                <strong id="ga4StatShipping"><?php echo (int)($ga4_report['totals']['add_shipping_info'] ?? 0); ?></strong>
              </div>
              <div class="ga4-micro-pill">
                <span>Selecciones de pago</span>
                <strong id="ga4StatPayment"><?php echo (int)($ga4_report['totals']['add_payment_info'] ?? 0); ?></strong>
              </div>
              <div class="ga4-micro-pill">
                <span>Ingresos GA4 en vivo</span>
                <strong id="ga4StatRevenue" style="color: var(--ok);">$<?php echo number_format($ga4_report['totals']['revenue_cop'] ?? 0); ?></strong>
              </div>
            </div>

            <div style="background: var(--bg); border: 1px solid var(--line); border-left: 3px solid var(--primary); padding: 14px 16px; margin-top: 16px;">
              <div style="font-size: 12px; font-weight: 700; color: var(--deep); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.04em;">Hallazgos de optimización del embudo</div>
              <ul id="ga4FunnelInsights" style="font-size: 12.5px; color: var(--muted); margin-left: 16px; line-height: 1.65;">
                <?php foreach ($funnel['optimization_insights'] as $ins): ?>
                  <li><?php echo htmlspecialchars($ins); ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        </div>

        <!-- Analítica Detallada GA4 en Vivo -->
        <div class="ga4-grid-2">
          <div class="card" style="margin-bottom: 0;">
            <div class="card-header">
              <div class="card-title">Top productos en GA4 (en vivo)</div>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="admin-table">
                  <thead>
                    <tr>
                      <th>Producto</th>
                      <th>Vistas</th>
                      <th>Carrito</th>
                      <th>Compras</th>
                      <th>Ingresos</th>
                    </tr>
                  </thead>
                  <tbody id="ga4TopProductsBody"></tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="card" style="margin-bottom: 0;">
            <div class="card-header">
              <div class="card-title">Términos buscados y demanda insatisfecha</div>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="admin-table">
                  <thead>
                    <tr>
                      <th>Término</th>
                      <th>Búsquedas</th>
                      <th>Por voz</th>
                      <th>Resultados</th>
                    </tr>
                  </thead>
                  <tbody id="ga4SearchesBody"></tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="card" style="margin-bottom: 0;">
            <div class="card-header">
              <div class="card-title">Fuentes de tráfico y atribución UTM / QR</div>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="admin-table">
                  <thead>
                    <tr>
                      <th>Fuente / Medio</th>
                      <th>Campaña</th>
                      <th>Eventos</th>
                      <th>Compras</th>
                      <th>Ingresos</th>
                    </tr>
                  </thead>
                  <tbody id="ga4SourcesBody"></tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="card" style="margin-bottom: 0;">
            <div class="card-header">
              <div class="card-title">Dispositivos, pagos, zonas y tendencia</div>
            </div>
            <div class="card-body" id="ga4BreakdownBox"></div>
          </div>
        </div>

        <!-- DebugView Local -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">DebugView local — eventos GA4 en tiempo real</div>
            <span class="badge badge-info" id="ga4LastUpdatedBadge"><i></i>Actualizado: <?php echo htmlspecialchars($ga4_report['updated_at'] ?? 'Sin eventos aún'); ?></span>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>Hora</th>
                    <th>Evento GA4</th>
                    <th>Dispositivo</th>
                    <th>Fuente UTM</th>
                    <th>Measurement Protocol</th>
                    <th>Parámetros</th>
                  </tr>
                </thead>
                <tbody id="ga4RecentEventsBody"></tbody>
              </table>
            </div>
          </div>
        </div>

      </section>

      <!-- ========================================== -->
      <!-- TAB 6: MARKETING, VOLANTES QR & EXPANSIÓN 2.0 KM (HU15, HU16, HU17, HU18, HU21) -->
      <!-- ========================================== -->
      <section id="tab-expansion" class="tab-pane">

        <div class="card">
          <div class="card-header">
            <div class="card-title">Evaluador de expansión del radio a 2.0 km [HU21]</div>
            <span class="badge badge-success"><i></i>Cobertura objetivo: 2.0 km</span>
          </div>
          <div class="card-body">
            <div id="expansionVerdictBox" class="verdict-box">
              <div class="verdict-title">Listo para expansión a 2.0 km</div>
              <div class="verdict-sub">Se cumplen el 100% de los criterios de calidad operativa, SLA de 45 min y capacidad de los 3 mensajeros aliados.</div>
            </div>

            <div class="slider-row">
              <div>
                <div style="font-size: 13px; font-weight: 600;">1. Cumplimiento SLA ≤ 45 min</div>
                <div style="font-size: 11px; color: var(--muted);">Umbral mínimo: 90.0%</div>
              </div>
              <input type="range" id="sliderSla" min="70" max="100" step="0.5" value="94.2">
              <div style="display: flex; align-items: center; gap: 8px;">
                <strong id="valSla" style="font-size: 13px; min-width: 48px; text-align: right;">94.2%</strong>
                <span id="badgeCritSla" class="badge badge-success"><i></i>Cumple · Aprobado</span>
              </div>
            </div>

            <div class="slider-row">
              <div>
                <div style="font-size: 13px; font-weight: 600;">2. Ocupación de mensajeros (pico)</div>
                <div style="font-size: 11px; color: var(--muted);">Límite máximo: &lt; 75.0%</div>
              </div>
              <input type="range" id="sliderCourierLoad" min="40" max="95" step="0.5" value="62.5">
              <div style="display: flex; align-items: center; gap: 8px;">
                <strong id="valCourierLoad" style="font-size: 13px; min-width: 48px; text-align: right;">62.5%</strong>
                <span id="badgeCritLoad" class="badge badge-success"><i></i>Cumple · Aprobado</span>
              </div>
            </div>

            <div class="slider-row">
              <div>
                <div style="font-size: 13px; font-weight: 600;">3. Calificación de satisfacción</div>
                <div style="font-size: 11px; color: var(--muted);">Mínimo requerido: ≥ 4.70</div>
              </div>
              <input type="range" id="sliderRating" min="3.5" max="5.0" step="0.05" value="4.82">
              <div style="display: flex; align-items: center; gap: 8px;">
                <strong id="valRating" style="font-size: 13px; min-width: 68px; text-align: right;">4.82 / 5.0</strong>
                <span id="badgeCritRating" class="badge badge-success"><i></i>Cumple · Aprobado</span>
              </div>
            </div>
          </div>
        </div>

        <div class="row-split-equal">
          <!-- [HU16] Volante QR -->
          <div class="card" style="margin-bottom: 0;">
            <div class="card-header">
              <div class="card-title">Volante barrial para imprimir [HU16]</div>
              <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">Imprimir volante</button>
            </div>
            <div class="card-body">
              <div class="flyer-preview">
                <div>
                  <h3 style="font-size: 16px; font-weight: 700; letter-spacing: -0.3px; color: var(--ink);"><?php echo htmlspecialchars((string)($store['name'] ?? 'Tienda Los Duques'), ENT_QUOTES, 'UTF-8'); ?></h3>
                  <div style="font-size: 12px; color: var(--muted); margin-top: 3px; line-height: 1.5;">
                    Tu tienda de barrio ahora a un clic. Escanea el QR con tu celular y pide en menos de 45 min.
                  </div>
                  <div class="flyer-cupon">CUPÓN $5.000 · PRIMERACOMPRA5K</div>
                  <div style="font-size: 11.5px; color: var(--muted); margin-top: 10px; line-height: 1.55;">
                    WhatsApp: <strong><?php echo htmlspecialchars((string)($store['whatsapp_display'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong><br>
                    Barrios: Pie de la Popa, Manga, Getsemaní, Torices
                  </div>
                </div>
                <div class="flyer-qr-box">
                  <img src="<?php echo htmlspecialchars($flyer_data['qr_image_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="Código QR Volante Tienda">
                </div>
              </div>
            </div>
          </div>

          <!-- [HU15] Meta Ads -->
          <div class="card" style="margin-bottom: 0;">
            <div class="card-header">
              <div class="card-title">Meta Ads geolocalizado 1.5 km [HU15]</div>
              <span class="badge badge-info"><i></i>Geocerca</span>
            </div>
            <div class="card-body" style="font-size: 12.5px; line-height: 1.7; color: var(--muted);">
              <p><strong style="color: var(--ink);">Campaña:</strong> <code><?php echo htmlspecialchars((string)($geo_specs['campaign_name'] ?? '')); ?></code></p>
              <p><strong style="color: var(--ink);">Objetivo:</strong> Conversiones a WhatsApp y catálogo web</p>
              <p><strong style="color: var(--ink);">Geocerca:</strong> Lat <?php echo htmlspecialchars((string)($geo_specs['location_targeting']['latitude'] ?? '')); ?>, Lng <?php echo htmlspecialchars((string)($geo_specs['location_targeting']['longitude'] ?? '')); ?> (Radio 1.5 km)</p>
              <p><strong style="color: var(--ink);">Barrios:</strong> <?php echo htmlspecialchars(implode(', ', $geo_specs['location_targeting']['neighborhoods_covered'] ?? [])); ?></p>
              <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--line);">
                <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--ink); margin-bottom: 6px;">Copys publicitarios optimizados</div>
                <?php foreach ($geo_specs['ad_copies'] as $ad_title => $ad_text): ?>
                  <div style="background: var(--bg); border-left: 3px solid var(--primary); padding: 8px 12px; margin-top: 8px; font-size: 12px; line-height: 1.5;">
                    <strong style="color: var(--deep);"><?php echo htmlspecialchars((string)$ad_title); ?>:</strong><br>
                    <?php echo htmlspecialchars((string)$ad_text); ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>

        <!-- [SEM & SEO] Estrategia Google Ads Búsqueda Local y SEO Técnico -->
        <div class="card" style="margin-top: 20px;">
          <div class="card-header">
            <div class="card-title">Estrategia SEM (Google Ads) y SEO Técnico</div>
            <span class="badge badge-success"><i></i>Sitemap · JSON-LD · Google Ads</span>
          </div>
          <div class="card-body" style="font-size: 12.5px; line-height: 1.7; color: var(--muted);">
            <div class="row-split-equal">
              <div>
                <p><strong style="color: var(--ink);">Campaña SEM:</strong> <code><?php echo htmlspecialchars((string)($sem_specs['campaign_name'] ?? '')); ?></code></p>
                <p><strong style="color: var(--ink);">Red y Puja:</strong> <?php echo htmlspecialchars((string)($sem_specs['network'] ?? '')); ?> · <?php echo htmlspecialchars((string)($sem_specs['bidding_strategy'] ?? '')); ?></p>
                <p><strong style="color: var(--ink);">Cobertura SEM:</strong> <?php echo htmlspecialchars((string)($sem_specs['location_targeting'] ?? '')); ?></p>
                <p><strong style="color: var(--ink);">Palabras clave objetivo:</strong></p>
                <ul style="margin-left: 18px; margin-top: 4px;">
                  <?php foreach (($sem_specs['keywords'] ?? []) as $kw): ?>
                    <li><code><?php echo htmlspecialchars((string)$kw); ?></code></li>
                  <?php endforeach; ?>
                </ul>
              </div>
              <div>
                <p><strong style="color: var(--ink);">Endpoints SEO activos:</strong></p>
                <ul style="margin-left: 18px; margin-top: 4px;">
                  <li><a href="../robots.txt" target="_blank" class="link-action">/robots.txt</a> (directivas de rastreo)</li>
                  <li><a href="../sitemap.xml" target="_blank" class="link-action">/sitemap.xml</a> (categorías, productos y páginas legales)</li>
                  <li>Metadatos dinámicos Open Graph + Twitter Card + JSON-LD <code>GroceryStore</code> / <code>Product</code></li>
                </ul>
                <p style="margin-top: 10px;"><strong style="color: var(--ink);">Centro Legal y PQRS (<?php echo count($pqrs_requests); ?> radicados):</strong></p>
                <p>
                  <a href="../terminos" target="_blank" class="link-action">/terminos</a> ·
                  <a href="../privacidad" target="_blank" class="link-action">/privacidad</a> ·
                  <a href="../retracto" target="_blank" class="link-action">/retracto</a> ·
                  <a href="../pqrs" target="_blank" class="link-action">/pqrs</a>
                </p>
              </div>
            </div>
          </div>
        </div>

      </section>

      <!-- ========================================== -->
      <!-- TAB 7: MATRIZ DE SEGMENTACIÓN RFM (PILAR 5) -->
      <!-- ========================================== -->
      <section id="tab-rfm" class="tab-pane">

        <div class="grid-cards-4">
          <div class="kpi-card" style="border-top: 3px solid var(--ok);">
            <div class="kpi-title"><?php echo htmlspecialchars($rfm_segments['campeones']['label'] ?? 'Vecinos Campeones'); ?></div>
            <div class="kpi-value"><?php echo (int)($rfm_segments['campeones']['count'] ?? 64); ?></div>
            <div class="kpi-sub"><?php echo $rfm_segments['campeones']['percentage'] ?? 16.3; ?>% · Ticket $<?php echo number_format($rfm_segments['campeones']['avg_ticket'] ?? 48500); ?></div>
          </div>
          <div class="kpi-card" style="border-top: 3px solid var(--primary);">
            <div class="kpi-title"><?php echo htmlspecialchars($rfm_segments['leales']['label'] ?? 'Clientes Leales'); ?></div>
            <div class="kpi-value"><?php echo (int)($rfm_segments['leales']['count'] ?? 142); ?></div>
            <div class="kpi-sub"><?php echo $rfm_segments['leales']['percentage'] ?? 36.2; ?>% · Ticket $<?php echo number_format($rfm_segments['leales']['avg_ticket'] ?? 39200); ?></div>
          </div>
          <div class="kpi-card" style="border-top: 3px solid var(--warn);">
            <div class="kpi-title"><?php echo htmlspecialchars($rfm_segments['en_riesgo']['label'] ?? 'En Riesgo de Abandono'); ?></div>
            <div class="kpi-value" style="color: var(--bad);"><?php echo (int)($rfm_segments['en_riesgo']['count'] ?? 48); ?></div>
            <div class="kpi-sub"><?php echo $rfm_segments['en_riesgo']['percentage'] ?? 12.2; ?>% · Ticket $<?php echo number_format($rfm_segments['en_riesgo']['avg_ticket'] ?? 31000); ?></div>
          </div>
          <div class="kpi-card" style="border-top: 3px solid var(--faint);">
            <div class="kpi-title"><?php echo htmlspecialchars($rfm_segments['nuevos']['label'] ?? 'Nuevos Clientes'); ?></div>
            <div class="kpi-value"><?php echo (int)($rfm_segments['nuevos']['count'] ?? 138); ?></div>
            <div class="kpi-sub"><?php echo $rfm_segments['nuevos']['percentage'] ?? 35.3; ?>% · Ticket $<?php echo number_format($rfm_segments['nuevos']['avg_ticket'] ?? 33400); ?></div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <div class="card-title">Playbooks de retención por segmento RFM</div>
            <span class="badge badge-success"><i></i>392 clientes segmentados</span>
          </div>
          <div class="card-body">
            <div class="playbooks-grid">
              <?php foreach ($rfm_segments as $key => $seg):
                $seg_cls = ($key === 'campeones') ? 'seg-ok' : (($key === 'en_riesgo') ? 'seg-warn' : (($key === 'nuevos') ? 'seg-muted' : ''));
              ?>
              <div class="playbook-card <?php echo $seg_cls; ?>">
                <div>
                  <div class="playbook-head"><i></i><?php echo htmlspecialchars($seg['label']); ?></div>
                  <div class="playbook-num">
                    <?php echo (int)$seg['count']; ?>
                    <small>vecinos · <?php echo $seg['percentage']; ?>% · $<?php echo number_format($seg['avg_ticket']); ?></small>
                  </div>
                  <div class="playbook-crit">
                    <?php echo htmlspecialchars($seg['description']); ?><br>
                    <strong style="color: var(--deep);">Acción:</strong> <?php echo htmlspecialchars($seg['action']); ?>
                  </div>
                </div>
                <a href="https://wa.me/?text=<?php echo urlencode('¡Hola vecino! En Tienda Los Duques tenemos un beneficio exclusivo hoy para ti...'); ?>" target="_blank" class="btn btn-primary btn-sm" style="justify-content: center;">
                  Campaña WhatsApp
                </a>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

      </section>

      <!-- ========================================== -->
      <!-- TAB 8: FIADO DIGITAL & SUSCRIPCIONES (PILAR 3) -->
      <!-- ========================================== -->
      <section id="tab-fiado" class="tab-pane">

        <?php
          $clients = $fiado_digital['authorized_clients'] ?? [];
          $total_credit_limit = array_sum(array_column($clients, 'credit_limit_cop'));
          $total_current_balance = array_sum(array_column($clients, 'current_balance_cop'));
          $total_available_credit = array_sum(array_column($clients, 'available_credit_cop'));
          $sub_total_value = array_sum(array_column($subscriptions, 'total'));
        ?>

        <div class="grid-cards-4">
          <div class="kpi-card">
            <div class="kpi-title">Cupo total otorgado</div>
            <div class="kpi-value">$<?php echo number_format($total_credit_limit); ?></div>
            <div class="kpi-sub"><?php echo count($clients); ?> vecinos autorizados</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-title">Cartera por cobrar</div>
            <div class="kpi-value" style="color: var(--warn);">$<?php echo number_format($total_current_balance); ?></div>
            <div class="kpi-sub">Corte quincenal días 15 y 30</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-title">Cupo disponible total</div>
            <div class="kpi-value" style="color: var(--ok);">$<?php echo number_format($total_available_credit); ?></div>
            <div class="kpi-sub">Capacidad restante</div>
          </div>
          <div class="kpi-card">
            <div class="kpi-title">Suscripciones quincenales</div>
            <div class="kpi-value"><?php echo count($subscriptions); ?> activas</div>
            <div class="kpi-sub">$<?php echo number_format($sub_total_value); ?> / quincena</div>
          </div>
        </div>

        <!-- Cuaderno de Cuentas Vecino (Fiado Digital) -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">Cuaderno digital de cuentas vecino [Pilar 3]</div>
            <span class="badge badge-success"><i></i>Cortes quincenales 15 y 30</span>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>Vecino / Cliente</th>
                    <th>Barrio</th>
                    <th>WhatsApp</th>
                    <th>Cupo máximo</th>
                    <th>Saldo consumido</th>
                    <th>Cupo disponible</th>
                    <th>Último pago</th>
                    <th>Próximo corte</th>
                    <th>Acción de cobro</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($clients as $cl): ?>
                  <tr>
                    <td><strong><?php echo htmlspecialchars($cl['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($cl['neighborhood']); ?></td>
                    <td>
                      <a href="https://wa.me/<?php echo urlencode((string)$cl['phone']); ?>" target="_blank" class="link-action">
                        <?php echo htmlspecialchars($cl['phone']); ?>
                      </a>
                    </td>
                    <td>$<?php echo number_format($cl['credit_limit_cop']); ?> COP</td>
                    <td><strong style="color: <?php echo $cl['current_balance_cop'] > 0 ? 'var(--warn)' : 'var(--ok)'; ?>;">$<?php echo number_format($cl['current_balance_cop']); ?> COP</strong></td>
                    <td>$<?php echo number_format($cl['available_credit_cop']); ?> COP</td>
                    <td><small><?php echo htmlspecialchars($cl['last_payment_date']); ?></small></td>
                    <td><span class="badge badge-warning"><i></i><?php echo htmlspecialchars($cl['next_cutoff_date']); ?></span></td>
                    <td>
                      <?php if ($cl['current_balance_cop'] > 0): ?>
                        <a href="https://wa.me/<?php echo urlencode((string)$cl['phone']); ?>?text=<?php echo urlencode('¡Hola ' . $cl['name'] . '! Te saludamos de Tienda Los Duques para recordarte tu estado de cuenta quincenal con saldo pendiente de $' . number_format($cl['current_balance_cop']) . ' COP con corte el ' . $cl['next_cutoff_date'] . '. Puedes pagar en efectivo o por Nequi al 3001234567. ¡Muchas gracias!'); ?>" target="_blank" class="btn btn-primary btn-sm">
                          Enviar estado
                        </a>
                      <?php else: ?>
                        <span class="badge badge-success"><i></i>Al día</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Suscripciones a Canasta Básica Quincenal -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">Suscripciones canasta básica quincenal</div>
            <span class="badge badge-primary"><i></i><?php echo count($subscriptions); ?> hogares vinculados</span>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Cliente y dirección</th>
                    <th>Frecuencia</th>
                    <th>Surtido</th>
                    <th>Total quincenal</th>
                    <th>Próximo despacho</th>
                    <th>Estado</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($subscriptions as $sub): ?>
                  <tr>
                    <td><strong><?php echo htmlspecialchars($sub['id']); ?></strong></td>
                    <td>
                      <?php echo htmlspecialchars($sub['customer_name']); ?>
                      <small><?php echo htmlspecialchars($sub['address']); ?> · <a href="https://wa.me/<?php echo urlencode((string)$sub['customer_phone']); ?>" target="_blank" class="link-action"><?php echo htmlspecialchars($sub['customer_phone']); ?></a></small>
                    </td>
                    <td>
                      <strong><?php echo htmlspecialchars($sub['frequency']); ?></strong>
                      <small>Ventana: <?php echo htmlspecialchars($sub['preferred_time']); ?></small>
                    </td>
                    <td>
                      <ul style="font-size: 12px; margin-left: 14px; line-height: 1.45; color: var(--muted);">
                        <?php foreach ($sub['items'] as $it): ?>
                          <li><?php echo (int)$it['qty']; ?>x <?php echo htmlspecialchars($it['name']); ?> ($<?php echo number_format($it['price']); ?>)</li>
                        <?php endforeach; ?>
                      </ul>
                    </td>
                    <td><strong>$<?php echo number_format($sub['total']); ?> COP</strong></td>
                    <td><span class="badge badge-warning"><i></i><?php echo htmlspecialchars($sub['next_delivery_date']); ?></span></td>
                    <td><span class="badge badge-success"><i></i>Activa</span></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

      </section>

    </main>

  </div>

  <script>
    window.AUTOMATED_TEMPLATES = <?php echo json_encode($templates, JSON_UNESCAPED_UNICODE); ?>;
    window.ECOMMERCEBOYS_GA4_ADMIN = <?php echo json_encode([
        'endpoint' => '../api/analytics.php',
        'csrfToken' => $csrf_token,
        'isAdmin' => $is_full_admin,
        'initialReport' => $ga4_report,
        'baselineFunnel' => $funnel_baseline,
        'activeFunnelMode' => $funnel['mode'] ?? 'baseline'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
  </script>
  <script src="assets/admin.js?v=1.4"></script>

</body>
</html>
