# Registro de Cambios en Implementación y Planificados — Tienda EcommerceBoys

> **Última actualización:** 28 de noviembre de 2026  
> **Fuentes verificadas:** Estado del repositorio (`git status` / `git diff`), `artefactos/redesign-ecommerceboys/REDISENO.md`, `CHANGELOG.md`, `PRODUCT_BACKLOG.md` y `SPRINT_BACKLOG.md`.

---

## 1. Resumen Ejecutivo

El proyecto **Tienda EcommerceBoys** cuenta con sus **4 Sprints base completados (21 Historias de Usuario · 116 SP)** y la entrega **v1.2.0** (6 Pilares Estratégicos y catálogo ampliado). Actualmente, la tienda se encuentra en medio de una **fase de rediseño visual integral (Minimalista Violeta)** que ya tiene prototipos HTML completos en `artefactos/redesign-ecommerceboys/` y se está portando progresivamente a los archivos PHP, CSS y JS de producción.

---

## 2. Cambios en Curso (Implementándose actualmente — Sin commit en `main`)

Los siguientes archivos presentan modificaciones activas en el directorio de trabajo para aplicar el sistema de diseño documentado en [`artefactos/redesign-ecommerceboys/REDISENO.md`](../../artefactos/redesign-ecommerceboys/REDISENO.md):

### 2.1 Sistema de Diseño y Marca (`#7C3AED` · Tipografía `Inter` · Geometría Recta)
- **Paleta unificada:** Migración de colores dispersos (verde/teal, azul cielo, navy, pills multicolores) hacia violeta primario (`#7C3AED`), violeta profundo (`#4C1D95`), tinte lavanda (`#EDE9FE`), tinta (`#1E1B2E`) y fondo claro (`#F7F6FB`). Semántica reservada solo para estados (verde `#0E8A5F`, ámbar `#B45309`, rojo `#DC2626`).
- **Eliminación de emojis como iconos:** Reemplazo de ~90 emojis de interfaz por tipografía limpia, puntos de estado circulares (6–8 px) y distintivos textuales (`EB`, `✓`, `VOZ`).
- **Geometría recta:** `border-radius: 0` en tarjetas, botones, inputs y modales; `2px` en chips, badges y pestañas.

### 2.2 Catálogo Público y PWA
- **[`public/manifest.json`](../../public/manifest.json):** Actualización de `background_color` a `#f7f6fb` y `theme_color` a `#7c3aed`.
- **[`public/index.php`](../../public/index.php):**
  - Carga de fuente `Inter` y actualización de `theme-color` a `#7C3AED`.
  - Cabecera renovada con marca tipográfica `EB` ("Tienda EcommerceBoys"), chip `≤ 45 MIN` y enlaces de navegación (`Repartidor`, `Admin`).
  - Nueva fila de búsqueda (`search-row`) con botón de voz textual (`VOZ`) y banner compacto de repetición de pedido (*1-Click Reorder*).
- **[`public/assets/css/catalog.css`](../../public/assets/css/catalog.css):** Reescritura de estilos hacia layout de escritorio (hasta `1240px`, rejillas multi-columna, modales de 2 columnas, barra de canasta fija inferior) conservando fallback responsivo móvil.
- **[`public/assets/js/catalog.js`](../../public/assets/js/catalog.js):**
  - Función `stripUiIcons()` para limpiar emojis en nombres de categorías.
  - Tarjetas de producto actualizadas sin emojis, con badges de stock/ahorro con punto de estado y etiquetas `AÑADIR` / `AGOTADO`.

### 2.3 Panel Administrativo (Estilos y Scripts)
- **[`admin/assets/admin.css`](../../admin/assets/admin.css):** Adaptación de estilos al sistema minimalista (cabecera limpia, KPIs uniformes, tablas con cabecera lavanda `#EDE9FE`, badges semánticos con punto + texto).
- **[`admin/assets/admin.js`](../../admin/assets/admin.js):**
  - Simulador de expansión a 2.0 km actualizado para usar clases CSS (`verdict-box`, `is-warn`, `is-bad`) y badges con punto de estado, eliminando emojis y estilos inline.
  - Conciliación de pedidos mediante clase `row-reconciled` en lugar de estilos inline.

### 2.4 Autenticación y Seguridad
- **[`wp-content/plugins/ecommerceboys-store/includes/security.php`](../../wp-content/plugins/ecommerceboys-store/includes/security.php):**
  - Rediseño del **Login Administrativo** (`ecommerceboys_render_admin_login`): tarjeta limpia sobre fondo `#F7F6FB`, tipografía `Inter`, manteniendo protección CSRF y límite de 5 intentos por 300 segundos.
  - Rediseño del **Login de Repartidores** (`ecommerceboys_render_courier_login`): layout split de 2 columnas (panel informativo en tinte lavanda + formulario de acceso por PIN).

