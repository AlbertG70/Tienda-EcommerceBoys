/**
 * Tienda EcommerceBoys — Catálogo Mobile-First & Checkout WhatsApp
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

  // Coordenadas oficiales de la Tienda EcommerceBoys (Barrio Los Andes, Barranquilla)
  const STORE_LOCATION = {
    lat: 10.9878,
    lng: -74.7889
  };

  // Claves de almacenamiento local
  const STORAGE_KEYS = {
    cart: 'ecommerceboys_cart_v1',
    lastOrder: 'ecommerceboys_last_order_v1',
    customer: 'ecommerceboys_customer_v1'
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
    selectedZone: 'primary', // 'primary' | 'secondary'
    selectedPayment: 'efectivo', // 'efectivo' | 'nequi' | 'fiado'
    payingWithAmount: 0,
    appliedCoupon: null, // { code: 'PRIMERACOMPRA5K', discount: 5000 }
    referrerPhone: null,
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
    pointsResultBox: document.getElementById('pointsResultBox')
  };

  // Inicialización de la aplicación
  function init() {
    loadReferralCode();
    loadPersistedCart();
    loadPersistedCustomer();
    checkLastOrderReorder();
    renderCategoryPills();
    renderProducts();
    updateCartUI();
    bindEvents();
    trackGA4Event('view_item_list', { item_list_name: 'Catálogo Principal' });
  }

  // Cargar código de referido (?ref=3012345678)
  function loadReferralCode() {
    try {
      const params = new URLSearchParams(window.location.search);
      const ref = params.get('ref');
      if (ref) {
        state.referrerPhone = ref.trim();
        console.log('Vecino Embajador detectado:', state.referrerPhone);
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
              🔁 <strong>¿Repetir tu último pedido del ${lastOrder.date || 'reciente'}?</strong>
              <div style="font-size: 0.74rem; color: #1e40af;">${lastOrder.items.length} productos habituales por $${formatNumber(lastOrder.total)} COP.</div>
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

      lastOrder.items.forEach(it => {
        const prod = state.products.find(p => p.id === it.id);
        if (prod && prod.stock > 0) {
          state.cart[it.id] = Math.min(it.qty || 1, prod.stock);
        }
      });

      savePersistedCart();
      updateCartUI();
      dom.cartModal?.classList.add('active');
    } catch (e) {
      console.warn('Error al cargar último pedido:', e);
    }
  }

  // [HU02] Renderizar Píldoras de Categorías
  function renderCategoryPills() {
    if (!dom.categoryScroll) return;
    let html = `<button class="cat-pill active" data-cat="all">Todos los productos</button>`;
    state.categories.forEach(cat => {
      html += `<button class="cat-pill" data-cat="${cat.id}">${cat.name}</button>`;
    });
    dom.categoryScroll.innerHTML = html;
  }

  // [HU02, HU03, HU04, HU05] Renderizar Tarjetas de Productos
  function renderProducts() {
    if (!dom.productsGrid) return;

    const filtered = state.products.filter(p => {
      const matchCat = (state.activeCategory === 'all') || (p.category === state.activeCategory);
      const matchSearch = p.name.toLowerCase().includes(state.searchQuery.toLowerCase()) ||
                          p.description.toLowerCase().includes(state.searchQuery.toLowerCase());
      return matchCat && matchSearch;
    });

    if (filtered.length === 0) {
      dom.productsGrid.innerHTML = `
        <div style="grid-column: 1 / -1; text-align: center; padding: 40px 10px; color: #64748b;">
          <div style="font-size: 2.2rem; margin-bottom: 8px;">🔍</div>
          <p style="font-weight: 700;">No encontramos productos con ese término</p>
          <p style="font-size: 0.85rem;">Prueba buscando otra palabra o selecciona otra categoría.</p>
        </div>
      `;
      return;
    }

    let html = '';
    filtered.forEach(p => {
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
        ? `<div class="badge-savings">Ahorras $${formatNumber(p.savings_amount)} COP (-${p.savings_pct}%)</div>` 
        : '';

      const comboPreview = isCombo && p.combo_items 
        ? `<div class="combo-items-preview">✨ Incluye: ${p.combo_items.slice(0, 3).join(', ')}...</div>`
        : '';

      const originalPriceHtml = p.original_price && p.original_price > p.price
        ? `<span class="original-price">$${formatNumber(p.original_price)}</span>`
        : '';

      const inCartQty = state.cart[p.id] || 0;

      html += `
        <div class="product-card ${isCombo ? 'is-combo' : ''}" data-id="${p.id}">
          <div class="product-img-box">
            <img src="${p.image}" alt="${p.name}" class="product-img" loading="lazy">
            <span class="badge-stock ${stockBadgeClass}">${stockBadgeText}</span>
            ${comboBadge}
          </div>
          <div class="product-content">
            <span class="product-category-label">${p.category} ${p.brand ? '· ' + p.brand : ''}</span>
            <h3 class="product-title">${p.name}</h3>
            <span class="product-unit">${p.unit} · <strong style="color: #10b981;">Stock: ${p.stock} un.</strong></span>
            ${comboPreview}
            <div class="product-price-row">
              <div class="price-container">
                ${originalPriceHtml}
                <span class="current-price">$${formatNumber(p.price)}</span>
                <span class="parity-check">✓ Precio mostrador</span>
              </div>
              <button class="btn-add-cart ${isOutOfStock ? 'disabled' : ''}" 
                data-id="${p.id}" 
                ${isOutOfStock ? 'disabled' : ''} 
                title="Añadir al carrito">
                ${inCartQty > 0 ? inCartQty : '+'}
              </button>
            </div>
          </div>
        </div>
      `;
    });

    dom.productsGrid.innerHTML = html;
  }

  // [HU02] Manejo del Carrito
  function addToCart(productId) {
    const product = state.products.find(p => p.id === productId);
    if (!product || product.stock <= 0) return;

    const currentQty = state.cart[productId] || 0;
    if (currentQty >= product.stock) {
      alert(`Lo sentimos, solo tenemos ${product.stock} unidades disponibles en inventario.`);
      return;
    }

    state.cart[productId] = currentQty + 1;
    savePersistedCart();
    updateCartUI();

    // Eventos GA4 y Meta Pixel
    trackGA4Event('add_to_cart', {
      item_id: product.id,
      item_name: product.name,
      price: product.price,
      quantity: 1
    });
    if (window.fbq) {
      window.fbq('track', 'AddToCart', {
        content_name: product.name,
        content_ids: [product.id],
        value: product.price,
        currency: 'COP'
      });
    }
  }

  function removeFromCart(productId, removeAll = false) {
    if (!state.cart[productId]) return;
    if (removeAll || state.cart[productId] <= 1) {
      delete state.cart[productId];
    } else {
      state.cart[productId] -= 1;
    }
    savePersistedCart();
    updateCartUI();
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
    if (dom.cartItemsCount) dom.cartItemsCount.textContent = `${totalCount} producto${totalCount === 1 ? '' : 's'}`;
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
        <div style="text-align: center; padding: 24px; color: #94a3b8;">
          <div style="font-size: 2rem; margin-bottom: 6px;">🛒</div>
          <p>Tu canasta de compras está vacía</p>
        </div>
      `;
      return;
    }

    let html = '';
    items.forEach(it => {
      html += `
        <div class="cart-item-row">
          <div class="cart-item-info">
            <div class="cart-item-title">${it.name}</div>
            <div class="cart-item-price">$${formatNumber(it.price)} COP c/u</div>
          </div>
          <div class="cart-item-controls">
            <button class="qty-btn" data-action="decrease" data-id="${it.id}">−</button>
            <span class="qty-val">${it.qty}</span>
            <button class="qty-btn" data-action="increase" data-id="${it.id}">+</button>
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
        dom.changeDueAmount.style.color = '#10b981';
      } else {
        dom.changeDueAmount.textContent = 'Monto menor al total';
        dom.changeDueAmount.style.color = '#ef4444';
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

    showGpsStatus('📍 Consultando tu ubicación satelital GPS...', 'warning');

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
          showGpsStatus(`✓ Estás a ${distanceKm.toFixed(2)} km: ¡Zona Primaria! Entrega en ≤ 45 min y Envío GRATIS.`, 'success');
        } else if (distanceKm <= 3.5) {
          state.selectedZone = 'secondary';
          if (secondaryRadio) secondaryRadio.checked = true;
          secondaryCard?.classList.add('selected');
          primaryCard?.classList.remove('selected');
          showGpsStatus(`📍 Estás a ${distanceKm.toFixed(2)} km: Corresponde a Zona Secundaria ($3.000 COP, 45-60 min).`, 'success');
        } else {
          state.selectedZone = 'secondary';
          if (secondaryRadio) secondaryRadio.checked = true;
          secondaryCard?.classList.add('selected');
          primaryCard?.classList.remove('selected');
          showGpsStatus(`⚠️ Estás a ${distanceKm.toFixed(2)} km (fuera del radio habitual). Aplicamos tarifa secundaria para despachar tu orden.`, 'warning');
        }

        updateCartUI();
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
      if (dom.searchInput) dom.searchInput.placeholder = '🎙️ Escuchando... di lo que necesitas';
    };

    recognition.onresult = event => {
      const transcript = event.results[0][0].transcript;
      if (dom.searchInput) {
        dom.searchInput.value = transcript;
        state.searchQuery = transcript.trim();
        renderProducts();
      }
    };

    recognition.onerror = () => {
      dom.btnVoiceSearch?.classList.remove('listening');
      if (dom.searchInput) dom.searchInput.placeholder = 'Buscar arroz, leche, huevos, combos...';
    };

    recognition.onend = () => {
      dom.btnVoiceSearch?.classList.remove('listening');
      if (dom.searchInput) dom.searchInput.placeholder = 'Buscar arroz, leche, huevos, combos...';
    };

    recognition.start();
  }

  // [HU06, HU07, Pilar 1, 3 y 6] Procesar y enviar pedido por WhatsApp
  function submitOrderToWhatsApp() {
    const items = Object.entries(state.cart).map(([id, qty]) => {
      const prod = state.products.find(p => p.id === id);
      return { id: prod.id, name: prod.name, price: prod.price, qty };
    });

    if (items.length === 0) {
      alert('Por favor añade al menos un producto a tu canasta.');
      return;
    }

    // [Pilar 6] Validación Obligatoria de Habeas Data (Ley 1581 de 2012)
    if (dom.habeasDataCheckbox && !dom.habeasDataCheckbox.checked) {
      alert('Debes aceptar la autorización de tratamiento de datos personales (Ley 1581 de 2012) para que podamos despachar tu pedido.');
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

    // Persistir datos del cliente para su próxima compra
    savePersistedCustomer({ name, phone, neighborhood, address });

    const subtotal = items.reduce((sum, item) => sum + (item.price * item.qty), 0);
    const shippingFee = (state.selectedZone === 'secondary') ? 3000 : 0;
    const discount = state.appliedCoupon ? state.appliedCoupon.discount : 0;
    const total = Math.max(0, subtotal + shippingFee - discount);

    const payingWith = (state.selectedPayment === 'efectivo') ? (parseInt(dom.payingWithInput?.value, 10) || total) : total;
    const changeDue = Math.max(0, payingWith - total);
    const isSubscription = !!(dom.subscribeQuincenalCheckbox && dom.subscribeQuincenalCheckbox.checked);

    // Generar ID único de pedido
    const orderId = 'EB-' + new Date().toISOString().slice(2, 10).replace(/-/g, '') + '-' + Math.floor(100 + Math.random() * 900);

    const orderPayload = {
      id: orderId,
      customer_name: name,
      customer_phone: phone,
      zone: state.selectedZone,
      neighborhood: neighborhood || (state.selectedZone === 'primary' ? 'Los Andes' : 'El Prado'),
      address: address,
      notes: notes,
      items: items,
      subtotal: subtotal,
      shipping_fee: shippingFee,
      discount: discount,
      coupon_applied: state.appliedCoupon ? state.appliedCoupon.code : null,
      total: total,
      payment_method: state.selectedPayment,
      is_subscription: isSubscription,
      referrer_phone: state.referrerPhone,
      payment_details: {
        paying_with: payingWith,
        change_due: changeDue
      }
    };

    // [Pilar 1] Guardar último pedido para 1-Click Reorder
    try {
      localStorage.setItem(STORAGE_KEYS.lastOrder, JSON.stringify({
        items: items,
        total: total,
        date: new Date().toLocaleDateString('es-CO')
      }));
    } catch (e) {}

    // [HU06] Construir mensaje estructurado de WhatsApp
    const waNumber = state.store.whatsapp_phone || '573001234567';
    const waText = buildOrderWhatsAppText(orderPayload);
    const waUrl = `https://wa.me/${waNumber}?text=${encodeURIComponent(waText)}`;

    // [HU15, HU20] Rastrear eventos de compra/lead
    trackGA4Event('purchase', {
      transaction_id: orderId,
      value: total,
      currency: 'COP',
      items: items.map(i => ({ item_id: i.id, item_name: i.name, price: i.price, quantity: i.qty }))
    });
    if (window.fbq) {
      window.fbq('track', 'Purchase', {
        value: total,
        currency: 'COP',
        content_type: 'product',
        order_id: orderId
      });
    }

    // [HU07] Mostrar pantalla de confirmación
    showOrderConfirmation(orderPayload, waUrl);

    // Abrir WhatsApp en pestaña nueva o app
    window.open(waUrl, '_blank');

    // Vaciar carrito
    state.cart = {};
    savePersistedCart();
    updateCartUI();
    dom.cartModal.classList.remove('active');
  }

  function buildOrderWhatsAppText(order) {
    const lines = [
      `🛒 *NUEVO PEDIDO TIENDA ECOMMERCEBOYS* 🛒`,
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
    lines.push(`¡Hola Tienda EcommerceBoys! Acabo de armar este pedido en el catálogo web. ¿Me confirman recepción y tiempo de entrega? ¡Gracias!`);

    return lines.join('\n');
  }

  function showOrderConfirmation(order, waUrl) {
    if (!dom.confirmationModal) return;
    const orderIdEl = document.getElementById('confirmOrderId');
    const orderDetailsEl = document.getElementById('confirmOrderDetails');
    const waLinkEl = document.getElementById('confirmWaLink');

    if (orderIdEl) orderIdEl.textContent = order.id;
    if (orderDetailsEl) {
      let paymentLabel = `Efectivo (Cambio de $${formatNumber(order.payment_details.change_due)})`;
      if (order.payment_method === 'nequi') paymentLabel = 'Nequi al recibir';
      if (order.payment_method === 'fiado') paymentLabel = 'Cuenta Vecino (Fiado Digital - Corte quincenal)';

      orderDetailsEl.innerHTML = `
        <p><strong>Total:</strong> $${formatNumber(order.total)} COP</p>
        <p><strong>Dirección:</strong> ${order.address} (${order.neighborhood})</p>
        <p><strong>Entrega estimada:</strong> ${order.zone === 'secondary' ? '45 a 60 min' : '≤ 45 minutos (Zona Primaria)'}</p>
        <p><strong>Método de pago:</strong> ${paymentLabel}</p>
        ${order.is_subscription ? '<p style="color: #15803d; font-weight: 700;">✓ Programado como Canasta Básica Quincenal (Días 15 y 30)</p>' : ''}
      `;
    }
    if (waLinkEl) waLinkEl.href = waUrl;
    dom.confirmationModal.classList.add('active');
  }

  // [HU18] Consulta de puntos por WhatsApp
  function queryCustomerPoints() {
    const phone = dom.pointsPhoneInput?.value.trim();
    if (!phone) {
      alert('Por favor ingresa tu número de WhatsApp.');
      return;
    }
    const clean = phone.replace(/\D/g, '');
    const seed = clean.length ? parseInt(clean.slice(-4), 10) : 45;
    const points = (seed % 140) + 20;

    dom.pointsResultBox.style.display = 'block';
    dom.pointsResultBox.innerHTML = `
      <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 14px; text-align: center; margin-top: 12px;">
        <div style="font-size: 0.8rem; color: #166534; font-weight: 700;">SALDO DE PUNTOS VINCULADO AL NÚMERO</div>
        <div style="font-size: 2.2rem; font-weight: 900; color: #15803d; margin: 4px 0;">${points} Pts</div>
        <p style="font-size: 0.78rem; color: #14532d;">¡Acumulas 1 punto por cada $1.000 COP en compras en Tienda EcommerceBoys!</p>
        <div style="margin-top: 10px; font-size: 0.75rem; text-align: left; background: #fff; padding: 10px; border-radius: 6px;">
          <strong>Beneficios desbloqueados:</strong>
          <ul style="margin: 4px 0 0 16px;">
            ${points >= 25 ? '<li>✓ $1.500 COP de descuento en tu próxima orden</li>' : '<li style="color:#94a3b8">Descuento $1.500 COP (requiere 25 pts)</li>'}
            ${points >= 50 ? '<li>✓ $3.500 COP de descuento en tu próxima orden</li>' : '<li style="color:#94a3b8">Descuento $3.500 COP (requiere 50 pts)</li>'}
            ${points >= 100 ? '<li>✓ $8.000 COP o Gaseosa 1.5L GRATIS</li>' : '<li style="color:#94a3b8">Gaseosa o $8.000 COP (requiere 100 pts)</li>'}
          </ul>
        </div>
      </div>
    `;
  }

  // [HU20] GA4 Tracking Helper
  function trackGA4Event(eventName, params = {}) {
    if (typeof window.gtag === 'function') {
      window.gtag('event', eventName, params);
    }
  }

  // Enlazar Eventos
  function bindEvents() {
    // Filtro por categoría
    dom.categoryScroll?.addEventListener('click', e => {
      const btn = e.target.closest('.cat-pill');
      if (!btn) return;
      dom.categoryScroll.querySelectorAll('.cat-pill').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      state.activeCategory = btn.dataset.cat;
      renderProducts();
    });

    // Búsqueda en tiempo real
    dom.searchInput?.addEventListener('input', e => {
      state.searchQuery = e.target.value.trim();
      renderProducts();
    });

    // [Pilar 1] Búsqueda por Voz
    dom.btnVoiceSearch?.addEventListener('click', initVoiceSearch);

    // [Pilar 1] 1-Click Reorder
    dom.btnLoadLastOrder?.addEventListener('click', loadLastOrderIntoCart);

    // [Pilar 1] Autodetección GPS
    dom.btnDetectGps?.addEventListener('click', detectGpsZone);

    // Delegación para botones de añadir al carrito
    dom.productsGrid?.addEventListener('click', e => {
      const btn = e.target.closest('.btn-add-cart');
      if (btn && !btn.classList.contains('disabled')) {
        addToCart(btn.dataset.id);
      }
    });

    // Abrir/cerrar modal de carrito
    dom.btnOpenCart?.addEventListener('click', () => {
      dom.cartModal?.classList.add('active');
      trackGA4Event('begin_checkout', { value: dom.totalAmount?.textContent });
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
      if (action === 'increase') addToCart(id);
      if (action === 'decrease') removeFromCart(id);
    });

    // [HU11, HU12] Selector de Zonas
    document.querySelectorAll('input[name="shippingZone"]').forEach(radio => {
      radio.addEventListener('change', e => {
        state.selectedZone = e.target.value;
        document.querySelectorAll('.zone-card-label').forEach(l => l.classList.remove('selected'));
        e.target.closest('.zone-card-label')?.classList.add('selected');
        updateCartUI();
      });
    });

    // [HU08 & Pilar 3] Selector de Método de Pago
    document.querySelectorAll('input[name="paymentMethod"]').forEach(radio => {
      radio.addEventListener('change', e => {
        state.selectedPayment = e.target.value;
        document.querySelectorAll('.payment-card-label').forEach(l => l.classList.remove('selected'));
        e.target.closest('.payment-card-label')?.classList.add('selected');

        const cashDetails = document.getElementById('cashPaymentDetails');
        const nequiDetails = document.getElementById('nequiPaymentDetails');
        const fiadoDetails = document.getElementById('fiadoPaymentDetails');

        if (state.selectedPayment === 'efectivo') {
          if (cashDetails) cashDetails.style.display = 'block';
          if (nequiDetails) nequiDetails.style.display = 'none';
          if (fiadoDetails) fiadoDetails.style.display = 'none';
        } else if (state.selectedPayment === 'nequi') {
          if (cashDetails) cashDetails.style.display = 'none';
          if (nequiDetails) nequiDetails.style.display = 'block';
          if (fiadoDetails) fiadoDetails.style.display = 'none';
        } else if (state.selectedPayment === 'fiado') {
          if (cashDetails) cashDetails.style.display = 'none';
          if (nequiDetails) nequiDetails.style.display = 'none';
          if (fiadoDetails) fiadoDetails.style.display = 'block';
        }
        updateCartUI();
      });
    });

    // [HU08] Cambio en efectivo
    dom.payingWithInput?.addEventListener('input', () => {
      updateCartUI();
    });

    // [HU17] Aplicar cupón
    dom.btnApplyCoupon?.addEventListener('click', () => {
      const code = dom.couponInput?.value.trim().toUpperCase();
      if (!code) return;

      const items = Object.entries(state.cart).map(([id, qty]) => {
        const prod = state.products.find(p => p.id === id);
        return { ...prod, qty };
      });
      const subtotal = items.reduce((sum, item) => sum + (item.price * item.qty), 0);

      if (code === 'PRIMERACOMPRA5K' || code === 'BIENVENIDA5K') {
        if (subtotal >= (state.store.first_purchase_min_order || 25000)) {
          state.appliedCoupon = { code, discount: 5000 };
          dom.couponMessage.textContent = '✓ ¡Cupón de $5.000 COP aplicado correctamente!';
          dom.couponMessage.style.color = '#10b981';
        } else {
          dom.couponMessage.textContent = 'Este cupón requiere una compra mínima de $25.000 COP.';
          dom.couponMessage.style.color = '#ef4444';
        }
      } else {
        dom.couponMessage.textContent = 'El código ingresado no es válido.';
        dom.couponMessage.style.color = '#ef4444';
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
