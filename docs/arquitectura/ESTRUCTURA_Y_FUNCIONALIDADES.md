# Estructura del Proyecto y Funcionalidades — Tienda EcommerceBoys

Documento de referencia técnica y funcional con la arquitectura completa, módulos, flujos operativos y capacidades implementadas en **Tienda EcommerceBoys** (ecosistema de comercio electrónico hiperlocal para tienda de barrio con entregas express y pedidos por WhatsApp).

---

## 1. Visión General y Propuesta de Valor

**Tienda EcommerceBoys** digitaliza la operación completa de una tienda de barrio tradicional (ubicada en Barrio Pie de la Popa, Cartagena, Colombia) integrando catálogo web móvil, inventario sincronizado con punto de venta (**Loyverse POS**), cierre de ventas conversacional por **WhatsApp**, despacho logístico propio y analítica de negocio.

### Pilares de Propuesta de Valor
* **Entrega Express Hiperlocal:** Despacho gratuito en **$\le$ 45 minutos** dentro de la Zona Primaria (radio $\le$ 1.5 km) y cobertura extendida en Zona Secundaria (radio 1.5 a 2.5 km) con tarifa plana de **\$3.000 COP**.
* **Paridad de Precios 100% con Mostrador:** Los precios publicados en línea coinciden exactamente con los de la caja física en el local, auditados automáticamente contra el POS.
* **Checkout sin Fricción (WhatsApp + Contra Entrega):** El cliente no necesita registrarse ni usar tarjetas de crédito. Arma su canasta y envía el pedido formateado a WhatsApp para pagar al recibir en **Efectivo** (con cálculo de cambio), **Nequi** o **Fiado Digital ("Cuenta Vecino")**.
* **Cobertura Metodológica (Product Backlog):** Diseñado bajo Scrum en 4 sprints de 5 días hábiles, abarcando **21 Historias de Usuario (HU01–HU21)** divididas en **5 Épicas** (116 puntos Fibonacci totales).

---

## 2. Arquitectura Técnica y Stack Tecnológico

El proyecto funciona con una **arquitectura híbrida dual**: puede ejecutarse de forma autónoma e inmediata con PHP integrado (leyendo/escribiendo en JSON como base de datos ligera) o desplegarse dentro de contenedores Docker junto a WordPress y MariaDB.

| Capa | Tecnología / Implementación | Propósito |
| :--- | :--- | :--- |
| **Enrutador Principal** | PHP 8.x (`index.php`) | Despacha vistas públicas, admin, repartidores, API y archivos estáticos/PWA desde una sola raíz. |
| **Núcleo de Negocio** | Plugin PHP Orientado a Objetos (`ecommerceboys-store`) | 10 clases modulares independientes de lógica comercial (POS, envíos, cupones, KPIs, conciliación, etc.) compatibles con WordPress mediante *shortcode* `[ecommerceboys_catalog]` y modo *standalone*. |
| **Frontend Catálogo** | HTML5, CSS3, Vanilla JavaScript + PWA (`manifest.json`, `sw.js`) | Interfaz ligera *mobile-first* con soporte offline, `localStorage`, Geolocalización (GPS) y Web Speech API (voz). |
| **Paneles Operativos** | PHP Server-Side + Vanilla JS (`admin/` y `courier/`) | Centro de control administrativo en 8 pestañas, creador de productos y portal móvil de repartidores. |
| **Base de Datos Operativa** | `data/store_data.json` | Persistencia estructurada en JSON (catálogo, categorías, pedidos, repartidores, KPIs, RFM, fiado y suscripciones). |
| **Infraestructura Opcional** | Docker Compose (`docker-compose.yml`) | Servicios de `mariadb:11`, `wordpress:php8.3-apache`, `phpmyadmin` y túnel `cloudflare/cloudflared`. |

---

## 3. Estructura Completa de Directorios y Archivos

