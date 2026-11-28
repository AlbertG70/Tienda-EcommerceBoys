<?php
/**
 * Shared Security, Session, CSRF, Rate-Limiting & Authentication Helpers
 *
 * @package EcommerceBoysStore
 */

if (!defined('ABSPATH') && !defined('ECOMMERCEBOYS_STANDALONE')) {
    exit;
}

/**
 * Detecta si la petición actual llegó por HTTPS (directo o vía proxy como Railway).
 */
function ecommerceboys_is_https(): bool {
    $forwarded_proto = strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')[0]));
    if ($forwarded_proto === 'https') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
        return true;
    }
    return !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
}

/**
 * Envía cabeceras HTTP de endurecimiento básico.
 */
function ecommerceboys_send_security_headers(bool $no_store = false, string $frame_option = 'SAMEORIGIN'): void {
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: ' . $frame_option);
    header('Referrer-Policy: strict-origin-when-cross-origin');
    if ($no_store) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
}

/**
 * Inicia una sesión PHP endurecida (HttpOnly, SameSite=Lax, Secure bajo HTTPS).
 */
function ecommerceboys_start_secure_session(): void {
    if (PHP_SAPI === 'cli') {
        if (session_status() === PHP_SESSION_NONE && !isset($_SESSION)) {
            $_SESSION = [];
        }
        return;
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    if (headers_sent()) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name('EB_SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => ecommerceboys_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Obtiene o genera el token CSRF de la sesión actual.
 */
function ecommerceboys_csrf_token(): string {
    ecommerceboys_start_secure_session();
    if (empty($_SESSION['eb_csrf_token']) || !is_string($_SESSION['eb_csrf_token'])) {
        $_SESSION['eb_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['eb_csrf_token'];
}

/**
 * Valida un token CSRF recibido por formulario o cabecera X-CSRF-Token.
 */
function ecommerceboys_verify_csrf_token(?string $token): bool {
    $expected = ecommerceboys_csrf_token();
    if (!is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($expected, $token);
}

/**
 * Obtiene la IP del cliente considerando proxies confiables (Railway).
 */
function ecommerceboys_get_client_ip(): string {
    $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    if (is_string($forwarded) && trim($forwarded) !== '') {
        $first = trim(explode(',', $forwarded)[0]);
        if (filter_var($first, FILTER_VALIDATE_IP)) {
            return $first;
        }
    }
    $remote = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '127.0.0.1';
}

/**
 * Archivo de seguimiento para limitación de intentos fallidos de PIN.
 */
function ecommerceboys_rate_limit_file(string $scope): string {
    $key = hash('sha256', $scope . '|' . ecommerceboys_get_client_ip());
    return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'eb_rl_' . $key . '.json';
}

/**
 * Verifica si la IP actual está temporalmente bloqueada por intentos fallidos.
 * Retorna los segundos restantes de bloqueo (0 si está permitido).
 */
function ecommerceboys_rate_limit_blocked_seconds(string $scope, int $max_attempts = 5, int $window_seconds = 300): int {
    $file = ecommerceboys_rate_limit_file($scope);
    if (!is_file($file)) {
        return 0;
    }
    $raw = @file_get_contents($file);
    $record = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($record)) {
        return 0;
    }
    $now = time();
    $attempts = array_values(array_filter(
        $record['attempts'] ?? [],
        static fn($ts) => is_int($ts) && ($now - $ts) < $window_seconds
    ));
    if (count($attempts) < $max_attempts) {
        return 0;
    }
    $oldest = (int)min($attempts);
    return max(1, $window_seconds - ($now - $oldest));
}

function ecommerceboys_rate_limit_record_failure(string $scope, int $window_seconds = 300): void {
    $file = ecommerceboys_rate_limit_file($scope);
    $now = time();
    $attempts = [];
    if (is_file($file)) {
        $decoded = json_decode((string)@file_get_contents($file), true);
        if (is_array($decoded['attempts'] ?? null)) {
            $attempts = array_values(array_filter(
                $decoded['attempts'],
                static fn($ts) => is_int($ts) && ($now - $ts) < $window_seconds
            ));
        }
    }
    $attempts[] = $now;
    @file_put_contents($file, json_encode(['attempts' => $attempts]), LOCK_EX);
}

function ecommerceboys_rate_limit_clear(string $scope): void {
    $file = ecommerceboys_rate_limit_file($scope);
    if (is_file($file)) {
        @unlink($file);
    }
}

/**
 * Lee y decodifica un archivo JSON de datos con seguridad.
 */
function ecommerceboys_load_store_data(string $data_file): array {
    if (!is_file($data_file)) {
        return [];
    }
    $fp = @fopen($data_file, 'rb');
    if (!$fp) {
        return [];
    }
    flock($fp, LOCK_SH);
    $content = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    $decoded = is_string($content) ? json_decode($content, true) : null;
    return is_array($decoded) ? $decoded : [];
}

/**
 * Guarda datos JSON usando escritura con bloqueo exclusivo (LOCK_EX).
 */
function ecommerceboys_save_store_data(string $data_file, array $data): bool {
    $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($encoded === false) {
        return false;
    }
    $fp = @fopen($data_file, 'c+');
    if (!$fp) {
        return false;
    }
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return false;
    }
    ftruncate($fp, 0);
    rewind($fp);
    $written = fwrite($fp, $encoded);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return $written !== false;
}

/**
 * Retorna los usuarios administrativos aplicando overrides opcionales de entorno (ADMIN_PIN / CAJERO_PIN).
 */
function ecommerceboys_get_admin_users(array $data): array {
    $users = $data['admin_users'] ?? [];
    if (!is_array($users) || empty($users)) {
        $users = [
            [
                'username' => 'dueno',
                'role' => 'admin',
                'name' => 'Administrador',
                'pin' => '1234',
                'permissions' => ['all'],
            ],
        ];
    }

    $env_admin_pin = getenv('ADMIN_PIN');
    $env_cajero_pin = getenv('CAJERO_PIN');

    foreach ($users as &$u) {
        $role = $u['role'] ?? 'caja';
        if ($role === 'admin' && is_string($env_admin_pin) && trim($env_admin_pin) !== '') {
            $u['pin'] = trim($env_admin_pin);
        } elseif ($role === 'caja' && is_string($env_cajero_pin) && trim($env_cajero_pin) !== '') {
            $u['pin'] = trim($env_cajero_pin);
        }
    }
    unset($u);

    return $users;
}

/**
 * Retorna la lista de repartidores aplicando overrides opcionales COURIER_PIN_1..N.
 */
function ecommerceboys_get_couriers(array $data): array {
    $couriers = $data['couriers'] ?? [];
    if (!is_array($couriers)) {
        return [];
    }
    foreach ($couriers as $idx => &$c) {
        $id_suffix = preg_replace('/[^A-Z0-9_]/', '_', strtoupper((string)($c['id'] ?? ($idx + 1))));
        $env_by_id = getenv('COURIER_PIN_' . $id_suffix);
        $env_by_num = getenv('COURIER_PIN_' . ($idx + 1));
        $override = (is_string($env_by_id) && trim($env_by_id) !== '') ? trim($env_by_id) : $env_by_num;
        if (is_string($override) && trim($override) !== '') {
            $c['pin'] = trim($override);
        }
    }
    unset($c);
    return $couriers;
}

/**
 * Retorna el administrador autenticado en sesión o null.
 */
function ecommerceboys_current_admin(): ?array {
    ecommerceboys_start_secure_session();
    $user = $_SESSION['eb_admin_user'] ?? null;
    return (is_array($user) && !empty($user['username'])) ? $user : null;
}

/**
 * Verifica si el administrador actual tiene alguno de los roles indicados.
 */
function ecommerceboys_admin_has_role(array $allowed_roles): bool {
    $user = ecommerceboys_current_admin();
    if (!$user) {
        return false;
    }
    return in_array($user['role'] ?? '', $allowed_roles, true);
}

/**
 * Redirección segura (PRG) a la ruta actual sin parámetros peligrosos.
 */
function ecommerceboys_redirect_self(): void {
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if (in_array($path, ['/admin', '/courier', '/public'], true)) {
        $path .= '/';
    }
    header('Location: ' . $path, true, 303);
    exit;
}

/**
 * Verifica un PIN ingresado contra pin_hash (si existe) o pin en texto plano.
 */
function ecommerceboys_verify_pin(array $record, string $input_pin): bool {
    if ($input_pin === '') {
        return false;
    }
    $pin_hash = (string)($record['pin_hash'] ?? '');
    if ($pin_hash !== '' && password_verify($input_pin, $pin_hash)) {
        return true;
    }
    $plain_pin = (string)($record['pin'] ?? '');
    return $plain_pin !== '' && hash_equals($plain_pin, $input_pin);
}

/**
 * Exige autenticación en el panel administrativo (admin/index.php y admin/nuevo-producto.php).
 * Maneja login, logout, rate limiting y verificación de rol.
 */
function ecommerceboys_require_admin_auth(array $data, ?string $required_role = null): array {
    ecommerceboys_send_security_headers(true, 'DENY');
    ecommerceboys_start_secure_session();

    $users = ecommerceboys_get_admin_users($data);
    $auth_error = '';

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['eb_auth_action'])) {
        $auth_action = (string)$_POST['eb_auth_action'];
        $submitted_csrf = $_POST['csrf_token'] ?? '';

        if (!ecommerceboys_verify_csrf_token(is_string($submitted_csrf) ? $submitted_csrf : null)) {
            $auth_error = 'Sesión expirada o token de seguridad inválido. Intenta nuevamente.';
        } elseif ($auth_action === 'logout') {
            unset($_SESSION['eb_admin_user']);
            if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            ecommerceboys_redirect_self();
            return [];
        } elseif ($auth_action === 'login') {
            $blocked = ecommerceboys_rate_limit_blocked_seconds('admin_login');
            if ($blocked > 0) {
                $auth_error = "Demasiados intentos fallidos. Espera {$blocked} segundos antes de volver a intentar.";
            } else {
                $username = trim((string)($_POST['username'] ?? ''));
                $pin = trim((string)($_POST['pin'] ?? ''));
                $matched = null;

                foreach ($users as $u) {
                    $u_name = (string)($u['username'] ?? '');
                    if ($username === $u_name && ecommerceboys_verify_pin($u, $pin)) {
                        $matched = $u;
                        break;
                    }
                }

                if ($matched) {
                    ecommerceboys_rate_limit_clear('admin_login');
                    if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
                        session_regenerate_id(true);
                    }
                    $_SESSION['eb_admin_user'] = [
                        'username' => $matched['username'],
                        'name' => $matched['name'] ?? $matched['username'],
                        'role' => $matched['role'] ?? 'caja',
                        'permissions' => $matched['permissions'] ?? [],
                    ];
                    ecommerceboys_redirect_self();
                    return $_SESSION['eb_admin_user'];
                }

                ecommerceboys_rate_limit_record_failure('admin_login');
                $auth_error = 'Usuario o PIN incorrecto.';
            }
        }
    }

    $current = ecommerceboys_current_admin();
    if ($current) {
        if ($required_role !== null && ($current['role'] ?? '') !== $required_role) {
            if (PHP_SAPI !== 'cli' && !headers_sent()) {
                http_response_code(403);
            }
            ecommerceboys_render_forbidden_screen(
                'Acceso restringido',
                'Tu usuario tiene rol "' . ($current['role'] ?? 'caja') . '". Esta sección requiere permisos de Administrador.',
                'index.php'
            );
            exit;
        }
        return $current;
    }

    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        http_response_code(401);
    }
    ecommerceboys_render_admin_login($users, $auth_error);
    exit;
}

