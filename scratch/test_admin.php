<?php
$ctx = stream_context_create(['http' => ['timeout' => 5]]);
$admin = @file_get_contents('http://127.0.0.1:8000/admin/', false, $ctx);
echo "Admin page: " . ($admin ? "OK (" . strlen($admin) . " bytes)" : "FAIL") . "\n";
if (strpos($admin, 'Farmacia') !== false || strpos($admin, 'farmacia') !== false) {
    echo "Admin detects Farmacia: YES\n";
} else {
    echo "Admin detects Farmacia: NO\n";
}
