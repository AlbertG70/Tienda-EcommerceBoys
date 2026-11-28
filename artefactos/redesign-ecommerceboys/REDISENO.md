# Rediseño de Interfaces — Tienda EcommerceBoys

> **Fecha:** 28 nov 2026 · **Fuente:** `artefactos.rar` (11 especificaciones + 22 capturas reales)
> **Entregable:** 6 mockups HTML autocontenidos + capturas originales de referencia

---

## 1. Diagnóstico del diseño actual (a partir de las capturas)

| Problema | Evidencia |
| :--- | :--- |
| **Colores sin sistema** | Verde/teal dominaba los CTAs del cliente; el admin mezclaba teal + azul + violeta + verde en su cabecera; cada pestaña tenía su propio color de pill (amarillo, naranja, verde, azul, rojo…); el portal repartidor era azul cielo y el login admin, navy casi negro. |
| **Iconos y emojis por todas partes** | ~90 emojis cumpliendo la función de iconos (`🛒 ⚡ 💵 ⚖ 💊 ⭐ 🛵 ⚙️ 💰 🔄 💬 📊 🎯 👥 🤝 🚪 📲 ✅ ✨`…) en cabeceras, tabs, botones y tablas; además de peso visual, se renderizan distinto en cada sistema. |
| **Densidad y falta de aire** | Tablas con badges de color por celda, tarjetas con bordes de colores múltiples, botones con gradiente y texto largo, KPIs con títulos de colores. |
| **Jerarquía débil** | Casi todo tenía el mismo peso tipográfico; los títulos de sección competían con los badges. |

## 2. Sistema de diseño propuesto (identidad del deck EcommerceBoys)

| Token | Valor | Uso |
| :--- | :--- | :--- |
| Violeta primario | `#7C3AED` | CTAs primarios, acentos, enlaces |
| Violeta profundo | `#4C1D95` | CTA mayor (WhatsApp), texto de marca sobre tinte |
| Tinte lavanda | `#EDE9FE` · borde `#DDD6FE` | Bandas de promo/puntos, cabeceras de tabla, chips |
| Tinta | `#1E1B2E` | Texto principal, barra flotante de canasta, pestaña activa |
| Fondos y líneas | `#F7F6FB` · `#E9E7F2` | Página y bordes de tarjetas |
| Estados | Verde `#0E8A5F` · Ámbar `#B45309` · Rojo `#DC2626` | **Solo** semántica: disponible/SLA, stock crítico, agotado/error/cambio |

**Reglas minimalistas aplicadas (v2 — escritorio):**
1. **Cero iconos/emojis** — estados con puntos de 6–8 px; listas con puntos violeta; flechas solo para enlaces externos; sello de paridad con un `✓` tipográfico.
2. **Una acción destacada** por pantalla/tarjeta; el resto son botones fantasma o enlaces.
3. **Tipografía Inter** con escala fija (KPIs con tracking negativo; etiquetas en mayúsculas pequeñas de 10–11 px con tracking amplio).
4. **Tablas calmadas**: cabecera en tinte, separadores de 1 px, badges = punto + texto.
5. **Geometría recta**: 0 px en tarjetas, botones, inputs y modales; 2 px en chips, badges y pestañas. Los puntos de estado se mantienen circulares. Sombras casi imperceptibles y bordes de 1 px.
6. **Diseño para escritorio (PC)**: contenedores de hasta 1240 px, rejillas de 3–4 columnas, layouts de dos columnas en modales y formularios; conservan fallback responsivo para pantallas pequeñas.

## 3. Cambios por interfaz

### 01 · Catálogo cliente (`01-catalogo.html`) — escritorio
- Header sticky con marca tipográfica en cuadro violeta «EB» (sin `🛒`), chip `≤ 45 MIN` y enlaces de texto.
- Búsqueda ancha junto a la línea de «último pedido»; categorías como chips rectos con la activa violeta.
- Propuesta de valor en banda de 3 columnas separadas por líneas verticales (antes 3 tarjetas con iconos).
- Grid de 4 columnas con 8 productos reales; tarjetas rectas con hover sutil (borde lavanda + sombra).
- Barra de canasta fija inferior a todo lo ancho en tinta con CTA violeta; consentimiento GA4 como tarjeta pequeña en la esquina inferior derecha.

