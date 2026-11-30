---
title: Tienda Los Duques (EcommerceBoys) — Presentación del Proyecto
description: Estructura en Markdown de exactamente 15 diapositivas actualizada al estado real del proyecto (Marp, Slidev, Gamma, Canva o PowerPoint)
---

<!-- Slide 1 -->
# 🛒 Tienda Los Duques · EcommerceBoys
## Comercio Electrónico Hiperlocal & Domicilios Express por WhatsApp

- **Contexto:** Tienda de barrio digitalizada — **Barrio Pie de la Popa, Cartagena, Colombia** (`Calle 29D # 21 - 45`)
- **Identificación Legal:** **Tienda Los Duques S.A.S.** · NIT `901.845.320-4`
- **Propuesta Central:** Mercado cotidiano a domicilio en **$\le$ 45 minutos**, al **mismo precio del mostrador** y sin fricción de registro
- **Equipo:** EcommerceBoys Team

> **Notas del expositor:**
> Saluda a la audiencia y presenta **Tienda Los Duques (EcommerceBoys)** como una solución real pensada para modernizar la tienda de barrio cartagenera sin perder su cercanía vecinal ni obligar al cliente a crear cuentas complejas.

---

<!-- Slide 2 -->
## 🎯 El Problema y la Oportunidad

### Retos de la Tienda Tradicional
- Pérdida de ventas frente a grandes superficies y apps de domicilios con comisiones altas.
- Clientes que prefieren pedir por chat sin descargar apps pesadas ni registrarse con contraseñas.
- Desfase entre el inventario físico del mostrador y lo que se ofrece digitalmente.

### Nuestra Solución
- **Catálogo web móvil instalable (PWA)** conectado al punto de venta (**Loyverse POS**).
- **Checkout validado en servidor** con cierre directo por **WhatsApp** o pago anticipado **Wompi Sandbox**.
- **Operación logística propia** con 3 mensajeros aliados del barrio.

> **Notas del expositor:**
> Explica que el vecino no quiere crear una cuenta nueva para comprar huevos o arroz; quiere ver qué hay disponible hoy al precio real de la tienda y recibirlo rápido en la puerta.

---

<!-- Slide 3 -->
## 💡 Propuesta de Valor Hiperlocal

| Pilar | Promesa al Cliente | Mecanismo Implementado |
| :--- | :--- | :--- |
| ⚡ **Velocidad** | Entrega en **$\le$ 45 min** | Cobertura Zona Primaria ($\le$ 1.5 km) con **envío GRATIS** |
| ⚖️ **Transparencia** | **100% Paridad** de precios | Mismo valor web y caja física (`price == counter_price`) |
| 💵 **Flexibilidad** | **Pago a tu medida** | Efectivo (con cambio exacto), Nequi, **Fiado Digital** o **Wompi Sandbox online** |
| 📱 **Accesibilidad** | **Sin registro de clientes** | PWA ligera + búsqueda por texto y voz + carrito persistente |

> **Notas del expositor:**
> Resalta que los clientes no necesitan usuario ni contraseña; su número de WhatsApp identifica su pedido, puntos y cupón de bienvenida, y además pueden pagar contra entrega o por adelantado con Wompi Sandbox.

---

<!-- Slide 4 -->
## 📅 Metodología Ágil y Alcance (Scrum)

- **Estructura:** **4 Sprints** de 5 días hábiles + **Iteración de Cierre**
- **Alcance Total:** **24 Historias de Usuario (`HU01`–`HU24`)** | **132 Puntos Fibonacci**

