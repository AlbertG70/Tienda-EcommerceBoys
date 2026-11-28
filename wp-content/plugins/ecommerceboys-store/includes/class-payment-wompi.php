<?php
/**
 * Wompi Colombia Payment Gateway Module (Sandbox & Production Ready)
 *
 * Implementa pagos por adelantado en línea (Tarjeta, Nequi, PSE, Bancolombia)
 * bajo arquitectura segura sin almacenar datos sensibles de tarjetas en el servidor propio.
 *
 * @package EcommerceBoysStore
 */

if (!defined('ABSPATH') && !defined('ECOMMERCEBOYS_STANDALONE')) {
    exit;
}

class EcommerceBoys_Payment_Wompi {

    private $data_file;

    public function __construct($data_file = null) {
        $this->data_file = $data_file ?: (dirname(__DIR__, 4) . '/data/store_data.json');
    }

    /**
     * Lee configuración completa de Wompi (incluye secretos solo para uso server-side).
     */
    public function get_config(): array {
        $data = function_exists('ecommerceboys_load_store_data')
            ? ecommerceboys_load_store_data($this->data_file)
            : (file_exists($this->data_file) ? (json_decode(file_get_contents($this->data_file), true) ?: []) : []);

        $saved = $data['wompi_config'] ?? [];
        if (!is_array($saved)) {
            $saved = [];
        }

        $cfg = array_merge([
            'enabled' => true,
            'sandbox' => true,
            'public_key' => 'pub_test_EcommerceBoysSandbox2026',
            'integrity_secret' => 'test_integrity_EcommerceBoys2026',
            'event_secret' => 'test_events_EcommerceBoys2026',
            'currency' => 'COP',
        ], $saved);

        foreach ([
            'WOMPI_PUBLIC_KEY' => 'public_key',
            'WOMPI_INTEGRITY_SECRET' => 'integrity_secret',
            'WOMPI_EVENT_SECRET' => 'event_secret',
        ] as $env_key => $field) {
            $val = getenv($env_key);
            if (is_string($val) && trim($val) !== '') {
                $cfg[$field] = trim($val);
            }
        }

        $env_sandbox = getenv('WOMPI_SANDBOX');
        if (is_string($env_sandbox) && trim($env_sandbox) !== '') {
            $cfg['sandbox'] = in_array(strtolower(trim($env_sandbox)), ['1', 'true', 'yes'], true);
        }

        return $cfg;
    }

    /**
     * Retorna configuración pública segura para el navegador (sin secretos).
     */
    public function get_public_config(): array {
        $cfg = $this->get_config();
        return [
            'enabled' => !empty($cfg['enabled']),
            'sandbox' => !empty($cfg['sandbox']),
            'public_key' => (string)$cfg['public_key'],
            'currency' => (string)($cfg['currency'] ?: 'COP'),
            'checkout_url' => 'https://checkout.wompi.co/p/',
            'supported_methods' => ['CARD', 'NEQUI', 'PSE', 'BANCOLOMBIA_TRANSFER'],
        ];
    }

    /**
     * Genera la firma de integridad SHA-256 requerida por Wompi Colombia.
     * Formato: SHA256(reference + amount_in_cents + currency + integrity_secret)
     */
    public function generate_integrity_signature(string $reference, int $amount_in_cents, string $currency = 'COP'): string {
        $cfg = $this->get_config();
        $secret = (string)($cfg['integrity_secret'] ?? '');
        return hash('sha256', $reference . (string)$amount_in_cents . $currency . $secret);
    }

