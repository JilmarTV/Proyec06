<?php
// cerrar_sesion.php - Destruye la sesión y redirige a verificación
session_start();
session_destroy();

// Elimina la cookie de sesión
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

header('Location: camara.php');
exit;