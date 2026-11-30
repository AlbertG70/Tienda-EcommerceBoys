# Sprint Backlog Detallado — Tienda EcommerceBoys

> **Proyecto:** Tienda Los Duques (EcommerceBoys) — Ecosistema Hiperlocal PHP / WordPress + WhatsApp Express & Wompi Sandbox  
> **Marco Metodológico:** Scrum con estimación Fibonacci y priorización MoSCoW  
> **Capacidad Planificada:** 29 SP por Sprint + 16 SP Iteración de Cierre (Total: 132 SP en 4 Sprints de 5 días hábiles + Cierre)  
> **Fecha de Inicio del Desarrollo:** 3 de Noviembre de 2026  
> **Fecha de Entrega Final:** 1 de Diciembre de 2026 (1DIC)

---

## 1. Diagrama de Gantt del Proyecto (Cronograma Real de Sprints)

El siguiente diagrama ilustra la ejecución temporal de los 4 Sprints y sus dependencias técnicas hasta el hito de entrega del **1 de Diciembre de 2026 (1DIC)**:

```mermaid
gantt
    title Cronograma General de Implementación — Tienda EcommerceBoys (1DIC)
    dateFormat  YYYY-MM-DD
    axisFormat  %d-%b

    section Hito Inicial
    Scaffold Docker & Configuración     :done, m0, 2026-10-05, 1d

    section Sprint 1: Catálogo e Inventario (29 SP)
    HU01 Conector Loyverse POS & Sync   :done, s1_1, 2026-11-03, 3d
    HU02 Catálogo Web Mobile-First      :done, s1_2, 2026-11-03, 4d
    HU04 Auditoría Paridad de Precios   :done, s1_3, 2026-11-05, 2d
    HU03 Combos Familiares & Descuentos :done, s1_4, 2026-11-06, 2d
    HU05 Semáforos Stock y Disponibilidad:done, s1_5, 2026-11-06, 2d

    section Sprint 2: WhatsApp & Despacho (29 SP)
    HU06 Pedido Estructurado WhatsApp   :done, s2_1, 2026-11-10, 2d
    HU07 Pantalla Confirmación #EB      :done, s2_2, 2026-11-10, 2d
    HU08 Efectivo con Cambio & Nequi QR :done, s2_3, 2026-11-11, 2d
    HU09 5 Plantillas WhatsApp Business :done, s2_4, 2026-11-12, 1d
    HU11 Despacho Zona Primaria <=45m   :done, s2_5, 2026-11-12, 2d

    section Sprint 3: Logística & Marketing (29 SP)
    HU12 Tarifa Plana Zona 2 ($3.000)   :done, s3_1, 2026-11-13, 2d
    HU15 Meta Ads Pixel (Radio 1.5 km)  :done, s3_2, 2026-11-14, 2d
    HU16 Volantes QR Barriales Imprimibles:done, s3_3, 2026-11-16, 2d
    HU17 Cupón $5.000 Primera Compra    :done, s3_4, 2026-11-16, 1d
    HU13 Flota 3 Mensajeros Aliados     :done, s3_5, 2026-11-17, 2d
    HU14 Norma Empaque Estandar ($800)  :done, s3_6, 2026-11-17, 1d

    section Sprint 4: BI & Expansión (29 SP)
    HU10 Conciliación Diaria de Caja    :done, s4_1, 2026-11-18, 2d
    HU19 Tablero Mensual de KPIs        :done, s4_2, 2026-11-19, 2d
    HU20 Embudo de Conversión GA4       :done, s4_3, 2026-11-20, 2d
    HU18 Puntos de Lealtad por WhatsApp :done, s4_4, 2026-11-23, 2d
    HU21 Simulador Expansión Radio 2 km :done, s4_5, 2026-11-24, 2d

    section Hito Final
    Pruebas Integrales y Entrega 1DIC   :done, m_final, 2026-11-25, 2026-12-01
```

---

## 2. Desglose del Sprint Backlog por Sprint

### Sprint 1: Catálogo e Inventario Digital
- **Fechas Reales:** 3 de Noviembre – 9 de Noviembre de 2026 (5 Días Hábiles)
- **Capacidad:** 29 Puntos de Historia (SP) | **Completados:** 29 SP (100%)
- **Meta del Sprint:** Tener el catálogo web móvil operativo con inventario sincronizado de Loyverse, semáforos de stock y combos familiares.

