<?php
/**
 * Root Router & Entrypoint — Tienda Los Duques
 * Permite ejecutar el proyecto inmediatamente con:
 *   php -S 127.0.0.1:8000
 * O dentro de contenedores Docker / Nginx / Apache.
 */

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$decoded_uri = rawurldecode($uri);

if (!function_exists('ecommerceboys_resolve_safe_path')) {
    function ecommerceboys_resolve_safe_path(string $base_dir, string $target_path): ?string {
        $real_base = realpath($base_dir);
        $real_target = realpath($target_path);
        if ($real_base === false || $real_target === false || !is_file($real_target)) {
            return null;
        }
        $normalized_base = rtrim($real_base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (strpos($real_target, $normalized_base) !== 0) {
            return null;
        }
        return $real_target;
    }
}

// Bloquear path traversal, dotfiles y rutas internas sensibles
if (
    strpos($decoded_uri, "\0") !== false
    || strpos($decoded_uri, '..') !== false
    || strpos($decoded_uri, '\\') !== false
    || preg_match('#/\.#', $decoded_uri)
    || preg_match('#^/(data|docs|artefactos|scratch|wp-content)(/|$)#i', $decoded_uri)
    || preg_match('#^/(Dockerfile|entrypoint\.sh|railway\.toml|uploads\.ini|docker-compose\.yml|[^/]+\.md)$#i', $decoded_uri)
) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

if (!function_exists('ecommerceboys_redirect_with_slash')) {
    /**
     * Redirige rutas de directorio sin barra final (/admin -> /admin/) para que los assets relativos resuelvan bien.
     */
    function ecommerceboys_redirect_with_slash(string $target_path): void {
        $qs = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? ('?' . $_SERVER['QUERY_STRING']) : '';
        $code = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') ? 308 : 301;
        header('Location: ' . $target_path . $qs, true, $code);
        exit;
    }
}

if (!function_exists('ecommerceboys_serve_static')) {
    /**
     * Sirve un archivo estático permitido con su Content-Type explícito y X-Content-Type-Options.
     */
    function ecommerceboys_serve_static(string $file_path): bool {
        $ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
        $mimes = [
            'css'   => 'text/css; charset=utf-8',
            'js'    => 'application/javascript; charset=utf-8',
            'png'   => 'image/png',
            'jpg'   => 'image/jpeg',
            'jpeg'  => 'image/jpeg',
            'gif'   => 'image/gif',
            'svg'   => 'image/svg+xml',
            'json'  => 'application/json; charset=utf-8',
            'ico'   => 'image/x-icon',
            'webp'  => 'image/webp',
            'woff2' => 'font/woff2',
        ];
        if (!isset($mimes[$ext])) {
            return false;
        }
        header('X-Content-Type-Options: nosniff');
        header('Content-Type: ' . $mimes[$ext]);
        header('Content-Length: ' . (string)filesize($file_path));
        readfile($file_path);
        return true;
    }
}

// 1. PWA, Service Worker y SEO técnico en la raíz
if ($decoded_uri === '/manifest.json') {
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: application/manifest+json; charset=utf-8');
    readfile(__DIR__ . '/public/manifest.json');
    exit;
}

if ($decoded_uri === '/sw.js') {
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: application/javascript; charset=utf-8');
    readfile(__DIR__ . '/public/sw.js');
    exit;
}

if ($decoded_uri === '/robots.txt') {
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\n";
    echo "Allow: /\n";
    echo "Allow: /terminos\n";
    echo "Allow: /privacidad\n";
    echo "Allow: /retracto\n";
    echo "Allow: /pqrs\n";
    echo "Disallow: /admin/\n";
    echo "Disallow: /courier/\n";
    echo "Disallow: /api/\n";
    echo "Disallow: /data/\n";
    echo "Disallow: /scratch/\n";
    echo "Sitemap: {$proto}://{$host}/sitemap.xml\n";
    exit;
}

if ($decoded_uri === '/sitemap.xml') {
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
    $base = "{$proto}://{$host}";
    $data = json_decode((string)@file_get_contents(__DIR__ . '/data/store_data.json'), true) ?: [];
    $today = date('Y-m-d');

    header('X-Content-Type-Options: nosniff');
    header('Content-Type: application/xml; charset=utf-8');
    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    $static_urls = ['/', '/terminos', '/privacidad', '/retracto', '/pqrs'];
    foreach ($static_urls as $u) {
        $prio = ($u === '/') ? '1.0' : '0.5';
        echo "  <url><loc>" . htmlspecialchars($base . $u, ENT_XML1) . "</loc><lastmod>{$today}</lastmod><priority>{$prio}</priority></url>\n";
    }
    foreach (($data['categories'] ?? []) as $cat) {
        $cid = urlencode((string)($cat['id'] ?? ''));
        if ($cid !== '') {
            echo "  <url><loc>" . htmlspecialchars("{$base}/?cat={$cid}", ENT_XML1) . "</loc><lastmod>{$today}</lastmod><priority>0.8</priority></url>\n";
        }
    }
    foreach (($data['products'] ?? []) as $prod) {
        $pid = urlencode((string)($prod['id'] ?? ''));
        if ($pid !== '') {
            echo "  <url><loc>" . htmlspecialchars("{$base}/?producto={$pid}", ENT_XML1) . "</loc><lastmod>{$today}</lastmod><priority>0.7</priority></url>\n";
        }
    }
    echo "</urlset>\n";
    exit;
}

// 1b. Centro Legal CE Colombia (/terminos, /privacidad, /retracto, /pqrs, /legal)
if (in_array($decoded_uri, ['/terminos', '/privacidad', '/retracto', '/pqrs', '/legal'], true)) {
    $legal_section = ltrim($decoded_uri, '/');
    if ($legal_section === 'legal') {
        $legal_section = 'terminos';
    }
    require_once __DIR__ . '/public/legal.php';
    exit;
}

// 2. Portal Repartidor (/courier)
if (strpos($decoded_uri, '/courier') === 0) {
    if ($decoded_uri === '/courier') {
        ecommerceboys_redirect_with_slash('/courier/');
    }
    if ($decoded_uri === '/courier/') {
        require_once __DIR__ . '/courier/index.php';
        exit;
    }
    $courier_file = ecommerceboys_resolve_safe_path(__DIR__ . '/courier', __DIR__ . $decoded_uri);
    if ($courier_file !== null) {
        if (ecommerceboys_serve_static($courier_file)) {
            exit;
        }
        if (pathinfo($courier_file, PATHINFO_EXTENSION) === 'php') {
            require_once $courier_file;
            exit;
        }
    }
    http_response_code(404);
    echo 'Not Found';
    exit;
}

// 3. API Webhooks & Endpoints (/api)
if (strpos($decoded_uri, '/api') === 0) {
    $api_file = ecommerceboys_resolve_safe_path(__DIR__ . '/api', __DIR__ . $decoded_uri);
    if ($api_file !== null && pathinfo($api_file, PATHINFO_EXTENSION) === 'php') {
        require_once $api_file;
        exit;
    }
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'API endpoint not found']);
    exit;
}