```text
Tienda-EcommerceBoys/
├── index.php                           # Enrutador raíz unificado (catálogo, admin, courier, API y PWA)
├── docker-compose.yml                  # Orquestación de contenedores (WordPress, MariaDB, phpMyAdmin, Cloudflare Tunnel)
├── uploads.ini                         # Configuración PHP de límites de carga y memoria (64M / 256M)
├── .devcontainer/devcontainer.json     # Configuración de entorno de desarrollo en contenedores
│
├── public/                             # INTERFAZ CLIENTE (Catálogo Web Mobile-First & PWA)
│   ├── index.php                       # Estructura HTML del catálogo, buscador, modales (carrito, confirmación, puntos) y trackers
│   ├── manifest.json                   # Manifiesto PWA (modo standalone, nombre, tema e iconos)
│   ├── sw.js                           # Service Worker (estrategias Cache-First para assets y Network-First para HTML)
│   └── assets/
│       ├── css/catalog.css             # Estilos del catálogo, tarjetas, combos, badges de stock y drawers modales
│       ├── js/catalog.js               # Motor del catálogo: carrito, búsqueda voz, GPS Haversine, cupones, WhatsApp, GA4/Pixel
│       └── images/products/            # Imágenes reales (packshots) de los 71 productos del catálogo
│
├── admin/                              # INTERFAZ ADMINISTRATIVA (Centro de Control Operativo)
│   ├── index.php                       # Dashboard integral de 8 pestañas (Despacho, Caja, POS, WhatsApp, KPIs, QR/Meta, RFM, Fiado)
│   ├── nuevo-producto.php              # Formulario de creación de artículos y combos con autogeneración SKU/EAN-13 y preview móvil
│   └── assets/
│       ├── admin.css                   # Estilos del panel administrativo y tablas operativas
│       └── admin.js                    # Lógica de pestañas, asignaciones, simulador de expansión 2.0 km y acciones rápidas
│
├── courier/                            # INTERFAZ LOGÍSTICA (Portal Móvil para Repartidores)
│   ├── index.php                       # Panel móvil por mensajero: ruta Google Maps, WhatsApp cliente, cambio de estado y cobro
│   └── assets/courier.css              # Diseño optimizado para uso en campo (botones grandes y tarjetas de entrega)
│
├── api/                                # ENDPOINTS E INTEGRACIONES EXTERNAS
│   └── loyverse-webhook.php            # Receptor de webhooks de Loyverse POS (inventory.updated / receipt.created)
│
├── data/                               # PERSISTENCIA DE DATOS
│   └── store_data.json                 # Base de datos JSON maestra (tienda, 6 categorías, 71 productos, pedidos, KPIs, RFM, usuarios)
│
├── wp-content/plugins/ecommerceboys-store/   # PLUGIN NÚCLEO DE LÓGICA DE NEGOCIO
│   ├── ecommerceboys-store.php               # Clase principal Singleton (EcommerceBoys_Store_Plugin) y registro en WordPress
│   └── includes/
│       ├── class-loyverse-pos.php            # Sincronización POS, auditoría de paridad de precios y semáforo de stock
│       ├── class-family-combos.php           # Gestión de combos familiares y cálculo de ahorro
│       ├── class-whatsapp-order.php          # Constructor de URL/mensaje WhatsApp, ID de orden y 5 plantillas automáticas
│       ├── class-payment-cod-nequi.php       # Lógica de pago contra entrega (Efectivo con cambio y Nequi)
│       ├── class-shipping-zones.php          # Tarifación por zonas (Primaria gratis / Secundaria $3.000) y control SLA 45m
│       ├── class-courier-dispatch.php        # Flota de 3 mensajeros aliados, hojas de ruta WhatsApp y checklist de empaque ($800)
│       ├── class-marketing-coupons.php       # Cupones (PRIMERACOMPRA5K) y motor de puntos por WhatsApp (1 pt / $1.000)
│       ├── class-meta-ads-qr.php             # Pixel de Meta, Meta Conversions API (CAPI server-side), pauta 1.5 km y volantes QR
│       ├── class-order-reconciliation.php    # Cuadre diario de caja (Efectivo vs Nequi) por orden y por repartidor
│       └── class-kpi-analytics.php           # Tablero de KPIs mensuales, embudo GA4 de 5 etapas y evaluador de expansión a 2.0 km
│
├── docs/                               # DOCUMENTACIÓN MAESTRA DEL PROYECTO
│   ├── scrum/                          # Product Backlog, Sprint Backlog y Compilado Daily Scrum (PDF)
│   ├── arquitectura/                   # Definición de tienda, estructura, registro de cambios y CHANGELOG
│   └── presentacion/                   # Guion de diapositivas y presentación PPTX
│
├── artefactos/                         # ARTEFACTOS DE INTERFAZ, FLUJOS, TAXONOMÍAS Y REDISEÑO
│   ├── 01-interfaces/                  # Especificaciones por pantalla y pestaña
│   ├── 02-menus-navegacion-y-flujos/   # Mapas de menús, rutas y diagramas de flujo
│   ├── 03-categorias-y-taxonomias/     # Catálogo 71 ítems, zonas, pagos, RFM y APIs
│   ├── capturas/                       # 22 capturas reales de ejecución
│   └── redesign-ecommerceboys/         # Prototipos HTML Minimalista Violeta
│
└── README.md                           # Manual de usuario e instalación paso a paso (raíz)
```

