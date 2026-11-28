# Categorías de Productos y Taxonomía del Catálogo — Tienda EcommerceBoys

> **Fuente verificada:** [`data/store_data.json`](../../data/store_data.json), [`public/assets/js/catalog.js`](../../public/assets/js/catalog.js), [`class-family-combos.php`](../../wp-content/plugins/ecommerceboys-store/includes/class-family-combos.php)  
> **Total verificado:** **71 productos** distribuidos en **6 categorías comerciales** (+ filtro `Todos los productos`), todos con **stock $\ge 30$ unidades**, **100% paridad de precios** (`price == counter_price`) e imagen local en `public/assets/images/products/`.

---

## 1. Mapa General de Categorías y Distribución

```mermaid
flowchart TD
    Root["🛒 Catálogo Completo (71 productos)"] --> C0["Todos los productos (data-cat='all')"]
    Root --> C1["Combos Familiares ⭐ (combos) · 5"]
    Root --> C2["Abarrotes & Despensa (abarrotes) · 28"]
    Root --> C3["Lácteos & Huevos (lacteos) · 11"]
    Root --> C4["Bebidas & Snacks (bebidas) · 11"]
    Root --> C5["Aseo & Limpieza (aseo) · 6"]
    Root --> C6["Farmacia & Botiquín 💊 (farmacia) · 10"]
```

| Orden | ID | Nombre Visible en Carrusel | Badge de Categoría | Cantidad | Rango de Precios (COP) | Stock Mín–Máx |
| :---: | :--- | :--- | :--- | :---: | :---: | :---: |
| 0 | `all` | `Todos los productos` | — *(Píldora por defecto)* | **71** | \$1.800 – \$42.000 | 30 – 80 un. |
| 1 | `combos` | `Combos Familiares ⭐` | `Ahorro Especial` | **5** | \$21.900 – \$42.000 | 30 – 40 un. |
| 2 | `abarrotes` | `Abarrotes & Despensa` | `Canasta Familiar` | **28** | \$2.400 – \$21.500 | 35 – 75 un. |
| 3 | `lacteos` | `Lácteos & Huevos` | `Frescos` | **11** | \$3.900 – \$17.500 | 30 – 80 un. |
| 4 | `bebidas` | `Bebidas & Snacks` | `Frías & Snacks` | **11** | \$4.200 – \$16.800 | 35 – 60 un. |
| 5 | `aseo` | `Aseo & Limpieza` | `Hogar` | **6** | \$4.900 – \$14.200 | 35 – 55 un. |
| 6 | `farmacia` | `Farmacia & Botiquín 💊` | `Salud & Cuidado` | **10** | \$1.800 – \$9.500 | 35 – 80 un. |

![Vista filtrada de categoría Farmacia y Botiquín](../capturas/05-catalogo-categoria-farmacia.png)

---

## 2. Taxonomía de Estados de Disponibilidad y Etiquetas de Producto

Cada tarjeta del catálogo (`renderProducts()` en `catalog.js`) y el backend (`determine_stock_status()` en `class-loyverse-pos.php`) clasifican cada ítem según tres categorías de estado:

| Código | Regla de Inventario | Etiqueta Visible | Clase CSS / Badge | Comprable |
| :--- | :--- | :--- | :--- | :---: |
| `in_stock` | `stock > 3` | `Disponible` | `.badge-stock.in_stock` / `badge-success` | Sí |
| `low_stock` | `1 <= stock <= 3` | `¡Últimas X!` / `¡Últimas X unidades!` | `.badge-stock.low_stock` / `badge-warning` | Sí |
| `out_of_stock` | `stock <= 0` | `Agotado` | `.badge-stock.out_of_stock` / `badge-danger` | No (botón `+` deshabilitado) |

Etiquetas adicionales por producto:
* **Sello de Paridad:** `✓ Precio mostrador` (`.parity-check`).
* **Etiqueta de Ahorro (Combos):** `.badge-savings` (`Ahorras $X COP (-Y%)`) + `.combo-items-preview` + clase `.is-combo`.

---

## 3. Detalle por Categoría (71 Artículos Verificados)

### 3.1 `combos` — Combos Familiares ⭐ (5 artículos)

