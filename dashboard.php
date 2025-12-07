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
    body {
        background: radial-gradient(circle at top, #1f2a44, #0f172a);
        min-height: 100vh;
        padding: 24px;
    }
    .dashboard {
        width: 100%;
        max-width: 1100px;
        margin: 0 auto;
        background: linear-gradient(180deg, rgba(255,255,255,0.98), rgba(245,247,251,0.98));
        padding: 32px;
        border-radius: 24px;
        box-shadow: 0 30px 80px rgba(15,23,42,0.35);
        color: #1e293b;
    }
    .dashboard-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
    }
    .brand {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .logo-pill {
        width: 50px;
        height: 50px;
        border-radius: 14px;
        background: linear-gradient(135deg, #0f172a, #1f3a5f);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #f1f5f9;
        font-weight: 700;
        font-size: 20px;
    }
    .brand h2 {
        margin: 0;
        font-size: 22px;
        color: #0f172a;
    }
    .dashboard-hero {
        background: linear-gradient(135deg, #1f4b99 0%, #0f1f3a 100%);
        color: #fff;
        border-radius: 20px;
        padding: 28px;
        margin-bottom: 28px;
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
    }
    .hero-text {
        flex: 2;
        min-width: 260px;
    }
    .hero-text h1 {
        margin: 8px 0 12px 0;
        font-size: 30px;
    }
    .hero-subtitle {
        text-transform: uppercase;
        font-size: 13px;
        letter-spacing: 1px;
        opacity: 0.8;
    }
    .hero-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 14px;
    }
    .tag-chip {
        padding: 6px 14px;
        border-radius: 999px;
        background: rgba(255,255,255,0.12);
        font-size: 13px;
        font-weight: 600;
    }
    .hero-actions {
        flex: 1;
        min-width: 220px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        justify-content: center;
    }
    .metrics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 18px;
        margin-bottom: 28px;
    }
    .metric-card {
        background: #fff;
        border-radius: 18px;
        padding: 20px;
        border: 1px solid rgba(15,23,42,0.05);
        box-shadow: 0 12px 30px rgba(15,23,42,0.08);
    }
    .metric-card.primary {
        background: linear-gradient(135deg, #f97316, #f59e0b);
        color: #fff;
        box-shadow: 0 18px 50px rgba(249,115,22,0.45);
    }
    .metric-label {
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 6px;
        color: inherit;
    }
    .metric-value {
        font-size: 34px;
        font-weight: 800;
        display: flex;
        align-items: baseline;
        gap: 6px;
    }
    .metric-value.small {
        font-size: 24px;
    }
    .metric-note {
        font-size: 14px;
        margin-top: 6px;
        color: inherit;
    }
    .trend-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-weight: 600;
        padding: 6px 12px;
        border-radius: 999px;
        font-size: 13px;
    }
    .trend.up {
        background: rgba(34,197,94,0.15);
        color: #15803d;
    }
    .trend.down {
        background: rgba(239,68,68,0.15);
        color: #b91c1c;
    }
    .trend.neutral {
        background: rgba(148,163,184,0.3);
        color: #475569;
    }
    .layout-two {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 18px;
        margin-bottom: 28px;
    }
    .chart-box, .recommendations-card, .timeline-card, .cta-panel {
        background: #fff;
        border-radius: 18px;
        padding: 20px;
        border: 1px solid rgba(15,23,42,0.05);
        box-shadow: 0 12px 30px rgba(15,23,42,0.08);
    }
    .chart-box h3, .recommendations-card h3, .timeline-card h3, .cta-panel h3 {
        margin-top: 0;
        color: #0f172a;
    }
    .recommendations-card ul {
        margin: 12px 0 0 18px;
        padding: 0;
        color: #475569;
    }
    .timeline-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }
    .timeline-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-bottom: 12px;
        border-bottom: 1px solid rgba(148,163,184,0.3);
    }
    .timeline-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    .timeline-date {
        font-weight: 600;
        color: #0f172a;
    }
    .timeline-meta {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .badge {
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        background: #e2e8f0;
        color: #0f172a;
        text-transform: uppercase;
    }
    .timeline-value {
        text-align: right;
    }
    .timeline-value strong {
        display: block;
        font-size: 18px;
        color: #0f172a;
    }
    .level-tag {
        font-size: 13px;
        font-weight: 600;
    }
    .cta-panel p {
        color: #475569;
        line-height: 1.5;
    }
    .cta-actions {
        display: flex;
        gap: 10px;
        margin-top: 14px;
    }
    .btn-ghost {
        background: transparent;
        border: 1px solid rgba(15,23,42,0.15);
        border-radius: 10px;
        padding: 10px 16px;
        font-weight: 600;
        color: #0f172a;
        cursor: pointer;
    }
    @media (max-width: 900px) {
        .layout-two {
            grid-template-columns: 1fr;
        }
        .hero-actions {
            flex-direction: row;
            flex-wrap: wrap;
        }
    }
    @media (max-width: 600px) {
        body { padding: 16px; }
        .dashboard { padding: 20px; }
        .dashboard-hero { padding: 20px; }
        .cta-actions { flex-direction: column; }
    }
    </style>
</head>
<body>
    <div class="dashboard">
        <div class="dashboard-header">
            <div class="brand">
                <div class="logo-pill">Cx</div>
                <div>
                    <h2>Carbonelyx</h2>
                    <small>Monitor climático personal</small>
                </div>
            </div>
            <button onclick="window.location.href='?logout=1'" class="btn-secondary" style="padding:10px 18px;">Cerrar Sesión</button>
        </div>

        <?php
$stmt = $pdo->prepare('SELECT * FROM huella_carbono WHERE hue_usuario_id = ? ORDER BY hue_fecha_calculo DESC LIMIT 1');
$stmt->execute([$user['usu_id']]);
$latest = $stmt->fetch();

$stmt2 = $pdo->prepare('SELECT hue_fecha_calculo, hue_total_co2, hue_tipo_periodo FROM huella_carbono WHERE hue_usuario_id = ? ORDER BY hue_fecha_calculo ASC');
$stmt2->execute([$user['usu_id']]);
$history = $stmt2->fetchAll();

$total = $latest ? (float)$latest['hue_total_co2'] : 0.0;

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
    }

    return [
        'nivel' => 'Muy Alto',
        'texto' => [
            'Evalúa alternativas de movilidad como vehículos híbridos/eléctricos o transporte público.',
            'Realiza una auditoría energética de tu hogar para detectar mejoras de eficiencia.',
            'Reduce compras impulsivas, prioriza productos durables y locales.'
        ]
    ];
}

