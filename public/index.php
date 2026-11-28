<?php
/**
 * Tienda EcommerceBoys — Catálogo Web Mobile-First & PWA
 * 
 * Implementa:
 * - [HU02] Catálogo web mobile-first
 * - [HU03] Categorías y combos familiares
 * - [HU04] Paridad de precios con el mostrador
 * - [HU05] Sincronización de disponibilidad
 * - [HU06] Pedido por WhatsApp desde el catálogo
 * - [HU07] Confirmación del pedido
 * - [HU08] Pago contra entrega (efectivo / Nequi / Fiado Digital)
 * - [HU11] Despacho zona primaria ≤ 45 min
 * - [HU12] Despacho zona secundaria tarifa plana $3.000
 * - [HU15] Meta Ads Tracking & Conversions API
 * - [HU17] Incentivo $5.000 primera compra
 * - [HU18] Programa de puntos por WhatsApp
 * - [HU20] GA4 Enhanced Ecommerce Tracking
 * - [Pilar 1] UX & Conversión Móvil: GPS, PWA, Voice Search, Reorder
 * - [Pilar 3] Fidelización: Fiado Digital & Suscripción Canasta Quincenal
 * - [Pilar 6] Cumplimiento Legal: Habeas Data (Ley 1581/2012) y Ley 1480/2011
 */

if (!class_exists('EcommerceBoys_Store_Plugin')) {
    require_once dirname(__DIR__) . '/wp-content/plugins/ecommerceboys-store/ecommerceboys-store.php';
}
ecommerceboys_send_security_headers(false);
$plugin = EcommerceBoys_Store_Plugin::get_instance();
$data_file = dirname(__DIR__) . '/data/store_data.json';
$initial_data = ecommerceboys_load_store_data($data_file);
$store = $initial_data['store'] ?? [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title><?php echo htmlspecialchars($store['name'] ?? 'Tienda EcommerceBoys'); ?> — Domicilios en menos de 45 min</title>
  <meta name="description" content="Tu tienda de barrio digital en Barranquilla. Víveres, abarrotes y combos familiares con despacho en menos de 45 min y pago contra entrega (Efectivo, Nequi o Fiado Digital).">
  
  <!-- PWA Manifest & App Icons -->
  <link rel="manifest" href="manifest.json">
  <meta name="theme-color" content="#10b981">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="EcommerceBoys">
  <link rel="apple-touch-icon" href="assets/icons/icon-192.png">

  <link rel="stylesheet" href="assets/css/catalog.css?v=1.5">
  
<?php echo $plugin->ga4->render_head_snippet('store'); ?>

  <!-- [HU15] Meta Pixel Code (1.5 km Geo-Targeted Campaigns) -->
  <script>
    !function(f,b,e,v,n,t,s)
    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window, document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '1234567890123456');
    fbq('track', 'PageView');
  </script>
