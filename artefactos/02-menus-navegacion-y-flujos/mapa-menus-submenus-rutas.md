# Mapa Completo de Menús, Submenús, Pestañas y Rutas — Tienda EcommerceBoys

> **Fuentes verificadas:** [`index.php`](../../index.php), [`public/index.php`](../../public/index.php), [`admin/index.php`](../../admin/index.php), [`admin/nuevo-producto.php`](../../admin/nuevo-producto.php), [`courier/index.php`](../../courier/index.php), [`security.php`](../../wp-content/plugins/ecommerceboys-store/includes/security.php)

---

## 1. Árbol Jerárquico Completo de Navegación

```mermaid
flowchart TD
    Root["🌐 Enrutador Raíz (index.php)"]
    Root --> Pub["🛒 Catálogo Cliente (/ o /public/)"]
    Root --> AdmAuth["🔐 Login Admin (/admin/)"]
    Root --> AdmNewAuth["🔐 Login Admin (/admin/nuevo-producto.php)"]
    Root --> CourAuth["🔐 Login Courier (/courier/)"]
    Root --> APIs["⚙️ APIs & PWA (/api/*, /manifest.json, /sw.js)"]

    Pub --> PubHdr["Menú Cabecera: Repartidor | Admin"]
    Pub --> PubCat["Carrusel Categorías: Todos + 6 Categorías"]
    Pub --> PubMod["Modales: Detalle | Canasta/Checkout | Confirmación | Puntos"]
    PubMod --> SubZone["Submenú Zona: Primaria | Secundaria | GPS"]
    PubMod --> SubPay["Submenú Pago: Efectivo | Nequi | Fiado"]

    AdmAuth -->|"PIN válido (admin/caja)"| AdmDash["🏪 Centro de Control (/admin/)"]
    AdmNewAuth -->|"Rol admin"| AdmNew["➕ Creador de Artículos"]
    AdmNewAuth -->|"Rol caja (403)"| Adm403["⛔ Acceso Restringido"]

    AdmDash --> AdmHdr["Menú Cabecera: Portal Repartidor | Añadir Artículo | Catálogo | Salir"]
    AdmDash --> AdmTabs["Barra de 8 Pestañas + Enlace Añadir Artículo"]
    AdmTabs --> T1["Tab 1: Pedidos & Despacho"]
    AdmTabs --> T2["Tab 2: Conciliación Caja"]
    AdmTabs --> T3["Tab 3: POS Loyverse & Paridad"]
    AdmTabs --> T4["Tab 4: Plantillas WhatsApp (Submenú Etapa + Pedido)"]
    AdmTabs --> T5["Tab 5: KPIs & GA4 (Sub-vista En Vivo vs Línea Base)"]
    AdmTabs --> T6["Tab 6: QR, Meta Ads & Simulador 2.0 km"]
    AdmTabs --> T7["Tab 7: Matriz RFM"]
    AdmTabs --> T8["Tab 8: Fiado Digital & Suscripciones"]

    CourAuth -->|"PIN válido"| CourPortal["🛵 Portal Repartidor (/courier/)"]
    CourPortal --> CourAct["Acciones: Maps/Waze | WhatsApp | Iniciar Carrera | Modal Entrega | Cerrar Turno"]
```

---

## 2. Inventario Maestro de Todos los Menús y Submenús

### 2.1 Menús del Catálogo Cliente (`/`)

| Menú / Selector | Ubicación | Elementos / Opciones | Tipo de Acción |
| :--- | :--- | :--- | :--- |
| **Menú de Cabecera (`.header-actions`)** | Sticky Top | `≤ 45 min` (indicador), `🛵 Repartidor` (`/courier/`), `⚙️ Admin` (`/admin/`) | Navegación entre portales |
| **Barra de Búsqueda + Voz** | `.search-wrapper` | Input `#searchInput` + botón `#btnVoiceSearch` (`🎙️`) | Filtro instantáneo / Web Speech API |
| **Menú Carrusel de Categorías (`#categoryScroll`)** | Bajo buscador | `Todos los productos`, `Combos Familiares ⭐`, `Abarrotes & Despensa`, `Lácteos & Huevos`, `Bebidas & Snacks`, `Aseo & Limpieza`, `Farmacia & Botiquín 💊` | Filtro de `#productsGrid` + evento GA4 `view_item_list` |
| **Banner Puntos** | Sobre el grid | `Ver mis Puntos` (`#btnCheckPoints`) | Abre modal `#pointsLookupModal` |
| **Barra Flotante Carrito** | Fija inferior | `Ver Canasta 👉` (`#btnOpenCart`) | Abre drawer `#cartModal` |
| **Submenú Zona de Despacho** | Dentro de `#cartModal` | `Zona Primaria (Gratis)`, `Zona Secundaria ($3.000)` + botón `Detectar GPS` | Recalcula flete + Haversine |
| **Submenú Método de Pago** | Dentro de `#cartModal` | `💵 Efectivo` (`#cashPaymentDetails`), `📱 Nequi` (`#nequiPaymentDetails`), `🤝 Fiado` (`#fiadoPaymentDetails`) | Muestra panel dinámico + evento `add_payment_info` |
| **Banner Consentimiento GA4** | Flotante inferior | `Solo esenciales` (`#btnConsentReject`), `Aceptar` (`#btnConsentAccept`) | Actualiza Consent Mode v2 |

