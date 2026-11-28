<?php
$ctx = stream_context_create(['http' => ['timeout' => 5]]);
$html = @file_get_contents('http://127.0.0.1:8000/', false, $ctx);
echo "Home page: " . ($html ? "OK (" . strlen($html) . " bytes)" : "FAIL") . "\n";

$img1 = @file_get_contents('http://127.0.0.1:8000/assets/images/products/ACETAMINOFEN-GENFAR-500MG-10TAB.jpg', false, $ctx);
echo "Farmacia image (Acetaminofén): " . ($img1 ? "OK (" . strlen($img1) . " bytes)" : "FAIL") . "\n";

$img2 = @file_get_contents('http://127.0.0.1:8000/assets/images/products/ARROZ-DIANA-25KG.jpg', false, $ctx);
echo "Food presentation image (Arroz Diana 2.5kg): " . ($img2 ? "OK (" . strlen($img2) . " bytes)" : "FAIL") . "\n";

$img3 = @file_get_contents('http://127.0.0.1:8000/assets/images/products/CURITAS-CURITY-10UND.jpg', false, $ctx);
echo "Curitas Cureband image: " . ($img3 ? "OK (" . strlen($img3) . " bytes)" : "FAIL") . "\n";
