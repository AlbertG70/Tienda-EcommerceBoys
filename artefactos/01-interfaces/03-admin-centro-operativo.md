# Interfaz 3: Centro de Control Operativo — Administrador

> **Ruta:** `/admin/`  
> **Archivos fuente:** [`admin/index.php`](../../admin/index.php), [`admin/assets/admin.js`](../../admin/assets/admin.js), [`admin/assets/admin.css`](../../admin/assets/admin.css), [`security.php`](../../wp-content/plugins/ecommerceboys-store/includes/security.php)  
> **Perfiles:** `dueno` (rol `admin`, PIN `1234`) y `cajero` (rol `caja`, PIN `4321`).

---

## 1. Pantalla de Acceso Administrativo (Login PIN)

Antes de entrar al dashboard, `ecommerceboys_require_admin_auth()` exige autenticación (HTTP `401` si no hay sesión `eb_admin_user`):
* **Formulario protegido por CSRF (`csrf_token`)** y **Rate Limiting** (5 intentos fallidos / 300 s).
* **Selector `Perfil Operativo` (`#loginUsername`):** `Alberto Galvis (Dueño) (admin)` y `Cajero / Despachador (caja)`.
* **Campo `PIN de Acceso` (`#loginPin`)** + botón `Ingresar al Panel` + enlace `← Volver al catálogo público`.

![Pantalla de acceso administrativo con selector de perfil y PIN](../capturas/05b-admin-login-pin.png)

---

## 2. Cabecera, Barra de Navegación y Control por Rol

* **Header (`.admin-header`):** Marca `🏪 Centro de Control Operativo — Tienda EcommerceBoys`, badge de usuario/rol autenticado (`👤 Nombre (rol)`), y botones de acceso: `🛵 Portal Repartidor`, `➕ Añadir Artículo` *(solo rol `admin`)*, `📱 Abrir Catálogo Móvil` y formulario `🚪 Salir` (POST `eb_auth_action=logout`).
* **Menú de Pestañas (`.admin-nav` — 8 pestañas SPA + 1 enlace externo):**
  1. `🛵 Pedidos & Despacho Express (SLA 45m)` (`tab-despacho`)
  2. `💰 Conciliación Diaria de Caja (Efectivo/Nequi)` (`tab-conciliacion`)
  3. `🔄 POS Loyverse & Paridad de Precios` (`tab-loyverse`)
  4. `💬 Plantillas WhatsApp Business` (`tab-plantillas`)
  5. `📊 Tablero Mensual de KPIs & Embudo GA4` (`tab-kpis`)
  6. `🎯 Volantes QR, Meta Ads & Expansión 2.0 km` (`tab-expansion`)
  7. `👥 Matriz RFM & Retención` (`tab-rfm`)
  8. `🤝 Fiado Digital & Suscripciones` (`tab-fiado`)
  9. `➕ Añadir Artículo Nuevo` -> enlace a `nuevo-producto.php` *(solo visible para rol `admin`)*.

---

## 3. Detalle de las 8 Pestañas Operativas

### Pestaña 1 (`#tab-despacho`): Pedidos & Despacho Express (SLA 45m)
* **4 KPIs:** Pedidos Activos en Cola (`3`), Cumplimiento SLA $\le 45\text{ min}$ (`94.2%`), Flota (`3 Activos`), Costo Empaque (`$800 COP`).
* **Tabla Cola de Despacho:** ID, Cliente/WhatsApp, Dirección/Barrio, Zona/Promesa, Total/Pago, barra de progreso SLA, selector de asignación de mensajero + botón `Asignar` (`assignCourier()`), y botón `📲 Hoja de Ruta` (`wa.me`).
* **Norma Operativa de Empaque (`[HU14]`):** Checklist de 5 reglas + tarjeta de costo unitario `$800 COP`.

![Pestaña 1: Pedidos y Despacho Express SLA 45m](../capturas/06-admin-tab1-despacho-sla.png)

### Pestaña 2 (`#tab-conciliacion`): Conciliación Diaria de Caja
* **4 KPIs:** Ventas Totales (`$127,000`), Efectivo a Recaudar (`$76,100`), Transferencias Nequi (`$50,900`), Saldo Pendiente (`$37,400`).
* **Tabla Liquidación por Mensajero:** Desglose de envíos, efectivo físico, Nequi, total y botón `🖨️ Imprimir Cierre Diario`.
* **Lista de Control de Pedidos:** Checkboxes `.reconciliation-check` que alternan en vivo la fila entre `Pendiente` y `Conciliado`.

![Pestaña 2: Conciliación Diaria de Caja](../capturas/07-admin-tab2-conciliacion.png)

### Pestaña 3 (`#tab-loyverse`): POS Loyverse & Paridad de Precios
* **Cabecera:** Botón `🔄 Forzar Sincronización Ahora` (`triggerLoyverseSync()`) + contenedor de log `#loyverseSyncLog`.
* **3 Tarjetas Resumen:** Tienda vinculada (`STORE-BARRANQUILLA-01`), Auditoría Paridad (`100% PARIDAD TOTAL`), Control de Stock (`71 Artículos Mapeados`).
* **Tabla Auditora de 71 Artículos:** Comparativa `Precio Catálogo Web` vs `Precio Mostrador Loyverse`, `Diferencia` (`$0 COP`) y badge `✓ PARIDAD 100%`.

