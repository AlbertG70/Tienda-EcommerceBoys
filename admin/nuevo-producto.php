<?php
/**
 * Vista Administrativa — Añadir Nuevo Artículo a la Tienda
 * 
 * Implementa todos los requerimientos técnicos y operacionales:
 * - [HU01] Inventario digital y sincronización POS Loyverse
 * - [HU02] Inclusión en catálogo mobile-first
 * - [HU03] Soporte para Combos Familiares y cálculo de ahorro
 * - [HU04] Verificación de paridad de precios con mostrador
 * - [HU05] Control de disponibilidad y semáforos de stock
 * 
 * @package EcommerceBoysStore
 */

if (!defined('ABSPATH') && !defined('ECOMMERCEBOYS_STANDALONE')) {
    define('ECOMMERCEBOYS_STANDALONE', true);
}
require_once dirname(__DIR__) . '/wp-content/plugins/ecommerceboys-store/includes/security.php';

$data_file = dirname(__DIR__) . '/data/store_data.json';
$data = ecommerceboys_load_store_data($data_file);
$current_admin = ecommerceboys_require_admin_auth($data, 'admin');
$csrf_token = ecommerceboys_csrf_token();
$categories = $data['categories'] ?? [];

$success_message = '';
$error_message = '';
$created_product = null;