| ID | Historia de Usuario | SP | Prioridad | Responsable Principal | Tareas Técnicas Principales | Archivos Implementados | Estado |
| :---: | :--- | :---: | :---: | :--- | :--- | :--- | :---: |
| **HU01** | POS Loyverse e inventario digital | 8 | Must | Alberto Galvis / Anthony García | 1. Configurar cliente API Loyverse.<br>2. Endpoint de webhook para cambios de stock.<br>3. Mecanismo de persistencia local en `data/store_data.json`. | [`class-loyverse-pos.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-loyverse-pos.php) | ✅ DONE |
| **HU02** | Catálogo web mobile-first | 8 | Must | Anthony García / Alberto Galvis | 1. Maquetación responsive CSS para smartphones.<br>2. Barra de búsqueda instantánea sin recarga.<br>3. Canasta de compras flotante. | [`catalog.css`](../../public/assets/css/catalog.css), [`catalog.js`](../../public/assets/js/catalog.js), [`public/index.php`](../../public/index.php) | ✅ DONE |
| **HU04** | Paridad de precios con el mostrador | 3 | Must | Sebastián Salom / Alberto Galvis | 1. Algoritmo comparador de precios catálogo vs Loyverse.<br>2. Tabla de auditoría en panel administrativo.<br>3. Bloqueo de sobrecostos online. | [`class-loyverse-pos.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-loyverse-pos.php), [`admin/index.php`](../../admin/index.php) | ✅ DONE |
| **HU03** | Categorías y combos familiares | 5 | Should | Anthony García / Jerónimo Duque | 1. Estructura de 6 categorías comerciales (incl. Farmacia & Botiquín).<br>2. Creación de 5 combos familiares y catálogo ampliado a 71 productos con imagen local.<br>3. Cálculo y badge de ahorro (-12% a -18%). | [`class-family-combos.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-family-combos.php), [`data/store_data.json`](../../data/store_data.json) | ✅ DONE |
| **HU05** | Sincronización de disponibilidad | 5 | Should | Anthony García / Sebastián Salom | 1. Badges dinámicos: `Disponible`, `Últimas X unidades`, `Agotado`.<br>2. Deshabilitar botón de añadir cuando stock es 0.<br>3. Descuento automático de stock tras confirmación. | [`class-loyverse-pos.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-loyverse-pos.php), [`catalog.js`](../../public/assets/js/catalog.js) | ✅ DONE |

---

### Sprint 2: Pedidos, Pagos y Despacho Express
- **Fechas Reales:** 10 de Noviembre – 17 de Noviembre de 2026 (5 Días Hábiles)
- **Capacidad:** 29 Puntos de Historia (SP) | **Completados:** 29 SP (100%)
- **Meta del Sprint:** Cerrar el flujo de checkout hacia WhatsApp con soporte de pago en efectivo/Nequi y garantía de entrega en ≤ 45 min en zona primaria.

