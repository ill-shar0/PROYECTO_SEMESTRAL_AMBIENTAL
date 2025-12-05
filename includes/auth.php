<?php
// Archivo: includes/auth.php
// Verifica si el usuario está logueado; si no, redirige al login

if (!isset($_SESSION['usu_id'])) {
    header("Location: login.php");
    exit();
}

// Función para cerrar sesión
function logout() {
    session_start();
    $_SESSION = [];
    session_destroy();
    header("Location: login.php");
    exit();
}

// Función para obtener datos del usuario actual
function getCurrentUser($pdo) {
    if (!isset($_SESSION['usu_id'])) {
        return null;
    }
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usu_id = ? AND usu_activo = 1");
    $stmt->execute([$_SESSION['usu_id']]);
    return $stmt->fetch();
}
?>
