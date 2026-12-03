<?php
session_start();

// Revisa que haya una sesión.
if (!isset($_SESSION["id_usuario"])) {
    header("Location: iniciar_sesion.php");
    exit;
}

// El historial completo es exclusivo del administrador.
if (($_SESSION["rol"] ?? "") != "admin") {
    http_response_code(403);
    exit("Solo el administrador puede consultar los pedidos.");
}

require_once "conexion.php";

// Consulta las compras y el nombre del cliente.
$consulta = mysqli_query(
    $conexion,
    "SELECT c.id_compra, u.nombre, c.fecha_compra, c.total
     FROM compras c
     INNER JOIN usuarios u ON c.id_usuario = u.id_usuario
     ORDER BY c.id_compra DESC"
);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dulce Michi - Historial de pedidos</title>

    <link rel="stylesheet"
          href="https://bootswatch.com/5/minty/bootstrap.min.css">
</head>

<body>

    <nav class="navbar bg-primary" data-bs-theme="dark">
        <div class="container flex-wrap gap-2">

            <a class="navbar-brand" href="index.php">
                Dulce Michi
            </a>

            <div class="navbar-nav flex-row flex-wrap gap-3">
                <a class="nav-link" href="index.php">Inicio</a>
                <a class="nav-link" href="catalogo.php">Catálogo</a>
                <a class="nav-link" href="carrito.php">Carrito</a>
                <a class="nav-link" href="mi_cuenta.php">Cuenta</a>

                <a class="nav-link" href="administracion.php">
                    Administración
                </a>

                <a class="nav-link" href="administracion.php">
    Administración
</a>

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

</div>
            </div>

        </div>
    </nav>

    <main class="container py-5">

        <h1>Historial de pedidos</h1>

        <p class="lead">
            Aquí puedes consultar las compras registradas en la tienda.
        </p>

        <?php if (mysqli_num_rows($consulta) == 0) { ?>

            <div class="alert alert-info">
                Todavía no hay pedidos registrados.
            </div>

        <?php } else { ?>

            <div class="table-responsive">

                <table class="table table-striped align-middle">

                    <thead>
                        <tr>
                            <th>Número de compra</th>
                            <th>Cliente</th>
                            <th>Fecha</th>
                            <th>Total</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php
                        while ($compra = mysqli_fetch_assoc($consulta)) {
                        ?>

                            <tr>
                                <td>
                                    <?php echo (int)$compra["id_compra"]; ?>
                                </td>

                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $compra["nombre"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $compra["fecha_compra"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    );
                                    ?>
                                </td>

                                <td>
                                    $<?php
                                    echo number_format(
                                        (float)$compra["total"],
                                        2
                                    );
                                    ?> MXN
                                </td>
                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

        <?php } ?>

        <a href="administracion.php" class="btn btn-secondary mt-3">
            Volver a administración
        </a>

    </main>

</body>
</html>