function nivel_por_valor($kg) {
    if ($kg <= 200) {
        return ['label' => 'Bajo', 'color' => '#27ae60'];
    } elseif ($kg <= 800) {
        return ['label' => 'Moderado', 'color' => '#f39c12'];
    } elseif ($kg <= 2000) {
        return ['label' => 'Alto', 'color' => '#e67e22'];
    }
    return ['label' => 'Muy Alto', 'color' => '#e74c3c'];
}

$rec = recomendaciones_por_valor($total);

$totalEntries = count($history);
$average = 0.0;
if ($totalEntries > 0) {
    $sum = 0.0;
    foreach ($history as $entry) {
        $sum += (float)$entry['hue_total_co2'];
    }
    $average = $sum / $totalEntries;
}

$trendPercent = null;
$trendClass = 'neutral';
$trendLabel = 'Sin datos previos';
if ($totalEntries >= 2) {
    $prev = (float)$history[$totalEntries - 2]['hue_total_co2'];
    if ($prev > 0) {
        $trendPercent = (($total - $prev) / $prev) * 100;
        $trendClass = $trendPercent >= 0 ? 'up' : 'down';
        $trendLabel = ($trendPercent >= 0 ? 'Subió ' : 'Bajó ') . number_format(abs($trendPercent), 1) . '% vs registro anterior';
    } else {
        $trendLabel = 'No hay base para comparar';
    }
}

