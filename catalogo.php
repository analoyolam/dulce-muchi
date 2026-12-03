<?php
session_start();
require_once "conexion.php";

if (empty($_SESSION["token_carrito"])) {
    $_SESSION["token_carrito"] = bin2hex(random_bytes(32));
}

$sql = "SELECT id_pastel, nombre, descripcion, foto,
               precio, cantidad, fabricante, origen, categoria
        FROM pasteles
        ORDER BY categoria, nombre";

$resultado = mysqli_query($conexion, $sql);
$categoria_actual = "";
$tipo_imagen = new finfo(FILEINFO_MIME_TYPE);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dulce Michi - Catálogo</title>

    <link
        rel="stylesheet"
        href="https://bootswatch.com/5/minty/bootstrap.min.css">
</head>

<body>
    <nav class="navbar bg-primary" data-bs-theme="dark">
        <div class="container d-flex flex-wrap gap-2">
            <a class="navbar-brand" href="index.php">Dulce Michi</a>

            <div class="d-flex flex-wrap gap-3">
                <a class="nav-link text-white" href="index.php">
                    Inicio
                </a>

                <a class="nav-link text-white"
                   href="catalogo.php"
                   aria-current="page">
                    Catálogo
                </a>

                <a class="nav-link text-white" href="carrito.php">
                    Carrito
                </a>

                <a class="nav-link text-white" href="mi_cuenta.php">
                    Cuenta
                </a>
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
                       href="registrar_producto.php">
                        Registrar producto
                    </a>
                <?php } ?>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <h1>Nuestros productos </h1>
        <p class="lead"></p>

        <?php if (mysqli_num_rows($resultado) == 0) { ?>
            <div class="alert alert-info">
                Todavía no hay productos registrados en la base de datos
            </div>
        <?php } ?>

        <div class="row g-4">
            <?php while ($producto = mysqli_fetch_assoc($resultado)) { ?>

                <?php
                if ($categoria_actual != $producto["categoria"]) {
                    $categoria_actual = $producto["categoria"];
                ?>
                    <div class="col-12">
                        <h2 class="mt-4">
                            <?php
                            echo htmlspecialchars(
                                $categoria_actual,
                                ENT_QUOTES,
                                "UTF-8"
                            );
                            ?>
                        </h2>
                    </div>
                <?php } ?>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card h-100">

                        <?php
                        $foto = $producto["foto"];
                        $tipo = $tipo_imagen->buffer($foto);
                        ?>

                        <?php if (
                            $tipo == "image/jpeg" ||
                            $tipo == "image/png"
                        ) { ?>
                            <img
                                src="data:<?php echo $tipo; ?>;base64,<?php
                                echo base64_encode($foto);
                                ?>"
                                class="card-img-top img-fluid"
                                style="height: 240px; object-fit: contain;"
                                alt="<?php
                                echo htmlspecialchars(
                                    $producto["nombre"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                );
                                ?>"
                                loading="lazy">
                        <?php } ?>

                        <div class="card-body d-flex flex-column">
                            <h3 class="h5 card-title">
                                <?php
                                echo htmlspecialchars(
                                    $producto["nombre"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                );
                                ?>
                            </h3>

                            <p class="card-text">
                                <?php
                                echo htmlspecialchars(
                                    $producto["descripcion"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                );
                                ?>
                            </p>

                            <p class="h5">
                                $<?php
                                echo number_format(
                                    (float)$producto["precio"],
                                    2
                                );
                                ?> MXN
                            </p>

                            <p class="small text-muted">
                                Fabricante:
                                <?php
                                echo htmlspecialchars(
                                    $producto["fabricante"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                );
                                ?>
                                <br>

                                Origen:
                                <?php
                                echo htmlspecialchars(
                                    $producto["origen"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                );
                                ?>
                                <br>

                                Disponibles:
                                <?php echo (int)$producto["cantidad"]; ?>
                            </p>

                            <?php if ($producto["cantidad"] <= 0) { ?>

    <p>Agotado</p>

<?php } elseif (isset($_SESSION["id_usuario"])) { ?>

    <form action="carrito.php" method="post" class="mt-auto">
        <input
            type="hidden"
            name="token"
            value="<?php echo $_SESSION["token_carrito"]; ?>">

        <input
            type="hidden"
            name="id_pastel"
            value="<?php echo (int)$producto["id_pastel"]; ?>">

        <button type="submit" class="btn btn-secondary">
            Agregar al carrito
        </button>
    </form>

<?php } else { ?>

    <a href="iniciar_sesion.php" class="btn btn-secondary mt-auto">
        Inicia sesión para comprar
    </a>

<?php } ?>

                        </div>
                    </div>
                </div>

            <?php } ?>
        </div>
    </main>
</body>
</html>