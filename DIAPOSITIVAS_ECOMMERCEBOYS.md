---
title: Tienda EcommerceBoys — Presentación del Proyecto
description: Estructura en Markdown lista para generar diapositivas (Marp, Slidev, Gamma, Canva o PowerPoint)
---

# 🛒 Tienda EcommerceBoys
## Comercio Electrónico Hiperlocal & Domicilios Express por WhatsApp

- **Contexto:** Tienda de barrio digitalizada (Barrio Pie de la Popa, Cartagena, Colombia)
- **Propuesta Central:** Mercado cotidiano a domicilio en **$\le$ 45 minutos**, al **mismo precio del mostrador** y sin fricción de pago
- **Equipo:** EcommerceBoys Team

> **Notas del expositor:**
> Saluda a la audiencia y presenta el proyecto como una solución real pensada para modernizar la tienda de barrio colombiana sin hacerle perder su esencia comunitaria ni cargarla de costos tecnológicos complejos.

---

## 🎯 El Problema y la Oportunidad

### Retos de la Tienda Tradicional
- Pérdida de ventas frente a grandes superficies y apps de domicilios con altas comisiones.
- Clientes que prefieren escribir por chat o pedir sin registrarse con contraseñas ni tarjetas.
- Desfase entre el inventario físico del mostrador y lo que se ofrece digitalmente.

### Nuestra Solución
- **Catálogo web móvil instalable (PWA)** conectado al punto de venta (**Loyverse POS**).
- **Cierre de compra directo por WhatsApp** con mensaje estructurado automático.
- **Operación logística propia** con mensajeros aliados del barrio.

> **Notas del expositor:**
> Explica que el vecino promedio no quiere descargar una app pesada ni crear cuentas largas; quiere ver qué hay disponible hoy, al precio real de la tienda, y recibirlo rápido pagando en la puerta.

---

## 💡 Propuesta de Valor Hiperlocal

| Pilar | Promesa al Cliente | Mecanismo Implementado |
| :--- | :--- | :--- |
| ⚡ **Velocidad** | Entrega en **$\le$ 45 min** | Cobertura Zona Primaria ($\le$ 1.5 km) con **envío GRATIS** |
| ⚖️ **Transparencia** | **100% Paridad** de precios | Mismo valor web y caja física (`price == counter_price`) |
| 💵 **Flexibilidad** | **Pago contra entrega** | Efectivo (con cambio exacto), Nequi o **Fiado Digital** |
| 📱 **Accesibilidad** | **Sin registro ni fricción** | PWA ligera + búsqueda por texto y voz + carrito persistente |

> **Notas del expositor:**
> Resalta especialmente la paridad de precios: a diferencia de las apps de terceros que suben precios entre 15% y 30%, aquí el cliente paga exactamente lo mismo que en el mostrador.

---

## 📅 Metodología Ágil y Alcance (Scrum)

- **Estructura:** 4 Sprints de 5 días hábiles cada uno
- **Alcance Total:** **21 Historias de Usuario (HU01–HU21)** | **116 Puntos Fibonacci** (29 pts/sprint)

### Las 5 Épicas del Proyecto
1. **E1 — Catálogo e Inventario Digital:** POS Loyverse, paridad de precios, combos y disponibilidad.
2. **E2 — Pedidos y Pagos por WhatsApp:** Checkout conversacional, confirmación, pagos y conciliación.
3. **E3 — Logística y Entregas Locales:** Zonas (Primaria gratis / Secundaria \$3.000), 3 mensajeros y empaques (\$800).
4. **E4 — Adquisición y Fidelización:** Meta Ads 1.5 km, volantes QR, cupón \$5.000 y puntos por WhatsApp.
5. **E5 — Analítica y Crecimiento:** Embudo GA4, tablero mensual de KPIs y modelo de expansión a 2.0 km.

> **Notas del expositor:**
> Destaca que el sistema no se quedó en un catálogo básico: cubrió desde la base del inventario hasta la logística, las finanzas diarias y la analítica de crecimiento.

---

## ⚙️ Arquitectura Técnica y Stack Tecnológico

**Arquitectura Dual:** Ejecución autónoma inmediata con PHP 8.x + JSON o despliegue en contenedores Docker con WordPress y MariaDB.