| ID | Historia de Usuario | SP | Prioridad | Responsable Principal | Tareas Técnicas Principales | Archivos Implementados | Estado |
| :---: | :--- | :---: | :---: | :--- | :--- | :--- | :---: |
| **HU06** | Pedido por WhatsApp desde el catálogo | 8 | Must | Alberto Galvis / Anthony García | 1. Serializador de orden a formato URL-encoded.<br>2. Estructuración con emojis legibles y desglose de víveres.<br>3. Redirección a `https://wa.me/{numero}`. | [`class-whatsapp-order.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-whatsapp-order.php), [`catalog.js`](../../public/assets/js/catalog.js) | ✅ DONE |
| **HU07** | Confirmación del pedido | 5 | Must | Anthony García / Sebastián Salom | 1. Generador de código único correlativo `#EB-YYMM-XXX`.<br>2. Modal interactivo de confirmación con estado de orden.<br>3. Botón de reintento de apertura de WhatsApp. | [`class-whatsapp-order.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-whatsapp-order.php), [`public/index.php`](../../public/index.php) | ✅ DONE |
| **HU08** | Pago contra entrega (efectivo / Nequi) | 5 | Must | Alberto Galvis / Anthony García | 1. Selector de método de pago en checkout.<br>2. Calculadora de cambio para efectivo ("Pagas con:").<br>3. Despliegue de número Nequi e instrucciones de transferencia. | [`class-payment-cod-nequi.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-payment-cod-nequi.php), [`catalog.js`](../../public/assets/js/catalog.js) | ✅ DONE |
| **HU09** | Plantillas de respuesta automática | 3 | Should | Sebastián Salom / Jerónimo Duque | 1. Redacción de 5 plantillas para WhatsApp Business.<br>2. Módulo de renderizado dinámico con variables del cliente.<br>3. Botón de copia al portapapeles y enlace wa.me directo. | [`class-whatsapp-order.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-whatsapp-order.php), [`admin/index.php`](../../admin/index.php) | ✅ DONE |
| **HU11** | Despacho zona primaria ≤ 45 min | 8 | Must | Jerónimo Duque / Alberto Galvis | 1. Mapeo de barrios zona primaria (Pie de la Popa, Manga, Getsemaní, Torices, etc.).<br>2. Tarifa $0 (Envío gratis garantizado).<br>3. Barra de monitoreo regresivo de 45 min en panel administrativo. | [`class-shipping-zones.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-shipping-zones.php), [`admin/index.php`](../../admin/index.php) | ✅ DONE |

---

### Sprint 3: Expansión de Zona, Logística Aliada y Adquisición
- **Fechas Reales:** 18 de Noviembre – 24 de Noviembre de 2026 (5 Días Hábiles)
- **Capacidad:** 29 Puntos de Historia (SP) | **Completados:** 29 SP (100%)
- **Meta del Sprint:** Activar tarifa plana en zona secundaria ($3.000 COP), coordinar los 3 mensajeros aliados, empaques ($800) y pauta geolocalizada con volantes QR.

| ID | Historia de Usuario | SP | Prioridad | Responsable Principal | Tareas Técnicas Principales | Archivos Implementados | Estado |
| :---: | :--- | :---: | :---: | :--- | :--- | :--- | :---: |
| **HU12** | Despacho zona secundaria — tarifa $3.000 | 5 | Must | Jerónimo Duque / Alberto Galvis | 1. Mapeo de barrios de radio 1.5 a 2.5 km.<br>2. Suma automática del flete plano de $3.000 COP.<br>3. Información de ventana de entrega: 45 a 60 min. | [`class-shipping-zones.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-shipping-zones.php), [`catalog.js`](../../public/assets/js/catalog.js) | ✅ DONE |
| **HU15** | Meta Ads geolocalizado (radio 1,5 km) | 8 | Must | Anthony García / Alberto Galvis | 1. Inyección de snippet de Meta Pixel en cabecera.<br>2. Configuración de eventos estándar (`PageView`, `Purchase`).<br>3. Ficha técnica de segmentación hiperlocal (coordenadas del local). | [`class-meta-ads-qr.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-meta-ads-qr.php), [`public/index.php`](../../public/index.php) | ✅ DONE |
| **HU16** | Volantes con código QR en el barrio | 5 | Must | Anthony García / Jerónimo Duque | 1. Generador de QR dinámico con parámetros UTM.<br>2. Maquetación CSS de volante media carta para impresión.<br>3. Medición de tráfico originado por volantes físicos. | [`class-meta-ads-qr.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-meta-ads-qr.php), [`admin/index.php`](../../admin/index.php) | ✅ DONE |
| **HU17** | Incentivo de $5.000 en primera compra | 3 | Must | Alberto Galvis / Sebastián Salom | 1. Validador de código de cupón `PRIMERACOMPRA5K`.<br>2. Restricción de compra mínima de $25.000 COP.<br>3. Descuento aplicado en tiempo real en la canasta. | [`class-marketing-coupons.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-marketing-coupons.php), [`catalog.js`](../../public/assets/js/catalog.js) | ✅ DONE |
| **HU13** | Red de 3 mensajeros aliados independientes | 5 | Should | Jerónimo Duque / Anthony García | 1. Registro de flota: Carlos Morales, Andrés Rodríguez, Luisa Pérez.<br>2. Selector de asignación rápida en cola de pedidos.<br>3. Generación de hoja de ruta enviada al WhatsApp del mensajero. | [`class-courier-dispatch.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-courier-dispatch.php), [`admin/index.php`](../../admin/index.php) | ✅ DONE |
| **HU14** | Empaques estandarizados ($800/pedido) | 3 | Should | Jerónimo Duque / Sebastián Salom | 1. Contabilidad interna de $800 COP por pedido.<br>2. Redacción de checklist de embalaje seguro.<br>3. Deducción automática en balance de márgenes operativos. | [`class-courier-dispatch.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-courier-dispatch.php), [`data/store_data.json`](../../data/store_data.json) | ✅ DONE |

---

### Sprint 4: Conciliación, Fidelización, BI y Criterios de Expansión
- **Fechas Reales:** 25 de Noviembre – 1 de Diciembre de 2026 (5 Días Hábiles)
- **Capacidad:** 29 Puntos de Historia (SP) | **Completados:** 29 SP (100%)
- **Meta del Sprint:** Asegurar el cuadre de caja diario, analítica GA4 de embudo, tablero de KPIs, fidelización y evaluación de escalabilidad a 2.0 km.

| ID | Historia de Usuario | SP | Prioridad | Responsable Principal | Tareas Técnicas Principales | Archivos Implementados | Estado |
| :---: | :--- | :---: | :---: | :--- | :--- | :--- | :---: |
| **HU10** | Trazabilidad y conciliación de pedidos | 5 | Should | Anthony García / Alberto Galvis | 1. Cuadre diario de ventas: efectivo vs transferencias Nequi, Wompi y Fiado.<br>2. Liquidación y cobranza por cada uno de los 3 mensajeros.<br>3. Marcado interactivo de pedidos conciliados y validación de comprobantes. | [`class-order-reconciliation.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-order-reconciliation.php), [`admin/index.php`](../../admin/index.php) | ✅ DONE |
| **HU19** | Tablero mensual de KPIs | 8 | Should | Alberto Galvis / Anthony García | 1. Tarjetas de métricas: Ventas ($14.85M), Pedidos (392), AOV ($37.88K).<br>2. Medición de cumplimiento SLA ≤ 45 min (94.2%).<br>3. Desglose de márgenes tras empaques y fletes + consola GA4. | [`class-kpi-analytics.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-kpi-analytics.php), [`class-ga4-analytics.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-ga4-analytics.php), [`admin/index.php`](../../admin/index.php) | ✅ DONE |
| **HU20** | Optimización del embudo de conversión | 5 | Should | Anthony García / Alberto Galvis | 1. Configuración de GA4 Enhanced Ecommerce (5 eventos) + Measurement Protocol v2.<br>2. Visualizador de barras de conversión en panel (`En Vivo` vs `Línea Base`).<br>3. Reporte de tasas de paso y recomendaciones. | [`class-ga4-analytics.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-ga4-analytics.php), [`api/analytics.php`](../../api/analytics.php), [`class-kpi-analytics.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-kpi-analytics.php), [`public/index.php`](../../public/index.php) | ✅ DONE |
| **HU18** | Programa de puntos por WhatsApp | 8 | Could | Alberto Galvis / Sebastián Salom | 1. Acumulación de 1 punto por cada $1.000 COP gastados.<br>2. Modal en catálogo para consulta de puntos por celular (`loyalty_accounts`).<br>3. Catálogo de recompensas ($1.5K, $3.5K y $8K). | [`class-marketing-coupons.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-marketing-coupons.php), [`api/orders.php`](../../api/orders.php), [`catalog.js`](../../public/assets/js/catalog.js) | ✅ DONE |
| **HU21** | Criterios de expansión del radio a 2,0 km | 3 | Could | Alberto Galvis / Jerónimo Duque | 1. Definición matemática de 3 umbrales de expansión.<br>2. Simulador con sliders interactivos de SLA, carga y satisfacción.<br>3. Emisión de veredicto con semáforo operacional. | [`class-kpi-analytics.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-kpi-analytics.php), [`admin/assets/admin.js`](../../admin/assets/admin.js) | ✅ DONE |

---

### Iteración de Cierre: Cumplimiento Legal CE, Seguridad de Pagos (Wompi), Rediseño y Despliegue
- **Fecha:** 28 de Noviembre de 2026
- **Capacidad:** 16 Puntos de Historia (SP) | **Completados:** 16 SP (100%)
- **Meta de Cierre:** Cumplimiento integral de normatividad CE Colombia (Ley 1480, Ley 1581, Ley 527, SIC), seguridad de checkout server-side + Wompi Sandbox, SEO/SEM, rediseño Minimalista Violeta y despliegue Railway.

| ID | Historia de Usuario | SP | Prioridad | Responsable Principal | Tareas Técnicas Principales | Archivos Implementados | Estado |
| :---: | :--- | :---: | :---: | :--- | :--- | :--- | :---: |
| **HU22** | Centro legal CE Colombia y Habeas Data | 5 | Must | Equipo EcommerceBoys | 1. Apartado legal (`/terminos`, `/privacidad`, `/retracto`, `/pqrs`).<br>2. Radicador PQRS/ARCO (`#PQRS-...`) y enlace SIC.<br>3. Consent Mode v2 y checkbox sin pre-marcar. | [`public/legal.php`](../../public/legal.php), [`api/pqrs.php`](../../api/pqrs.php), [`public/index.php`](../../public/index.php) | ✅ DONE |
| **HU23** | Seguridad checkout y Wompi Sandbox | 8 | Must | Equipo EcommerceBoys | 1. Endpoint `POST /api/orders.php` con cálculo, cupón único y fiado en servidor.<br>2. Pasarela Wompi Sandbox in-page con firma SHA-256 y webhook.<br>3. Puntos persistentes por teléfono, RBAC (`admin`/`caja`) y `pin_hash`. | [`api/orders.php`](../../api/orders.php), [`class-payment-wompi.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-payment-wompi.php), [`api/wompi-webhook.php`](../../api/wompi-webhook.php), [`security.php`](../../wp-content/plugins/ecommerceboys-store/includes/security.php) | ✅ DONE |
| **HU24** | SEO técnico y SEM (Google Ads) | 3 | Should | Equipo EcommerceBoys | 1. `/robots.txt`, `/sitemap.xml`, canonical y Open Graph.<br>2. JSON-LD `GroceryStore` y `Product`.<br>3. Google Ads `AW-` + Meta CAPI HTTP real (Graph v19.0). | [`index.php`](../../index.php), [`class-ga4-analytics.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-ga4-analytics.php), [`class-meta-ads-qr.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-meta-ads-qr.php) | ✅ DONE |

#### Hitos Transversales de Ingeniería, Rediseño y Despliegue (28 Nov 2026)
- **Catálogo 71 Artículos & Imágenes Locales:** Ampliación a **71 productos verificados en 6 categorías** (incluyendo *Farmacia & Botiquín* y 5 *Combos Familiares*), todos con stock ≥ 30, EAN-13, paridad de precios e imagen local en `public/assets/images/products/` (verificado por `scratch/verify_catalog.php`).
- **Rediseño Visual "Minimalista Violeta" (`#7C3AED`):** Migración completa del sistema visual (tipografía `Inter`, geometría recta `0px/2px`, eliminación de ~90 emojis de interfaz, diseño desktop `1240px` + fallback móvil) en `public/`, `admin/`, `courier/`, `security.php`, `manifest.json` y prototipos HTML en `artefactos/redesign-ecommerceboys/`.
- **Seguridad y Control de Acceso (RBAC):** Endurecimiento en `security.php` con roles `dueno` (`admin`, PIN `1234`) y `cajero` (`caja`, PIN `4321`, acceso HTTP 403 en `admin/nuevo-producto.php`), tokens CSRF, sesiones `HttpOnly`/`SameSite=Lax`, *rate limiting* (5 intentos/300 s), `flock` atómico y protección contra path traversal en `index.php`.
- **Despliegue Cloud (Docker & Railway):** Contenedor `Dockerfile` (PHP 8.3 Alpine), `entrypoint.sh` con semilla `/app/seed` para volúmenes persistentes y `railway.toml` con *healthcheck* en `/`.
- **Pruebas Automatizadas de Cierre:** Ejecución de `scratch/test_compliance.php` (**26/26 validaciones aprobadas**) y `scratch/verify_catalog.php` (**71/71 productos, 0 imágenes faltantes**).

---

## 3. Resumen de Velocidad y Cumplimiento

```
Puntos Planificados: 132 SP  ──────►  132 SP Implementados (100.0%)
Historias Totales:   24 HUs  ──────►   24 HUs Finalizadas  (100.0%)
Tiempo de Ciclo:     4 Sprints + Cierre ────► 100% Completado
Definición de Hecho: 100% de criterios de aceptación verificados y suite de pruebas superada.
```
