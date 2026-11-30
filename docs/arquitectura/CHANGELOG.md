# Historial de Cambios (Changelog) — Tienda EcommerceBoys

Todas las modificaciones notables de este proyecto están documentadas en este archivo según los principios de [Keep a Changelog](https://keepachangelog.com/es-ES/1.0.0/) y versionado semántico [SemVer](https://semver.org/lang/es/).

---

## [1.2.0] — 2026-11-11

### Agregado (Implementación Completa de los 6 Pilares de Mejoras Estratégicas)

- **Pilar 1: UX & Conversión Móvil Hiperlocal:**
  - **PWA (Progressive Web App):** Creación de [`public/manifest.json`](../../public/manifest.json) y [`public/sw.js`](../../public/sw.js) con soporte offline, modo standalone, iconos adaptativos y Service Worker con caché inteligente (Cache-First para assets estáticos y Network-First para catálogo y precios).
  - **Autodetección Satelital GPS de Cobertura:** Integración de la API de Geolocalización del navegador y cálculo de distancia geodésica mediante la fórmula de Haversine con respecto a la tienda física en Pie de la Popa, Cartagena (Lat `10.4197`, Lng `-75.5356`). Selección automática de Zona Primaria (≤ 1.5 km, Envío GRATIS) o Zona Secundaria ($3.000 COP).
  - **Búsqueda por Voz (Web Speech API):** Botón con micrófono en la barra de búsqueda para dictado por voz en español colombiano (`es-CO`) y filtrado en tiempo real sin digitar.
  - **1-Click Reorder ("Repetir mi pedido anterior"):** Banner inteligente condicional en el catálogo que lee el último pedido almacenado en `localStorage` y permite cargarlo en la canasta con un solo toque.
  - **Canasta Persistente en `localStorage`:** Almacenamiento local automático de los artículos del carrito para no perder selecciones si el usuario cierra el navegador o cambia de aplicación.

- **Pilar 2: Operaciones y Logística en Tiempo Real:**
  - **Portal Web Exclusivo para Repartidores ([`courier/index.php`](../../courier/index.php)):** Aplicación móvil independiente para la flota de mensajeros (Carlos, Andrés y Luisa) optimizada para uso en motocicleta y bicicleta eléctrica.
  - **Autenticación Rápida por PIN de 4 Dígitos:** Acceso sin usuario ni contraseña mediante teclado numérico touch (PINs: Carlos `1101`, Andrés `2202`, Luisa `3303`).
  - **Navegación GPS Directa a Domicilio:** Botones de enlace profundo con Google Maps (`geo:` / `google.navigation`) y Waze (`waze://`) con un solo clic.
  - **Enlace de Contacto Inmediato:** Botón para chatear directamente por WhatsApp con el cliente que realizó la orden.
  - **Transición de Estados de Entrega:** Botones para marcar pedidos "En Camino (Tránsito)" y "Entregado con Éxito", con confirmación de recaudo (efectivo o comprobante Nequi).

- **Pilar 3: Fidelización y Retención Barrial:**
  - **Fiado Digital ("Mi Cuenta Vecino"):** Módulo de línea de crédito vecinal con cupos asignados y fechas fijas de corte quincenal (días 15 y 30 de cada mes). Pestaña en el admin con cuadernos de cuentas y enlaces directos para enviar estados de cuenta por WhatsApp.
  - **Suscripción a Canasta Básica Quincenal:** Opción en checkout para programar despachos automáticos los días 15 y 30 de cada mes sin necesidad de volver a pedir. Gestión y monitoreo de suscriptores activos en el panel administrativo.
  - **Programa de Referidos "Vecino Embajador":** Detección automática de códigos de referido en la URL (`?ref=telefono`), acreditando puntos al cliente que recomendó la tienda en el mensaje de WhatsApp.

- **Pilar 4: Arquitectura, Seguridad y Roles (RBAC):**
  - **Endpoint Webhook en Tiempo Real para Loyverse POS ([`api/loyverse-webhook.php`](../../api/loyverse-webhook.php)):** Receptor de eventos `inventory.updated` y `receipt.created` con validación de firma secreta, actualización instantánea de stock y semáforos de disponibilidad.
  - **Sistema de Roles y Control de Acceso:** Estructura de credenciales para Dueño (PIN `1234`), Cajero/Despachador (PIN `4321`) y Repartidores con permisos segmentados.
  - **Enrutador Raíz Inteligente ([`index.php`](../../index.php)):** Servidor unificado que resuelve peticiones para `/public`, `/admin`, `/courier`, `/api` y los recursos `/manifest.json` y `/sw.js`.

- **Pilar 5: Analítica Avanzada y Medición:**
  - **Meta Conversions API (CAPI Server-Side):** Despachador de eventos de servidor en [`class-meta-ads-qr.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-meta-ads-qr.php) con deduplicación de eventos (`event_id`), hash SHA-256 de números telefónicos y resiliencia ante bloqueadores de anuncios.
  - **Matriz de Segmentación RFM (Pestaña Admin):** Clasificación del padrón de 392 clientes en 4 segmentos estratégicos (Campeones ⭐, Leales Quincenales, En Riesgo de Abandono ⚠️, Nuevos Clientes) con playbooks de acción y botones para disparar campañas de WhatsApp Business.

- **Pilar 6: Cumplimiento Legal y Normativo en Colombia:**
  - **Habeas Data (Ley 1581 de 2012):** Checkbox obligatorio en el checkout para consentimiento explícito del cliente sobre el tratamiento de datos personales de contacto para coordinar la entrega.
  - **Estatuto del Consumidor (Ley 1480 de 2011):** Integración de cláusulas sobre términos de garantía, cambio de productos perecederos averiados y derecho de retracto en pedidos por catálogo digital.

---

## [1.1.0] — 2026-11-10

### Agregado (Expansión de Catálogo e Inventario Digital)
- **Expansión del Catálogo a 40 Artículos con Especificaciones Completas:** Incorporación de 40 productos de consumo masivo para la canasta familiar y combos de ahorro, clasificados en las 5 categorías oficiales de la tienda.
- **Especificaciones Técnicas por Artículo:** Cada uno de los 40 productos incluye código de barras EAN-13 (para lector Loyverse POS), SKU, marca, presentación comercial, peso/volumen neto, condición de conservación/almacenamiento, lugar de origen y descripción detallada.
- **Módulo y Vista Administrativa para Creación de Artículos ([`admin/nuevo-producto.php`](../../admin/nuevo-producto.php)):**
  - Interfaz integral para el tendero y administradores con validación en tiempo real de paridad de precios (precio web vs mostrador Loyverse POS con botón de auto-igualación).
  - Autogeneración de códigos SKU correlativos y códigos de barras EAN-13 para pistolas ópticas.
  - Soporte completo para Combos Familiares con cálculo automático de porcentaje de ahorro y lista de ítems.
  - Vista previa en vivo del diseño en catálogo móvil smartphone (tarjeta, badges de stock y precios).
  - Control de existencias con semáforo de disponibilidad y persistencia instantánea en `data/store_data.json`.
- **Garantía de Existencias (Stock ≥ 30 unidades c/u):** Todos los 40 productos cuentan con existencias verificadas de mínimo 30 unidades (rango de 30 a 80 unidades, totalizando 1.745 unidades disponibles en el inventario digital) con semáforos de stock en estado 100% disponible.
- **Paridad de Precios con Mostrador (HU04):** Todos los 40 productos cuentan con paridad exacta entre el precio exhibido en el catálogo online y el precio de caja física en Loyverse POS.

---

## [1.0.0] — 2026-11-10

### Agregado (Sprint 4: Business Intelligence, Fidelización y Expansión)
- **[HU10] Trazabilidad y Conciliación Diaria de Caja:** Módulo [`class-order-reconciliation.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-order-reconciliation.php) para cuadre de caja diario entre efectivo físico entregado por mensajeros y transferencias verificadas en Nequi, con desglose individual por mensajero aliado y control de pedidos pendientes.
- **[HU19] Tablero Mensual de KPIs:** Módulo ejecutivo en tiempo real con tarjetas de métricas para ventas totales ($14.850.000 COP), volumen mensual (392 pedidos), ticket promedio (AOV $37.882 COP), tasa de cumplimiento SLA ≤ 45 min (94.2%), deducción de empaques ($313.600 COP) y retención barrial (46.5%).
- **[HU20] Optimización del Embudo de Conversión GA4:** Medición de comercio electrónico mejorado con 5 etapas (`view_item_list`, `view_item`, `add_to_cart`, `begin_checkout`, `purchase_whatsapp`), tasas de abandono entre pasos y recomendaciones automáticas de optimización de conversión.
- **[HU18] Programa de Puntos por WhatsApp:** Motor de lealtad con acumulación de 1 punto por cada $1.000 COP en compras, consulta interactiva de saldo por número de celular y catálogo de recompensas canjeables ($1.500, $3.500 y $8.000 COP de descuento).
- **[HU21] Evaluador de Criterios de Expansión del Radio a 2.0 km:** Simulador con controles deslizantes dinámicos para cumplimiento de SLA (umbral ≥ 90%), ocupación de mensajeros en horas pico (umbral < 75%) y satisfacción del cliente (umbral ≥ 4.7/5.0), con semáforo de viabilidad (`LISTO_PARA_EXPANSION`, `EN_OBSERVACION`, `NO_APTO`).

---

## [0.4.0] — 2026-11-10

### Agregado (Sprint 3: Logística Aliada, Cupones y Pauta Hiperlocal)
- **[HU12] Despacho Zona Secundaria ($3.000 COP):** Módulo de tarifación plana de $3.000 COP para barrios contiguos (El Prado, Bellavista, San Francisco, Lucero, Rebolo) en radio de 1.5 a 2.5 km con tiempo estimado de 45 a 60 min.
- **[HU13] Red de 3 Mensajeros Aliados Independientes:** Gestión de flota para Carlos Morales (Moto Yamaha YBR), Andrés Rodríguez (Moto Boxer CT 100) y Luisa Pérez (Bicicleta Eléctrica), con asignación de pedidos en un clic y generación de hojas de ruta enviadas directamente a sus celulares por WhatsApp.
- **[HU14] Empaques Estandarizados ($800/pedido):** Registro contable automático del costo de empaque unitario ($800 COP) por pedido sin sobrecargo al cliente y checklist operativo obligatorio de embalaje (separación alimentos/aseo, protección de frágiles y sellado).
- **[HU15] Meta Ads Geolocalizado (Radio 1.5 km):** Snippet del Pixel de Meta integrado en el catálogo con eventos estándar (`PageView`, `AddToCart`, `Purchase`) y especificación técnica de campañas geocercadas en radio de 1.5 km alrededor de la tienda física en Pie de la Popa, Cartagena.
- **[HU16] Volantes con Código QR en el Barrio:** Generador de volantes físicos tamaño media carta listos para imprimir con código QR de alta resolución, parámetros de trazabilidad UTM (`utm_source=volante&utm_medium=offline_qr&utm_campaign=barrio_los_andes`) y promoción destacada.
- **[HU17] Incentivo de $5.000 en Primera Compra:** Motor de cupones con el código `PRIMERACOMPRA5K` (o `BIENVENIDA5K`), aplicando -$5.000 COP de descuento en compras mínimas de $25.000 COP con validación en tiempo real en la canasta.

---

## [0.3.0] — 2026-11-10

### Agregado (Sprint 2: Pedidos por WhatsApp, Pagos Contra Entrega y Despacho Express)
- **[HU06] Pedido por WhatsApp desde el Catálogo:** Generador de URL codificada para WhatsApp (`https://wa.me/{numero}`) que compila el pedido estructurado con ID correlativo, desglose de productos, cantidades, subtotales, método de pago, dirección y notas.
- **[HU07] Confirmación del Pedido:** Pantalla y modal de confirmación con código de seguimiento único alfanumérico (formato `#EB-YYMM-XXX`) y estado operativo del pedido.
- **[HU08] Pasarelas Contra Entrega (Efectivo & Nequi):** Selector de método de pago al recibir. Incluye calculadora interactiva de cambio para pagos en efectivo ("¿Con cuánto vas a pagar?") y despliegue de datos de transferencia Nequi (número oficial de la tienda 300 123 4567 y verificación de comprobante al entregar).
- **[HU09] 5 Plantillas de Respuesta Automática WhatsApp Business:** Biblioteca de mensajes rápidos para las 5 etapas del pedido (T1: Recibido y en preparación, T2: Mensajero asignado, T3: En camino, T4: En puerta con cambio listo, T5: Completado y calificación).
- **[HU11] Despacho Zona Primaria ≤ 45 min:** Regla de despacho gratuito para barrios en radio ≤ 1.5 km (Pie de la Popa, Manga, Getsemaní, Torices, Lo Amador, El Espinal) y monitor de tiempo con barra de progreso SLA de 45 minutos.

---

## [0.2.0] — 2026-11-03

### Agregado (Sprint 1: Catálogo Mobile-First y POS Loyverse)
- **[HU01] Conector Loyverse POS e Inventario Digital:** Integración API con Loyverse POS para sincronización bidireccional de existencias físicas en el mostrador vs catálogo online.
- **[HU02] Catálogo Web Mobile-First:** Interfaz web ligera construida en HTML5/CSS3/Vanilla JS sin dependencias pesadas, optimizada para smartphones con tiempo de carga inferior a 2 segundos en redes 3G/4G.
- **[HU04] Paridad de Precios con el Mostrador:** Motor de verificación periódica que audita y garantiza paridad exacta entre los precios mostrados en el catálogo digital y los precios de caja física en Loyverse POS.
- **[HU03] Categorías y Combos Familiares:** Estructuración de 5 categorías comerciales (Abarrotes, Lácteos, Bebidas, Aseo y Combos) y lanzamiento de combos de ahorro (*Combo Desayuno Familiar*, *Combo Almuerzo Casero*, *Combo Aseo Impecable*) con etiquetas de porcentaje de ahorro.
- **[HU05] Sincronización de Disponibilidad:** Semáforos de stock en tiempo real (`Disponible`, `¡Últimas X unidades!` para stock ≤ 3, y `Agotado` con bloqueo de adición al carrito).

---

## [0.1.0] — 2026-10-05

### Agregado (Commit Inicial `bb06340`)
- **Autor:** Alberto Galvis (`AlbertG70`)
- **Infraestructura Base:** Orquestación con `docker-compose.yml` de WordPress (`wordpress:php8.3-apache`), MariaDB 11, phpMyAdmin y perfil opcional de túnel Cloudflare.
- **Configuración de Entorno:** Archivo `uploads.ini` para límites de subida de archivos PHP (64M) y `.devcontainer/devcontainer.json` para ejecución en GitHub Codespaces.
- **Documentación Inicial:** `README.md` con instrucciones preliminares de la plantilla de clase de Comercio Electrónico.
