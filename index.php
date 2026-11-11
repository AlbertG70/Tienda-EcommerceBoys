<?php
/**
 * Root Router & Entrypoint — Tienda EcommerceBoys
 * Permite ejecutar el proyecto inmediatamente con:
 *   php -S 127.0.0.1:8000
 * O dentro de contenedores Docker / Nginx / Apache.
 */

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// 1. PWA & Service Worker endpoints en la raíz
if ($uri === '/manifest.json') {
    header('Content-Type: application/manifest+json; charset=utf-8');
    readfile(__DIR__ . '/public/manifest.json');
    exit;
}

if ($uri === '/sw.js') {
    header('Content-Type: application/javascript; charset=utf-8');
    readfile(__DIR__ . '/public/sw.js');
    exit;
}

// 2. Portal Repartidor (/courier)
if (strpos($uri, '/courier') === 0) {
    $courier_file = __DIR__ . $uri;
    if (is_file($courier_file)) {
        if (preg_match('/\.(css|js|png|jpg|jpeg|gif|svg|ico)$/', $courier_file)) {
            return false;
        }
        require_once $courier_file;
        exit;
    }
    require_once __DIR__ . '/courier/index.php';
    exit;
}

// 3. API Webhooks (/api)
if (strpos($uri, '/api') === 0) {
    $api_file = __DIR__ . $uri;
    if (is_file($api_file)) {
        require_once $api_file;
        exit;
    }
    http_response_code(404);
    echo json_encode(['error' => 'API endpoint not found']);
    exit;
}

// 4. Panel Administrativo (/admin)
if (strpos($uri, '/admin') === 0) {
    $admin_file = __DIR__ . $uri;
    if (is_file($admin_file)) {
        if (preg_match('/\.(css|js|png|jpg|jpeg|gif|svg|ico)$/', $admin_file)) {
            return false;
        }
        require_once $admin_file;
        exit;
    }
    require_once __DIR__ . '/admin/index.php';
    exit;
}

// 5. Catálogo Público (/public)
if (strpos($uri, '/public') === 0) {
    $file = __DIR__ . $uri;
    if (is_file($file)) {
        return false; // Servir archivo estático (CSS, JS, imágenes)
    }
    require_once __DIR__ . '/public/index.php';
    exit;
}

// 5b. Servir recursos estáticos de /public solicitados desde la raíz (/assets/...)
if (strpos($uri, '/assets/') === 0) {
    $asset_file = __DIR__ . '/public' . $uri;
    if (is_file($asset_file)) {
        $ext = strtolower(pathinfo($asset_file, PATHINFO_EXTENSION));
        $mimes = [
            'css'  => 'text/css; charset=utf-8',
            'js'   => 'application/javascript; charset=utf-8',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'svg'  => 'image/svg+xml',
            'json' => 'application/json; charset=utf-8',
            'ico'  => 'image/x-icon',
            'webp' => 'image/webp'
        ];
        header('Content-Type: ' . ($mimes[$ext] ?? 'application/octet-stream'));
        readfile($asset_file);
        exit;
    }
}

// 6. Por defecto, cargar el catálogo mobile-first
require_once __DIR__ . '/public/index.php';