/**
 * Exige autenticación por PIN para el Portal de Repartidores (courier/index.php).
 */
function ecommerceboys_require_courier_auth(array $data): array {
    ecommerceboys_send_security_headers(true, 'DENY');
    ecommerceboys_start_secure_session();

    $couriers = ecommerceboys_get_couriers($data);
    $auth_error = '';

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['eb_auth_action'])) {
        $auth_action = (string)$_POST['eb_auth_action'];
        $submitted_csrf = $_POST['csrf_token'] ?? '';

        if (!ecommerceboys_verify_csrf_token(is_string($submitted_csrf) ? $submitted_csrf : null)) {
            $auth_error = 'Sesión expirada o token inválido. Intenta nuevamente.';
        } elseif ($auth_action === 'logout') {
            unset($_SESSION['eb_courier_id']);
            if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            ecommerceboys_redirect_self();
            return [];
        } elseif ($auth_action === 'login') {
            $blocked = ecommerceboys_rate_limit_blocked_seconds('courier_login');
            if ($blocked > 0) {
                $auth_error = "Demasiados intentos fallidos. Espera {$blocked} segundos.";
            } else {
                $courier_id = trim((string)($_POST['courier_id'] ?? ''));
                $pin = trim((string)($_POST['pin'] ?? ''));
                $matched = null;

                foreach ($couriers as $c) {
                    $c_id = (string)($c['id'] ?? '');
                    if ($courier_id === $c_id && ecommerceboys_verify_pin($c, $pin)) {
                        $matched = $c;
                        break;
                    }
                }

                if ($matched) {
                    ecommerceboys_rate_limit_clear('courier_login');
                    if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
                        session_regenerate_id(true);
                    }
                    $_SESSION['eb_courier_id'] = $matched['id'];
                    ecommerceboys_redirect_self();
                    return $matched;
                }

                ecommerceboys_rate_limit_record_failure('courier_login');
                $auth_error = 'Repartidor o PIN incorrecto.';
            }
        }
    }

    $session_courier_id = $_SESSION['eb_courier_id'] ?? null;
    if (is_string($session_courier_id) && $session_courier_id !== '') {
        foreach ($couriers as $c) {
            if (($c['id'] ?? '') === $session_courier_id) {
                return $c;
            }
        }
    }

    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        http_response_code(401);
    }
    ecommerceboys_render_courier_login($couriers, $auth_error);
    exit;
}

