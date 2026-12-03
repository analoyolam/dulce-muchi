<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: iniciar_sesion.php");
    exit;
}

require_once "conexion.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$id_usuario = (int)$_SESSION["id_usuario"];

if (empty($_SESSION["token_carrito"])) {
    $_SESSION["token_carrito"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $token = $_POST["token"] ?? "";

    $id_pastel = filter_var(
        $_POST["id_pastel"] ?? "",
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["token_carrito"], $token)
    ) {
        $_SESSION["mensaje_carrito"] = "Recarga el catálogo e intenta nuevamente.";
    } elseif ($id_pastel === false) {
        $_SESSION["mensaje_carrito"] = "Selecciona un producto válido.";
    } else {
        try {
            mysqli_begin_transaction($conexion);

            // Bloquea el producto mientras se revisa y guarda la cantidad.
            $consulta = mysqli_prepare(
                $conexion,
                "SELECT cantidad FROM pasteles
                 WHERE id_pastel = ? FOR UPDATE"
            );

            mysqli_stmt_bind_param($consulta, "i", $id_pastel);
            mysqli_stmt_execute($consulta);

            $resultado = mysqli_stmt_get_result($consulta);
            $pastel = mysqli_fetch_assoc($resultado);
            mysqli_stmt_close($consulta);

            if (!$pastel) {
                throw new Exception("El producto ya no existe.");
            }

            $consulta = mysqli_prepare(
                $conexion,
                "SELECT id_carrito, cantidad FROM carrito
                 WHERE id_usuario = ? AND id_pastel = ?"
            );

            mysqli_stmt_bind_param(
                $consulta, "ii", $id_usuario, $id_pastel
            );

            mysqli_stmt_execute($consulta);
            $resultado = mysqli_stmt_get_result($consulta);
            $producto_carrito = mysqli_fetch_assoc($resultado);
            mysqli_stmt_close($consulta);

            $cantidad = 1;

            if ($producto_carrito) {
                $cantidad = (int)$producto_carrito["cantidad"] + 1;
            }

            if ($cantidad > (int)$pastel["cantidad"]) {
                mysqli_rollback($conexion);

                $_SESSION["mensaje_carrito"] =
                    "No puedes agregar más unidades que las disponibles.";
            } else {
                if ($producto_carrito) {
                    $consulta = mysqli_prepare(
                        $conexion,
                        "UPDATE carrito SET cantidad = ?
                         WHERE id_usuario = ? AND id_pastel = ?"
                    );

                    mysqli_stmt_bind_param(
                        $consulta,
                        "iii",
                        $cantidad,
                        $id_usuario,
                        $id_pastel
                    );
                } else {
                    $consulta = mysqli_prepare(
                        $conexion,
                        "INSERT INTO carrito
                         (id_usuario, id_pastel, cantidad)
                         VALUES (?, ?, ?)"
                    );

                    mysqli_stmt_bind_param(
                        $consulta,
                        "iii",
                        $id_usuario,
                        $id_pastel,
                        $cantidad
                    );
                }

                mysqli_stmt_execute($consulta);
                mysqli_stmt_close($consulta);
                mysqli_commit($conexion);

                $_SESSION["mensaje_carrito"] = "Producto agregado al carrito.";
            }
        } catch (Throwable $error) {
            mysqli_rollback($conexion);
            error_log($error->getMessage());

            $_SESSION["mensaje_carrito"] =
                "No se pudo agregar el producto. Intenta nuevamente.";
        }
    }

    // Evita agregar otra unidad al actualizar la página.
    header("Location: carrito.php");
    exit;
}

$mensaje = $_SESSION["mensaje_carrito"] ?? "";
unset($_SESSION["mensaje_carrito"]);

$consulta = mysqli_prepare(
    $conexion,
    "SELECT c.id_carrito, p.nombre, p.precio, c.cantidad,
        p.cantidad AS disponibles,
        p.precio * c.cantidad AS subtotal
 FROM carrito c
 INNER JOIN pasteles p ON c.id_pastel = p.id_pastel
 WHERE c.id_usuario = ?
 ORDER BY p.nombre"
);

