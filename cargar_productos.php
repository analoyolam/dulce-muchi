<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: iniciar_sesion.php");
    exit;
}

if (($_SESSION["rol"] ?? "") != "admin") {
    http_response_code(403);
    exit("Solo el administrador puede cargar productos.");
}

require_once "conexion.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (empty($_SESSION["token_carga"])) {
    $_SESSION["token_carga"] = bin2hex(random_bytes(32));
}

// Nombre, descripción, precio, categoría y archivo.
// Cada producto empieza con 10 unidades de venta disponibles.
$productos = [
    [
        "Pastel de zanahoria",
        "Pastel de zanahoria con cobertura de queso crema. Pastel completo.",
        "450.00", "Pasteles y tartas", "pastel_zanahoria.jpg"
    ],
    [
        "Cheesecake",
        "Pastel de queso con base de galleta. Pastel completo.",
        "480.00", "Pasteles y tartas", "cheesecake.jpg"
    ],
    [
        "Tarta de frutas",
        "Tarta con crema y frutas variadas. Tarta completa.",
        "460.00", "Pasteles y tartas", "tarta_frutas.jpg"
    ],
    [
        "Pastel tres leches",
        "Bizcocho bañado en tres leches con cobertura cremosa. Pastel completo.",
        "450.00", "Pasteles y tartas", "tres_leches.jpg"
    ],
    [
        "Pastel de Oreo",
        "Pastel con crema y galletas de chocolate. Pastel completo.",
        "480.00", "Pasteles y tartas", "pastel_oreo.jpg"
    ],
    [
        "Pastel red velvet",
        "Pastel red velvet con cobertura de queso crema. Pastel completo.",
        "500.00", "Pasteles y tartas", "pastel_redvelvet.jpg"
    ],
    [
        "Pay de limón",
        "Pay de limón con base de galleta. Pay completo.",
        "400.00", "Pasteles y tartas", "pie_limon.jpg"
    ],
    [
        "Pay de manzana",
        "Pay con relleno de manzana y un toque de canela. Pay completo.",
        "420.00", "Pasteles y tartas", "pie_manzana.jpg"
    ],
    [
        "Cupcakes de chocolate",
        "Cupcakes de chocolate con cobertura cremosa. Caja de 10 piezas.",
        "300.00", "Cupcakes", "cupcake_chocolate.jpg"
    ],
    [
        "Cupcakes de vainilla",
        "Cupcakes de vainilla decorados con crema. Caja de 10 piezas.",
        "280.00", "Cupcakes", "cupcake_vainilla.jpg"
    ],
    [
        "Cupcakes de limón",
        "Cupcakes con sabor a limón y cobertura cremosa. Caja de 10 piezas.",
        "280.00", "Cupcakes", "cupcake_limon.jpg"
    ],
    [
        "Galleta con chispas",
        "Galleta con chispas de chocolate. Precio por pieza.",
        "25.00", "Galletas y dulces", "galletas_chispas.jpg"
    ],
    [
        "Galleta de gatito",
        "Galleta decorada con diseño de gatito. Precio por pieza.",
        "35.00", "Galletas y dulces", "galleta_gatito.jpg"
    ],
    [
        "Galleta navideña",
        "Galleta decorada con motivos navideños. Precio por pieza.",
        "35.00", "Galletas y dulces", "galleta_navidena.jpg"
    ],
    [
        "Macarons surtidos",
        "Macarons de diferentes sabores y colores. Caja de 6 piezas.",
        "150.00", "Galletas y dulces", "macarrones.jpg"
    ],
    [
        "Trufas de chocolate",
        "Trufas de chocolate en presentación para compartir. Caja de 6 piezas.",
        "120.00", "Galletas y dulces", "trufas.jpg"
    ],
    [
        "Brownie de chocolate",
        "Brownie de chocolate de textura suave. Porción individual.",
        "45.00", "Postres individuales", "brownie_chocolate.jpg"
    ],
    [
        "Flan individual",
        "Flan con cubierta de caramelo. Porción individual.",
        "45.00", "Postres individuales", "flan_individual.jpg"
    ],
    [
        "Tiramisú individual",
        "Postre de café con crema y cacao. Porción individual.",
        "65.00", "Postres individuales", "tiramisu_individual.jpg"
    ],
    [
        "Croissant de mantequilla",
        "Pan hojaldrado de mantequilla. Precio por pieza.",
        "40.00", "Panadería", "croissant.jpg"
    ],
    [
        "Croissant de matcha",
        "Croissant con preparación de matcha. Precio por pieza.",
        "60.00", "Panadería", "croissant_matcha.jpg"
    ],
    [
        "Concha de vainilla",
        "Pan dulce con cubierta sabor vainilla. Precio por pieza.",
        "22.00", "Panadería", "concha_vainilla.jpg"
    ],
    [
        "Rol de canela",
        "Pan enrollado con relleno de canela. Precio por pieza.",
        "45.00", "Panadería", "rol_canela.jpg"
    ],
    [
        "Dona glaseada",
        "Dona con cubierta de glaseado dulce. Precio por pieza.",
        "25.00", "Panadería", "dona_glaseada.jpg"
    ],
    [
        "Dona de chocolate",
        "Dona con cubierta de chocolate. Precio por pieza.",
        "30.00", "Panadería", "dona_chocolate.jpg"
    ],
    [
        "Muffin gigante",
        "Muffin en presentación grande. Precio por pieza.",
        "45.00", "Panadería", "muffin_gigante.jpg"
    ],
    [
        "Oreja de hojaldre",
        "Pan de hojaldre crujiente con azúcar. Precio por pieza.",
        "25.00", "Panadería", "oreja.jpg"
    ],
    [
        "Pan de muerto",
        "Pan dulce tradicional con cubierta de azúcar. Pieza individual.",
        "40.00", "Panadería", "pan_de_muerto.jpg"
    ],
    [
        "Rosca de Reyes",
        "Rosca tradicional decorada. Rosca completa de tamaño mediano.",
        "380.00", "Panadería", "rosca_de_reyes.jpg"
    ],
    [
        "Panqué de naranja",
        "Panqué con sabor a naranja. Pieza completa de aproximadamente 25 cm.",
        "180.00", "Panqués", "panque_naranja.jpg"
    ]
];

