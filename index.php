<?php
declare(strict_types=1);

require __DIR__ . "/config.php";
load_env(__DIR__ . "/.env");

$token = normalize_token(env_or_fail("PAYPHONE_TOKEN"));
$storeId = env_or_fail("PAYPHONE_STOREID");
$responseUrl = env_or_fail("PAYPHONE_RESPONSE_URL");




// (Opcional) descomenta para verificar que sí carga el env sin filtrar token
// debug_env_loaded(); exit;

$amount = 100; // prueba
$clientTxId = "test-" . time();

$body = [
    "amount" => $amount,
    "amountWithoutTax" => $amount,
    "amountWithTax" => 0,
    "tax" => 0,
    "reference" => "Pago prueba Payphone",
    "currency" => "USD",
    "clientTransactionId" => $clientTxId,
    "responseUrl" => $responseUrl,
    "storeId" => $storeId,
];

$ch = curl_init("https://pay.payphonetodoesposible.com/api/button/Prepare");
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "Authorization: Bearer {$token}",
    ],
    CURLOPT_POSTFIELDS => json_encode($body),
]);

$res = curl_exec($ch);
$http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http < 200 || $http >= 300) {
    http_response_code(500);
    echo "Error Prepare token store ({$http}):\n\n";
    echo "<pre>" . htmlspecialchars($res ?? '') . "</pre>";
    exit;
}

$data = json_decode($res, true);
$payUrl = $data["payWithCard"] ?? $data["payWithPayPhone"] ?? null;

if (!$payUrl) {
    http_response_code(500);
    echo "Respuesta inesperada de Payphone:\n<pre>" . htmlspecialchars($res) . "</pre>";
    exit;
}

echo "Redirigiendo a Payphone para pagar {$amount} {$data['currency']}...<br>";
echo "<a href=\"" . htmlspecialchars($payUrl) . "\">Pagar ahora</a>";

exit;


header("Location: " . $payUrl);
exit;