| SKU | Producto | Marca | Presentación | Precio Combo | Precio Mostrador | Stock |
| :--- | :--- | :--- | :--- | :---: | :---: | :---: |
| `COMBO-001` | Combo Desayuno Familiar | Tienda Selección | Combo 4 productos | \$28.500 | \$28.500 | 35 |
| `COMBO-002` | Combo Almuerzo Casero Completo | Tienda Selección | Combo 5 productos | \$34.900 | \$34.900 | 30 |
| `COMBO-003` | Combo Aseo Hogar Impecable | Tienda Selección | Combo 5 productos | \$24.500 | \$24.500 | 40 |
| `COMBO-004` | Combo Picada & Asado Vecinal | Tienda Selección | Combo Fin de Semana | \$42.000 | \$42.000 | 30 |
| `COMBO-005` | Combo Merienda & Lonchera Escolar | Tienda Selección | Combo Infantil | \$21.900 | \$21.900 | 35 |

### 3.2 `abarrotes` — Abarrotes & Despensa (28 artículos)

| SKU | Producto | Marca | Presentación | Precio Web / Mostrador | Stock |
| :--- | :--- | :--- | :--- | :---: | :---: |
| `AB-001` | Arroz Diana Blanco Grano Largo 5kg | Diana | Bolsa 5kg | \$21.500 | 60 |
| `AB-002` | Aceite Vegetal Gourmet Familiar 1000ml | Gourmet | Botella 1000ml | \$11.800 | 50 |
| `AB-003` | Pan Tajado Blanco Bimbo Tradicional 600g | Bimbo | Empaque 600g | \$6.800 | 40 |
| `AB-004` | Café Tradicional Sello Rojo Tostión Media 250g | Sello Rojo | Paquete 250g | \$7.200 | 45 |
| `AB-005` | Azúcar Blanca Refinada Manuelita 2.5kg | Manuelita | Bolsa 2.5kg | \$10.900 | 50 |
| `AB-006` | Sal Marina Refinada Yodada Refisal 1kg | Refisal | Bolsa 1kg | \$2.400 | 70 |
| `AB-007` | Lentejas Seleccionadas Diana Grano Entero 500g | Diana | Bolsa 500g | \$4.100 | 45 |
| `AB-008` | Fríjol Cargamanto Rojo Seleccionado Diana 500g | Diana | Bolsa 500g | \$6.500 | 35 |
| `AB-009` | Harina de Maíz Blanco Harina P.A.N. 1kg | P.A.N. | Paquete 1kg | \$4.800 | 65 |
| `AB-010` | Spaghetti Tradicional Pastas Doria con Nutrivit 500g | Doria | Paquete 500g | \$3.900 | 55 |
| `AB-011` | Atún Lomitos en Aceite de Girasol Van Camp's 160g | Van Camp's | Lata abre fácil 160g | \$6.900 | 50 |
| `AB-012` | Salsa de Tomate Fruco Tradicional Doypack 400g | Fruco | Doypack con tapa 400g | \$5.200 | 45 |
| `AB-013` | Mayonesa Fruco con Jugo de Limón Doypack 380g | Fruco | Doypack 380g | \$6.400 | 35 |
| `AB-014` | Panela Redonda 100% Caña de Azúcar El Trébol 1000g | El Trébol | Bloque 1000g | \$4.600 | 40 |
| `AB-015` | Chocolate Tradicional de Mesa Corona Pastillas 500g | Corona | Paquete 500g (16 pastillas) | \$8.200 | 45 |
| `ABA-116` | Arroz Diana Blanco Grano Largo 1kg | Diana | Bolsa 1000g | \$4.600 | 75 |
| `ABA-117` | Arroz Diana Blanco Grano Largo 2.5kg | Diana | Bolsa 2500g | \$11.200 | 50 |
| `ABA-118` | Aceite Vegetal Gourmet Familiar 500ml | Gourmet | Botella 500ml | \$6.800 | 45 |
| `ABA-119` | Aceite de Girasol Premier 1000ml | Premier | Botella 1000ml | \$10.900 | 40 |
| `ABA-120` | Café Águila Roja Tradicional Molido 250g | Águila Roja | Paquete 250g | \$7.800 | 60 |
| `ABA-121` | Café Águila Roja Tradicional Molido 125g | Águila Roja | Paquete 125g | \$4.100 | 65 |
| `ABA-122` | Azúcar Morena Natural Incauca 1000g | Incauca | Bolsa 1000g | \$4.900 | 55 |
| `ABA-123` | Pastas Doria Conchas de Trigo 250g | Doria | Bolsa 250g | \$2.400 | 70 |
| `ABA-124` | Galletas Saltín Noel Tradicional Paquete x3 Tacos 400g | Noel | Paquete x3 tacos (400g) | \$6.300 | 50 |
| `ABA-125` | Avena en Hojuelas Quaker Tradicional Bolsa 500g | Quaker | Bolsa 500g | \$5.500 | 45 |
| `ABA-126` | Fécula de Maíz Maizena Tradicional Caja 200g | Maizena | Caja 200g | \$3.900 | 55 |
| `ABA-127` | Salchichón Cervecero Zenú Tradicional 500g | Zenú | Pieza 500g | \$9.800 | 40 |
| `ABA-128` | Salchichas Tipo Viena Zenú en Lata Abre Fácil 150g | Zenú | Lata 150g | \$5.100 | 60 |