    /**
     * Crea una sesión/transacción de checkout Wompi para un pedido validado en servidor.
     */
    public function create_sandbox_checkout(string $order_id, int $total_cop, array $customer = []): array {
        $cfg = $this->get_config();
        if (empty($cfg['enabled'])) {
            return ['success' => false, 'message' => 'La pasarela Wompi está deshabilitada.'];
        }

        $total = max(0, $total_cop);
        $amount_in_cents = $total * 100;
        $currency = (string)($cfg['currency'] ?: 'COP');
        $reference = 'WMP-' . preg_replace('/[^A-Z0-9\-]/', '', strtoupper($order_id)) . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $signature = $this->generate_integrity_signature($reference, $amount_in_cents, $currency);

        $tx_record = [
            'reference' => $reference,
            'order_id' => $order_id,
            'amount_cop' => $total,
            'amount_in_cents' => $amount_in_cents,
            'currency' => $currency,
            'integrity_signature' => $signature,
            'sandbox' => !empty($cfg['sandbox']),
            'status' => 'PENDING',
            'payment_method_type' => null,
            'wompi_tx_id' => null,
            'customer_name' => (string)($customer['name'] ?? ''),
            'customer_phone' => (string)($customer['phone'] ?? ''),
            'created_at' => date('c'),
            'updated_at' => date('c'),
        ];

        $data = ecommerceboys_load_store_data($this->data_file);
        if (!isset($data['wompi_transactions']) || !is_array($data['wompi_transactions'])) {
            $data['wompi_transactions'] = [];
        }
        array_unshift($data['wompi_transactions'], $tx_record);
        if (count($data['wompi_transactions']) > 200) {
            $data['wompi_transactions'] = array_slice($data['wompi_transactions'], 0, 200);
        }
        ecommerceboys_save_store_data($this->data_file, $data);

        return [
            'success' => true,
            'reference' => $reference,
            'order_id' => $order_id,
            'amount_cop' => $total,
            'amount_in_cents' => $amount_in_cents,
            'currency' => $currency,
            'public_key' => $cfg['public_key'],
            'signature_integrity' => $signature,
            'sandbox' => !empty($cfg['sandbox']),
            'status' => 'PENDING',
        ];
    }

    /**
     * Simula el procesamiento de pago en ambiente Wompi Sandbox dentro de la página.
     */
    public function simulate_sandbox_payment(string $reference, string $method_type = 'CARD', string $outcome = 'APPROVED', array $meta = []): array {
        $cfg = $this->get_config();
        if (empty($cfg['sandbox'])) {
            return ['success' => false, 'message' => 'La simulación en página solo está permitida en modo Wompi Sandbox.'];
        }

        $allowed_methods = ['CARD', 'NEQUI', 'PSE', 'BANCOLOMBIA_TRANSFER'];
        $clean_method = in_array(strtoupper($method_type), $allowed_methods, true) ? strtoupper($method_type) : 'CARD';
        $clean_outcome = in_array(strtoupper($outcome), ['APPROVED', 'DECLINED', 'VOIDED'], true) ? strtoupper($outcome) : 'DECLINED';

        $data = ecommerceboys_load_store_data($this->data_file);
        $tx_list = &$data['wompi_transactions'];
        if (!is_array($tx_list)) {
            return ['success' => false, 'message' => 'Transacción no encontrada.'];
        }

        $found_idx = null;
        foreach ($tx_list as $idx => $tx) {
            if (($tx['reference'] ?? '') === $reference) {
                $found_idx = $idx;
                break;
            }
        }
        if ($found_idx === null) {
            return ['success' => false, 'message' => 'Referencia Wompi no registrada en el servidor.'];
        }

        $tx = &$tx_list[$found_idx];
        $expected_sig = $this->generate_integrity_signature(
            (string)$tx['reference'],
            (int)$tx['amount_in_cents'],
            (string)$tx['currency']
        );
        if (!hash_equals($expected_sig, (string)($tx['integrity_signature'] ?? ''))) {
            return ['success' => false, 'message' => 'Fallo de verificación de firma de integridad Wompi.'];
        }

        $wompi_tx_id = 'wmp_sbx_' . date('YmdHis') . '_' . substr(bin2hex(random_bytes(3)), 0, 6);
        $tx['status'] = $clean_outcome;
        $tx['payment_method_type'] = $clean_method;
        $tx['wompi_tx_id'] = $wompi_tx_id;
        $tx['sandbox_detail'] = [
            'holder_hint' => substr(preg_replace('/[^\p{L}0-9\s\.\-]/u', '', (string)($meta['label'] ?? $clean_method)), 0, 60),
            'simulated_at' => date('c'),
        ];
        $tx['updated_at'] = date('c');

        $order_id = (string)($tx['order_id'] ?? '');
        $this->apply_transaction_to_order($data, $order_id, $tx);

        ecommerceboys_save_store_data($this->data_file, $data);

        return [
            'success' => true,
            'transaction' => $tx,
            'order_id' => $order_id,
            'payment_approved' => ($clean_outcome === 'APPROVED'),
            'message' => $clean_outcome === 'APPROVED'
                ? 'Pago aprobado en Wompi Sandbox. Tu pedido quedó pagado por adelantado.'
                : 'Transacción rechazada en Wompi Sandbox. Puedes reintentar o elegir pago contra entrega.',
        ];
    }