### Las 5 Épicas del Proyecto
1. **E1 — Catálogo e Inventario Digital:** POS Loyverse, paridad de precios, combos y disponibilidad.
2. **E2 — Pedidos, Pagos y Cumplimiento Legal:** Checkout server-side, WhatsApp, Wompi Sandbox, conciliación, Ley 1480/1581 y PQRS.
3. **E3 — Logística y Entregas Locales:** Zonas (Primaria gratis / Secundaria \$3.000), 3 mensajeros y empaques (\$800).
4. **E4 — Adquisición, SEO/SEM y Fidelización:** Meta Ads 1.5 km, Google Ads SEM, SEO técnico, volantes QR, cupón \$5.000 y puntos reales.
5. **E5 — Analítica y Crecimiento:** GA4 + Consent Mode v2, tablero mensual de KPIs y modelo de expansión a 2.0 km.

> **Notas del expositor:**
> Destaca que además de los 4 sprints funcionales iniciales (116 SP), se ejecutó una iteración de cierre (+16 SP) para completar cumplimiento legal colombiano, pasarela Wompi Sandbox y SEO/SEM.

---

<!-- Slide 5 -->
## ⚙️ Arquitectura Técnica y Stack Tecnológico

**Arquitectura Dual:** Ejecución autónoma inmediata con PHP 8.x + JSON o despliegue en contenedores Docker / Railway.

- **Enrutador Raíz (`index.php`):** Despacha catálogo, centro legal, SEO (`/robots.txt`, `/sitemap.xml`), admin, repartidores, APIs y PWA.
- **Núcleo de Negocio (`ecommerceboys-store`):** Plugin OOP en PHP con **12 clases modulares** + `security.php` (compatible con WordPress mediante `[ecommerceboys_catalog]` y modo *standalone*).
- **Frontend Mobile-First + PWA:** HTML5, CSS3, Vanilla JS, `manifest.json` y Service Worker (`sw.js`).
- **Base de Datos Operativa (`data/store_data.json`):** Catálogo, pedidos, puntos, cupones redimidos, PQRS, transacciones Wompi, RFM y cuentas vecinas.
- **Seguridad (`security.php`):** Sesiones `HttpOnly`/`SameSite=Lax`, CSRF, cabeceras seguras, *rate limiting* (5 intentos / 300 s) y soporte `pin_hash`.

> **Notas del expositor:**
> Señala la ventaja práctica: el sistema corre al instante con un solo comando PHP sin dependencias externas obligatorias, manteniendo endurecimiento de seguridad en sesiones, APIs y webhooks.

---

<!-- Slide 6 -->
## 🗂️ Mapa del Proyecto, Rutas y Endpoints

```text
Tienda-EcommerceBoys/
├── index.php                                  -> Enrutador maestro (+ /robots.txt, /sitemap.xml)
├── public/                                    -> Catálogo PWA (/) y Centro Legal (/terminos, /privacidad, /retracto, /pqrs)
├── admin/                                     -> Centro Operativo (/admin/) y Creador Artículos (/admin/nuevo-producto.php)
├── courier/                                   -> Portal Móvil Repartidores (/courier/)
├── api/
│   ├── orders.php                             -> Validación server-side de órdenes, cupones, puntos y Wompi Sandbox
│   ├── pqrs.php                               -> Radicador oficial PQRS, Retracto y Derechos ARCO
│   ├── wompi-webhook.php & loyverse-webhook.php -> Webhooks firmados en tiempo real
│   └── analytics.php                          -> Telemetría GA4 + Measurement Protocol v2
├── data/store_data.json                       -> Persistencia atómica (flock)
└── wp-content/plugins/ecommerceboys-store/    -> 12 clases OOP + security.php
```

> **Notas del expositor:**
> Muestra cómo cada actor tiene su propia interfaz y ruta dedicada, separando la tienda pública de los paneles operativos protegidos por PIN y de los endpoints API validados.

---

<!-- Slide 7 -->
## 🧠 Módulos del Núcleo Backend (12 Clases + `security.php`)

