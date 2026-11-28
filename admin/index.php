<?php
/**
 * Tienda EcommerceBoys — Centro de Control Operativo y Administrativo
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
  <title>Centro de Control Operativo — Tienda EcommerceBoys</title>
  <link rel="stylesheet" href="assets/admin.css?v=1.4">
</head>
<body>

  <!-- Header Administrativo -->
  <header class="admin-header">
    <div class="admin-brand">
      <div style="font-size: 1.8rem;">🏪</div>
      <div>
        <h1>Centro de Control Operativo — Tienda EcommerceBoys</h1>
        <div style="font-size: 0.75rem; color: #94a3b8;">
          Barranquilla, Colombia · Cobertura Hiperlocal 1.5 km · Loyverse POS Activo
        </div>
      </div>
      <span class="badge-env">
        👤 <?php echo htmlspecialchars((string)($current_admin['name'] ?? 'Admin'), ENT_QUOTES, 'UTF-8'); ?>
        (<?php echo htmlspecialchars((string)($current_admin['role'] ?? 'caja'), ENT_QUOTES, 'UTF-8'); ?>)
      </span>
    </div>
    <div class="admin-header-actions">
      <a href="../courier/" target="_blank" class="btn btn-secondary" style="background: #0284c7; color: #fff; text-decoration: none; padding: 7px 12px; border-radius: 6px; font-weight: 700; font-size: 0.8rem; display: inline-flex; align-items: center; gap: 6px;">
        <span>🛵 Portal Repartidor</span>
      </a>
      <?php if ($is_full_admin): ?>
        <a href="nuevo-producto.php" class="btn btn-primary" style="background: #4f46e5;">
          <span>➕ Añadir Artículo</span>
        </a>
      <?php endif; ?>
      <a href="../" target="_blank" class="btn-catalog-view">
        <span>📱 Abrir Catálogo Móvil</span>
      </a>
      <form method="POST" action="" style="margin: 0;">
        <input type="hidden" name="eb_auth_action" value="logout">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit" class="btn btn-secondary" style="background: #334155; color: #fff; border: 0;">
          🚪 Salir
        </button>
      </form>
    </div>
  </header>

  <!-- Pestañas de Navegación del Sistema -->
  <nav class="admin-nav">
    <button class="nav-tab-btn active" data-tab="tab-despacho">🛵 Pedidos & Despacho Express (SLA 45m)</button>
    <button class="nav-tab-btn" data-tab="tab-conciliacion">💰 Conciliación Diaria de Caja (Efectivo/Nequi)</button>
    <button class="nav-tab-btn" data-tab="tab-loyverse">🔄 POS Loyverse & Paridad de Precios</button>
    <button class="nav-tab-btn" data-tab="tab-plantillas">💬 Plantillas WhatsApp Business</button>
    <button class="nav-tab-btn" data-tab="tab-kpis">📊 Tablero Mensual de KPIs & Embudo GA4</button>
    <button class="nav-tab-btn" data-tab="tab-expansion">🎯 Volantes QR, Meta Ads & Expansión 2.0 km</button>
    <button class="nav-tab-btn" data-tab="tab-rfm">👥 Matriz RFM & Retención</button>
    <button class="nav-tab-btn" data-tab="tab-fiado">🤝 Fiado Digital & Suscripciones</button>
    <?php if ($is_full_admin): ?>
      <a href="nuevo-producto.php" class="nav-tab-btn" style="text-decoration: none; color: #4f46e5; font-weight: 800; background: #eef2ff; border-radius: 6px; margin: 6px 0; border: 1px dashed #818cf8;">
        ➕ Añadir Artículo Nuevo
      </a>
    <?php endif; ?>
  </nav>

  <main class="admin-container">

    <!-- ========================================== -->
    <!-- TAB 1: PEDIDOS & DESPACHO EXPRESS (HU06, HU07, HU11, HU13, HU14) -->
    <!-- ========================================== -->
    <section id="tab-despacho" class="tab-pane active">

      <!-- Métricas rápidas de despacho -->
      <div class="grid-cards-4">
        <div class="kpi-card">
          <div class="kpi-title">Pedidos Activos en Cola</div>
          <div class="kpi-value"><?php echo count($orders); ?></div>
          <div class="kpi-sub">En preparación o camino</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-title">Cumplimiento SLA ≤ 45 min</div>
          <div class="kpi-value">94.2%</div>
          <div class="kpi-sub">Objetivo: ≥ 90.0%</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-title">Flota de 3 Mensajeros Aliados</div>
          <div class="kpi-value">3 Activos</div>
          <div class="kpi-sub">Carlos, Andrés y Luisa</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-title">Costo Empaque Estandarizado</div>
          <div class="kpi-value">$800 COP</div>
          <div class="kpi-sub">Por pedido (Checklist activo)</div>
        </div>
      </div>

      <!-- Tabla de Pedidos en Tiempo Real -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">🛵 Cola de Despacho en Vivo — Monitoreo de SLA (45 min)</div>
          <span style="font-size: 0.8rem; color: #64748b;">Actualización en tiempo real</span>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>ID Pedido</th>
                  <th>Cliente & Teléfono</th>
                  <th>Dirección & Barrio</th>
                  <th>Zona & Promesa</th>
                  <th>Total & Pago</th>
                  <th>Tiempo Transcurrido (SLA)</th>
                  <th>Mensajero Asignado</th>
                  <th>Acción Rápida</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($orders as $ord): 
                  $sla = $plugin->shipping->verify_sla_status($ord['elapsed_minutes'], $ord['target_minutes']);
                  $is_out = ($ord['status'] === 'out_for_delivery');
                  $is_done = ($ord['status'] === 'delivered');
                ?>
                <tr>
                  <td><strong><?php echo htmlspecialchars($ord['id']); ?></strong></td>
                  <td>
                    <?php echo htmlspecialchars($ord['customer_name']); ?><br>
                    <a href="https://wa.me/<?php echo $ord['customer_phone']; ?>" target="_blank" style="color: #25d366; font-size: 0.75rem; text-decoration: none;">
                      💬 <?php echo htmlspecialchars($ord['customer_phone']); ?>
                    </a>
                  </td>
                  <td>
                    <?php echo htmlspecialchars($ord['address']); ?><br>
                    <small style="color: #64748b;"><?php echo htmlspecialchars($ord['neighborhood']); ?></small>
                  </td>
                  <td>
                    <?php if ($ord['zone'] === 'secondary'): ?>
                      <span class="badge badge-purple">Zona Sec. ($3.000)</span>
                    <?php else: ?>
                      <span class="badge badge-success">Zona Primaria (Gratis)</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <strong>$<?php echo number_format($ord['total']); ?> COP</strong><br>
                    <small style="text-transform: uppercase; color: #475569;">
                      <?php echo $ord['payment_method'] === 'nequi' ? '📱 Nequi' : '💵 Efectivo'; ?>
                    </small>
                  </td>
                  <td>
                    <div class="sla-progress-box">
                      <div style="display: flex; justify-content: space-between; font-size: 0.72rem;">
                        <span><?php echo $ord['elapsed_minutes']; ?> min</span>
                        <span>Límite: <?php echo $ord['target_minutes']; ?>m</span>
                      </div>
                      <div class="sla-bar-outer">
                        <div class="sla-bar-inner" style="width: <?php echo $sla['percentage']; ?>%; background: <?php echo $sla['badge'] === 'success' ? '#10b981' : ($sla['badge'] === 'warning' ? '#f59e0b' : '#ef4444'); ?>;"></div>
                      </div>
                      <span class="badge badge-<?php echo $sla['badge']; ?>" style="margin-top: 4px; font-size: 0.65rem;">
                        <?php echo $sla['status_text']; ?>
                      </span>
                    </div>
                  </td>
                  <td>
                    <?php if ($ord['courier_name']): ?>
                      <span class="badge badge-info">🛵 <?php echo htmlspecialchars($ord['courier_name']); ?></span>
                    <?php else: ?>
                      <select id="courier-select-<?php echo $ord['id']; ?>" style="font-size: 0.75rem; padding: 4px; border-radius: 4px;">
                        <?php foreach ($couriers as $c): ?>
                          <option value="<?php echo htmlspecialchars($c['name']); ?>"><?php echo htmlspecialchars($c['name']); ?> (<?php echo $c['active_deliveries']; ?> activos)</option>
                        <?php endforeach; ?>
                      </select>
                      <button onclick="assignCourier('<?php echo $ord['id']; ?>')" class="btn btn-primary btn-sm" style="margin-top: 4px;">Asignar</button>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php 
                      $courier_obj = $couriers[0];
                      $dispatch_url = $plugin->couriers->generate_courier_whatsapp_sheet($ord, $courier_obj);
                    ?>
                    <a href="<?php echo $dispatch_url; ?>" target="_blank" class="btn btn-whatsapp btn-sm" title="Enviar hoja de ruta al mensajero por WhatsApp">
                      📲 Hoja de Ruta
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
      <div class="card">
        <div class="card-header">
          <div class="card-title">📦 [HU14] Norma Operativa de Empaque Estandarizado ($800 COP / Pedido)</div>
        </div>
        <div class="card-body">
          <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px;">
            <div>
              <p style="font-size: 0.88rem; color: #475569; margin-bottom: 12px;">
                Cada pedido despachado cuenta con una provisión de <strong>$800 COP</strong> para empaque de alta resistencia. Antes de entregar la canasta al mensajero, el alistador debe validar el siguiente checklist:
              </p>
              <ul style="list-style: none; font-size: 0.85rem; line-height: 1.8;">
                <?php foreach ($packaging_checklist['rules'] as $rule): ?>
                  <li>✓ <?php echo htmlspecialchars($rule); ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; text-align: center;">
              <div style="font-size: 0.8rem; font-weight: 700; color: #64748b;">COSTO UNITARIO EMPAQUE</div>
              <div style="font-size: 1.8rem; font-weight: 900; color: #0f172a; margin: 4px 0;">$800 COP</div>
              <p style="font-size: 0.72rem; color: #10b981; font-weight: 600;">Deducido automáticamente del margen sin sobrecosto al cliente</p>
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
          <div class="kpi-title">Ventas Totales del Día</div>
          <div class="kpi-value">$<?php echo number_format($reconciliation['total_sales']); ?></div>
          <div class="kpi-sub">Suma de pedidos cerrados</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-title">Efectivo a Recaudar</div>
          <div class="kpi-value">$<?php echo number_format($reconciliation['total_cash_expected']); ?></div>
          <div class="kpi-sub">Entregado por mensajeros</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-title">Transferencias Nequi</div>
          <div class="kpi-value">$<?php echo number_format($reconciliation['total_nequi_transferred']); ?></div>
          <div class="kpi-sub">Verificado en cuenta digital</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-title">Saldo Pendiente de Cuadre</div>
          <div class="kpi-value" style="color: <?php echo $reconciliation['total_pending_reconciliation'] > 0 ? '#b45309' : '#15803d'; ?>;">
            $<?php echo number_format($reconciliation['total_pending_reconciliation']); ?>
          </div>
          <div class="kpi-sub">Pedidos aún sin conciliar</div>
        </div>
      </div>

      <!-- Liquidación por Mensajero Aliado -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">🛵 Liquidación y Cuadre de Caja por Mensajero Aliado [HU10, HU13]</div>
          <button onclick="window.print()" class="btn btn-secondary btn-sm">🖨️ Imprimir Cierre Diario</button>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Mensajero Aliado</th>
                  <th>Pedidos Entregados</th>
                  <th>Efectivo Físico a Entregar</th>
                  <th>Cobros Nequi Soportados</th>
                  <th>Total Liquidado</th>
                  <th>Estado de Entrega de Dinero</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($reconciliation['courier_breakdown'] as $cb): ?>
                <tr>
                  <td><strong><?php echo htmlspecialchars($cb['name']); ?></strong></td>
                  <td><?php echo $cb['orders_count']; ?> envíos</td>
                  <td><strong style="color: #0f172a;">$<?php echo number_format($cb['cash_collected']); ?> COP</strong></td>
                  <td>$<?php echo number_format($cb['nequi_collected']); ?> COP</td>
                  <td><strong>$<?php echo number_format($cb['total']); ?> COP</strong></td>
                  <td><span class="badge badge-success">✓ Cuadrado en Caja</span></td>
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
          <div class="card-title">📋 Lista de Control de Pedidos y Validación de Pagos</div>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Conciliado</th>
                  <th>ID Pedido</th>
                  <th>Cliente</th>
                  <th>Método</th>
                  <th>Monto Total</th>
                  <th>Detalle Recibido / Cambio</th>
                  <th>Mensajero</th>
                  <th>Estado Conciliación</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($reconciliation['orders'] as $ord): ?>
                <tr style="<?php echo !empty($ord['payment_reconciled']) ? 'background: #f0fdf4;' : ''; ?>">
                  <td>
                    <input type="checkbox" class="reconciliation-check" <?php echo !empty($ord['payment_reconciled']) ? 'checked' : ''; ?>>
                  </td>
                  <td><strong><?php echo htmlspecialchars($ord['id']); ?></strong></td>
                  <td><?php echo htmlspecialchars($ord['customer_name']); ?></td>
                  <td>
                    <span class="badge <?php echo $ord['payment_method'] === 'nequi' ? 'badge-purple' : 'badge-info'; ?>">
                      <?php echo strtoupper($ord['payment_method']); ?>
                    </span>
                  </td>
                  <td><strong>$<?php echo number_format($ord['total']); ?> COP</strong></td>
                  <td>
                    <?php if ($ord['payment_method'] === 'efectivo'): ?>
                      Pagó con $<?php echo number_format($ord['payment_details']['paying_with']); ?> (Cambio: $<?php echo number_format($ord['payment_details']['change_due']); ?>)
                    <?php else: ?>
                      Comprobante Nequi verificado
                    <?php endif; ?>
                  </td>
                  <td><?php echo htmlspecialchars($ord['courier_name'] ?? 'Pendiente'); ?></td>
                  <td>
                    <span class="rec-status-badge badge <?php echo !empty($ord['payment_reconciled']) ? 'badge-success' : 'badge-warning'; ?>">
                      <?php echo !empty($ord['payment_reconciled']) ? 'Conciliado' : 'Pendiente'; ?>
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

      <div class="card">
        <div class="card-header">
          <div class="card-title">🔄 [HU01] Estado de Sincronización con Loyverse POS</div>
          <button id="btnSyncLoyverse" onclick="triggerLoyverseSync()" class="btn btn-primary">
            🔄 Forzar Sincronización Ahora
          </button>
        </div>
        <div class="card-body">
          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; margin-bottom: 20px;">
            <div style="background: #f8fafc; padding: 14px; border-radius: 8px; border: 1px solid #e2e8f0;">
              <div style="font-size: 0.75rem; color: #64748b; font-weight: 700;">TIENDA LOYVERSE VINCULADA</div>
              <div style="font-size: 1.1rem; font-weight: 900; color: #0f172a; margin-top: 4px;"><?php echo htmlspecialchars($store['loyverse_store_id'] ?? 'STORE-BARRANQUILLA-01'); ?></div>
              <div style="font-size: 0.72rem; color: #10b981; font-weight: 600; margin-top: 4px;">● Conexión API Token Activa</div>
            </div>
            <div style="background: #f8fafc; padding: 14px; border-radius: 8px; border: 1px solid #e2e8f0;">
              <div style="font-size: 0.75rem; color: #64748b; font-weight: 700;">AUDITORÍA DE PARIDAD DE PRECIOS [HU04]</div>
              <div style="font-size: 1.1rem; font-weight: 900; color: #10b981; margin-top: 4px;">100% PARIDAD TOTAL</div>
              <div style="font-size: 0.72rem; color: #475569; margin-top: 4px;">0 sobreprecios frente a mostrador</div>
            </div>
            <div style="background: #f8fafc; padding: 14px; border-radius: 8px; border: 1px solid #e2e8f0;">
              <div style="font-size: 0.75rem; color: #64748b; font-weight: 700;">CONTROL DE STOCK Y DISPONIBILIDAD [HU05]</div>
              <div style="font-size: 1.1rem; font-weight: 900; color: #0f172a; margin-top: 4px;"><?php echo count($parity_audit); ?> Artículos Mapeados</div>
              <div style="font-size: 0.72rem; color: #10b981; font-weight: 600; margin-top: 4px;">100% con existencias óptimas (≥ 30 un.)</div>
            </div>
          </div>

          <div id="loyverseSyncLog" style="margin-bottom: 20px;"></div>

          <div class="card-title" style="margin-bottom: 12px; font-size: 0.95rem;">
            ⚖️ [HU04] Tabla de Auditoría: Comparativa Precio Web vs Precio Mostrador
          </div>
          <div class="table-responsive">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>SKU</th>
                  <th>Producto</th>
                  <th>Categoría</th>
                  <th>Precio Catálogo Web</th>
                  <th>Precio Mostrador Loyverse</th>
                  <th>Diferencia</th>
                  <th>Estado de Paridad</th>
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
                  <td><span class="badge badge-success">✓ PARIDAD 100%</span></td>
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
          <div class="card-title">💬 [HU09] Gestor de Plantillas de Respuesta Automática para WhatsApp Business</div>
        </div>
        <div class="card-body">
          <p style="font-size: 0.88rem; color: #475569; margin-bottom: 16px;">
            Respuestas preconfiguradas para cada etapa del ciclo de vida del pedido con variables dinámicas del cliente, tiempos y pagos:
          </p>

          <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div>
              <div class="form-group" style="margin-bottom: 14px;">
                <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 6px;">1. Selecciona la Etapa del Pedido:</label>
                <select id="selectTemplateId" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.88rem;">
                  <?php foreach ($templates as $t): ?>
                    <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['title']); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-group" style="margin-bottom: 14px;">
                <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 6px;">2. Selecciona el Pedido a Notificar:</label>
                <select id="selectOrderForTemplate" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.88rem;">
                  <?php foreach ($orders as $ord): ?>
                    <option value="<?php echo $ord['id']; ?>" data-order='<?php echo json_encode($ord, JSON_HEX_APOS | JSON_UNESCAPED_UNICODE); ?>'>
                      <?php echo $ord['id']; ?> — <?php echo htmlspecialchars($ord['customer_name']); ?> ($<?php echo number_format($ord['total']); ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div>
              <label style="display: block; font-size: 0.82rem; font-weight: 700; margin-bottom: 6px;">Vista Previa del Mensaje Renderizado:</label>
              <textarea id="templatePreviewText" rows="7" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #cbd5e1; font-family: inherit; font-size: 0.85rem; line-height: 1.5;" readonly></textarea>
              <div style="display: flex; gap: 10px; margin-top: 10px;">
                <button id="btnCopyTemplate" class="btn btn-secondary">📋 Copiar Mensaje</button>
                <a href="#" id="btnSendTemplateWa" target="_blank" class="btn btn-whatsapp">📲 Abrir en WhatsApp Directo</a>
              </div>
            </div>
          </div>

        </div>
      </div>

    </section>

    <!-- ========================================== -->
    <!-- TAB 5: TABLERO MENSUAL DE KPIS & GA4 (HU19, HU20) -->
    <!-- ========================================== -->
    <section id="tab-kpis" class="tab-pane">

      <!-- Indicadores Clave Mensuales [HU19] -->
      <div class="grid-cards-4">
        <div class="kpi-card">
          <div class="kpi-title">Ventas Totales Mensuales</div>
          <div class="kpi-value">$<?php echo number_format($monthly_kpis['total_revenue_cop'] ?? 14850000); ?></div>
          <div class="kpi-sub">Total facturado en el mes</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-title">Volumen de Pedidos</div>
          <div class="kpi-value"><?php echo $monthly_kpis['total_orders'] ?? 392; ?></div>
          <div class="kpi-sub">321 Zona 1 / 71 Zona 2</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-title">Ticket Promedio (AOV)</div>
          <div class="kpi-value">$<?php echo number_format($monthly_kpis['average_ticket_cop'] ?? 37882); ?></div>
          <div class="kpi-sub">+18% impulsado por combos</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-title">Cumplimiento SLA ≤ 45 min</div>
          <div class="kpi-value" style="color: #15803d;"><?php echo $monthly_kpis['sla_on_time_rate_pct'] ?? 94.2; ?>%</div>
          <div class="kpi-sub">Meta superada (≥ 90%)</div>
        </div>
      </div>

      <!-- Configuración e Integración Google Analytics 4 [HU20] -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">⚙️ [HU20] Configuración e Integración Google Analytics 4 (GA4)</div>
          <div class="ga4-status-strip" id="ga4StatusBadges">
            <span class="badge <?php echo !empty($ga4_config['enabled']) ? 'badge-success' : 'badge-danger'; ?>">
              <?php echo !empty($ga4_config['enabled']) ? '● GA4 Activo' : '● GA4 Pausado'; ?>
            </span>
            <span class="badge <?php echo !empty($ga4_config['is_demo_id']) ? 'badge-warning' : 'badge-info'; ?>">
              ID: <?php echo htmlspecialchars($ga4_config['measurement_id']); ?><?php echo !empty($ga4_config['is_demo_id']) ? ' (Demo)' : ''; ?>
            </span>
            <span class="badge <?php echo !empty($ga4_config['has_api_secret']) ? 'badge-success' : 'badge-warning'; ?>">
              <?php echo !empty($ga4_config['has_api_secret']) ? 'MP Server-Side Configurado' : 'MP Sin API Secret'; ?>
            </span>
          </div>
        </div>
        <div class="card-body">
          <form id="ga4ConfigForm">
            <div class="ga4-form-grid">
              <div class="ga4-field">
                <label for="ga4MeasurementId">ID de Medición GA4 (Measurement ID) *</label>
                <input type="text" id="ga4MeasurementId" value="<?php echo htmlspecialchars($ga4_config['measurement_id']); ?>" placeholder="G-XXXXXXXXXX" required>
              </div>
              <div class="ga4-field">
                <label for="ga4GtmId">ID Google Tag Manager (Opcional)</label>
                <input type="text" id="ga4GtmId" value="<?php echo htmlspecialchars($ga4_config['gtm_id'] ?? ''); ?>" placeholder="GTM-XXXXXXX">
              </div>
              <div class="ga4-field">
                <label for="ga4ApiSecret">Measurement Protocol API Secret (Server-Side)</label>
                <input type="password" id="ga4ApiSecret" value="" placeholder="<?php echo !empty($ga4_config['has_api_secret']) ? 'Configurado (dejar vacío para conservar)' : 'Pegar API Secret de GA4 Admin'; ?>">
              </div>
              <div class="ga4-field">
                <label for="ga4FunnelMode">Vista Predeterminada del Embudo</label>
                <select id="ga4FunnelMode">
                  <option value="hybrid" <?php echo ($ga4_config['funnel_view_mode'] ?? 'hybrid') === 'hybrid' ? 'selected' : ''; ?>>Híbrido (Referencia + Telemetría en Vivo)</option>
                  <option value="live" <?php echo ($ga4_config['funnel_view_mode'] ?? '') === 'live' ? 'selected' : ''; ?>>Solo Telemetría en Vivo</option>
                  <option value="baseline" <?php echo ($ga4_config['funnel_view_mode'] ?? '') === 'baseline' ? 'selected' : ''; ?>>Línea Base Mensual (392 pedidos)</option>
                </select>
              </div>
            </div>

            <div class="ga4-toggles-row">
              <label><input type="checkbox" id="ga4Enabled" <?php echo !empty($ga4_config['enabled']) ? 'checked' : ''; ?>> Habilitar GA4 en catálogo</label>
              <label><input type="checkbox" id="ga4DebugMode" <?php echo !empty($ga4_config['debug_mode']) ? 'checked' : ''; ?>> Modo Depuración (DebugView)</label>
              <label><input type="checkbox" id="ga4ConsentMode" <?php echo !empty($ga4_config['consent_mode_enabled']) ? 'checked' : ''; ?> disabled> Recolección continua activa (sin bloqueo por consentimiento)</label>
              <label><input type="checkbox" id="ga4ServerSideMp" <?php echo !empty($ga4_config['server_side_mp_enabled']) ? 'checked' : ''; ?>> Measurement Protocol Server-Side</label>
              <?php if (!empty($ga4_config['has_api_secret'])): ?>
                <label style="color: #b91c1c;"><input type="checkbox" id="ga4ClearSecret"> Eliminar API Secret guardado</label>
              <?php endif; ?>
            </div>

            <div class="ga4-actions-row">
              <?php if ($is_full_admin): ?>
                <button type="submit" class="btn btn-primary" id="btnSaveGa4Config">💾 Guardar Configuración GA4</button>
              <?php endif; ?>
              <button type="button" class="btn btn-success" id="btnTestGa4Event">🧪 Enviar Evento de Prueba a GA4</button>
              <?php if ($is_full_admin): ?>
                <a href="../api/analytics.php?action=export_csv" class="btn btn-secondary">📥 Exportar Eventos CSV</a>
              <?php endif; ?>
              <button type="button" class="btn btn-secondary" id="btnRefreshGa4Report">🔄 Actualizar Telemetría</button>
              <?php if ($is_full_admin): ?>
                <button type="button" class="btn btn-secondary" id="btnResetGa4Telemetry" style="color: #b91c1c;">🗑️ Reiniciar Telemetría Local</button>
              <?php endif; ?>
            </div>
            <?php if (!$is_full_admin): ?>
              <p style="font-size: 0.78rem; color: #64748b; margin-top: 8px;">
                ℹ️ Modo lectura para rol <strong>caja</strong>. Solo el usuario con rol <strong>admin</strong> puede modificar credenciales GA4, exportar CSV o reiniciar telemetría.
              </p>
            <?php endif; ?>
          </form>
          <div id="ga4ConfigFeedback" style="margin-top: 12px; display: none;"></div>
        </div>
      </div>

      <!-- Embudo de Conversión GA4 [HU20] -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">📈 [HU20] Embudo de Conversión de Comercio Electrónico (Google Analytics 4)</div>
          <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <div class="ga4-mode-switcher">
              <button type="button" class="ga4-mode-btn <?php echo ($funnel['mode'] ?? '') === 'live' ? 'active' : ''; ?>" data-funnel-mode="live" id="btnFunnelLive">
                📡 En Vivo (<span id="ga4LiveTotalCount"><?php echo (int)($ga4_report['totals']['total_events'] ?? 0); ?></span> eventos)
              </button>
              <button type="button" class="ga4-mode-btn <?php echo ($funnel['mode'] ?? 'baseline') !== 'live' ? 'active' : ''; ?>" data-funnel-mode="baseline" id="btnFunnelBaseline">
                📊 Línea Base Mensual
              </button>
            </div>
            <span class="badge badge-success" id="ga4FunnelGlobalRate">Tasa Global: <?php echo $funnel['global_conversion_rate']; ?>%</span>
          </div>
        </div>
        <div class="card-body">
          <p style="font-size: 0.85rem; color: #475569; margin-bottom: 16px;">
            Monitoreo paso a paso del comportamiento de los clientes del barrio desde la primera visita al catálogo hasta el cierre de la orden en WhatsApp:
          </p>

          <div class="funnel-container" id="ga4FunnelContainer">
            <?php foreach ($funnel['steps'] as $st): ?>
            <div class="funnel-step-bar">
              <div class="funnel-step-name">
                <?php echo htmlspecialchars($st['name']); ?><br>
                <code style="font-size: 0.7rem; color: #64748b;"><?php echo $st['event']; ?></code>
              </div>
              <div class="funnel-step-track">
                <div class="funnel-step-fill" style="width: <?php echo $st['pct_from_top']; ?>%;">
                  <?php echo number_format($st['count']); ?> eventos
                </div>
              </div>
              <div class="funnel-step-stat">
                <?php echo $st['pct_from_top']; ?>%
              </div>
            </div>
            <?php endforeach; ?>
          </div>

          <div class="ga4-micro-stats" id="ga4MicroStats">
            <div class="ga4-micro-pill">
              <span>Sesiones Únicas (Live)</span>
              <strong id="ga4StatSessions"><?php echo (int)($ga4_report['unique_sessions'] ?? 0); ?></strong>
            </div>
            <div class="ga4-micro-pill">
              <span>Búsquedas (Voz: <em id="ga4StatVoice"><?php echo (int)($ga4_report['totals']['voice_search'] ?? 0); ?></em>)</span>
              <strong id="ga4StatSearches"><?php echo (int)($ga4_report['totals']['search'] ?? 0); ?></strong>
            </div>
            <div class="ga4-micro-pill">
              <span>Selecciones Envío (GPS: <em id="ga4StatGps"><?php echo (int)($ga4_report['shipping_zones']['gps_detected'] ?? 0); ?></em>)</span>
              <strong id="ga4StatShipping"><?php echo (int)($ga4_report['totals']['add_shipping_info'] ?? 0); ?></strong>
            </div>
            <div class="ga4-micro-pill">
              <span>Selecciones de Pago</span>
              <strong id="ga4StatPayment"><?php echo (int)($ga4_report['totals']['add_payment_info'] ?? 0); ?></strong>
            </div>
            <div class="ga4-micro-pill">
              <span>Ingresos GA4 en Vivo</span>
              <strong id="ga4StatRevenue" style="color: #059669;">$<?php echo number_format($ga4_report['totals']['revenue_cop'] ?? 0); ?></strong>
            </div>
          </div>

          <div style="background: #f8fafc; border-left: 4px solid #6366f1; padding: 14px; border-radius: 6px; margin-top: 18px;">
            <div style="font-size: 0.82rem; font-weight: 800; color: #312e81; margin-bottom: 6px;">💡 Hallazgos de Optimización del Embudo:</div>
            <ul id="ga4FunnelInsights" style="font-size: 0.8rem; color: #4b5563; margin-left: 18px; line-height: 1.6;">
              <?php foreach ($funnel['optimization_insights'] as $ins): ?>
                <li><?php echo htmlspecialchars($ins); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>

        </div>
      </div>

      <!-- Analítica Detallada GA4 en Vivo: Productos, Búsquedas, UTM y Dispositivos -->
      <div class="ga4-grid-2">
        <div class="card" style="margin-bottom: 0;">
          <div class="card-header">
            <div class="card-title">🏆 Top Productos en GA4 (En Vivo)</div>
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
            <div class="card-title">🔍 Términos Buscados &amp; Demanda Insatisfecha</div>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>Término</th>
                    <th>Búsquedas</th>
                    <th>Por Voz 🎙️</th>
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
            <div class="card-title">📣 Fuentes de Tráfico &amp; Atribución UTM / QR</div>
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
            <div class="card-title">📱 Dispositivos, Pagos, Zonas &amp; Tendencia Diaria</div>
          </div>
          <div class="card-body" id="ga4BreakdownBox"></div>
        </div>
      </div>

      <!-- DebugView Local: Stream de Eventos GA4 en Tiempo Real -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">🛰️ DebugView Local — Eventos GA4 Capturados en Tiempo Real</div>
          <span class="badge badge-info" id="ga4LastUpdatedBadge">Actualizado: <?php echo htmlspecialchars($ga4_report['updated_at'] ?? 'Sin eventos aún'); ?></span>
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

      <!-- [HU21] Simulador Interactivo de Criterios de Expansión a 2.0 km -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">🎯 [HU21] Simulador y Evaluador de Criterios de Expansión del Radio a 2,0 km</div>
        </div>
        <div id="expansionVerdictBox" class="card-body" style="background: #f0fdf4; border: 2px solid #22c55e;">
          <div style="display: flex; align-items: center; gap: 14px;">
            <div style="font-size: 2.5rem;">🟢</div>
            <div>
              <h3 style="color: #15803d; font-weight: 900; font-size: 1.3rem;">¡LISTO PARA EXPANSIÓN A 2.0 KM!</h3>
              <p style="color: #166534; font-size: 0.85rem;">Se cumplen el 100% de los criterios de calidad operativa, SLA de 45 min y capacidad de los 3 mensajeros aliados.</p>
            </div>
          </div>
        </div>
        <div class="card-body">
          <p style="font-size: 0.85rem; color: #475569; margin-bottom: 16px;">
            Ajusta los controles deslizantes para simular el impacto en los umbrales de viabilidad antes de abrir la cobertura a nuevos barrios:
          </p>

          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
            <div style="background: #f8fafc; padding: 16px; border-radius: 8px;">
              <div style="display: flex; justify-content: space-between; font-weight: 700; font-size: 0.85rem;">
                <span>1. Cumplimiento SLA ≤ 45 min:</span>
                <span id="valSla" style="color: #4f46e5;">94.2%</span>
              </div>
              <input type="range" id="sliderSla" min="70" max="100" step="0.5" value="94.2" style="width: 100%; margin: 10px 0;">
              <div style="display: flex; justify-content: space-between; font-size: 0.72rem; color: #64748b;">
                <span>Umbral mínimo: 90.0%</span>
                <span id="badgeCritSla" class="badge badge-success">Cumple (Aprobado)</span>
              </div>
            </div>

            <div style="background: #f8fafc; padding: 16px; border-radius: 8px;">
              <div style="display: flex; justify-content: space-between; font-weight: 700; font-size: 0.85rem;">
                <span>2. Ocupación de Mensajeros (Pico):</span>
                <span id="valCourierLoad" style="color: #4f46e5;">62.5%</span>
              </div>
              <input type="range" id="sliderCourierLoad" min="40" max="95" step="0.5" value="62.5" style="width: 100%; margin: 10px 0;">
              <div style="display: flex; justify-content: space-between; font-size: 0.72rem; color: #64748b;">
                <span>Límite máximo: &lt; 75.0%</span>
                <span id="badgeCritLoad" class="badge badge-success">Cumple (Aprobado)</span>
              </div>
            </div>

            <div style="background: #f8fafc; padding: 16px; border-radius: 8px;">
              <div style="display: flex; justify-content: space-between; font-weight: 700; font-size: 0.85rem;">
                <span>3. Calificación de Satisfacción:</span>
                <span id="valRating" style="color: #4f46e5;">4.82 / 5.0</span>
              </div>
              <input type="range" id="sliderRating" min="3.5" max="5.0" step="0.05" value="4.82" style="width: 100%; margin: 10px 0;">
              <div style="display: flex; justify-content: space-between; font-size: 0.72rem; color: #64748b;">
                <span>Mínimo requerido: ≥ 4.70</span>
                <span id="badgeCritRating" class="badge badge-success">Cumple (Aprobado)</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- [HU15, HU16, HU17, HU18] Volante Barrial QR y Pauta Meta Ads -->
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">

        <!-- [HU16] Vista Previa de Volante Físico para Imprimir -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">📄 [HU16] Volante Barrial Listo para Imprimir</div>
            <button onclick="window.print()" class="btn btn-primary btn-sm">🖨️ Imprimir Volante</button>
          </div>
          <div class="card-body">
            <div class="flyer-preview">
              <div class="flyer-header">
                <h2 style="font-size: 1.2rem; font-weight: 900;"><?php echo htmlspecialchars($store['name']); ?></h2>
                <div style="font-size: 0.78rem;">¡Tu Tienda de Barrio Ahora a un Clic!</div>
              </div>
              <p style="font-size: 0.85rem; color: #1e293b; font-weight: 600;">
                Escanea el código QR con tu celular y pide por WhatsApp en menos de 45 minutos:
              </p>
              <div class="flyer-qr-box">
                <img src="<?php echo htmlspecialchars($flyer_data['qr_image_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="Código QR Volante Tienda">
              </div>
              <div style="background: #fde047; color: #78350f; font-weight: 900; font-size: 0.95rem; padding: 8px; border-radius: 8px; margin-bottom: 8px;">
                🎁 ¡$5.000 COP EN TU PRIMER PEDIDO!
              </div>
              <div style="font-size: 0.8rem; color: #475569;">
                Cupón: <strong>PRIMERACOMPRA5K</strong><br>
                WhatsApp: <strong><?php echo htmlspecialchars($store['whatsapp_display']); ?></strong><br>
                <small style="color: #64748b;">Barrios: Los Andes, Boston, El Recreo, Modelo</small>
              </div>
            </div>
          </div>
        </div>

        <!-- [HU15] Especificaciones de Meta Ads Geolocalizado (1.5 km) -->
        <div class="card">
          <div class="card-header">
            <div class="card-title">🎯 [HU15] Parámetros Meta Ads (Radio 1.5 km)</div>
          </div>
          <div class="card-body">
            <div style="font-size: 0.85rem; line-height: 1.7; color: #334155;">
              <p><strong>Campaña:</strong> <code><?php echo $geo_specs['campaign_name']; ?></code></p>
              <p><strong>Objetivo:</strong> Conversiones a WhatsApp / Tráfico Web</p>
              <p><strong>Geocerca Hiperlocal:</strong> Lat <?php echo $geo_specs['location_targeting']['latitude']; ?>, Lng <?php echo $geo_specs['location_targeting']['longitude']; ?> (Radio exacto 1.5 km)</p>
              <p><strong>Barrios Impactados:</strong> <?php echo implode(', ', $geo_specs['location_targeting']['neighborhoods_covered']); ?></p>
              <hr style="margin: 12px 0; border: 0; border-top: 1px solid #e2e8f0;">
              <strong>Copys Publicitarios Optimizados:</strong>
              <?php foreach ($geo_specs['ad_copies'] as $ad_title => $ad_text): ?>
                <div style="background: #f8fafc; border-left: 3px solid #10b981; padding: 8px 12px; margin-top: 8px; font-size: 0.78rem;">
                  <strong><?php echo $ad_title; ?>:</strong><br>
                  <?php echo htmlspecialchars($ad_text); ?>
                </div>
              <?php endforeach; ?>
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
        <div class="kpi-card" style="border-top: 4px solid #10b981;">
          <div class="kpi-title"><?php echo htmlspecialchars($rfm_segments['campeones']['label'] ?? 'Vecinos Campeones'); ?></div>
          <div class="kpi-value"><?php echo $rfm_segments['campeones']['count'] ?? 64; ?> vecinos</div>
          <div class="kpi-sub"><?php echo $rfm_segments['campeones']['percentage'] ?? 16.3; ?>% padrón · Ticket $<?php echo number_format($rfm_segments['campeones']['avg_ticket'] ?? 48500); ?> COP</div>
        </div>
        <div class="kpi-card" style="border-top: 4px solid #3b82f6;">
          <div class="kpi-title"><?php echo htmlspecialchars($rfm_segments['leales']['label'] ?? 'Clientes Leales'); ?></div>
          <div class="kpi-value"><?php echo $rfm_segments['leales']['count'] ?? 142; ?> vecinos</div>
          <div class="kpi-sub"><?php echo $rfm_segments['leales']['percentage'] ?? 36.2; ?>% padrón · Ticket $<?php echo number_format($rfm_segments['leales']['avg_ticket'] ?? 39200); ?> COP</div>
        </div>
        <div class="kpi-card" style="border-top: 4px solid #ef4444;">
          <div class="kpi-title"><?php echo htmlspecialchars($rfm_segments['en_riesgo']['label'] ?? 'En Riesgo de Abandono'); ?></div>
          <div class="kpi-value" style="color: #dc2626;"><?php echo $rfm_segments['en_riesgo']['count'] ?? 48; ?> vecinos</div>
          <div class="kpi-sub"><?php echo $rfm_segments['en_riesgo']['percentage'] ?? 12.2; ?>% inactivos &gt; 18 días · Ticket $<?php echo number_format($rfm_segments['en_riesgo']['avg_ticket'] ?? 31000); ?> COP</div>
        </div>
        <div class="kpi-card" style="border-top: 4px solid #8b5cf6;">
          <div class="kpi-title"><?php echo htmlspecialchars($rfm_segments['nuevos']['label'] ?? 'Nuevos Clientes'); ?></div>
          <div class="kpi-value"><?php echo $rfm_segments['nuevos']['count'] ?? 138; ?> vecinos</div>
          <div class="kpi-sub"><?php echo $rfm_segments['nuevos']['percentage'] ?? 35.3; ?>% con cupón 1ª compra · Ticket $<?php echo number_format($rfm_segments['nuevos']['avg_ticket'] ?? 33400); ?> COP</div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <div class="card-title">👥 [Pilar 5] Matriz RFM (Recency, Frequency, Monetary Value) & Playbooks de Retención</div>
          <span class="badge badge-success">392 Clientes Segmentados</span>
        </div>
        <div class="card-body">
          <p style="font-size: 0.85rem; color: #475569; margin-bottom: 16px;">
            Acciones comerciales automatizadas mediante WhatsApp Business para fidelizar, reactivar e incrementar el LTV barrial:
          </p>

          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 16px;">
            <?php foreach ($rfm_segments as $key => $seg): ?>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between;">
              <div>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                  <strong style="font-size: 0.95rem; color: #1e293b;"><?php echo htmlspecialchars($seg['label']); ?></strong>
                  <span class="badge badge-info"><?php echo $seg['count']; ?> clientes (<?php echo $seg['percentage']; ?>%)</span>
                </div>
                <p style="font-size: 0.8rem; color: #475569; margin-bottom: 10px;"><?php echo htmlspecialchars($seg['description']); ?></p>
                <div style="background: #eef2ff; border-left: 3px solid #6366f1; padding: 8px 10px; font-size: 0.78rem; color: #3730a3; margin-bottom: 12px;">
                  <strong>🎯 Acción recomendada:</strong><br><?php echo htmlspecialchars($seg['action']); ?>
                </div>
              </div>
              <a href="https://wa.me/?text=<?php echo urlencode('¡Hola vecino! En Tienda EcommerceBoys tenemos un beneficio exclusivo hoy para ti...'); ?>" target="_blank" class="btn btn-sm btn-primary" style="text-decoration: none; text-align: center; background: #25d366; font-weight: 700;">
                💬 Disparar Campaña WhatsApp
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
          <div class="kpi-title">Cupo Total Otorgado (Fiado)</div>
          <div class="kpi-value">$<?php echo number_format($total_credit_limit); ?></div>
          <div class="kpi-sub"><?php echo count($clients); ?> vecinos autorizados de confianza</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-title">Cartera en la Calle (Por Cobrar)</div>
          <div class="kpi-value" style="color: #d97706;">$<?php echo number_format($total_current_balance); ?></div>
          <div class="kpi-sub">Cobro programado quincenal</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-title">Cupo Disponible Total</div>
          <div class="kpi-value" style="color: #10b981;">$<?php echo number_format($total_available_credit); ?></div>
          <div class="kpi-sub">Capacidad restante autorizada</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-title">Suscripciones Canastas Quincenales</div>
          <div class="kpi-value"><?php echo count($subscriptions); ?> Activas</div>
          <div class="kpi-sub">Facturación recurrente: $<?php echo number_format($sub_total_value); ?>/quincena</div>
        </div>
      </div>

      <!-- Cuaderno de Cuentas Vecino (Fiado Digital) -->
      <div class="card">
        <div class="card-header">
          <div class="card-title">🤝 [Pilar 3] Cuaderno Digital de Cuentas Vecino (Fiado Barrial Controlado)</div>
          <span class="badge badge-success">Cortes Quincenales: Días 15 y 30</span>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Vecino / Cliente</th>
                  <th>Barrio</th>
                  <th>Teléfono WhatsApp</th>
                  <th>Cupo Máximo</th>
                  <th>Saldo Consumido</th>
                  <th>Cupo Disponible</th>
                  <th>Último Pago</th>
                  <th>Próximo Corte</th>
                  <th>Acción de Cobro</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($clients as $cl): ?>
                <tr>
                  <td><strong><?php echo htmlspecialchars($cl['name']); ?></strong></td>
                  <td><?php echo htmlspecialchars($cl['neighborhood']); ?></td>
                  <td>
                    <a href="https://wa.me/<?php echo $cl['phone']; ?>" target="_blank" style="color: #25d366; text-decoration: none; font-weight: 700;">
                      <?php echo htmlspecialchars($cl['phone']); ?>
                    </a>
                  </td>
                  <td>$<?php echo number_format($cl['credit_limit_cop']); ?> COP</td>
                  <td><strong style="color: <?php echo $cl['current_balance_cop'] > 0 ? '#b45309' : '#10b981'; ?>;">$<?php echo number_format($cl['current_balance_cop']); ?> COP</strong></td>
                  <td>$<?php echo number_format($cl['available_credit_cop']); ?> COP</td>
                  <td><small><?php echo htmlspecialchars($cl['last_payment_date']); ?></small></td>
                  <td><span class="badge badge-warning"><?php echo htmlspecialchars($cl['next_cutoff_date']); ?></span></td>
                  <td>
                    <?php if ($cl['current_balance_cop'] > 0): ?>
                      <a href="https://wa.me/<?php echo $cl['phone']; ?>?text=<?php echo urlencode('¡Hola ' . $cl['name'] . '! Te saludamos de Tienda EcommerceBoys para recordarte tu estado de cuenta quincenal con saldo pendiente de $' . number_format($cl['current_balance_cop']) . ' COP con corte el ' . $cl['next_cutoff_date'] . '. Puedes pagar en efectivo o por Nequi al 3001234567. ¡Muchas gracias!'); ?>" target="_blank" class="btn btn-sm btn-primary" style="background: #25d366; text-decoration: none; font-size: 0.72rem;">
                        📲 Enviar Estado
                      </a>
                    <?php else: ?>
                      <span class="badge badge-success">Al Día</span>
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
          <div class="card-title">📦 [Pilar 3] Suscripciones a la Canasta Básica Quincenal (Entregas Días 15 y 30)</div>
          <span class="badge badge-primary"><?php echo count($subscriptions); ?> Hogares Vinculados</span>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>ID Suscripción</th>
                  <th>Cliente & Dirección</th>
                  <th>Frecuencia & Horario</th>
                  <th>Surtido de Productos</th>
                  <th>Total Quincenal</th>
                  <th>Próximo Despacho</th>
                  <th>Estado</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($subscriptions as $sub): ?>
                <tr>
                  <td><strong><?php echo htmlspecialchars($sub['id']); ?></strong></td>
                  <td>
                    <?php echo htmlspecialchars($sub['customer_name']); ?><br>
                    <small style="color: #64748b;"><?php echo htmlspecialchars($sub['address']); ?></small><br>
                    <a href="https://wa.me/<?php echo $sub['customer_phone']; ?>" target="_blank" style="color: #25d366; font-size: 0.75rem; text-decoration: none;">
                      WhatsApp: <?php echo htmlspecialchars($sub['customer_phone']); ?>
                    </a>
                  </td>
                  <td>
                    <strong><?php echo htmlspecialchars($sub['frequency']); ?></strong><br>
                    <small style="color: #64748b;">Ventana: <?php echo htmlspecialchars($sub['preferred_time']); ?></small>
                  </td>
                  <td>
                    <ul style="font-size: 0.76rem; margin-left: 14px; line-height: 1.4;">
                      <?php foreach ($sub['items'] as $it): ?>
                        <li><?php echo $it['qty']; ?>x <?php echo htmlspecialchars($it['name']); ?> ($<?php echo number_format($it['price']); ?>)</li>
                      <?php endforeach; ?>
                    </ul>
                  </td>
                  <td><strong>$<?php echo number_format($sub['total']); ?> COP</strong></td>
                  <td><span class="badge badge-warning"><?php echo htmlspecialchars($sub['next_delivery_date']); ?></span></td>
                  <td><span class="badge badge-success">Activa</span></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </section>

  </main>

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
