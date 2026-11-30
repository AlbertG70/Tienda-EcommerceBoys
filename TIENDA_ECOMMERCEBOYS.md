# 🛒 Tienda Los Duques — EcommerceBoys

> **Ecosistema de Comercio Electrónico Hiperlocal y Domicilios Express por WhatsApp**  
> **Razón Social:** Tienda Los Duques S.A.S. · **NIT:** `901.845.320-4`  
> **Ubicación:** Calle 29D # 21 - 45, Barrio Pie de la Popa, Cartagena, Bolívar, Colombia  
>
> ⚠️ **Aviso de Simulación:** Todos los datos comerciales, legales, financieros, operativos y de contacto incluidos en este proyecto (razón social, NIT, dirección, números de WhatsApp/Nequi, clientes, mensajeros, métricas de ventas/KPIs, PINs de acceso y transacciones en **Wompi Sandbox**) son **ficticios y de carácter ilustrativo**, creados exclusivamente con fines académicos y de simulación.

---

## 1. Definición de la Tienda

**Tienda Los Duques (EcommerceBoys)** es una plataforma web progresiva (**PWA**) de comercio electrónico hiperlocal diseñada para digitalizar la operación integral de una tienda de barrio colombiana, conservando la cercanía vecinal y eliminando las barreras de las aplicaciones tradicionales de domicilios.

El sistema permite que los vecinos realicen sus compras diarias de despensa, lácteos, bebidas, aseo, farmacia básica y combos familiares **sin necesidad de crear cuentas ni contraseñas**, garantizando el **mismo precio del mostrador físico** (paridad 100% sincronizada con **Loyverse POS**), entregas express en **≤ 45 minutos** en cobertura primaria y cierre de pedido directo por **WhatsApp** o pago en línea mediante **Wompi Sandbox**.

### Propuesta de Valor
- **Cero fricción para el cliente:** Catálogo móvil ligero instalable como app, identificado únicamente con nombre, dirección y número de WhatsApp.
- **Paridad total de precios:** Sin sobrecostos frente al punto de venta físico (`price == counter_price`).
- **Operación de extremo a extremo:** Integra en un mismo repositorio la tienda pública, el centro de control administrativo, el portal móvil de repartidores, webhooks POS/pagos y analítica de negocio.

---

## 2. Características Principales

### 🛍️ Catálogo Digital & Experiencia de Compra (PWA)
- **71 productos verificados en 6 categorías:** *Abarrotes & Despensa* (28), *Lácteos & Huevos* (11), *Bebidas & Snacks* (11), *Farmacia & Botiquín* (10), *Aseo & Limpieza* (6) y *Combos Familiares* (5) con cálculo automático de ahorro.
- **Instalable y ligera (PWA):** Soporte offline y caché inteligente mediante `manifest.json` y Service Worker (`sw.js`).
- **Búsqueda por texto y por voz:** Filtrado instantáneo y dictado por voz (`Web Speech API` en español colombiano `es-CO`).
- **Canasta persistente y *1-Click Reorder*:** Guarda el carrito y el último pedido en `localStorage` para repetir compras con un toque.
- **Semáforo de stock en tiempo real:** Estados *Disponible*, *¡Últimas unidades!* y *Agotado*, respaldados por códigos **SKU** y **EAN-13**.

### 💳 Checkout Validado en Servidor & Medios de Pago
- **Validación server-side (`POST /api/orders.php`):** Recalcula precios, tarifa de envío, cupones, cupo de crédito y genera un identificador único de pedido (`#EB-YYMM-XXX`).
- **4 modalidades de pago:**
  1. **Efectivo contra entrega:** Con calculadora de cambio exacto para el mensajero.
  2. **Nequi contra entrega:** Transferencia al número oficial de la tienda (`300 123 4567`) validada al entregar.
  3. **Fiado Digital (*Mi Cuenta Vecino*):** Línea de crédito vecinal autorizada con corte quincenal los días 15 y 30.
  4. **Wompi Sandbox (pago anticipado):** Simulación de pago en línea (Tarjeta, Nequi, PSE y Bancolombia) con firma criptográfica SHA-256 y webhook (`api/wompi-webhook.php`).

