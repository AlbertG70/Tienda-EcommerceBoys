# Categorías de Cobertura, Pagos, Fidelización y Segmentación RFM — Tienda EcommerceBoys

> **Fuentes verificadas:** [`data/store_data.json`](../../data/store_data.json), [`class-shipping-zones.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-shipping-zones.php), [`class-payment-cod-nequi.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-payment-cod-nequi.php), [`class-marketing-coupons.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-marketing-coupons.php), [`class-kpi-analytics.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-kpi-analytics.php)

---

## 1. Categorías de Zonas de Despacho y Semáforos SLA

La cobertura parte desde la sede física en **Barrio Pie de la Popa, Cartagena (`Lat 10.4197, Lng -75.5356`)** y calcula distancia geodésica mediante la **fórmula de Haversine** en `catalog.js`.

| Zona | ID | Radio | Costo de Envío | Promesa SLA | Barrios Cubiertos |
| :--- | :--- | :---: | :---: | :---: | :--- |
| **Zona Primaria** | `primary` | $\le 1.5\text{ km}$ | **GRATIS (\$0 COP)** | $\le 45\text{ min}$ | Pie de la Popa, Manga, Getsemaní, Torices, Lo Amador, El Espinal |
| **Zona Secundaria** | `secondary` | $1.5 - 2.5\text{ km}$ *(GPS hasta 3.5 km)* | **\$3.000 COP** | $45 - 60\text{ min}$ | Centro Histórico, El Cabrero, Marbella, Bocagrande, El Bosque, Chambacú |

### Semáforo de Monitoreo SLA (`verify_sla_status`)

| Rango de Tiempo Transcurrido | Estado | Badge CSS |
| :--- | :--- | :--- |
| $\le 25\text{ min}$ | `En tiempo óptimo` | `badge-success` |
| $26 - 35\text{ min}$ | `Atención: Tiempo intermedio` | `badge-warning` |
| $36 - \text{límite}$ | `Urgente: Próximo al límite SLA` | `badge-warning` |
| $> \text{límite}$ | `SLA Excedido (> 45 min)` | `badge-danger` |

---

## 2. Categorías de Métodos de Pago y Crédito Vecinal

| Método | ID (`paymentMethod`) | Sub-panel Dinámico en Checkout | Reglas Operativas | Distribución Mensual |
| :--- | :--- | :--- | :--- | :---: |
| **💵 Efectivo** | `efectivo` | `#cashPaymentDetails` (`#payingWithInput` + `#changeDueBox`) | Calcula cambio exacto (`paying_with - total`) para que el mensajero lo lleve empacado. | 58% |
| **📱 Nequi** | `nequi` | `#nequiPaymentDetails` (`3001234567`) | Transferencia en puerta al recibir; el repartidor registra la referencia en `#modalNequiBox`. | 42% |
| **🤝 Fiado Digital** | `fiado` | `#fiadoPaymentDetails` (*Cuenta Vecino*) | Cupo autorizado por cliente con cortes quincenales los **días 15 y 30**. | Cartera activa: \$76.100 COP |

### Cuaderno Digital de Fiado (Cuentas Autorizadas)

| Cliente | Barrio | Cupo Máximo | Saldo Consumido | Cupo Disponible | Próximo Corte |
| :--- | :--- | :---: | :---: | :---: | :---: |
| Mariana Gómez | Pie de la Popa | \$120.000 | \$37.400 | \$82.600 | 2026-11-15 |
| Jorge Luis Restrepo | Bocagrande | \$80.000 | \$0 | \$80.000 | 2026-11-15 |
| Claudia Mendoza | Manga | \$100.000 | \$38.700 | \$61.300 | 2026-11-15 |

---

## 3. Categorías de Incentivos, Fidelización y Recurrencia

