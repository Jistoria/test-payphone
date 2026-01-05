<?php
declare(strict_types=1);

require __DIR__ . "/config.php";
load_env(__DIR__ . "/.env");

// Cargar configuración
$token = normalize_token(env_or_fail("PAYPHONE_TOKEN"));
$storeId = env_or_fail("PAYPHONE_STOREID");
$responseUrl = env_or_fail("PAYPHONE_RESPONSE_URL");

// Verificar que sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: home.html');
    exit;
}

// Obtener datos del formulario
$clientName = $_POST['clientName'] ?? '';
$clientEmail = $_POST['clientEmail'] ?? '';
$clientPhone = $_POST['clientPhone'] ?? '';
$amount = floatval($_POST['amount'] ?? 0);
$reference = $_POST['reference'] ?? 'REF-' . time();
$description = $_POST['description'] ?? 'Compra de productos';

// Validar datos requeridos
if (empty($clientName) || empty($clientEmail) || empty($clientPhone) || $amount <= 0) {
    die('Error: Todos los campos son requeridos y el monto debe ser mayor a 0');
}

// IMPORTANTE: PayPhone maneja montos en CENTAVOS (enteros)
// Convertir dólares a centavos (multiplicar por 100)
$amountInCents = (int)round($amount * 100);

// PayPhone requiere que el "amount" sea el total final
// Si quieres separar el IVA, usa amountWithoutTax + tax
// Si no, simplemente envía todo en "amount" y deja tax/amountWithTax en 0

// Opción simple: Todo en "amount"
$totalAmountInCents = $amountInCents;

// ID único de transacción
$clientTxId = "TXN-" . time() . "-" . uniqid();

// Preparar datos para PayPhone (TODOS LOS MONTOS EN CENTAVOS - ENTEROS)
// IMPORTANTE: Si tax tiene valor, amountWithTax también debe tenerlo (y viceversa)
// Para simplificar, enviamos todo en "amount" y dejamos tax/amountWithTax en 0
$body = [
    "amount" => $totalAmountInCents,
    "amountWithoutTax" => $totalAmountInCents, // Todo el monto (sin separar IVA)
    "amountWithTax" => 0,  // No usamos esta separación
    "tax" => 0,            // No usamos esta separación
    "service" => 0,
    "tip" => 0,
    "reference" => $reference,
    "currency" => "USD",
    "clientTransactionId" => $clientTxId,
    "responseUrl" => $responseUrl,
    "storeId" => $storeId,
];

// Guardar log de la solicitud
saveTransactionLog($clientTxId, 'request', [
    'body' => $body,
    'client_info' => [
        'name' => $clientName,
        'email' => $clientEmail,
        'phone' => $clientPhone,
    ],
    'description' => $description,
]);

// Hacer solicitud a PayPhone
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

// Guardar log de la respuesta
saveTransactionLog($clientTxId, 'response', [
    'http_code' => $http,
    'response' => $res,
]);

// Verificar respuesta
if ($http < 200 || $http >= 300) {
    http_response_code(500);
    showError("Error al preparar el pago (HTTP {$http})", $res, $clientTxId);
    exit;
}

$data = json_decode($res, true);
$payUrl = $data["payWithCard"] ?? $data["payWithPayPhone"] ?? null;

if (!$payUrl) {
    http_response_code(500);
    showError("Respuesta inesperada de PayPhone", $res, $clientTxId);
    exit;
}