### 02 · Modales y checkout (`02-modales-checkout.html`) — escritorio
- Modal de detalle a 2 columnas: mosaico héroe a la izquierda, precio/píldoras/especificaciones a la derecha.
- Checkout a 2 columnas: formulario (ítems, cupón, zonas GPS, suscripción, datos, métodos de pago con caja de cambio) y panel derecho con resumen de totales, habeas data (Leyes 1581/2012 y 1480/2011) y CTA.
- Confirmación centrada (600 px) con distintivo cuadrado; puntos a 2 columnas (saldo + niveles).
- Selecciones (zona, método de pago) por borde violeta + fondo `#FBFAFF` (antes bordes verdes/azules).
- Totales como líneas simples con descuento en violeta y envío gratis en verde.
- Matemática verificada: subtotal $37.700 − cupón $5.000 = **$32.700**; pagando con $50.000 → cambio **$17.300**; puntos 98 → faltan 22 para el nivel de 100.

### 03 · Centro de Control Operativo (`03-admin-centro-operativo.html`)
- Login 401 como tarjeta limpia sobre fondo claro (antes navy con campo amarillo).
- Cabecera: marca + chip de usuario + 4 acciones de texto (antes 4 botones de colores distintos).
- 8 pestañas en pills neutrales con la activa en tinta (antes una pill por color); **navegación funcional con JS**.
- KPIs uniformes; tablas con cabecera lavanda; badges solo semánticos.
- Contenido íntegro: cola de despacho con barras SLA, checklist HU14 con costo $800, liquidación por mensajero, auditoría Loyverse con log, plantillas con variables, embudo GA4 de 5 etapas + consola (placeholders en IDs), simulador con 3 sliders, volante QR con cupón, Meta Ads, 4 playbooks RFM y fiado con cuaderno vecino + suscripciones.

### 04 · Creador de artículos (`04-nuevo-producto.html`)
- Alerta de éxito en verde suave con SKU/EAN; formulario de 2 columnas idéntico en estructura a las capturas 14/14b.
- Caja de paridad como estado verde con `✓` (antes caja amarilla/verde saturada).
- Combo desplegado con cálculo «Ahorras $4.000 (-12%)»; vista previa móvil en tarjetita fiel al catálogo.
- Pantalla 403 incluida como tarjeta centrada (antes página con emoji rojo).

### 05 · Portal repartidor (`05-portal-repartidor.html`) — escritorio
- Cabecera con métricas del turno (entregas y recaudo) y barra del mensajero autenticado con contadores por estado.
- Tarjetas de entrega en rejilla de 3 columnas con **borde superior de acento** (violeta en ruta, gris en alistamiento, atenuada entregada) y badge con punto; el cobro sigue siendo el bloque más visible (cambio en rojo como pide la regla operativa).
- Acceso por PIN en banda de 2 columnas (explicación + formulario) con la flota real (Carlos XYZ-45E · Andrés ABC-12F · Luisa ECO-03).
- Modales de entrega (efectivo y Nequi con campo de comprobante) mostrados lado a lado sobre fondo atenuado.

## 4. Decisiones de datos (transparencia)

- **Productos y precios:** tomados literalmente de `03-categorias-y-taxonomias/categorias-productos-catalogo.md` (71 artículos verificados).
- **KPIs y pedidos:** los 4 KPIs de cada pestaña se copian de las capturas; las filas de tabla se normalizaron para cuadrar con ellos ($127.000 = $76.100 + $50.900; fiado $300.000 cupo − $76.100 cartera = $223.900 disponible).
- **Ejemplo ilustrativo:** en el creador de artículos, SKU `EB-ARZ-247` y EAN `7702345678903` son demostrativos.
- **GA4:** los Measurement/GTM IDs son placeholders de campo (`G-XXXXXXXXXX`), porque no eran legibles en las capturas.

## 5. Cómo usarlos

Cada HTML es autocontenido (CSS inline, sin build), está diseñado primero para escritorio (PC, contenedores de hasta 1240 px) y conserva un fallback responsivo simple para pantallas pequeñas. Para llevar el rediseño al código PHP real, los bloques CSS (`:root` + componentes) y la estructura por componente son directamente trasladables a `catalog.css` / `admin.css` / `courier.css` del plugin; los selectores originales se listan en cada especificación de `artefactos/01-interfaces/`.