---

## 4. Sistema de Enrutamiento Unificado (`index.php`)

El archivo `index.php` en la raíz actúa como punto de entrada único (compatible con `php -S 127.0.0.1:8000 index.php`), resolviendo las rutas según la URL solicitada:

| Ruta URL | Destino Interno | Propósito |
| :--- | :--- | :--- |
| `/` o `/public` | `public/index.php` | Catálogo público de la tienda para clientes. |
| `/manifest.json` | `public/manifest.json` | Manifiesto para instalación como aplicación móvil (PWA). |
| `/sw.js` | `public/sw.js` | Registro del Service Worker en el ámbito raíz. |
| `/assets/...` | `public/assets/...` | Despacho de CSS, JS e imágenes locales con su `Content-Type` correspondiente. |
| `/admin` o `/admin/` | `admin/index.php` | Centro de Control Operativo para el tendero/administrador. |
| `/admin/nuevo-producto.php` | `admin/nuevo-producto.php` | Módulo de alta de artículos y combos en el catálogo. |
| `/courier` o `/courier/` | `courier/index.php` | Portal operativo para los 3 mensajeros aliados. |
| `/api/loyverse-webhook.php` | `api/loyverse-webhook.php` | Listener JSON para actualizaciones en tiempo real desde Loyverse POS. |

---

## 5. Arquitectura Modular del Backend (`ecommerceboys-store`)

La lógica de negocio está encapsulada en `EcommerceBoys_Store_Plugin` (patrón Singleton), instanciando **10 módulos especializados**:

1. **`EcommerceBoys_Loyverse_POS` (`class-loyverse-pos.php`):**
   - `sync_inventory()`: Sincroniza existencias del mostrador hacia el catálogo.
   - `audit_price_parity()`: Compara `price` (web) vs `counter_price` (mostrador) para asegurar 0% de discrepancia.
   - `determine_stock_status()` / `deduct_stock_on_order()`: Gestiona el semáforo de disponibilidad (`in_stock`, `low_stock` $\le$ 3 uds, `out_of_stock`) y descuenta inventario.
2. **`EcommerceBoys_Family_Combos` (`class-family-combos.php`):**
   - `get_active_combos()` y `calculate_cart_combo_savings()`: Filtra los paquetes promocionales y calcula el ahorro monetario y porcentual frente a la compra individual.
3. **`EcommerceBoys_WhatsApp_Order` (`class-whatsapp-order.php`):**
   - `create_whatsapp_checkout_url()` y `build_whatsapp_message_text()`: Compila el resumen de compra en un enlace `https://wa.me/...`.
   - `register_and_confirm_order()`: Genera códigos de seguimiento únicos (`#EB-YYMM-XXX`).
   - `get_automated_templates()` / `render_template()`: Gestiona las 5 plantillas de respuesta rápida para WhatsApp Business.
4. **`EcommerceBoys_Payment_COD_Nequi` (`class-payment-cod-nequi.php`):**
   - `process_payment_selection()`: Valida pagos en efectivo (calculando vueltas exactas según el billete del cliente) y transferencias Nequi contra entrega.
5. **`EcommerceBoys_Shipping_Zones` (`class-shipping-zones.php`):**
   - `calculate_shipping()`: Determina costo y promesa de entrega según zona/barrio (Primaria: gratis $\le$ 45 min; Secundaria: \$3.000 COP en 45–60 min).
   - `verify_sla_status()`: Monitorea el cumplimiento del tiempo objetivo de 45 minutos.
