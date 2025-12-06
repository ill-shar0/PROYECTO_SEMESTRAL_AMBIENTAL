<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/auth.php';

$user = getCurrentUser($pdo);

// Obtener todos los cálculos del usuario ordenados por fecha
$stmt = $pdo->prepare('
    SELECT * FROM huella_carbono 
    WHERE hue_usuario_id = ? AND hue_activo = 1
    ORDER BY hue_fecha_calculo DESC
');
$stmt->execute([$user['usu_id']]);
$registros = $stmt->fetchAll();

// Si se solicita ver detalles de un cálculo específico
$detalle = null;
if (isset($_GET['ver']) && is_numeric($_GET['ver'])) {
    $stmt = $pdo->prepare('
        SELECT hf.*, hc.hue_fecha_calculo, hc.hue_total_co2, hc.hue_tipo_periodo
        FROM huella_factor hf
        INNER JOIN huella_carbono hc ON hf.huefac_huella_id = hc.hue_id
        WHERE hf.huefac_huella_id = ? AND hc.hue_usuario_id = ?
    ');
    $stmt->execute([$_GET['ver'], $user['usu_id']]);
    $detalle = $stmt->fetchAll();
}

// Si se solicita eliminar un registro
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    try {
        $stmt = $pdo->prepare('
            UPDATE huella_carbono 
            SET hue_activo = 0 
            WHERE hue_id = ? AND hue_usuario_id = ?
        ');
        $stmt->execute([$_GET['eliminar'], $user['usu_id']]);
        header("Location: historial.php");
        exit();
    } catch (PDOException $e) {
        $error = "Error al eliminar: " . $e->getMessage();
    }
}

// Calcular estadísticas
$total_calculos = count($registros);
$promedio = 0;
$maximo = 0;
$minimo = PHP_FLOAT_MAX;

if ($total_calculos > 0) {
    $suma = 0;
    foreach ($registros as $reg) {
        $valor = (float)$reg['hue_total_co2'];
        $suma += $valor;
        if ($valor > $maximo) $maximo = $valor;
        if ($valor < $minimo) $minimo = $valor;
    }
    $promedio = $suma / $total_calculos;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial - Simulador de Huella de Carbono</title>
    <link rel="stylesheet" href="css/login.css">
    <style>
        .historial-container {
            width: 100%;
            max-width: 1100px;
            margin: 24px auto;
            background: #ecf0f1;
            padding: 28px;
            border-radius: 10px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.25);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border-left: 4px solid #3498db;
        }
        .stat-card.green { border-left-color: #27ae60; }
        .stat-card.orange { border-left-color: #e67e22; }
        .stat-card.red { border-left-color: #e74c3c; }
        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            margin: 8px 0;
        }
        .stat-label {
            font-size: 13px;
            color: #7f8c8d;
            text-transform: uppercase;
            font-weight: 600;
        }
        .tabla-historial {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #34495e;
            color: white;
            padding: 14px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
        }
        td {
            padding: 12px 14px;
            border-bottom: 1px solid #ecf0f1;
            font-size: 14px;
        }
        tr:hover {
            background: #f8f9fa;
        }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-diario { background: #3498db; color: white; }
        .badge-mensual { background: #e67e22; color: white; }
        .badge-anual { background: #9b59b6; color: white; }
        .btn-small {
            padding: 6px 12px;
            font-size: 12px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            margin-right: 4px;
        }
        .btn-ver {
            background: #3498db;
            color: white;
        }
        .btn-eliminar {
            background: #e74c3c;
            color: white;
        }
        .detalle-box {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 2px solid #3498db;
        }
        .detalle-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-top: 16px;
        }
        .detalle-item {
            padding: 12px;
            background: #f8f9fa;
            border-radius: 6px;
            border-left: 3px solid #e67e22;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }
        .empty-state h3 {
            margin-bottom: 12px;
            color: #34495e;
        }
    </style>
</head>
<body>
    <div class="historial-container">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
            <h1 style="color: #2c3e50; margin: 0;">📊 Historial de Cálculos</h1>
            <button onclick="window.location.href='dashboard.php'" class="btn-secondary">← Volver al Dashboard</button>
        </div>

        <!-- Estadísticas -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total de Cálculos</div>
                <div class="stat-value"><?php echo $total_calculos; ?></div>
            </div>
            <div class="stat-card green">
                <div class="stat-label">Promedio</div>
                <div class="stat-value"><?php echo number_format($promedio, 2); ?> <small style="font-size: 14px;">kg</small></div>
            </div>
            <div class="stat-card orange">
                <div class="stat-label">Máximo</div>
                <div class="stat-value"><?php echo $maximo > 0 ? number_format($maximo, 2) : '0.00'; ?> <small style="font-size: 14px;">kg</small></div>
            </div>
            <div class="stat-card red">
                <div class="stat-label">Mínimo</div>
                <div class="stat-value"><?php echo $minimo < PHP_FLOAT_MAX ? number_format($minimo, 2) : '0.00'; ?> <small style="font-size: 14px;">kg</small></div>
            </div>
        </div>

        <!-- Detalle de cálculo específico -->
        <?php if ($detalle && count($detalle) > 0): ?>
        <div class="detalle-box">
            <h3 style="color: #2c3e50; margin-bottom: 8px;">🔍 Detalle del Cálculo</h3>
            <p style="color: #7f8c8d; font-size: 14px;">
                Fecha: <?php echo date('d/m/Y H:i', strtotime($detalle[0]['hue_fecha_calculo'])); ?> | 
                Periodo: <?php echo ucfirst($detalle[0]['hue_tipo_periodo']); ?> | 
                Total: <strong><?php echo number_format($detalle[0]['hue_total_co2'], 2); ?> kg CO₂e</strong>
            </p>
            
            <div class="detalle-grid">
                <?php foreach ($detalle as $item): ?>
                <div class="detalle-item">
                    <strong style="color: #34495e; font-size: 15px;"><?php echo htmlspecialchars($item['huefac_categoria']); ?></strong>
                    <div style="margin-top: 6px; font-size: 24px; font-weight: 700; color: #e67e22;">
                        <?php echo number_format($item['huefac_total_co2_categoria'], 2); ?> kg
                    </div>
                    <div style="margin-top: 4px; font-size: 12px; color: #7f8c8d;">
                        CO₂e de esta categoría
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <button onclick="window.location.href='historial.php'" class="btn-secondary" style="margin-top: 16px; padding: 8px 16px; font-size: 13px;">
                Cerrar detalle
            </button>
        </div>
        <?php endif; ?>

        <!-- Tabla de registros -->
        <?php if ($total_calculos > 0): ?>
        <div class="tabla-historial">
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Periodo</th>
                        <th>Total CO₂e</th>
                        <th>Nivel</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registros as $reg): 
                        $total = (float)$reg['hue_total_co2'];
                        
                        // Determinar nivel según el total
                        if ($total <= 200) {
                            $nivel = 'Bajo';
                            $color_nivel = '#27ae60';
                        } elseif ($total <= 800) {
                            $nivel = 'Moderado';
                            $color_nivel = '#f39c12';
                        } elseif ($total <= 2000) {
                            $nivel = 'Alto';
                            $color_nivel = '#e67e22';
                        } else {
                            $nivel = 'Muy Alto';
                            $color_nivel = '#e74c3c';
                        }
                    ?>
                    <tr>
                        <td><?php echo date('d/m/Y H:i', strtotime($reg['hue_fecha_calculo'])); ?></td>
                        <td>
                            <span class="badge badge-<?php echo $reg['hue_tipo_periodo']; ?>">
                                <?php echo ucfirst($reg['hue_tipo_periodo']); ?>
                            </span>
                        </td>
                        <td><strong><?php echo number_format($total, 2); ?> kg</strong></td>
                        <td>
                            <span style="color: <?php echo $color_nivel; ?>; font-weight: 600;">
                                <?php echo $nivel; ?>
                            </span>
                        </td>
                        <td style="text-align: center;">
                            <button onclick="window.location.href='historial.php?ver=<?php echo $reg['hue_id']; ?>'" class="btn-small btn-ver">
                                Ver detalle
                            </button>
                            <button onclick="if(confirm('¿Seguro que deseas eliminar este registro?')) window.location.href='historial.php?eliminar=<?php echo $reg['hue_id']; ?>'" class="btn-small btn-eliminar">
                                Eliminar
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <h3>📭 No tienes cálculos registrados</h3>
            <p>Realiza tu primer cálculo de huella de carbono para ver tu historial aquí.</p>
            <button onclick="window.location.href='calcular-huella.php'" class="btn-login" style="margin-top: 16px; max-width: 300px;">
                Hacer mi primer cálculo
            </button>
        </div>
        <?php endif; ?>

        <!-- Gráfica de evolución -->
        <?php if ($total_calculos > 1): ?>
        <div class="chart-container" style="background: white; padding: 20px; border-radius: 8px; margin-top: 20px;">
            <h3 style="text-align: center; color: #2c3e50; margin-bottom: 16px;">📈 Evolución de tu Huella de Carbono</h3>
            <canvas id="lineChart" style="max-height: 300px;"></canvas>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            const fechas = <?php echo json_encode(array_reverse(array_column($registros, 'hue_fecha_calculo'))); ?>;
            const valores = <?php echo json_encode(array_reverse(array_map(function($r) { return (float)$r['hue_total_co2']; }, $registros))); ?>;
            
            const ctx = document.getElementById('lineChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: fechas.map(f => new Date(f).toLocaleDateString()),
                    datasets: [{
                        label: 'kg CO₂e',
                        data: valores,
                        borderColor: '#e67e22',
                        backgroundColor: 'rgba(230, 126, 34, 0.1)',
                        fill: true,
                        tension: 0.3,
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        pointBackgroundColor: '#e67e22',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Huella: ' + context.parsed.y.toFixed(2) + ' kg CO₂e';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'kg CO₂e'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Fecha'
                            }
                        }
                    }
                }
            });
        </script>
        <?php endif; ?>

        <div style="text-align: center; margin-top: 24px;">
            <button onclick="window.location.href='calcular-huella.php'" class="btn-primary">
                Nuevo Cálculo
            </button>
        </div>
    </div>
</body>
</html>