// 4. Panel Administrativo (/admin)
if (strpos($decoded_uri, '/admin') === 0) {
    if ($decoded_uri === '/admin') {
        ecommerceboys_redirect_with_slash('/admin/');
    }
    if ($decoded_uri === '/admin/') {
        require_once __DIR__ . '/admin/index.php';
        exit;
    }
    $admin_file = ecommerceboys_resolve_safe_path(__DIR__ . '/admin', __DIR__ . $decoded_uri);
    if ($admin_file !== null) {
        if (ecommerceboys_serve_static($admin_file)) {
            exit;
        }
        if (pathinfo($admin_file, PATHINFO_EXTENSION) === 'php') {
            require_once $admin_file;
            exit;
        }
    }
    http_response_code(404);
    echo 'Not Found';
    exit;
}

// 5. Catálogo Público (/public)
if (strpos($decoded_uri, '/public') === 0) {
    if ($decoded_uri === '/public') {
        ecommerceboys_redirect_with_slash('/public/');
    }
    if ($decoded_uri === '/public/') {
        require_once __DIR__ . '/public/index.php';
        exit;
    }
    $file = ecommerceboys_resolve_safe_path(__DIR__ . '/public', __DIR__ . $decoded_uri);
    if ($file !== null) {
        if (ecommerceboys_serve_static($file)) {
            exit;
        }
        if (basename($file) === 'index.php') {
            require_once __DIR__ . '/public/index.php';
            exit;
        }
    }
    http_response_code(404);
    echo 'Not Found';
    exit;
}

// 5b. Servir recursos estáticos de /public solicitados desde la raíz (/assets/...)
if (strpos($decoded_uri, '/assets/') === 0) {
    $asset_file = ecommerceboys_resolve_safe_path(__DIR__ . '/public/assets', __DIR__ . '/public' . $decoded_uri);
    if ($asset_file !== null && ecommerceboys_serve_static($asset_file)) {
        exit;
    }
    http_response_code(404);
    echo 'Not Found';
    exit;
}

// 6. Por defecto, cargar el catálogo mobile-first
require_once __DIR__ . '/public/index.php';