- **Enrutador Raíz (`index.php`):** Despacha catálogo, admin, repartidores, webhook API y archivos PWA.
- **Núcleo de Negocio (`ecommerceboys-store`):** Plugin OOP en PHP con **10 clases modulares** independientes (compatible con WordPress mediante `[ecommerceboys_catalog]` y modo *standalone*).
- **Frontend Mobile-First + PWA:** HTML5, CSS3, Vanilla JS, `manifest.json` y Service Worker (`sw.js` con caché inteligente).
- **Base de Datos Operativa (`data/store_data.json`):** Catálogo, categorías, pedidos, repartidores, KPIs, RFM y cuentas vecinas.
- **Contenedores (`docker-compose.yml`):** MariaDB 11, WordPress PHP 8.3, phpMyAdmin y Cloudflare Tunnel.

> **Notas del expositor:**
> Señala la ventaja práctica de esta arquitectura: el proyecto corre al instante con un solo comando PHP sin depender de internet o servidores externos para pruebas, pero mantiene compatibilidad total con WordPress y Docker.

---

## 🗂️ Mapa del Proyecto y Puntos de Entrada

```text
Tienda-EcommerceBoys/
├── index.php                    -> Enrutador maestro
├── public/                      -> Catálogo Cliente & PWA  ( / )
├── admin/                       -> Centro Operativo        ( /admin/ )
│   └── nuevo-producto.php       -> Creador de Artículos    ( /admin/nuevo-producto.php )
├── courier/                     -> Portal Repartidores     ( /courier/ )
├── api/loyverse-webhook.php     -> Webhook POS en vivo     ( /api/loyverse-webhook.php )
├── data/store_data.json         -> Base de datos maestra
└── wp-content/plugins/          -> 10 módulos OOP de lógica comercial
```

> **Notas del expositor:**
> Muestra cómo cada actor del negocio tiene su propia interfaz y ruta dedicada dentro del mismo repositorio organizado.

---

## 🧠 Módulos del Núcleo Backend (10 Clases PHP)

| Módulo | Responsabilidad Principal |
| :--- | :--- |
| `class-loyverse-pos.php` | Sincronización de stock, auditoría de paridad y semáforo de existencias |
| `class-family-combos.php` | Gestión de combos familiares y cálculo automático de ahorro |
| `class-whatsapp-order.php` | Generación de pedido `wa.me`, ID `#EB` y 5 plantillas automáticas |
| `class-payment-cod-nequi.php` | Validación de pago en efectivo (vueltas) y transferencia Nequi |
| `class-shipping-zones.php` | Tarifas por zona (Gratis / \$3.000 COP) y verificación SLA 45 min |
| `class-courier-dispatch.php` | Flota de 3 mensajeros, hojas de ruta WhatsApp y checklist empaque (\$800) |
| `class-marketing-coupons.php` | Cupón `PRIMERACOMPRA5K` y programa de puntos (1 pt / \$1.000 COP) |
| `class-meta-ads-qr.php` | Pixel de Meta, Meta CAPI (SHA-256), pauta 1.5 km y volantes QR UTM |
| `class-order-reconciliation.php` | Cuadre diario de caja (Efectivo vs Nequi) por pedido y repartidor |
| `class-kpi-analytics.php` | KPIs mensuales, embudo GA4 de 5 etapas y simulador de expansión 2.0 km |

> **Notas del expositor:**
> Enfatiza la separación de responsabilidades: toda la lógica crítica del negocio está modularizada en clases reutilizables y fáciles de mantener.

---

## 📱 Experiencia del Cliente — Catálogo & PWA

- **Instalable como App (PWA):** Modo pantalla completa (*standalone*) y carga veloz offline/online vía Service Worker.
- **Búsqueda Omnicanal:** Filtrado instantáneo por texto y **Búsqueda por Voz** (`Web Speech API` en español colombiano `es-CO`).
- **Tarjetas con Información Clara:** Imagen real del empaque, marca, unidad, stock exacto, semáforo de disponibilidad y sello *"✓ Precio mostrador"*.
- **Canasta Persistente y *1-Click Reorder*:** Carrito guardado en `localStorage` y botón rápido para repetir el último pedido habitual con un toque.
- **Consulta de Puntos:** Modal interactivo donde el cliente digita su celular y consulta puntos acumulados y premios canjeables.

