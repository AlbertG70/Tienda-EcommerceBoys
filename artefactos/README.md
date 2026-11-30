# Carpeta de Artefactos — Interfaces, Pantallas, Menús, Submenús y Categorías

> **Proyecto:** Tienda EcommerceBoys (`c:\Users\Vss\Music\Repositories\Tienda-EcommerceBoys`)  
> **Cobertura:** Catálogo Web Mobile-First & PWA, Centro de Control Operativo Admin, Creador de Artículos/Combos, Portal Móvil de Repartidores, Pantallas de Autenticación PIN/RBAC, APIs/Webhooks y Taxonomías de Negocio.

---

## 1. Resumen Cuantitativo del Inventario

| Dimensión | Cantidad | Detalle |
| :--- | :---: | :--- |
| **Interfaces principales** | **5** | Catálogo Público (`/`), Modales Cliente, Centro Operativo (`/admin/`), Creador de Artículos (`/admin/nuevo-producto.php`), Portal Repartidor (`/courier/`) + Plugin WordPress (`[ecommerceboys_catalog]`). |
| **Pantallas de autenticación / seguridad** | **3** | Login Admin (`401`), Login Repartidor (`401`), Pantalla Acceso Restringido (`403` para rol `caja`). |
| **Modales y drawers** | **5** | Detalle Producto (`#productDetailModal`), Canasta & Checkout (`#cartModal`), Confirmación Pedido (`#confirmationModal`), Consulta Puntos (`#pointsLookupModal`), Entrega & Cobro Repartidor (`#deliverModal` en modos Efectivo y Nequi). |
| **Pestañas administrativas** | **8 + 1** | 8 pestañas SPA en `/admin/` (`tab-despacho` a `tab-fiado`) + acceso directo a `nuevo-producto.php` (solo rol `admin`). |
| **Menús y submenús** | **14+** | Cabeceras, carrusel de categorías, submenú zonas/GPS, submenú métodos de pago (3 sub-paneles), selectores de login, selectores de mensajero, plantillas WhatsApp (5 etapas), selector vista GA4 (`En Vivo` vs `Línea Base`), presets de fotos, WordPress `admin_menu`. |
| **Categorías del catálogo** | **6 + `Todos`** | **71 productos** reales (`combos`: 5, `abarrotes`: 28, `lacteos`: 11, `bebidas`: 11, `aseo`: 6, `farmacia`: 10). |
| **Capturas reales de ejecución** | **22** | Generadas en vivo sobre PHP 8.4 (`http://127.0.0.1:8000`) en [`capturas/`](./capturas/). |

---

## 2. Estructura de la Carpeta `artefactos/`

### 📁 `01-interfaces/` — Interfaces, Pantallas, Pestañas y Modales
1. [01-catalogo-cliente-pwa.md](./01-interfaces/01-catalogo-cliente-pwa.md) — Pantalla principal del catálogo móvil/web, barra de promo, búsqueda texto/voz, carrusel de categorías, banner *1-Click Reorder*, tarjetas, barra flotante y consentimiento GA4.
2. [02-catalogo-modales-checkout.md](./01-interfaces/02-catalogo-modales-checkout.md) — Los 4 modales del cliente: Detalle de Producto/Combo, Drawer Canasta & Checkout (cupón, zonas GPS Haversine, suscripción quincenal, 3 métodos de pago, Habeas Data), Confirmación y Consulta de Puntos.
3. [03-admin-centro-operativo.md](./01-interfaces/03-admin-centro-operativo.md) — Login PIN administrativo, cabecera RBAC y las **8 pestañas tácticas** (Despacho SLA, Conciliación Caja, Loyverse POS, Plantillas WhatsApp, KPIs & GA4, Volantes QR/Meta/Expansión 2.0 km, Matriz RFM, Fiado & Suscripciones).
4. [04-admin-nuevo-producto.md](./01-interfaces/04-admin-nuevo-producto.md) — Pantalla `403 Acceso restringido` y formulario completo de alta de artículos/combos con paridad, autogeneración SKU/EAN-13, presets y vista previa móvil en vivo.
5. [05-portal-repartidor.md](./01-interfaces/05-portal-repartidor.md) — Login PIN de repartidores, tarjetas por estado (*En Alistamiento*, *En Camino*, *Entregado*, estado vacío), navegación Maps/WhatsApp y modal de entrega en modos Efectivo y Nequi.

### 📁 `02-menus-navegacion-y-flujos/` — Menús, Submenús, Rutas y Flujos
1. [mapa-menus-submenus-rutas.md](./02-menus-navegacion-y-flujos/mapa-menus-submenus-rutas.md) — Árbol completo Mermaid e inventario tabular de todos los menús, submenús, barras, selectores desplegables y disparadores de modales.
2. [flujos-usuario-y-estados.md](./02-menus-navegacion-y-flujos/flujos-usuario-y-estados.md) — Diagramas de flujo E2E, flujo de autenticación PIN/RBAC, máquina de estados de pedidos y secuencia POS Loyverse / GA4.

### 📁 `03-categorias-y-taxonomias/` — Categorías de Productos y Categorías Similares
1. [categorias-productos-catalogo.md](./03-categorias-y-taxonomias/categorias-productos-catalogo.md) — Las 6 categorías comerciales + `Todos` con sus **71 productos**, precios, stock y semáforos de disponibilidad.
2. [zonas-pagos-fidelizacion-rfm.md](./03-categorias-y-taxonomias/zonas-pagos-fidelizacion-rfm.md) — Zonas GPS/tarifas, métodos de pago/fiado, cupones, niveles de puntos WhatsApp, suscripciones, matriz RFM y criterios de expansión 2.0 km.
3. [roles-apis-webhooks-analitica.md](./03-categorias-y-taxonomias/roles-apis-webhooks-analitica.md) — Roles RBAC, enrutamiento `index.php`, APIs GA4/Loyverse, PWA (`manifest.json`, `sw.js`), Meta Pixel/CAPI y categorías de mensajes WhatsApp.

