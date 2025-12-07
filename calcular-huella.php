<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/auth.php';

$user = getCurrentUser($pdo);
$success = '';
$error = '';

// Factores de emisión para Panamá (kg CO₂e por unidad)
$factores = [
    'transporte' => [
        'auto_gasolina' => 2.31,      // kg CO₂e por litro
        'auto_diesel' => 2.68,        // kg CO₂e por litro
        'auto_electrico' => 0.15,     // kg CO₂e por km (considerando mix eléctrico de Panamá)
        'bus' => 0.089,               // kg CO₂e por km por pasajero
        'metro' => 0.041,             // kg CO₂e por km
        'taxi' => 0.21,               // kg CO₂e por km
        'bicicleta' => 0,             // kg CO₂e
        'caminata' => 0,              // kg CO₂e
        'vuelo_nacional' => 0.255,    // kg CO₂e por km
        'vuelo_internacional' => 0.195 // kg CO₂e por km
    ],
    'hogar' => [
        'electricidad' => 0.35,       // kg CO₂e por kWh (mix hidro + térmica Panamá)
        'gas_cocina' => 2.98,         // kg CO₂e por kg de GLP
        'agua' => 0.298              // kg CO₂e por m³
    ],
    'alimentacion' => [
        'carne_roja' => 27,           // kg CO₂e por kg
        'pollo' => 6.9,               // kg CO₂e por kg
        'pescado' => 5.1,             // kg CO₂e por kg
        'vegetales' => 2,             // kg CO₂e por kg
        'lacteos' => 8.9,             // kg CO₂e por kg
        'cereales' => 2.5             // kg CO₂e por kg
    ],
    'consumo' => [
        'ropa_nueva' => 10,           // kg CO₂e por prenda
        'electronico' => 300,         // kg CO₂e por dispositivo
        'plastico_no_reciclado' => 6, // kg CO₂e por kg
        'papel_no_reciclado' => 1.2   // kg CO₂e por kg
    ]
];