> **Notas del expositor:**
> La función de búsqueda por voz y el botón de repetir el último pedido están diseñados pensando en personas mayores o clientes ocupados que hacen mercado recurrente.

---

## 📍 Checkout Inteligente, GPS y Pagos

### Cobertura Satelital Automática
- Calcula la distancia geodésica (**fórmula de Haversine**) desde el celular del cliente hasta la tienda (`10.4197, -75.5356`, Pie de la Popa, Cartagena).
- Asigna **Zona Primaria** ($\le$ 1.5 km, Envío GRATIS) o **Zona Secundaria** (1.5–2.5 km, \$3.000 COP).

### Incentivos, Recurrencia y Pagos
- **Cupón de Bienvenida:** `PRIMERACOMPRA5K` (-\$5.000 COP en compras $\ge$ \$25.000 COP).
- **Canasta Básica Quincenal:** Suscripción para entregas programadas los días **15 y 30**.
- **Pagos al Recibir:** Efectivo (calcula cambio), Nequi (`3001234567`) o **Fiado Digital** (*Cuenta Vecino*).
- **Cumplimiento Legal:** Consentimiento obligatorio de **Ley 1581/2012 (Habeas Data)** y **Ley 1480/2011 (Estatuto del Consumidor)**.

> **Notas del expositor:**
> Recalca que el formulario de checkout termina abriendo WhatsApp con el ticket ya estructurado, evitando errores al dictar direcciones, notas o billetes para el cambio.

---

## 📦 Inventario Real y Sincronización POS

### Catálogo Actual Verificado: **71 Productos en 6 Categorías**
- **Abarrotes & Despensa:** 28 productos
- **Lácteos & Huevos:** 11 productos
- **Bebidas & Snacks:** 11 productos
- **Farmacia & Botiquín 💊:** 10 productos (fármacos pequeños y primeros auxilios)
- **Aseo & Limpieza:** 6 productos
- **Combos Familiares ⭐:** 5 productos de ahorro en mercado

### Garantía Técnica de Datos
- **Existencias $\ge$ 30 unidades** por producto, códigos **SKU** y **EAN-13**, marca, peso/volumen, conservación e imágenes reales locales.
- **Webhook en Tiempo Real (`/api/loyverse-webhook.php`):** Escucha eventos `inventory.updated` y `receipt.created` desde Loyverse POS para actualizar stock y semáforos al instante.

> **Notas del expositor:**
> Destaca que el catálogo incluye desde víveres en múltiples presentaciones hasta botiquín básico, con fotografías reales almacenadas localmente para carga rápida.

---

## 🖥️ Centro de Control Operativo — Panel Admin (`/admin/`)

Consola integral con **8 pestañas tácticas** para el tendero:
1. **Despacho Express (SLA 45m):** Cola en vivo, semáforos de tiempo, asignación de mensajero y checklist de empaque (\$800 COP).
2. **Conciliación Diaria de Caja:** Cuadre de efectivo y Nequi discriminado por pedido y repartidor.
3. **POS Loyverse & Paridad:** Estado de sincronización y auditoría de precios web vs. mostrador.
4. **Plantillas WhatsApp Business:** 5 mensajes predefinidos por etapa del pedido.
5. **KPIs & Embudo GA4:** Ventas (\$14.850.000 COP), 392 pedidos, ticket promedio (\$37.882 COP), SLA (94.2%) y conversión.
6. **Volantes QR, Meta Ads & Expansión:** Material imprimible con QR UTM y **simulador interactivo de expansión a 2.0 km**.
7. **Matriz RFM & Retención:** Segmentación en *Campeones* (64), *Leales* (142), *En Riesgo* (48) y *Nuevos* (138).
8. **Fiado Digital & Suscripciones:** Libreta digital de cupos/saldos quincenales y hogares suscritos.

➕ **Creador de Artículos (`/admin/nuevo-producto.php`):** Alta rápida con autogeneración SKU/EAN-13, cálculo de combos y **vista previa móvil en vivo**.

