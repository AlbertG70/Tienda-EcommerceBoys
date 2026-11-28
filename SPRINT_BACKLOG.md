# Sprint Backlog Detallado — Tienda EcommerceBoys

> **Proyecto:** Práctica de Comercio Electrónico — Tienda WordPress / WooCommerce + WhatsApp Express  
> **Marco Metodológico:** Scrum con estimación Fibonacci y priorización MoSCoW  
> **Capacidad Planificada:** 29 SP por Sprint (Total: 116 SP en 4 Sprints de 5 días hábiles)  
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
| **HU01** | POS Loyverse e inventario digital | 8 | Must | Anthony García / Alberto Galvis | 1. Configurar cliente API Loyverse.<br>2. Endpoint de webhook para cambios de stock.<br>3. Mecanismo de persistencia local en `data/store_data.json`. | [`class-loyverse-pos.php`](wp-content/plugins/ecommerceboys-store/includes/class-loyverse-pos.php) | ✅ DONE |
| **HU02** | Catálogo web mobile-first | 8 | Must | Keynner Canchila / Alberto Galvis | 1. Maquetación responsive CSS para smartphones.<br>2. Barra de búsqueda instantánea sin recarga.<br>3. Canasta de compras flotante. | [`catalog.css`](public/assets/css/catalog.css), [`catalog.js`](public/assets/js/catalog.js), [`public/index.php`](public/index.php) | ✅ DONE |
| **HU04** | Paridad de precios con el mostrador | 3 | Must | Sebastian Salom | 1. Algoritmo comparador de precios catálogo vs Loyverse.<br>2. Tabla de auditoría en panel administrativo.<br>3. Bloqueo de sobrecostos online. | [`class-loyverse-pos.php`](wp-content/plugins/ecommerceboys-store/includes/class-loyverse-pos.php), [`admin/index.php`](admin/index.php) | ✅ DONE |
| **HU03** | Categorías y combos familiares | 5 | Should | Camilo Buelvas / Keynner Canchila | 1. Estructura de 5 categorías comerciales.<br>2. Creación de 3 combos familiares con descuento.<br>3. Cálculo y badge de ahorro (-14% a -18%). | [`class-family-combos.php`](wp-content/plugins/ecommerceboys-store/includes/class-family-combos.php), [`data/store_data.json`](data/store_data.json) | ✅ DONE |
| **HU05** | Sincronización de disponibilidad | 5 | Should | Anthony García / Sebastian Salom | 1. Badges dinámicos: `Disponible`, `Últimas X unidades`, `Agotado`.<br>2. Deshabilitar botón de añadir cuando stock es 0.<br>3. Descuento automático de stock tras confirmación. | [`class-loyverse-pos.php`](wp-content/plugins/ecommerceboys-store/includes/class-loyverse-pos.php), [`catalog.js`](public/assets/js/catalog.js) | ✅ DONE |

---

### Sprint 2: Pedidos, Pagos y Despacho Express
- **Fechas Reales:** 10 de Noviembre – 17 de Noviembre de 2026 (5 Días Hábiles)
- **Capacidad:** 29 Puntos de Historia (SP) | **Completados:** 29 SP (100%)
- **Meta del Sprint:** Cerrar el flujo de checkout hacia WhatsApp con soporte de pago en efectivo/Nequi y garantía de entrega en ≤ 45 min en zona primaria.

