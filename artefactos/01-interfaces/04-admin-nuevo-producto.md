# Interfaz 4: Creador de Artículos y Combos — Administrador

> **Ruta:** `/admin/nuevo-producto.php`  
> **Archivos fuente:** [`admin/nuevo-producto.php`](../../admin/nuevo-producto.php), [`admin/assets/admin.css`](../../admin/assets/admin.css), [`security.php`](../../wp-content/plugins/ecommerceboys-store/includes/security.php)  
> **Control de acceso:** Exclusivo para rol `admin` (`dueno`). Si accede un usuario con rol `caja` recibe **HTTP 403 Acceso restringido**.

---

## 1. Pantallas de Seguridad y Control de Acceso

* **Sin sesión:** Redirige a la pantalla de Login PIN Administrativo (`401`).
* **Rol insuficiente (`caja`):** Muestra la pantalla de bloqueo `Acceso restringido` con botón `Volver` (`index.php`) y formulario `Cambiar Usuario` (`eb_auth_action=logout`).

![Pantalla de acceso restringido HTTP 403 para rol caja](../capturas/14c-admin-forbidden-403.png)

---

## 2. Estructura del Formulario en 2 Columnas (`#createProductForm`)

### Header Administrativo (`.admin-header`)
* Título `🏪 Añadir Nuevo Artículo — Tienda EcommerceBoys` + badge `CREADOR DE ARTÍCULOS`.
* Botones de navegación: `⬅️ Volver al Centro Operativo` (`index.php`), `📱 Abrir Catálogo Móvil` (`../`) y `🚪 Salir`.

### Alertas de Resultado
* **Éxito:** Banner verde con `SKU`, `EAN-13`, `Stock Inicial` y CTA `📱 Ver en Catálogo Online`.
* **Error:** Banner rojo si falta nombre, precio $\le 0$, token CSRF inválido o URL de imagen no permitida (`ecommerceboys_is_valid_image_url`).

### Columna Principal (Izquierda — 4 Cards)

| Sección | Campos y Controles | Comportamiento Especial |
| :--- | :--- | :--- |
| **1. Identificación y Clasificación** | Nombre (`#prodName`), Select Categoría (`#prodCategory`, 6 categorías), Marca (`#prodBrand`), SKU (`#prodSku` + `Autogenerar`), EAN-13 (`#prodBarcode` + `Generar`), Descripción (`#prodDesc`). | `autoGenerateSku()` asigna prefijo de 3 letras + número; `autoGenerateBarcode()` genera prefijo colombiano `770...` (13 dígitos). |
| **2. Precios y Paridad con Mostrador (`[HU04]`)** | Precio Web (`#prodPrice`), Precio Mostrador Loyverse (`#prodCounterPrice`), caja comparativa y botón `✓ Igualar Precios`. | `checkParity()` evalúa en tiempo real `Paridad 100% Garantizada` vs `Desfase de Precios Detectado` (muestra diferencia en `$ COP`). |
| **3. Especificaciones Físicas y Logística** | Presentación (`#prodUnit`), Peso/Volumen (`#prodWeight`), Conservación (`#prodStorage`), Origen (`#prodOrigin`). | Información visible en las píldoras del modal de detalle al cliente. |
| **4. Combos Familiares (`[HU03]`)** | Checkbox `#checkIsCombo` (`¿Es un Combo Familiar?`), Precio Regular (`#prodOriginalPrice`), `#comboSavingsDisplay` y `#prodComboItems` (1 por línea). | Al marcar `#checkIsCombo`, despliega `#comboFieldsBox`, cambia categoría a `combos` y calcula `Ahorras $X COP (-Y%)`. |

![Formulario principal de creación de artículo con paridad y vista previa móvil](../capturas/14-admin-nuevo-producto.png)

### Columna Lateral (Derecha — 2 Cards)

| Card | Controles y Widgets | Comportamiento |
| :--- | :--- | :--- |
| **Foto del Producto & Vista Previa Móvil** | Input URL (`#prodImage`), **5 presets rápidos** (`🍚 Abarrotes`, `🥛 Lácteos`, `🥤 Bebidas`, `🧼 Aseo`, `⭐ Combo`) y tarjeta `.card-preview-mobile`. | Actualiza en vivo imagen (`../assets/...`), badge stock, badge ahorro combo, categoría/marca, título, unidad y precios tachado/actual. |
| **Existencias en Bodega (`[HU05]`)** | Input Stock (`#prodStock`, default `30`), `#stockStatusPreview`, checkbox `Sincronizar con POS Loyverse`, botones `💾 Guardar y Publicar en Tienda` y `Limpiar Formulario`. | Cambia semáforo entre `En Stock Disponible (>3)`, `Stock Crítico (1–3)` y `Agotado (0)`. |

![Sección desplegada de Combo Familiar con cálculo de ahorro y vista previa móvil](../capturas/14b-admin-nuevo-producto-combo.png)