6. **`EcommerceBoys_Courier_Dispatch` (`class-courier-dispatch.php`):**
   - `get_couriers()` y `assign_courier_to_order()`: Administra la flota de 3 mensajeros aliados (Carlos Morales, Andrés Rodríguez, Luisa Pérez).
   - `generate_courier_whatsapp_sheet()`: Genera el mensaje de despacho con dirección, notas y monto a recaudar para el celular del repartidor.
   - `get_packaging_checklist()`: Controla el protocolo de empaque estandarizado (\$800 COP asumidos por la tienda por pedido).
7. **`EcommerceBoys_Marketing_Coupons` (`class-marketing-coupons.php`):**
   - `apply_coupon()`: Valida cupones promocionales como `PRIMERACOMPRA5K` (\$5.000 COP de descuento con compra mínima de \$25.000 COP).
   - `calculate_points_earned()`, `get_customer_points()`, `get_redemption_catalog()`: Motor de fidelización (1 punto por cada \$1.000 COP) y tabla de premios canjeables (descuentos de \$1.500, \$3.500 y \$8.000 COP o producto gratis).
8. **`EcommerceBoys_Meta_Ads_QR` (`class-meta-ads-qr.php`):**
   - `render_meta_pixel_script()` y `send_meta_capi_event()`: Integración cliente + servidor (*Meta Conversions API* con hash SHA-256 del teléfono y deduplicación por `event_id`).
   - `get_geo_campaign_specs()` y `get_flyer_qr_payload()`: Especificaciones de pauta en radio de 1.5 km y generador de payload QR con parámetros UTM (`utm_source=volante`).
9. **`EcommerceBoys_Order_Reconciliation` (`class-order-reconciliation.php`):**
   - `get_daily_reconciliation_summary()` y `toggle_order_reconciliation()`: Cuadra los montos recaudados en efectivo y Nequi por pedido y por mensajero.
10. **`EcommerceBoys_KPI_Analytics` (`class-kpi-analytics.php`):**
    - `get_monthly_kpis()`: Consolida ventas, volumen de órdenes, ticket promedio (AOV), cumplimiento SLA y costo de empaque.
    - `get_conversion_funnel_metrics()`: Modela las 5 etapas del embudo GA4 y detecta puntos de fuga.
    - `evaluate_expansion_readiness()`: Evalúa matemáticamente si la tienda puede ampliar el radio de entrega de 1.5 km a 2.0 km (criterios: SLA $\ge$ 90%, carga de mensajeros $<$ 75%, calificación $\ge$ 4.7/5.0).

---

## 6. Funcionalidades Detalladas por Perfil de Usuario

### A. Catálogo Web Cliente & PWA (`public/`)
* **Experiencia PWA Instalable:** Manifiesto configurado para abrir en pantalla completa (*standalone*) y Service Worker que cachea activos estáticos e interfaz para carga instantánea en redes 3G/4G.
* **Exploración y Búsqueda Inteligente:**
  * Barra de búsqueda en tiempo real por nombre o descripción.
  * **Búsqueda por Voz:** Botón de micrófono conectado a `Web Speech API` (`es-CO`) para dictar productos sin escribir.
  * **Carrusel de 6 Categorías:** Filtrado instantáneo entre Combos Familiares, Abarrotes & Despensa, Lácteos & Huevos, Bebidas & Snacks, Aseo & Limpieza y Farmacia & Botiquín.
* **Tarjetas de Producto Enriquecidas:** Muestran fotografía real del empaque, marca, presentación/unidad, cantidad exacta en stock, semáforo de disponibilidad (*Disponible* / *¡Últimas X!* / *Agotado*), etiqueta de ahorro en combos y sello de verificación *"✓ Precio mostrador"*.
* **Canasta Persistente y 1-Click Reorder:** El carrito se guarda automáticamente en `localStorage`. Si el cliente ya compró antes, aparece un banner para cargar su último pedido en un solo toque.
* **Autodetección GPS de Cobertura:** Al pulsar *"Detectar mi zona automáticamente por GPS"*, `catalog.js` calcula la distancia geodésica mediante la **fórmula de Haversine** respecto a la sede física (`10.4197, -75.5356`, Pie de la Popa, Cartagena) y selecciona automáticamente Zona Primaria ($\le$ 1.5 km, gratis) o Zona Secundaria (\$3.000 COP).
* **Suscripción a Canasta Básica Quincenal:** Checkbox en el checkout para programar la repetición del mercado los días 15 y 30 de cada mes.
* **Programa de Referidos ("Vecino Embajador"):** Detecta parámetros `?ref=telefono` en la URL para acreditar puntos al vecino que recomendó la tienda dentro del mensaje de pedido.
* **Medios de Pago Contra Entrega:**
  * **Efectivo:** Input dinámico *"¿Con cuánto vas a pagar?"* que calcula el cambio exacto que debe llevar el mensajero.
  * **Nequi:** Muestra el número oficial de la tienda (`3001234567`) para transferir en puerta y mostrar comprobante.
  * **Fiado Digital:** Opción para clientes autorizados con corte quincenal los días 15 y 30.
