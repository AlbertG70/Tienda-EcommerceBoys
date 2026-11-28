<?php
$ean = '7702057088195'; // EAN Cureband
$urls = [
    "https://exitocol.vtexassets.com/arquivos/ids/1739506/{$ean}.jpg",
    "https://copservir.vtexassets.com/arquivos/ids/810336/{$ean}_1.jpg",
    "https://locatelcolombia.vtexassets.com/arquivos/ids/206587/{$ean}_1.jpg",
    "https://jumbocolombiaio.vtexassets.com/arquivos/ids/206306/{$ean}-1.jpg",
    "https://copservir.vtexassets.com/arquivos/ids/807028/7702057088195_1.jpg",
    "https://copservir.vtexassets.com/arquivos/ids/808269/7702057088195_1.jpg",
    "https://copservir.vtexassets.com/arquivos/ids/829910/7702057088195_1.jpg",
    "https://exitocol.vtexassets.com/arquivos/ids/21575089/curas-cureband-standard-x-10-und.jpg",
    "https://exitocol.vtexassets.com/arquivos/ids/12108502/curas-cureband-standard-x-10-und.jpg"
];

$ctx = stream_context_create([
    'http' => [
        'timeout' => 8,
        'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'
    ]
]);

$downloaded = false;
foreach ($urls as $u) {
    echo "Probando: $u ...\n";
    $c = @file_get_contents($u, false, $ctx);
    if ($c && strlen($c) > 5000) {
        file_put_contents(__DIR__ . '/../public/assets/images/products/CURITAS-CURITY-10UND.jpg', $c);
        echo "Exito! Descargado " . strlen($c) . " bytes\n";
        $downloaded = true;
        break;
    }
}

if (!$downloaded) {
    // Let's search copservir API or fallback to clean packshot generator / high res public image
    $search = @file_get_contents("https://larebajavirtual.com/api/catalog_system/pub/products/search?ft=cureband+standard", false, $ctx);
    if ($search) {
        $json = json_decode($search, true);
        if (!empty($json[0]['items'][0]['images'][0]['imageUrl'])) {
            $imgUrl = $json[0]['items'][0]['images'][0]['imageUrl'];
            echo "Encontrado en API La Rebaja: $imgUrl\n";
            $c = @file_get_contents($imgUrl, false, $ctx);
            if ($c && strlen($c) > 5000) {
                file_put_contents(__DIR__ . '/../public/assets/images/products/CURITAS-CURITY-10UND.jpg', $c);
                echo "Descargado de API La Rebaja (" . strlen($c) . " bytes)\n";
                $downloaded = true;
            }
        }
    }
}

if ($downloaded) {
    $storeFile = __DIR__ . '/../data/store_data.json';
    $data = json_decode(file_get_contents($storeFile), true);
    foreach ($data['products'] as &$p) {
        if ($p['id'] === 'CURITAS-CURITY-10UND') {
            $p['image'] = 'assets/images/products/CURITAS-CURITY-10UND.jpg';
            break;
        }
    }
    file_put_contents($storeFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    echo "store_data.json actualizado correctamente.\n";
}
