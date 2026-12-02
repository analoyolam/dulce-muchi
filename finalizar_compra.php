<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: iniciar_sesion.php");
    exit;
}

// La compra solo se realiza al enviar el formulario.
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: carrito.php");
    exit;
}

$token = $_POST["token"] ?? "";

if (
    !is_string($token) ||
    empty($_SESSION["token_carrito"]) ||
    !hash_equals($_SESSION["token_carrito"], $token)
) {
    $_SESSION["mensaje_carrito"] = "Recarga el carrito e intenta nuevamente.";
    header("Location: carrito.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require_once "conexion.php";

$id_usuario = (int)$_SESSION["id_usuario"];
$mensaje_error = "No se pudo completar la compra. Intenta nuevamente.";

try {
    mysqli_begin_transaction($conexion);

    // Lee y bloquea los productos del carrito durante la compra.
    $consulta = mysqli_prepare(
        $conexion,
        "SELECT c.id_pastel, c.cantidad,
                p.nombre, p.precio, p.cantidad AS disponibles
         FROM carrito c
         INNER JOIN pasteles p ON c.id_pastel = p.id_pastel
         WHERE c.id_usuario = ?
         ORDER BY c.id_pastel
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($consulta, "i", $id_usuario);
    mysqli_stmt_execute($consulta);

    $resultado = mysqli_stmt_get_result($consulta);
    $productos = [];

    while ($producto = mysqli_fetch_assoc($resultado)) {
        $productos[] = $producto;
    }

    mysqli_stmt_close($consulta);

    if (count($productos) == 0) {
        $mensaje_error = "Tu carrito está vacío.";
        throw new Exception("Carrito vacío.");
    }

    // Comprueba las existencias antes de registrar la compra.
    foreach ($productos as $producto) {
        if (
            (int)$producto["cantidad"] <= 0 ||
            (int)$producto["cantidad"] > (int)$producto["disponibles"]
        ) {
            $mensaje_error = "Revisa la cantidad de "
                           . $producto["nombre"]
                           . ": no hay suficientes existencias.";

            throw new Exception("Cantidad no disponible.");
        }
    }

    // Crea la compra. El total se calcula después con sus detalles.
    $consulta = mysqli_prepare(
        $conexion,
        "INSERT INTO compras (id_usuario, fecha_compra, total)
         VALUES (?, NOW(), 0)"
    );

    mysqli_stmt_bind_param($consulta, "i", $id_usuario);
    mysqli_stmt_execute($consulta);

    $id_compra = mysqli_insert_id($conexion);
    mysqli_stmt_close($consulta);

    $detalle = mysqli_prepare(
        $conexion,
        "INSERT INTO detalle_compra
         (id_compra, id_pastel, cantidad, precio_unitario)
         VALUES (?, ?, ?, ?)"
    );

    $inventario = mysqli_prepare(
        $conexion,
        "UPDATE pasteles
         SET cantidad = cantidad - ?
         WHERE id_pastel = ? AND cantidad >= ?"
    );

    foreach ($productos as $producto) {
        $id_pastel = (int)$producto["id_pastel"];
        $cantidad = (int)$producto["cantidad"];
        $precio = $producto["precio"];

        // Guarda el precio que tenía el producto al comprar.
        mysqli_stmt_bind_param(
            $detalle,
            "iiis",
            $id_compra,
            $id_pastel,
            $cantidad,
            $precio
        );

        mysqli_stmt_execute($detalle);

        // Descuenta las unidades vendidas.
        mysqli_stmt_bind_param(
            $inventario,
            "iii",
            $cantidad,
            $id_pastel,
            $cantidad
        );

        mysqli_stmt_execute($inventario);

        if (mysqli_stmt_affected_rows($inventario) != 1) {
            throw new Exception("No se pudo actualizar el inventario.");
        }
    }

    mysqli_stmt_close($detalle);
    mysqli_stmt_close($inventario);

    // MySQL calcula el total usando los precios DECIMAL guardados.
    $consulta = mysqli_prepare(
        $conexion,
        "UPDATE compras
         SET total = (
             SELECT SUM(cantidad * precio_unitario)
             FROM detalle_compra
             WHERE id_compra = ?
         )
         WHERE id_compra = ?"
    );

    mysqli_stmt_bind_param($consulta, "ii", $id_compra, $id_compra);
    mysqli_stmt_execute($consulta);
    mysqli_stmt_close($consulta);

    // Vacía únicamente el carrito de este usuario.
    $consulta = mysqli_prepare(
        $conexion,
        "DELETE FROM carrito WHERE id_usuario = ?"
    );

    mysqli_stmt_bind_param($consulta, "i", $id_usuario);
    mysqli_stmt_execute($consulta);
    mysqli_stmt_close($consulta);

    mysqli_commit($conexion);

    $_SESSION["mensaje_carrito"] =
        "¡Compra registrada! Tu número de compra es " . $id_compra . ".";

} catch (Throwable $error) {
    mysqli_rollback($conexion);
    error_log($error->getMessage());

    $_SESSION["mensaje_carrito"] = $mensaje_error;
}

header("Location: carrito.php");
exit;