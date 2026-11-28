# Roles RBAC, Enrutamiento, APIs, Webhooks, PWA y Analítica — Tienda EcommerceBoys

> **Fuentes verificadas:** [`index.php`](../../index.php), [`security.php`](../../wp-content/plugins/ecommerceboys-store/includes/security.php), [`api/analytics.php`](../../api/analytics.php), [`api/loyverse-webhook.php`](../../api/loyverse-webhook.php), [`public/manifest.json`](../../public/manifest.json), [`public/sw.js`](../../public/sw.js), [`class-ga4-analytics.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-ga4-analytics.php), [`class-meta-ads-qr.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-meta-ads-qr.php), [`class-whatsapp-order.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-whatsapp-order.php)

---

## 1. Categorías de Roles y Control de Acceso (RBAC + Autenticación PIN)

El módulo `includes/security.php` implementa autenticación basada en sesión PHP endurecida (`EB_SESSID`, `HttpOnly`, `SameSite=Lax`, `Secure` bajo HTTPS), tokens **CSRF** (`csrf_token` / `X-CSRF-Token`), cabeceras de seguridad (`X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Cache-Control: no-store`) y **limitación de intentos fallidos (Rate Limiting)**: máximo **5 intentos en 300 segundos** por IP.

| Perfil / Usuario | Rol | PIN Base | Variable Env Override | Permisos y Alcance |
| :--- | :--- | :---: | :--- | :--- |
| `dueno` — Alberto Galvis (Dueño) | `admin` | `1234` | `ADMIN_PIN` | Acceso total a las 8 pestañas de `/admin/`, `/admin/nuevo-producto.php`, guardado de config GA4, exportación CSV y reinicio de telemetría. |
| `cajero` — Cajero / Despachador | `caja` | `4321` | `CAJERO_PIN` | Acceso a `/admin/` y evento diagnóstico GA4; bloqueado en `/admin/nuevo-producto.php` (**403 Acceso restringido**), y oculta edición/exportación/reinicio GA4. |
| `courier-1` — Carlos Morales (Moto YBR `XYZ-45E`) | `courier` | `1101` | `COURIER_PIN_COURIER_1` / `COURIER_PIN_1` | Acceso a `/courier/` para ver sus entregas y pedidos sin asignar, marcar *En Camino* y confirmar entrega/cobro. |
| `courier-2` — Andrés Rodríguez (Boxer CT 100 `ABC-12F`) | `courier` | `2202` | `COURIER_PIN_COURIER_2` / `COURIER_PIN_2` | Acceso a `/courier/` con el mismo alcance operativo sobre sus encomiendas y disponibles. |
| `courier-3` — Luisa Pérez (Bici Eléctrica `ECO-03`) | `courier` | `3303` | `COURIER_PIN_COURIER_3` / `COURIER_PIN_3` | Acceso a `/courier/` con el mismo alcance operativo sobre sus encomiendas y disponibles. |
| Cliente Vecino | Público | — | — | Acceso abierto a `/`, `/public/`, `/manifest.json`, `/sw.js` y envío de eventos GA4 `track`/`batch`. |

---

## 2. Sistema de Enrutamiento Principal (`index.php`)

| Ruta URL | Recurso / Destino Interno | Tipo de Respuesta | Autenticación |
| :--- | :--- | :--- | :---: |
| `/` o `/public` | `public/index.php` | HTML5 Catálogo Mobile-First | Pública |
| `/manifest.json` | `public/manifest.json` | `application/manifest+json` (PWA) | Pública |
| `/sw.js` | `public/sw.js` | `application/javascript` (Service Worker) | Pública |
| `/assets/...` | `public/assets/...` | CSS, JS, PNG, JPG, SVG, WEBP, JSON, ICO | Pública |
| `/admin` o `/admin/` | `admin/index.php` | HTML5 Centro de Control (o Login PIN `401`) | Sesión `admin` o `caja` |
| `/admin/nuevo-producto.php` | `admin/nuevo-producto.php` | HTML5 Creador Artículos (o `401` / `403`) | Solo rol `admin` |
| `/courier` o `/courier/` | `courier/index.php` | HTML5 Portal Repartidor (o Login PIN `401`) | Sesión `courier` |
| `/api/analytics.php` | `api/analytics.php` | JSON / CSV (GA4 Telemetría y Config) | Mixta (ver sección 3) |
| `/api/loyverse-webhook.php` | `api/loyverse-webhook.php` | JSON (Webhook POS en tiempo real) | Endpoint externo |

---

## 3. Categorías de Endpoints API y Webhooks

### 3.1 Telemetría y Configuración GA4 (`/api/analytics.php`)

| Método | Acción (`action`) | Rol / Seguridad | Descripción |
| :---: | :--- | :--- | :--- |
| `GET` | `config` | Pública | Retorna configuración pública de GA4 (sin `api_secret`). |
| `GET` | `report` | Sesión `admin` o `caja` | Retorna reporte en vivo de eventos, embudo, búsquedas, UTM y DebugView. |
| `GET` | `export_csv` | Solo `admin` | Descarga archivo `ga4_ecommerceboys_YYYY-MM-DD.csv`. |
| `POST` | `track` | Pública (catálogo) | Registra un evento GA4 en `data/analytics_events.json` y opcionalmente Measurement Protocol. |
| `POST` | `batch` | Pública (catálogo) | Registra un lote de eventos GA4 (`events[]`). |
| `POST` | `save_config` | Solo `admin` + `X-CSRF-Token` | Valida y guarda `measurement_id`, `gtm_id`, `api_secret` y toggles en `store_data.json`. |
| `POST` | `test_event` | `admin` o `caja` + `X-CSRF-Token` | Dispara evento diagnóstico `ga4_diagnostics_test`. |
| `POST` | `reset_telemetry` | Solo `admin` + `X-CSRF-Token` | Reinicia el almacenamiento local de eventos GA4. |

### 3.2 Webhook Loyverse POS (`/api/loyverse-webhook.php`)

* **Eventos soportados:** `inventory.updated`, `receipt.created` (y respuesta *handshake* si no trae `items`).
* **Lógica:** Recibe lista `items[]` con `sku` e `in_stock`, actualiza `stock` y recalcula `stock_status` (`in_stock` / `low_stock` / `out_of_stock`) en `data/store_data.json`.

---

## 4. Arquitectura PWA y Plugin WordPress

### 4.1 Progressive Web App (`public/manifest.json` & `public/sw.js`)
* **Manifiesto:** `short_name: "EcommerceBoys"`, `start_url: "/?source=pwa"`, `display: "standalone"`, `orientation: "portrait"`, `theme_color: "#10b981"`, `background_color: "#f8fafc"`.
* **Service Worker (`ecommerceboys-cache-v1.3`):**
  * **Cache-First + actualización en segundo plano** para recursos estáticos (`css`, `js`, `png`, `jpg`, `jpeg`, `svg`, `webp`, `woff2`).
  * **Network-First con fallback a caché (`/`):** para navegación HTML.

### 4.2 Integración WordPress (`ecommerceboys-store.php`)
* **Shortcode:** `[ecommerceboys_catalog]` renderiza `public/index.php`.
* **Menú en WP-Admin (`admin_menu`):** Registra entrada de menú `EcommerceBoys` (`slug: ecommerceboys-dashboard`, icono `dashicons-store`, posición `56`) con acceso directo al panel `/admin/`.
* **11 Clases OOP incluidas:** `security.php` + `class-loyverse-pos.php`, `class-family-combos.php`, `class-whatsapp-order.php`, `class-payment-cod-nequi.php`, `class-shipping-zones.php`, `class-courier-dispatch.php`, `class-marketing-coupons.php`, `class-meta-ads-qr.php`, `class-order-reconciliation.php`, `class-ga4-analytics.php`, `class-kpi-analytics.php`.

---

## 5. Categorías de Eventos Analíticos, Pauta y Mensajería

### 5.1 Eventos GA4 Enhanced Ecommerce & Consent Mode v2
Definidos en `catalog.js` y `data/analytics_events.json`:
* **Navegación y descubrimiento:** `page_view`, `view_item_list`, `search` (texto o voz `voice_search`), `select_item`, `view_item`.
* **Embudo de carrito y checkout:** `add_to_cart`, `remove_from_cart`, `view_cart`, `begin_checkout`, `add_shipping_info` (con bandera `gps_detected` y `distance_km`), `add_payment_info`, `select_promotion`.
* **Conversión y fidelización:** `purchase`, `sign_up` (`canasta_quincenal`), `view_loyalty_points`, `consent_update`, `generate_lead`.

### 5.2 Meta Pixel & Conversions API (CAPI)
* **Eventos Cliente (`fbq`):** `PageView`, `ViewContent`, `AddToCart`, `Purchase`.
* **Eventos Servidor (`send_meta_capi_event`):** Deduplicación por `event_id` y hash **SHA-256** del teléfono del cliente (`ph`).
* **Pauta Geolocalizada (`1.5 km`):** Campaña `Meta_Ads_Hiperlocal_Barrio_1.5km` con 3 creatividades (`Ad 1 (Incentivo)`, `Ad 2 (Combos)`, `Ad 3 (Cero Riesgo)`) + Volante QR con UTM (`utm_source=volante&utm_medium=offline_qr&utm_campaign=barrio_los_andes&utm_content=cupon_5k`).

### 5.3 Categorías de Mensajes WhatsApp (`class-whatsapp-order.php` & `class-courier-dispatch.php`)

| Categoría de Mensaje | Origen | Destinatario | Contenido Principal |
| :--- | :--- | :--- | :--- |
| **Ticket de Pedido Estructurado** | Catálogo (`catalog.js`) | Tienda (`573001234567`) | ID `#EB`, datos cliente, cobertura, referido/suscripción, ítems, cupón, total, método/cambio y consentimiento Ley 1581/1480. |
| **Hoja de Ruta de Despacho** | Admin Tab 1 (`class-courier-dispatch.php`) | Mensajero Aliado | ID pedido, cliente/teléfono, dirección/barrio, cobro/cambio, notas y checklist `$800`. |
| **5 Plantillas Automáticas (`T1`–`T5`)** | Admin Tab 4 (`get_automated_templates`) | Cliente | `T1_RECIBIDO`, `T2_ASIGNADO`, `T3_EN_CAMINO`, `T4_EN_PUERTA`, `T5_COMPLETADO` (incluye puntos ganados). |
| **Estado de Cuenta Fiado / Campaña RFM** | Admin Tab 7 y Tab 8 | Cliente | Recordatorio de saldo y corte quincenal 15/30 o cupón de reactivación. |