// Mostrar página de redirección
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redirigiendo a PayPhone...</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .redirect-container {
            max-width: 600px;
            margin: 50px auto;
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            text-align: center;
        }
        .redirect-icon {
            font-size: 64px;
            margin-bottom: 20px;
            animation: pulse 1.5s ease-in-out infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        .redirect-title {
            color: #2c3e50;
            font-size: 28px;
            margin-bottom: 15px;
        }
        .redirect-text {
            color: #95a5a6;
            margin-bottom: 30px;
        }
        .transaction-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: left;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .pay-button {
            display: inline-block;
            padding: 15px 40px;
            background: linear-gradient(135deg, #FF6B35 0%, #E55A2B 100%);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 18px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(255, 107, 53, 0.3);
        }
        .pay-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 107, 53, 0.4);
        }
        .loader {
            display: inline-block;
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #FF6B35;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="redirect-container">
        <div class="redirect-icon">💳</div>
        <h1 class="redirect-title">Pago Preparado</h1>
        <p class="redirect-text">Tu solicitud de pago ha sido procesada correctamente</p>
        
        <div class="transaction-info">
            <div class="info-row">
                <strong>Monto:</strong>
                <span>$<?php echo number_format($totalAmountInCents / 100, 2); ?> USD</span>
            </div>
            <div class="info-row">
                <strong>Referencia:</strong>
                <span><?php echo htmlspecialchars($reference); ?></span>
            </div>
            <div class="info-row">
                <strong>ID de Transacción:</strong>
                <span><?php echo htmlspecialchars($clientTxId); ?></span>
            </div>
            <div class="info-row">
                <strong>Cliente:</strong>
                <span><?php echo htmlspecialchars($clientName); ?></span>
            </div>
        </div>

        <a href="<?php echo htmlspecialchars($payUrl); ?>" class="pay-button">
            💳 Continuar al Pago
        </a>

        <p style="margin-top: 20px; color: #95a5a6; font-size: 14px;">
            Serás redirigido a la plataforma segura de PayPhone
        </p>

        <div class="loader" style="display: none;" id="loader"></div>
    </div>

    <script>
        // Auto-redirigir después de 3 segundos
        setTimeout(function() {
            document.getElementById('loader').style.display = 'block';
            window.location.href = '<?php echo htmlspecialchars($payUrl); ?>';
        }, 3000);
    </script>
</body>
</html>
<?php

/**
 * Función para guardar logs de transacciones
 */
function saveTransactionLog($txId, $type, $data) {
    $logDir = __DIR__ . '/logs';
    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logFile = $logDir . '/transaction_' . $txId . '.json';
    
    $logData = [];
    if (file_exists($logFile)) {
        $logData = json_decode(file_get_contents($logFile), true) ?: [];
    }
    
    $logData[$type] = array_merge($data, [
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
    file_put_contents($logFile, json_encode($logData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

/**
 * Función para mostrar errores
 */
function showError($title, $details, $txId = null) {
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error - PayPhone</title>
        <link rel="stylesheet" href="styles.css">
        <style>
            .error-container {
                max-width: 600px;
                margin: 50px auto;
                background: white;
                padding: 40px;
                border-radius: 15px;
                box-shadow: 0 10px 40px rgba(0,0,0,0.1);
                text-align: center;
            }
            .error-icon {
                font-size: 64px;
                margin-bottom: 20px;
            }
            .error-title {
                color: #e74c3c;
                font-size: 28px;
                margin-bottom: 15px;
            }
            .error-details {
                background: #f8d7da;
                border: 1px solid #f5c6cb;
                color: #721c24;
                padding: 20px;
                border-radius: 10px;
                margin: 20px 0;
                text-align: left;
                font-family: monospace;
                font-size: 12px;
                max-height: 300px;
                overflow-y: auto;
            }
            .back-button {
                display: inline-block;
                padding: 12px 30px;
                background: #3498db;
                color: white;
                text-decoration: none;
                border-radius: 8px;
                margin-top: 20px;
            }
        </style>
    </head>
    <body>
        <div class="error-container">
            <div class="error-icon">❌</div>
            <h1 class="error-title"><?php echo htmlspecialchars($title); ?></h1>
            <?php if ($txId): ?>
                <p style="color: #95a5a6;">ID de Transacción: <?php echo htmlspecialchars($txId); ?></p>
            <?php endif; ?>
            <div class="error-details">
                <pre><?php echo htmlspecialchars($details); ?></pre>
            </div>
            <a href="home.html" class="back-button">Volver a Intentar</a>
        </div>
    </body>
    </html>
    <?php
}