### 2.2 Menús y Submenús del Centro de Control Admin (`/admin/`)

| Menú / Submenú | Ubicación | Opciones / Controles | Restricción de Rol |
| :--- | :--- | :--- | :--- |
| **Login Perfil Operativo (`#loginUsername`)** | Pantalla Acceso | `dueno (admin)`, `cajero (caja)` | Pública (requiere PIN) |
| **Menú Cabecera (`.admin-header-actions`)** | Top Bar | `🛵 Portal Repartidor`, `➕ Añadir Artículo` (`admin`), `📱 Abrir Catálogo Móvil`, `🚪 Salir` | `➕ Añadir` solo `admin` |
| **Barra de Pestañas (`.admin-nav`)** | Sub-header | `tab-despacho`, `tab-conciliacion`, `tab-loyverse`, `tab-plantillas`, `tab-kpis`, `tab-expansion`, `tab-rfm`, `tab-fiado`, enlace `➕ Añadir Artículo Nuevo` | Enlace `➕` solo `admin` |
| **Selector Mensajero por Pedido** | Tab 1 (`#courier-select-<id>`) | `Carlos Morales`, `Andrés Rodríguez`, `Luisa Pérez` + botón `Asignar` | `admin` / `caja` |
| **Submenú Plantillas WhatsApp** | Tab 4 (`#selectTemplateId`, `#selectOrderForTemplate`) | 5 etapas (`T1`–`T5`) $\times$ pedidos activos + `Copiar` / `Abrir WhatsApp` | `admin` / `caja` |
| **Sub-selector Vista Embudo GA4** | Tab 5 (`#ga4FunnelMode` & `.ga4-mode-switcher`) | `Híbrido`, `Solo Telemetría en Vivo`, `Línea Base Mensual`; botones `📡 En Vivo` vs `📊 Línea Base Mensual` | Lectura ambos; guardar/exportar/reset solo `admin` |
| **Controles Simulador Expansión** | Tab 6 | 3 sliders (`#sliderSla`, `#sliderCourierLoad`, `#sliderRating`) | `admin` / `caja` |

### 2.3 Menús y Submenús de `admin/nuevo-producto.php`

| Menú / Selector | Ubicación | Opciones / Comportamiento |
| :--- | :--- | :--- |
| **Menú Cabecera** | Top Bar | `⬅️ Volver al Centro Operativo`, `📱 Abrir Catálogo Móvil`, `🚪 Salir` |
| **Select Categoría (`#prodCategory`)** | Card 1 | 6 categorías desde `store_data.json` |
| **Toggle Combo (`#checkIsCombo`)** | Card 4 | Despliega `#comboFieldsBox` y fuerza categoría `combos` |
| **Presets Rápidos de Foto** | Card Foto | 5 píldoras: `🍚 Abarrotes`, `🥛 Lácteos`, `🥤 Bebidas`, `🧼 Aseo`, `⭐ Combo` |

### 2.4 Menús y Acciones del Portal Repartidor (`/courier/`)

| Menú / Selector | Ubicación | Opciones / Comportamiento |
| :--- | :--- | :--- |
| **Login Mensajero (`#courierSelect`)** | Pantalla Acceso | `Carlos Morales — XYZ-45E`, `Andrés Rodríguez — ABC-12F`, `Luisa Pérez — ECO-03` |
| **Cabecera Turno (`.courier-selector-card`)** | Superior | Datos del mensajero + botón `🚪 Cerrar Turno` |
| **Acciones por Encomienda** | `.delivery-card` | `🗺️ Ruta Maps / Waze`, `💬 WhatsApp Cliente`, `🛵 Salí a Despacho`, `✅ Entregar Pedido y Confirmar Cobro` (abre `#deliverModal`) |

### 2.5 Menú en WordPress Admin (`ecommerceboys-store.php`)

* **`add_menu_page`:** Entrada `EcommerceBoys` (`ecommerceboys-dashboard`, icono `dashicons-store`, posición `56`) visible para `manage_options`, que enlaza al panel `/admin/`.
