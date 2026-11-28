<?php
/**
 * Centro Legal de Comercio Electrónico — Tienda Los Duques
 *
 * Cumplimiento normativo Colombia:
 * - Ley 1480 de 2011 (Estatuto del Consumidor: Art. 47 Retracto, Art. 50 CE, Art. 51 Reversión)
 * - Decreto 587 de 2016 (Reversión del pago)
 * - Ley 527 de 1999 (Comercio Electrónico y Mensajes de Datos)
 * - Ley 1581 de 2012 y Decreto 1377 de 2013 (Protección de Datos Personales / Habeas Data)
 */

if (!class_exists('EcommerceBoys_Store_Plugin')) {
    require_once dirname(__DIR__) . '/wp-content/plugins/ecommerceboys-store/ecommerceboys-store.php';
}
$plugin = EcommerceBoys_Store_Plugin::get_instance();
$data = ecommerceboys_load_store_data(dirname(__DIR__) . '/data/store_data.json');
$store = $data['store'] ?? [];
$legal = $store['legal'] ?? [];

$section = strtolower(trim((string)($_GET['sec'] ?? ($legal_section ?? 'terminos'))));
if (!in_array($section, ['terminos', 'privacidad', 'retracto', 'pqrs'], true)) {
    $section = 'terminos';
}

$titles = [
    'terminos' => 'Términos y Condiciones',
    'privacidad' => 'Política de Protección de Datos (Habeas Data)',
    'retracto' => 'Derecho de Retracto y Reversión de Pago',
    'pqrs' => 'Canal PQRS y Derechos ARCO',
];