| Módulo | Responsabilidad Principal |
| :--- | :--- |
| `security.php` | Sesiones seguras, CSRF, RBAC por PIN/`pin_hash` y *rate limiting* |
| `class-loyverse-pos.php` & `class-family-combos.php` | Sincronización de stock, paridad de precios y combos familiares |
| `class-whatsapp-order.php` | Validación server-side (`validate_and_register_public_order`), ID `#EB` y 5 plantillas |
| `class-payment-cod-nequi.php` & `class-payment-wompi.php` | Efectivo, Nequi, Fiado y **Wompi Sandbox** (firma SHA-256 + webhook `X-Event-Checksum`) |
| `class-shipping-zones.php` & `class-courier-dispatch.php` | Tarifas por zona (Gratis / \$3.000), SLA 45m, 3 mensajeros y empaque \$800 |
| `class-marketing-coupons.php` | Cupón `PRIMERACOMPRA5K` de uso único por teléfono y puntos reales (`loyalty_accounts`) |
| `class-meta-ads-qr.php` | Meta Pixel, Meta CAPI real (Graph v19.0), ficha **SEM Google Ads** y volantes QR |
| `class-order-reconciliation.php` | Cuadre diario de caja (Efectivo, Nequi, Wompi y Fiado) |
| `class-ga4-analytics.php` & `class-kpi-analytics.php` | GA4 + **Consent Mode v2** + **Google Ads `AW-`**, KPIs y evaluador 2.0 km |

> **Notas del expositor:**
> Enfatiza la separación de responsabilidades: toda la lógica crítica (precios, stock, cupones, firmas criptográficas y analítica) vive encapsulada en el backend.

---

<!-- Slide 8 -->
## 📱 Experiencia del Cliente — Catálogo, PWA y Transparencia

- **Instalable como App (PWA):** Modo *standalone* y caché inteligente vía Service Worker (`sw.js`).
- **Búsqueda Omnicanal:** Filtrado instantáneo por texto y **Búsqueda por Voz** (`Web Speech API` en `es-CO`).
- **Tarjetas Claras:** Fotografía real, marca, unidad, stock exacto, semáforo de disponibilidad y sello *"✓ Precio mostrador"*.
- **Canasta Persistente y *1-Click Reorder*:** Carrito y datos guardados en `localStorage` para repetir pedidos en 1 toque.
- **Puntos WhatsApp Reales:** Consulta de saldo acumulado por número celular desde `GET /api/orders.php?action=points` (1 pt / \$1.000 COP).
- **Footer Legal Permanente:** Acceso directo a NIT, sede en Cartagena, Términos, Habeas Data, Retracto, PQRS y enlace a la **SIC**.

> **Notas del expositor:**
> La búsqueda por voz, el botón de repetir pedido y la consulta de puntos por WhatsApp eliminan barreras para vecinos de cualquier edad.

---

<!-- Slide 9 -->
## 📍 Checkout Inteligente, Pagos Wompi y Marco Legal CE

### Cobertura GPS y Validación Server-Side
- Fórmula de **Haversine** desde **Pie de la Popa, Cartagena (`10.4197, -75.5356`)**: Zona Primaria ($\le$ 1.5 km, **GRATIS**) o Secundaria (1.5–2.5 km, **\$3.000 COP**).
- `POST /api/orders.php` recalcula precios, envío, cupón `PRIMERACOMPRA5K` (uso único) y cupo de Fiado en el servidor.

### 4 Medios de Pago + Cumplimiento Legal Colombia
- **Efectivo** (calcula cambio), **Nequi** al recibir (`3001234567`), **Fiado Digital** (corte 15/30) y **Wompi Sandbox** (simulación in-page de Tarjeta, Nequi, PSE y Bancolombia con firma SHA-256).
- **Centro Legal (`/terminos`, `/privacidad`, `/retracto`, `/pqrs`):** Identificación NIT `901.845.320-4`, Ley 1480/2011 (Retracto/Reversión), Ley 527/1999, Ley 1581/2012 (derechos ARCO, checkbox sin pre-marcar), radicador `#PQRS-...` y enlace a la **SIC**.

