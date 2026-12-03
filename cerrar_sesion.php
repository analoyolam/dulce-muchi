<?php
session_start();

// Solo cierra la sesión al enviar el botón.
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: index.php");
    exit;
}

// Comprueba que el formulario corresponda a esta sesión.
$token = $_POST["token"] ?? "";

if (
    !is_string($token) ||
    empty($_SESSION["token_salida"]) ||
    !hash_equals($_SESSION["token_salida"], $token)
) {
    header("Location: index.php");
    exit;
}

// Borra las variables de sesión.
$_SESSION = [];

// Elimina la cookie de la sesión.
if (ini_get("session.use_cookies")) {
    $datos = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $datos["path"],
        $datos["domain"],
        $datos["secure"],
        $datos["httponly"]
    );
}

// Destruye la sesión y regresa al inicio de sesión.
session_destroy();

header("Location: iniciar_sesion.php");
exit;