### 🛵 Logística Hiperlocal & Portal de Repartidores
- **Geolocalización GPS (Fórmula de Haversine):** Calcula automáticamente la distancia desde la sede en Pie de la Popa (`10.4197, -75.5356`):
  - **Zona Primaria (≤ 1.5 km):** Envío **GRATIS** y promesa de entrega **≤ 45 minutos**.
  - **Zona Secundaria (1.5 – 2.5 km):** Tarifa plana de **\$3.000 COP** (45 – 60 minutos).
- **Flota de 3 mensajeros aliados (datos simulados):** Carlos Morales, Andrés Rodríguez y Luisa Pérez, con portal móvil dedicado (`/courier/`) protegido por PIN, enlaces directos a **Google Maps / Waze**, chat **WhatsApp** con el cliente, validación de comprobantes Nequi y control de estados (*En Camino* / *Entregado*).
- **Empaque estandarizado:** Checklist de embalaje seguro (\$800 COP internos por pedido sin recargo al cliente).

### 🖥️ Centro de Control Operativo (`/admin/`) & Sincronización POS
- **Panel administrativo de 8 pestañas:** Despacho Express y monitoreo de SLA, Conciliación diaria de caja (Efectivo, Nequi, Wompi y Fiado), Paridad con **Loyverse POS**, Plantillas WhatsApp Business (`T1`–`T5`), KPIs y GA4, Marketing (Meta Ads, SEM y Volantes QR), Matriz RFM y Fiado Digital / Suscripciones quincenales.
- **Creador de artículos (`/admin/nuevo-producto.php`):** Alta de productos y combos con autogeneración de SKU y EAN-13 y vista previa móvil en vivo.
- **Webhook Loyverse POS (`/api/loyverse-webhook.php`):** Actualización de inventario en tiempo real ante eventos `inventory.updated` y `receipt.created`.

### 📈 Fidelización, Analítica, SEO/SEM & Cumplimiento Legal
- **Fidelización:** Cupón de bienvenida `PRIMERACOMPRA5K` (\$5.000 COP de descuento en pedidos desde \$25.000 COP), programa de puntos por WhatsApp (1 punto por cada \$1.000 COP), referidos (`?ref=telefono`) y suscripción a canasta básica quincenal.
- **Analítica y privacidad:** Google Analytics 4 (*Enhanced Ecommerce* + Measurement Protocol v2) con **Google Consent Mode v2**, **Meta Pixel & Conversions API (CAPI)** con hash SHA-256, y conversión **Google Ads (`AW-`)**.
- **SEO Técnico:** Rutas `/robots.txt`, `/sitemap.xml`, etiquetas Open Graph, canonicals y datos estructurados **JSON-LD** (`GroceryStore` y `Product`).
- **Cumplimiento Legal Colombia:** Centro legal dedicado (`/terminos`, `/privacidad`, `/retracto`, `/pqrs`) alineado con la **Ley 1480 de 2011** (Estatuto del Consumidor), **Ley 1581 de 2012** (Habeas Data y derechos ARCO) y **Ley 527 de 1999**, con radicador oficial de solicitudes (`#PQRS-...`) y enlace a la **SIC**.

---

## 3. Enlaces de la Tienda

> **Nota sobre despliegue público y simulación:** El proyecto está configurado para despliegue en **Railway** (`railway.toml`, `Dockerfile`, `entrypoint.sh`) y contenedores **Docker** (`docker-compose.yml`), pero la URL pública de producción no se encuentra almacenada en el repositorio. Si ya cuentas con el dominio asignado en Railway, reemplaza el marcador de la primera fila. Los PINs y datos de acceso mostrados abajo corresponden a credenciales de prueba para simulación.