    /**
     * Verifica firma SHA-256 de webhooks oficiales de Wompi Colombia.
     */
    public function verify_webhook_checksum(array $payload, ?string $header_checksum = null): bool {
        $cfg = $this->get_config();
        $event_secret = (string)($cfg['event_secret'] ?? '');
        if ($event_secret === '') {
            return false;
        }

        $sig = $payload['signature'] ?? [];
        $properties = $sig['properties'] ?? [];
        $checksum = $header_checksum ?: (string)($sig['checksum'] ?? '');
        $timestamp = (string)($payload['timestamp'] ?? '');

        if (!is_array($properties) || empty($properties) || $checksum === '' || $timestamp === '') {
            return false;
        }

        $concat = '';
        $event_data = $payload['data'] ?? [];
        foreach ($properties as $prop_path) {
            $concat .= (string)$this->extract_dot_path($event_data, (string)$prop_path);
        }
        $concat .= $timestamp . $event_secret;
        $computed = hash('sha256', $concat);

        return hash_equals(strtolower($computed), strtolower(trim($checksum)));
    }

    /**
     * Procesa eventos webhook de Wompi (`transaction.updated`).
     */
    public function handle_webhook(array $payload, ?string $header_checksum = null): array {
        if (!$this->verify_webhook_checksum($payload, $header_checksum)) {
            return ['success' => false, 'http_code' => 401, 'message' => 'Firma X-Event-Checksum de Wompi inválida.'];
        }

        $tx_data = $payload['data']['transaction'] ?? [];
        $reference = (string)($tx_data['reference'] ?? '');
        $status = strtoupper((string)($tx_data['status'] ?? 'PENDING'));
        $tx_id = (string)($tx_data['id'] ?? '');
        $method_type = strtoupper((string)($tx_data['payment_method_type'] ?? 'WOMPI'));

        if ($reference === '') {
            return ['success' => false, 'http_code' => 400, 'message' => 'Referencia de transacción ausente.'];
        }

        $data = ecommerceboys_load_store_data($this->data_file);
        if (!isset($data['wompi_transactions']) || !is_array($data['wompi_transactions'])) {
            $data['wompi_transactions'] = [];
        }

        $updated_tx = null;
        foreach ($data['wompi_transactions'] as &$tx) {
            if (($tx['reference'] ?? '') === $reference) {
                $tx['status'] = $status;
                $tx['wompi_tx_id'] = $tx_id ?: ($tx['wompi_tx_id'] ?? null);
                $tx['payment_method_type'] = $method_type;
                $tx['updated_at'] = date('c');
                $updated_tx = $tx;
                break;
            }
        }
        unset($tx);

        if ($updated_tx === null) {
            return ['success' => false, 'http_code' => 404, 'message' => 'Referencia Wompi no encontrada.'];
        }

        $this->apply_transaction_to_order($data, (string)($updated_tx['order_id'] ?? ''), $updated_tx);
        ecommerceboys_save_store_data($this->data_file, $data);

        return [
            'success' => true,
            'http_code' => 200,
            'reference' => $reference,
            'status' => $status,
            'order_id' => $updated_tx['order_id'] ?? null,
        ];
    }

    private function apply_transaction_to_order(array &$data, string $order_id, array $tx): void {
        if ($order_id === '' || empty($data['sample_orders']) || !is_array($data['sample_orders'])) {
            return;
        }
        foreach ($data['sample_orders'] as &$ord) {
            if (($ord['id'] ?? '') !== $order_id) {
                continue;
            }
            $ord['payment_status'] = $tx['status'];
            $ord['payment_details']['wompi_reference'] = $tx['reference'];
            $ord['payment_details']['wompi_tx_id'] = $tx['wompi_tx_id'];
            $ord['payment_details']['wompi_method'] = $tx['payment_method_type'];
            $ord['payment_details']['sandbox'] = !empty($tx['sandbox']);
            if (($tx['status'] ?? '') === 'APPROVED') {
                $ord['payment_reconciled'] = true;
                $ord['payment_details']['voucher_ref'] = $tx['wompi_tx_id'];
                $ord['reconciled_at'] = date('c');
                $ord['reconciled_by'] = !empty($tx['sandbox']) ? 'wompi_sandbox' : 'wompi_webhook';
            }
            break;
        }
        unset($ord);
    }

    private function extract_dot_path(array $data, string $path) {
        $segments = explode('.', $path);
        $curr = $data;
        foreach ($segments as $seg) {
            if (!is_array($curr) || !array_key_exists($seg, $curr)) {
                return '';
            }
            $curr = $curr[$seg];
        }
        return is_scalar($curr) ? $curr : '';
    }
}