| ID | Historia de Usuario | SP | Prioridad | Responsable Principal | Tareas Técnicas Principales | Archivos Implementados | Estado |
| :---: | :--- | :---: | :---: | :--- | :--- | :--- | :---: |
| **HU06** | Pedido por WhatsApp desde el catálogo | 8 | Must | Alberto Galvis / Keynner Canchila | 1. Serializador de orden a formato URL-encoded.<br>2. Estructuración con emojis legibles y desglose de víveres.<br>3. Redirección a `https://wa.me/{numero}`. | [`class-whatsapp-order.php`](wp-content/plugins/ecommerceboys-store/includes/class-whatsapp-order.php), [`catalog.js`](public/assets/js/catalog.js) | ✅ DONE |
| **HU07** | Confirmación del pedido | 5 | Must | Keynner Canchila / Sebastian Salom | 1. Generador de código único correlativo `#EB-YYMM-XXX`.<br>2. Modal interactivo de confirmación con estado de orden.<br>3. Botón de reintento de apertura de WhatsApp. | [`class-whatsapp-order.php`](wp-content/plugins/ecommerceboys-store/includes/class-whatsapp-order.php), [`public/index.php`](public/index.php) | ✅ DONE |
| **HU08** | Pago contra entrega (efectivo / Nequi) | 5 | Must | Anthony García / Alberto Galvis | 1. Selector de método de pago en checkout.<br>2. Calculadora de cambio para efectivo ("Pagas con:").<br>3. Despliegue de número Nequi e instrucciones de transferencia. | [`class-payment-cod-nequi.php`](wp-content/plugins/ecommerceboys-store/includes/class-payment-cod-nequi.php), [`catalog.js`](public/assets/js/catalog.js) | ✅ DONE |
| **HU09** | Plantillas de respuesta automática | 3 | Should | Camilo Buelvas / Jeronimo Duque | 1. Redacción de 5 plantillas para WhatsApp Business.<br>2. Módulo de renderizado dinámico con variables del cliente.<br>3. Botón de copia al portapapeles y enlace wa.me directo. | [`class-whatsapp-order.php`](wp-content/plugins/ecommerceboys-store/includes/class-whatsapp-order.php), [`admin/index.php`](admin/index.php) | ✅ DONE |
| **HU11** | Despacho zona primaria ≤ 45 min | 8 | Must | Jeronimo Duque / Jairo Jimenez | 1. Mapeo de barrios zona primaria (Pie de la Popa, Manga, Getsemaní, Torices, etc.).<br>2. Tarifa $0 (Envío gratis garantizado).<br>3. Barra de monitoreo regresivo de 45 min en panel administrativo. | [`class-shipping-zones.php`](wp-content/plugins/ecommerceboys-store/includes/class-shipping-zones.php), [`admin/index.php`](admin/index.php) | ✅ DONE |

---

### Sprint 3: Expansión de Zona, Logística Aliada y Adquisición
- **Fechas Reales:** 18 de Noviembre – 24 de Noviembre de 2026 (5 Días Hábiles)
- **Capacidad:** 29 Puntos de Historia (SP) | **Completados:** 29 SP (100%)
- **Meta del Sprint:** Activar tarifa plana en zona secundaria ($3.000 COP), coordinar los 3 mensajeros aliados, empaques ($800) y pauta geolocalizada con volantes QR.