> **Notas del expositor:**
> Este panel convierte al tendero en gerente de su operación: puede despachar pedidos, cuadrar caja al final del día y decidir si está listo para crecer geográficamente con datos reales.

---

## 🛵 Portal Móvil de Repartidores (`/courier/`)

Diseñado para uso ágil en motocicleta o bicicleta eléctrica por la **flota de 3 mensajeros aliados** (Carlos Morales, Andrés Rodríguez y Luisa Pérez):

- **Vista por Mensajero:** Filtrado de encomiendas asignadas y disponibles.
- **Cobro Exacto en Puerta:** Muestra el valor total a recaudar y resalta en rojo el **cambio exacto** que debe llevar en efectivo o la verificación de Nequi.
- **Navegación y Contacto en 1 Clic:** Enlaces profundos a **Google Maps / Waze** y chat directo por **WhatsApp con el cliente**.
- **Control de Entrega:** Cambio de estado a *"En Camino"* y modal de cierre para marcar *"Entregado"* y registrar el comprobante Nequi.

> **Notas del expositor:**
> El repartidor no necesita instalar software adicional ni recibir listas confusas por papel: abre su portal móvil en el navegador y tiene mapa, notas y cobro en un solo lugar.

---

## 📊 Analítica, Fidelización y Crecimiento

- **Medición Dual (Cliente + Servidor):** Eventos **GA4 Enhanced Ecommerce** (`view_item_list`, `add_to_cart`, `begin_checkout`, `purchase`) + **Meta Pixel** y **Meta Conversions API (CAPI)** con hash **SHA-256** de teléfonos.
- **Adquisición Hiperlocal:** Campañas Meta Ads en radio de 1.5 km + volantes físicos con QR rastreable (`utm_source=volante`).
- **Programa Vecino Embajador:** Atribución de referidos por URL (`?ref=telefono`) para sumar puntos por recomendación.
- **Evaluador de Expansión a 2.0 km:** Valida 3 umbrales objetivos antes de ampliar zona:
  - Cumplimiento SLA $\ge$ 90% *(actual: 94.2%)*
  - Ocupación de mensajeros en hora pico $<$ 75% *(actual: 62.5%)*
  - Calificación del cliente $\ge$ 4.7 / 5.0 *(actual: 4.82)*

> **Notas del expositor:**
> Explica que el crecimiento del radio de entrega no se hace a ciegas: el sistema verifica matemáticamente que la flota pueda mantener el servicio antes de abrir nuevos barrios.

---

## 🔄 Flujo Operativo End-to-End

```mermaid
flowchart LR
    A[Cliente busca por texto, voz o categoría] --> B[Canasta persistente + GPS Haversine]
    B --> C[Genera orden #EB y envía por WhatsApp]
    C --> D[Admin asigna mensajero y valida empaque $800]
    D --> E[Repartidor navega en Maps y entrega ≤ 45 min]
    E --> F[Cobra Efectivo/Nequi y confirma en Portal Courier]
    F --> G[Admin concilia caja y POS Loyverse sincroniza stock]
```

> **Notas del expositor:**
> Recorre este diagrama de izquierda a derecha resumiendo cómo se conectan las 4 piezas del sistema (Cliente, WhatsApp, Admin/POS y Repartidor) en menos de 45 minutos.

---

## 🚀 Demostración en Vivo y Conclusiones

### Arranque Inmediato del Sistema
```bash
php -S 127.0.0.1:8000 index.php
```

### Rutas Listas para Demo en Vivo
- **Tienda Cliente:** `http://127.0.0.1:8000/`
- **Centro Operativo Admin:** `http://127.0.0.1:8000/admin/`
- **Añadir Producto:** `http://127.0.0.1:8000/admin/nuevo-producto.php`
- **Portal Repartidor:** `http://127.0.0.1:8000/courier/`
- **Webhook POS:** `http://127.0.0.1:8000/api/loyverse-webhook.php`

### Conclusión
**Tienda EcommerceBoys** demuestra que una tienda de barrio puede competir digitalmente con tecnología ligera, paridad de precios, logística controlada y analítica de nivel profesional.

> **Notas del expositor:**
> Cierra invitando a ver la demostración en vivo recorriendo primero la compra como cliente, luego la gestión en el Admin y finalmente el cierre en el Portal de Repartidores.