$timeline = array_slice(array_reverse($history), 0, 4);
 $displayName = trim(($user['usu_nombre'] ?? '') . ' ' . ($user['usu_apellido'] ?? ''));
 if ($displayName === '') {
     $displayName = 'Ecohéroe';
 }
 $latestDateDisplay = $latest ? date('d/m/Y', strtotime($latest['hue_fecha_calculo'])) : 'Aún sin registros';
 $latestPeriodLabel = $latest ? ucfirst($latest['hue_tipo_periodo']) : 'Sin periodo';
        ?>

        <div class="dashboard-hero">
            <div class="hero-text">
                <p class="hero-subtitle">Hola, <?php echo htmlspecialchars($displayName); ?></p>
                <h1>Tu progreso climático luce <?php echo strtolower($rec['nivel']); ?></h1>
                <p>Monitorea tu huella y detecta oportunidades para reducir emisiones. Mantén la constancia y apunta a menos de 2 toneladas anuales para alinearte con los objetivos de París.</p>
                <div class="hero-chips">
                    <span class="tag-chip">Último cálculo: <?php echo htmlspecialchars($latestDateDisplay); ?></span>
                    <span class="tag-chip">Periodo: <?php echo htmlspecialchars($latestPeriodLabel); ?></span>
                    <span class="tag-chip">Nivel: <?php echo htmlspecialchars($rec['nivel']); ?></span>
                </div>
            </div>
            <div class="hero-actions">
                <button class="btn-secondary" onclick="window.location.href='historial.php'">Ver historial</button>
                <button class="btn-primary" onclick="window.location.href='calcular-huella.php'">Nuevo cálculo</button>
            </div>
        </div>

        <div class="metrics-grid">
            <div class="metric-card primary">
                <div class="metric-label">Huella actual</div>
                <div class="metric-value">
                    <span id="huellaValue">0.00</span>
                    <small>kg CO₂</small>
                </div>
                <div class="metric-note">Nivel <?php echo htmlspecialchars($rec['nivel']); ?></div>
            </div>
            <div class="metric-card">
                <div class="metric-label">Promedio general</div>
                <div class="metric-value"><?php echo number_format($average, 2); ?><small>kg CO₂</small></div>
                <div class="metric-note"><?php echo $totalEntries ? "Basado en {$totalEntries} registros" : 'Calcula tu primera huella'; ?></div>
            </div>
            <div class="metric-card">
                <div class="metric-label">Registros totales</div>
                <div class="metric-value"><?php echo $totalEntries; ?></div>
                <div class="metric-note"><?php echo $totalEntries ? 'Historial activo' : 'Aún sin datos'; ?></div>
            </div>
            <div class="metric-card">
                <div class="metric-label">Variación reciente</div>
                <div class="metric-value small">
                    <?php if ($trendPercent !== null): ?>
                        <span class="trend-badge trend <?php echo $trendClass; ?>">
                            <?php echo $trendPercent >= 0 ? '▲' : '▼'; ?>
                            <?php echo number_format(abs($trendPercent), 1); ?>%
                        </span>
                    <?php else: ?>
                        <span class="trend-badge trend neutral">—</span>
                    <?php endif; ?>
                </div>
                <div class="metric-note"><?php echo htmlspecialchars($trendLabel); ?></div>
            </div>
        </div>

        <div class="layout-two">
            <div class="chart-box">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <h3>Progreso (Huella vs Fecha)</h3>
                    <span class="badge"><?php echo $totalEntries ? "{$totalEntries} registros" : 'Sin datos'; ?></span>
                </div>
                <canvas id="progressChart" height="140"></canvas>
            </div>
            <div class="recommendations-card">
                <h3>Recomendaciones personalizadas</h3>
                <p>Nivel actual: <strong><?php echo htmlspecialchars($rec['nivel']); ?></strong></p>
                <button id="toggleRec" class="btn-secondary" style="padding:8px 12px; font-size:13px; margin:12px 0;">Mostrar recomendaciones</button>
                <div id="recList" style="display:none;">
                    <ul>
                        <?php foreach ($rec['texto'] as $r): ?>
                            <li><?php echo htmlspecialchars($r); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>

        <div class="layout-two">
            <div class="timeline-card">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <h3>Últimos registros</h3>
                    <button class="btn-ghost" onclick="window.location.href='historial.php'">Ver historial completo</button>
                </div>
                <?php if ($timeline): ?>
                    <ul class="timeline-list">
                        <?php foreach ($timeline as $item): 
                            $level = nivel_por_valor((float)$item['hue_total_co2']);
                        ?>
                        <li class="timeline-item">
                            <div>
                                <div class="timeline-date"><?php echo date('d/m/Y', strtotime($item['hue_fecha_calculo'])); ?></div>
                                <div class="timeline-meta">
                                    <span class="badge"><?php echo ucfirst($item['hue_tipo_periodo']); ?></span>
                                </div>
                            </div>
                            <div class="timeline-value">
                                <strong><?php echo number_format((float)$item['hue_total_co2'], 2); ?> kg</strong>
                                <span class="level-tag" style="color: <?php echo $level['color']; ?>;"><?php echo $level['label']; ?></span>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p style="color:#64748b; margin:0;">Aún no registras cálculos. Realiza tu primera estimación para ver la línea de tiempo.</p>
                <?php endif; ?>
            </div>
            <div class="cta-panel">
                <h3>Acciones sugeridas</h3>
                <p>Agenda tu próximo cálculo mensual para comparar avances y mantén a tu equipo informado. Compartir tus resultados ayuda a construir cultura climática.</p>
                <div class="cta-actions">
                    <button class="btn-primary" onclick="window.location.href='calcular-huella.php'">Nuevo cálculo</button>
                    <button class="btn-secondary" onclick="window.location.href='historial.php'">Ver avances</button>
                </div>
            </div>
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