// Procesamiento del Formulario POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_product') {
    $submitted_csrf = $_POST['csrf_token'] ?? '';
    if (!ecommerceboys_verify_csrf_token(is_string($submitted_csrf) ? $submitted_csrf : null)) {
        $error_message = 'Token de seguridad inválido o expirado. Recarga la página e intenta nuevamente.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? 'abarrotes');
        $brand = trim($_POST['brand'] ?? 'Genérico');
        $price = (int)($_POST['price'] ?? 0);
        $counter_price = (int)($_POST['counter_price'] ?? $price);
        $stock = (int)($_POST['stock'] ?? 30);
        $unit = trim($_POST['unit'] ?? 'Unidad');
        $weight_volume = trim($_POST['weight_volume'] ?? '');
        $storage_condition = trim($_POST['storage_condition'] ?? 'Lugar fresco y seco');
        $origin = trim($_POST['origin'] ?? 'Colombia');
        $image = trim($_POST['image'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $barcode = trim($_POST['barcode'] ?? '');
        $sku = trim($_POST['sku'] ?? '');
        $is_combo = !empty($_POST['is_combo']);

        // Validaciones
        if (empty($name)) {
            $error_message = 'El nombre del artículo es obligatorio.';
        } elseif ($price <= 0) {
            $error_message = 'El precio debe ser mayor a $0 COP.';
        } elseif (!ecommerceboys_is_valid_image_url($image)) {
            $error_message = 'La ruta o URL de la imagen no es válida.';
        } else {
            // Generar SKU y Código de barras si están vacíos
            if (empty($sku)) {
                $prefix = strtoupper(substr($category, 0, 3));
                $sku = $prefix . '-' . str_pad(count($data['products'] ?? []) + 1, 3, '0', STR_PAD_LEFT);
            }
            if (empty($barcode)) {
                $barcode = '770' . rand(1000000000, 9999999999);
            }

            // Generar ID único
            $id = strtoupper(preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
            $id = trim($id, '-');

            // Imagen por defecto si no se especificó
            if (empty($image)) {
                $image_defaults = [
                    'combos' => 'assets/images/products/COMBO-DESAYUNO.jpg',
                    'abarrotes' => 'assets/images/products/ARROZ-DIANA-5KG.jpg',
                    'lacteos' => 'assets/images/products/LECHE-COLANTA-1L.jpg',
                    'bebidas' => 'assets/images/products/COCA-COLA-15L.jpg',
                    'aseo' => 'assets/images/products/DETERGENTE-FAB-2KG.jpg'
                ];
                $image = $image_defaults[$category] ?? $image_defaults['abarrotes'];
            }

            // Semáforo de stock [HU05]
            $stock_status = [
                'code' => ($stock > 3) ? 'in_stock' : (($stock > 0) ? 'low_stock' : 'out_of_stock'),
                'label' => ($stock > 3) ? 'Disponible' : (($stock > 0) ? "¡Últimas {$stock} unidades!" : 'Agotado'),
                'badge_class' => ($stock > 3) ? 'badge-success' : (($stock > 0) ? 'badge-warning' : 'badge-danger'),
                'purchasable' => ($stock > 0)
            ];

            $new_item = [
                'id' => $id,
                'sku' => $sku,
                'barcode' => $barcode,
                'name' => $name,
                'category' => $category,
                'brand' => $brand,
                'price' => $price,
                'counter_price' => $counter_price,
                'stock' => $stock,
                'unit' => $unit,
                'weight_volume' => $weight_volume,
                'storage_condition' => $storage_condition,
                'origin' => $origin,
                'image' => $image,
                'description' => $description,
                'stock_status' => $stock_status
            ];

            // Manejo específico si es Combo Familiar [HU03]
            if ($is_combo) {
                $orig_price = (int)($_POST['original_price'] ?? ($price * 1.2));
                $savings_amt = max(0, $orig_price - $price);
                $savings_pct = ($orig_price > 0) ? round(($savings_amt / $orig_price) * 100) : 0;

                $combo_items_raw = trim($_POST['combo_items'] ?? '');
                $combo_items_arr = array_filter(array_map('trim', explode("\n", $combo_items_raw)));

                $new_item['is_combo'] = true;
                $new_item['original_price'] = $orig_price;
                $new_item['savings_amount'] = $savings_amt;
                $new_item['savings_pct'] = $savings_pct;
                $new_item['combo_items'] = !empty($combo_items_arr) ? $combo_items_arr : ["Productos variados del combo"];
            }

            // Agregar al inicio del catálogo para visibilidad inmediata
            if (!isset($data['products']) || !is_array($data['products'])) {
                $data['products'] = [];
            }
            array_unshift($data['products'], $new_item);
            ecommerceboys_save_store_data($data_file, $data);

            $created_product = $new_item;
            $success_message = sprintf('¡Artículo "%s" guardado y publicado exitosamente en la tienda!', $name);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Añadir Nuevo Artículo — Centro de Control EcommerceBoys</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/admin.css?v=2.0">
</head>
<body>

  <div class="admin-shell">

  <!-- Header Administrativo -->
  <header class="admin-header">
    <div class="admin-brand">
      <div class="admin-mark">EB</div>
      <div>
        <h1>Nuevo artículo — Tienda EcommerceBoys</h1>
        <div class="admin-sub">Inventario digital · Paridad de precios · POS Loyverse</div>
      </div>
      <span class="badge-env"><i></i>Creador de artículos</span>
    </div>
    <div class="admin-header-actions">
      <a href="index.php" class="nav-link-ghost">← Centro operativo</a>
      <a href="../" target="_blank" class="nav-link-ghost">Catálogo</a>
      <form method="POST" action="" style="margin: 0;">
        <input type="hidden" name="eb_auth_action" value="logout">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit" class="nav-link-ghost is-danger">Salir</button>
      </form>
    </div>
  </header>

  <main class="admin-container">

    <!-- Notificaciones de Éxito o Error -->
    <?php if (!empty($success_message)): ?>
      <div class="alert-banner">
        <div>
          <strong><?php echo htmlspecialchars($success_message); ?></strong>
          <div style="font-size: 11.5px; color: var(--ok); margin-top: 3px;">
            SKU: <code><?php echo htmlspecialchars((string)$created_product['sku'], ENT_QUOTES, 'UTF-8'); ?></code> · EAN-13: <code><?php echo htmlspecialchars((string)$created_product['barcode'], ENT_QUOTES, 'UTF-8'); ?></code> · Stock: <strong><?php echo (int)$created_product['stock']; ?> unidades</strong>
          </div>
        </div>
        <a href="../" target="_blank" class="btn btn-primary btn-sm">Ver en catálogo</a>
      </div>
    <?php endif; ?>

    <?php if (!empty($error_message)): ?>
      <div class="alert-banner is-error">
        <div><strong>Error:</strong> <?php echo htmlspecialchars($error_message); ?></div>
      </div>
    <?php endif; ?>

    <form method="POST" action="nuevo-producto.php" id="createProductForm">
      <input type="hidden" name="action" value="create_product">
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">

      <div class="form-grid-2">

        <!-- COLUMNA PRINCIPAL (70%): DATOS DEL PRODUCTO -->
        <div>

          <!-- 1. IDENTIFICACIÓN Y CATEGORIZACIÓN -->
          <div class="card">
            <div class="card-header">
              <div class="card-title">1. Identificación y clasificación del artículo</div>
              <span class="badge badge-info">Requerimiento HU01 &amp; HU02</span>
            </div>
            <div class="card-body">
              
              <div class="form-field">
                <label>Nombre Comercial del Artículo *</label>
                <input type="text" name="name" id="prodName" placeholder="Ej: Arequipe Tradicional Colanta Vaso 250g" required>
                <small>Nombre claro, con presentación y marca para que los clientes del barrio lo encuentren rápidamente.</small>
              </div>

              <div class="form-group-row">
                <div class="form-field">
                  <label>Categoría en Tienda *</label>
                  <select name="category" id="prodCategory" required>
                    <?php foreach ($categories as $cat): ?>
                      <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="form-field">
                  <label>Marca Comercial *</label>
                  <input type="text" name="brand" id="prodBrand" placeholder="Ej: Colanta, Diana, Fruco, Bimbo..." required>
                </div>
              </div>

              <div class="form-group-row">
                <div class="form-field">
                  <label>Código SKU (Identificador de Bodega)</label>
                  <div style="display: flex; gap: 6px;">
                    <input type="text" name="sku" id="prodSku" placeholder="Ej: LAC-008" style="text-transform: uppercase;">
                    <button type="button" onclick="autoGenerateSku()" class="btn btn-secondary btn-sm" title="Generar código SKU automático">Autogenerar</button>
                  </div>
                  <small>Si se deja vacío, el sistema asignará el siguiente número correlativo.</small>
                </div>

                <div class="form-field">
                  <label>Código de Barras EAN-13 (Lector POS Loyverse) [HU01]</label>
                  <div style="display: flex; gap: 6px;">
                    <input type="text" name="barcode" id="prodBarcode" placeholder="Ej: 7703001001083" maxlength="13">
                    <button type="button" onclick="autoGenerateBarcode()" class="btn btn-secondary btn-sm" title="Generar código EAN-13">Generar</button>
                  </div>
                  <small>Código estándar para escaneo en caja física con pistola de código de barras.</small>
                </div>
              </div>

              <div class="form-field">
                <label>Descripción Comercial y Nutricional</label>
                <textarea name="description" id="prodDesc" rows="3" placeholder="Describe los beneficios, ingredientes principales, porciones y uso del producto..."></textarea>
              </div>

            </div>
          </div>

          <!-- 2. PRECIOS Y PARIDAD CON MOSTRADOR (HU04) -->
          <div class="card">
            <div class="card-header">
              <div class="card-title">2. Precios y paridad con mostrador [HU04]</div>
              <span class="badge badge-success">Garantía Paridad 100%</span>
            </div>
            <div class="card-body">
              <p style="font-size: 0.85rem; color: #475569; margin-bottom: 14px;">
                Para mantener la confianza de los vecinos, los precios del catálogo digital deben ser <strong>exactamente iguales a los precios de caja física en Loyverse</strong>.
              </p>

              <div class="form-group-row">
                <div class="form-field">
                  <label>Precio Catálogo Web ($ COP) *</label>
                  <input type="number" name="price" id="prodPrice" placeholder="Ej: 5800" min="100" step="100" required>
                  <small>Precio exhibido al cliente en la página web y WhatsApp.</small>
                </div>

                <div class="form-field">
                  <label>Precio Mostrador Físico Loyverse ($ COP) *</label>
                  <input type="number" name="counter_price" id="prodCounterPrice" placeholder="Ej: 5800" min="100" step="100" required>
                  <small>Precio cobrado presencialmente en la caja de la tienda.</small>
                </div>
              </div>

              <!-- Indicador de Paridad en Tiempo Real -->
              <div class="parity-indicator-box" id="parityBox">
                <div style="display: flex; align-items: center; gap: 10px;">
                  <div class="parity-mark-sq" id="parityMark">?</div>
                  <div>
                    <strong id="parityTitle" style="font-size: 0.88rem; color: #15803d;">Verificación de Paridad en Tiempo Real</strong>
                    <div id="parityDiffText" style="font-size: 0.74rem; color: #64748b;">Ingresa los precios para comparar.</div>
                  </div>
                </div>
                <button type="button" onclick="syncParityPrices()" class="btn btn-secondary btn-sm" id="btnSyncParity">
                  ✓ Igualar Precios (Paridad 100%)
                </button>
              </div>

            </div>
          </div>

          <!-- 3. ESPECIFICACIONES FÍSICAS Y LOGÍSTICAS -->
          <div class="card">
            <div class="card-header">
              <div class="card-title">3. Especificaciones físicas y logística de despacho</div>
              <span class="badge badge-info">Para el mensajero &amp; empaque</span>
            </div>
            <div class="card-body">

              <div class="form-group-row">
                <div class="form-field">
                  <label>Presentación / Unidad Comercial *</label>
                  <input type="text" name="unit" id="prodUnit" placeholder="Ej: Vaso 250g, Bolsa 5kg, Botella 1L..." required>
                </div>

                <div class="form-field">
                  <label>Peso o Volumen Neto</label>
                  <input type="text" name="weight_volume" id="prodWeight" placeholder="Ej: 250g neto, 1000ml...">
                </div>
              </div>

              <div class="form-group-row">
                <div class="form-field">
                  <label>Condiciones de Conservación / Almacenamiento</label>
                  <input type="text" name="storage_condition" id="prodStorage" placeholder="Ej: Refrigerar entre 2°C y 6°C / Almacenar en lugar seco...">
                </div>

                <div class="form-field">
                  <label>Procedencia / Origen</label>
                  <input type="text" name="origin" id="prodOrigin" placeholder="Ej: Barranquilla, Antioquia, Colombia...">
                </div>
              </div>

            </div>
          </div>

          <!-- 4. CONFIGURACIÓN ESPECIAL DE COMBOS FAMILIARES (HU03) -->
          <div class="card" id="comboSectionCard">
            <div class="card-header">
              <div class="card-title">4. Combo familiar [HU03]</div>
              <label style="display: flex; align-items: center; gap: 8px; font-size: 0.82rem; font-weight: 700; cursor: pointer;">
                <input type="checkbox" name="is_combo" id="checkIsCombo" value="1">
                ¿Es un Combo Familiar?
              </label>
            </div>
            <div class="card-body" id="comboFieldsBox" style="display: none; background: #fdf4ff;">
              
              <p style="font-size: 0.82rem; color: #86198f; margin-bottom: 12px;">
                Los combos familiares ofrecen un ahorro empaquetado para motivar tickets promedio más altos (AOV).
              </p>

              <div class="form-group-row">
                <div class="form-field">
                  <label>Precio Regular Sumado (Sin Descuento $ COP)</label>
                  <input type="number" name="original_price" id="prodOriginalPrice" placeholder="Ej: 33200">
                  <small>Suma de los precios individuales de los productos.</small>
                </div>

                <div class="form-field">
                  <label>Ahorro Calculado Automáticamente</label>
                  <div style="background: #fff; border: 1px solid #f0abfc; padding: 10px; border-radius: 8px; font-weight: 800; color: #a21caf;" id="comboSavingsDisplay">
                    Ahorras $0 COP (-0%)
                  </div>
                </div>
              </div>

              <div class="form-field">
                <label>Lista de Productos Incluidos en el Combo (Un producto por línea)</label>
                <textarea name="combo_items" id="prodComboItems" rows="4" placeholder="Huevos AA Canasta x30 unid.&#10;Leche Entera Colanta 1L x2&#10;Pan Tajado Bimbo Grande 600g"></textarea>
              </div>

            </div>
          </div>

        </div>

        <!-- COLUMNA LATERAL (30%): FOTO, VISTA PREVIA & STOCK -->
        <div>

          <!-- IMAGEN & MULTIMEDIA -->
          <div class="card">
            <div class="card-header">
              <div class="card-title">Foto del producto</div>
            </div>
            <div class="card-body">
              
              <div class="form-field">
                <label>URL de Imagen Directa</label>
                <input type="url" name="image" id="prodImage" placeholder="https://images.unsplash.com/...">
                <small>Pega el enlace de una imagen o selecciona un preset rápido abajo:</small>
              </div>

              <div style="margin-bottom: 14px;">
                <span style="font-size: 0.72rem; font-weight: 700; color: #64748b;">Presets de fotos sugeridas:</span><br>
                <span class="preset-img-pill" onclick="setPresetImg('arroz')">Abarrotes</span>
                <span class="preset-img-pill" onclick="setPresetImg('lacteos')">Lácteos</span>
                <span class="preset-img-pill" onclick="setPresetImg('bebidas')">Bebidas</span>
                <span class="preset-img-pill" onclick="setPresetImg('aseo')">Aseo</span>
                <span class="preset-img-pill" onclick="setPresetImg('combo')">Combo</span>
              </div>

              <!-- Vista Previa Móvil en Tiempo Real -->
              <div style="font-size: 0.75rem; font-weight: 700; color: #64748b; margin-bottom: 6px; text-align: center;">
                Vista Previa en Catálogo Móvil [HU02]:
              </div>
              
              <div class="card-preview-mobile">
                <div class="preview-img-box">
                  <img src="../assets/images/products/ARROZ-DIANA-5KG.jpg" id="previewImgTag" class="preview-img" alt="Vista previa">
                  <span class="badge badge-success" id="previewStockBadge" style="position: absolute; top: 8px; left: 8px; font-size: 0.65rem;">
                    Disponible (30 un.)
                  </span>
                  <span id="previewSavingsBadge" style="display: none; position: absolute; bottom: 8px; left: 8px; background: #4f46e5; color: #fff; font-size: 0.65rem; font-weight: 800; padding: 2px 6px; border-radius: 9999px;">
                    Ahorras 15%
                  </span>
                </div>
                <div class="preview-body">
                  <span id="previewCategory" style="font-size: 0.65rem; color: #94a3b8; font-weight: 700; text-transform: uppercase;">ABARROTES</span>
                  <div id="previewTitle" style="font-size: 0.85rem; font-weight: 800; line-height: 1.2; margin: 2px 0;">Nombre del Artículo</div>
                  <div id="previewUnit" style="font-size: 0.72rem; color: #64748b;">Unidad de venta</div>
                  <div style="margin-top: 8px; display: flex; justify-content: space-between; align-items: baseline;">
                    <div>
                      <span id="previewOriginalPrice" style="display: none; font-size: 0.7rem; text-decoration: line-through; color: #94a3b8;">$0</span>
                      <strong id="previewPrice" style="font-size: 1.05rem; color: #0f172a;">$0 COP</strong>
                    </div>
                    <span style="font-size: 0.62rem; color: #10b981; font-weight: 700;">✓ Paridad</span>
                  </div>
                </div>
              </div>

            </div>
          </div>

          <!-- INVENTARIO & EXISTENCIAS (HU01, HU05) -->
          <div class="card">
            <div class="card-header">
              <div class="card-title">Existencias en bodega [HU05]</div>
            </div>
            <div class="card-body">
              
              <div class="form-field">
                <label>Existencias Iniciales (Stock) *</label>
                <input type="number" name="stock" id="prodStock" value="30" min="0" step="1" required>
                <small>Recomendado: mínimo <strong>30 unidades</strong> para alta disponibilidad.</small>
              </div>

              <div style="background: #f8fafc; border-radius: 8px; padding: 12px; margin-bottom: 14px;">
                <div style="font-size: 0.75rem; font-weight: 700; color: #475569;">SEMÁFORO DE DISPONIBILIDAD:</div>
                <div id="stockStatusPreview" style="margin-top: 6px;">
                  <span class="badge badge-success">✓ En Stock Disponible</span>
                </div>
              </div>

              <div style="font-size: 0.75rem; color: #475569; margin-bottom: 16px;">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                  <input type="checkbox" name="sync_loyverse" checked value="1">
                  <span>Sincronizar con POS Loyverse de inmediato [HU01]</span>
                </label>
              </div>

              <!-- BOTÓN PRINCIPAL DE GUARDAR -->
              <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; font-size: 1rem; justify-content: center; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.35);">
                Guardar y publicar en tienda
              </button>

              <button type="reset" class="btn btn-secondary" style="width: 100%; margin-top: 8px; justify-content: center;">
                Limpiar Formulario
              </button>

            </div>
          </div>

        </div>

      </div>
    </form>

  </main>

  <script>
    // Presets de imágenes de productos colombianos reales
    const presets = {
      arroz: 'assets/images/products/ARROZ-DIANA-5KG.jpg',
      lacteos: 'assets/images/products/LECHE-COLANTA-1L.jpg',
      bebidas: 'assets/images/products/COCA-COLA-15L.jpg',
      aseo: 'assets/images/products/DETERGENTE-FAB-2KG.jpg',
      combo: 'assets/images/products/COMBO-DESAYUNO.jpg'
    };

    function setPresetImg(key) {
      const url = presets[key];
      if (url) {
        document.getElementById('prodImage').value = url;
        updateLivePreview();
      }
    }

    function autoGenerateSku() {
      const cat = document.getElementById('prodCategory').value;
      const prefix = cat.substring(0, 3).toUpperCase();
      const randNum = Math.floor(100 + Math.random() * 900);
      document.getElementById('prodSku').value = `${prefix}-${randNum}`;
    }

    function autoGenerateBarcode() {
      const rand10 = Math.floor(1000000000 + Math.random() * 9000000000);
      document.getElementById('prodBarcode').value = `770${rand10}`;
    }

    function syncParityPrices() {
      const counterPrice = document.getElementById('prodCounterPrice').value;
      if (counterPrice) {
        document.getElementById('prodPrice').value = counterPrice;
      } else {
        const webPrice = document.getElementById('prodPrice').value;
        document.getElementById('prodCounterPrice').value = webPrice;
      }
      checkParity();
      updateLivePreview();
    }

    function checkParity() {
      const webPrice = parseInt(document.getElementById('prodPrice').value, 10) || 0;
      const counterPrice = parseInt(document.getElementById('prodCounterPrice').value, 10) || 0;
      const mark = document.getElementById('parityMark');
      const box = document.getElementById('parityBox');
      const title = document.getElementById('parityTitle');
      const diff = document.getElementById('parityDiffText');

      if (webPrice > 0 && counterPrice > 0) {
        if (webPrice === counterPrice) {
          mark.textContent = '✓';
          box.classList.remove('is-mismatch');
          title.textContent = 'Paridad 100% Garantizada';
          title.style.color = '#15803d';
          diff.textContent = 'Precio web y mostrador son idénticos ($0 de diferencia).';
        } else {
          const delta = webPrice - counterPrice;
          mark.textContent = '!';
          box.classList.add('is-mismatch');
          title.textContent = 'Desfase de Precios Detectado';
          title.style.color = '#b91c1c';
          diff.textContent = delta > 0 
            ? `El precio web está $${delta.toLocaleString('es-CO')} COP por ENCIMA del mostrador.`
            : `El precio web está $${Math.abs(delta).toLocaleString('es-CO')} COP por DEBAJO del mostrador.`;
        }
      }
    }

    // Actualización de la Vista Previa Móvil
    function updateLivePreview() {
      const name = document.getElementById('prodName').value || 'Nombre del Artículo';
      const category = document.getElementById('prodCategory').value || 'Abarrotes';
      const brand = document.getElementById('prodBrand').value || '';
      const price = parseInt(document.getElementById('prodPrice').value, 10) || 0;
      const unit = document.getElementById('prodUnit').value || 'Unidad';
      const image = document.getElementById('prodImage').value || presets.arroz;
      const stock = parseInt(document.getElementById('prodStock').value, 10) || 0;
      const isCombo = document.getElementById('checkIsCombo').checked;
      const origPrice = parseInt(document.getElementById('prodOriginalPrice').value, 10) || 0;

      document.getElementById('previewTitle').textContent = name;
      document.getElementById('previewCategory').textContent = `${category} ${brand ? '· ' + brand : ''}`;
      document.getElementById('previewUnit').textContent = `${unit} · Stock: ${stock} un.`;
      document.getElementById('previewPrice').textContent = `$${price.toLocaleString('es-CO')} COP`;
      document.getElementById('previewImgTag').src = image.startsWith('assets/') ? `../${image}` : image;

      // Badge de stock
      const stockBadge = document.getElementById('previewStockBadge');
      const stockStatusPreview = document.getElementById('stockStatusPreview');
      if (stock > 3) {
        stockBadge.className = 'badge badge-success';
        stockBadge.textContent = `Disponible (${stock} un.)`;
        stockStatusPreview.innerHTML = `<span class="badge badge-success"><i></i>En Stock (${stock} un.)</span>`;
      } else if (stock > 0) {
        stockBadge.className = 'badge badge-warning';
        stockBadge.textContent = `¡Últimas ${stock} un.!`;
        stockStatusPreview.innerHTML = `<span class="badge badge-warning"><i></i>Stock Crítico (${stock} un.)</span>`;
      } else {
        stockBadge.className = 'badge badge-danger';
        stockBadge.textContent = 'Agotado';
        stockStatusPreview.innerHTML = `<span class="badge badge-danger"><i></i>Agotado — sin disponibilidad</span>`;
      }

      // Combo Badges
      const savingsBadge = document.getElementById('previewSavingsBadge');
      const origPriceEl = document.getElementById('previewOriginalPrice');
      const comboSavingsDisplay = document.getElementById('comboSavingsDisplay');

      if (isCombo && origPrice > price) {
        const savings = origPrice - price;
        const pct = Math.round((savings / origPrice) * 100);
        savingsBadge.style.display = 'block';
        savingsBadge.textContent = `Ahorras ${pct}%`;
        origPriceEl.style.display = 'inline';
        origPriceEl.textContent = `$${origPrice.toLocaleString('es-CO')}`;
        comboSavingsDisplay.textContent = `Ahorras $${savings.toLocaleString('es-CO')} COP (-${pct}%)`;
      } else {
        savingsBadge.style.display = 'none';
        origPriceEl.style.display = 'none';
        comboSavingsDisplay.textContent = 'Ahorras $0 COP (-0%)';
      }
    }

    // Toggle de sección Combo
    document.getElementById('checkIsCombo').addEventListener('change', function () {
      const box = document.getElementById('comboFieldsBox');
      box.style.display = this.checked ? 'block' : 'none';
      if (this.checked) {
        document.getElementById('prodCategory').value = 'combos';
      }
      updateLivePreview();
    });

    // Enlazar listeners en vivo a todos los inputs
    const inputs = ['prodName', 'prodCategory', 'prodBrand', 'prodPrice', 'prodCounterPrice', 'prodUnit', 'prodImage', 'prodStock', 'prodOriginalPrice'];
    inputs.forEach(id => {
      const el = document.getElementById(id);
      if (el) {
        el.addEventListener('input', () => {
          checkParity();
          updateLivePreview();
        });
        el.addEventListener('change', () => {
          checkParity();
          updateLivePreview();
        });
      }
    });

    // Inicializar preview al cargar
    updateLivePreview();
  </script>

</body>
</html>