### 3.3 `lacteos` — Lácteos & Huevos (11 artículos)

| SKU | Producto | Marca | Presentación | Precio Web / Mostrador | Stock |
| :--- | :--- | :--- | :--- | :---: | :---: |
| `LAC-041` | Arequipe Tradicional Colanta Vaso 250g | Colanta | Vaso plástico 250g | \$5.800 | 40 |
| `LAC-001` | Panal de Huevos Rojos de Granja Tamaño AA x30 Unidades | Granja Santa Anita | Canasta x30 | \$17.500 | 40 |
| `LAC-002` | Leche Entera Colanta Pasteurizada Homogeneizada 1L | Colanta | Bolsa 1000ml | \$4.600 | 80 |
| `LAC-003` | Queso Costeño Duro Tradicional Para Rallar 500g | Lácteos del Caribe | Bloque empacado al vacío 500g | \$13.900 | 35 |
| `LAC-004` | Mantequilla con Sal Tradicional Colanta Barra 250g | Colanta | Barra 250g | \$7.600 | 30 |
| `LAC-005` | Yogur Entero con Dulce Sabor Fresa Alpina Garrafa 1000g | Alpina | Garrafa plástica 1000g | \$8.900 | 35 |
| `LAC-006` | Crema de Leche Espesa Alquería Tetra Pack 200g | Alquería | Tetra Pack 200g | \$3.900 | 40 |
| `LAC-007` | Quesito Antioqueño Fresco Pasteurizado Colanta 400g | Colanta | Empaque al vacío 400g | \$9.800 | 30 |
| `LAC-108` | Leche Condensada La Lechera Lata 395g | Nestlé La Lechera | Lata 395g | \$7.900 | 45 |
| `LAC-109` | Leche Deslactosada Colanta Pasteurizada 1L | Colanta | Bolsa 1000ml | \$5.200 | 70 |
| `LAC-110` | Suero Costeño con Sal Colanta Vaso 400g | Colanta | Vaso 400g | \$6.400 | 40 |

### 3.4 `bebidas` — Bebidas & Snacks (11 artículos)