</head>
<body>

  <!-- [HU17] Top Announcement: Incentivo Primera Compra $5.000 COP -->
  <div class="top-announcement">
    <span class="badge-promo">PROMO VECINO</span>
    <span>¡$5.000 COP de regalo en tu 1ª compra con el cupón <strong>PRIMERACOMPRA5K</strong>!</span>
  </div>

  <!-- Header Mobile-First -->
  <header class="site-header">
    <div class="header-wrapper">
      <div class="brand-box">
        <div class="brand-icon">🛒</div>
        <div>
          <div class="brand-title"><?php echo htmlspecialchars($store['name'] ?? 'EcommerceBoys'); ?></div>
          <div class="brand-sub"><?php echo htmlspecialchars($store['address'] ?? 'Barranquilla'); ?></div>
        </div>
      </div>
      <div class="header-actions">
        <div class="coverage-pill" title="Promesa de servicio zona primaria">
          <span class="dot"></span>
          <span>≤ 45 min</span>
        </div>
      </div>
    </div>
  </header>

  <main class="container">

    <!-- [HU02 & Pilar 1] Barra de Búsqueda Rápida con Reconocimiento de Voz -->
    <div class="search-wrapper">
      <div class="search-input-box">
        <span class="search-icon">🔍</span>
        <input type="text" id="searchInput" class="search-input" placeholder="Buscar arroz, leche, huevos, combos..." autocomplete="off">
        <button type="button" id="btnVoiceSearch" class="btn-voice-search" title="Buscar por voz">🎙️</button>
      </div>
    </div>

    <!-- [Pilar 1] Banner de Repetir Último Pedido (1-Click Reorder) -->
    <div id="reorderBanner" class="reorder-banner" style="display: none;">
      <div class="reorder-text" id="reorderBannerText">
        🔁 <strong>¿Repetir tu último pedido?</strong>
        <div style="font-size: 0.74rem; color: #3b82f6;" id="reorderBannerSub">Carga tus productos habituales con un solo toque.</div>
      </div>
      <button type="button" id="btnLoadLastOrder" class="btn-reorder-action">
        ⚡ Cargar en canasta
      </button>
    </div>

    <!-- [HU03] Carrusel de Categorías -->
    <div class="category-scroll" id="categoryScroll">
      <!-- Píldoras inyectadas por JS -->
    </div>

    <!-- Tarjetas de Propuesta de Valor -->
    <div class="features-grid">
      <div class="feature-card">
        <div class="feat-icon">⚡</div>
        <div class="feat-title">Entrega ≤ 45 min</div>
        <div class="feat-desc">Zona primaria gratis</div>
      </div>
      <div class="feature-card">
        <div class="feat-icon">💵</div>
        <div class="feat-title">Contra Entrega</div>
        <div class="feat-desc">Efectivo, Nequi o Fiado</div>
      </div>
      <div class="feature-card">
        <div class="feat-icon">⚖️</div>
        <div class="feat-title">Paridad 100%</div>
        <div class="feat-desc">Mismo precio de mostrador</div>
      </div>
    </div>

    <!-- [HU18] Banner de Consulta de Puntos WhatsApp -->
    <div style="background: #ecfdf5; border: 1px dashed #6ee7b7; border-radius: 12px; padding: 10px 14px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between;">
      <div style="font-size: 0.82rem; color: #065f46;">
        ⭐ <strong>Programa Puntos WhatsApp:</strong> 1 punto por cada $1.000 COP
      </div>
      <button id="btnCheckPoints" style="background: #10b981; color: #fff; border: none; padding: 6px 12px; border-radius: 6px; font-size: 0.78rem; font-weight: 700; cursor: pointer;">
        Ver mis Puntos
      </button>
    </div>

    <!-- [HU02, HU03, HU04, HU05] Grid de Productos y Combos -->
    <div class="products-grid" id="productsGrid">
      <!-- Tarjetas inyectadas dinámicamente por catalog.js -->
    </div>

  </main>

  <!-- [HU02] Barra Flotante Inferior del Carrito -->
  <aside class="floating-cart-bar" id="floatingCartBar">
    <div class="floating-cart-content">
      <div class="cart-summary-info">
        <span class="cart-items-count" id="cartItemsCount">0 productos</span>
        <span class="cart-total-price" id="cartTotalPrice">$0 COP</span>
      </div>
      <button class="btn-open-cart" id="btnOpenCart">
        <span>Ver Canasta</span>
        <span>👉</span>
      </button>
    </div>
  </aside>

  <!-- [HU06, HU07, HU08, HU11, HU12, HU17, Pilar 1, 3 y 6] Drawer Modal de Checkout -->
  <div class="modal-overlay" id="cartModal">
    <div class="modal-drawer">
      <div class="modal-header">
        <div class="modal-title">Tu Canasta de Compras</div>
        <button class="btn-close-modal" id="btnCloseModal">&times;</button>
      </div>

      <div class="modal-body">
        <!-- Lista de Productos en Canasta -->
        <div id="cartItemsList"></div>

        <!-- [HU17] Cupón de Descuento -->
        <div class="form-section-title">🎟️ ¿Tienes un cupón?</div>
        <div style="display: flex; gap: 8px;">
          <input type="text" id="couponInput" class="form-control" placeholder="Ej: PRIMERACOMPRA5K" style="text-transform: uppercase;">
          <button id="btnApplyCoupon" style="background: #4f46e5; color: #fff; border: none; border-radius: 8px; padding: 0 16px; font-weight: 700; cursor: pointer;">
            Aplicar
          </button>
        </div>
        <div id="couponMessage" style="font-size: 0.75rem; margin-top: 4px; font-weight: 600;"></div>

        <!-- [HU11, HU12 & Pilar 1] Selección de Zona de Despacho & Autodetección GPS -->
        <div class="form-section-title">🛵 Zona de Despacho & Cobertura</div>
        <div class="zone-selector-grid">
          <label class="zone-card-label selected" id="zoneCardPrimary">
            <input type="radio" name="shippingZone" value="primary" checked style="display: none;">
            <div class="zone-title">Zona Primaria</div>
            <div class="zone-cost">Envío GRATIS</div>
            <div class="zone-time">≤ 45 min (Radio 1.5 km)</div>
          </label>
          <label class="zone-card-label" id="zoneCardSecondary">
            <input type="radio" name="shippingZone" value="secondary" style="display: none;">
            <div class="zone-title">Zona Secundaria</div>
            <div class="zone-cost">$3.000 COP</div>
            <div class="zone-time">45-60 min (Radio 2.5 km)</div>
          </label>
        </div>
        <button type="button" id="btnDetectGps" class="btn-detect-gps">
          <span>📍</span>
          <span>Detectar mi zona automáticamente por GPS</span>
        </button>
        <div id="gpsStatusBox" class="gps-status-box"></div>

        <!-- [Pilar 3] Suscripción a Canasta Básica Quincenal -->
        <div class="subscription-card-box">
          <label class="subscription-label">
            <input type="checkbox" id="subscribeQuincenalCheckbox">
            <div class="subscription-info">
              <strong>📅 Suscribirme a la Canasta Básica Quincenal</strong><br>
              Recibe este mismo pedido en tu puerta automáticamente los días 15 y 30 de cada mes sin tener que volver a pedir. ¡Pagas al recibir o en tu corte de cuenta!
            </div>
          </label>
        </div>

        <!-- Datos del Cliente -->
        <div class="form-section-title">📍 Datos de Entrega</div>
        <div class="form-group">
          <label class="form-label">Tu Nombre Completo *</label>
          <input type="text" id="customerName" class="form-control" placeholder="Ej: Mariana Gómez" required>
        </div>
        <div class="form-group">
          <label class="form-label">Teléfono WhatsApp *</label>
          <input type="tel" id="customerPhone" class="form-control" placeholder="Ej: 3012345678" required>
        </div>
        <div class="form-group">
          <label class="form-label">Barrio</label>
          <input type="text" id="customerNeighborhood" class="form-control" placeholder="Ej: Los Andes, Boston, El Recreo...">
        </div>
        <div class="form-group">
          <label class="form-label">Dirección Exacta *</label>
          <input type="text" id="customerAddress" class="form-control" placeholder="Ej: Calle 64 # 43 - 28, Apto 201" required>
        </div>
        <div class="form-group">
          <label class="form-label">Notas para el mensajero (Opcional)</label>
          <input type="text" id="customerNotes" class="form-control" placeholder="Ej: Timbre averiado, golpear reja blanca">
        </div>

        <!-- [HU08 & Pilar 3] Método de Pago Contra Entrega & Fiado Digital -->
        <div class="form-section-title">💳 Método de Pago al Recibir</div>
        <div class="payment-selector-grid" style="grid-template-columns: repeat(3, 1fr);">
          <label class="payment-card-label selected">
            <input type="radio" name="paymentMethod" value="efectivo" checked style="display: none;">
            <strong>💵 Efectivo</strong>
            <span style="font-size: 0.7rem; color: #64748b;">Con cambio</span>
          </label>
          <label class="payment-card-label">
            <input type="radio" name="paymentMethod" value="nequi" style="display: none;">
            <strong>📱 Nequi</strong>
            <span style="font-size: 0.7rem; color: #64748b;">Transferir</span>
          </label>
          <label class="payment-card-label">
            <input type="radio" name="paymentMethod" value="fiado" style="display: none;">
            <strong>🤝 Fiado</strong>
            <span style="font-size: 0.7rem; color: #64748b;">Corte 15/30</span>
          </label>
        </div>

        <!-- Campo Dinámico: Cambio en Efectivo -->
        <div id="cashPaymentDetails" style="margin-bottom: 12px;">
          <label class="form-label">¿Con cuánto vas a pagar en efectivo?</label>
          <input type="number" id="payingWithInput" class="form-control" placeholder="Ej: 50000">
          <div id="changeDueBox" style="display: none; margin-top: 6px; font-size: 0.8rem; background: #f8fafc; padding: 6px 10px; border-radius: 6px;">
            <span>Cambio que llevará el mensajero: </span>
            <strong id="changeDueAmount">$0 COP</strong>
          </div>
        </div>

        <!-- Campo Dinámico: Datos Nequi -->
        <div id="nequiPaymentDetails" style="display: none; background: #f5f3ff; border: 1px dashed #c7d2fe; border-radius: 8px; padding: 12px; margin-bottom: 12px;">
          <div style="font-size: 0.82rem; color: #4338ca; font-weight: 700; margin-bottom: 4px;">📱 Transferencia Nequi al recibir:</div>
          <div style="font-size: 0.95rem; font-weight: 900; color: #312e81;">Número: <?php echo htmlspecialchars($store['nequi_phone'] ?? '3001234567'); ?></div>
          <div style="font-size: 0.72rem; color: #475569; margin-top: 4px;">Transfiere cuando el mensajero esté en tu puerta y muéstrale el comprobante.</div>
        </div>

        <!-- [Pilar 3] Campo Dinámico: Fiado Digital -->
        <div id="fiadoPaymentDetails" style="display: none; background: #fffbeb; border: 1px dashed #f59e0b; border-radius: 8px; padding: 12px; margin-bottom: 12px;">
          <div style="font-size: 0.82rem; color: #b45309; font-weight: 700; margin-bottom: 4px;">🤝 Cuenta Vecino (Fiado Digital Barrial):</div>
          <div style="font-size: 0.74rem; color: #78350f; line-height: 1.4;">
            Disponible para vecinos registrados de confianza. El pedido se despacha inmediatamente y se liquida en tu fecha de corte quincenal acordada (días 15 y 30).
          </div>
        </div>

        <!-- Resumen de Costos -->
        <div class="order-totals-box">
          <div class="total-line">
            <span>Subtotal productos:</span>
            <span id="subtotalAmount">$0 COP</span>
          </div>
          <div class="total-line">
            <span>Costo de envío:</span>
            <span id="shippingFeeAmount">GRATIS</span>
          </div>
          <div class="total-line" id="discountRow" style="display: none; color: #10b981; font-weight: 700;">
            <span>Descuento cupón:</span>
            <span id="discountAmount">-$0 COP</span>
          </div>
          <div class="total-line final">
            <span>TOTAL A PAGAR:</span>
            <span id="totalAmount">$0 COP</span>
          </div>
        </div>

        <!-- [Pilar 6] Cumplimiento Legal: Habeas Data (Ley 1581) y Estatuto Consumidor (Ley 1480) -->
        <div class="habeas-data-box">
          <label>
            <input type="checkbox" id="habeasDataCheckbox" checked required>
            <span>
              Autorizo el tratamiento de mis datos personales de acuerdo con la <strong>Ley 1581 de 2012 (Habeas Data)</strong> para coordinar el despacho, y acepto los términos de garantía y retracto según la <strong>Ley 1480 de 2011 (Estatuto del Consumidor)</strong>.
            </span>
          </label>
        </div>

        <!-- [HU06] Botón Principal: Finalizar Pedido por WhatsApp -->
        <button class="btn-whatsapp-checkout" id="btnSubmitOrder">
          <span>📲</span>
          <span>PEDIR POR WHATSAPP</span>
        </button>

        <p style="text-align: center; font-size: 0.72rem; color: #94a3b8; margin-top: 10px;">
          🔒 Al hacer clic se abrirá WhatsApp con el resumen listo para enviar a la tienda.
        </p>

      </div>
    </div>
  </div>

  <!-- [HU07] Modal de Confirmación del Pedido -->
  <div class="modal-overlay" id="confirmationModal">
    <div class="modal-drawer">
      <div class="modal-header">
        <div class="modal-title">¡Pedido en Marcha! 🚀</div>
        <button class="btn-close-modal" id="btnCloseConfirmation">&times;</button>
      </div>
      <div class="modal-body">
        <div class="confirmation-box">
          <div class="confirm-icon">✓</div>
          <h2 class="confirm-title">¡Gracias por tu compra vecinal!</h2>
          <p style="font-size: 0.88rem; color: #475569;">Tu pedido ha sido generado con el número de seguimiento:</p>
          <div class="confirm-order-id" id="confirmOrderId">#EB-0000-000</div>
          
          <div class="confirm-steps" id="confirmOrderDetails">
            <!-- Detalles inyectados por JS -->
          </div>

          <p style="font-size: 0.82rem; color: #64748b; margin-bottom: 16px;">
            Si WhatsApp no abrió automáticamente, pulsa el botón abajo para enviar el mensaje ahora:
          </p>

          <a href="#" id="confirmWaLink" class="btn-whatsapp-checkout" target="_blank" style="text-decoration: none;">
            <span>💬 Abrir Chat de WhatsApp</span>
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- [HU18] Modal de Consulta de Puntos WhatsApp -->
  <div class="modal-overlay" id="pointsLookupModal">
    <div class="modal-drawer">
      <div class="modal-header">
        <div class="modal-title">⭐ Mis Puntos de Fidelización</div>
        <button class="btn-close-modal" id="btnClosePointsModal">&times;</button>
      </div>
      <div class="modal-body">
        <p style="font-size: 0.85rem; color: #4b5563; margin-bottom: 12px;">
          Ingresa tu número de WhatsApp para ver tu saldo acumulado de puntos y recompensas disponibles:
        </p>
        <div class="form-group">
          <input type="tel" id="pointsPhoneInput" class="form-control" placeholder="Ej: 3012345678">
        </div>
        <button id="btnQueryPoints" style="width: 100%; background: #10b981; color: #fff; border: none; padding: 12px; border-radius: 8px; font-weight: 800; cursor: pointer;">
          Consultar Saldo
        </button>
        <div id="pointsResultBox" style="display: none;"></div>
      </div>
    </div>
  </div>

  <!-- [HU20] Modal de Detalle de Producto / Combo (Dispara view_item GA4) -->
  <div class="modal-overlay" id="productDetailModal">
    <div class="modal-drawer">
      <div class="modal-header">
        <div class="modal-title" id="detailModalCategory">Detalle del Producto</div>
        <button class="btn-close-modal" id="btnCloseDetailModal">&times;</button>
      </div>
      <div class="modal-body" id="productDetailBody">
        <!-- Contenido dinámico inyectado por catalog.js -->
      </div>
    </div>
  </div>

  <!-- [HU20 & Ley 1581] Aviso de Consentimiento Google Analytics 4 -->
  <div id="ga4ConsentBanner" class="ga4-consent-banner" style="display: none;" role="dialog" aria-label="Preferencias de analítica">
    <div class="ga4-consent-text">
      📊 Usamos <strong>Google Analytics 4</strong> para mejorar nuestro catálogo y entregas (Ley 1581/2012).
    </div>
    <div class="ga4-consent-actions">
      <button type="button" id="btnConsentReject" class="btn-consent-reject">Solo esenciales</button>
      <button type="button" id="btnConsentAccept" class="btn-consent-accept">Aceptar</button>
    </div>
  </div>

  <!-- Inyección de Datos Iniciales para el Catálogo (solo datos públicos) -->
  <script>
    <?php
      $public_store = $store;
      unset($public_store['loyverse_api_token'], $public_store['loyverse_store_id'], $public_store['loyverse_webhook_secret']);
      $public_initial_data = [
          'store' => $public_store,
          'categories' => $initial_data['categories'] ?? [],
          'products' => $initial_data['products'] ?? [],
          'shipping_zones' => $initial_data['shipping_zones'] ?? []
      ];
    ?>
    window.STORE_INITIAL_DATA = <?php echo json_encode($public_initial_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
  </script>
  <script src="assets/js/catalog.js?v=1.5"></script>

  <!-- [Pilar 1] Registro de PWA Service Worker -->
  <script>
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.register('./sw.js')
          .then(reg => {
            console.log('PWA ServiceWorker registrado con éxito:', reg.scope);
          })
          .catch(err => {
            console.warn('Fallo al registrar ServiceWorker PWA:', err);
          });
      });
    }
  </script>

</body>
</html>