/**
 * Protege endpoints JSON administrativos (con verificación de rol y CSRF en POST).
 */
function ecommerceboys_require_api_admin(array $allowed_roles = ['admin', 'caja'], bool $verify_csrf = false): void {
    $user = ecommerceboys_current_admin();
    if (!$user) {
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            http_response_code(401);
        }
        echo json_encode(['status' => 'error', 'success' => false, 'message' => 'No autenticado. Inicia sesión en /admin/.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!in_array($user['role'] ?? '', $allowed_roles, true)) {
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            http_response_code(403);
        }
        echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Permisos insuficientes para esta operación.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($verify_csrf) {
        $header_token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!ecommerceboys_verify_csrf_token(is_string($header_token) ? $header_token : null)) {
            if (PHP_SAPI !== 'cli' && !headers_sent()) {
                http_response_code(403);
            }
            echo json_encode(['status' => 'error', 'success' => false, 'message' => 'Token CSRF inválido o ausente.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
}

/**
 * Valida que la URL o ruta de imagen de producto sea segura (sin javascript:/data: ni path traversal).
 */
function ecommerceboys_is_valid_image_url(string $url): bool {
    if ($url === '') {
        return true;
    }
    if (strpos($url, '..') !== false || preg_match('/[\x00-\x1F\x7F]/', $url)) {
        return false;
    }
    if (preg_match('#^assets/[a-zA-Z0-9_\-/\.]+$#', $url)) {
        return true;
    }
    $parsed = parse_url($url);
    $scheme = strtolower($parsed['scheme'] ?? '');
    return in_array($scheme, ['http', 'https'], true) && !empty($parsed['host']);
}

function ecommerceboys_render_admin_login(array $users, string $error_message = ''): void {
    $csrf = htmlspecialchars(ecommerceboys_csrf_token(), ENT_QUOTES, 'UTF-8');
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Acceso Administrativo — Tienda Los Duques</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary: #7C3AED; --primary-dark: #6D28D9; --deep: #4C1D95;
      --tint: #EDE9FE; --tint-border: #DDD6FE;
      --ink: #1E1B2E; --muted: #6B6880; --faint: #9B98AC;
      --bg: #F7F6FB; --line: #E9E7F2;
      --bad: #DC2626; --bad-bg: #FEF2F2;
      --shadow: 0 1px 2px rgba(30,27,46,.04), 0 10px 30px rgba(30,27,46,.06);
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Inter', -apple-system, 'Segoe UI', Roboto, sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: var(--bg); padding: 24px; color: var(--ink); -webkit-font-smoothing: antialiased; }
    .login-card { width: 100%; max-width: 400px; background: #fff; border: 1px solid var(--line); border-radius: 0; padding: 28px 26px 24px; box-shadow: var(--shadow); }
    .login-kicker { font-size: 10.5px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: var(--primary); margin-bottom: 6px; }
    .login-brand h1 { font-size: 18px; font-weight: 700; letter-spacing: -.3px; margin-bottom: 6px; }
    .login-brand p { font-size: 12px; color: var(--muted); line-height: 1.6; margin-bottom: 18px; }
    .form-group { margin-bottom: 14px; }
    label { display: block; font-size: 11.5px; font-weight: 600; color: var(--muted); margin-bottom: 5px; }
    select, input { width: 100%; padding: 10px 12px; border: 1px solid var(--line); border-radius: 2px; font-size: 13px; font-family: inherit; background: #fff; color: var(--ink); outline: none; }
    select:focus, input:focus { border-color: var(--tint-border); }
    .btn-submit { width: 100%; background: var(--primary); color: #fff; border: 0; border-radius: 2px; padding: 11px 18px; font-size: 13px; font-weight: 700; font-family: inherit; cursor: pointer; margin-top: 4px; }
    .btn-submit:hover { background: var(--primary-dark); }
    .alert-err { background: var(--bad-bg); color: var(--bad); border: 1px solid #FECACA; padding: 10px 12px; border-radius: 2px; font-size: 12px; margin-bottom: 14px; font-weight: 600; }
    .back-link { display: inline-block; margin-top: 14px; font-size: 12px; color: var(--muted); text-decoration: none; }
    .back-link b { color: var(--primary); font-weight: 600; }
  </style>
</head>
<body>
  <div class="login-card">
    <div class="login-brand">
      <div class="login-kicker">Tienda Los Duques</div>
      <h1>Acceso al panel operativo</h1>
      <p>Autenticación por PIN con protección CSRF y límite de 5 intentos por 300 segundos.</p>
    </div>
    <?php if ($error_message !== ''): ?>
      <div class="alert-err"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <form method="POST" action="">
      <input type="hidden" name="eb_auth_action" value="login">
      <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
      <div class="form-group">
        <label for="loginUsername">Perfil operativo</label>
        <select name="username" id="loginUsername" required>
          <?php foreach ($users as $u): ?>
            <option value="<?php echo htmlspecialchars((string)($u['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
              <?php echo htmlspecialchars((string)($u['name'] ?? $u['username']), ENT_QUOTES, 'UTF-8'); ?> — <?php echo htmlspecialchars((string)($u['role'] ?? 'caja'), ENT_QUOTES, 'UTF-8'); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="loginPin">PIN de acceso</label>
        <input type="password" name="pin" id="loginPin" inputmode="numeric" autocomplete="current-password" placeholder="••••" required autofocus>
      </div>
      <button type="submit" class="btn-submit">Ingresar al panel</button>
    </form>
    <a href="../" class="back-link">← Volver al <b>catálogo público</b></a>
  </div>
</body>
</html>
    <?php
}

function ecommerceboys_render_courier_login(array $couriers, string $error_message = ''): void {
    $csrf = htmlspecialchars(ecommerceboys_csrf_token(), ENT_QUOTES, 'UTF-8');
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Acceso Repartidor — Tienda Los Duques</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary: #7C3AED; --primary-dark: #6D28D9; --deep: #4C1D95;
      --tint: #EDE9FE; --tint-border: #DDD6FE;
      --ink: #1E1B2E; --muted: #6B6880; --faint: #9B98AC;
      --bg: #F7F6FB; --line: #E9E7F2;
      --bad: #DC2626; --bad-bg: #FEF2F2;
      --shadow: 0 1px 2px rgba(30,27,46,.04), 0 10px 30px rgba(30,27,46,.06);
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Inter', -apple-system, 'Segoe UI', Roboto, sans-serif; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: var(--bg); padding: 24px; color: var(--ink); -webkit-font-smoothing: antialiased; }
    .split { width: 100%; max-width: 820px; display: grid; grid-template-columns: 1.1fr 1fr; gap: 20px; align-items: stretch; }
    @media (max-width: 780px) { .split { grid-template-columns: 1fr; } }
    .expl { background: var(--tint); border: 1px solid var(--tint-border); padding: 26px 28px; display: flex; flex-direction: column; justify-content: center; }
    .expl h2 { font-size: 18px; font-weight: 700; color: var(--deep); letter-spacing: -.3px; line-height: 1.35; }
    .expl p { font-size: 12.5px; color: var(--deep); line-height: 1.75; margin-top: 10px; }
    .expl ul { list-style: none; margin-top: 14px; }
    .expl li { display: flex; gap: 10px; padding: 6px 0; font-size: 12.5px; color: var(--deep); line-height: 1.5; }
    .expl li::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: var(--primary); margin-top: 6px; flex: none; }
    .login-card { background: #fff; border: 1px solid var(--line); box-shadow: var(--shadow); padding: 26px 28px; }
    .login-card h1 { font-size: 18px; font-weight: 700; letter-spacing: -.3px; }
    .login-card .sub { font-size: 12px; color: var(--muted); margin: 6px 0 18px; line-height: 1.6; }
    .form-group { margin-bottom: 14px; }
    label { display: block; font-size: 11.5px; font-weight: 600; color: var(--muted); margin-bottom: 5px; }
    select, input { width: 100%; padding: 11px 13px; border: 1px solid var(--line); border-radius: 0; font-size: 13px; font-family: inherit; background: #fff; color: var(--ink); outline: none; }
    select:focus, input:focus { border-color: var(--tint-border); }
    .btn-submit { display: block; width: 100%; background: var(--primary); color: #fff; border: 0; border-radius: 0; padding: 13px 0; font-size: 13.5px; font-weight: 700; font-family: inherit; cursor: pointer; letter-spacing: .03em; }
    .btn-submit:hover { background: var(--primary-dark); }
    .alert-err { background: var(--bad-bg); color: var(--bad); border: 1px solid #FECACA; padding: 10px 12px; font-size: 12px; margin-bottom: 14px; font-weight: 600; }
    .back-link { display: block; text-align: center; margin-top: 14px; font-size: 12px; color: var(--muted); text-decoration: none; }
    .back-link b { color: var(--primary); font-weight: 600; }
  </style>
</head>
<body>
  <div class="split">
    <div class="expl">
      <h2>Un turno, una flota, cero papeleo</h2>
      <p>El portal asigna cada encomienda al mensajero autenticado y mantiene el cobro siempre visible en la misma tarjeta.</p>
      <ul>
        <li>PIN por mensajero con límite de 5 intentos / 300 s y protección CSRF.</li>
        <li>Estados del pedido controlados desde la tarjeta: alistamiento, ruta y entrega.</li>
        <li>El cobro en efectivo muestra el cambio exacto; en Nequi, el comprobante.</li>
      </ul>
    </div>
    <div class="login-card">
      <h1>Iniciar turno</h1>
      <p class="sub">Acceso exclusivo para mensajeros aliados de Tienda Los Duques.</p>
      <?php if ($error_message !== ''): ?>
        <div class="alert-err"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></div>
      <?php endif; ?>
      <form method="POST" action="">
        <input type="hidden" name="eb_auth_action" value="login">
        <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
        <div class="form-group">
          <label for="courierSelect">Mensajero aliado</label>
          <select name="courier_id" id="courierSelect" required>
            <?php foreach ($couriers as $c): ?>
              <option value="<?php echo htmlspecialchars((string)($c['id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars((string)($c['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> — <?php echo htmlspecialchars((string)($c['plate'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="courierPin">PIN de mensajero</label>
          <input type="password" name="pin" id="courierPin" inputmode="numeric" autocomplete="current-password" placeholder="••••" required autofocus>
        </div>
        <button type="submit" class="btn-submit">Iniciar turno</button>
      </form>
      <a href="../" class="back-link">← Volver al <b>catálogo público</b></a>
    </div>
  </div>
</body>
</html>
    <?php
}

function ecommerceboys_render_forbidden_screen(string $title, string $message, string $back_href): void {
    $csrf = htmlspecialchars(ecommerceboys_csrf_token(), ENT_QUOTES, 'UTF-8');
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary: #7C3AED; --primary-dark: #6D28D9;
      --tint-border: #DDD6FE; --ink: #1E1B2E; --muted: #6B6880;
      --bg: #F7F6FB; --line: #E9E7F2; --bad: #DC2626; --bad-bg: #FEF2F2;
      --shadow: 0 1px 2px rgba(30,27,46,.04), 0 10px 30px rgba(30,27,46,.06);
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { min-height: 100vh; display: flex; align-items: center; justify-content: center; background: var(--bg); font-family: 'Inter', -apple-system, 'Segoe UI', sans-serif; padding: 20px; color: var(--ink); -webkit-font-smoothing: antialiased; }
    .box { max-width: 420px; width: 100%; background: #fff; border: 1px solid var(--line); border-radius: 0; padding: 28px 26px; text-align: center; box-shadow: var(--shadow); }
    .ic { width: 52px; height: 52px; border-radius: 0; background: var(--bad-bg); color: var(--bad); font-size: 20px; font-weight: 700; display: flex; align-items: center; justify-content: center; margin: 0 auto 14px; }
    h2 { font-size: 17px; font-weight: 700; letter-spacing: -.2px; margin-bottom: 6px; }
    p { color: var(--muted); font-size: 12.5px; line-height: 1.65; }
    .actions { display: flex; gap: 8px; justify-content: center; margin-top: 18px; }
    .btn { padding: 11px 18px; border-radius: 2px; text-decoration: none; font-weight: 700; font-size: 13px; font-family: inherit; border: 0; cursor: pointer; }
    .btn-primary { background: var(--primary); color: #fff; }
    .btn-primary:hover { background: var(--primary-dark); }
    .btn-ghost { background: #fff; color: var(--primary); border: 1px solid var(--tint-border); }
  </style>
</head>
<body>
  <div class="box">
    <div class="ic">!</div>
    <h2><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></h2>
    <p><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
    <div class="actions">
      <a href="<?php echo htmlspecialchars($back_href, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-ghost">Volver al panel</a>
      <form method="POST" action="" style="margin:0;">
        <input type="hidden" name="eb_auth_action" value="logout">
        <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
        <button type="submit" class="btn btn-primary">Cambiar usuario</button>
      </form>
    </div>
  </div>
</body>
</html>
    <?php
}
