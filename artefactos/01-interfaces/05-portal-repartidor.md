# Interfaz 5: Portal Móvil de Repartidores Aliados (Courier)

> **Ruta:** `/courier/`  
> **Archivos fuente:** [`courier/index.php`](../../courier/index.php), [`courier/assets/courier.css`](../../courier/assets/courier.css), [`security.php`](../../wp-content/plugins/ecommerceboys-store/includes/security.php)  
> **Flota:** Carlos Morales (`1101`), Andrés Rodríguez (`2202`) y Luisa Pérez (`3303`).

---

## 1. Pantalla de Acceso Repartidor (Login PIN)

Al ingresar sin sesión activa (`eb_courier_id`), `ecommerceboys_require_courier_auth()` responde HTTP `401` con la pantalla móvil de acceso:
* **Selector `Mensajero Aliado` (`#courierSelect`):** Lista cada repartidor con su placa (`Carlos Morales — XYZ-45E`, `Andrés Rodríguez — ABC-12F`, `Luisa Pérez — ECO-03`).
* **Campo `PIN de Mensajero` (`#courierPin`):** Teclado numérico (`inputmode="numeric"`), protegido por CSRF y límite de 5 intentos/300 s.
* **Botones:** `Iniciar Turno` y enlace `← Volver al catálogo público`.

![Pantalla de acceso por PIN para repartidores](../capturas/14d-courier-login-pin.png)

---

## 2. Pantalla Principal de Encomiendas

* **Header Sticky (`.courier-header`):** Título `🛵 Portal Repartidor` y badge contador (`X Encomiendas`).
* **Tarjeta de Mensajero Autenticado (`.courier-selector-card`):** Nombre, vehículo, placa y botón `🚪 Cerrar Turno` (`eb_auth_action=logout`).
* **Alertas de Estado:** Banner verde (`?updated=1`) tras actualizar estado/cobro o banner rojo (`$action_error`) si falla CSRF o autorización sobre un pedido asignado a otro mensajero.
* **Filtro de Tarjetas:** Muestra los pedidos asignados al mensajero actual **más** los pedidos disponibles sin asignar que no estén entregados.

![Vista principal del Portal Repartidor con pedido en ruta y cálculo de cambio](../capturas/15-courier-portal-principal.png)

### Componentes de Cada Tarjeta de Entrega (`.delivery-card`)

| Bloque | Datos y Comportamiento |
| :--- | :--- |
| **Cabecera (`.card-top`)** | ID del pedido (`#EB-...`), promesa de zona (`Zona 1 ≤ 45 min Express` o `Zona 2 $3.000 COP`) y badge de estado. |
| **Datos Cliente (`.client-box`)** | Nombre, dirección exacta (`📍`), barrio y caja destacada `.client-notes` (`📝 Nota del cliente`). |
| **Caja de Cobro (`.payment-box`)** | Total a recaudar (`$ COP`); en **Efectivo** resalta en rojo `LLEVAR CAMBIO DE: $X COP`; en **Nequi** indica verificar transferencia al `300 123 4567`. |
| **Grid de Acciones (`.btn-action-grid`)** | `🗺️ Ruta Maps / Waze` (enlace Google Maps Directions), `💬 WhatsApp Cliente` (mensaje prellenado), `🛵 Salí a Despacho (Iniciar Carrera)` (si está en alistamiento) y `✅ Entregar Pedido y Confirmar Cobro`. |

### Estados Visuales de las Tarjetas y Estado Vacío
1. **📦 En Alistamiento (`in_preparation`):** Borde estándar, muestra botón ámbar `🛵 Salí a Despacho` + botón verde `✅ Entregar Pedido`.
2. **🛵 En Camino (`out_for_delivery`):** Clase `.active-route` (borde azul `#0284c7`, fondo `#f0f9ff`), oculta `Salí a Despacho`.
3. **✓ Entregado (`delivered`):** Badge verde y mensaje `✓ Entrega y cobro finalizados correctamente`.
4. **Estado Vacío (`empty($my_orders)`):** Ícono `🎉` y mensaje *"¡No tienes entregas pendientes!"*.

![Vista de pedidos en alistamiento Nequi y entregado en el Portal Repartidor](../capturas/17-courier-andres-estados.png)

---

## 3. Modal de Confirmación de Entrega y Cobro (`#deliverModal`)

Se abre con `openDeliverModal(orderId, totalFormatted, paymentMethod)`:
* **Datos fijos:** ID del pedido (`#modalDeliverId`) y total recaudado (`#modalDeliverAmount`).
* **Modo Efectivo:** Muestra únicamente confirmación de monto y botones `Cancelar` / `✓ Confirmar Entrega`.
* **Modo Nequi (`#modalNequiBox`):** Despliega el campo `Número o Referencia de Comprobante Nequi` (`name="voucher_ref"`, placeholder `Ej: M1234567 / NQ-998`).
* **Persistencia:** Envía POST con `csrf_token`, marca `status = delivered`, `payment_reconciled = true` y guarda `voucher_ref`.

| Modal Modo Efectivo | Modal Modo Nequi (`#modalNequiBox`) |
| :---: | :---: |
| ![Modal entrega efectivo](../capturas/16-courier-modal-entrega.png) | ![Modal entrega Nequi](../capturas/18-courier-modal-nequi.png) |