### 📁 `../docs/` — Documentación Maestra del Proyecto
- **Scrum (`docs/scrum/`):** [PRODUCT_BACKLOG.md](../docs/scrum/PRODUCT_BACKLOG.md) · [SPRINT_BACKLOG.md](../docs/scrum/SPRINT_BACKLOG.md) · [Compilado Daily Scrum - Tienda EcommerceBoys (morado).pdf](../docs/scrum/Compilado%20Daily%20Scrum%20-%20Tienda%20EcommerceBoys%20(morado).pdf)
- **Arquitectura (`docs/arquitectura/`):** [TIENDA_ECOMMERCEBOYS.md](../docs/arquitectura/TIENDA_ECOMMERCEBOYS.md) · [ESTRUCTURA_Y_FUNCIONALIDADES.md](../docs/arquitectura/ESTRUCTURA_Y_FUNCIONALIDADES.md) · [CAMBIOS_IMPLEMENTACION_TIENDA.md](../docs/arquitectura/CAMBIOS_IMPLEMENTACION_TIENDA.md) · [CHANGELOG.md](../docs/arquitectura/CHANGELOG.md)
- **Presentación (`docs/presentacion/`):** [DIAPOSITIVAS_ECOMMERCEBOYS.md](../docs/presentacion/DIAPOSITIVAS_ECOMMERCEBOYS.md) · [Tienda_EcommerceBoys_Presentacion.pptx](../docs/presentacion/Tienda_EcommerceBoys_Presentacion.pptx)

---

## 3. Índice de Capturas Reales (`capturas/`)

| Archivo | Pantalla / Estado Capturado |
| :--- | :--- |
| [01-catalogo-principal.png](./capturas/01-catalogo-principal.png) | Catálogo cliente vista principal |
| [02-catalogo-detalle-producto.png](./capturas/02-catalogo-detalle-producto.png) | Modal de detalle de Combo Familiar |
| [03-catalogo-canasta-checkout.png](./capturas/03-catalogo-canasta-checkout.png) | Drawer de Canasta & Checkout con cupón y cambio |
| [04-catalogo-puntos-whatsapp.png](./capturas/04-catalogo-puntos-whatsapp.png) | Modal de consulta de puntos WhatsApp |
| [05-catalogo-categoria-farmacia.png](./capturas/05-catalogo-categoria-farmacia.png) | Filtro categoría Farmacia & Botiquín + banner GA4 |
| [05b-admin-login-pin.png](./capturas/05b-admin-login-pin.png) | Pantalla Login PIN Administrativo |
| [06-admin-tab1-despacho-sla.png](./capturas/06-admin-tab1-despacho-sla.png) | Admin Tab 1: Pedidos & Despacho SLA 45m |
| [07-admin-tab2-conciliacion.png](./capturas/07-admin-tab2-conciliacion.png) | Admin Tab 2: Conciliación Diaria de Caja |
| [08-admin-tab3-loyverse-paridad.png](./capturas/08-admin-tab3-loyverse-paridad.png) | Admin Tab 3: POS Loyverse & Paridad |
| [09-admin-tab4-plantillas-whatsapp.png](./capturas/09-admin-tab4-plantillas-whatsapp.png) | Admin Tab 4: Plantillas WhatsApp Business |
| [10-admin-tab5-kpis-ga4.png](./capturas/10-admin-tab5-kpis-ga4.png) | Admin Tab 5: KPIs Mensuales & Consola GA4 |
| [11-admin-tab6-expansion-qr-meta.png](./capturas/11-admin-tab6-expansion-qr-meta.png) | Admin Tab 6: Volantes QR, Meta Ads & Expansión 2.0 km |
| [12-admin-tab7-matriz-rfm.png](./capturas/12-admin-tab7-matriz-rfm.png) | Admin Tab 7: Matriz RFM & Retención |
| [13-admin-tab8-fiado-suscripciones.png](./capturas/13-admin-tab8-fiado-suscripciones.png) | Admin Tab 8: Fiado Digital & Suscripciones |
| [14-admin-nuevo-producto.png](./capturas/14-admin-nuevo-producto.png) | Creador de Artículos + Vista Previa Móvil |
| [14b-admin-nuevo-producto-combo.png](./capturas/14b-admin-nuevo-producto-combo.png) | Creador de Artículos: Sección Combo Familiar |
| [14c-admin-forbidden-403.png](./capturas/14c-admin-forbidden-403.png) | Pantalla HTTP 403 Acceso Restringido (rol `caja`) |
| [14d-courier-login-pin.png](./capturas/14d-courier-login-pin.png) | Pantalla Login PIN de Repartidores |
| [15-courier-portal-principal.png](./capturas/15-courier-portal-principal.png) | Portal Repartidor: Pedido en camino (Efectivo) |
| [16-courier-modal-entrega.png](./capturas/16-courier-modal-entrega.png) | Modal confirmación de entrega (Efectivo) |
| [17-courier-andres-estados.png](./capturas/17-courier-andres-estados.png) | Portal Repartidor: En Alistamiento (Nequi) + Entregado |
| [18-courier-modal-nequi.png](./capturas/18-courier-modal-nequi.png) | Modal confirmación de entrega con comprobante Nequi |