> **Notas del expositor:**
> Resalta que el cliente puede simular pagos adelantados dentro de la misma página con Wompi Sandbox y cuenta con todas las garantías legales exigidas en Colombia.

---

<!-- Slide 10 -->
## 📦 Inventario Real y Sincronización POS

### Catálogo Verificado: **71 Productos en 6 Categorías**
- **Abarrotes & Despensa:** 28 productos
- **Lácteos & Huevos:** 11 productos
- **Bebidas & Snacks:** 11 productos
- **Farmacia & Botiquín 💊:** 10 productos
- **Aseo & Limpieza:** 6 productos
- **Combos Familiares ⭐:** 5 paquetes con ahorro calculado

### Garantía Técnica de Datos
- **Existencias $\ge$ 30 unidades** por producto, códigos **SKU** y **EAN-13**, marca, conservación e imágenes locales reales (0 faltantes).
- **Webhook en Tiempo Real (`/api/loyverse-webhook.php`):** Escucha `inventory.updated` y `receipt.created` de Loyverse POS para actualizar inventario y semáforos al instante.

> **Notas del expositor:**
> Destaca que el catálogo cubre mercado cotidiano y botiquín básico con paridad 100% de precios y sincronización automática frente al mostrador.

---

<!-- Slide 11 -->
## 🖥️ Centro de Control Operativo — Panel Admin (`/admin/`)

Consola protegida por PIN/sesión con **8 pestañas tácticas** para el tendero:
1. **Despacho Express (SLA 45m):** Cola en vivo, seguimiento `#EB`, asignación de mensajero y checklist de empaque (\$800 COP).
2. **Conciliación Diaria de Caja:** Cuadre discriminado de **Efectivo, Nequi, Wompi Online y Fiado** por pedido y repartidor.
3. **POS Loyverse & Paridad:** Estado de sincronización y auditoría web vs. mostrador.
4. **Plantillas WhatsApp Business:** 5 mensajes predefinidos (`T1`–`T5`) por etapa del pedido.
5. **KPIs, GA4 & Consent Mode v2:** Ventas (\$14.850.000 COP), 392 pedidos, AOV (\$37.882 COP), SLA (94.2%), config GA4/GTM y **Google Ads `AW-`**.
6. **Marketing (Meta + SEM + QR), SEO y Expansión 2.0 km:** Volantes QR UTM, Meta Ads, **ficha SEM + links SEO/PQRS** y simulador 2.0 km.
7. **Matriz RFM & Retención:** *Campeones* (64), *Leales* (142), *En Riesgo* (48) y *Nuevos* (138).
8. **Fiado Digital & Suscripciones:** Libreta de cupos/saldos quincenales y canastas programadas.

➕ **Creador de Artículos (`/admin/nuevo-producto.php`):** Autogeneración SKU/EAN-13, combos y vista previa móvil (restringido a rol `admin`).

> **Notas del expositor:**
> Este panel convierte al tendero en gerente de su operación: controla despachos, caja omnicanal, pauta y cumplimiento PQRS desde un solo lugar.

---

<!-- Slide 12 -->
## 🛵 Portal Móvil de Repartidores (`/courier/`)

Diseñado para uso ágil en motocicleta o bicicleta eléctrica por la **flota de 3 mensajeros aliados** (Carlos Morales `1101`, Andrés Rodríguez `2202`, Luisa Pérez `3303`):

- **Acceso por PIN y Vista por Mensajero:** Filtrado de pedidos asignados y disponibles sin asignar.
- **Cobro Exacto en Puerta:** Muestra el valor a recaudar y resalta el **cambio exacto** en efectivo, o si el pedido ya viene pagado vía **Wompi Online**.
- **Validación de Comprobante Nequi:** Registro validado de referencia (`voucher_ref`) con sello de fecha y mensajero conciliador.
- **Navegación y Contacto en 1 Clic:** Enlaces profundos a **Google Maps / Waze** (Cartagena) y chat directo por **WhatsApp con el cliente**.

