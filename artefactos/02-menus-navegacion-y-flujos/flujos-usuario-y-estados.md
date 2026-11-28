# Flujos de Usuario, Autenticación y Estados — Tienda EcommerceBoys

> **Fuentes verificadas:** [`public/assets/js/catalog.js`](../../public/assets/js/catalog.js), [`admin/index.php`](../../admin/index.php), [`courier/index.php`](../../courier/index.php), [`security.php`](../../wp-content/plugins/ecommerceboys-store/includes/security.php), [`api/loyverse-webhook.php`](../../api/loyverse-webhook.php)

---

## 1. Flujo End-to-End de Compra, Despacho y Conciliación

```mermaid
flowchart LR
    U1["Cliente busca por texto, voz o categoría"] --> U2["Abre detalle o añade con '+'"]
    U2 --> U3["Canasta persistente en localStorage"]
    U3 --> U4["Aplica cupón + GPS Haversine + Pago + Habeas Data"]
    U4 --> U5["Genera ID #EB y abre WhatsApp + Modal Confirmación"]
    U5 --> A1["Admin valida pedido en Tab 1 y alista con checklist $800"]
    A1 --> A2["Envía Hoja de Ruta al Mensajero"]
    A2 --> C1["Repartidor abre /courier/, navega en Maps/Waze"]
    C1 --> C2["Marca 'En Camino' y cobra Efectivo o Nequi"]
    C2 --> C3["Confirma entrega y comprobante en #deliverModal"]
    C3 --> A3["Admin concilia caja en Tab 2 y POS sincroniza stock"]
```

---

## 2. Flujo de Autenticación y Control de Acceso (RBAC)

```mermaid
flowchart TD
    Req["Solicitud a /admin/ o /courier/"] --> Sess{"¿Sesión PHP válida?"}
    Sess -->|"No (HTTP 401)"| Login["Pantalla Login PIN + Token CSRF"]
    Login -->|"POST login"| Rate{"¿< 5 fallos en 300s?"}
    Rate -->|"No"| Block["Error temporal de Rate Limit"]
    Rate -->|"Sí"| Check{"¿Usuario/Repartidor y PIN válidos?"}
    Check -->|"No"| Fail["Registra fallo + Error"]
    Check -->|"Sí"| Ok["Regenera ID sesión y guarda rol"]
    Sess -->|"Sí"| Role{"¿Ruta requiere rol 'admin'?"}
    Ok --> Role
    Role -->|"Sí y usuario es 'caja'"| F403["HTTP 403 Acceso restringido"]
    Role -->|"Permitido"| App["Renderiza Panel Operativo / Portal"]
```

---

## 3. Ciclo de Estados de un Pedido (`sample_orders`)

```mermaid
stateDiagram-v2
    [*] --> in_preparation : "Pedido recibido (📦 En Alistamiento)"
    in_preparation --> out_for_delivery : "Botón 'Salí a Despacho' (🛵 En Camino)"
    out_for_delivery --> delivered : "Modal #deliverModal (✓ Entregado + payment_reconciled=true)"
    in_preparation --> delivered : "Entrega directa desde listado"
    delivered --> [*] : "Conciliado en Caja (Tab 2)"
```

---

## 4. Secuencia de Sincronización POS Loyverse y Telemetría GA4

```mermaid
sequenceDiagram
    participant POS as Loyverse POS
    participant WH as /api/loyverse-webhook.php
    participant DB as data/store_data.json
    participant CAT as Catálogo Web (catalog.js)
    participant GA4 as /api/analytics.php

    POS->>WH: POST inventory.updated / receipt.created (sku, in_stock)
    WH->>DB: Actualiza stock y semáforo (in_stock / low_stock / out_of_stock)
    WH-->>POS: 200 OK JSON auditoría

    CAT->>GA4: POST track (page_view, view_item_list, view_item, add_to_cart, purchase)
    GA4->>GA4: Guarda en analytics_events.json + Measurement Protocol (si api_secret activo)
```
