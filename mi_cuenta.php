<?php
session_start();

// Si no inició sesión, regresar al formulario
if (!isset($_SESSION["id_usuario"])) {
    header("Location: iniciar_sesion.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dulce Michi - Mi cuenta</title>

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
            <a class="nav-link active" href="mi_cuenta.php">Cuenta</a>

            <?php if (($_SESSION["rol"] ?? "") == "admin") { ?>
                <a class="nav-link" href="administracion.php">
                    Administración
                </a>
            <?php } ?>

            <?php
            if (empty($_SESSION["token_salida"])) {
                $_SESSION["token_salida"] = bin2hex(random_bytes(32));
            }
            ?>

            <form action="cerrar_sesion.php"
                  method="post"
                  class="m-0">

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
</nav>

    <main class="container py-5">
        <h1>
            ¡Hola,
            <?php echo htmlspecialchars(
                $_SESSION["nombre"],
                ENT_QUOTES,
                "UTF-8"
            ); ?>! 🐱
        </h1>

        <p class="lead">Has iniciado sesión en Dulce Michi.</p>

        <a href="index.php" class="btn btn-primary">Ir al inicio</a>
    </main>
</body>
</html>