| Recurso / Interfaz | Enlace | Descripción / Acceso |
| :--- | :--- | :--- |
| **Tienda en Producción (Railway)** | `https://<tu-dominio>.up.railway.app/` *(pendiente por asignar URL pública)* | Sitio desplegado mediante `Dockerfile` y `railway.toml` |
| **Repositorio en GitHub** | [https://github.com/AlbertG70/Tienda-EcommerceBoys](https://github.com/AlbertG70/Tienda-EcommerceBoys) | Código fuente, documentación y backlog del proyecto |
| **Catálogo Web & PWA (PHP local)** | `http://127.0.0.1:8000/` | Ejecutando `php -S 127.0.0.1:8000 index.php` |
| **Catálogo Web (Docker Compose)** | `http://localhost:8080/` | Ejecutando `docker compose up -d` |
| **Centro de Control Admin** | `http://127.0.0.1:8000/admin/` | Acceso por PIN (`dueno`: `1234` / `cajero`: `4321`) |
| **Portal Móvil de Repartidores** | `http://127.0.0.1:8000/courier/` | Acceso por PIN (`1101`, `2202`, `3303`) |
| **Centro Legal y PQRS** | `http://127.0.0.1:8000/terminos` · `/privacidad` · `/retracto` · `/pqrs` | Términos, Habeas Data, Derecho de Retracto y radicación PQRS |

---

## 4. Integrantes del Equipo (**EcommerceBoys Team**)

Equipo responsable de la planificación ágil (Scrum — 4 Sprints + Iteración de Cierre, 24 Historias de Usuario y 132 Puntos de Historia) y desarrollo de la plataforma:

| # | Integrante | Participación / Historias de Usuario Asignadas (`SPRINT_BACKLOG.md`) |
| :---: | :--- | :--- |
| 1 | **Alberto Galvis** (`AlbertG70`) | Líder Técnico y PO — Arquitectura `index.php`, `store_data.json`, `admin/index.php`, `nuevo-producto.php`, `security.php`, `HU01` (Loyverse POS), `HU06` (Pedido WhatsApp), `HU08` (Pagos/Wompi), `HU17` (Cupón primera compra), `HU18` (Puntos), `HU19` (Tablero KPIs), `HU21` (Expansión 2.0 km) |
| 2 | **Anthony García** | Scrum Master y Frontend — Control de `SPRINT_BACKLOG.md`, catálogo `public/index.php` y `catalog.css`/`js`, PWA (`manifest.json`, `sw.js`), `HU02` (Catálogo Mobile-First), `HU05` (Semáforos de stock), `HU10` (Conciliación de caja), `HU15` (Meta Ads/CAPI), `HU16` (Volantes QR), `HU20` (Embudo GA4) |
| 3 | **Jerónimo Duque** | Desarrollador Frontend / Módulo Courier y Estilos — `courier/index.php`, `courier.css`, `admin.css`, diseño responsivo, `HU03` (Categorías y combos), `HU11` (Despacho Zona Primaria), `HU12` (Zona Secundaria), `HU13` (Flota de mensajeros), `HU14` (Empaques estandarizados) |
| 4 | **Sebastián Salom** | Analista QA y Documentación — `PRODUCT_BACKLOG.md`, `README.md`, `CHANGELOG.md`, inventario y pruebas funcionales, `HU04` (Paridad de precios), `HU07` (Confirmación `#EB`), `HU09` (Plantillas WhatsApp), validación de flujos y cumplimiento |

> La iteración de cierre (`HU22` Centro Legal CE/Habeas Data, `HU23` Seguridad de Checkout & Wompi Sandbox, y `HU24` SEO técnico/SEM) y el rediseño visual fueron ejecutados por el **Equipo EcommerceBoys** (Alberto Galvis, Anthony García, Jerónimo Duque y Sebastián Salom).