$business_name = $legal['business_name'] ?? 'Tienda Los Duques S.A.S.';
$nit = $legal['nit'] ?? '901.845.320-4';
$legal_rep = $legal['legal_rep'] ?? 'Alberto Galvis';
$address = $store['address'] ?? 'Calle 29D # 21 - 45, Barrio Pie de la Popa';
$city = $store['city'] ?? 'Cartagena, Colombia';
$phone = $store['whatsapp_display'] ?? '+57 300 123 4567';
$contact_email = $legal['contact_email'] ?? 'contacto@tiendalosduques.co';
$pqrs_email = $legal['pqrs_email'] ?? 'pqrs@tiendalosduques.co';
$support_hours = $legal['support_hours'] ?? 'Lunes a Domingo de 7:00 a.m. a 9:00 p.m.';
$sic_url = $legal['sic_url'] ?? 'https://www.sic.gov.co';
$policy_version = $legal['policy_version'] ?? 'v1.0-2026';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($titles[$section]); ?> — <?php echo htmlspecialchars($store['name'] ?? 'Tienda Los Duques'); ?></title>
  <meta name="description" content="<?php echo htmlspecialchars($titles[$section]); ?> de <?php echo htmlspecialchars($business_name); ?> en <?php echo htmlspecialchars($city); ?>. Cumplimiento Ley 1480 de 2011 y Ley 1581 de 2012.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/catalog.css">
  <style>
    body { padding-bottom: 48px; }
    .legal-shell { max-width: 980px; margin: 28px auto; padding: 0 24px; }
    @media (max-width: 640px) { .legal-shell { padding: 0 16px; margin: 18px auto; } }
    .legal-nav { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px; }
    .legal-tab {
      padding: 10px 14px; font-size: 12.5px; font-weight: 600; text-decoration: none;
      color: var(--muted); background: #fff; border: 1px solid var(--line); border-radius: 2px;
    }
    .legal-tab:hover { border-color: var(--tint-border); color: var(--ink); }
    .legal-tab.active { background: var(--ink); color: #fff; border-color: var(--ink); }
    .legal-card { background: #fff; border: 1px solid var(--line); padding: 28px 30px; box-shadow: var(--shadow); }
    @media (max-width: 640px) { .legal-card { padding: 20px 16px; } }
    .legal-kicker { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .1em; color: var(--primary); margin-bottom: 6px; }
    .legal-h1 { font-size: 22px; font-weight: 700; color: var(--ink); letter-spacing: -.4px; margin-bottom: 10px; }
    .legal-meta { font-size: 12px; color: var(--muted); padding-bottom: 16px; border-bottom: 1px solid var(--line); margin-bottom: 20px; line-height: 1.7; }
    .legal-section { display: none; }
    .legal-section.active { display: block; }
    .legal-section h2 { font-size: 15.5px; font-weight: 700; color: var(--ink); margin: 20px 0 8px; }
    .legal-section p, .legal-section li { font-size: 13.5px; color: var(--muted); line-height: 1.75; }
    .legal-section ul { margin: 8px 0 12px 20px; }
    .legal-info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; background: var(--bg); border: 1px solid var(--line); padding: 16px; margin: 14px 0 18px; }
    @media (max-width: 640px) { .legal-info-grid { grid-template-columns: 1fr; } }
    .legal-info-item small { display: block; font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: var(--faint); }
    .legal-info-item strong { font-size: 13px; color: var(--ink); }
    .sic-box { margin-top: 20px; background: var(--tint); border: 1px solid var(--tint-border); padding: 14px 16px; font-size: 12.5px; color: var(--deep); line-height: 1.65; }
    .sic-box a { color: var(--deep); font-weight: 700; }
    .pqrs-form { margin-top: 16px; display: grid; gap: 14px; }
    .pqrs-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    @media (max-width: 640px) { .pqrs-row { grid-template-columns: 1fr; } }
    .pqrs-feedback { display: none; padding: 12px 14px; font-size: 13px; font-weight: 600; border: 1px solid var(--ok-line); background: var(--ok-bg); color: var(--ok); }
    .pqrs-feedback.is-error { border-color: #FECACA; background: var(--bad-bg); color: var(--bad); }
  </style>
</head>
<body>
  <header class="site-header">
    <div class="header-wrapper">
      <div class="brand-box">
        <div class="brand-icon">EB</div>
        <div>
          <div class="brand-title">Tienda <span>Los Duques</span></div>
          <div class="brand-sub"><?php echo htmlspecialchars($address . ' · ' . $city); ?></div>
        </div>
      </div>
      <div class="header-actions">
        <nav class="header-links">
          <a href="/" class="btn-header-link">Volver al catálogo</a>
        </nav>
      </div>
    </div>
  </header>

  <main class="legal-shell">
    <nav class="legal-nav" aria-label="Documentación legal">
      <a href="/terminos" class="legal-tab <?php echo $section === 'terminos' ? 'active' : ''; ?>" data-sec="terminos">Términos y Condiciones</a>
      <a href="/privacidad" class="legal-tab <?php echo $section === 'privacidad' ? 'active' : ''; ?>" data-sec="privacidad">Habeas Data (Ley 1581)</a>
      <a href="/retracto" class="legal-tab <?php echo $section === 'retracto' ? 'active' : ''; ?>" data-sec="retracto">Retracto y Reversión (Ley 1480)</a>
      <a href="/pqrs" class="legal-tab <?php echo $section === 'pqrs' ? 'active' : ''; ?>" data-sec="pqrs">Canal PQRS y Derechos ARCO</a>
    </nav>

    <div class="legal-card">
      <div class="legal-kicker">Cumplimiento Comercio Electrónico Colombia · Versión <?php echo htmlspecialchars($policy_version); ?></div>
      <h1 class="legal-h1"><?php echo htmlspecialchars($titles[$section]); ?></h1>
      <div class="legal-meta">
        Responsable legal: <strong><?php echo htmlspecialchars($business_name); ?></strong> · NIT: <strong><?php echo htmlspecialchars($nit); ?></strong> · Domicilio: <strong><?php echo htmlspecialchars($address . ', ' . $city); ?></strong>
      </div>

      <div class="legal-info-grid">
        <div class="legal-info-item"><small>Razón Social y NIT</small><strong><?php echo htmlspecialchars($business_name . ' · NIT ' . $nit); ?></strong></div>
        <div class="legal-info-item"><small>Representante Legal</small><strong><?php echo htmlspecialchars($legal_rep); ?></strong></div>
        <div class="legal-info-item"><small>Correo Oficial / PQRS</small><strong><?php echo htmlspecialchars($pqrs_email); ?></strong></div>
        <div class="legal-info-item"><small>Teléfono / Horario de Atención</small><strong><?php echo htmlspecialchars($phone . ' · ' . $support_hours); ?></strong></div>
      </div>

      <!-- 1. TÉRMINOS Y CONDICIONES -->
      <section class="legal-section <?php echo $section === 'terminos' ? 'active' : ''; ?>" id="sec-terminos">
        <h2>1. Identificación del Proveedor (Art. 50 Ley 1480 de 2011 y Ley 527 de 1999)</h2>
        <p>El presente sitio web es operado por <strong><?php echo htmlspecialchars($business_name); ?></strong>, identificada con NIT <strong><?php echo htmlspecialchars($nit); ?></strong>, establecimiento de comercio ubicado en <strong><?php echo htmlspecialchars($address . ', ' . $city); ?></strong>, teléfono WhatsApp <strong><?php echo htmlspecialchars($phone); ?></strong> y correo electrónico <strong><?php echo htmlspecialchars($contact_email); ?></strong>.</p>

        <h2>2. Precios, Impuestos y Paridad con Mostrador</h2>
        <p>Todos los precios publicados en el catálogo digital están expresados en <strong>pesos colombianos ($ COP)</strong>, incluyen los impuestos aplicables conforme a la normativa tributaria vigente y mantienen paridad exacta con los precios del mostrador físico en punto de venta (Loyverse POS). Antes de confirmar cualquier orden, el cliente visualiza de forma discriminada el subtotal, el costo de envío ($0 COP en Zona Primaria; $3.000 COP en Zona Secundaria), los descuentos aplicables y el valor total a pagar.</p>

        <h2>3. Perfeccionamiento del Pedido y Tiempos de Entrega</h2>
        <p>De conformidad con la <strong>Ley 527 de 1999</strong>, la aceptación expresa del cliente en el formulario de compra y el envío de la orden constituyen un mensaje de datos válido. Para la <strong>Zona Primaria</strong> (radio ≤ 1.5 km desde Pie de la Popa, Cartagena), la promesa de entrega es de <strong>≤ 45 minutos</strong> sin costo de domicilio; para la <strong>Zona Secundaria</strong> (1.5 a 2.5 km), el tiempo estimado es de <strong>45 a 60 minutos</strong> con tarifa plana de $3.000 COP.</p>

        <h2>4. Medios de Pago Disponibles</h2>
        <ul>
          <li><strong>Pago contra entrega en Efectivo:</strong> con cálculo previo de cambio exacto.</li>
          <li><strong>Transferencia Nequi contra entrega:</strong> verificación de comprobante al momento de la entrega.</li>
          <li><strong>Wompi Online (Sandbox / Pasarela Certificada):</strong> pago por adelantado mediante tarjeta, Nequi, PSE o Bancolombia procesado en infraestructura externa certificada PCI-DSS sin almacenar datos financieros en este sitio.</li>
          <li><strong>Fiado Digital (Cuenta Vecino):</strong> línea de crédito local exclusiva para vecinos previamente autorizados, con corte los días 15 y 30 de cada mes.</li>
        </ul>

        <h2>5. Garantía de Calidad y Productos Perecederos</h2>
        <p>En caso de recibir un producto vencido, averiado o que no corresponda al pedido, el cliente podrá solicitar el cambio inmediato sin costo adicional o la devolución del dinero reportándolo a través de WhatsApp o del <a href="/pqrs">Canal PQRS</a> dentro de las 24 horas siguientes a la recepción.</p>
      </section>

      <!-- 2. HABEAS DATA -->
      <section class="legal-section <?php echo $section === 'privacidad' ? 'active' : ''; ?>" id="sec-privacidad">
        <h2>1. Responsable del Tratamiento (Ley 1581 de 2012 y Decreto 1377 de 2013)</h2>
        <p><strong><?php echo htmlspecialchars($business_name); ?></strong> (NIT <?php echo htmlspecialchars($nit); ?>), domiciliada en <?php echo htmlspecialchars($address . ', ' . $city); ?>, correo <strong><?php echo htmlspecialchars($pqrs_email); ?></strong>, es responsable del tratamiento de los datos personales suministrados por clientes, vecinos y usuarios.</p>

        <h2>2. Datos Recolectados y Finalidades</h2>
        <ul>
          <li><strong>Datos de identificación y contacto:</strong> nombre, número telefónico WhatsApp, dirección de entrega, barrio y notas de acceso, utilizados exclusivamente para procesar, despachar y confirmar pedidos.</li>
          <li><strong>Datos transaccionales y fidelización:</strong> historial de órdenes, saldo de puntos WhatsApp y estado de Cuenta Vecino (Fiado Digital).</li>
          <li><strong>Datos de navegación y analítica (opcionales):</strong> métricas de uso mediante Google Analytics 4 y Meta Pixel, sujetas a las preferencias elegidas en el banner de consentimiento (Google Consent Mode v2).</li>
        </ul>

        <h2>3. Circulación Restringida y Seguridad</h2>
        <p>Los datos de entrega (nombre, dirección, teléfono y valor a recaudar) se comparten únicamente con el mensajero aliado asignado para ejecutar el domicilio. No vendemos ni cedemos bases de datos a terceros con fines ajenos a la operación de la tienda.</p>

        <h2>4. Derechos del Titular (ARCO) y Vigencia</h2>
        <p>Como titular de los datos tienes derecho a <strong>Conocer, Actualizar, Rectificar y Suprimir</strong> tu información personal, así como a <strong>revocar la autorización</strong> otorgada, presentando una solicitud a través de <a href="/pqrs">nuestro canal PQRS / ARCO</a> o escribiendo a <strong><?php echo htmlspecialchars($pqrs_email); ?></strong>. Los datos permanecerán almacenados mientras exista relación comercial o deber legal de conservación.</p>
      </section>

      <!-- 3. RETRACTO Y REVERSIÓN -->
      <section class="legal-section <?php echo $section === 'retracto' ? 'active' : ''; ?>" id="sec-retracto">
        <h2>1. Derecho de Retracto (Artículo 47 de la Ley 1480 de 2011)</h2>
        <p>El consumidor podrá ejercer el derecho de retracto dentro de los <strong>cinco (5) días hábiles</strong> siguientes a la entrega del bien, devolviendo el producto por los mismos medios y en las mismas condiciones en que lo recibió (empaque original sellado y sin señales de uso). La tienda realizará el reembolso íntegro dentro de un plazo máximo de treinta (30) días calendario.</p>
        <p><strong>Excepción legal aplicable a víveres:</strong> Conforme al numeral 4 del artículo 47 de la Ley 1480 de 2011, se exceptúan del derecho de retracto los bienes que por su naturaleza no puedan ser devueltos o puedan deteriorarse o caducar con rapidez (productos perecederos, refrigerados, abiertos o de consumo inmediato), salvo garantía por defecto o mal estado.</p>

        <h2>2. Reversión del Pago Electrónico (Art. 51 Ley 1480 y Decreto 587 de 2016)</h2>
        <p>Cuando la compra se haya realizado mediante un instrumento de pago electrónico (por ejemplo a través de la pasarela <strong>Wompi</strong>: tarjeta débito/crédito, PSE o Nequi), el consumidor podrá solicitar la reversión del pago dentro de los <strong>cinco (5) días hábiles</strong> siguientes a la fecha en que tuvo noticia de la operación fraudulenta o no solicitada, o de cuando debió haber recibido el producto sin entrega o con defecto.</p>
        <ul>
          <li>Para iniciar la reversión, radica tu solicitud en el <a href="/pqrs">Formulario PQRS</a> indicando el número de pedido, la causal legal y la referencia de transacción, y notifica igualmente a tu entidad emisora del medio de pago.</li>
        </ul>
      </section>

      <!-- 4. CANAL PQRS Y ARCO -->
      <section class="legal-section <?php echo $section === 'pqrs' ? 'active' : ''; ?>" id="sec-pqrs">
        <h2>Radicar Petición, Queja, Reclamo, Retracto o Solicitud Habeas Data (ARCO)</h2>
        <p>Diligencia este formulario para obtener un número de radicado inmediato. Las solicitudes de Habeas Data y PQRS serán atendidas dentro de los términos establecidos por la Ley 1581 de 2012 y la Ley 1480 de 2011.</p>

        <form id="pqrsForm" class="pqrs-form">
          <div class="pqrs-row">
            <div class="form-group" style="margin-bottom:0;">
              <label class="form-label" for="pqrsType">Tipo de solicitud *</label>
              <select id="pqrsType" class="form-control" required>
                <option value="peticion">Petición</option>
                <option value="queja">Queja</option>
                <option value="reclamo">Reclamo / Garantía</option>
                <option value="retracto">Derecho de Retracto (Art. 47 Ley 1480)</option>
                <option value="reversion">Reversión del Pago (Decreto 587/2016)</option>
                <option value="arco_habeas">Habeas Data / Derechos ARCO (Ley 1581)</option>
              </select>
            </div>
            <div class="form-group" style="margin-bottom:0;">
              <label class="form-label" for="pqrsOrderId">ID de Pedido / Referencia (opcional)</label>
              <input type="text" id="pqrsOrderId" class="form-control" placeholder="Ej: EB-2611-042">
            </div>
          </div>

          <div class="pqrs-row">
            <div class="form-group" style="margin-bottom:0;">
              <label class="form-label" for="pqrsName">Nombre completo *</label>
              <input type="text" id="pqrsName" class="form-control" required placeholder="Ej: Mariana Gómez">
            </div>
            <div class="form-group" style="margin-bottom:0;">
              <label class="form-label" for="pqrsPhone">Teléfono WhatsApp *</label>
              <input type="tel" id="pqrsPhone" class="form-control" required placeholder="Ej: 3012345678">
            </div>
          </div>

          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="pqrsEmail">Correo electrónico para notificación</label>
            <input type="email" id="pqrsEmail" class="form-control" placeholder="tu@correo.com">
          </div>

          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" for="pqrsDesc">Detalle de tu solicitud *</label>
            <textarea id="pqrsDesc" class="form-control" rows="4" required placeholder="Describe los hechos, el producto o los datos sobre los cuales ejerces tu derecho..."></textarea>
          </div>

          <label style="display:flex;gap:10px;align-items:flex-start;font-size:12px;color:var(--muted);">
            <input type="checkbox" id="pqrsHabeas" required style="margin-top:3px;">
            <span>Autorizo expresamente a <strong><?php echo htmlspecialchars($business_name); ?></strong> el tratamiento de mis datos personales para tramitar esta solicitud conforme a la <a href="/privacidad">Política de Protección de Datos (Ley 1581 de 2012)</a>.</span>
          </label>

          <button type="submit" class="btn-whatsapp-checkout" id="btnSubmitPqrs">Radicar solicitud oficial</button>
          <div id="pqrsFeedback" class="pqrs-feedback"></div>
        </form>
      </section>

      <div class="sic-box">
        <strong>Autoridad de Protección al Consumidor en Colombia:</strong> En caso de inconformidad, puedes acudir ante la
        <a href="<?php echo htmlspecialchars($sic_url); ?>" target="_blank" rel="noopener noreferrer">Superintendencia de Industria y Comercio (SIC — www.sic.gov.co)</a>
        · Línea nacional 01 8000 910165.
      </div>
    </div>
  </main>

  <script>
    (function () {
      const form = document.getElementById('pqrsForm');
      const feedback = document.getElementById('pqrsFeedback');
      if (!form) return;

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('btnSubmitPqrs');
        btn.disabled = true;
        btn.textContent = 'Radicando...';
        feedback.style.display = 'none';
        feedback.className = 'pqrs-feedback';

        try {
          const resp = await fetch('/api/pqrs.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              type: document.getElementById('pqrsType').value,
              order_id: document.getElementById('pqrsOrderId').value.trim(),
              name: document.getElementById('pqrsName').value.trim(),
              phone: document.getElementById('pqrsPhone').value.trim(),
              email: document.getElementById('pqrsEmail').value.trim(),
              description: document.getElementById('pqrsDesc').value.trim(),
              habeas_accepted: document.getElementById('pqrsHabeas').checked
            })
          });
          const data = await resp.json();
          feedback.style.display = 'block';
          if (resp.ok && data.success) {
            feedback.textContent = data.message;
            form.reset();
          } else {
            feedback.classList.add('is-error');
            feedback.textContent = data.message || 'No se pudo radicar la solicitud.';
          }
        } catch (err) {
          feedback.style.display = 'block';
          feedback.classList.add('is-error');
          feedback.textContent = 'Error de conexión al radicar la solicitud.';
        } finally {
          btn.disabled = false;
          btn.textContent = 'Radicar solicitud oficial';
        }
      });
    })();
  </script>
</body>
</html>
