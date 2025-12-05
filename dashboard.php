<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/auth.php';

// logout() maneja el cierre de sesión
if (isset($_GET['logout'])) {
    logout();
}

$user = getCurrentUser($pdo);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Simulador de Huella de Carbono</title>
    <link rel="stylesheet" href="css/login.css">
    <style>
    /* Ajustes de layout para dashboard */
    .dashboard {
        width: 100%;
        max-width: 900px;
        margin: 24px auto;
        background: #ecf0f1;
        padding: 24px;
        border-radius: 10px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.25);
        color: #222;
    }
    .brand {
        display:flex;align-items:center;gap:12px;margin-bottom:18px;
    }
    .brand h2 { margin:0; color:#2c3e50; }
    .summary { display:flex; gap:18px; align-items:flex-start; margin-bottom:18px; }
    .card { flex:1; background:white;padding:16px;border-radius:8px; }
    .card h3 { margin:0 0 8px 0; font-size:16px; color:#34495e }
    .huella-valor { font-size:28px; font-weight:700; color:#e67e22 }
    .recomendaciones { margin-top:8px; color:#333 }
    .chart-box { background:white;padding:16px;border-radius:8px; margin-top:14px }
    .actions { display:flex; justify-content:space-between; gap:12px; margin-top:18px }
    .btn-secondary { background: linear-gradient(135deg, #5a7b8c 0%, #7a9aac 100%); color:white; border:none; padding:12px 18px; border-radius:6px; font-weight:700; text-transform:uppercase; }
    .btn-primary { background: linear-gradient(135deg,#e67e22 0%,#d35400 100%); color:white; border:none; padding:12px 18px; border-radius:6px; font-weight:700; }
    </style>
</head>
<body>
    <div class="dashboard">
        <div class="brand">
            <img src="" alt="" style="width:48px;height:48px;border-radius:6px;background:#2c3e50">
            <h2>Carbonelyx</h2>
            <div style="margin-left:auto;">
                <button onclick="window.location.href='?logout=1'" class="btn-login" style="background:#8b6f47">Cerrar Sesión</button>
            </div>
        </div>

        <?php
        // Obtener la huella más reciente del usuario
        $stmt = $pdo->prepare('SELECT * FROM huella_carbono WHERE hue_usuario_id = ? ORDER BY hue_fecha_calculo DESC LIMIT 1');
        $stmt->execute([$user['usu_id']]);
        $latest = $stmt->fetch();

        // Obtener histórico para la gráfica (últimas 12 entradas)
        $stmt2 = $pdo->prepare('SELECT hue_fecha_calculo, hue_total_co2 FROM huella_carbono WHERE hue_usuario_id = ? ORDER BY hue_fecha_calculo ASC');
        $stmt2->execute([$user['usu_id']]);
        $history = $stmt2->fetchAll();

        // Determinar valor a mostrar
        $total = $latest ? (float)$latest['hue_total_co2'] : 0.0;

        // Generar recomendaciones específicas según rangos (valores en kg CO2)
        function recomendaciones_por_valor($kg) {
            if ($kg <= 200) {
                return [
                    'nivel' => 'Bajo',
                    'texto' => [
                        'Continúa con tus buenas prácticas.',
                        'Evita viajes innecesarios en vehículo privado.',
                        'Mantén electrodomésticos eficientes y apágalos cuando no se usen.'
                    ]
                ];
            } elseif ($kg <= 800) {
                return [
                    'nivel' => 'Moderado',
                    'texto' => [
                        'Reduce uso del auto compartiendo viajes o usando transporte público.',
                        'Revisa el aislamiento y uso del aire acondicionado (usar termostato).',
                        'Aumenta consumo de alimentos locales y vegetales en la semana.'
                    ]
                ];
            } elseif ($kg <= 2000) {
                return [
                    'nivel' => 'Alto',
                    'texto' => [
                        'Considera reemplazar electrodomésticos antiguos por modelos eficientes.',
                        'Planifica menos viajes aéreos y agrupa actividades para reducir desplazamientos.',
                        'Disminuye consumo de carne roja y opta por proteínas vegetales varias veces a la semana.'
                    ]
                ];
            } else {
                return [
                    'nivel' => 'Muy Alto',
                    'texto' => [
                        'Evalúa alternativas de movilidad como vehículos híbridos/eléctricos o transporte público.',
                        'Realiza una auditoría energética de tu hogar para detectar mejoras de eficiencia.',
                        'Reduce compras impulsivas, prioriza productos durables y locales.'
                    ]
                ];
            }
        }

        $rec = recomendaciones_por_valor($total);
        ?>

        <div class="summary">
            <div class="card">
                <h3>Huella Actual</h3>
                <div class="huella-valor"><span id="huellaValue">0.00</span> <small style="font-size:12px; color:#666">kg CO₂</small></div>
                <div class="recomendaciones">Nivel: <strong><?php echo $rec['nivel']; ?></strong></div>
                <div class="recomendaciones">
                    <button id="toggleRec" class="btn-secondary" style="padding:6px 10px; font-size:13px; font-weight:700; margin-bottom:8px;">Mostrar recomendaciones</button>
                    <div id="recList" style="display:none;">
                        <ul>
                            <?php foreach($rec['texto'] as $r): ?>
                                <li><?php echo htmlspecialchars($r); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3>Último cálculo</h3>
                <?php if ($latest): ?>
                    <p>Fecha: <?php echo htmlspecialchars($latest['hue_fecha_calculo']); ?></p>
                    <p>Total: <strong><?php echo number_format((float)$latest['hue_total_co2'],2); ?> kg CO₂</strong></p>
                    <p>Periodo: <?php echo htmlspecialchars($latest['hue_tipo_periodo']); ?></p>
                <?php else: ?>
                    <p>No hay cálculos registrados.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="chart-box">
            <h3>Progreso (Huella vs Fecha)</h3>
            <canvas id="progressChart" height="120"></canvas>
        </div>

        <div class="actions">
            <button class="btn-secondary" onclick="window.location.href='historial.php'">REGISTROS ANTERIORES</button>
            <button class="btn-primary" onclick="window.location.href='calcular-huella.php'">Nuevo cálculo</button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    // Preparar datos para la gráfica
    const history = <?php echo json_encode($history); ?>;
    const labels = history.map(h => (new Date(h.hue_fecha_calculo)).toLocaleDateString());
    const data = history.map(h => parseFloat(h.hue_total_co2));

    const ctx = document.getElementById('progressChart').getContext('2d');
    const chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'kg CO₂',
                data: data,
                borderColor: '#e67e22',
                backgroundColor: 'rgba(230,126,34,0.15)',
                fill: true,
                tension: 0.25,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: { mode: 'index', intersect: false }
            },
            scales: {
                x: { display: true },
                y: { display: true }
            }
        }
    });

    // Count-up animation for huella value
    function animateValue(id, start, end, duration) {
        const obj = document.getElementById(id);
        let startTimestamp = null;
        const step = (timestamp) => {
            if (!startTimestamp) startTimestamp = timestamp;
            const progress = Math.min((timestamp - startTimestamp) / duration, 1);
            const value = start + (end - start) * progress;
            obj.textContent = value.toFixed(2);
            if (progress < 1) {
                window.requestAnimationFrame(step);
            }
        };
        window.requestAnimationFrame(step);
    }

    // Toggle recomendaciones
    const toggleBtn = document.getElementById('toggleRec');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function(){
            const box = document.getElementById('recList');
            if (box.style.display === 'none') { box.style.display = 'block'; this.textContent = 'Ocultar recomendaciones'; }
            else { box.style.display = 'none'; this.textContent = 'Mostrar recomendaciones'; }
        });
    }

    // Ejecutar animación al cargar
    const totalValue = <?php echo json_encode((float)$total); ?>;
    animateValue('huellaValue', 0, totalValue, 1000);
    </script>
</body>
</html>
