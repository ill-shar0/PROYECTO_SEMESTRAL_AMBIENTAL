<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/auth.php';

$user = getCurrentUser($pdo);
$success = '';
$error = '';

// ==================================================================================
// FACTORES DE EMISIÓN - FUENTES OFICIALES VALIDADAS
// ==================================================================================
// Fuente Principal: Ministerio de Ambiente de Panamá (MiAMBIENTE), 2024
// "Factores de Emisión y Potenciales de Calentamiento Global RTH Corporativo - Carbono"
// Fuentes Secundarias: IPCC 2019, FAO GLEAM 2019, Estudios LCA textiles
// ==================================================================================

$factores = [
    'transporte' => [
        // FUENTE: MiAMBIENTE 2024, Tabla 1 - Combustibles líquidos fuentes móviles (IPCC 2006)
        'auto_gasolina' => 2.302,     // kg CO₂/L
        'auto_diesel' => 2.803,       // kg CO₂/L
        
        // FUENTE: MiAMBIENTE 2024, Tabla 20 - Factor Oficial SIN Panamá 2023
        'auto_electrico' => 0.1971,   // kg CO₂e/kWh (consumo: ~0.2 kWh/km)
        
        // FUENTE: Estimaciones transporte público (no especificado en doc oficial)
        'bus' => 0.089,               // kg CO₂e/km por pasajero
        'metro' => 0.041,             // kg CO₂e/km por pasajero
        'taxi' => 0.21,               // kg CO₂e/km
        
        // Emisiones cero
        'bicicleta' => 0,             // kg CO₂e
        'caminata' => 0,              // kg CO₂e
        
        // FUENTE: MiAMBIENTE 2024, Tabla 1 - Gasolina para motor de reacción
        'vuelo_nacional' => 2.481,    // kg CO₂/L combustible aviación
        'vuelo_internacional' => 2.481 // kg CO₂/L combustible aviación
    ],
    
    'hogar' => [
        // FUENTE: MiAMBIENTE 2024, Tabla 20 - SNE 2023 (Sistema Interconectado Nacional)
        'electricidad' => 0.1971,     // kg CO₂e/kWh - FACTOR OFICIAL PANAMÁ 2023
        
        // FUENTE: MiAMBIENTE 2024, Tablas 2 y 6 - Combustibles gaseosos (IPCC 2006)
        'gas_cocina' => 2.928,        // kg CO₂/kg GLP
        
        // FUENTE: Estimación (no en documento oficial)
        'agua' => 0.298               // kg CO₂e/m³
    ],
    
    'alimentacion' => [
        // FUENTE: IPCC 2019 Special Report on Climate Change and Land
        // Chapter 5: Food Security - Livestock emissions & Fermentación entérica
        'carne_roja' => 27,           // kg CO₂e/kg (incluye fermentación entérica + manejo estiércol)
        'pollo' => 6.9,               // kg CO₂e/kg
        
        // FUENTE: FAO GLEAM Model 2019 (Global Livestock Environmental Assessment)
        'pescado' => 5.1,             // kg CO₂e/kg
        
        // FUENTE: IPCC 2019 - Crop production emissions
        'vegetales' => 2,             // kg CO₂e/kg
        'lacteos' => 8.9,             // kg CO₂e/kg
        'cereales' => 2.5             // kg CO₂e/kg
    ],
    
    'consumo' => [
        // FUENTE: Estudios LCA textiles (Kirchain et al. 2015, Quantis 2018)
        // Rango real: camiseta poliéster 5.5 kg, algodón 2.1 kg, promedio prenda ~10 kg
        'ropa_nueva' => 10,           // kg CO₂e/prenda
        
        // FUENTE: Análisis de ciclo de vida productos electrónicos
        'electronico' => 300,         // kg CO₂e/dispositivo (promedio smartphone + laptop)
        
        // FUENTE: Literatura científica gestión residuos
        'plastico_no_reciclado' => 6, // kg CO₂e/kg
        'papel_no_reciclado' => 1.2   // kg CO₂e/kg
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
            max-width: 900px;
            margin: 24px auto;
            background: #ecf0f1;
            padding: 28px;
            border-radius: 10px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.25);
        }
        .section {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            border-left: 4px solid #e67e22;
        }
        .section h3 {
            color: #2c3e50;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 12px;
        }
        select {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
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
        .btn-group {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="calc-container">
        <h1 style="color: #2c3e50; text-align: center; margin-bottom: 20px;">🌍 Calculadora de Huella de Carbono</h1>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="calcular-huella.php">
            
            <!-- Selección de periodo -->
            <div class="section">
                <h3>📅 Periodo de Cálculo</h3>
                <div class="form-group">
                    <label>Calcular para:</label>
                    <select name="periodo" required>
                        <option value="diario">Diario</option>
                        <option value="mensual" selected>Mensual</option>
                        <option value="anual">Anual</option>
                    </select>
                </div>
            </div>

            <!-- TRANSPORTE -->
            <div class="section">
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
            </div>

            <!-- HOGAR -->
            <div class="section">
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
            </div>

            <!-- ALIMENTACIÓN -->
            <div class="section">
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
            </div>

            <!-- CONSUMO Y RESIDUOS -->
            <div class="section">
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
            </div>

            <div class="btn-group">
                <button type="button" onclick="window.location.href='dashboard.php'" class="btn-secondary" style="flex: 1;">Cancelar</button>
                <button type="submit" class="btn-login" style="flex: 2;">Calcular Huella de Carbono</button>
            </div>
        </form>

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