<?php
session_start();

// Si el usuario ya está logueado, redirige al dashboard
if (isset($_SESSION['usu_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Incluir la conexión a la BD
require_once 'includes/db.php';

$error = '';
$success = '';

// Procesar el formulario POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $password_confirm = trim($_POST['password_confirm'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $apellido = trim($_POST['apellido'] ?? '');

    // Validar que no estén vacíos
    if (empty($email) || empty($password) || empty($password_confirm) || empty($nombre)) {
        $error = 'Por favor, completa todos los campos obligatorios.';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } elseif ($password !== $password_confirm) {
        $error = 'Las contraseñas no coinciden.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Por favor, ingresa un email válido.';
    } else {
        try {
            // Verificar si el email ya existe
            $stmt = $pdo->prepare("SELECT usu_id FROM usuarios WHERE usu_email = ?");
            $stmt->execute([$email]);
            if ($stmt->rowCount() > 0) {
                $error = 'Este email ya está registrado.';
            } else {
                // Hashear la contraseña
                $password_hashed = password_hash($password, PASSWORD_BCRYPT);

                // Insertar el nuevo usuario
                $stmt = $pdo->prepare("
                    INSERT INTO usuarios (usu_email, usu_password, usu_nombre, usu_apellido, usu_activo)
                    VALUES (?, ?, ?, ?, 1)
                ");
                $stmt->execute([$email, $password_hashed, $nombre, $apellido]);

                $success = 'Registro exitoso. <a href="login.php">Inicia sesión aquí</a>';
            }
        } catch (PDOException $e) {
            $error = 'Error en la base de datos: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Simulador de Huella de Carbono</title>
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <div class="login-container">
        <h1>Crear Cuenta</h1>

        <!-- Mostrar mensajes de error -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Mostrar mensajes de éxito -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <!-- Formulario de registro -->
        <form method="POST" action="register.php">
            <div class="form-group">
                <label for="nombre">Nombre</label>
                <input 
                    type="text" 
                    id="nombre" 
                    name="nombre" 
                    placeholder="Tu nombre"
                    required
                >
            </div>

            <div class="form-group">
                <label for="apellido">Apellido</label>
                <input 
                    type="text" 
                    id="apellido" 
                    name="apellido" 
                    placeholder="Tu apellido"
                >
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    placeholder="tu@email.com"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Contraseña</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    placeholder="Mínimo 6 caracteres"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password_confirm">Confirmar Contraseña</label>
                <input 
                    type="password" 
                    id="password_confirm" 
                    name="password_confirm" 
                    placeholder="Confirma tu contraseña"
                    required
                >
            </div>

            <button type="submit" class="btn-login">Registrarse</button>
        </form>

        <div class="login-footer">
            <p>¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a></p>
        </div>
    </div>
</body>
</html>