![Pestaña 3: POS Loyverse y Auditoría de Paridad de Precios](../capturas/08-admin-tab3-loyverse-paridad.png)

### Pestaña 4 (`#tab-plantillas`): Plantillas WhatsApp Business
* **Submenú Selector de Etapa (`#selectTemplateId`):** 5 plantillas (`T1_RECIBIDO` a `T5_COMPLETADO`).
* **Submenú Selector de Pedido (`#selectOrderForTemplate`):** Precarga variables `{cliente}`, `{id_pedido}`, `{direccion}`, `{total}`, `{tiempo_est}`, `{mensajero}`, `{metodo_pago}`, `{detalle_pago}`, `{puntos}`.
* **Vista Previa (`#templatePreviewText`):** Botones `📋 Copiar Mensaje` y `📲 Abrir en WhatsApp Directo`.

![Pestaña 4: Gestor de Plantillas WhatsApp Business](../capturas/09-admin-tab4-plantillas-whatsapp.png)

### Pestaña 5 (`#tab-kpis`): Tablero Mensual de KPIs & Embudo GA4
* **4 KPIs Mensuales (`[HU19]`):** Ventas (`$14,850,000`), Pedidos (`392`), Ticket Promedio (`$37,882`), SLA (`94.2%`).
* **Consola de Configuración GA4 (`#ga4ConfigForm`):** Badges de estado, campos Measurement ID / GTM ID / API Secret / Vista Predeterminada (`hybrid`, `live`, `baseline`), 4–5 checkboxes (`Habilitar GA4`, `DebugView`, `Consent Mode v2`, `Measurement Protocol Server-Side`, `Eliminar API Secret`) y botones (`Guardar Configuración`, `Enviar Evento de Prueba`, `Exportar CSV`, `Actualizar Telemetría`, `Reiniciar Telemetría`; el rol `caja` ve aviso de modo lectura para edición/exportación/reinicio).
* **Embudo GA4 de 5 Etapas (`[HU20]`):** Switcher `📡 En Vivo` vs `📊 Línea Base Mensual`, micro-stats (sesiones, búsquedas/voz, envíos/GPS, pagos, ingresos), hallazgos automáticos, grid 2x2 (Top Productos, Términos Buscados, Fuentes UTM/QR, Dispositivos/Pagos/Zonas/Tendencia 7d) y tabla **DebugView Local**.

![Pestaña 5: Tablero Mensual de KPIs y Consola GA4](../capturas/10-admin-tab5-kpis-ga4.png)

### Pestaña 6 (`#tab-expansion`): Volantes QR, Meta Ads & Expansión 2.0 km
* **Simulador Interactivo (`[HU21]`):** Semáforo `#expansionVerdictBox` + 3 sliders en vivo (`#sliderSla`, `#sliderCourierLoad`, `#sliderRating`) con badges `Cumple (Aprobado)` / `No Cumple (Crítico)`.
* **Volante Barrial QR (`[HU16]`):** Vista previa imprimible `.flyer-preview` con QR dinámico UTM, cupón `PRIMERACOMPRA5K` y botón `🖨️ Imprimir Volante`.
* **Parámetros Meta Ads (`[HU15]`):** Campaña, geocerca 1.5 km, 5 barrios y 3 Ad Copies optimizados.

![Pestaña 6: Simulador de Expansión, Volante QR y Meta Ads](../capturas/11-admin-tab6-expansion-qr-meta.png)

### Pestaña 7 (`#tab-rfm`): Matriz RFM & Retención
* **4 KPIs y 4 Tarjetas Playbook:** `Vecinos Campeones ⭐` (64), `Clientes Leales Quincenales` (142), `Vecinos en Riesgo de Abandono ⚠️` (48) y `Nuevos Clientes del Barrio` (138), cada uno con enlace `💬 Disparar Campaña WhatsApp`.

![Pestaña 7: Matriz RFM y Retención](../capturas/12-admin-tab7-matriz-rfm.png)

### Pestaña 8 (`#tab-fiado`): Fiado Digital & Suscripciones
* **4 KPIs:** Cupo Total Otorgado (`$300,000`), Cartera en la Calle (`$76,100`), Cupo Disponible (`$223,900`), Suscripciones Quincenales (`2 Activas`).
* **Tabla Cuaderno Digital de Cuentas Vecino:** Cupos, saldos, cortes días 15/30 y botón `📲 Enviar Estado` / badge `Al Día`.
* **Tabla Suscripciones Canasta Básica Quincenal:** ID, cliente/dirección, frecuencia/ventana horaria, surtido de productos, total y próximo despacho.

![Pestaña 8: Fiado Digital y Suscripciones Canasta Quincenal](../capturas/13-admin-tab8-fiado-suscripciones.png)
