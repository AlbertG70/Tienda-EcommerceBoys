<?php
/**
 * Tienda Los Duques — Catálogo Web Mobile-First & PWA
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
$plugin = EcommerceBoys_Store_Plugin::get_instance();
$data_file = dirname(__DIR__) . '/data/store_data.json';
$initial_data = file_exists($data_file) ? json_decode(file_get_contents($data_file), true) : [];
$store = $initial_data['store'] ?? [];

// [SEO] Metadatos dinámicos por categoría o producto
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
$proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
$base_url = "{$proto}://{$host}";

$seo_title = ($store['name'] ?? 'Tienda Los Duques') . ' — Domicilios en menos de 45 min en Cartagena';
$seo_desc = 'Tu tienda de barrio digital en Pie de la Popa, Cartagena. Víveres, abarrotes y combos familiares con despacho en menos de 45 min y pago contra entrega (Efectivo, Nequi, Fiado) o Wompi Sandbox.';
$seo_canonical = $base_url . '/';
$seo_image = $base_url . '/assets/images/products/COMBO-DESAYUNO.jpg';
$seo_product = null;

$req_prod = trim((string)($_GET['producto'] ?? ''));
$req_cat = trim((string)($_GET['cat'] ?? ''));
if ($req_prod !== '') {
    foreach (($initial_data['products'] ?? []) as $p) {
        if (($p['id'] ?? '') === $req_prod) {
            $seo_product = $p;
            $seo_title = $p['name'] . ' — $' . number_format((int)$p['price']) . ' COP | ' . ($store['name'] ?? 'Tienda Los Duques');
            $seo_desc = ($p['description'] ?? $p['name']) . ' · Precio mostrador en Cartagena con entrega ≤ 45 min.';
            $seo_canonical = $base_url . '/?producto=' . urlencode($p['id']);
            if (!empty($p['image'])) {
                $seo_image = $base_url . '/' . ltrim((string)$p['image'], '/');
            }
            break;
        }
    }
} elseif ($req_cat !== '') {
    foreach (($initial_data['categories'] ?? []) as $c) {
        if (($c['id'] ?? '') === $req_cat) {
            $cat_clean = trim(preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}]/u', '', (string)$c['name']));
            $seo_title = $cat_clean . ' a domicilio en Cartagena | ' . ($store['name'] ?? 'Tienda Los Duques');
            $seo_desc = 'Compra ' . $cat_clean . ' con paridad de precios de mostrador y domicilio express ≤ 45 min en Cartagena.';
            $seo_canonical = $base_url . '/?cat=' . urlencode($c['id']);
            break;
        }
    }
}

$schema_store = [
    '@context' => 'https://schema.org',
    '@type' => 'GroceryStore',
    'name' => $store['name'] ?? 'Tienda Los Duques',
    'description' => $seo_desc,
    'url' => $base_url . '/',
    'telephone' => $store['whatsapp_display'] ?? '+57 300 123 4567',
    'priceRange' => '$',
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => $store['address'] ?? 'Calle 29D # 21 - 45, Barrio Pie de la Popa',
        'addressLocality' => 'Cartagena',
        'addressRegion' => 'Bolívar',
        'addressCountry' => 'CO',
    ],
    'geo' => [
        '@type' => 'GeoCoordinates',
        'latitude' => (float)($store['geo_lat'] ?? 10.4197),
        'longitude' => (float)($store['geo_lng'] ?? -75.5356),
    ],
    'openingHours' => 'Mo-Su 07:00-21:00',
];
if ($seo_product !== null) {
    $schema_product = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $seo_product['name'],
        'description' => $seo_product['description'] ?? $seo_product['name'],
        'sku' => $seo_product['sku'] ?? $seo_product['id'],
        'gtin13' => $seo_product['barcode'] ?? null,
        'image' => $seo_image,
        'brand' => ['@type' => 'Brand', 'name' => $seo_product['brand'] ?? 'Tienda Los Duques'],
        'offers' => [
            '@type' => 'Offer',
            'priceCurrency' => 'COP',
            'price' => (int)$seo_product['price'],
            'availability' => ((int)($seo_product['stock'] ?? 0) > 0) ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'url' => $seo_canonical,
        ],
    ];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($seo_title); ?></title>
  <meta name="description" content="<?php echo htmlspecialchars($seo_desc); ?>">
  <meta name="robots" content="index, follow">
  <link rel="canonical" href="<?php echo htmlspecialchars($seo_canonical); ?>">

  <!-- Open Graph & Twitter Card (SEO Social) -->
  <meta property="og:type" content="<?php echo $seo_product ? 'product' : 'website'; ?>">
  <meta property="og:locale" content="es_CO">
  <meta property="og:site_name" content="<?php echo htmlspecialchars($store['name'] ?? 'Tienda Los Duques'); ?>">
  <meta property="og:title" content="<?php echo htmlspecialchars($seo_title); ?>">
  <meta property="og:description" content="<?php echo htmlspecialchars($seo_desc); ?>">
  <meta property="og:url" content="<?php echo htmlspecialchars($seo_canonical); ?>">
  <meta property="og:image" content="<?php echo htmlspecialchars($seo_image); ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?php echo htmlspecialchars($seo_title); ?>">
  <meta name="twitter:description" content="<?php echo htmlspecialchars($seo_desc); ?>">
  <meta name="twitter:image" content="<?php echo htmlspecialchars($seo_image); ?>">

  <!-- Datos Estructurados Schema.org (JSON-LD) -->
  <script type="application/ld+json"><?php echo json_encode($schema_store, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
  <?php if (!empty($schema_product)): ?>
  <script type="application/ld+json"><?php echo json_encode($schema_product, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
  <?php endif; ?>

  <!-- PWA Manifest & App Icons -->
  <link rel="manifest" href="manifest.json">
  <meta name="theme-color" content="#7C3AED">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="Tienda Los Duques">
  <link rel="apple-touch-icon" href="assets/icons/icon-192.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/catalog.css">

<?php echo $plugin->ga4->render_head_snippet('store'); ?>

<?php echo $plugin->marketing->render_meta_pixel_script(); ?>
</head>
<body>

  <!-- [HU17] Top Announcement -->
  <div class="top-announcement">
    PROMO VECINO · <b>$5.000 COP de regalo</b> en tu 1ª compra con el cupón <b>PRIMERACOMPRA5K</b>
  </div>

  <!-- Header -->
  <header class="site-header">
    <div class="header-wrapper">
      <div class="brand-box">
        <div class="brand-icon">EB</div>
        <div>
          <div class="brand-title">Tienda <span>Los Duques</span></div>
          <div class="brand-sub"><?php echo htmlspecialchars($store['address'] ?? 'Calle 29D # 21 - 45 · Barrio Pie de la Popa, Cartagena'); ?></div>
        </div>
      </div>
      <div class="header-actions">
        <div class="coverage-pill" title="Promesa de servicio zona primaria">
          <span class="dot"></span>
          <span>≤ 45 MIN</span>
        </div>
        <nav class="header-links">
          <a href="../courier/" class="btn-header-link" title="Portal de Mensajeros Aliados">Repartidor</a>
          <a href="../admin/" class="btn-header-link" title="Ir al Centro Operativo">Admin</a>
        </nav>
      </div>
    </div>
  </header>

  <div class="container">
    <!-- [HU02 & Pilar 1] Buscador + Reorder -->
    <div class="search-row">
      <div class="search-wrapper">
        <div class="search-input-box">
          <input type="search" id="searchInput" class="search-input" placeholder="Buscar arroz, leche, huevos, combos..." autocomplete="off">
          <button type="button" id="btnVoiceSearch" class="btn-voice-search" title="Buscar por voz">VOZ</button>
        </div>
      </div>

      <div id="reorderBanner" class="reorder-banner" style="display: none;">
        <span class="reorder-text" id="reorderBannerText">
          <b>Tu último pedido</b> · carga tus productos habituales
        </span>
        <button type="button" id="btnLoadLastOrder" class="btn-reorder-action">recargar en 1 toque</button>
      </div>
    </div>

    <!-- [HU03] Carrusel de Categorías -->
    <div class="category-scroll" id="categoryScroll">
      <!-- Píldoras inyectadas por JS -->
    </div>
  </div>

  <!-- Banda de Propuesta de Valor -->
  <div class="features-band">
    <div class="features-grid">
      <div class="feature-card">
        <span class="feature-dot"></span>
        <div>
          <div class="feat-title">Entrega ≤ 45 min</div>
          <div class="feat-desc">zona primaria gratis, radio 1.5 km</div>
        </div>
      </div>
      <div class="feature-card">
        <span class="feature-dot"></span>
        <div>
          <div class="feat-title">Pago contra entrega</div>
          <div class="feat-desc">efectivo · Nequi · fiado vecino</div>
        </div>
      </div>
      <div class="feature-card">
        <span class="feature-dot"></span>
        <div>
          <div class="feat-title">Paridad 100%</div>
          <div class="feat-desc">mismo precio de mostrador Loyverse</div>
        </div>
      </div>
    </div>
  </div>

  <main class="container">

    <!-- [HU18] Banda Programa Puntos WhatsApp -->
    <div class="points-band">
      <div class="points-band-copy">
        Programa Puntos WhatsApp — 1 punto por cada $1.000 COP
        <small>Consulta tu saldo y canjea beneficios en tu próxima orden</small>
      </div>
      <div class="points-band-side">
        <span class="points-tiers-inline">25 pts · $1.500 &nbsp;|&nbsp; 50 pts · $3.500 &nbsp;|&nbsp; 100 pts · $8.000 o gaseosa 1.5L</span>
        <button id="btnCheckPoints" class="btn-points-open" type="button">Ver mis puntos</button>
      </div>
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
        <span class="cart-total-price" id="cartTotalPrice">$0 COP</span>
        <span class="cart-items-count" id="cartItemsCount">0 productos en tu canasta</span>
      </div>
      <button class="btn-open-cart" id="btnOpenCart" type="button">VER CANASTA</button>
    </div>
  </aside>

  <!-- [HU06, HU07, HU08, HU11, HU12, HU17, Pilar 1, 3 y 6] Modal de Checkout 2 Columnas -->
  <div class="modal-overlay" id="cartModal">
    <div class="modal-drawer">
      <div class="modal-header">
        <div class="modal-title">Tu canasta de compras</div>
        <button class="btn-close-modal" id="btnCloseModal" type="button">Cerrar</button>
      </div>

      <div class="modal-body modal-body-flush">
        <div class="cart-layout">
          <div class="cart-left">
            <!-- Lista de Productos en Canasta -->
            <div id="cartItemsList"></div>

            <!-- [HU17] Cupón de Descuento -->
            <div class="form-section-title">Cupón de descuento</div>
            <div class="coupon-row">
              <input type="text" id="couponInput" class="form-control" placeholder="Ej: PRIMERACOMPRA5K" style="text-transform: uppercase;">
              <button id="btnApplyCoupon" class="btn-apply-coupon" type="button">APLICAR</button>
            </div>
            <div id="couponMessage" style="font-size: 11.5px; margin-top: 8px; font-weight: 600;"></div>

            <!-- [HU11, HU12 & Pilar 1] Selección de Zona de Despacho & GPS -->
            <div class="form-section-title">Zona de despacho</div>
            <div class="zone-selector-grid">
              <label class="zone-card-label selected" id="zoneCardPrimary">
                <input type="radio" name="shippingZone" value="primary" checked style="display: none;">
                <div class="zone-title">Zona Primaria</div>
                <div class="zone-time">Radio 1.5 km · ≤ 45 min</div>
                <div class="zone-cost">ENVÍO GRATIS</div>
              </label>
              <label class="zone-card-label" id="zoneCardSecondary">
                <input type="radio" name="shippingZone" value="secondary" style="display: none;">
                <div class="zone-title">Zona Secundaria</div>
                <div class="zone-time">Radio 2.5 km · 45–60 min</div>
                <div class="zone-cost secondary-fee">$3.000 COP</div>
              </label>
            </div>
            <button type="button" id="btnDetectGps" class="btn-detect-gps">
              Detectar mi zona automáticamente por GPS
            </button>
            <div id="gpsStatusBox" class="gps-status-box"></div>

            <!-- [Pilar 3] Suscripción a Canasta Básica Quincenal -->
            <div class="subscription-card-box">
              <label class="subscription-label">
                <input type="checkbox" id="subscribeQuincenalCheckbox">
                <div class="subscription-info">
                  <strong>Suscripción Canasta Básica quincenal</strong> — repetir este pedido automáticamente los días 15 y 30 de cada mes.
                </div>
              </label>
            </div>

            <!-- Datos del Cliente -->
            <div class="form-section-title">Datos de entrega</div>
            <div class="form-grid-2">
              <div class="form-group">
                <label class="form-label" for="customerName">Nombre y apellido *</label>
                <input type="text" id="customerName" class="form-control" placeholder="Ej: Mariana Gómez" required>
              </div>
              <div class="form-group">
                <label class="form-label" for="customerPhone">Teléfono WhatsApp *</label>
                <input type="tel" id="customerPhone" class="form-control" placeholder="Ej: 3012345678" required>
              </div>
            </div>
            <div class="form-grid-2">
              <div class="form-group">
                <label class="form-label" for="customerNeighborhood">Barrio</label>
                <input type="text" id="customerNeighborhood" class="form-control" placeholder="Ej: Pie de la Popa, Manga...">
              </div>
              <div class="form-group">
                <label class="form-label" for="customerAddress">Dirección exacta *</label>
                <input type="text" id="customerAddress" class="form-control" placeholder="Ej: Calle 29D # 21 - 45, Apto 201" required>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label" for="customerNotes">Notas para el mensajero (opcional)</label>
              <input type="text" id="customerNotes" class="form-control" placeholder="Ej: Timbre averiado, golpear reja blanca">
            </div>

            <!-- [HU08 & Pilar 3] Método de Pago Contra Entrega & Fiado Digital -->
            <div class="form-section-title">Método de pago al recibir</div>
            <div class="payment-selector-grid">
              <label class="payment-card-label selected">
                <input type="radio" name="paymentMethod" value="efectivo" checked style="display: none;">
                <strong>Efectivo</strong>
                <span>Contra entrega</span>
              </label>
              <label class="payment-card-label">
                <input type="radio" name="paymentMethod" value="nequi" style="display: none;">
                <strong>Nequi</strong>
                <span>Transferencia</span>
              </label>
              <label class="payment-card-label">
                <input type="radio" name="paymentMethod" value="fiado" style="display: none;">
                <strong>Fiado</strong>
                <span>Cuenta vecino</span>
              </label>
              <label class="payment-card-label">
                <input type="radio" name="paymentMethod" value="wompi" style="display: none;">
                <strong>Wompi</strong>
                <span>Pago online</span>
              </label>
            </div>

            <!-- Campo Dinámico: Cambio en Efectivo -->
            <div id="cashPaymentDetails" class="payment-detail-panel">
              <label class="form-label" for="payingWithInput">¿Con cuánto vas a pagar en efectivo?</label>
              <input type="number" id="payingWithInput" class="form-control" placeholder="Ej: 50000">
              <div id="changeDueBox" style="display: none; margin-top: 10px; font-size: 12.5px; color: var(--ok); font-weight: 600;">
                <span>El mensajero llevará cambio de: </span>
                <strong id="changeDueAmount">$0 COP</strong>
              </div>
            </div>

            <!-- Campo Dinámico: Datos Nequi -->
            <div id="nequiPaymentDetails" class="payment-detail-panel" style="display: none;">
              <div style="font-weight: 700; color: var(--deep); margin-bottom: 4px;">Transferencia Nequi al recibir</div>
              <div style="font-size: 15px; font-weight: 700; color: var(--ink);">Número: <?php echo htmlspecialchars($store['nequi_phone'] ?? '3001234567'); ?></div>
              <div style="font-size: 11.5px; margin-top: 4px;">Transfiere cuando el mensajero esté en tu puerta y muéstrale el comprobante.</div>
            </div>

            <!-- [Pilar 3] Campo Dinámico: Fiado Digital -->
            <div id="fiadoPaymentDetails" class="payment-detail-panel" style="display: none;">
              <div style="font-weight: 700; color: var(--deep); margin-bottom: 4px;">Cuenta Vecino — Fiado Digital Barrial</div>
              <div style="font-size: 12px; line-height: 1.55;">
                Disponible para vecinos registrados de confianza. El pedido se despacha inmediatamente y se liquida en tu fecha de corte quincenal acordada (días 15 y 30).
              </div>
            </div>

            <!-- [Wompi Sandbox] Campo Dinámico: Pago por adelantado -->
            <div id="wompiPaymentDetails" class="payment-detail-panel" style="display: none;">
              <div style="font-weight: 700; color: var(--deep); margin-bottom: 4px;">Wompi Sandbox — Pago Anticipado en Línea</div>
              <div style="font-size: 12px; line-height: 1.55;">
                Simula el pago por adelantado dentro de la página con <strong>Tarjeta, Nequi, PSE o Bancolombia</strong> bajo ambiente de pruebas (firma SHA-256). No se realizan cobros reales.
              </div>
            </div>
          </div>

          <div class="cart-right">
            <div class="form-section-title" style="margin-top: 0;">Resumen del pedido</div>
            <div class="order-totals-box">
              <div class="total-line">
                <span>Subtotal productos</span>
                <span id="subtotalAmount">$0 COP</span>
              </div>
              <div class="total-line">
                <span>Costo de envío</span>
                <span id="shippingFeeAmount" style="color: var(--ok); font-weight: 600;">GRATIS</span>
              </div>
              <div class="total-line is-discount" id="discountRow" style="display: none;">
                <span>Descuento cupón</span>
                <span id="discountAmount">-$0 COP</span>
              </div>
              <div class="total-line final">
                <span>Total a pagar</span>
                <span id="totalAmount">$0 COP</span>
              </div>
            </div>

            <!-- [Pilar 6] Cumplimiento Legal -->
            <div class="habeas-data-box">
              <label>
                <input type="checkbox" id="habeasDataCheckbox" required>
                <span>
                  Autorizo expresamente el tratamiento de mis datos personales según la <a href="/privacidad" target="_blank" style="color:var(--primary);font-weight:600;">Política de Habeas Data (Ley 1581 de 2012)</a> y acepto los <a href="/terminos" target="_blank" style="color:var(--primary);font-weight:600;">Términos y Condiciones</a> y el <a href="/retracto" target="_blank" style="color:var(--primary);font-weight:600;">Derecho de Retracto y Reversión (Ley 1480 de 2011)</a>.
                </span>
              </label>
            </div>

            <!-- [HU06] Botón Principal -->
            <button class="btn-whatsapp-checkout" id="btnSubmitOrder" type="button">
              Pedir por WhatsApp
            </button>

            <p style="font-size: 11.5px; color: var(--faint); margin-top: 12px; line-height: 1.6;">
              Al enviar se compila el mensaje estructurado y se abre la conversación de WhatsApp con la tienda.
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- [Wompi Sandbox] Modal de Simulación de Pago Online -->
  <div class="modal-overlay" id="wompiSandboxModal">
    <div class="modal-drawer modal-narrow">
      <div class="modal-header">
        <div class="modal-title">Pasarela de Pago Wompi — Sandbox</div>
        <button class="btn-close-modal" id="btnCloseWompiModal" type="button">Cancelar</button>
      </div>
      <div class="modal-body">
        <div class="wompi-header-bar">
          <div>
            <div style="font-size:11px;color:var(--muted);">Pedido <strong id="wompiOrderId">#EB-000</strong> · Ref <code id="wompiRefCode">WMP-...</code></div>
            <div style="font-size:20px;font-weight:700;color:var(--ink);" id="wompiAmountLabel">$0 COP</div>
          </div>
          <span class="wompi-env-pill">Sandbox Test</span>
        </div>

        <div class="form-section-title" style="margin-top:0;">Elige el medio de pago simulado</div>
        <div class="wompi-method-tabs" id="wompiMethodTabs">
          <button type="button" class="wompi-method-btn active" data-method="CARD">Tarjeta</button>
          <button type="button" class="wompi-method-btn" data-method="NEQUI">Nequi App</button>
          <button type="button" class="wompi-method-btn" data-method="PSE">PSE</button>
          <button type="button" class="wompi-method-btn" data-method="BANCOLOMBIA_TRANSFER">Bancolombia</button>
        </div>

        <div class="form-group">
          <label class="form-label" for="wompiSimulatedAccount" id="wompiSimulatedLabel">Número de tarjeta de prueba (Wompi Sandbox)</label>
          <input type="text" id="wompiSimulatedAccount" class="form-control" value="4242 •••• •••• 4242">
        </div>

        <div class="wompi-sig-box">
          <strong>Integridad SHA-256 verificada:</strong> <span id="wompiSignaturePreview">-</span><br>
          <span>Ambiente de prueba sin débito real. Al aprobar, la orden queda conciliada automáticamente.</span>
        </div>

        <div id="wompiSandboxError" style="display:none;margin-bottom:12px;padding:10px 12px;background:var(--bad-bg);color:var(--bad);border:1px solid #FECACA;font-size:12px;font-weight:600;"></div>

        <div class="wompi-actions-row">
          <button type="button" class="btn-wompi-decline" id="btnWompiDecline">Simular pago rechazado</button>
          <button type="button" class="btn-wompi-approve" id="btnWompiApprove">Simular pago aprobado ✓</button>
        </div>
      </div>
    </div>
  </div>

  <!-- [HU07] Modal de Confirmación del Pedido -->
  <div class="modal-overlay" id="confirmationModal">
    <div class="modal-drawer modal-narrow">
      <div class="modal-header">
        <div class="modal-title">Pedido registrado</div>
        <button class="btn-close-modal" id="btnCloseConfirmation" type="button">Cerrar</button>
      </div>
      <div class="modal-body">
        <div class="confirmation-box">
          <div class="confirm-icon">✓</div>
          <h2 class="confirm-title">¡Pedido en marcha!</h2>
          <p style="font-size: 13.5px; color: var(--muted);">Gracias por tu compra vecinal. Número de seguimiento:</p>
          <div class="confirm-order-id" id="confirmOrderId">#EB-0000-000</div>

          <div class="confirm-steps" id="confirmOrderDetails">
            <!-- Detalles inyectados por JS -->
          </div>

          <p style="font-size: 12px; color: var(--muted); margin-bottom: 14px;">
            Si WhatsApp no abrió automáticamente, pulsa el botón para enviar el mensaje:
          </p>

          <a href="#" id="confirmWaLink" class="btn-whatsapp-checkout ghost" target="_blank">
            Abrir chat de WhatsApp
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- [HU18] Modal de Consulta de Puntos WhatsApp (2 Columnas) -->
  <div class="modal-overlay" id="pointsLookupModal">
    <div class="modal-drawer modal-medium">
      <div class="modal-header">
        <div class="modal-title">Mis puntos de fidelización</div>
        <button class="btn-close-modal" id="btnClosePointsModal" type="button">Cerrar</button>
      </div>
      <div class="modal-body modal-body-flush">
        <div class="points-layout">
          <div class="points-left">
            <div class="form-group">
              <label class="form-label" for="pointsPhoneInput">Número de WhatsApp vinculado</label>
              <input type="tel" id="pointsPhoneInput" class="form-control" placeholder="Ej: 3012345678">
            </div>
            <button id="btnQueryPoints" class="btn-query-points" type="button">Consultar saldo</button>
            <div id="pointsResultBox" style="display: none;"></div>
          </div>
          <div class="points-right">
            <div class="form-section-title" style="margin-top: 0;">Niveles de beneficios</div>
            <div class="levels-list" id="pointsLevelsList">
              <div class="lv"><span class="st off">25</span><div><b>25 puntos</b><small>$1.500 COP de descuento en tu próxima orden</small></div></div>
              <div class="lv"><span class="st off">50</span><div><b>50 puntos</b><small>$3.500 COP de descuento en tu próxima orden</small></div></div>
              <div class="lv"><span class="st off">100</span><div><b>100 puntos</b><small>$8.000 COP o Gaseosa 1.5L gratis</small></div></div>
            </div>
            <p style="font-size: 11.5px; color: var(--faint); line-height: 1.65; margin-top: 16px;">
              Los puntos se acreditan automáticamente por el valor de cada pedido confirmado vía WhatsApp (1 punto por cada $1.000 COP).
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- [HU20] Modal de Detalle de Producto / Combo -->
  <div class="modal-overlay" id="productDetailModal">
    <div class="modal-drawer">
      <div class="modal-header">
        <div class="modal-title" id="detailModalCategory">Detalle del producto</div>
        <button class="btn-close-modal" id="btnCloseDetailModal" type="button">Cerrar</button>
      </div>
      <div class="modal-body modal-body-flush" id="productDetailBody">
        <!-- Contenido dinámico inyectado por catalog.js -->
      </div>
    </div>
  </div>

  <!-- [HU20 & Ley 1581] Aviso de Consentimiento Google Analytics 4 -->
  <div id="ga4ConsentBanner" class="ga4-consent-banner" style="display: none;" role="dialog" aria-label="Preferencias de analítica">
    <div class="ga4-consent-text">
      Usamos <strong>Google Analytics 4</strong> para medir el uso del catálogo y mejorar tus entregas (Ley 1581 de 2012).
    </div>
    <div class="ga4-consent-actions">
      <button type="button" id="btnConsentReject" class="btn-consent-reject">Solo esenciales</button>
      <button type="button" id="btnConsentAccept" class="btn-consent-accept">Aceptar</button>
    </div>
  </div>

  <?php $legal = $store['legal'] ?? []; ?>
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <div class="footer-title"><?php echo htmlspecialchars($legal['business_name'] ?? 'Tienda Los Duques S.A.S.'); ?></div>
          <div class="footer-text">
            NIT: <strong><?php echo htmlspecialchars($legal['nit'] ?? '901.845.320-4'); ?></strong><br>
            Sede oficial: <?php echo htmlspecialchars(($store['address'] ?? 'Calle 29D # 21 - 45, Barrio Pie de la Popa') . ' · ' . ($store['city'] ?? 'Cartagena, Colombia')); ?><br>
            WhatsApp: <?php echo htmlspecialchars($store['whatsapp_display'] ?? '+57 300 123 4567'); ?> · Correo: <?php echo htmlspecialchars($legal['pqrs_email'] ?? 'pqrs@tiendalosduques.co'); ?>
          </div>
        </div>
        <div>
          <div class="footer-title">Términos, Datos y Consumidor</div>
          <ul class="footer-links">
            <li><a href="/terminos">Términos y Condiciones (Ley 1480 / 527)</a></li>
            <li><a href="/privacidad">Política de Protección de Datos (Habeas Data — Ley 1581)</a></li>
            <li><a href="/retracto">Derecho de Retracto y Reversión del Pago</a></li>
            <li><a href="/pqrs">Canal PQRS y Derechos ARCO</a></li>
          </ul>
        </div>
        <div>
          <div class="footer-title">Vigilancia y Seguridad en Pagos</div>
          <ul class="footer-links">
            <li><a href="<?php echo htmlspecialchars($legal['sic_url'] ?? 'https://www.sic.gov.co'); ?>" target="_blank" rel="noopener noreferrer">Superintendencia de Industria y Comercio (SIC)</a></li>
            <li><a href="/terminos">Paridad de Precios y Garantía de Perecederos</a></li>
            <li><a href="/retracto">Pagos Contra Entrega y Wompi Sandbox PCI</a></li>
          </ul>
        </div>
      </div>
      <div class="footer-bottom">
        <span>© <?php echo date('Y'); ?> <?php echo htmlspecialchars($legal['business_name'] ?? 'Tienda Los Duques S.A.S.'); ?> · Cartagena, Colombia</span>
        <span>Comercio Electrónico Hiperlocal · Ley 1480 de 2011 · Ley 1581 de 2012</span>
      </div>
    </div>
  </footer>

  <!-- Inyección de Datos Iniciales para el Catálogo -->
  <script>
    <?php
      $public_initial_data = [
          'store' => [
              'name' => $store['name'] ?? 'Tienda Los Duques',
              'slogan' => $store['slogan'] ?? '',
              'whatsapp_phone' => $store['whatsapp_phone'] ?? '573001234567',
              'whatsapp_display' => $store['whatsapp_display'] ?? '+57 300 123 4567',
              'nequi_phone' => $store['nequi_phone'] ?? '3001234567',
              'address' => $store['address'] ?? '',
              'city' => $store['city'] ?? 'Cartagena, Colombia',
              'geo_lat' => $store['geo_lat'] ?? 10.4197,
              'geo_lng' => $store['geo_lng'] ?? -75.5356,
              'primary_radius_km' => $store['primary_radius_km'] ?? 1.5,
              'secondary_radius_km' => $store['secondary_radius_km'] ?? 2.5,
              'first_purchase_discount' => $store['first_purchase_discount'] ?? 5000,
              'first_purchase_min_order' => $store['first_purchase_min_order'] ?? 25000,
              'points_ratio_cop' => $store['points_ratio_cop'] ?? 1000,
              'legal' => $store['legal'] ?? [],
          ],
          'shipping_zones' => $initial_data['shipping_zones'] ?? [],
          'categories' => $initial_data['categories'] ?? [],
          'products' => $initial_data['products'] ?? [],
      ];
      $wompi_public = $plugin->wompi->get_public_config();
    ?>
    window.STORE_INITIAL_DATA = <?php echo json_encode($public_initial_data, JSON_UNESCAPED_UNICODE); ?>;
    window.WOMPI_PUBLIC_CONFIG = <?php echo json_encode($wompi_public, JSON_UNESCAPED_UNICODE); ?>;
  </script>
  <script src="assets/js/catalog.js"></script>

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
