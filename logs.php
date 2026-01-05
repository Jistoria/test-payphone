<?php
declare(strict_types=1);

$logDir = __DIR__ . '/logs';

// Crear directorio si no existe
if (!file_exists($logDir)) {
    mkdir($logDir, 0755, true);
}

// Limpiar logs si se solicita
if (isset($_GET['action']) && $_GET['action'] === 'clear') {
    $files = glob($logDir . '/*.json');
    foreach ($files as $file) {
        unlink($file);
    }
    header('Location: logs.php');
    exit;
}

// Obtener todos los archivos de transacciones
$transactionFiles = glob($logDir . '/transaction_*.json');
$transactions = [];

foreach ($transactionFiles as $file) {
    $data = json_decode(file_get_contents($file), true);
    if ($data) {
        $data['_filename'] = basename($file);
        $transactions[] = $data;
    }
}

// Ordenar por fecha (más recientes primero)
usort($transactions, function($a, $b) {
    $timeA = $a['request']['timestamp'] ?? '0';
    $timeB = $b['request']['timestamp'] ?? '0';
    return strcmp($timeB, $timeA);
});

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Transacciones - PayPhone</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .logs-container {
            max-width: 1200px;
            margin: 30px auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .logs-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logs-header h1 {
            font-size: 28px;
            margin: 0;
        }
        .header-actions {
            display: flex;
            gap: 10px;
        }
        .header-btn {
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .header-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        .logs-body {
            padding: 30px;
        }
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        .stat-label {
            color: #7f8c8d;
            font-size: 14px;
        }
        .transaction-card {
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        .transaction-card:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .transaction-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0e0e0;
        }
        .transaction-id {
            font-weight: 700;
            color: #2c3e50;
            font-size: 16px;
        }
        .status-badge {
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        .status-success {
            background: #d4edda;
            color: #155724;
        }
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        .status-error {
            background: #f8d7da;
            color: #721c24;
        }
        .transaction-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        .detail-item {
            display: flex;
            flex-direction: column;
        }
        .detail-label {
            font-size: 12px;
            color: #7f8c8d;
            margin-bottom: 5px;
        }
        .detail-value {
            font-size: 14px;
            color: #2c3e50;
            font-weight: 600;
        }
        .expand-btn {
            margin-top: 15px;
            padding: 8px 16px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        .expand-btn:hover {
            background: #2980b9;
        }
        .transaction-details-full {
            display: none;
            margin-top: 15px;
            padding: 15px;
            background: #2c3e50;
            color: #ecf0f1;
            border-radius: 8px;
            font-family: monospace;
            font-size: 12px;
            max-height: 400px;
            overflow-y: auto;
        }
        .transaction-details-full.active {
            display: block;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #95a5a6;
        }
        .empty-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        @media (max-width: 768px) {
            .logs-header {
                flex-direction: column;
                gap: 15px;
            }
            .transaction-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="logs-container">
        <div class="logs-header">
            <h1>📊 Historial de Transacciones</h1>
            <div class="header-actions">
                <a href="home.html" class="header-btn">🏠 Nueva Transacción</a>
                <?php if (count($transactions) > 0): ?>
                    <a href="?action=clear" class="header-btn" onclick="return confirm('¿Estás seguro de eliminar todos los registros?')">🗑️ Limpiar</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="logs-body">
            <?php if (count($transactions) > 0): ?>
                <div class="stats-row">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo count($transactions); ?></div>
                        <div class="stat-label">Total Transacciones</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">
                            <?php 
                            $completed = array_filter($transactions, function($t) {
                                return isset($t['confirm']) && isset($t['confirm']['response']['statusCode']) && $t['confirm']['response']['statusCode'] == 3;
                            });
                            echo count($completed);
                            ?>
                        </div>
                        <div class="stat-label">Aprobadas</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">
                            $<?php 
                            $total = 0;
                            foreach ($transactions as $t) {
                                if (isset($t['confirm']['response']['statusCode']) && $t['confirm']['response']['statusCode'] == 3) {
                                    $total += ($t['confirm']['response']['amount'] ?? 0) / 100; // Convertir centavos a dólares
                                }
                            }
                            echo number_format($total, 2);
                            ?>
                        </div>
                        <div class="stat-label">Monto Total</div>
                    </div>
                </div>

                <?php foreach ($transactions as $index => $transaction): ?>
                    <?php
                    $txId = basename($transaction['_filename'], '.json');
                    $txId = str_replace('transaction_', '', $txId);
                    
                    $statusClass = 'status-pending';
                    $statusText = 'Pendiente';
                    
                    if (isset($transaction['confirm']['response']['statusCode'])) {
                        $code = $transaction['confirm']['response']['statusCode'];
                        if ($code == 3) {
                            $statusClass = 'status-success';
                            $statusText = 'Aprobado';
                        } elseif ($code == 2) {
                            $statusClass = 'status-error';
                            $statusText = 'Cancelado';
                        }
                    }
                    ?>
                    
                    <div class="transaction-card">
                        <div class="transaction-header">
                            <div class="transaction-id">
                                🔖 <?php echo htmlspecialchars($txId); ?>
                            </div>
                            <span class="status-badge <?php echo $statusClass; ?>">
                                <?php echo $statusText; ?>
                            </span>
                        </div>

                        <div class="transaction-details">
                            <div class="detail-item">
                                <span class="detail-label">Fecha</span>
                                <span class="detail-value">
                                    <?php echo $transaction['request']['timestamp'] ?? 'N/A'; ?>
                                </span>
                            </div>
                            
                            <?php if (isset($transaction['request']['body']['amount'])): ?>
                            <div class="detail-item">
                                <span class="detail-label">Monto</span>
                                <span class="detail-value">
                                    $<?php echo number_format($transaction['request']['body']['amount'] / 100, 2); ?> USD
                                </span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (isset($transaction['request']['client_info']['name'])): ?>
                            <div class="detail-item">
                                <span class="detail-label">Cliente</span>
                                <span class="detail-value">
                                    <?php echo htmlspecialchars($transaction['request']['client_info']['name']); ?>
                                </span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (isset($transaction['request']['body']['reference'])): ?>
                            <div class="detail-item">
                                <span class="detail-label">Referencia</span>
                                <span class="detail-value">
                                    <?php echo htmlspecialchars($transaction['request']['body']['reference']); ?>
                                </span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <button class="expand-btn" onclick="toggleDetails(<?php echo $index; ?>)">
                            Ver Detalles Completos
                        </button>

                        <div class="transaction-details-full" id="details-<?php echo $index; ?>">
                            <pre><?php echo json_encode($transaction, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); ?></pre>
                        </div>
                    </div>
                <?php endforeach; ?>

            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">📭</div>
                    <h2>No hay transacciones registradas</h2>
                    <p>Las transacciones aparecerán aquí cuando realices pagos</p>
                    <a href="home.html" style="display: inline-block; margin-top: 20px; padding: 12px 30px; background: #FF6B35; color: white; text-decoration: none; border-radius: 8px; font-weight: 600;">
                        Realizar Primera Transacción
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function toggleDetails(index) {
            const detailsDiv = document.getElementById('details-' + index);
            detailsDiv.classList.toggle('active');
        }
    </script>
</body>
</html>
