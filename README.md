# 🛒 Manual de Usuario y Guía Operativa — Tienda EcommerceBoys
> **Plataforma de Comercio Electrónico Hiperlocal y Domicilios en Menos de 45 Minutos**  
> *Barrio Pie de la Popa y Área Metropolitana de Cartagena, Colombia*  
> **Versión:** 1.2.0 (Producción / Arquitectura Ágil Scrum)

---

## 📑 Tabla de Contenidos
1. [Visión y Propuesta de Valor](#1-visión-y-propuesta-de-valor)
2. [Requisitos del Sistema y Puesta en Marcha](#2-requisitos-del-sistema-y-puesta-en-marcha)
3. [Mapa de Enlaces y Credenciales de Acceso](#3-mapa-de-enlaces-y-credenciales-de-acceso)
4. [Manual de Usuario: El Cliente Vecino (Catálogo Móvil & PWA)](#4-manual-de-usuario-el-cliente-vecino)
5. [Manual de Usuario: El Tendero / Administrador (Centro de Control)](#5-manual-de-usuario-el-tendero--administrador)
6. [Manual de Usuario: El Repartidor Aliado (Portal Móvil Courier)](#6-manual-de-usuario-el-repartidor-aliado)
7. [Protocolo de Pruebas Automatizadas](#7-protocolo-de-pruebas-automatizadas)
8. [Resolución de Problemas Frecuentes (FAQ)](#8-resolución-de-problemas-frecuentes-faq)

---

## 1. Visión y Propuesta de Valor

**Tienda EcommerceBoys** es un ecosistema digital creado para modernizar la tradicional tienda de barrio colombiana sin perder su cercanía comunitaria. Elimina la fricción de registros con contraseñas complejas y permite al vecino hacer sus compras cotidianas desde su teléfono inteligente con:

* ⚡ **Entrega Express en ≤ 45 minutos:** Cobertura primaria hiperlocal gratuita (radio de 1.5 km).
* ⚖️ **Paridad 100% de Precios:** Mismo precio publicado online que en el mostrador físico (sincronizado con **Loyverse POS**).
* 💵 **Pagos Contra Entrega:** Efectivo con cálculo exacto de cambio para el mensajero, transferencia Nequi o **Fiado Digital ("Mi Cuenta Vecino")** con liquidación quincenal (días 15 y 30).
* 📱 **PWA Ligera e Instalable:** Funciona como aplicación nativa, almacena la canasta fuera de línea y permite búsqueda por voz e historial para repetir pedidos en 1 toque.

---

## 2. Requisitos del Sistema y Puesta en Marcha

El proyecto es totalmente autónomo y no requiere dependencias externas obligatorias para operar en pruebas o producción local.

### Requisitos Mínimos
* **PHP:** Versión 8.2 o superior (probado y certificado en PHP 8.4).
* **Navegador Web Moderno:** Google Chrome, Edge, Safari, Firefox o Brave con soporte para Service Workers y Geolocalización.
* *(Opcional)* **Docker & Docker Compose:** Si se desea levantar el entorno integrado con base de datos MariaDB y WordPress.

---

### Modo de Ejecución Rápida (Recomendado)
Abre una terminal en la raíz del repositorio (`c:\Users\Vss\Music\Repositories\Tienda-EcommerceBoys`) y ejecuta el servidor embebido de PHP:

```bash
php -S 127.0.0.1:8000 index.php
```

¡Listo! El enrutador inteligente despachará de inmediato el catálogo, el portal de repartidores, el centro de control administrativo y los endpoints API.

---

### Modo de Ejecución en Contenedores Docker
Si prefieres el stack completo orquestado:

```bash
docker compose up -d
```
Los servicios quedarán expuestos en:
* Catálogo y WordPress: `http://localhost:8080`
* Gestor de Base de Datos phpMyAdmin: `http://localhost:8081` (Usuario: `wpuser`, Clave: `wp-clase-2026`)

---

## 3. Mapa de Enlaces y Credenciales de Acceso

Con el servidor corriendo en `http://127.0.0.1:8000/`, los diferentes actores acceden a través de las siguientes interfaces:

| Interfaz / Aplicación | URL de Acceso | Perfil / Credencial de Entrada |
| :--- | :--- | :--- |
| **Catálogo Web Móvil & PWA** | [http://127.0.0.1:8000/](http://127.0.0.1:8000/) | **Público:** Clientes y vecinos del barrio |
| **Centro de Control Operativo** | [http://127.0.0.1:8000/admin/](http://127.0.0.1:8000/admin/) | **Administrador / Tendero:** PIN `1234` |
| **Módulo Crear Artículo (Admin)** | [http://127.0.0.1:8000/admin/nuevo-producto.php](http://127.0.0.1:8000/admin/nuevo-producto.php) | **Gestor de Inventario:** Acceso directo desde el Admin |
| **Portal Móvil de Repartidores** | [http://127.0.0.1:8000/courier/](http://127.0.0.1:8000/courier/) | **Carlos Morales:** PIN `1101`<br>**Andrés Rodríguez:** PIN `2202`<br>**Luisa Pérez:** PIN `3303` |
| **Webhook Loyverse POS** | [http://127.0.0.1:8000/api/loyverse-webhook.php](http://127.0.0.1:8000/api/loyverse-webhook.php) | **API Externa:** Firma `X-Loyverse-Signature` |

---

## 4. Manual de Usuario: El Cliente Vecino

### Paso 1: Instalar la Tienda en el Celular (PWA)
1. Ingresa a `http://127.0.0.1:8000/` desde el navegador móvil (Chrome o Safari).
2. Toca el menú de opciones del navegador (tres puntos o botón compartir) y selecciona **"Agregar a la pantalla principal"** o **"Instalar aplicación"**.
3. La aplicación se abrirá en pantalla completa (Modo Standalone) con el ícono de la tienda y cargará instantáneamente.

### Paso 2: Buscar Productos y Combos de Ahorro
* **Filtro por Categorías:** Desliza el carrusel superior para explorar: *Abarrotes y Granos*, *Lácteos y Huevos*, *Bebidas y Refrescos*, *Aseo y Cuidado del Hogar* o *Combos Familiares de Ahorro*.
* **Búsqueda por Teclado:** Escribe el nombre o marca en la barra de búsqueda (ej. `Arroz Diana`, `Huevos`, `Café`).
* **Búsqueda por Voz 🎙️:** Toca el ícono del micrófono junto al buscador. El sistema solicitará permiso para el micrófono; di lo que necesitas en voz alta (ej. *"leche y huevos"*) y los productos se filtrarán automáticamente.

### Paso 3: Usar la Canasta y Autodetección GPS
1. Añade productos pulsando el botón `+` en cada tarjeta. La barra inferior verde mostrará el número de ítems y el subtotal en tiempo real.
2. Toca **"Ver Canasta 👉"** para abrir el panel de compra.
3. En la sección **Zona de Despacho**, pulsa el botón **"📍 Detectar mi zona automáticamente por GPS"**. El sistema calculará tu distancia a la tienda con precisión satelital:
   * **≤ 1.5 km:** Selecciona **Zona Primaria** (Envío GRATIS y promesa de entrega en ≤ 45 min).
   * **1.5 a 3.5 km:** Selecciona **Zona Secundaria** (Tarifa plana de $3.000 COP, 45 a 60 min).

### Paso 4: Cupones, Repetir Pedido y Suscripciones
* **Cupón de Bienvenida:** Ingresa el código `PRIMERACOMPRA5K` en compras mayores a $25.000 COP para obtener un descuento inmediato de **$5.000 COP**.
* **1-Click Reorder:** Cuando vuelvas a comprar en la tienda, verás el banner azul **"🔁 ¿Repetir tu último pedido?"**; tócalo para cargar automáticamente tu surtido anterior sin volver a seleccionar producto por producto.
* **Suscripción Quincenal:** Marca la casilla **"📅 Suscribirme a la Canasta Básica Quincenal"** si deseas que la tienda te despache automáticamente este mismo mercado a domicilio los días 15 y 30 de cada mes.

### Paso 5: Elegir Medio de Pago y Enviar por WhatsApp
Selecciona tu preferencia de pago al recibir:
1. **💵 Efectivo:** Ingresa en *"¿Con cuánto vas a pagar?"* para que el mensajero lleve el cambio exacto empacado.
2. **📱 Nequi:** Realiza la transferencia al número oficial de la tienda (`300 123 4567`) en cuanto el mensajero llegue a tu puerta y muéstrale el comprobante digital.
3. **🤝 Fiado Digital:** Válido para vecinos habituales con cupo activo. El valor se cargará a tu libreta digital para pago en tu corte quincenal.
4. Verifica que la casilla de **Habeas Data (Ley 1581 de 2012)** esté marcada y haz clic en **"PEDIR POR WHATSAPP 📲"**. Se abrirá tu aplicación de mensajería con el pedido formateado listo para enviar.

---

## 5. Manual de Usuario: El Tendero / Administrador

El Centro de Control Operativo (`/admin/`) centraliza todas las operaciones de la tienda distribuidas en 8 pestañas tácticas:

```
[🛵 Pedidos & Despacho]  [💰 Conciliación Caja]  [🔄 Loyverse & Paridad]  [💬 Plantillas WhatsApp]
[📊 Tablero KPIs & GA4]  [🎯 Volantes QR & Meta] [👥 Matriz RFM]         [🤝 Fiado Digital]
```

### 1. Gestión de Despacho y Monitoreo de SLA (Pestaña 1)
* Muestra los pedidos en cola con cálculo de tiempo transcurrido vs la meta de 45 minutos (SLA).
* Permite asignar o reasignar el pedido a uno de los 3 mensajeros aliados con un solo clic.
* Incluye el checklist de empaque estandarizado ($800 COP/pedido): separación de alimentos y productos químicos, bolsa sellada y factura/comprobante anexo.

### 2. Conciliación Diaria de Caja (Pestaña 2)
* Cuadre de caja al cierre del día: separa los ingresos recibidos en efectivo físico por cada mensajero y las transferencias acreditadas en la cuenta Nequi de la tienda.
* Identifica pedidos pendientes de liquidación y valida el cuadre perfecto sin descuadres.

### 3. POS Loyverse y Paridad de Precios (Pestaña 3)
* Muestra el estado de la sincronización con el punto de venta Loyverse POS.
* La auditoría automática alerta si algún precio del catálogo digital difiere del precio en caja física, con un botón para **"Igualar Precios en 1 Clic"**.

### 4. Publicar Nuevos Artículos con EAN-13 ([`admin/nuevo-producto.php`](admin/nuevo-producto.php))
* Formulario completo para dar de alta nuevos abarrotes o combos.
* Autogenera el código SKU interno y el código de barras **EAN-13** listo para pistolas lectoras ópticas.
* Muestra una previsualización en vivo en la pantalla de un smartphone a la derecha para ver cómo lucirá el producto para los clientes antes de guardarlo.

### 5. Matriz de Segmentación RFM y Retención (Pestaña 7)
Agrupa automáticamente a los clientes del barrio en 4 cuadrantes:
* **Vecinos Campeones ⭐:** Compran 3+ veces por semana. Acción: Trato prioritario y muestras de nuevos productos.
* **Clientes Leales Quincenales:** Compran en las fechas de quincena. Acción: Promover suscripciones automáticas.
* **Vecinos en Riesgo de Abandono ⚠️:** Más de 18 días sin pedir. Acción: Botón directo para disparar cupón de reactivación por WhatsApp.
* **Nuevos Clientes:** Adquiridos por pauta o volantes QR. Acción: Mensaje de bienvenida y puntos de fidelización.

### 6. Cuaderno Digital de Cuentas Vecino — Fiado Digital (Pestaña 8)
* Lista de clientes autorizados con cupo aprobado, saldo consumido y cupo disponible.
* Alertas de fecha de corte (días 15 y 30 de cada mes).
* Botón **"📲 Enviar Estado"** para remitir al cliente por WhatsApp el saldo pendiente con recordatorio de pago por Nequi o efectivo en mostrador.
* Tabla de **Canastas Básicas Quincenales** programadas para alistamiento en bodega.

---

## 6. Manual de Usuario: El Repartidor Aliado

La aplicación web para mensajeros está ubicada en [`/courier/`](courier/) y está diseñada para operarse con guantes o con una sola mano sobre la motocicleta o bicicleta.

```
       📱 PANTALLA REPARTIDOR
┌─────────────────────────────────┐
│ 🛵 PORTAL REPARTIDOR            │
│ Bienvenido, Carlos Morales      │
│ [🟢 En Turno Activo]            │
├─────────────────────────────────┤
│ Pedido #EB-2611-101             │
│ Cliente: Mariana Gómez          │
│ Dirección: Cra 27 # 61-15       │
│                                 │
│ [🗺️ Abrir Maps] [📍 Waze]       │
│ [💬 WhatsApp Cliente]           │
│                                 │
│ Total a Cobrar: $54.500 COP     │
│ Método: 💵 Efectivo (Cambio)    │
│                                 │
│ [🚀 Marcar En Camino]           │
│ [✅ Marcar Entregado]           │
└─────────────────────────────────┘
```

### Procedimiento de Entrega:
1. **Inicio de Turno:** Ingresa a `/courier/` y digita tu PIN de 4 dígitos:
   * **Carlos Morales:** `1101`
   * **Andrés Rodríguez:** `2202`
   * **Luisa Pérez:** `3303`
2. **Revisión del Pedido:** Verifica los productos empacados, el nombre del cliente y la dirección exacta.
3. **Navegación Satelital:** Pulsa el botón **"🗺️ Google Maps"** o **"📍 Waze"** para abrir el navegador GPS con la ruta óptima hacia la casa del cliente.
4. **Coordinación de Llegada:** Si el timbre está averiado o requieres indicaciones, pulsa **"💬 Chat WhatsApp"** para avisar al cliente que estás abajo.
5. **Cobro y Confirmación:**
   * Si es **Efectivo:** Entrega el cambio exacto que indica la pantalla.
   * Si es **Nequi:** Verifica que el cliente te muestre la pantalla de confirmación exitosa con la hora y monto exacto.
6. **Cierre de Entrega:** Pulsa **"✅ Marcar Entregado"** para liberar tu disponibilidad en el panel del tendero y pasar al siguiente domicilio.

---

## 7. Protocolo de Pruebas Automatizadas

El proyecto cuenta con dos suites de verificación integral ejecutables desde la terminal:

### 1. Suite de Regresión de Historias de Usuario (HU01 – HU21)
Valida el cumplimiento de las 21 historias de usuario del Product Backlog:
```bash
php C:\Users\Vss\.gemini\antigravity\brain\2750a7fd-c2e6-4ba9-b321-31578916aa2e\scratch\test_suite.php
```

### 2. Suite de Verificación de los 6 Pilares Estratégicos
Valida PWA, cálculo geodésico Haversine GPS, autenticación por PIN, Fiado Digital, Webhook Loyverse, CAPI Meta y Habeas Data:
```bash
php C:\Users\Vss\.gemini\antigravity\brain\2750a7fd-c2e6-4ba9-b321-31578916aa2e\scratch\test_strategic_improvements.php
```

Ambas suites deben reportar **100% de pruebas aprobadas sin errores**.

---

## 8. Resolución de Problemas Frecuentes (FAQ)

### ¿Qué hacer si el navegador no detecta la ubicación GPS?
* Asegúrate de otorgar permisos de ubicación cuando el navegador lo solicite.
* Si el GPS está desactivado en el dispositivo, el cliente puede seleccionar manualmente entre **Zona Primaria** o **Zona Secundaria** sin que el pedido se bloquee.

### ¿Cómo actualizo el inventario si vendo en el mostrador físico?
* El punto de venta **Loyverse POS** envía automáticamente una notificación webhook a `/api/loyverse-webhook.php` cada vez que se emite un recibo físico o se actualiza una existencia, descontando el producto del catálogo online inmediatamente.
* También puedes pulsar **"Sincronizar Inventario Ahora"** desde la pestaña Loyverse en `/admin/`.

### ¿Dónde se almacenan los datos de pedidos y clientes?
* Todos los datos están centralizados en `data/store_data.json`, garantizando portabilidad instantánea, respaldo sencillo y compatibilidad tanto en entornos PHP puros como bajo contenedores Docker y WordPress.

---

## 📚 Documentación y Artefactos del Proyecto

| Carpeta | Contenido |
| :--- | :--- |
| **[`docs/scrum/`](docs/scrum/)** | [`PRODUCT_BACKLOG.md`](docs/scrum/PRODUCT_BACKLOG.md), [`SPRINT_BACKLOG.md`](docs/scrum/SPRINT_BACKLOG.md) y [`Compilado Daily Scrum - Tienda EcommerceBoys (morado).pdf`](docs/scrum/Compilado%20Daily%20Scrum%20-%20Tienda%20EcommerceBoys%20(morado).pdf) |
| **[`docs/arquitectura/`](docs/arquitectura/)** | [`TIENDA_ECOMMERCEBOYS.md`](docs/arquitectura/TIENDA_ECOMMERCEBOYS.md), [`ESTRUCTURA_Y_FUNCIONALIDADES.md`](docs/arquitectura/ESTRUCTURA_Y_FUNCIONALIDADES.md), [`CAMBIOS_IMPLEMENTACION_TIENDA.md`](docs/arquitectura/CAMBIOS_IMPLEMENTACION_TIENDA.md) y [`CHANGELOG.md`](docs/arquitectura/CHANGELOG.md) |
| **[`docs/presentacion/`](docs/presentacion/)** | [`DIAPOSITIVAS_ECOMMERCEBOYS.md`](docs/presentacion/DIAPOSITIVAS_ECOMMERCEBOYS.md) y [`Tienda_EcommerceBoys_Presentacion.pptx`](docs/presentacion/Tienda_EcommerceBoys_Presentacion.pptx) |
| **[`artefactos/`](artefactos/README.md)** | Especificaciones de interfaces, menús/flujos, taxonomías, 22 capturas reales y rediseño Minimalista Violeta |

---
*Tienda EcommerceBoys — Tecnología hiperlocal al servicio del comercio vecinal.*
