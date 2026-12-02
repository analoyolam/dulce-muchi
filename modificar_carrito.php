<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: iniciar_sesion.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: carrito.php");
    exit;
}

$id_usuario = (int)$_SESSION["id_usuario"];
$token = $_POST["token"] ?? "";
$accion = $_POST["accion"] ?? "";

$id_carrito = filter_var(
    $_POST["id_carrito"] ?? "",
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (
    !is_string($token) ||
    empty($_SESSION["token_carrito"]) ||
    !hash_equals($_SESSION["token_carrito"], $token)
) {
    $_SESSION["mensaje_carrito"] = "Recarga el carrito e intenta nuevamente.";

} elseif ($id_carrito === false) {
    $_SESSION["mensaje_carrito"] = "Selecciona un producto válido.";

} else {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once "conexion.php";

    try {
        if ($accion == "eliminar") {
            // Solo elimina registros que pertenecen al usuario.
            $consulta = mysqli_prepare(
                $conexion,
                "DELETE FROM carrito
                 WHERE id_carrito = ? AND id_usuario = ?"
            );

            mysqli_stmt_bind_param(
                $consulta, "ii", $id_carrito, $id_usuario
            );

            mysqli_stmt_execute($consulta);

            if (mysqli_stmt_affected_rows($consulta) == 1) {
                $_SESSION["mensaje_carrito"] = "Producto eliminado.";
            } else {
                $_SESSION["mensaje_carrito"] =
                    "El producto ya no está en tu carrito.";
            }

            mysqli_stmt_close($consulta);

        } elseif ($accion == "actualizar") {
            $cantidad = filter_var(
                $_POST["cantidad"] ?? "",
                FILTER_VALIDATE_INT,
                ["options" => [
                    "min_range" => 1,
                    "max_range" => 1000000
                ]]
            );

            if ($cantidad === false) {
                $_SESSION["mensaje_carrito"] =
                    "Escribe una cantidad entera mayor que cero.";
            } else {
                // Comprueba las existencias al realizar el cambio.
                $consulta = mysqli_prepare(
                    $conexion,
                    "UPDATE carrito c
                     INNER JOIN pasteles p ON c.id_pastel = p.id_pastel
                     SET c.cantidad = ?
                     WHERE c.id_carrito = ?
                       AND c.id_usuario = ?
                       AND p.cantidad >= ?"
                );

                mysqli_stmt_bind_param(
                    $consulta,
                    "iiii",
                    $cantidad,
                    $id_carrito,
                    $id_usuario,
                    $cantidad
                );

                mysqli_stmt_execute($consulta);

                if (mysqli_stmt_affected_rows($consulta) == 1) {
                    $_SESSION["mensaje_carrito"] =
                        "Cantidad actualizada.";
                } else {
                    $_SESSION["mensaje_carrito"] =
                        "No hubo cambios. Revisa las existencias "
                        . "o si ya tenías esa cantidad.";
                }

                mysqli_stmt_close($consulta);
            }
        } else {
            $_SESSION["mensaje_carrito"] = "Acción no válida.";
        }

    } catch (mysqli_sql_exception $error) {
        error_log($error->getMessage());

        $_SESSION["mensaje_carrito"] =
            "No se pudo modificar el carrito. Intenta nuevamente.";
    }
}

header("Location: carrito.php");
exit;