<?php
declare(strict_types=1);

require __DIR__ . "/config.php";
load_env(__DIR__ . "/.env");

/**
 * Función auxiliar para escapar valores que pueden ser strings o números
 */
function esc($value) {
    if (is_null($value)) {
        return '';
    }
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$token = normalize_token(env_or_fail("PAYPHONE_TOKEN"));

// Obtener parámetros de PayPhone
$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
$clientTxId = isset($_GET["clientTransactionId"]) ? (string)$_GET["clientTransactionId"] : "";
$statusCode = isset($_GET["statusCode"]) ? (int)$_GET["statusCode"] : null;

if (!$id || $clientTxId === "") {
    http_response_code(400);
    showError("Faltan parámetros requeridos", $_GET);
    exit;
}

// Guardar log de callback
saveCallbackLog($clientTxId, $_GET);

$body = [
    "id" => $id,
    "clientTxId" => $clientTxId,
];

$ch = curl_init("https://pay.payphonetodoesposible.com/api/button/V2/Confirm");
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

$confirmData = json_decode($res, true);

// Guardar log de confirmación
saveConfirmLog($clientTxId, [
    'http_code' => $http,
    'response' => $confirmData,
]);

// Determinar el estado del pago
$paymentSuccess = false;
$paymentMessage = '';
$statusText = '';

if (isset($confirmData['statusCode'])) {
    $code = $confirmData['statusCode'];
    
    // Según la documentación de PayPhone:
    // statusCode 3 = Approved/Aprobado
    // statusCode 2 = Canceled/Cancelado  
    // statusCode 1 = Pending/Pendiente
    
    switch ($code) {
        case 3:
            $paymentSuccess = true;
            $statusText = 'Aprobado';
            $paymentMessage = '¡Pago completado exitosamente!';
            break;
        case 2:
            $statusText = 'Cancelado';
            $paymentMessage = 'El pago fue cancelado';
            break;
        case 1:
            $statusText = 'Pendiente';
            $paymentMessage = 'El pago está pendiente de confirmación';
            break;
        default:
            $statusText = 'Desconocido';
            $paymentMessage = 'Estado de pago desconocido';
    }
} else {
    $statusText = 'Error';
    $paymentMessage = 'No se pudo confirmar el estado del pago';
}

// Mostrar página de resultado
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultado del Pago - PayPhone</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .result-container {
            max-width: 700px;
            margin: 50px auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(168, 11, 11, 0.1);
            overflow: hidden;
        }
        .result-header {
            padding: 40px;
            text-align: center;
            color: white;
        }
        .result-header.success {
            background: linear-gradient(135deg, #27ae60, #cc7a2e);
        }
        .result-header.error {
            background: linear-gradient(135deg, #c0392b, #e74c3c);
        }
        .result-header.pending {
            background: linear-gradient(135deg, #f39c12, #f1c40f);
        }
        .result-icon {
            font-size: 80px;
            margin-bottom: 20px;
            animation: scaleIn 0.5s ease-out;
        }
        @keyframes scaleIn {
            0% { transform: scale(0); }
            100% { transform: scale(1); }
        }
        .result-title {
            font-size: 32px;
            margin-bottom: 10px;
        }
        .result-subtitle {
            font-size: 18px;
            opacity: 0.9;
        }
        .result-body {
            padding: 40px;
        }
        .info-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .info-section h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 18px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #69b5c9;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            color: #7f8c8d;
            font-weight: 600;
        }
        .info-value {
            color: #2c3e50;
            text-align: right;
        }
        .actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        .btn-action {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-primary-action {
            background: linear-gradient(135deg, #FF6B35, #E55A2B);
            color: white;
        }
        .btn-secondary-action {
            background: #ecf0f1;
            color: #2c3e50;
        }
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .debug-section {
            background: #2c3e50;
            color: #ecf0f1;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            font-family: monospace;
            font-size: 12px;
            max-height: 300px;
            overflow-y: auto;
        }
        .debug-section h4 {
            margin-bottom: 10px;
            color: #3498db;
        }
    </style>
</head>
<body>
    <div class="result-container">
        <div class="result-header <?php echo $paymentSuccess ? 'success' : ($statusCode == 1 ? 'pending' : 'error'); ?>">
            <div class="result-icon">
                <?php 
                if ($paymentSuccess) {
                    echo '✅';
                } elseif ($statusCode == 1) {
                    echo '⏳';
                } else {
                    echo '❌';
                }
                ?>
            </div>
            <h1 class="result-title"><?php echo esc($statusText); ?></h1>
            <p class="result-subtitle"><?php echo esc($paymentMessage); ?></p>
        </div>

        <div class="result-body">
            <?php if ($paymentSuccess): ?>
                <div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <strong>✅ ¡Gracias por tu pago!</strong><br>
                    Tu transacción ha sido procesada correctamente.
                </div>
            <?php elseif ($statusCode == 2): ?>
                <div style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <strong>❌ Pago Cancelado</strong><br>
                    La transacción fue cancelada. Puedes intentar nuevamente.
                </div>
            <?php elseif ($statusCode == 1): ?>
                <div style="background: #fff3cd; border: 1px solid #ffeeba; color: #856404; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <strong>⏳ Pago Pendiente</strong><br>
                    Tu pago está siendo procesado. Te notificaremos cuando se complete.
                </div>
            <?php endif; ?>

            <div class="info-section">
                <h3>📋 Detalles de la Transacción</h3>
                
                <div class="info-row">
                    <span class="info-label">ID PayPhone:</span>
                    <span class="info-value"><?php echo esc($id); ?></span>
                </div>
                
                <div class="info-row">
                    <span class="info-label">ID Transacción:</span>
                    <span class="info-value"><?php echo esc($clientTxId); ?></span>
                </div>
                
                <?php if (isset($confirmData['transactionId'])): ?>
                <div class="info-row">
                    <span class="info-label">ID Confirmación:</span>
                    <span class="info-value"><?php echo esc($confirmData['transactionId']); ?></span>
                </div>
                <?php endif; ?>
                
                <div class="info-row">
                    <span class="info-label">Estado:</span>
                    <span class="info-value">
                        <strong><?php echo esc($statusText); ?></strong>
                    </span>
                </div>
                
                <?php if (isset($confirmData['transactionStatus'])): ?>
                <div class="info-row">
                    <span class="info-label">Estado PayPhone:</span>
                    <span class="info-value"><?php echo esc($confirmData['transactionStatus']); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if (isset($confirmData['amount'])): ?>
                <div class="info-row">
                    <span class="info-label">Monto Total:</span>
                    <span class="info-value"><strong>$<?php echo number_format($confirmData['amount'] / 100, 2); ?> USD</strong></span>
                </div>
                <?php endif; ?>
                
                <?php if (isset($confirmData['reference'])): ?>
                <div class="info-row">
                    <span class="info-label">Referencia:</span>
                    <span class="info-value"><?php echo esc($confirmData['reference']); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if (isset($confirmData['authorizationCode'])): ?>
                <div class="info-row">
                    <span class="info-label">Código de Autorización:</span>
                    <span class="info-value"><?php echo esc($confirmData['authorizationCode']); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if (isset($confirmData['date'])): ?>
                <div class="info-row">
                    <span class="info-label">Fecha de Transacción:</span>
                    <span class="info-value"><?php echo esc(date('d/m/Y H:i:s', strtotime($confirmData['date']))); ?></span>
                </div>
                <?php endif; ?>
            </div>

            <?php if (isset($confirmData['email']) || isset($confirmData['phoneNumber']) || isset($confirmData['document'])): ?>
            <div class="info-section">
                <h3>👤 Información del Cliente</h3>
                
                <?php if (isset($confirmData['email'])): ?>
                <div class="info-row">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?php echo esc($confirmData['email']); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if (isset($confirmData['phoneNumber'])): ?>
                <div class="info-row">
                    <span class="info-label">Teléfono:</span>
                    <span class="info-value"><?php echo esc($confirmData['phoneNumber']); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if (isset($confirmData['document'])): ?>
                <div class="info-row">
                    <span class="info-label">Documento:</span>
                    <span class="info-value"><?php echo esc($confirmData['document']); ?></span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if (isset($confirmData['cardBrand']) || isset($confirmData['lastDigits'])): ?>
            <div class="info-section">
                <h3>💳 Información del Pago</h3>
                
                <?php if (isset($confirmData['cardBrand'])): ?>
                <div class="info-row">
                    <span class="info-label">Marca:</span>
                    <span class="info-value"><?php echo esc($confirmData['cardBrand']); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if (isset($confirmData['cardType'])): ?>
                <div class="info-row">
                    <span class="info-label">Tipo:</span>
                    <span class="info-value"><?php echo esc($confirmData['cardType']); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if (isset($confirmData['lastDigits'])): ?>
                <div class="info-row">
                    <span class="info-label">Últimos 4 dígitos:</span>
                    <span class="info-value">**** <?php echo esc($confirmData['lastDigits']); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if (isset($confirmData['deferred']) && $confirmData['deferred']): ?>
                <div class="info-row">
                    <span class="info-label">Diferido:</span>
                    <span class="info-value"><?php echo esc($confirmData['deferredMessage'] ?? 'Sí'); ?></span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if (isset($confirmData['storeName']) || isset($confirmData['transactionType'])): ?>
            <div class="info-section">
                <h3>🏪 Información del Comercio</h3>
                
                <?php if (isset($confirmData['storeName'])): ?>
                <div class="info-row">
                    <span class="info-label">Tienda:</span>
                    <span class="info-value"><?php echo esc($confirmData['storeName']); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if (isset($confirmData['transactionType'])): ?>
                <div class="info-row">
                    <span class="info-label">Tipo de Transacción:</span>
                    <span class="info-value"><?php echo esc($confirmData['transactionType']); ?></span>
                </div>
                <?php endif; ?>
                
                <?php if (isset($confirmData['regionIso'])): ?>
                <div class="info-row">
                    <span class="info-label">Región:</span>
                    <span class="info-value"><?php echo esc($confirmData['regionIso']); ?></span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="actions">
                <a href="home.html" class="btn-action btn-primary-action">
                    🏠 Nueva Transacción
                </a>
                <a href="logs.php" class="btn-action btn-secondary-action">
                    📊 Ver Historial
                </a>
            </div>

            <div class="debug-section">
                <h4>🔍 Información de Depuración</h4>
                <pre><?php 
                echo "=== Parámetros Recibidos ===\n";
                print_r($_GET);
                echo "\n=== Respuesta de Confirmación ===\n";
                echo "HTTP Code: {$http}\n";
                print_r($confirmData);
                ?></pre>
            </div>
        </div>
    </div>
</body>
</html>

<?php

/**
 * Guardar log del callback de PayPhone
 */
function saveCallbackLog($txId, $params) {
    $logDir = __DIR__ . '/logs';
    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $logFile = $logDir . '/transaction_' . $txId . '.json';
    
    $logData = [];
    if (file_exists($logFile)) {
        $logData = json_decode(file_get_contents($logFile), true) ?: [];
    }
    
    $logData['callback'] = [
        'params' => $params,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    file_put_contents($logFile, json_encode($logData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

/**
 * Guardar log de la confirmación
 */
function saveConfirmLog($txId, $data) {
    $logDir = __DIR__ . '/logs';
    $logFile = $logDir . '/transaction_' . $txId . '.json';
    
    $logData = [];
    if (file_exists($logFile)) {
        $logData = json_decode(file_get_contents($logFile), true) ?: [];
    }
    
    $logData['confirm'] = array_merge($data, [
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
    // Marcar como completada
    $logData['status'] = 'completed';
    
    file_put_contents($logFile, json_encode($logData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

/**
 * Mostrar error
 */
function showError($message, $details) {
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Error - PayPhone</title>
        <link rel="stylesheet" href="styles.css">
    </head>
    <body>
        <div style="max-width: 600px; margin: 50px auto; background: white; padding: 40px; border-radius: 15px; text-align: center;">
            <div style="font-size: 64px; margin-bottom: 20px;">❌</div>
            <h1 style="color: #e74c3c;"><?php echo esc($message); ?></h1>
            <pre style="background: #f8d7da; padding: 20px; border-radius: 10px; text-align: left; overflow-x: auto;">
<?php echo esc(print_r($details, true)); ?>
            </pre>
            <a href="home.html" style="display: inline-block; margin-top: 20px; padding: 12px 30px; background: #3498db; color: white; text-decoration: none; border-radius: 8px;">Volver</a>
        </div>
    </body>
    </html>
    <?php
}

