/**
 * Tienda Los Duques — Catálogo Mobile-First & Checkout WhatsApp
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

(function () {
  'use strict';

  // Coordenadas oficiales de Tienda Los Duques (Barrio Pie de la Popa, Cartagena)
  const STORE_LOCATION = {
    lat: Number(window.STORE_INITIAL_DATA?.store?.geo_lat || 10.4197),
    lng: Number(window.STORE_INITIAL_DATA?.store?.geo_lng || -75.5356)
  };

  // Claves de almacenamiento local
  const STORAGE_KEYS = {
    cart: 'ecommerceboys_cart_v1',
    lastOrder: 'ecommerceboys_last_order_v1',
    customer: 'ecommerceboys_customer_v1',
    gaClientId: 'ecommerceboys_ga_cid_v1',
    gaSessionId: 'ecommerceboys_ga_sid_v1',
    gaConsent: 'ecommerceboys_ga4_consent_v1',
    utm: 'ecommerceboys_utm_v1'
  };

  // Estado global de la aplicación
  const state = {
    products: window.STORE_INITIAL_DATA?.products || [],
    categories: window.STORE_INITIAL_DATA?.categories || [],
    store: window.STORE_INITIAL_DATA?.store || {},
    shippingZones: window.STORE_INITIAL_DATA?.shipping_zones || {},
    cart: {}, // { [productId]: quantity }
    activeCategory: 'all',
    searchQuery: '',
    lastTrackedSearch: '',
    selectedZone: 'primary', // 'primary' | 'secondary'
    selectedPayment: 'efectivo', // 'efectivo' | 'nequi' | 'fiado'
    payingWithAmount: 0,
    appliedCoupon: null, // { code: 'PRIMERACOMPRA5K', discount: 5000 }
    referrerPhone: null,
    utm: {},
    customer: {
      name: '',
      phone: '',
      neighborhood: '',
      address: '',
      notes: ''
    }
  };

  // Referencias DOM
  const dom = {
    productsGrid: document.getElementById('productsGrid'),
    categoryScroll: document.getElementById('categoryScroll'),
    searchInput: document.getElementById('searchInput'),
    btnVoiceSearch: document.getElementById('btnVoiceSearch'),
    reorderBanner: document.getElementById('reorderBanner'),
    reorderBannerText: document.getElementById('reorderBannerText'),
    reorderBannerSub: document.getElementById('reorderBannerSub'),
    btnLoadLastOrder: document.getElementById('btnLoadLastOrder'),
    floatingCartBar: document.getElementById('floatingCartBar'),
    cartItemsCount: document.getElementById('cartItemsCount'),
    cartTotalPrice: document.getElementById('cartTotalPrice'),
    btnOpenCart: document.getElementById('btnOpenCart'),
    cartModal: document.getElementById('cartModal'),
    btnCloseModal: document.getElementById('btnCloseModal'),
    cartItemsList: document.getElementById('cartItemsList'),
    subtotalAmount: document.getElementById('subtotalAmount'),
    shippingFeeAmount: document.getElementById('shippingFeeAmount'),
    discountRow: document.getElementById('discountRow'),
    discountAmount: document.getElementById('discountAmount'),
    totalAmount: document.getElementById('totalAmount'),
    couponInput: document.getElementById('couponInput'),
    btnApplyCoupon: document.getElementById('btnApplyCoupon'),
    couponMessage: document.getElementById('couponMessage'),
    btnDetectGps: document.getElementById('btnDetectGps'),
    gpsStatusBox: document.getElementById('gpsStatusBox'),
    subscribeQuincenalCheckbox: document.getElementById('subscribeQuincenalCheckbox'),
    habeasDataCheckbox: document.getElementById('habeasDataCheckbox'),
    payingWithInput: document.getElementById('payingWithInput'),
    changeDueBox: document.getElementById('changeDueBox'),
    changeDueAmount: document.getElementById('changeDueAmount'),
    btnSubmitOrder: document.getElementById('btnSubmitOrder'),
    confirmationModal: document.getElementById('confirmationModal'),
    btnCloseConfirmation: document.getElementById('btnCloseConfirmation'),
    pointsLookupModal: document.getElementById('pointsLookupModal'),
    btnCheckPoints: document.getElementById('btnCheckPoints'),
    btnClosePointsModal: document.getElementById('btnClosePointsModal'),
    pointsPhoneInput: document.getElementById('pointsPhoneInput'),
    btnQueryPoints: document.getElementById('btnQueryPoints'),
    pointsResultBox: document.getElementById('pointsResultBox'),
    productDetailModal: document.getElementById('productDetailModal'),
    btnCloseDetailModal: document.getElementById('btnCloseDetailModal'),
    detailModalCategory: document.getElementById('detailModalCategory'),
    productDetailBody: document.getElementById('productDetailBody'),
    ga4ConsentBanner: document.getElementById('ga4ConsentBanner'),
    btnConsentAccept: document.getElementById('btnConsentAccept'),
    btnConsentReject: document.getElementById('btnConsentReject'),
    wompiSandboxModal: document.getElementById('wompiSandboxModal'),
    btnCloseWompiModal: document.getElementById('btnCloseWompiModal'),
    wompiOrderId: document.getElementById('wompiOrderId'),
    wompiRefCode: document.getElementById('wompiRefCode'),
    wompiAmountLabel: document.getElementById('wompiAmountLabel'),
    wompiSignaturePreview: document.getElementById('wompiSignaturePreview'),
    wompiMethodTabs: document.getElementById('wompiMethodTabs'),
    wompiSimulatedLabel: document.getElementById('wompiSimulatedLabel'),
    wompiSimulatedAccount: document.getElementById('wompiSimulatedAccount'),
    wompiSandboxError: document.getElementById('wompiSandboxError'),
    btnWompiApprove: document.getElementById('btnWompiApprove'),
    btnWompiDecline: document.getElementById('btnWompiDecline')
  };

  let activeWompiContext = null;
  let activeWompiMethod = 'CARD';

  // Inicialización de la aplicación
  function init() {
    loadAttributionAndReferral();
    initConsentBanner();
    loadPersistedCart();
    loadPersistedCustomer();
    checkLastOrderReorder();
    renderCategoryPills();
    renderProducts();
    updateCartUI();
    bindEvents();

    // Registrar page_view en telemetría local (gtag('config') ya envía page_view a Google)
    trackGA4Event('page_view', {
      page_title: document.title,
      page_location: window.location.href
    }, { sendToGtag: false });

    trackViewItemList(state.activeCategory, getCategoryLabel(state.activeCategory), getFilteredProducts());

    // Deep-link SEO (?producto=ID)
    try {
      const urlParams = new URLSearchParams(window.location.search);
      const prodParam = urlParams.get('producto');
      if (prodParam) {
        const idx = state.products.findIndex(p => p.id === prodParam);
        if (idx >= 0) {
          openProductDetailModal(prodParam, idx);
        }
      }
    } catch (e) {}
  }

  // Cargar parámetros UTM (volantes QR, Meta Ads), referido (?ref=3012345678) y categoría (?cat=...)
  function loadAttributionAndReferral() {
    try {
      const params = new URLSearchParams(window.location.search);
      const catParam = params.get('cat');
      if (catParam && state.categories.some(c => c.id === catParam)) {
        state.activeCategory = catParam;
      }
      const ref = params.get('ref');
      if (ref) {
        state.referrerPhone = ref.trim();
        console.log('Vecino Embajador detectado:', state.referrerPhone);
      }

      const incomingUtm = {
        source: params.get('utm_source') || '',
        medium: params.get('utm_medium') || '',
        campaign: params.get('utm_campaign') || '',
        content: params.get('utm_content') || '',
        ref: ref ? ref.trim() : ''
      };

      if (incomingUtm.source || incomingUtm.medium || incomingUtm.campaign || incomingUtm.ref) {
        state.utm = incomingUtm;
        sessionStorage.setItem(STORAGE_KEYS.utm, JSON.stringify(incomingUtm));
      } else {
        const savedUtm = sessionStorage.getItem(STORAGE_KEYS.utm);
        if (savedUtm) {
          state.utm = JSON.parse(savedUtm) || {};
        }
      }
    } catch (e) {}
  }

  // [Pilar 1] Cargar Carrito Persistente desde localStorage
  function loadPersistedCart() {
    try {
      const saved = localStorage.getItem(STORAGE_KEYS.cart);
      if (saved) {
        const parsed = JSON.parse(saved);
        if (typeof parsed === 'object' && parsed !== null) {
          // Filtrar solo productos que existan en el inventario actual
          Object.keys(parsed).forEach(id => {
            const prod = state.products.find(p => p.id === id);
            if (prod && prod.stock > 0) {
              state.cart[id] = Math.min(parsed[id], prod.stock);
            }
          });
        }
      }
    } catch (e) {
      console.warn('No se pudo restaurar el carrito de localStorage:', e);
    }
  }

  function savePersistedCart() {
    try {
      localStorage.setItem(STORAGE_KEYS.cart, JSON.stringify(state.cart));
    } catch (e) {}
  }

  // Cargar datos del cliente previamente guardados
  function loadPersistedCustomer() {
    try {
      const saved = localStorage.getItem(STORAGE_KEYS.customer);
      if (saved) {
        const c = JSON.parse(saved);
        if (c.name && document.getElementById('customerName')) document.getElementById('customerName').value = c.name;
        if (c.phone && document.getElementById('customerPhone')) document.getElementById('customerPhone').value = c.phone;
        if (c.neighborhood && document.getElementById('customerNeighborhood')) document.getElementById('customerNeighborhood').value = c.neighborhood;
        if (c.address && document.getElementById('customerAddress')) document.getElementById('customerAddress').value = c.address;
      }
    } catch (e) {}
  }

  function savePersistedCustomer(customerData) {
    try {
      localStorage.setItem(STORAGE_KEYS.customer, JSON.stringify(customerData));
    } catch (e) {}
  }

  // [Pilar 1] Comprobar si existe un pedido anterior para el banner 1-Click Reorder
  function checkLastOrderReorder() {
    if (!dom.reorderBanner) return;
    try {
      const saved = localStorage.getItem(STORAGE_KEYS.lastOrder);
      if (saved) {
        const lastOrder = JSON.parse(saved);
        if (lastOrder && Array.isArray(lastOrder.items) && lastOrder.items.length > 0) {
          dom.reorderBanner.style.display = 'flex';
          if (dom.reorderBannerText) {
            dom.reorderBannerText.innerHTML = `
              <b>Tu último pedido</b> (${lastOrder.date || 'reciente'}) · ${lastOrder.items.length} ítems · $${formatNumber(lastOrder.total)} COP —
            `;
          }
        }
      }
    } catch (e) {}
  }

  // Cargar los productos del último pedido directamente en el carrito
  function loadLastOrderIntoCart() {
    try {
      const saved = localStorage.getItem(STORAGE_KEYS.lastOrder);
      if (!saved) return;
      const lastOrder = JSON.parse(saved);
      if (!lastOrder || !Array.isArray(lastOrder.items)) return;

      const addedItems = [];
      let addedValue = 0;

      lastOrder.items.forEach(it => {
        const prod = state.products.find(p => p.id === it.id);
        if (prod && prod.stock > 0) {
          const qty = Math.min(it.qty || 1, prod.stock);
          state.cart[it.id] = qty;
          addedItems.push(buildGA4Item(prod, qty));
          addedValue += Number(prod.price) * qty;
        }
      });

      savePersistedCart();
      updateCartUI();
      dom.cartModal?.classList.add('active');

      if (addedItems.length > 0) {
        trackGA4Event('add_to_cart', {
          currency: 'COP',
          value: addedValue,
          source_surface: 'one_click_reorder',
          items: addedItems
        });
        trackCartOpenEvents();
      }
    } catch (e) {
      console.warn('Error al cargar último pedido:', e);
    }
  }

  function stripUiIcons(label) {
    return String(label || '').replace(/[\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}\uFE0F]/gu, '').replace(/\s+/g, ' ').trim();
  }

  // [HU02] Renderizar Píldoras de Categorías
  function renderCategoryPills() {
    if (!dom.categoryScroll) return;
    let html = `<button class="cat-pill ${state.activeCategory === 'all' ? 'active' : ''}" data-cat="all">Todos</button>`;
    state.categories.forEach(cat => {
      html += `<button class="cat-pill ${state.activeCategory === cat.id ? 'active' : ''}" data-cat="${cat.id}">${escapeHtml(stripUiIcons(cat.name))}</button>`;
    });
    dom.categoryScroll.innerHTML = html;
  }

  function getFilteredProducts() {
    const q = state.searchQuery.toLowerCase();
    return state.products.filter(p => {
      const matchCat = (state.activeCategory === 'all') || (p.category === state.activeCategory);
      const matchSearch = !q ||
        (p.name || '').toLowerCase().includes(q) ||
        (p.description || '').toLowerCase().includes(q) ||
        (p.brand || '').toLowerCase().includes(q);
      return matchCat && matchSearch;
    });
  }

  // [HU02, HU03, HU04, HU05] Renderizar Tarjetas de Productos
  function renderProducts() {
    if (!dom.productsGrid) return;

    const filtered = getFilteredProducts();

    if (filtered.length === 0) {
      dom.productsGrid.innerHTML = `
        <div style="grid-column: 1 / -1; text-align: center; padding: 48px 16px; color: var(--muted); background: #fff; border: 1px solid var(--line);">
          <p style="font-weight: 700; color: var(--ink); margin-bottom: 4px;">No encontramos productos con ese término</p>
          <p style="font-size: 12.5px;">Prueba buscando otra palabra o selecciona otra categoría.</p>
        </div>
      `;
      return;
    }

    let html = '';
    filtered.forEach((p, idx) => {
      const isCombo = !!p.is_combo;
      const isOutOfStock = p.stock <= 0;
      const isLowStock = p.stock > 0 && p.stock <= 3;

      let stockBadgeClass = 'in_stock';
      let stockBadgeText = 'Disponible';
      if (isOutOfStock) {
        stockBadgeClass = 'out_of_stock';
        stockBadgeText = 'Agotado';
      } else if (isLowStock) {
        stockBadgeClass = 'low_stock';
        stockBadgeText = `¡Últimas ${p.stock}!`;
      }

      const comboBadge = isCombo && p.savings_amount
        ? `<span class="badge-savings">AHORRAS $${formatNumber(p.savings_amount)} · -${p.savings_pct}%</span>`
        : '';

      const comboPreview = isCombo && p.combo_items
        ? `<div class="combo-items-preview">Incluye: ${escapeHtml(p.combo_items.slice(0, 3).join(', '))}...</div>`
        : '';

      const originalPriceHtml = p.original_price && p.original_price > p.price
        ? `<span class="original-price">$${formatNumber(p.original_price)}</span>`
        : '';

      const inCartQty = state.cart[p.id] || 0;
      const btnLabel = isOutOfStock ? 'AGOTADO' : (inCartQty > 0 ? `AÑADIR (${inCartQty})` : 'AÑADIR');

      html += `
        <div class="product-card ${isCombo ? 'is-combo' : ''}" data-id="${escapeHtml(p.id)}" data-index="${idx}">
          <div class="product-img-box">
            <img src="${escapeHtml(p.image)}" alt="${escapeHtml(p.name)}" class="product-img" loading="lazy">
          </div>
          <div class="product-badges-row">
            <span class="badge-stock ${stockBadgeClass}"><i></i>${stockBadgeText}</span>
            ${comboBadge}
          </div>
          <div class="product-content">
            <span class="product-category-label">${escapeHtml(p.category)} ${p.brand ? '· ' + escapeHtml(p.brand) : ''}</span>
            <h3 class="product-title">${escapeHtml(p.name)}</h3>
            <span class="product-unit">${escapeHtml(p.unit)} · Stock: ${p.stock} un.</span>
            ${comboPreview}
            <div class="product-price-row">
              <div class="price-container">
                <span class="current-price">$${formatNumber(p.price)}</span>
                ${originalPriceHtml}
              </div>
              <div class="parity-check">Precio mostrador</div>
              <button class="btn-add-cart ${isOutOfStock ? 'disabled' : ''}"
                data-id="${escapeHtml(p.id)}"
                ${isOutOfStock ? 'disabled' : ''}
                title="Añadir al carrito">${btnLabel}</button>
            </div>
          </div>
        </div>
      `;
    });

    dom.productsGrid.innerHTML = html;
  }

  // [HU02] Manejo del Carrito
  function addToCart(productId, qtyToAdd = 1, sourceSurface = 'catalog_card') {
    const product = state.products.find(p => p.id === productId);
    if (!product || product.stock <= 0) return false;

    const currentQty = state.cart[productId] || 0;
    const requestedQty = Math.max(1, parseInt(qtyToAdd, 10) || 1);
    if (currentQty + requestedQty > product.stock) {
      alert(`Lo sentimos, solo tenemos ${product.stock} unidades disponibles en inventario.`);
      return false;
    }

    state.cart[productId] = currentQty + requestedQty;
    savePersistedCart();
    updateCartUI();

    // Eventos GA4 (Enhanced Ecommerce) y Meta Pixel
    trackGA4Event('add_to_cart', {
      currency: 'COP',
      value: Number(product.price) * requestedQty,
      source_surface: sourceSurface,
      items: [buildGA4Item(product, requestedQty)]
    });
    if (window.fbq) {
      window.fbq('track', 'AddToCart', {
        content_name: product.name,
        content_ids: [product.id],
        value: Number(product.price) * requestedQty,
        currency: 'COP'
      });
    }
    return true;
  }

  function removeFromCart(productId, removeAll = false) {
    if (!state.cart[productId]) return;
    const product = state.products.find(p => p.id === productId);
    const prevQty = state.cart[productId];
    const removedQty = (removeAll || prevQty <= 1) ? prevQty : 1;

    if (removeAll || prevQty <= 1) {
      delete state.cart[productId];
    } else {
      state.cart[productId] -= 1;
    }
    savePersistedCart();
    updateCartUI();

    if (product) {
      trackGA4Event('remove_from_cart', {
        currency: 'COP',
        value: Number(product.price) * removedQty,
        items: [buildGA4Item(product, removedQty)]
      });
    }
  }

  // Actualizar totales y barra flotante
  function updateCartUI() {
    const items = Object.entries(state.cart).map(([id, qty]) => {
      const prod = state.products.find(p => p.id === id);
      return { ...prod, qty };
    });

    const totalCount = items.reduce((sum, item) => sum + item.qty, 0);
    const subtotal = items.reduce((sum, item) => sum + (item.price * item.qty), 0);

    // [HU11, HU12] Costo de envío según zona
    const shippingFee = (state.selectedZone === 'secondary') ? 3000 : 0;

    // [HU17] Descuento por cupón
    let discount = 0;
    if (state.appliedCoupon) {
      if (subtotal >= (state.store.first_purchase_min_order || 25000)) {
        discount = state.appliedCoupon.discount;
      } else {
        state.appliedCoupon = null;
        if (dom.couponMessage) {
          dom.couponMessage.textContent = 'Cupón removido: subtotal menor a $25.000 COP.';
          dom.couponMessage.style.color = '#ef4444';
        }
      }
    }

    const total = Math.max(0, subtotal + shippingFee - discount);

    // Actualizar barra inferior
    if (dom.cartItemsCount) dom.cartItemsCount.textContent = `${totalCount} unidad${totalCount === 1 ? '' : 'es'} en tu canasta`;
    if (dom.cartTotalPrice) dom.cartTotalPrice.textContent = `$${formatNumber(total)} COP`;

    if (dom.subtotalAmount) dom.subtotalAmount.textContent = `$${formatNumber(subtotal)} COP`;
    if (dom.shippingFeeAmount) dom.shippingFeeAmount.textContent = (shippingFee === 0) ? 'GRATIS' : `$${formatNumber(shippingFee)} COP`;

    if (dom.discountRow && dom.discountAmount) {
      if (discount > 0) {
        dom.discountRow.style.display = 'flex';
        dom.discountAmount.textContent = `-$${formatNumber(discount)} COP`;
      } else {
        dom.discountRow.style.display = 'none';
      }
    }

    if (dom.totalAmount) dom.totalAmount.textContent = `$${formatNumber(total)} COP`;
    if (dom.btnSubmitOrder) {
      if (state.selectedPayment === 'wompi') {
        dom.btnSubmitOrder.textContent = total > 0 ? `Pagar con Wompi Sandbox · $${formatNumber(total)}` : 'Pagar con Wompi Sandbox';
      } else {
        dom.btnSubmitOrder.textContent = total > 0 ? `Pedir por WhatsApp · $${formatNumber(total)}` : 'Pedir por WhatsApp';
      }
    }

    // [HU08] Cálculo de cambio en efectivo
    updateCashChange(total);

    // Renderizar ítems en modal
    renderCartModalItems(items);

    // Refrescar contador en tarjetas
    renderProducts();
  }

  function renderCartModalItems(items) {
    if (!dom.cartItemsList) return;
    if (items.length === 0) {
      dom.cartItemsList.innerHTML = `
        <div style="text-align: center; padding: 24px; color: var(--faint); border: 1px dashed var(--line);">
          <p style="font-size: 13px; font-weight: 600; color: var(--muted);">Tu canasta de compras está vacía</p>
        </div>
      `;
      return;
    }

    let html = '';
    items.forEach(it => {
      html += `
        <div class="cart-item-row">
          <div class="cart-item-info">
            <div class="cart-item-title">${escapeHtml(it.name)}</div>
            <div class="cart-item-price">${escapeHtml(it.unit || '')} · $${formatNumber(it.price)} c/u</div>
          </div>
          <div style="display: flex; align-items: center; gap: 12px;">
            <div class="cart-item-controls">
              <button class="qty-btn" type="button" data-action="decrease" data-id="${escapeHtml(it.id)}">−</button>
              <span class="qty-val">${it.qty}</span>
              <button class="qty-btn" type="button" data-action="increase" data-id="${escapeHtml(it.id)}">+</button>
            </div>
            <span style="font-size: 13.5px; font-weight: 700; min-width: 72px; text-align: right;">$${formatNumber(it.price * it.qty)}</span>
          </div>
        </div>
      `;
    });
    dom.cartItemsList.innerHTML = html;
  }

  // [HU08] Calcular cambio para efectivo
  function updateCashChange(total) {
    if (!dom.payingWithInput || !dom.changeDueBox || !dom.changeDueAmount) return;

    const paying = parseInt(dom.payingWithInput.value, 10) || 0;
    state.payingWithAmount = paying;

    if (state.selectedPayment === 'efectivo' && paying > 0) {
      dom.changeDueBox.style.display = 'block';
      if (paying >= total) {
        const change = paying - total;
        dom.changeDueAmount.textContent = `$${formatNumber(change)} COP`;
        dom.changeDueAmount.style.color = 'var(--ok)';
      } else {
        dom.changeDueAmount.textContent = 'Monto menor al total';
        dom.changeDueAmount.style.color = 'var(--bad)';
      }
    } else {
      dom.changeDueBox.style.display = 'none';
    }
  }

  // [Pilar 1] Autodetección GPS de la Zona de Despacho (Fórmula de Haversine)
  function detectGpsZone() {
    if (!navigator.geolocation) {
      showGpsStatus('Tu navegador no permite detección por GPS. Por favor selecciona tu zona manualmente.', 'warning');
      return;
    }

    showGpsStatus('Consultando ubicación satelital GPS...', 'warning');

    navigator.geolocation.getCurrentPosition(
      position => {
        const userLat = position.coords.latitude;
        const userLng = position.coords.longitude;
        const distanceKm = calculateHaversineDistance(STORE_LOCATION.lat, STORE_LOCATION.lng, userLat, userLng);

        console.log(`GPS Usuario: ${userLat}, ${userLng} | Distancia a tienda: ${distanceKm.toFixed(2)} km`);

        const primaryRadio = document.querySelector('input[name="shippingZone"][value="primary"]');
        const secondaryRadio = document.querySelector('input[name="shippingZone"][value="secondary"]');
        const primaryCard = document.getElementById('zoneCardPrimary');
        const secondaryCard = document.getElementById('zoneCardSecondary');

        if (distanceKm <= 1.5) {
          state.selectedZone = 'primary';
          if (primaryRadio) primaryRadio.checked = true;
          primaryCard?.classList.add('selected');
          secondaryCard?.classList.remove('selected');
          showGpsStatus(`Ubicación detectada a ${distanceKm.toFixed(2)} km — corresponde a Zona Primaria (≤ 45 min, Envío GRATIS).`, 'success');
        } else if (distanceKm <= 3.5) {
          state.selectedZone = 'secondary';
          if (secondaryRadio) secondaryRadio.checked = true;
          secondaryCard?.classList.add('selected');
          primaryCard?.classList.remove('selected');
          showGpsStatus(`Ubicación detectada a ${distanceKm.toFixed(2)} km — corresponde a Zona Secundaria ($3.000 COP, 45-60 min).`, 'success');
        } else {
          state.selectedZone = 'secondary';
          if (secondaryRadio) secondaryRadio.checked = true;
          secondaryCard?.classList.add('selected');
          primaryCard?.classList.remove('selected');
          showGpsStatus(`Estás a ${distanceKm.toFixed(2)} km (fuera del radio habitual). Aplicamos tarifa secundaria para despachar tu orden.`, 'warning');
        }

        updateCartUI();
        trackShippingInfo(true, Number(distanceKm.toFixed(2)));
      },
      error => {
        let msg = 'No pudimos obtener tu ubicación por GPS.';
        if (error.code === error.PERMISSION_DENIED) {
          msg = 'Permiso de ubicación denegado. Por favor selecciona tu zona manualmente.';
        }
        showGpsStatus(msg, 'warning');
      },
      { timeout: 10000, enableHighAccuracy: true }
    );
  }

  function calculateHaversineDistance(lat1, lon1, lat2, lon2) {
    const R = 6371; // Radio de la Tierra en km
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
              Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
              Math.sin(dLon / 2) * Math.sin(dLon / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c;
  }

  function showGpsStatus(message, type) {
    if (!dom.gpsStatusBox) return;
    dom.gpsStatusBox.className = `gps-status-box ${type}`;
    dom.gpsStatusBox.textContent = message;
    dom.gpsStatusBox.style.display = 'block';
  }

  // [Pilar 1] Búsqueda por Voz (Web Speech API)
  function initVoiceSearch() {
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SpeechRecognition) {
      alert('Tu navegador no cuenta con soporte nativo para búsqueda por voz. Puedes usar el teclado para buscar.');
      return;
    }

    const recognition = new SpeechRecognition();
    recognition.lang = 'es-CO';
    recognition.continuous = false;
    recognition.interimResults = false;

    recognition.onstart = () => {
      dom.btnVoiceSearch?.classList.add('listening');
      if (dom.btnVoiceSearch) dom.btnVoiceSearch.textContent = 'OYENDO';
      if (dom.searchInput) dom.searchInput.placeholder = 'Escuchando... di lo que necesitas';
    };

    recognition.onresult = event => {
      const transcript = event.results[0][0].transcript;
      if (dom.searchInput) {
        dom.searchInput.value = transcript;
        state.searchQuery = transcript.trim();
        renderProducts();
        trackSearchEvent(state.searchQuery, 'voice');
      }
    };

    recognition.onerror = () => {
      dom.btnVoiceSearch?.classList.remove('listening');
      if (dom.btnVoiceSearch) dom.btnVoiceSearch.textContent = 'VOZ';
      if (dom.searchInput) dom.searchInput.placeholder = 'Buscar arroz, leche, huevos, combos...';
    };

    recognition.onend = () => {
      dom.btnVoiceSearch?.classList.remove('listening');
      if (dom.btnVoiceSearch) dom.btnVoiceSearch.textContent = 'VOZ';
      if (dom.searchInput) dom.searchInput.placeholder = 'Buscar arroz, leche, huevos, combos...';
    };

    recognition.start();
  }

  // [HU06, HU07, Pilar 1, 3 y 6] Procesar y validar pedido en servidor (WhatsApp o Wompi Sandbox)
  async function submitOrderToWhatsApp() {
    const items = Object.entries(state.cart).map(([id, qty]) => {
      const prod = state.products.find(p => p.id === id);
      return { id: prod.id, name: prod.name, price: prod.price, qty };
    });

    if (items.length === 0) {
      alert('Por favor añade al menos un producto a tu canasta.');
      return;
    }

    // [Pilar 6] Validación Obligatoria de Habeas Data (Ley 1581 de 2012) y T&C (Ley 1480 de 2011)
    if (dom.habeasDataCheckbox && !dom.habeasDataCheckbox.checked) {
      alert('Debes autorizar expresamente la Política de Protección de Datos (Ley 1581 de 2012) y aceptar los Términos y Condiciones para continuar.');
      dom.habeasDataCheckbox.focus();
      return;
    }

    // Validación de campos del cliente
    const name = document.getElementById('customerName')?.value.trim();
    const phone = document.getElementById('customerPhone')?.value.trim();
    const neighborhood = document.getElementById('customerNeighborhood')?.value.trim();
    const address = document.getElementById('customerAddress')?.value.trim();
    const notes = document.getElementById('customerNotes')?.value.trim();

    if (!name || !phone || !address) {
      alert('Por favor completa tu Nombre, Celular (WhatsApp) y Dirección exacta de entrega.');
      return;
    }

    savePersistedCustomer({ name, phone, neighborhood, address });

    const subtotal = items.reduce((sum, item) => sum + (item.price * item.qty), 0);
    const shippingFee = (state.selectedZone === 'secondary') ? 3000 : 0;
    const discount = state.appliedCoupon ? state.appliedCoupon.discount : 0;
    const total = Math.max(0, subtotal + shippingFee - discount);
    const payingWith = (state.selectedPayment === 'efectivo') ? (parseInt(dom.payingWithInput?.value, 10) || total) : total;
    const isSubscription = !!(dom.subscribeQuincenalCheckbox && dom.subscribeQuincenalCheckbox.checked);

    const requestBody = {
      action: 'create_order',
      customer_name: name,
      customer_phone: phone,
      zone: state.selectedZone,
      neighborhood: neighborhood || (state.selectedZone === 'primary' ? 'Pie de la Popa' : 'Centro Histórico'),
      address,
      notes,
      items,
      coupon_code: state.appliedCoupon ? state.appliedCoupon.code : '',
      payment_method: state.selectedPayment,
      paying_with: payingWith,
      is_subscription: isSubscription,
      referrer_phone: state.referrerPhone,
      habeas_accepted: !!(dom.habeasDataCheckbox && dom.habeasDataCheckbox.checked)
    };

    const originalBtnText = dom.btnSubmitOrder ? dom.btnSubmitOrder.textContent : '';
    if (dom.btnSubmitOrder) {
      dom.btnSubmitOrder.disabled = true;
      dom.btnSubmitOrder.textContent = 'Validando pedido...';
    }

    try {
      const resp = await fetch('/api/orders.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(requestBody)
      });
      const resData = await resp.json();

      if (!resp.ok || !resData.success) {
        alert(resData.message || 'No pudimos procesar tu pedido. Verifica los datos e intenta nuevamente.');
        return;
      }

      const confirmedOrder = resData.order;
      const waUrl = resData.whatsapp_url;

      if (state.selectedPayment === 'wompi' && resData.wompi_checkout && resData.wompi_checkout.success) {
        openWompiSandboxModal(confirmedOrder, resData.wompi_checkout, waUrl);
        return;
      }

      finalizeOrderSuccess(confirmedOrder, waUrl, true);
    } catch (err) {
      alert('Error de comunicación con el servidor al validar el pedido. Verifica tu conexión e intenta nuevamente.');
    } finally {
      if (dom.btnSubmitOrder) {
        dom.btnSubmitOrder.disabled = false;
        dom.btnSubmitOrder.textContent = originalBtnText;
      }
    }
  }

  function finalizeOrderSuccess(orderPayload, waUrl, openWhatsApp = true) {
    try {
      localStorage.setItem(STORAGE_KEYS.lastOrder, JSON.stringify({
        items: orderPayload.items,
        total: orderPayload.total,
        date: new Date().toLocaleDateString('es-CO')
      }));
    } catch (e) {}

    if (orderPayload.is_subscription) {
      trackGA4Event('sign_up', {
        method: 'canasta_quincenal',
        value: orderPayload.total,
        currency: 'COP'
      }, { useBeacon: true });
    }

    trackGA4Event('purchase', {
      transaction_id: orderPayload.id,
      affiliation: state.store.name || 'Tienda Los Duques',
      value: orderPayload.total,
      shipping: orderPayload.shipping_fee,
      discount: orderPayload.discount,
      coupon: orderPayload.coupon_applied || undefined,
      currency: 'COP',
      payment_type: orderPayload.payment_method,
      shipping_tier: orderPayload.zone,
      is_subscription: orderPayload.is_subscription ? 1 : 0,
      referrer_phone: orderPayload.referrer_phone || undefined,
      items: (orderPayload.items || []).map((i, idx) => {
        const prod = state.products.find(p => p.id === i.id) || i;
        return buildGA4Item(prod, i.qty, idx, 'Checkout');
      })
    }, { useBeacon: true });

    // [SEM] Conversión Google Ads si está configurada
    const gaCfg = window.ECOMMERCEBOYS_GA4_CONFIG || {};
    if (gaCfg.google_ads_id && gaCfg.google_ads_conversion_label && typeof window.gtag === 'function') {
      window.gtag('event', 'conversion', {
        send_to: `${gaCfg.google_ads_id}/${gaCfg.google_ads_conversion_label}`,
        value: Number(orderPayload.total || 0),
        currency: 'COP',
        transaction_id: orderPayload.id
      });
    }

    if (window.fbq) {
      window.fbq('track', 'Purchase', {
        value: orderPayload.total,
        currency: 'COP',
        content_type: 'product',
        order_id: orderPayload.id
      });
    }

    showOrderConfirmation(orderPayload, waUrl);
    if (openWhatsApp && waUrl) {
      window.open(waUrl, '_blank');
    }

    state.cart = {};
    state.appliedCoupon = null;
    savePersistedCart();
    updateCartUI();
    dom.cartModal?.classList.remove('active');
  }

  function openWompiSandboxModal(orderPayload, wompiCheckout, fallbackWaUrl) {
    activeWompiContext = { order: orderPayload, wompi: wompiCheckout, waUrl: fallbackWaUrl };
    if (dom.wompiOrderId) dom.wompiOrderId.textContent = orderPayload.id;
    if (dom.wompiRefCode) dom.wompiRefCode.textContent = wompiCheckout.reference;
    if (dom.wompiAmountLabel) dom.wompiAmountLabel.textContent = `$${formatNumber(wompiCheckout.amount_cop)} COP`;
    if (dom.wompiSignaturePreview) {
      const sig = String(wompiCheckout.signature_integrity || '');
      dom.wompiSignaturePreview.textContent = sig.slice(0, 22) + '...' + sig.slice(-12);
    }
    if (dom.wompiSandboxError) {
      dom.wompiSandboxError.style.display = 'none';
      dom.wompiSandboxError.textContent = '';
    }
    dom.cartModal?.classList.remove('active');
    dom.wompiSandboxModal?.classList.add('active');
  }

  async function simulateWompiPayment(outcome) {
    if (!activeWompiContext) return;
    if (dom.wompiSandboxError) dom.wompiSandboxError.style.display = 'none';
    if (dom.btnWompiApprove) dom.btnWompiApprove.disabled = true;
    if (dom.btnWompiDecline) dom.btnWompiDecline.disabled = true;

    try {
      const resp = await fetch('/api/orders.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          action: 'wompi_simulate',
          reference: activeWompiContext.wompi.reference,
          payment_method_type: activeWompiMethod,
          outcome,
          label: dom.wompiSimulatedAccount ? dom.wompiSimulatedAccount.value.trim() : activeWompiMethod
        })
      });
      const resData = await resp.json();
      if (!resp.ok || !resData.success) {
        if (dom.wompiSandboxError) {
          dom.wompiSandboxError.textContent = resData.message || 'Error al simular transacción Wompi.';
          dom.wompiSandboxError.style.display = 'block';
        }
        return;
      }

      if (!resData.payment_approved) {
        if (dom.wompiSandboxError) {
          dom.wompiSandboxError.textContent = resData.message || 'Pago rechazado en Wompi Sandbox. Puedes reintentar con otro método.';
          dom.wompiSandboxError.style.display = 'block';
        }
        return;
      }

      dom.wompiSandboxModal?.classList.remove('active');
      const finalOrder = resData.order || activeWompiContext.order;
      const finalWaUrl = resData.whatsapp_url || activeWompiContext.waUrl;
      finalizeOrderSuccess(finalOrder, finalWaUrl, false);
      activeWompiContext = null;
    } catch (e) {
      if (dom.wompiSandboxError) {
        dom.wompiSandboxError.textContent = 'Error de conexión al procesar la simulación Wompi.';
        dom.wompiSandboxError.style.display = 'block';
      }
    } finally {
      if (dom.btnWompiApprove) dom.btnWompiApprove.disabled = false;
      if (dom.btnWompiDecline) dom.btnWompiDecline.disabled = false;
    }
  }

  function buildOrderWhatsAppText(order) {
    const lines = [
      `🛒 *NUEVO PEDIDO TIENDA LOS DUQUES* 🛒`,
      `═══════════════════════`,
      `🔖 *Pedido:* \`${order.id}\``,
      `👤 *Cliente:* ${order.customer_name}`,
      `📞 *WhatsApp:* ${order.customer_phone}`,
      `📍 *Dirección:* ${order.address} (${order.neighborhood})`,
      `🛵 *Cobertura:* ${order.zone === 'secondary' ? 'Zona Secundaria ($3.000 COP flete)' : 'Zona Primaria Express (≤ 45 min - Envío GRATIS)'}`
    ];

    if (order.referrer_phone) {
      lines.push(`🤝 *Vecino Embajador:* ${order.referrer_phone} (Acreditar puntos de referido)`);
    }

    if (order.is_subscription) {
      lines.push(`📅 *Suscripción Activa:* Canasta Básica Quincenal (Despacho Días 15 y 30)`);
    }

    if (order.notes) {
      lines.push(`📝 *Notas:* ${order.notes}`);
    }

    lines.push(`═══════════════════════`);
    lines.push(`📦 *PRODUCTOS SOLICITADOS:*`);
    order.items.forEach(it => {
      lines.push(`  • ${it.qty}x ${it.name} — $${formatNumber(it.price * it.qty)} COP`);
    });
    lines.push(`═══════════════════════`);
    lines.push(`Subtotal: $${formatNumber(order.subtotal)} COP`);
    lines.push(`Envío: $${formatNumber(order.shipping_fee)} COP`);
    if (order.discount > 0) {
      lines.push(`🎟️ Descuento (${order.coupon_applied}): -$${formatNumber(order.discount)} COP`);
    }
    lines.push(`━━━━━━━━━━━━━━━━━━━━━━━`);
    lines.push(`💰 *TOTAL A PAGAR: $${formatNumber(order.total)} COP*`);

    if (order.payment_method === 'nequi') {
      lines.push(`💳 *Método:* 📱 Nequi (Al recibir)`);
    } else if (order.payment_method === 'fiado') {
      lines.push(`💳 *Método:* 🤝 Mi Cuenta Vecino (Fiado Digital - Corte quincenal 15/30)`);
    } else {
      lines.push(`💳 *Método:* 💵 Efectivo (Paga con: $${formatNumber(order.payment_details.paying_with)} | Cambio: $${formatNumber(order.payment_details.change_due)})`);
    }

    lines.push(`═══════════════════════`);
    lines.push(`🔒 *Consentimiento Legal:* Aceptado Habeas Data (Ley 1581/2012) y Ley 1480/2011.`);
    lines.push(`¡Hola Tienda Los Duques! Acabo de armar este pedido en el catálogo web. ¿Me confirman recepción y tiempo de entrega? ¡Gracias!`);

    return lines.join('\n');
  }

  function showOrderConfirmation(order, waUrl) {
    if (!dom.confirmationModal) return;
    const orderIdEl = document.getElementById('confirmOrderId');
    const orderDetailsEl = document.getElementById('confirmOrderDetails');
    const waLinkEl = document.getElementById('confirmWaLink');

    if (orderIdEl) orderIdEl.textContent = order.id;
    if (orderDetailsEl) {
      let paymentLabel = `Efectivo (Cambio de $${formatNumber(order.payment_details?.change_due || 0)})`;
      if (order.payment_method === 'nequi') paymentLabel = 'Nequi al recibir';
      if (order.payment_method === 'fiado') paymentLabel = 'Cuenta Vecino (Fiado Digital - Corte quincenal)';
      if (order.payment_method === 'wompi') {
        paymentLabel = (order.payment_status === 'APPROVED')
          ? `Wompi Online (PAGADO · Ref ${escapeHtml(order.payment_details?.wompi_tx_id || '')})`
          : 'Wompi Online (Pendiente)';
      }

      orderDetailsEl.innerHTML = `
        <div>Total <strong>$${formatNumber(order.total)} COP</strong> · ${paymentLabel}</div>
        <div>Entrega en <strong>${order.zone === 'secondary' ? '45 a 60 min' : '≤ 45 min (Zona Primaria)'}</strong> · ${escapeHtml(order.address)} (${escapeHtml(order.neighborhood)})</div>
        ${order.is_subscription ? '<div>Suscripción quincenal: <strong>activada</strong> (días 15 y 30)</div>' : ''}
      `;
    }
    if (waLinkEl) waLinkEl.href = waUrl;
    dom.confirmationModal.classList.add('active');
  }

  // [HU18] Consulta real y persistente de puntos por WhatsApp
  async function queryCustomerPoints() {
    const phone = dom.pointsPhoneInput?.value.trim();
    if (!phone) {
      alert('Por favor ingresa tu número de WhatsApp.');
      return;
    }

    if (dom.btnQueryPoints) {
      dom.btnQueryPoints.disabled = true;
      dom.btnQueryPoints.textContent = 'Consultando...';
    }

    let points = 0;
    let customerName = '';
    try {
      const resp = await fetch(`/api/orders.php?action=points&phone=${encodeURIComponent(phone)}`);
      const resData = await resp.json();
      if (resp.ok && resData.success) {
        points = Number(resData.points || 0);
        customerName = resData.customer_name || '';
      }
    } catch (e) {
      points = 0;
    } finally {
      if (dom.btnQueryPoints) {
        dom.btnQueryPoints.disabled = false;
        dom.btnQueryPoints.textContent = 'Consultar saldo';
      }
    }

    dom.pointsResultBox.style.display = 'block';
    trackGA4Event('view_loyalty_points', { points_balance: points });
    dom.pointsResultBox.innerHTML = `
      <div class="saldobox">
        <div class="lb">Saldo de puntos${customerName ? ` · ${escapeHtml(customerName)}` : ''}</div>
        <div class="val">${points} pts</div>
        <small>Acumulas 1 punto por cada $1.000 COP en compras confirmadas</small>
      </div>
    `;

    const levelsList = document.getElementById('pointsLevelsList');
    if (levelsList) {
      const tiers = [
        { req: 25, desc: '$1.500 COP de descuento en tu próxima orden' },
        { req: 50, desc: '$3.500 COP de descuento en tu próxima orden' },
        { req: 100, desc: '$8.000 COP o Gaseosa 1.5L gratis' }
      ];
      levelsList.innerHTML = tiers.map(t => {
        const unlocked = points >= t.req;
        const missing = Math.max(0, t.req - points);
        return `
          <div class="lv">
            <span class="st ${unlocked ? 'on' : 'off'}">${unlocked ? '✓' : missing}</span>
            <div>
              <b>${t.req} puntos</b>
              <small>${t.desc}${unlocked ? '' : ` — te faltan ${missing} puntos`}</small>
            </div>
          </div>
        `;
      }).join('');
    }
  }

  // =========================================================
  // [HU20] Google Analytics 4 Enhanced Ecommerce & Consent
  // =========================================================

  function getCategoryLabel(catId) {
    if (!catId || catId === 'all') return 'Catálogo Principal';
    const found = state.categories.find(c => c.id === catId);
    return found ? found.name : catId;
  }

  function buildGA4Item(product, quantity = 1, index = null, listName = null) {
    const item = {
      item_id: product.id,
      item_name: product.name,
      affiliation: state.store.name || 'Tienda Los Duques',
      item_brand: product.brand || 'Genérico',
      item_category: product.category || 'general',
      item_variant: product.unit || undefined,
      item_list_id: state.activeCategory || 'all',
      item_list_name: listName || getCategoryLabel(state.activeCategory),
      price: Number(product.price || 0),
      quantity: Number(quantity || 1)
    };
    if (typeof index === 'number') item.index = index;
    if (product.savings_amount) item.discount = Number(product.savings_amount);
    if (state.appliedCoupon?.code) item.coupon = state.appliedCoupon.code;
    return item;
  }

  function getCartSummary() {
    const items = Object.entries(state.cart)
      .map(([id, qty]) => {
        const prod = state.products.find(p => p.id === id);
        return prod ? { ...prod, qty } : null;
      })
      .filter(Boolean);
    const subtotal = items.reduce((sum, item) => sum + (Number(item.price) * item.qty), 0);
    const shippingFee = (state.selectedZone === 'secondary') ? 3000 : 0;
    const discount = state.appliedCoupon ? Number(state.appliedCoupon.discount || 0) : 0;
    const total = Math.max(0, subtotal + shippingFee - discount);
    return { items, subtotal, shippingFee, discount, total };
  }

  function buildCartGA4Items(listName = 'Canasta de Compras') {
    return getCartSummary().items.map((item, idx) => buildGA4Item(item, item.qty, idx, listName));
  }

  function trackViewItemList(listId, listName, productsList) {
    const items = (productsList || []).slice(0, 20).map((p, idx) => buildGA4Item(p, 1, idx, listName));
    trackGA4Event('view_item_list', {
      item_list_id: listId || 'all',
      item_list_name: listName || 'Catálogo Principal',
      items
    });
  }

  function trackSearchEvent(term, method = 'text') {
    const clean = (term || '').trim();
    if (clean.length < 2) return;
    if (method === 'text' && clean === state.lastTrackedSearch) return;
    state.lastTrackedSearch = clean;
    const resultsCount = getFilteredProducts().length;
    trackGA4Event('search', {
      search_term: clean,
      search_method: method,
      results_count: resultsCount
    });
  }

  function trackCartOpenEvents() {
    const summary = getCartSummary();
    if (summary.items.length === 0) return;
    const gaItems = summary.items.map((it, idx) => buildGA4Item(it, it.qty, idx, 'Canasta de Compras'));
    const basePayload = {
      currency: 'COP',
      value: summary.total,
      coupon: state.appliedCoupon?.code || undefined,
      items: gaItems
    };
    trackGA4Event('view_cart', basePayload);
    trackGA4Event('begin_checkout', basePayload);
  }

  function trackShippingInfo(gpsDetected = false, distanceKm = null) {
    const summary = getCartSummary();
    if (summary.items.length === 0) return;
    const payload = {
      currency: 'COP',
      value: summary.total,
      shipping_tier: state.selectedZone,
      gps_detected: gpsDetected ? 1 : 0,
      items: buildCartGA4Items('Checkout Envío')
    };
    if (typeof distanceKm === 'number') payload.distance_km = distanceKm;
    trackGA4Event('add_shipping_info', payload);
  }

  function trackPaymentInfo() {
    const summary = getCartSummary();
    if (summary.items.length === 0) return;
    trackGA4Event('add_payment_info', {
      currency: 'COP',
      value: summary.total,
      payment_type: state.selectedPayment,
      items: buildCartGA4Items('Checkout Pago')
    });
  }

  function getGA4ClientId() {
    try {
      const gaCookie = document.cookie.split('; ').find(r => r.startsWith('_ga='));
      if (gaCookie) {
        const parts = gaCookie.split('=')[1].split('.');
        if (parts.length >= 4) return `${parts[2]}.${parts[3]}`;
      }
      let cid = localStorage.getItem(STORAGE_KEYS.gaClientId);
      if (!cid) {
        cid = `${Math.floor(100000000 + Math.random() * 900000000)}.${Math.floor(Date.now() / 1000)}`;
        localStorage.setItem(STORAGE_KEYS.gaClientId, cid);
      }
      return cid;
    } catch (e) {
      return `web.${Math.floor(Date.now() / 1000)}`;
    }
  }

  function getGA4SessionId() {
    try {
      let sid = sessionStorage.getItem(STORAGE_KEYS.gaSessionId);
      if (!sid) {
        sid = String(Math.floor(Date.now() / 1000));
        sessionStorage.setItem(STORAGE_KEYS.gaSessionId, sid);
      }
      return sid;
    } catch (e) {
      return String(Math.floor(Date.now() / 1000));
    }
  }

  function getSavedConsent() {
    try {
      return localStorage.getItem(STORAGE_KEYS.gaConsent);
    } catch (e) {
      return null;
    }
  }

  function setAnalyticsConsent(status, hideBanner = true) {
    try {
      localStorage.setItem(STORAGE_KEYS.gaConsent, status);
    } catch (e) {}
    if (typeof window.gtag === 'function') {
      window.gtag('consent', 'update', {
        analytics_storage: status === 'granted' ? 'granted' : 'denied',
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied'
      });
    }
    if (hideBanner && dom.ga4ConsentBanner) {
      dom.ga4ConsentBanner.style.display = 'none';
    }
  }

  function initConsentBanner() {
    const cfg = window.ECOMMERCEBOYS_GA4_CONFIG || {};
    const saved = getSavedConsent();
    if (saved === 'granted' || saved === 'denied') {
      setAnalyticsConsent(saved, true);
      return;
    }
    if (cfg.consent_mode_enabled && dom.ga4ConsentBanner) {
      dom.ga4ConsentBanner.style.display = 'flex';
    } else if (dom.ga4ConsentBanner) {
      dom.ga4ConsentBanner.style.display = 'none';
    }
  }

  function trackGA4Event(eventName, params = {}, options = {}) {
    const cfg = window.ECOMMERCEBOYS_GA4_CONFIG || {};
    if (cfg.enabled === false) return;

    const cleanParams = { ...params };
    Object.keys(cleanParams).forEach(k => {
      if (cleanParams[k] === undefined) delete cleanParams[k];
    });
    if (cfg.debug_mode) {
      cleanParams.debug_mode = true;
    }

    if (options.sendToGtag !== false && typeof window.gtag === 'function') {
      window.gtag('event', eventName, cleanParams);
    }

    const endpoint = cfg.endpoint || '/api/analytics.php';
    const body = JSON.stringify({
      action: 'track',
      event_name: eventName,
      client_id: getGA4ClientId(),
      session_id: getGA4SessionId(),
      page_path: window.location.pathname || '/',
      device_type: window.innerWidth <= 768 ? 'mobile' : 'desktop',
      utm: state.utm || {},
      params: cleanParams
    });

    try {
      if (options.useBeacon && typeof navigator.sendBeacon === 'function') {
        const blob = new Blob([body], { type: 'application/json' });
        if (navigator.sendBeacon(endpoint, blob)) return;
      }
      fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body,
        keepalive: true
      }).catch(() => {});
    } catch (e) {}
  }

  // [HU20] Modal de Detalle de Producto (select_item + view_item)
  function openProductDetailModal(productId, index = 0) {
    const product = state.products.find(p => p.id === productId);
    if (!product || !dom.productDetailModal || !dom.productDetailBody) return;

    const listName = getCategoryLabel(state.activeCategory);
    const gaItem = buildGA4Item(product, 1, index, listName);
    const viewPayload = {
      currency: 'COP',
      value: Number(product.price || 0),
      item_list_id: state.activeCategory || 'all',
      item_list_name: listName,
      items: [gaItem]
    };
    trackGA4Event('select_item', viewPayload);
    trackGA4Event('view_item', viewPayload);

    if (window.fbq) {
      window.fbq('track', 'ViewContent', {
        content_name: product.name,
        content_ids: [product.id],
        content_type: 'product',
        value: Number(product.price || 0),
        currency: 'COP'
      });
    }

    if (dom.detailModalCategory) {
      dom.detailModalCategory.textContent = stripUiIcons(getCategoryLabel(product.category));
    }

    const isOut = product.stock <= 0;
    const comboSpecText = (product.is_combo && Array.isArray(product.combo_items))
      ? `<div><strong>Este combo incluye:</strong> ${product.combo_items.map(ci => escapeHtml(ci)).join(' · ')}</div>`
      : '';
    const storageSpecText = product.storage_condition
      ? `<div><strong>Conservación:</strong> ${escapeHtml(product.storage_condition)}</div>`
      : '';
    const savingsTag = (product.is_combo && product.savings_amount)
      ? `<span class="badge-savings" style="display:inline-block;margin-top:10px;">AHORRAS $${formatNumber(product.savings_amount)} COP · -${product.savings_pct}%</span>`
      : '';

    let detailQty = 1;
    dom.productDetailBody.innerHTML = `
      <div class="detail-layout">
        <div class="detail-hero-col">
          <div class="detail-img-wrap">
            <img src="${escapeHtml(product.image)}" alt="${escapeHtml(product.name)}">
          </div>
        </div>
        <div class="detail-body-col">
          <div class="detail-eyebrow">${escapeHtml(stripUiIcons(getCategoryLabel(product.category)))} · ${escapeHtml(product.brand || 'Tienda Los Duques')}</div>
          <h2 class="detail-title">${escapeHtml(product.name)}</h2>
          <div class="detail-brand">${escapeHtml(product.brand || 'Tienda Selección')}${product.sku ? ` · SKU ${escapeHtml(product.sku)}` : ''}</div>
          <div class="detail-pricerow">
            <b>$${formatNumber(product.price)}</b>
            ${product.original_price && product.original_price > product.price ? `<s>$${formatNumber(product.original_price)}</s>` : ''}
          </div>
          ${savingsTag}
          <div class="parity-check" style="padding: 8px 0 0;">Precio igual al mostrador (Loyverse POS)</div>

          <p class="detail-desc">${escapeHtml(product.description || 'Producto fresco disponible para despacho express.')}</p>

          <div class="detail-meta-pills">
            <span class="detail-meta-pill">${escapeHtml(product.unit || 'Unidad')}</span>
            <span class="detail-meta-pill">Stock: ${product.stock} un.</span>
            ${product.sku ? `<span class="detail-meta-pill">SKU ${escapeHtml(product.sku)}</span>` : ''}
            ${product.origin ? `<span class="detail-meta-pill">Origen: ${escapeHtml(product.origin)}</span>` : ''}
          </div>

          ${(comboSpecText || storageSpecText) ? `<div class="detail-spec-box">${comboSpecText}${storageSpecText}</div>` : ''}

          <div class="detail-cta-row">
            <div class="detail-qty-box">
              <button type="button" class="qty-btn" id="detailQtyMinus">−</button>
              <span class="qty-val" id="detailQtyVal">1</span>
              <button type="button" class="qty-btn" id="detailQtyPlus">+</button>
            </div>
            <button type="button" class="btn-detail-add" id="btnDetailAddToCart" ${isOut ? 'disabled' : ''}>
              ${isOut ? 'Producto agotado' : `Añadir a la canasta · $${formatNumber(product.price)}`}
            </button>
          </div>
        </div>
      </div>
    `;

    const qtyEl = document.getElementById('detailQtyVal');
    const detailAddBtn = document.getElementById('btnDetailAddToCart');
    const syncDetailBtn = () => {
      if (detailAddBtn && !isOut) {
        detailAddBtn.textContent = `Añadir a la canasta · $${formatNumber(product.price * detailQty)}`;
      }
    };
    document.getElementById('detailQtyMinus')?.addEventListener('click', () => {
      if (detailQty > 1) {
        detailQty--;
        if (qtyEl) qtyEl.textContent = String(detailQty);
        syncDetailBtn();
      }
    });
    document.getElementById('detailQtyPlus')?.addEventListener('click', () => {
      if (detailQty < product.stock) {
        detailQty++;
        if (qtyEl) qtyEl.textContent = String(detailQty);
        syncDetailBtn();
      }
    });
    detailAddBtn?.addEventListener('click', () => {
      if (addToCart(product.id, detailQty, 'product_detail_modal')) {
        dom.productDetailModal.classList.remove('active');
      }
    });

    dom.productDetailModal.classList.add('active');
  }

  // Enlazar Eventos
  function bindEvents() {
    let searchDebounceTimer = null;

    // Filtro por categoría
    dom.categoryScroll?.addEventListener('click', e => {
      const btn = e.target.closest('.cat-pill');
      if (!btn) return;
      dom.categoryScroll.querySelectorAll('.cat-pill').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      state.activeCategory = btn.dataset.cat;
      renderProducts();
      trackViewItemList(state.activeCategory, getCategoryLabel(state.activeCategory), getFilteredProducts());
    });

    // Búsqueda en tiempo real con evento GA4 search (debounced)
    dom.searchInput?.addEventListener('input', e => {
      state.searchQuery = e.target.value.trim();
      renderProducts();
      clearTimeout(searchDebounceTimer);
      searchDebounceTimer = setTimeout(() => {
        trackSearchEvent(state.searchQuery, 'text');
      }, 700);
    });

    // [Pilar 1] Búsqueda por Voz
    dom.btnVoiceSearch?.addEventListener('click', initVoiceSearch);

    // [Pilar 1] 1-Click Reorder
    dom.btnLoadLastOrder?.addEventListener('click', loadLastOrderIntoCart);

    // [Pilar 1] Autodetección GPS
    dom.btnDetectGps?.addEventListener('click', detectGpsZone);

    // Delegación para botones de añadir al carrito o abrir detalle de producto (view_item)
    dom.productsGrid?.addEventListener('click', e => {
      const addBtn = e.target.closest('.btn-add-cart');
      if (addBtn) {
        if (!addBtn.classList.contains('disabled')) {
          addToCart(addBtn.dataset.id, 1, 'catalog_card');
        }
        return;
      }
      const card = e.target.closest('.product-card');
      if (card && card.dataset.id) {
        const idx = parseInt(card.dataset.index || '0', 10);
        openProductDetailModal(card.dataset.id, idx);
      }
    });

    dom.btnCloseDetailModal?.addEventListener('click', () => {
      dom.productDetailModal?.classList.remove('active');
    });

    // Consent Mode v2 Banner
    dom.btnConsentAccept?.addEventListener('click', () => {
      setAnalyticsConsent('granted', true);
      trackGA4Event('consent_update', { consent_status: 'granted' });
    });
    dom.btnConsentReject?.addEventListener('click', () => {
      setAnalyticsConsent('denied', true);
    });

    // Abrir/cerrar modal de carrito
    dom.btnOpenCart?.addEventListener('click', () => {
      dom.cartModal?.classList.add('active');
      trackCartOpenEvents();
    });
    dom.btnCloseModal?.addEventListener('click', () => {
      dom.cartModal?.classList.remove('active');
    });

    // Controles de cantidad dentro del modal
    dom.cartItemsList?.addEventListener('click', e => {
      const btn = e.target.closest('.qty-btn');
      if (!btn) return;
      const id = btn.dataset.id;
      const action = btn.dataset.action;
      if (action === 'increase') addToCart(id, 1, 'checkout_drawer');
      if (action === 'decrease') removeFromCart(id);
    });

    // [HU11, HU12] Selector de Zonas
    document.querySelectorAll('input[name="shippingZone"]').forEach(radio => {
      radio.addEventListener('change', e => {
        state.selectedZone = e.target.value;
        document.querySelectorAll('.zone-card-label').forEach(l => l.classList.remove('selected'));
        e.target.closest('.zone-card-label')?.classList.add('selected');
        updateCartUI();
        trackShippingInfo(false, null);
      });
    });

    // [HU08, Pilar 3 & Wompi Sandbox] Selector de Método de Pago
    document.querySelectorAll('input[name="paymentMethod"]').forEach(radio => {
      radio.addEventListener('change', e => {
        state.selectedPayment = e.target.value;
        document.querySelectorAll('.payment-card-label').forEach(l => l.classList.remove('selected'));
        e.target.closest('.payment-card-label')?.classList.add('selected');

        const cashDetails = document.getElementById('cashPaymentDetails');
        const nequiDetails = document.getElementById('nequiPaymentDetails');
        const fiadoDetails = document.getElementById('fiadoPaymentDetails');
        const wompiDetails = document.getElementById('wompiPaymentDetails');

        if (cashDetails) cashDetails.style.display = (state.selectedPayment === 'efectivo') ? 'block' : 'none';
        if (nequiDetails) nequiDetails.style.display = (state.selectedPayment === 'nequi') ? 'block' : 'none';
        if (fiadoDetails) fiadoDetails.style.display = (state.selectedPayment === 'fiado') ? 'block' : 'none';
        if (wompiDetails) wompiDetails.style.display = (state.selectedPayment === 'wompi') ? 'block' : 'none';

        updateCartUI();
        trackPaymentInfo();
      });
    });

    // Wompi Sandbox Modal Events
    dom.btnCloseWompiModal?.addEventListener('click', () => {
      dom.wompiSandboxModal?.classList.remove('active');
    });
    dom.wompiMethodTabs?.addEventListener('click', e => {
      const btn = e.target.closest('.wompi-method-btn');
      if (!btn) return;
      dom.wompiMethodTabs.querySelectorAll('.wompi-method-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      activeWompiMethod = btn.dataset.method || 'CARD';
      if (dom.wompiSimulatedLabel && dom.wompiSimulatedAccount) {
        if (activeWompiMethod === 'NEQUI') {
          dom.wompiSimulatedLabel.textContent = 'Celular Nequi de prueba (Sandbox)';
          dom.wompiSimulatedAccount.value = '3001234567';
        } else if (activeWompiMethod === 'PSE') {
          dom.wompiSimulatedLabel.textContent = 'Banco PSE simulado (Sandbox)';
          dom.wompiSimulatedAccount.value = 'Banco que aprueba (Sandbox)';
        } else if (activeWompiMethod === 'BANCOLOMBIA_TRANSFER') {
          dom.wompiSimulatedLabel.textContent = 'Botón Bancolombia Sandbox';
          dom.wompiSimulatedAccount.value = 'Cuenta Ahorros Sandbox';
        } else {
          dom.wompiSimulatedLabel.textContent = 'Número de tarjeta de prueba (Wompi Sandbox)';
          dom.wompiSimulatedAccount.value = '4242 •••• •••• 4242';
        }
      }
    });
    dom.btnWompiApprove?.addEventListener('click', () => simulateWompiPayment('APPROVED'));
    dom.btnWompiDecline?.addEventListener('click', () => simulateWompiPayment('DECLINED'));

    // [HU08] Cambio en efectivo
    dom.payingWithInput?.addEventListener('input', () => {
      updateCartUI();
    });

    // [HU17] Aplicar cupón (validación server-side de uso único y mínimo)
    dom.btnApplyCoupon?.addEventListener('click', async () => {
      const code = dom.couponInput?.value.trim().toUpperCase();
      if (!code) return;

      const summary = getCartSummary();
      const phone = document.getElementById('customerPhone')?.value.trim() || '';

      try {
        const resp = await fetch('/api/orders.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'validate_coupon',
            coupon_code: code,
            subtotal: summary.subtotal,
            customer_phone: phone
          })
        });
        const res = await resp.json();
        if (res.valid) {
          state.appliedCoupon = { code: res.code, discount: Number(res.discount || 5000) };
          dom.couponMessage.textContent = res.message || 'Cupón aplicado: $5.000 COP de descuento.';
          dom.couponMessage.style.color = 'var(--ok)';
          if (dom.couponInput) {
            dom.couponInput.style.background = 'var(--ok-bg)';
            dom.couponInput.style.borderColor = 'var(--ok-line)';
            dom.couponInput.style.color = 'var(--ok)';
            dom.couponInput.style.fontWeight = '600';
          }
          trackGA4Event('select_promotion', {
            promotion_id: res.code,
            promotion_name: 'Primera Compra $5.000',
            creative_slot: 'checkout_coupon',
            coupon: res.code,
            value: Number(res.discount || 5000),
            currency: 'COP'
          });
        } else {
          state.appliedCoupon = null;
          dom.couponMessage.textContent = res.message || 'El código ingresado no es válido.';
          dom.couponMessage.style.color = 'var(--bad)';
        }
      } catch (err) {
        dom.couponMessage.textContent = 'No se pudo validar el cupón en el servidor.';
        dom.couponMessage.style.color = 'var(--bad)';
      }
      updateCartUI();
    });

    // [HU06] Finalizar Pedido WhatsApp
    dom.btnSubmitOrder?.addEventListener('click', submitOrderToWhatsApp);

    // Modal de confirmación cerrar
    dom.btnCloseConfirmation?.addEventListener('click', () => {
      dom.confirmationModal?.classList.remove('active');
    });

    // [HU18] Modal de consulta de puntos
    dom.btnCheckPoints?.addEventListener('click', () => {
      dom.pointsLookupModal?.classList.add('active');
    });
    dom.btnClosePointsModal?.addEventListener('click', () => {
      dom.pointsLookupModal?.classList.remove('active');
    });
    dom.btnQueryPoints?.addEventListener('click', queryCustomerPoints);
  }

  function escapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatNumber(num) {
    return Number(num || 0).toLocaleString('es-CO');
  }

  // Iniciar al cargar el DOM
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
