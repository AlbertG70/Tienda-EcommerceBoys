<?php
$data = json_decode(file_get_contents(__DIR__ . '/../data/store_data.json'), true);
echo "Total categories: " . count($data['categories']) . "\n";
echo "Total products: " . count($data['products']) . "\n";

$missing = 0;
$categories = [];
$minStock = 999999;

foreach ($data['products'] as $p) {
    $cat = $p['category'] ?? 'uncategorized';
    $categories[$cat] = ($categories[$cat] ?? 0) + 1;
    
    $imgPath = __DIR__ . '/../public/' . ltrim($p['image'], '/');
    if (!file_exists($imgPath)) {
        echo "Missing image: {$p['id']} -> {$imgPath}\n";
        $missing++;
    }
    
    if ($p['stock'] < 30) {
        echo "Low stock (<30): {$p['id']} ({$p['stock']})\n";
    }
    if ($p['stock'] < $minStock) {
        $minStock = $p['stock'];
    }
    if ($p['price'] !== $p['counter_price']) {
        echo "Price mismatch: {$p['id']} price={$p['price']} counter={$p['counter_price']}\n";
    }
}

echo "Total missing images: $missing\n";
echo "Minimum stock in catalog: $minStock\n";
echo "Category distribution:\n";
foreach ($categories as $cat => $count) {
    echo " - $cat: $count productos\n";
}
