<?php
session_start();

// Comprueba que el usuario haya iniciado sesión.
if (!isset($_SESSION["id_usuario"])) {
    header("Location: iniciar_sesion.php");
    exit;
}

// Solo permite entrar al administrador.
if (($_SESSION["rol"] ?? "") != "admin") {
    http_response_code(403);
    exit("Solo el administrador puede entrar a esta página");
}


require_once "conexion.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$mensaje = $_SESSION["mensaje_admin"] ?? "";
unset($_SESSION["mensaje_admin"]);

// Identifica el formulario de esta sesión.
if (empty($_SESSION["token_admin"])) {
    $_SESSION["token_admin"] = bin2hex(random_bytes(32));
}

// Guarda un producto al enviar el formulario.
if (
    $_SERVER["REQUEST_METHOD"] == "POST" &&
    ($_POST["accion"] ?? "") != "modificar"
) {

    $token = $_POST["token"] ?? "";

    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $precio = trim($_POST["precio"] ?? "");
    $fabricante = trim($_POST["fabricante"] ?? "");
    $origen = trim($_POST["origen"] ?? "");
    $categoria = trim($_POST["categoria"] ?? "");

    $cantidad = filter_var(
        $_POST["cantidad"] ?? "",
        FILTER_VALIDATE_INT,
        ["options" => [
            "min_range" => 0,
            "max_range" => 2147483647
        ]]
    );

    if (!is_string($token)
        || !hash_equals($_SESSION["token_admin"], $token)) {

        $mensaje = "Recarga la página e intenta nuevamente.";

    } elseif (
        $nombre == "" || $descripcion == "" ||
        $fabricante == "" || $origen == "" || $categoria == ""
    ) {
        $mensaje = "Completa todos los datos del producto.";

    } elseif (
        strlen($nombre) > 100 ||
        strlen($descripcion) > 60000 ||
        strlen($fabricante) > 100 ||
        strlen($origen) > 100 ||
        strlen($categoria) > 50
    ) {
        $mensaje = "Uno de los textos es demasiado largo.";

    } elseif (
        !preg_match('/^\d{1,8}(\.\d{1,2})?$/', $precio) ||
        (float)$precio <= 0
    ) {
        $mensaje = "Escribe un precio mayor que cero con máximo dos decimales.";

    } elseif ($cantidad === false) {
        $mensaje = "Las existencias deben ser un número entero desde cero.";

    } elseif (
        !isset($_FILES["foto"]) ||
        $_FILES["foto"]["error"] != UPLOAD_ERR_OK
    ) {
        $mensaje = "Selecciona una fotografía válida.";

    } else {
        $ruta = $_FILES["foto"]["tmp_name"];

        if (!is_uploaded_file($ruta)) {
            $mensaje = "No se pudo recibir la fotografía.";

        } elseif (filesize($ruta) > 1048576) {
            $mensaje = "La fotografía debe pesar máximo 1 MB.";

        } else {
            $tipo_imagen = new finfo(FILEINFO_MIME_TYPE);
            $tipo = $tipo_imagen->file($ruta);

            if (
                !in_array($tipo, ["image/jpeg", "image/png"], true) ||
                getimagesize($ruta) === false
            ) {
                $mensaje = "La fotografía debe ser una imagen JPG o PNG.";

            } else {
                $foto = file_get_contents($ruta);

                if ($foto === false) {
                    $mensaje = "No se pudo leer la fotografía.";

                } else {
                    try {
                        $consulta = mysqli_prepare(
                            $conexion,
                            "INSERT INTO pasteles
                            (nombre, descripcion, foto, precio, cantidad,
                             fabricante, origen, categoria)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                        );

                        mysqli_stmt_bind_param(
                            $consulta,
                            "ssssisss",
                            $nombre,
                            $descripcion,
                            $foto,
                            $precio,
                            $cantidad,
                            $fabricante,
                            $origen,
                            $categoria
                        );

                        mysqli_stmt_execute($consulta);
                        mysqli_stmt_close($consulta);

                        $_SESSION["mensaje_admin"] =
                            "¡Producto registrado correctamente!";

                        // Evita repetir el registro al actualizar la página.
                        header("Location: administracion.php?opcion=agregar");
                        exit;

                    } catch (mysqli_sql_exception $error) {
                        error_log($error->getMessage());

                        $mensaje =
                            "No se pudo registrar el producto. Intenta nuevamente.";
                    }
                }
            }
        }
    }
}
// Guarda los cambios de un producto existente.
if (
    $_SERVER["REQUEST_METHOD"] == "POST" &&
    ($_POST["accion"] ?? "") == "modificar"
) {
    $token = $_POST["token"] ?? "";

    $id_pastel = filter_var(
        $_POST["id_pastel"] ?? "",
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $precio = trim($_POST["precio"] ?? "");
    $categoria = trim($_POST["categoria"] ?? "");

    $cantidad = filter_var(
        $_POST["cantidad"] ?? "",
        FILTER_VALIDATE_INT,
        ["options" => [
            "min_range" => 0,
            "max_range" => 2147483647
        ]]
    );

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["token_admin"], $token)
    ) {
        $mensaje = "Recarga la página e intenta nuevamente.";

    } elseif ($id_pastel === false) {
        $mensaje = "Selecciona un producto válido.";

    } elseif (
        $nombre == "" || strlen($nombre) > 100 ||
        $descripcion == "" || strlen($descripcion) > 60000 ||
        $categoria == "" || strlen($categoria) > 50
    ) {
        $mensaje = "Revisa el nombre, la descripción y la categoría.";

    } elseif (
        !preg_match('/^\d{1,8}(\.\d{1,2})?$/', $precio) ||
        (float)$precio <= 0
    ) {
        $mensaje = "Escribe un precio mayor que cero con máximo dos decimales.";

    } elseif ($cantidad === false) {
        $mensaje = "Las existencias deben ser un número entero desde cero.";

    } else {
        try {
            // Comprueba que el producto todavía exista.
            $consulta = mysqli_prepare(
                $conexion,
                "SELECT id_pastel FROM pasteles WHERE id_pastel = ?"
            );

            mysqli_stmt_bind_param($consulta, "i", $id_pastel);
            mysqli_stmt_execute($consulta);

            $resultado_producto = mysqli_stmt_get_result($consulta);
            $existe = mysqli_fetch_assoc($resultado_producto);

            mysqli_stmt_close($consulta);

            if (!$existe) {
                $mensaje = "El producto ya no existe.";

            } else {
                $consulta = mysqli_prepare(
                    $conexion,
                    "UPDATE pasteles
                     SET nombre = ?, descripcion = ?, precio = ?,
                         cantidad = ?, categoria = ?
                     WHERE id_pastel = ?"
                );

                mysqli_stmt_bind_param(
                    $consulta,
                    "sssisi",
                    $nombre,
                    $descripcion,
                    $precio,
                    $cantidad,
                    $categoria,
                    $id_pastel
                );

                mysqli_stmt_execute($consulta);
                mysqli_stmt_close($consulta);

                $_SESSION["mensaje_admin"] =
                    "¡Los datos del producto se guardaron correctamente!";

                header("Location: administracion.php?opcion=modificar");
                exit;
            }

        } catch (mysqli_sql_exception $error) {
            error_log($error->getMessage());

            $mensaje = "No se pudo modificar el producto. Intenta nuevamente.";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dulce Michi - Administración</title>

    <link rel="stylesheet"
          href="https://bootswatch.com/5/minty/bootstrap.min.css">
</head>

<body>

    <nav class="navbar bg-primary" data-bs-theme="dark">
        <div class="container">

            <a class="navbar-brand" href="index.php">
                Dulce Michi
            </a>

            <div class="navbar-nav flex-row flex-wrap gap-3">
                <a class="nav-link" href="index.php">Inicio</a>
                <a class="nav-link" href="catalogo.php">Catálogo</a>
                <a class="nav-link" href="carrito.php">Carrito</a>
                <a class="nav-link" href="mi_cuenta.php">Cuenta</a>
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

                <a class="nav-link active"
                   href="administracion.php">
                    Administración
                </a>
            </div>

        </div>
    </nav>

    <main class="container py-5">

        <h1>Administración</h1>

        <p class="lead">
            Aquí puedes administrar los productos y revisar los pedidos.
        </p>

        <div class="d-flex flex-wrap gap-3 mt-4">

           <a href="administracion.php?opcion=agregar"
            class="btn btn-primary">
             Agregar producto
            </a>

           <a href="administracion.php?opcion=modificar"
            class="btn btn-secondary">
             Modificar productos
            </a>

            <a href="historial_pedidos.php"
               class="btn btn-outline-primary">
                Historial de pedidos
            </a>

        </div>

        <?php if ($mensaje != "") { ?>
    <div class="alert alert-info mt-4">
        <?php
        echo htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8");
        ?>
    </div>
<?php } ?>

<?php if (($_GET["opcion"] ?? "") == "agregar") { ?>

    <hr class="my-4">

    <h2 class="h4">Agregar producto</h2>

    <form action="administracion.php?opcion=agregar"
          method="post"
          enctype="multipart/form-data">

        <input type="hidden"
               name="token"
               value="<?php echo $_SESSION["token_admin"]; ?>">

        <div class="row g-3">

            <div class="col-md-6">
                <label for="nombre" class="form-label">
                    Nombre del producto
                </label>

                <input type="text" class="form-control"
                       id="nombre" name="nombre"
                       maxlength="100" required>
            </div>

            <div class="col-md-6">
                <label for="categoria" class="form-label">
                    Categoría
                </label>

                <input type="text" class="form-control"
                       id="categoria" name="categoria"
                       maxlength="50"
                       placeholder="Por ejemplo: Panadería"
                       required>
            </div>

            <div class="col-12">
                <label for="descripcion" class="form-label">
                    Descripción y presentación
                </label>

                <textarea class="form-control"
                          id="descripcion" name="descripcion"
                          rows="3"
                          placeholder="Describe el producto e indica si se vende por pieza o por caja."
                          required></textarea>
            </div>

            <div class="col-md-6">
                <label for="precio" class="form-label">
                    Precio en MXN
                </label>

                <input type="number" class="form-control"
                       id="precio" name="precio"
                       min="0.01" max="99999999.99"
                       step="0.01" required>
            </div>

            <div class="col-md-6">
                <label for="cantidad" class="form-label">
                    Existencias disponibles
                </label>

                <input type="number" class="form-control"
                       id="cantidad" name="cantidad"
                       min="0" max="2147483647"
                       step="1" required>
            </div>

            <div class="col-md-6">
                <label for="fabricante" class="form-label">
                    Fabricante
                </label>

                <input type="text" class="form-control"
                       id="fabricante" name="fabricante"
                       value="Dulce Michi"
                       maxlength="100" required>
            </div>

            <div class="col-md-6">
                <label for="origen" class="form-label">
                    Origen
                </label>

                <input type="text" class="form-control"
                       id="origen" name="origen"
                       value="Ciudad de México, México"
                       maxlength="100" required>
            </div>

            <div class="col-12">
                <label for="foto" class="form-label">
                    Fotografía JPG o PNG, máximo 1 MB
                </label>

                <input type="file" class="form-control"
                       id="foto" name="foto"
                       accept="image/jpeg,image/png"
                       required>
            </div>

        </div>

        <button type="submit" class="btn btn-primary mt-4">
            Guardar producto
        </button>

        <a href="administracion.php"
           class="btn btn-secondary mt-4">
            Cancelar
        </a>

       </form>

<?php } ?>

<?php if (($_GET["opcion"] ?? "") == "modificar") { ?>

    <hr class="my-4">

    <h2 class="h4">Modificar productos</h2>

    <?php
    $lista = mysqli_query(
        $conexion,
        "SELECT id_pastel, nombre FROM pasteles ORDER BY nombre"
    );

    $id_seleccionado = filter_var(
        $_GET["id_pastel"] ?? "",
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );
    ?>

    <form action="administracion.php" method="get" class="mb-4">

        <input type="hidden" name="opcion" value="modificar">

        <label for="producto" class="form-label">
            Selecciona el producto
        </label>

        <select class="form-select"
                id="producto" name="id_pastel" required>

            <option value="">Selecciona una opción</option>

            <?php while ($fila = mysqli_fetch_assoc($lista)) { ?>

                <option
                    value="<?php echo (int)$fila["id_pastel"]; ?>"
                    <?php
                    if ($id_seleccionado == $fila["id_pastel"]) {
                        echo "selected";
                    }
                    ?>>

                    <?php
                    echo htmlspecialchars(
                        $fila["nombre"],
                        ENT_QUOTES,
                        "UTF-8"
                    );
                    ?>

                </option>

            <?php } ?>

        </select>

        <button type="submit" class="btn btn-primary mt-3">
            Mostrar datos
        </button>

    </form>

    <?php
    $producto_editar = null;

    if ($id_seleccionado !== false) {

        $consulta = mysqli_prepare(
            $conexion,
            "SELECT id_pastel, nombre, descripcion, precio,
                    cantidad, categoria
             FROM pasteles WHERE id_pastel = ?"
        );

        mysqli_stmt_bind_param($consulta, "i", $id_seleccionado);
        mysqli_stmt_execute($consulta);

        $resultado_producto = mysqli_stmt_get_result($consulta);
        $producto_editar = mysqli_fetch_assoc($resultado_producto);

        mysqli_stmt_close($consulta);
    }
    ?>

    <?php if ($producto_editar) { ?>

        <form
            action="administracion.php?opcion=modificar&amp;id_pastel=<?php
                echo (int)$producto_editar["id_pastel"];
            ?>"
            method="post">

            <input type="hidden" name="accion" value="modificar">

            <input type="hidden"
                   name="token"
                   value="<?php echo $_SESSION["token_admin"]; ?>">

            <input type="hidden"
                   name="id_pastel"
                   value="<?php echo (int)$producto_editar["id_pastel"]; ?>">

            <div class="mb-3">

                <label for="editar_nombre" class="form-label">
                    Nombre
                </label>

                <input type="text"
                       class="form-control"
                       id="editar_nombre"
                       name="nombre"
                       maxlength="100"
                       value="<?php echo htmlspecialchars(
                           $producto_editar["nombre"],
                           ENT_QUOTES,
                           "UTF-8"
                       ); ?>"
                       required>

            </div>

            <div class="mb-3">

                <label for="editar_descripcion" class="form-label">
                    Descripción y presentación
                </label>

                <textarea class="form-control"
                          id="editar_descripcion"
                          name="descripcion"
                          rows="3"
                          required><?php
                    echo htmlspecialchars(
                        $producto_editar["descripcion"],
                        ENT_QUOTES,
                        "UTF-8"
                    );
                ?></textarea>

            </div>

            <div class="row g-3">

                <div class="col-md-6">

                    <label for="editar_precio" class="form-label">
                        Precio en MXN
                    </label>

                    <input type="number"
                           class="form-control"
                           id="editar_precio"
                           name="precio"
                           min="0.01"
                           max="99999999.99"
                           step="0.01"
                           value="<?php echo htmlspecialchars(
                               $producto_editar["precio"],
                               ENT_QUOTES,
                               "UTF-8"
                           ); ?>"
                           required>

                </div>

                <div class="col-md-6">

                    <label for="editar_cantidad" class="form-label">
                        Existencias disponibles
                    </label>

                    <input type="number"
                           class="form-control"
                           id="editar_cantidad"
                           name="cantidad"
                           min="0"
                           max="2147483647"
                           step="1"
                           value="<?php
                               echo (int)$producto_editar["cantidad"];
                           ?>"
                           required>

                </div>

                <div class="col-12">

                    <label for="editar_categoria" class="form-label">
                        Categoría
                    </label>

                    <input type="text"
                           class="form-control"
                           id="editar_categoria"
                           name="categoria"
                           maxlength="50"
                           value="<?php echo htmlspecialchars(
                               $producto_editar["categoria"],
                               ENT_QUOTES,
                               "UTF-8"
                           ); ?>"
                           required>

                </div>

            </div>

            <p class="small text-muted mt-3">
                La fotografía, el fabricante y el origen se conservan.
            </p>

            <button type="submit" class="btn btn-primary">
                Guardar cambios
            </button>

            <a href="administracion.php" class="btn btn-secondary">
                Cancelar
            </a>

        </form>

    <?php } elseif ($id_seleccionado !== false) { ?>

        <p>El producto seleccionado no existe.</p>

    <?php } ?>

<?php } ?>

    </main>

</body>
</html>