---

## 3. Cambios que Buscan Implementarse (Pendientes / Próximos Pasos)

### 3.1 Completar la Migración del Rediseño a las Vistas PHP Restantes
Aunque ya existen los mockups finales en [`artefactos/redesign-ecommerceboys/`](../../artefactos/redesign-ecommerceboys/), aún falta trasladar el HTML/CSS rediseñado a las siguientes vistas activas (que todavía no tienen cambios en `git status`):

1. **Centro de Control Operativo ([`admin/index.php`](../../admin/index.php)):**
   - Portar estructura de [`03-admin-centro-operativo.html`](../../artefactos/redesign-ecommerceboys/03-admin-centro-operativo.html): cabecera con chip de usuario y 4 acciones de texto, 8 pestañas en pills neutrales con la activa en tinta, tablas normalizadas y módulos RFM / Fiado Digital / Suscripciones.
2. **Creador de Artículos y Pantalla 403 ([`admin/nuevo-producto.php`](../../admin/nuevo-producto.php)):**
   - Portar estructura de [`04-nuevo-producto.html`](../../artefactos/redesign-ecommerceboys/04-nuevo-producto.html): formulario de 2 columnas, caja de paridad de precios con sello `✓`, cálculo de ahorro en combos, vista previa móvil y vista de acceso denegado (403) centrada sin emojis.
3. **Portal del Repartidor ([`courier/index.php`](../../courier/index.php) y `courier/assets/`):**
   - Portar estructura de [`05-portal-repartidor.html`](../../artefactos/redesign-ecommerceboys/05-portal-repartidor.html): cabecera con métricas del turno, rejilla de 3 columnas con borde superior de acento por estado (en ruta, alistamiento, entregada), bloque de cobro destacado y modales de entrega (efectivo / comprobante Nequi).

### 3.2 Configuración de Producción e Integraciones Reales
Según lo documentado en [`REDISENO.md`](../../artefactos/redesign-ecommerceboys/REDISENO.md) y los módulos del plugin:
- **Analítica GA4 / GTM y Meta CAPI:** Reemplazar los placeholders de configuración (`G-XXXXXXXXXX`, Pixel ID y Token CAPI) por los identificadores reales de producción.
- **Loyverse POS en Producción:** Validar el webhook en tiempo real ([`api/loyverse-webhook.php`](../../api/loyverse-webhook.php)) con token y firma secreta productivos para sincronización continua entre caja física y catálogo web.

### 3.3 Cierre de Entrega y Verificación
- Realizar commit de los cambios en curso una vez completada la migración de `admin/index.php`, `admin/nuevo-producto.php` y `courier/index.php`.
- Ejecutar y validar la suite de pruebas en [`scratch/`](../../scratch/) (`verify_catalog.php`, `test_admin.php`, `test_endpoints.php`) sobre la versión final antes del hito de entrega (**1 de diciembre de 2026**).

---

## 4. Referencia Rápida: Cambios Ya Implementados (Base v0.1.0 – v1.2.0)

Para contexto completo, el sistema ya cuenta en `main` con:
- **Sprint 1 (29 SP):** Conector Loyverse POS (`HU01`), Catálogo mobile-first (`HU02`), Categorías y 3 combos familiares (`HU03`), Paridad de precios (`HU04`) y Semáforos de stock (`HU05`).
- **Sprint 2 (29 SP):** Checkout por WhatsApp (`HU06`), Confirmación `#EB-YYMM-XXX` (`HU07`), Pago contra entrega efectivo/Nequi (`HU08`), 5 plantillas WhatsApp Business (`HU09`) y Despacho zona primaria ≤ 45 min (`HU11`).
- **Sprint 3 (29 SP):** Zona secundaria tarifa plana \$3.000 (`HU12`), Flota de 3 mensajeros aliados (`HU13`), Empaque estandarizado \$800 (`HU14`), Meta Ads radio 1.5 km (`HU15`), Volantes QR con UTM (`HU16`) y Cupón `PRIMERACOMPRA5K` (`HU17`).
- **Sprint 4 (29 SP):** Conciliación diaria de caja (`HU10`), Tablero de KPIs (`HU19`), Embudo GA4 (`HU20`), Puntos por WhatsApp (`HU18`) y Simulador de expansión a 2.0 km (`HU21`).
- **Versión 1.2.0 (6 Pilares) y v1.1.0:** PWA offline (`sw.js`), GPS Haversine, Búsqueda por voz (`es-CO`), 1-Click Reorder, Portal Repartidores con PIN, Fiado Digital ("Mi Cuenta Vecino"), Suscripción quincenal, Referidos, Meta CAPI, Matriz RFM, Cumplimiento Ley 1581/2012 y Ley 1480/2011, y catálogo ampliado a 40+ artículos con creador administrativo.