| ID | Historia de Usuario | SP | Prioridad | Responsable Principal | Tareas Técnicas Principales | Archivos Implementados | Estado |
| :---: | :--- | :---: | :---: | :--- | :--- | :--- | :---: |
| **HU12** | Despacho zona secundaria — tarifa $3.000 | 5 | Must | Jeronimo Duque / Alberto Galvis | 1. Mapeo de barrios de radio 1.5 a 2.5 km.<br>2. Suma automática del flete plano de $3.000 COP.<br>3. Información de ventana de entrega: 45 a 60 min. | [`class-shipping-zones.php`](wp-content/plugins/ecommerceboys-store/includes/class-shipping-zones.php), [`catalog.js`](public/assets/js/catalog.js) | ✅ DONE |
| **HU15** | Meta Ads geolocalizado (radio 1,5 km) | 8 | Must | Camilo Buelvas / Camilo Acevedo | 1. Inyección de snippet de Meta Pixel en cabecera.<br>2. Configuración de eventos estándar (`PageView`, `Purchase`).<br>3. Ficha técnica de segmentación hiperlocal (coordenadas del local). | [`class-meta-ads-qr.php`](wp-content/plugins/ecommerceboys-store/includes/class-meta-ads-qr.php), [`public/index.php`](public/index.php) | ✅ DONE |
| **HU16** | Volantes con código QR en el barrio | 5 | Must | Keynner Canchila / Camilo Buelvas | 1. Generador de QR dinámico con parámetros UTM.<br>2. Maquetación CSS de volante media carta para impresión.<br>3. Medición de tráfico originado por volantes físicos. | [`class-meta-ads-qr.php`](wp-content/plugins/ecommerceboys-store/includes/class-meta-ads-qr.php), [`admin/index.php`](admin/index.php) | ✅ DONE |
| **HU17** | Incentivo de $5.000 en primera compra | 3 | Must | Camilo Buelvas / Alberto Galvis | 1. Validador de código de cupón `PRIMERACOMPRA5K`.<br>2. Restricción de compra mínima de $25.000 COP.<br>3. Descuento aplicado en tiempo real en la canasta. | [`class-marketing-coupons.php`](wp-content/plugins/ecommerceboys-store/includes/class-marketing-coupons.php), [`catalog.js`](public/assets/js/catalog.js) | ✅ DONE |
| **HU13** | Red de 3 mensajeros aliados independientes | 5 | Should | Jeronimo Duque / Anthony García | 1. Registro de flota: Carlos Morales, Andrés Rodríguez, Luisa Pérez.<br>2. Selector de asignación rápida en cola de pedidos.<br>3. Generación de hoja de ruta enviada al WhatsApp del mensajero. | [`class-courier-dispatch.php`](wp-content/plugins/ecommerceboys-store/includes/class-courier-dispatch.php), [`admin/index.php`](admin/index.php) | ✅ DONE |
| **HU14** | Empaques estandarizados ($800/pedido) | 3 | Should | Jeronimo Duque / Sebastian Salom | 1. Contabilidad interna de $800 COP por pedido.<br>2. Redacción de checklist de embalaje seguro.<br>3. Deducción automática en balance de márgenes operativos. | [`class-courier-dispatch.php`](wp-content/plugins/ecommerceboys-store/includes/class-courier-dispatch.php), [`data/store_data.json`](data/store_data.json) | ✅ DONE |

---

### Sprint 4: Conciliación, Fidelización, BI y Criterios de Expansión
- **Fechas Reales:** 25 de Noviembre – 1 de Diciembre de 2026 (5 Días Hábiles)
- **Capacidad:** 29 Puntos de Historia (SP) | **Completados:** 29 SP (100%)
- **Meta del Sprint:** Asegurar el cuadre de caja diario, analítica GA4 de embudo, tablero de KPIs, fidelización y evaluación de escalabilidad a 2.0 km.

| ID | Historia de Usuario | SP | Prioridad | Responsable Principal | Tareas Técnicas Principales | Archivos Implementados | Estado |
| :---: | :--- | :---: | :---: | :--- | :--- | :--- | :---: |
| **HU10** | Trazabilidad y conciliación de pedidos | 5 | Should | Anthony García / Jairo Jimenez | 1. Cuadre diario de ventas: efectivo vs transferencias Nequi.<br>2. Liquidación y cobranza por cada uno de los 3 mensajeros.<br>3. Marcado interactivo de pedidos conciliados. | [`class-order-reconciliation.php`](wp-content/plugins/ecommerceboys-store/includes/class-order-reconciliation.php), [`admin/index.php`](admin/index.php) | ✅ DONE |
| **HU19** | Tablero mensual de KPIs | 8 | Should | Camilo Acevedo / Alberto Galvis | 1. Tarjetas de métricas: Ventas ($14.8M), Pedidos (392), AOV ($37.8K).<br>2. Medición de cumplimiento SLA ≤ 45 min (94.2%).<br>3. Desglose de márgenes tras empaques y fletes. | [`class-kpi-analytics.php`](wp-content/plugins/ecommerceboys-store/includes/class-kpi-analytics.php), [`admin/index.php`](admin/index.php) | ✅ DONE |
| **HU20** | Optimización del embudo de conversión | 5 | Should | Camilo Acevedo / Keynner Canchila | 1. Configuración de GA4 Enhanced Ecommerce (5 eventos).<br>2. Visualizador visual de barras de conversión en panel.<br>3. Reporte de tasas de paso y recomendaciones. | [`class-kpi-analytics.php`](wp-content/plugins/ecommerceboys-store/includes/class-kpi-analytics.php), [`public/index.php`](public/index.php) | ✅ DONE |
| **HU18** | Programa de puntos por WhatsApp | 8 | Could | Camilo Buelvas / Keynner Canchila | 1. Acumulación de 1 punto por cada $1.000 COP gastados.<br>2. Modal en catálogo para consulta de puntos por celular.<br>3. Catálogo de recompensas ($1.5K, $3.5K y $8K). | [`class-marketing-coupons.php`](wp-content/plugins/ecommerceboys-store/includes/class-marketing-coupons.php), [`catalog.js`](public/assets/js/catalog.js) | ✅ DONE |
| **HU21** | Criterios de expansión del radio a 2,0 km | 3 | Could | Alberto Galvis / Jeronimo Duque | 1. Definición matemática de 3 umbrales de expansión.<br>2. Simulador con sliders interactivos de SLA, carga y satisfacción.<br>3. Emisión de veredicto con semáforo operacional. | [`class-kpi-analytics.php`](wp-content/plugins/ecommerceboys-store/includes/class-kpi-analytics.php), [`admin/assets/admin.js`](admin/assets/admin.js) | ✅ DONE |

