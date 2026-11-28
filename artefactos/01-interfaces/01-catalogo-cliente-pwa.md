# Interfaz 1: Catálogo Web Mobile-First & PWA (Cliente)

> **Rutas:** `/` y `/public/`  
> **Archivos fuente:** [`public/index.php`](../../public/index.php), [`public/assets/js/catalog.js`](../../public/assets/js/catalog.js), [`public/assets/css/catalog.css`](../../public/assets/css/catalog.css), [`public/manifest.json`](../../public/manifest.json), [`public/sw.js`](../../public/sw.js)  
> **Perfil de usuario:** Cliente / Vecino del barrio (acceso público sin registro).

![Pantalla principal del catálogo web mobile-first](../capturas/01-catalogo-principal.png)

---

## 1. Estructura Visual de la Pantalla Principal (De arriba hacia abajo)

| Orden | Bloque / Componente | Selector / ID | Función y Contenido |
| :---: | :--- | :--- | :--- |
| 1 | **Barra de Anuncio Superior** | `.top-announcement` | Promoción `PROMO VECINO`: *¡\$5.000 COP de regalo en tu 1ª compra con el cupón PRIMERACOMPRA5K!* |
| 2 | **Header Sticky** | `.site-header` | Logo `🛒`, nombre `Tienda EcommerceBoys`, dirección `Calle 64 # 43 - 28, Barrio Los Andes`, píldora animada `≤ 45 min` y menú de enlaces rápidos (`🛵 Repartidor` -> `/courier/`, `⚙️ Admin` -> `/admin/`). |
| 3 | **Buscador Inteligente + Voz** | `#searchInput`, `#btnVoiceSearch` | Filtrado en tiempo real por nombre, descripción o marca + botón micrófono `🎙️` con **Web Speech API (`es-CO`)** y animación `.listening`. |
| 4 | **Banner 1-Click Reorder** *(condicional)* | `#reorderBanner`, `#btnLoadLastOrder` | Se muestra automáticamente si existe `ecommerceboys_last_order_v1` en `localStorage`; permite recargar el último pedido al carrito en 1 toque. |
| 5 | **Menú Carrusel de Categorías** | `#categoryScroll` | Píldora `Todos los productos` + 6 categorías dinámicas (`Combos Familiares ⭐`, `Abarrotes & Despensa`, `Lácteos & Huevos`, `Bebidas & Snacks`, `Aseo & Limpieza`, `Farmacia & Botiquín 💊`). |
| 6 | **Grid Propuesta de Valor** | `.features-grid` | 3 tarjetas informativas: `⚡ Entrega ≤ 45 min`, `💵 Contra Entrega`, `⚖️ Paridad 100%`. |
| 7 | **Banner Puntos WhatsApp** | `#btnCheckPoints` | Informa tasa `1 punto por cada $1.000 COP` y abre el modal `#pointsLookupModal` (`Ver mis Puntos`). |
| 8 | **Grid de Productos y Combos** | `#productsGrid` | Tarjetas de 2 columnas (`1 columna` en `< 380px`) con imagen, badge stock, badge ahorro en combos, lista previa de ítems, precio, sello `✓ Precio mostrador` y botón `+` / contador en carrito. |
| 9 | **Banner de Consentimiento GA4** *(flotante)* | `#ga4ConsentBanner` | Se muestra sobre la barra inferior cuando `consent_mode_enabled` está activo y no hay decisión guardada (`Solo esenciales` / `Aceptar`). |
| 10 | **Barra Flotante Inferior del Carrito** | `#floatingCartBar`, `#btnOpenCart` | Fija abajo: muestra cantidad (`#cartItemsCount`), total (`#cartTotalPrice`) y CTA verde `Ver Canasta 👉`. |

---

## 2. Menús y Sub-controles Interactivos de esta Pantalla

### 2.1 Menú de Cabecera (`.header-actions`)
* `≤ 45 min` (`.coverage-pill`): Indicador visual de promesa de entrega en Zona Primaria.
* `🛵 Repartidor` -> enlaza a `../courier/`.
* `⚙️ Admin` -> enlaza a `../admin/`.

### 2.2 Menú Horizontal de Categorías (`#categoryScroll`)
Al seleccionar cualquier píldora (`.cat-pill`), marca `.active`, filtra `#productsGrid` y dispara el evento GA4 `view_item_list`.

![Vista filtrada en la categoría Farmacia y Botiquín con banner de consentimiento GA4](../capturas/05-catalogo-categoria-farmacia.png)

### 2.3 Estados de las Tarjetas y Búsqueda
* **Tarjeta Estándar:** Muestra categoría, marca, título (máx. 2 líneas), presentación, `Stock: X un.`, precio actual y `✓ Precio mostrador`.
* **Tarjeta Combo (`.is-combo`):** Borde índigo, gradiente suave, `.badge-savings` (`Ahorras $X COP (-Y%)`), `.original-price` tachado y `.combo-items-preview`.
* **Semáforo de Stock:** `Disponible` (verde, `> 3`), `¡Últimas X!` (ámbar, `1–3`), `Agotado` (rojo, `0`, deshabilita `.btn-add-cart`).
* **Estado Sin Resultados:** Al buscar un término inexistente muestra ícono `🔍` y mensaje *"No encontramos productos con ese término"*.

---

## 3. Persistencia Local y Rastreo Integrado

| Clave `localStorage` / `sessionStorage` | Propósito |
| :--- | :--- |
| `ecommerceboys_cart_v1` | Canasta persistente validada contra stock actual. |
| `ecommerceboys_last_order_v1` | Último pedido enviado para alimentar `#reorderBanner`. |
| `ecommerceboys_customer_v1` | Autocompletado de nombre, teléfono, barrio y dirección. |
| `ecommerceboys_ga_cid_v1` / `ecommerceboys_ga_sid_v1` | Client ID y Session ID para GA4. |
| `ecommerceboys_ga4_consent_v1` | Decisión de Consent Mode v2 (`granted` / `denied`). |
| `ecommerceboys_utm_v1` (`sessionStorage`) | Atribución UTM (`utm_source`, `utm_medium`, `utm_campaign`, `utm_content`, `ref`). |