| SKU | Producto | Marca | Presentación | Precio Web / Mostrador | Stock |
| :--- | :--- | :--- | :--- | :---: | :---: |
| `BEB-001` | Agua Pura Brisa Sin Gas Bidón Retráctil 5 Litros | Brisa | Garrafa 5 Litros | \$6.500 | 45 |
| `BEB-002` | Gaseosa Coca-Cola Sabor Original Botella PET 1.5L | Coca-Cola | Botella no retornable 1.5L | \$5.400 | 50 |
| `BEB-003` | Gaseosa La Nuestra Colombiana Postobón Botella 1.5L | Postobón | Botella PET 1.5L | \$4.700 | 45 |
| `BEB-004` | Jugo de Fruta Hit Sabor a Mora Botella Familiar 1.5L | Hit | Botella 1.5L | \$4.900 | 35 |
| `BEB-005` | Papas Fritas Onduladas Margarita Sabor a Pollo 115g | Margarita | Bolsa familiar 115g | \$4.900 | 40 |
| `BEB-006` | Pasabocas de Maíz Trociscos Frito-Lay Queso Picante 110g | Frito-Lay | Bolsa 110g | \$4.200 | 35 |
| `BEB-007` | Cerveza Águila Original Rubia Six-Pack Lata 330ml | Bavaria | Six-pack 6 latas de 330ml | \$16.800 | 40 |
| `SNA-108` | Galletas Rellenas Festival Chocolate Pack x4 Paquetes | Noel | Pack x4 paquetes | \$4.800 | 60 |
| `SNA-109` | Chocolatina Jet Tradicional Paquete x12 Unidades de 12g | Jet | Paquete x12 barras | \$8.400 | 50 |
| `BEB-110` | Gaseosa Manzana Postobón Botella PET 1.5L | Postobón | Botella 1.5 Litros | \$4.800 | 50 |
| `SNA-111` | Papas Fritas Onduladas Margarita Sabor a Limón 110g | Margarita | Bolsa 110g | \$5.500 | 55 |

### 3.5 `aseo` — Aseo & Limpieza (6 artículos)

| SKU | Producto | Marca | Presentación | Precio Web / Mostrador | Stock |
| :--- | :--- | :--- | :--- | :---: | :---: |
| `ASEO-001` | Detergente en Polvo Activo Fab Bicarbonato Floral 2kg | Fab | Bolsa 2kg | \$14.200 | 40 |
| `ASEO-002` | Blanqueador Desinfectante Líquido Clorox Triple Acción 1000ml | Clorox | Botella con tapa de seguridad 1000ml | \$4.900 | 50 |
| `ASEO-003` | Suavizante de Telas Suavitel Aroma Fresco Manantial 850ml | Suavitel | Botella 850ml | \$7.800 | 35 |
| `ASEO-004` | Lavaplatos Líquido Concentrado Axion Poder Limón 450ml | Axion | Botella dosificadora 450ml | \$6.200 | 45 |
| `ASEO-005` | Papel Higiénico Familia Acolchamax Mega Rollo x4 Unidades | Familia | Paquete x4 rollos | \$8.900 | 55 |
| `ASEO-006` | Jabón en Barra Antibacterial Protex Avena Pack x3 de 110g | Protex | Pack x3 barras de 110g | \$9.500 | 40 |

### 3.6 `farmacia` — Farmacia & Botiquín 💊 (10 artículos)

| SKU | Producto | Marca | Presentación | Precio Web / Mostrador | Stock |
| :--- | :--- | :--- | :--- | :---: | :---: |
| `FAR-101` | Acetaminofén 500mg Genfar Blíster x10 Tabletas | Genfar | Blíster x10 tab | \$2.500 | 60 |
| `FAR-102` | Ibuprofeno 400mg MK Blíster x10 Cápsulas Blandas | MK | Blíster x10 cap | \$5.800 | 50 |
| `FAR-103` | Dolex Gripa Alivio Rápido Sobre x6 Tabletas | Dolex | Sobre x6 tab | \$7.200 | 45 |
| `FAR-104` | Sal de Frutas Lúa Alivio de la Pesadez Sobre x5g | Lúa | Sobre x5g | \$1.800 | 80 |
| `FAR-105` | Alka-Seltzer Antiácido Efervescente Caja x12 Tabletas | Bayer | Caja x12 tab | \$9.500 | 40 |
| `FAR-106` | Bonfiest Plus Efervescente Alivio Guayabo Sobre Individual | Bonfiest | Sobre 7g | \$2.200 | 70 |
| `FAR-107` | Ungüento Vick VapoRub Frasco Pequeño 12g | Vick | Frasco 12g | \$4.500 | 35 |
| `FAR-108` | Curitas Adhesivas Curity Clásicas Caja x10 Unidades | Curity | Caja x10 und | \$3.200 | 55 |
| `FAR-109` | Alcohol Antiséptico 70% JGB Frasco 300ml | JGB | Frasco 300ml | \$4.800 | 40 |
| `FAR-110` | Noxpirin Total Antigripal Cápsulas Caja x4 Unidades | Noxpirin | Caja x4 cap | \$4.200 | 50 |