$mensaje = "";
$correcto = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $token = $_POST["token"] ?? "";

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["token_carga"], $token)
    ) {
        $mensaje = "Recarga la página e intenta nuevamente.";
    } else {
        // Revisa todas las fotos antes de insertar.
        $faltantes = [];

        foreach ($productos as $producto) {
            $ruta = __DIR__ . "/imagenes/productos/" . $producto[4];

            if (!is_readable($ruta)) {
                $faltantes[] = $producto[4];
            }
        }

        if (count($faltantes) > 0) {
            $mensaje = "No se cargó nada. Revisa estos archivos: "
                     . implode(", ", $faltantes);
        } else {
            try {
                mysqli_begin_transaction($conexion);

                $buscar = mysqli_prepare(
                    $conexion,
                    "SELECT id_pastel FROM pasteles WHERE nombre = ?"
                );

                $insertar = mysqli_prepare(
                    $conexion,
                    "INSERT INTO pasteles
                    (nombre, descripcion, foto, precio, cantidad,
                     fabricante, origen, categoria)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );

                $nuevos = 0;
                $existentes = 0;

                foreach ($productos as $producto) {
                    $nombre = $producto[0];
                    $descripcion = $producto[1];
                    $precio = $producto[2];
                    $categoria = $producto[3];

                    mysqli_stmt_bind_param($buscar, "s", $nombre);
                    mysqli_stmt_execute($buscar);
                    mysqli_stmt_store_result($buscar);

                    $existe = mysqli_stmt_num_rows($buscar);
                    mysqli_stmt_free_result($buscar);

                    if ($existe > 0) {
                        $existentes++;
                        continue;
                    }

                    $ruta = __DIR__ . "/imagenes/productos/" . $producto[4];
                    $foto = file_get_contents($ruta);

                    if ($foto === false) {
                        throw new Exception("No se pudo leer una fotografía.");
                    }

                    $cantidad = 10;
                    $fabricante = "Dulce Michi";
                    $origen = "Ciudad de México, México";

                    mysqli_stmt_bind_param(
                        $insertar,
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

                    mysqli_stmt_execute($insertar);
                    $nuevos++;
                }

                mysqli_stmt_close($buscar);
                mysqli_stmt_close($insertar);
                mysqli_commit($conexion);

                $mensaje = "Carga terminada: $nuevos productos nuevos y "
                         . "$existentes productos que ya existían.";

                $correcto = true;
            } catch (Throwable $error) {
                mysqli_rollback($conexion);
                error_log($error->getMessage());

                $mensaje = "No se completó la carga. "
                         . "Se deshicieron las inserciones de este intento.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dulce Michi - Carga inicial</title>
    <link
        rel="stylesheet"
        href="https://bootswatch.com/5/minty/bootstrap.min.css">
</head>
<body>
    <main class="container py-5">
        <h1>Cargar catálogo inicial 🧁</h1>

        <p>
            Registra los 30 productos con sus fotografías.
            Los productos que ya existen con el mismo nombre se omiten.
        </p>

        <?php if ($mensaje != "") { ?>
            <div class="alert <?php echo $correcto ? 'alert-success' : 'alert-danger'; ?>">
                <?php echo htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8"); ?>
            </div>
        <?php } ?>

        <form method="post">
            <input
                type="hidden"
                name="token"
                value="<?php echo htmlspecialchars($_SESSION["token_carga"], ENT_QUOTES, 'UTF-8'); ?>">

            <button type="submit" class="btn btn-secondary">
                Cargar todos los productos
            </button>

            <a href="catalogo.php" class="btn btn-outline-primary">
                Ir al catálogo
            </a>
        </form>
    </main>
</body>
</html>