* **Cumplimiento Legal Colombiano:** Aceptación obligatoria de tratamiento de datos (**Ley 1581 de 2012 - Habeas Data**) y términos de garantía/retracto (**Ley 1480 de 2011 - Estatuto del Consumidor**).
* **Cierre y Seguimiento:** Abre WhatsApp (`wa.me`) con el ticket formateado, muestra modal de confirmación con ID `#EB-YYMMDD-XXX`, registra eventos en **GA4** (`view_item_list`, `add_to_cart`, `begin_checkout`, `purchase`) y **Meta Pixel**, e incluye modal de consulta de saldo de puntos por número celular.

### B. Centro de Control Operativo — Administrador (`admin/index.php`)
Interfaz administrativa centralizada en **8 pestañas tácticas** más el módulo de creación de productos:
1. **Pedidos & Despacho Express (SLA 45m):** Cola en vivo con barra de progreso de tiempo transcurrido frente al SLA, asignación de mensajero con generación de hoja de ruta WhatsApp y checklist de empaque estandarizado (\$800 COP/pedido).
2. **Conciliación Diaria de Caja:** Desglose de recaudo efectivo vs. Nequi, liquidación pendiente por mensajero y validación de pagos recibidos.
3. **POS Loyverse & Paridad de Precios:** Panel de estado de sincronización con Loyverse y tabla auditora de paridad online vs. mostrador.
4. **Plantillas WhatsApp Business:** Biblioteca de las 5 respuestas automatizadas por etapa del pedido listas para copiar/enviar.
5. **Tablero Mensual de KPIs & Embudo GA4:** Métricas ejecutivas (ingresos \$14.850.000 COP, 392 pedidos, ticket promedio \$37.882 COP, SLA 94.2%) y visualización de las 5 etapas del embudo con recomendaciones de optimización.
6. **Volantes QR, Meta Ads & Expansión 2.0 km:** Vista previa imprimible de volante con código QR rastreable por UTM, ficha técnica de segmentación Meta Ads (1.5 km) y simulador interactivo de viabilidad para expandir la cobertura a 2.0 km.
7. **Matriz RFM & Retención:** Segmentación del padrón de 392 clientes en *Campeones* (64), *Leales Quincenales* (142), *En Riesgo de Abandono* (48) y *Nuevos Clientes* (138) con estrategias de reactivación por WhatsApp.
8. **Fiado Digital & Suscripciones:** Cuaderno digital de cupos, saldos y cortes de clientes autorizados en cuenta vecino, más listado de hogares suscritos a la canasta quincenal.
* **Creador de Artículos (`admin/nuevo-producto.php`):** Formulario completo con validación de paridad en tiempo real, botón de auto-igualación de precio, generación automática de SKU y EAN-13, modo especial para crear Combos Familiares (calculando porcentaje de ahorro) y **vista previa en vivo** de cómo lucirá la tarjeta en el celular.

### C. Portal Móvil de Repartidores (`courier/index.php`)
* Selector de perfil del mensajero activo (Carlos Morales — Moto YBR 125, Andrés Rodríguez — Boxer CT 100, Luisa Pérez — Bici Eléctrica).
* Tarjetas móviles por encomienda con zona, promesa de entrega, dirección exacta, barrio y notas del cliente.
* Alerta visual del monto a cobrar y el **cambio exacto a llevar** (en efectivo) o instrucciones de verificación de comprobante Nequi.
* Botón directo a **Google Maps / Waze** con la dirección precargada y botón de **WhatsApp directo al cliente**.
* Control de ciclo de entrega: botón para iniciar carrera (*"En Camino"*) y modal de cierre para confirmar entrega, conciliación de recaudo e ingreso de referencia de comprobante Nequi.