// Procesar el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Variables para almacenar totales por categoría
        $total_transporte = 0;
        $total_hogar = 0;
        $total_alimentacion = 0;
        $total_consumo = 0;
        
        $tipo_periodo = $_POST['periodo'] ?? 'mensual';
        
        // ============ TRANSPORTE ============
        $tipo_transporte = $_POST['tipo_transporte'] ?? '';
        $km_dia = (float)($_POST['km_dia'] ?? 0);
        $dias_semana = (int)($_POST['dias_semana'] ?? 5);
        
        // Multiplicador según periodo
        $multiplicador = 1;
        if ($tipo_periodo === 'diario') {
            $multiplicador = 1;
        } elseif ($tipo_periodo === 'mensual') {
            $multiplicador = 4.33; // semanas promedio por mes
        } elseif ($tipo_periodo === 'anual') {
            $multiplicador = 52; // semanas por año
        }
        
        $km_periodo = $km_dia * $dias_semana * $multiplicador;
        
        // Calcular emisiones según tipo de transporte
        if ($tipo_transporte === 'auto_gasolina' || $tipo_transporte === 'auto_diesel') {
            $consumo_por_km = 0.08; // litros por km (promedio)
            $litros = $km_periodo * $consumo_por_km;
            $total_transporte = $litros * $factores['transporte'][$tipo_transporte];
        } elseif (isset($factores['transporte'][$tipo_transporte])) {
            $total_transporte = $km_periodo * $factores['transporte'][$tipo_transporte];
        }
        
        // Vuelos
        $vuelos_nacionales = (float)($_POST['vuelos_nacionales'] ?? 0);
        $vuelos_internacionales = (float)($_POST['vuelos_internacionales'] ?? 0);
        
        if ($tipo_periodo === 'anual') {
            $total_transporte += $vuelos_nacionales * 400 * $factores['transporte']['vuelo_nacional']; // 400km promedio vuelo nacional
            $total_transporte += $vuelos_internacionales * 3000 * $factores['transporte']['vuelo_internacional']; // 3000km promedio vuelo internacional
        }
        
        // ============ HOGAR ============
        $kwh_mes = (float)($_POST['kwh_mes'] ?? 0);
        $gas_kg_mes = (float)($_POST['gas_kg_mes'] ?? 0);
        $agua_m3_mes = (float)($_POST['agua_m3_mes'] ?? 0);
        
        if ($tipo_periodo === 'diario') {
            $total_hogar = ($kwh_mes / 30) * $factores['hogar']['electricidad'];
            $total_hogar += ($gas_kg_mes / 30) * $factores['hogar']['gas_cocina'];
            $total_hogar += ($agua_m3_mes / 30) * $factores['hogar']['agua'];
        } elseif ($tipo_periodo === 'mensual') {
            $total_hogar = $kwh_mes * $factores['hogar']['electricidad'];
            $total_hogar += $gas_kg_mes * $factores['hogar']['gas_cocina'];
            $total_hogar += $agua_m3_mes * $factores['hogar']['agua'];
        } elseif ($tipo_periodo === 'anual') {
            $total_hogar = $kwh_mes * 12 * $factores['hogar']['electricidad'];
            $total_hogar += $gas_kg_mes * 12 * $factores['hogar']['gas_cocina'];
            $total_hogar += $agua_m3_mes * 12 * $factores['hogar']['agua'];
        }
        
        // ============ ALIMENTACIÓN ============
        $carne_kg_semana = (float)($_POST['carne_kg_semana'] ?? 0);
        $pollo_kg_semana = (float)($_POST['pollo_kg_semana'] ?? 0);
        $pescado_kg_semana = (float)($_POST['pescado_kg_semana'] ?? 0);
        $vegetales_kg_semana = (float)($_POST['vegetales_kg_semana'] ?? 0);
        
        if ($tipo_periodo === 'diario') {
            $total_alimentacion = ($carne_kg_semana / 7) * $factores['alimentacion']['carne_roja'];
            $total_alimentacion += ($pollo_kg_semana / 7) * $factores['alimentacion']['pollo'];
            $total_alimentacion += ($pescado_kg_semana / 7) * $factores['alimentacion']['pescado'];
            $total_alimentacion += ($vegetales_kg_semana / 7) * $factores['alimentacion']['vegetales'];
        } elseif ($tipo_periodo === 'mensual') {
            $total_alimentacion = $carne_kg_semana * 4.33 * $factores['alimentacion']['carne_roja'];
            $total_alimentacion += $pollo_kg_semana * 4.33 * $factores['alimentacion']['pollo'];
            $total_alimentacion += $pescado_kg_semana * 4.33 * $factores['alimentacion']['pescado'];
            $total_alimentacion += $vegetales_kg_semana * 4.33 * $factores['alimentacion']['vegetales'];
        } elseif ($tipo_periodo === 'anual') {
            $total_alimentacion = $carne_kg_semana * 52 * $factores['alimentacion']['carne_roja'];
            $total_alimentacion += $pollo_kg_semana * 52 * $factores['alimentacion']['pollo'];
            $total_alimentacion += $pescado_kg_semana * 52 * $factores['alimentacion']['pescado'];
            $total_alimentacion += $vegetales_kg_semana * 52 * $factores['alimentacion']['vegetales'];
        }
        
        // ============ CONSUMO Y RESIDUOS ============
        $ropa_mes = (int)($_POST['ropa_mes'] ?? 0);
        $electronicos_ano = (int)($_POST['electronicos_ano'] ?? 0);
        $plastico_kg_semana = (float)($_POST['plastico_kg_semana'] ?? 0);
        $recicla = $_POST['recicla'] ?? 'no';
        
        $factor_plastico = $recicla === 'si' ? 0.5 : 1; // 50% menos si recicla
        
        if ($tipo_periodo === 'diario') {
            $total_consumo = ($ropa_mes / 30) * $factores['consumo']['ropa_nueva'];
            $total_consumo += ($electronicos_ano / 365) * $factores['consumo']['electronico'];
            $total_consumo += ($plastico_kg_semana / 7) * $factores['consumo']['plastico_no_reciclado'] * $factor_plastico;
        } elseif ($tipo_periodo === 'mensual') {
            $total_consumo = $ropa_mes * $factores['consumo']['ropa_nueva'];
            $total_consumo += ($electronicos_ano / 12) * $factores['consumo']['electronico'];
            $total_consumo += $plastico_kg_semana * 4.33 * $factores['consumo']['plastico_no_reciclado'] * $factor_plastico;
        } elseif ($tipo_periodo === 'anual') {
            $total_consumo = $ropa_mes * 12 * $factores['consumo']['ropa_nueva'];
            $total_consumo += $electronicos_ano * $factores['consumo']['electronico'];
            $total_consumo += $plastico_kg_semana * 52 * $factores['consumo']['plastico_no_reciclado'] * $factor_plastico;
        }
        
        // TOTAL GENERAL
        $total_co2 = $total_transporte + $total_hogar + $total_alimentacion + $total_consumo;
        
        // Guardar en la base de datos
        $stmt = $pdo->prepare("
            INSERT INTO huella_carbono (hue_usuario_id, hue_total_co2, hue_tipo_periodo) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$user['usu_id'], $total_co2, $tipo_periodo]);
        $huella_id = $pdo->lastInsertId();
        
        // Guardar detalles por categoría
        $detalles = [
            ['categoria' => 'Transporte', 'valor' => $km_periodo, 'factor' => 0, 'total' => $total_transporte, 'unidad' => 'km'],
            ['categoria' => 'Hogar', 'valor' => $kwh_mes, 'factor' => 0, 'total' => $total_hogar, 'unidad' => 'kWh'],
            ['categoria' => 'Alimentación', 'valor' => 0, 'factor' => 0, 'total' => $total_alimentacion, 'unidad' => 'kg'],
            ['categoria' => 'Consumo', 'valor' => 0, 'factor' => 0, 'total' => $total_consumo, 'unidad' => 'items']
        ];
        
        foreach ($detalles as $det) {
            $stmt = $pdo->prepare("
                INSERT INTO huella_factor (huefac_huella_id, huefac_categoria, huefac_valor_entrada, huefac_factor_usado, huefac_total_co2_categoria, huefac_unidad)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$huella_id, $det['categoria'], $det['valor'], $det['factor'], $det['total'], $det['unidad']]);
        }
        
        // Guardar en auditoría
        $stmt = $pdo->prepare("
            INSERT INTO auditoria_huella_carbono (aud_hue_id, aud_usuario_id, aud_valor_huella_carbono)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$huella_id, $user['usu_id'], $total_co2]);
        
        $success = "¡Cálculo completado! Tu huella de carbono {$tipo_periodo} es de " . number_format($total_co2, 2) . " kg CO₂e";
        
        // Guardar datos para mostrar resultados
        $_SESSION['ultimo_calculo'] = [
            'total' => $total_co2,
            'transporte' => $total_transporte,
            'hogar' => $total_hogar,
            'alimentacion' => $total_alimentacion,
            'consumo' => $total_consumo,
            'periodo' => $tipo_periodo
        ];
        
    } catch (PDOException $e) {
        $error = "Error al guardar: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calcular Huella de Carbono</title>
    <link rel="stylesheet" href="css/login.css">
    <style>
        .calc-container {
            width: 100%;
            max-width: 960px;
            margin: 24px auto;
            background: #ecf0f1;
            padding: 32px;
            border-radius: 14px;
            box-shadow: 0 18px 45px rgba(0,0,0,0.25);
            overflow: hidden;
        }
        .journey-hero {
            background: linear-gradient(135deg, #22313f 0%, #2c3e50 100%);
            color: #fff;
            border-radius: 12px;
            padding: 28px;
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
        }
        .journey-hero h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }
        .journey-hero p {
            color: rgba(255,255,255,0.85);
            line-height: 1.5;
            max-width: 540px;
        }
        .journey-hero-badge {
            position: absolute;
            right: 28px;
            top: 28px;
            background: rgba(255,255,255,0.12);
            padding: 10px 18px;
            border-radius: 999px;
            font-weight: 600;
            font-size: 14px;
            letter-spacing: 0.5px;
        }
        .journey-progress {
            background: white;
            border-radius: 12px;
            padding: 18px 22px;
            margin-bottom: 24px;
            border: 1px solid rgba(0,0,0,0.05);
        }
        .journey-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
        }
        .journey-step {
            font-size: 13px;
            text-transform: uppercase;
            font-weight: 600;
            color: #95a5a6;
            flex: 1;
            text-align: center;
            position: relative;
        }
        .journey-step::before {
            content: attr(data-step-num);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #ecf0f1;
            color: #7f8c8d;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 700;
        }
        .journey-step.active {
            color: #2c3e50;
        }
        .journey-step.active::before {
            background: #e67e22;
            color: #fff;
        }
        .journey-step.completed::before {
            background: #27ae60;
            color: #fff;
        }
        .progress-track {
            width: 100%;
            height: 6px;
            background: #ecf0f1;
            border-radius: 999px;
            overflow: hidden;
        }
        .progress-bar {
            height: 100%;
            width: 0%;
            background: linear-gradient(135deg, #e67e22, #d35400);
            border-radius: 999px;
            transition: width 0.4s ease;
        }
        .section {
            background: white;
            padding: 24px;
            margin-bottom: 20px;
            border-radius: 12px;
            border: 1px solid rgba(0,0,0,0.05);
            box-shadow: 0 8px 20px rgba(0,0,0,0.04);
        }
        .section h3 {
            color: #2c3e50;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 20px;
        }
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 16px;
            margin-bottom: 12px;
        }
        select, input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 15px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        select:focus, input:focus {
            border-color: #e67e22;
            box-shadow: 0 0 0 3px rgba(230,126,34,0.15);
            outline: none;
        }
        .resultado {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
            color: white;
            padding: 24px;
            border-radius: 10px;
            margin-top: 20px;
            text-align: center;
        }
        .resultado h2 {
            font-size: 48px;
            margin: 10px 0;
        }
        .chart-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        .step-controls {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 18px;
        }
        .step-controls .btn-login {
            flex: 1;
        }
        .step-controls button {
            min-height: 46px;
        }
        .form-step {
            display: none;
            animation: slideUp 0.4s ease;
        }
        .form-step.active {
            display: block;
        }
        .journey-indicator {
            font-size: 14px;
            font-weight: 600;
            color: #2c3e50;
            text-align: right;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(24px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @media (max-width: 640px) {
            .calc-container { padding: 20px; }
            .journey-hero { padding: 20px; }
            .journey-hero h1 { font-size: 26px; }
            .journey-hero-badge { position: static; margin-top: 14px; display: inline-block; }
            .journey-steps { flex-direction: column; gap: 10px; }
        }
    </style>
</head>
<body>
    <div class="calc-container">
        <div class="journey-hero">
            <div class="journey-hero-badge">≈ 5 minutos</div>
            <h1>Vamos a calcular tu huella de carbono</h1>
            <p>Respira profundo y avanza paso a paso. Primero veremos tu estilo de transporte, luego el consumo del hogar, alimentación y hábitos de compra. Al final obtendrás tu huella estimada en kg CO₂e y recomendaciones personalizadas.</p>
        </div>

        <div class="journey-progress">
            <div class="journey-steps">
                <div class="journey-step active" data-step-num="1">Inicio</div>
                <div class="journey-step" data-step-num="2">Transporte</div>
                <div class="journey-step" data-step-num="3">Hogar</div>
                <div class="journey-step" data-step-num="4">Alimentación</div>
                <div class="journey-step" data-step-num="5">Consumo</div>
            </div>
            <div class="progress-track">
                <div class="progress-bar" id="stepProgress"></div>
            </div>
            <div class="journey-indicator" id="journeyIndicator">Paso 1 de 5</div>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="calcular-huella.php" id="huellaForm">
            
            <!-- Selección de periodo -->
            <div class="section form-step active" data-step="1">
                <h3>📅 Periodo de Cálculo</h3>
                <div class="form-group">
                    <label>Calcular para:</label>
                    <select name="periodo" required>
                        <option value="diario">Diario</option>
                        <option value="mensual" selected>Mensual</option>
                        <option value="anual">Anual</option>
                    </select>
                </div>
                <div class="step-controls">
                    <button type="button" class="btn-login" data-next>Empezar</button>
                </div>
            </div>

            <!-- TRANSPORTE -->
            <div class="section form-step" data-step="2">
                <h3>🚗 Transporte</h3>
                <div class="form-group">
                    <label>Tipo de transporte principal:</label>
                    <select name="tipo_transporte" required>
                        <option value="">Selecciona...</option>
                        <option value="auto_gasolina">Auto a gasolina</option>
                        <option value="auto_diesel">Auto a diésel</option>
                        <option value="auto_electrico">Auto eléctrico</option>
                        <option value="bus">Bus/Metrobus</option>
                        <option value="metro">Metro</option>
                        <option value="taxi">Taxi/Uber</option>
                        <option value="bicicleta">Bicicleta</option>
                        <option value="caminata">Caminata</option>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Kilómetros por día:</label>
                        <input type="number" step="0.1" name="km_dia" placeholder="Ej: 25" required>
                    </div>
                    <div class="form-group">
                        <label>Días a la semana:</label>
                        <input type="number" name="dias_semana" value="5" min="0" max="7" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Vuelos nacionales (anuales):</label>
                        <input type="number" name="vuelos_nacionales" value="0" min="0">
                    </div>
                    <div class="form-group">
                        <label>Vuelos internacionales (anuales):</label>
                        <input type="number" name="vuelos_internacionales" value="0" min="0">
                    </div>
                </div>
                <div class="step-controls">
                    <button type="button" class="btn-secondary" data-prev>Regresar</button>
                    <button type="button" class="btn-login" data-next>Siguiente</button>
                </div>
            </div>

            <!-- HOGAR -->
            <div class="section form-step" data-step="3">
                <h3>🏠 Hogar</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Consumo eléctrico mensual (kWh):</label>
                        <input type="number" step="0.1" name="kwh_mes" placeholder="Ver factura ENSA/Naturgy" required>
                    </div>
                    <div class="form-group">
                        <label>Gas de cocina mensual (kg):</label>
                        <input type="number" step="0.1" name="gas_kg_mes" placeholder="Ej: 10" value="0">
                    </div>
                </div>
                <div class="form-group">
                    <label>Consumo de agua mensual (m³):</label>
                    <input type="number" step="0.1" name="agua_m3_mes" placeholder="Ver factura IDAAN" value="0">
                </div>
                <div class="step-controls">
                    <button type="button" class="btn-secondary" data-prev>Regresar</button>
                    <button type="button" class="btn-login" data-next>Siguiente</button>
                </div>
            </div>

            <!-- ALIMENTACIÓN -->
            <div class="section form-step" data-step="4">
                <h3>🍽️ Alimentación</h3>
                <p style="font-size: 13px; color: #666; margin-bottom: 12px;">Cantidad aproximada consumida por semana:</p>
                <div class="form-row">
                    <div class="form-group">
                        <label>Carne roja (kg/semana):</label>
                        <input type="number" step="0.1" name="carne_kg_semana" placeholder="Ej: 1.5" value="0">
                    </div>
                    <div class="form-group">
                        <label>Pollo (kg/semana):</label>
                        <input type="number" step="0.1" name="pollo_kg_semana" placeholder="Ej: 2" value="0">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Pescado (kg/semana):</label>
                        <input type="number" step="0.1" name="pescado_kg_semana" placeholder="Ej: 1" value="0">
                    </div>
                    <div class="form-group">
                        <label>Vegetales/Frutas (kg/semana):</label>
                        <input type="number" step="0.1" name="vegetales_kg_semana" placeholder="Ej: 5" value="0">
                    </div>
                </div>
                <div class="step-controls">
                    <button type="button" class="btn-secondary" data-prev>Regresar</button>
                    <button type="button" class="btn-login" data-next>Siguiente</button>
                </div>
            </div>

            <!-- CONSUMO Y RESIDUOS -->
            <div class="section form-step" data-step="5">
                <h3>🛍️ Consumo y Residuos</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Prendas de ropa nuevas al mes:</label>
                        <input type="number" name="ropa_mes" placeholder="Ej: 2" value="0">
                    </div>
                    <div class="form-group">
                        <label>Electrónicos comprados al año:</label>
                        <input type="number" name="electronicos_ano" placeholder="Ej: 1" value="0">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Plástico desechado (kg/semana):</label>
                        <input type="number" step="0.1" name="plastico_kg_semana" placeholder="Ej: 0.5" value="0">
                    </div>
                    <div class="form-group">
                        <label>¿Reciclas?</label>
                        <select name="recicla">
                            <option value="no">No</option>
                            <option value="si">Sí</option>
                        </select>
                    </div>
                </div>
                <div class="step-controls">
                    <button type="button" class="btn-secondary" data-prev>Regresar</button>
                    <button type="submit" class="btn-login">Calcular Huella de Carbono</button>
                </div>
            </div>

            <div class="btn-group" style="margin-top: 8px;">
                <button type="button" onclick="window.location.href='dashboard.php'" class="btn-secondary" style="flex: 1;">Salir sin guardar</button>
            </div>
        </form>

        <script>
            (function(){
                const steps = Array.from(document.querySelectorAll('.form-step'));
                if (!steps.length) return;
                const progressBar = document.getElementById('stepProgress');
                const labels = Array.from(document.querySelectorAll('.journey-step'));
                const indicator = document.getElementById('journeyIndicator');
                let currentStep = 0;

                function updateStepView() {
                    steps.forEach((step, idx) => {
                        const isActive = idx === currentStep;
                        step.classList.toggle('active', isActive);
                        step.style.display = isActive ? 'block' : 'none';
                    });
                    labels.forEach((label, idx) => {
                        label.classList.toggle('active', idx === currentStep);
                        label.classList.toggle('completed', idx < currentStep);
                    });
                    const percentage = steps.length > 1 ? (currentStep / (steps.length - 1)) * 100 : 100;
                    if (progressBar) {
                        progressBar.style.width = `${percentage}%`;
                    }
                    if (indicator) {
                        indicator.textContent = `Paso ${currentStep + 1} de ${steps.length}`;
                    }
                    steps[currentStep].scrollIntoView({ behavior: 'smooth', block: 'start' });
                }

                function changeStep(direction) {
                    const nextStep = currentStep + direction;
                    if (nextStep >= 0 && nextStep < steps.length) {
                        currentStep = nextStep;
                        updateStepView();
                    }
                }

                document.querySelectorAll('[data-next]').forEach(btn => {
                    btn.addEventListener('click', () => changeStep(1));
                });
                document.querySelectorAll('[data-prev]').forEach(btn => {
                    btn.addEventListener('click', () => changeStep(-1));
                });

                updateStepView();
            })();
        </script>

        <!-- Mostrar resultados si existen -->
        <?php if (isset($_SESSION['ultimo_calculo'])): 
            $calc = $_SESSION['ultimo_calculo'];
        ?>
        <div class="resultado">
            <h4>Tu Huella de Carbono <?php echo ucfirst($calc['periodo']); ?></h4>
            <h2><?php echo number_format($calc['total'], 2); ?> <small style="font-size: 20px;">kg CO₂e</small></h2>
            <p>Calculado para el periodo: <?php echo $calc['periodo']; ?></p>
        </div>

        <div class="chart-container">
            <h3 style="text-align: center; color: #2c3e50; margin-bottom: 16px;">Distribución de Emisiones</h3>
            <canvas id="pieChart" style="max-height: 400px;"></canvas>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            const ctx = document.getElementById('pieChart').getContext('2d');
            new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: ['Transporte', 'Hogar', 'Alimentación', 'Consumo'],
                    datasets: [{
                        data: [
                            <?php echo $calc['transporte']; ?>,
                            <?php echo $calc['hogar']; ?>,
                            <?php echo $calc['alimentacion']; ?>,
                            <?php echo $calc['consumo']; ?>
                        ],
                        backgroundColor: ['#3498db', '#e74c3c', '#2ecc71', '#f39c12']
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.label + ': ' + context.parsed.toFixed(2) + ' kg CO₂e';
                                }
                            }
                        }
                    }
                }
            });
        </script>
        <?php 
            // Limpiar la sesión después de mostrar
            unset($_SESSION['ultimo_calculo']);
        endif; 
        ?>
    </div>
</body>
</html>