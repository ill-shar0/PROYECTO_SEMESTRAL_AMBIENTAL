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

    // Validar que no estén vacíos
    if (empty($email) || empty($password)) {
        $error = 'Por favor, completa todos los campos.';
    } else {
        try {
            // Buscar el usuario por email en la BD
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usu_email = ? AND usu_activo = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['usu_password'])) {
                // Contraseña correcta - iniciar sesión
                $_SESSION['usu_id'] = $user['usu_id'];
                $_SESSION['usu_email'] = $user['usu_email'];
                $_SESSION['usu_nombre'] = $user['usu_nombre'];
                $_SESSION['usu_apellido'] = $user['usu_apellido'];

                // Redirigir al dashboard
                header("Location: dashboard.php");
                exit();
            } else {
                $error = 'Email o contraseña incorrectos.';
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
    <title>Login - Simulador de Huella de Carbono</title>
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <div class="login-container">
        <h1>Iniciar Sesión</h1>

        <!-- Mostrar mensajes de error -->
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Mostrar mensajes de éxito -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <!-- Formulario de login -->
        <form method="POST" action="login.php">
            <div class="form-group">
                <label for="email">Correo</label>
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
                    placeholder="Tu contraseña"
                    required
                >
            </div>

            <button type="submit" class="btn-login">Entrar</button>
        </form>

        <div class="login-footer">
            <p>¿No tienes cuenta? <a href="register.php">Regístrate aquí</a></p>
            <p><a href="recuperar-password.php">¿Olvidaste tu contraseña?</a></p>
        </div>
    </div>
</body>
</html>