### 3.1 Cupones Promocionales (`class-marketing-coupons.php` / `catalog.js`)
* **Códigos aceptados en backend:** `PRIMERACOMPRA5K`, `BIENVENIDA5K`, `VECINO5K` *(en frontend `catalog.js` valida `PRIMERACOMPRA5K` y `BIENVENIDA5K`)*.
* **Beneficio:** **-\$5.000 COP** de descuento directo.
* **Requisito mínimo:** Subtotal productos $\ge$ **\$25.000 COP**.

### 3.2 Niveles de Recompensa — Programa Puntos WhatsApp
* **Tasa de acumulación:** **1 punto por cada \$1.000 COP** de compra.

| ID Premio | Puntos Requeridos | Recompensa Desbloqueada |
| :--- | :---: | :--- |
| `REWARD-25` | **25 pts** | Descuento de **\$1.500 COP** en tu orden |
| `REWARD-50` | **50 pts** | Descuento de **\$3.500 COP** en tu orden |
| `REWARD-100` | **100 pts** | Descuento de **\$8.000 COP** o **Gaseosa 1.5L Gratis** |

### 3.3 Suscripción a Canasta Básica Quincenal & Programa Vecino Embajador
* **Suscripción Quincenal (`#subscribeQuincenalCheckbox`):** Entregas programadas los días **15 y 30** de cada mes en ventanas horarias (ej. `SUB-001` 17:00–18:00 por \$61.800 COP; `SUB-002` 10:00–11:00 por \$42.000 COP).
* **Vecino Embajador (`?ref=telefono`):** Captura el parámetro `ref` de la URL y lo añade automáticamente al ticket de WhatsApp para acreditar puntos de referido.

![Tablero Admin de Fiado Digital y Suscripciones](../capturas/13-admin-tab8-fiado-suscripciones.png)

---

## 4. Categorías de Segmentación RFM (`rfm_segments`)

Padrón total de **392 clientes segmentados** por Recencia, Frecuencia y Valor Monetario:

| Segmento | Clave | Clientes | Participación | Ticket Promedio | Playbook de Acción WhatsApp |
| :--- | :--- | :---: | :---: | :---: | :--- |
| **Vecinos Campeones ⭐** | `campeones` | 64 | 16.3% | \$48.500 COP | Muestras gratis de nuevos productos y trato preferencial. |
| **Clientes Leales Quincenales** | `leales` | 142 | 36.2% | \$39.200 COP | Incentivar combos familiares y suscripción automática. |
| **Vecinos en Riesgo de Abandono ⚠️** | `en_riesgo` | 48 | 12.2% | \$31.000 COP | Disparar cupón de reactivación de \$5.000 COP por WhatsApp (> 18 días inactivos). |
| **Nuevos Clientes del Barrio** | `nuevos` | 138 | 35.3% | \$33.400 COP | Invitar a acumular puntos WhatsApp y segundo pedido. |

![Matriz RFM y Retención en Centro de Control](../capturas/12-admin-tab7-matriz-rfm.png)

---

## 5. Categorías de Viabilidad para Expansión a 2.0 km (`evaluate_expansion_readiness`)

| Criterio | Umbral Requerido | Valor Actual | Estado |
| :--- | :---: | :---: | :---: |
| 1. Cumplimiento SLA $\le 45\text{ min}$ | $\ge 90.0\%$ | **94.2%** | Cumple |
| 2. Ocupación de los 3 mensajeros en pico | $< 75.0\%$ | **62.5%** | Cumple |
| 3. Calificación promedio de satisfacción | $\ge 4.70 / 5.0$ | **4.82 / 5.0** | Cumple |

| Criterios Aprobados | Veredicto (`verdict`) | Color del Semáforo |
| :---: | :--- | :--- |
| 3 de 3 | `LISTO_PARA_EXPANSION` | 🟢 Verde — ¡Listo para expansión a 2.0 km! |
| 2 de 3 | `EN_OBSERVACION` | 🟡 Ámbar — Recomienda 4.º mensajero antes de expandir |
| 0 o 1 de 3 | `NO_APTO` | 🔴 Rojo — Alto riesgo sobre promesa de 45 min |