mysqli_stmt_bind_param($consulta, "i", $id_usuario);
mysqli_stmt_execute($consulta);
$resultado = mysqli_stmt_get_result($consulta);

$total = 0;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dulce Michi - Carrito</title>

    <link
        rel="stylesheet"
        href="https://bootswatch.com/5/minty/bootstrap.min.css">
</head>

<body>
    <nav class="navbar bg-primary" data-bs-theme="dark">
        <div class="container d-flex flex-wrap gap-2">
            <a class="navbar-brand" href="index.php">Dulce Michi</a>

            <div class="d-flex flex-wrap gap-3">
                <a class="nav-link text-white" href="index.php">Inicio</a>
                <a class="nav-link text-white" href="catalogo.php">Catálogo</a>
                <a class="nav-link text-white"
                   href="carrito.php"
                   aria-current="page">Carrito</a>
                <a class="nav-link text-white" href="mi_cuenta.php">Cuenta</a>
                <?php if (isset($_SESSION["id_usuario"])) { ?>

    <?php
    if (empty($_SESSION["token_salida"])) {
        $_SESSION["token_salida"] = bin2hex(random_bytes(32));
    }
    ?>

    <form action="cerrar_sesion.php" method="post" class="m-0">

        <input type="hidden"
               name="token"
               value="<?php echo $_SESSION["token_salida"]; ?>">

        <button type="submit"
                class="nav-link border-0 bg-transparent">
            Cerrar sesión
        </button>

    </form>

<?php } ?>

                <?php if (($_SESSION["rol"] ?? "") == "admin") { ?>
                    <a class="nav-link text-white"
                       href="registrar_producto.php">Registrar producto</a>
                <?php } ?>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <h1>Mi carrito</h1>

        <?php if ($mensaje != "") { ?>
            <div class="alert alert-info">
                <?php echo htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8"); ?>
            </div>
        <?php } ?>

        <?php if (mysqli_num_rows($resultado) == 0) { ?>

            <p>Tu carrito está vacío.</p>

        <?php } else { ?>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Precio</th>
                            <th>Cantidad</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php while ($producto = mysqli_fetch_assoc($resultado)) {
                            $total += (float)$producto["subtotal"];
                        ?>
                            <tr>
                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $producto["nombre"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );
                                    ?>
                                </td>

                                <td>
                                    $<?php echo number_format((float)$producto["precio"], 2); ?>
                                </td>

                                <td>
    <form action="modificar_carrito.php" method="post">
        <input
            type="hidden"
            name="token"
            value="<?php echo $_SESSION["token_carrito"]; ?>">

        <input
            type="hidden"
            name="id_carrito"
            value="<?php echo (int)$producto["id_carrito"]; ?>">

        <label
            for="cantidad_<?php echo (int)$producto["id_carrito"]; ?>"
            class="visually-hidden">
            Cantidad
        </label>

        <input
            type="number"
            id="cantidad_<?php echo (int)$producto["id_carrito"]; ?>"
            name="cantidad"
            class="form-control mb-2"
            style="width: 90px;"
            min="1"
            step="1"
            value="<?php echo (int)$producto["cantidad"]; ?>"
            required>

        <button
            type="submit"
            name="accion"
            value="actualizar"
            class="btn btn-primary btn-sm">
            Actualizar
        </button>

        <button
            type="submit"
            name="accion"
            value="eliminar"
            class="btn btn-outline-danger btn-sm"
            formnovalidate>
            Eliminar
        </button>
    </form>
</td>

                                <td>
                                    $<?php echo number_format((float)$producto["subtotal"], 2); ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <p class="h4">
                Total: $<?php echo number_format($total, 2); ?> MXN
            </p>

            <form action="finalizar_compra.php" method="post" class="mb-3">
    <input
        type="hidden"
        name="token"
        value="<?php echo $_SESSION["token_carrito"]; ?>">

    <button type="submit" class="btn btn-primary">
        Finalizar compra
    </button>
</form>

        <?php } ?>

        <a href="catalogo.php" class="btn btn-secondary">
            Seguir comprando
        </a>
    </main>
</body>
</html>