### D. Integración POS en Tiempo Real (`api/loyverse-webhook.php`)
* Endpoint receptor en JSON diseñado para escuchar eventos `inventory.updated` y `receipt.created` de Loyverse POS.
* Actualiza el stock del producto por `sku` directamente en `data/store_data.json` y recalcula automáticamente el semáforo de disponibilidad (*Disponible*, *Últimas unidades*, *Agotado*) para reflejarse de inmediato en el catálogo web.

---

## 7. Estructura de Datos y Estado Actual del Catálogo (`data/store_data.json`)

La base de datos operativa almacena todas las entidades del sistema bajo las siguientes llaves principales:
* `store`: Configuración del comercio (WhatsApp, Nequi, dirección, coordenadas GPS, radios de cobertura, tokens Loyverse, costo de empaque, regla de puntos y cupón de primera compra).
* `couriers`: Registro de los 3 repartidores aliados (nombre, teléfono, vehículo, placa y PIN).
* `shipping_zones`: Definición de barrios, tiempos máximos y tarifas de Zona Primaria y Secundaria.
* `categories` (**6 categorías activas**) y `products` (**71 productos en inventario**).
* `sample_orders`: Órdenes operativas de seguimiento con ítems, costos, zona, método de pago, mensajero y estado SLA.
* `monthly_kpis`, `fiado_digital`, `subscriptions_canasta`, `rfm_segments` y `admin_users` (roles `admin` y `caja`).

### Distribución Verificada del Catálogo Actual (71 Artículos)

| Categoría | ID | Cantidad de Productos | Rango de Existencias |
| :--- | :--- | :---: | :---: |
| **Abarrotes & Despensa** | `abarrotes` | 28 | $\ge$ 30 unidades c/u |
| **Lácteos & Huevos** | `lacteos` | 11 | $\ge$ 30 unidades c/u |
| **Bebidas & Snacks** | `bebidas` | 11 | $\ge$ 30 unidades c/u |
| **Farmacia & Botiquín 💊** | `farmacia` | 10 | $\ge$ 30 unidades c/u |
| **Aseo & Limpieza** | `aseo` | 6 | $\ge$ 30 unidades c/u |
| **Combos Familiares ⭐** | `combos` | 5 | $\ge$ 30 unidades c/u |
| **TOTAL** | — | **71 productos** | **100% con paridad de precios e imagen local** |

*Cada artículo incluye ficha técnica completa:* `id`, `sku`, `barcode` (EAN-13), `name`, `category`, `brand`, `price`, `counter_price`, `stock`, `unit`, `package_weight_volume`, `storage_condition`, `origin`, `image`, `description` y `stock_status`.

---

## 8. Flujo Operativo End-to-End (Ciclo de un Pedido)

```mermaid
flowchart LR
    A[Cliente busca por texto, voz o categoría] --> B[Añade productos a canasta persistente]
    B --> C[Autodetección GPS Haversine + Cupón + Pago + Habeas Data]
    C --> D[Genera ID #EB y abre WhatsApp con resumen estructurado]
    D --> E[Admin recibe en WhatsApp y valida en Centro de Control]
    E --> F[Alistamiento con checklist de empaque $800 y asignación a Mensajero]
    F --> G[Repartidor abre Portal Courier, navega en Maps y cobra en puerta]
    G --> H[Admin concilia caja Efectivo/Nequi y POS Loyverse sincroniza stock]
```

---

## 9. Puesta en Marcha Rápida para Demostración

Para ejecutar el entorno completo durante una exposición técnica en vivo:

1. **Iniciar servidor local desde la raíz del proyecto:**
   ```bash
   php -S 127.0.0.1:8000 index.php
   ```
2. **URLs clave para mostrar en vivo:**
   * **Catálogo Cliente (vista móvil/web):** `http://127.0.0.1:8000/`
   * **Centro de Control Operativo (Admin):** `http://127.0.0.1:8000/admin/`
   * **Creador de Artículos:** `http://127.0.0.1:8000/admin/nuevo-producto.php`
   * **Portal Móvil de Repartidores:** `http://127.0.0.1:8000/courier/`
   * **Endpoint Webhook Loyverse POS:** `http://127.0.0.1:8000/api/loyverse-webhook.php`