> **Notas del expositor:**
> El repartidor abre el portal móvil en su navegador y ve en la misma tarjeta el `#EB`, la ruta GPS, cuánto cobrar (o si ya está pago por Wompi) y el cierre de entrega.

---

<!-- Slide 13 -->
## 📊 Analítica, SEO/SEM, Fidelización y Crecimiento

- **Analítica y Privacidad:** **GA4 Enhanced Ecommerce** (cliente + Measurement Protocol v2) con **Google Consent Mode v2** (`default: denied`) + **Meta Pixel & CAPI** (Graph API v19.0 / sandbox).
- **SEO Técnico y SEM:** `/robots.txt`, `/sitemap.xml` dinámico, canonicals, **Open Graph**, **JSON-LD** (`GroceryStore` y `Product`) + conversión **Google Ads (`AW-`)** y estrategia de búsqueda local en Cartagena.
- **Multicanalidad:** Web/PWA + WhatsApp + Meta Ads (1.5 km) + Google Search SEM + Volantes físicos QR (`utm_source=volante`) + Referidos (`?ref=telefono`).
- **Evaluador de Expansión a 2.0 km:** Valida 3 umbrales antes de ampliar cobertura:
  - Cumplimiento SLA $\ge$ 90% *(actual: 94.2%)* · Ocupación mensajeros $<$ 75% *(actual: 62.5%)* · Calificación $\ge$ 4.7/5.0 *(actual: 4.82)*.

> **Notas del expositor:**
> Destaca que ahora la tienda no solo mide el embudo interno, sino que es indexable en buscadores (SEO), medible en pauta de búsqueda (SEM) y respetuosa del consentimiento de datos.

---

<!-- Slide 14 -->
## 🔄 Flujo Operativo End-to-End

```mermaid
flowchart LR
    A[Cliente busca por texto o voz] --> B[Canasta + GPS Haversine + Consentimiento Habeas Data]
    B --> C[Valida servidor /api/orders.php y opcionalmente Wompi Sandbox]
    C --> D[Genera #EB y abre WhatsApp]
    D --> E[Admin asigna mensajero y empaque $800]
    E --> F[Repartidor entrega ≤ 45m y registra cobro]
    F --> G[Admin concilia caja y POS Loyverse sincroniza stock]
```

> **Notas del expositor:**
> Recorre el ciclo completo en menos de 45 minutos: desde el catálogo sin registro hasta la conciliación contable y la actualización de inventario en Loyverse.

---

<!-- Slide 15 -->
## 🚀 Demostración en Vivo y Conclusiones

### Arranque Inmediato del Sistema
```bash
php -S 127.0.0.1:8000 index.php
```

### Rutas Listas para Demo en Vivo
- **Catálogo Cliente & Wompi Sandbox:** `http://127.0.0.1:8000/`
- **Centro Legal (T&C, Habeas Data, Retracto, PQRS):** `http://127.0.0.1:8000/terminos` · `/privacidad` · `/retracto` · `/pqrs`
- **SEO Técnico:** `http://127.0.0.1:8000/robots.txt` · `http://127.0.0.1:8000/sitemap.xml`
- **Centro Operativo Admin:** `http://127.0.0.1:8000/admin/` *(PIN `1234`)*
- **Portal Repartidor:** `http://127.0.0.1:8000/courier/` *(PIN `1101`)*

### Conclusión
**Tienda Los Duques (EcommerceBoys)** entrega un ecosistema hiperlocal listo para operar: paridad de precios, cumplimiento legal en Colombia, pagos contra entrega y **Wompi Sandbox**, SEO/SEM, analítica avanzada y logística de última milla en Cartagena.

> **Notas del expositor:**
> Invita a la demo recorriendo: compra con cupón y Wompi Sandbox en el catálogo, revisión del apartado legal/PQRS, despacho en `/admin/` y entrega final en `/courier/`.