---

### Iteración de Cierre: Cumplimiento Legal CE, Seguridad de Pagos (Wompi) y SEO/SEM
- **Fecha:** 28 de Noviembre de 2026
- **Capacidad:** 16 Puntos de Historia (SP) | **Completados:** 16 SP (100%)
- **Meta de Cierre:** Cumplimiento integral de normatividad CE Colombia (Ley 1480, Ley 1581, Ley 527, SIC), seguridad de checkout server-side + Wompi Sandbox y SEO/SEM.

| ID | Historia de Usuario | SP | Prioridad | Responsable Principal | Tareas Técnicas Principales | Archivos Implementados | Estado |
| :---: | :--- | :---: | :---: | :--- | :--- | :--- | :---: |
| **HU22** | Centro legal CE Colombia y Habeas Data | 5 | Must | Equipo EcommerceBoys | 1. Apartado legal (`/terminos`, `/privacidad`, `/retracto`, `/pqrs`).<br>2. Radicador PQRS/ARCO y enlace SIC.<br>3. Consent Mode v2 y checkbox sin pre-marcar. | [`public/legal.php`](public/legal.php), [`api/pqrs.php`](api/pqrs.php), [`public/index.php`](public/index.php) | ✅ DONE |
| **HU23** | Seguridad checkout y Wompi Sandbox | 8 | Must | Equipo EcommerceBoys | 1. Endpoint `POST /api/orders.php` con cálculo y cupón en servidor.<br>2. Pasarela Wompi Sandbox in-page con firma SHA-256 y webhook.<br>3. Puntos persistentes por teléfono y `pin_hash`. | [`api/orders.php`](api/orders.php), [`class-payment-wompi.php`](wp-content/plugins/ecommerceboys-store/includes/class-payment-wompi.php), [`api/wompi-webhook.php`](api/wompi-webhook.php) | ✅ DONE |
| **HU24** | SEO técnico y SEM (Google Ads) | 3 | Should | Equipo EcommerceBoys | 1. `/robots.txt`, `/sitemap.xml`, canonical y Open Graph.<br>2. JSON-LD `GroceryStore` y `Product`.<br>3. Google Ads `AW-` + Meta CAPI HTTP real. | [`index.php`](index.php), [`class-ga4-analytics.php`](wp-content/plugins/ecommerceboys-store/includes/class-ga4-analytics.php), [`class-meta-ads-qr.php`](wp-content/plugins/ecommerceboys-store/includes/class-meta-ads-qr.php) | ✅ DONE |

---

## 3. Resumen de Velocidad y Cumplimiento

```
Puntos Planificados: 132 SP  ──────►  132 SP Implementados (100.0%)
Historias Totales:   24 HUs  ──────►   24 HUs Finalizadas  (100.0%)
Tiempo de Ciclo:     4 Sprints + Cierre ────► 100% Completado
Definición de Hecho: 100% de criterios de aceptación verificados y suite de pruebas superada.
```
