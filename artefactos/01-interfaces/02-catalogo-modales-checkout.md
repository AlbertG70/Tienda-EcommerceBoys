# Interfaz 2: Modales y Drawers del Catálogo Cliente

> **Archivos fuente:** [`public/index.php`](../../public/index.php), [`public/assets/js/catalog.js`](../../public/assets/js/catalog.js), [`public/assets/css/catalog.css`](../../public/assets/css/catalog.css)  
> **Disparadores:** Barra flotante del carrito, clic sobre tarjetas de producto, botón `Ver mis Puntos` y botón `PEDIR POR WHATSAPP`.

El catálogo público implementa **4 modales / drawers deslizables** (`.modal-overlay` + `.modal-drawer`) sin recarga de página:

---

## 1. Modal de Detalle de Producto / Combo (`#productDetailModal`)

Se abre al hacer clic en cualquier tarjeta del catálogo (`openProductDetailModal()`, excluyendo el botón `+`) y dispara `select_item` + `view_item` en GA4 y `ViewContent` en Meta Pixel.

| Elemento | Selector / ID | Contenido / Comportamiento |
| :--- | :--- | :--- |
| Título de categoría | `#detailModalCategory` | Nombre legible de la categoría del producto. |
| Héroe del producto | `.detail-hero` | Imagen ampliada (`110x110`), marca, nombre, precio regular tachado (si es combo), precio actual y sello `✓ Precio igual al mostrador (Loyverse POS)`. |
| Descripción y píldoras | `.detail-meta-pills` | Presentación (`unit`), stock exacto (`stock`), `SKU` y origen (`origin`). |
| Desglose de Combo / Conservación | `.detail-spec-box` | Lista `✨ Este combo incluye:` (si `is_combo`) y condiciones de conservación (`storage_condition`). |
| Controles de compra | `#detailQtyMinus`, `#detailQtyPlus`, `#btnDetailAddToCart` | Selector numérico `−` / `+` limitado al `stock` y botón `➕ Añadir a la Canasta` (deshabilitado si está agotado). |

![Modal de detalle del Combo Desayuno Familiar](../capturas/02-catalogo-detalle-producto.png)

---

## 2. Drawer Modal de Canasta y Checkout (`#cartModal`)

Se abre desde `#btnOpenCart` (`Ver Canasta 👉`) o tras pulsar `#btnLoadLastOrder` (1-Click Reorder), disparando `view_cart` y `begin_checkout`.

### Sub-secciones y Submenús dentro de `#cartModal`

1. **Lista editable de productos (`#cartItemsList`):** Filas `.cart-item-row` con botones `−` / `+` o pantalla vacía `🛒 Tu canasta de compras está vacía`.
2. **Subsección Cupón (`#couponInput`, `#btnApplyCoupon`):** Valida códigos (`PRIMERACOMPRA5K`, `BIENVENIDA5K`) con mínimo **\$25.000 COP**, muestra mensaje en `#couponMessage` y dispara `select_promotion`.
3. **Submenú Selector de Zona de Despacho (`.zone-selector-grid` + GPS):**
   * `Zona Primaria` (`#zoneCardPrimary`): Envío GRATIS, $\le 45\text{ min}$ (Radio 1.5 km).
   * `Zona Secundaria` (`#zoneCardSecondary`): \$3.000 COP, 45–60 min (Radio 2.5 km).
   * Botón **`📍 Detectar mi zona automáticamente por GPS` (`#btnDetectGps`):** Usa `navigator.geolocation` y fórmula de Haversine contra `10.4197, -75.5356` (Pie de la Popa, Cartagena), actualizando `#gpsStatusBox` y disparando `add_shipping_info`.
4. **Suscripción Canasta Básica Quincenal (`#subscribeQuincenalCheckbox`):** Programa repetición automática los días **15 y 30** de cada mes.
5. **Formulario Datos de Entrega:** Nombre (`#customerName` *), WhatsApp (`#customerPhone` *), Barrio (`#customerNeighborhood`), Dirección (`#customerAddress` *) y Notas (`#customerNotes`).
6. **Submenú Método de Pago al Recibir (`.payment-selector-grid` — 3 sub-paneles):**
   * **💵 Efectivo (`efectivo`):** Despliega `#cashPaymentDetails` (`#payingWithInput` + `#changeDueBox` con cálculo exacto de cambio).
   * **📱 Nequi (`nequi`):** Despliega `#nequiPaymentDetails` con el número oficial (`3001234567`) e instrucciones.
   * **🤝 Fiado (`fiado`):** Despliega `#fiadoPaymentDetails` (*Cuenta Vecino*, corte días 15 y 30).
7. **Resumen de Costos (`.order-totals-box`):** `#subtotalAmount`, `#shippingFeeAmount`, `#discountRow` (`#discountAmount`) y `#totalAmount`.
8. **Consentimiento Legal (`#habeasDataCheckbox`):** Autorización obligatoria de **Ley 1581 de 2012 (Habeas Data)** y **Ley 1480 de 2011 (Estatuto del Consumidor)**.
9. **CTA Principal (`#btnSubmitOrder`):** `📲 PEDIR POR WHATSAPP` (compila mensaje estructurado, guarda `lastOrder`, dispara `purchase` + `sign_up` si aplica, abre `wa.me` y muestra `#confirmationModal`).

![Drawer modal de Canasta de Compras y Checkout con cupón y cálculo de cambio](../capturas/03-catalogo-canasta-checkout.png)

---

## 3. Modal de Confirmación del Pedido (`#confirmationModal`)

Se muestra automáticamente al pulsar `PEDIR POR WHATSAPP` (`showOrderConfirmation()` en `catalog.js`):
* **Encabezado:** `¡Pedido en Marcha! 🚀` + botón `#btnCloseConfirmation`.
* **Cuerpo (`.confirmation-box`):** Ícono `✓`, título `¡Gracias por tu compra vecinal!`, badge `#confirmOrderId` con formato `#EB-YYMMDD-XXX`, resumen `#confirmOrderDetails` (total, dirección, tiempo estimado, método de pago y aviso de suscripción quincenal si fue marcada) y enlace directo fallback **`💬 Abrir Chat de WhatsApp` (`#confirmWaLink`)**.

---

## 4. Modal de Consulta de Puntos WhatsApp (`#pointsLookupModal`)

Se abre al pulsar `Ver mis Puntos` (`#btnCheckPoints`):
* **Entrada:** Input telefónico `#pointsPhoneInput` y botón `Consultar Saldo` (`#btnQueryPoints`).
* **Resultado (`#pointsResultBox`):** Dispara `view_loyalty_points` en GA4, muestra saldo en puntos (`1 pt / $1.000 COP`) y lista de los **3 niveles de beneficios** (25 pts -> \$1.500; 50 pts -> \$3.500; 100 pts -> \$8.000 o Gaseosa 1.5L Gratis), marcando con `✓` los desbloqueados.

![Modal de consulta de saldo de puntos WhatsApp](../capturas/04-catalogo-puntos-whatsapp.png)
