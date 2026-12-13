<?php

// Incluimos la cabecera y la plantilla de la aplicación
include_once(dirname(__FILE__) . "/../../cabecera.php");

// Título de la página
$titulo = "Pruebas BD";

// Desactivo las excepciones de mysqli para controlar yo los errores
mysqli_report(MYSQLI_REPORT_OFF);

// ==========================================================
// CONTROLADOR
// ==========================================================

// Datos de conexión del archivo .env
$usuario = getenv("MYSQL_USER");
$contrasenia = getenv("MYSQL_PASSWORD");
$servidor = getenv("MYSQL_SERVIDOR");
$basedatos = getenv("MYSQL_DATABASE");

// Me conecto a la base de datos
$bd = mysqli_connect($servidor, $usuario, $contrasenia, $basedatos);

// Si no se ha podido conectar:
if (!$bd) {
    // Muestro una página de error y paro
    paginaError("No se ha podido conectar a la base de datos");
    exit;
}

// Uso utf8 para que salgan bien las tildes y la ñ
$bd->set_charset("utf8");

// Datos de la persona con valores por defecto
$datos = [
    "nombre" => "",
    "domicilio" => "",
    "edad" => 0
];

// Aquí guardo los errores del formulario
$errores = [];

// Cojo el id de la URL (o -1 si no viene)
$id = intval($_GET["id"] ?? -1);

// Si no se ha indicado el id:
if ($id == -1) {
    // Muestro una página de error y paro
    paginaError("No se ha indicado la persona");
    exit;
}

// Preparo la consulta para buscar la persona por su id
$sentencia = "select * from personas where id_persona=$id";

// Ejecuto la consulta
$consulta = mysqli_query($bd, $sentencia);

// Si la consulta ha fallado:
if (!$consulta) {
    // Muestro una página de error y paro
    paginaError("Se ha producido un error en base de datos");
    exit;
}

// Cojo la fila de la persona
$fila = $consulta->fetch_assoc();

// Si no existe la persona:
if (!$fila) {
    // Muestro una página de error y paro
    paginaError("No se encuentra la persona");
    exit;
}

// Guardo los datos de la persona para mostrarlos en el formulario
$datos = $fila;

// Si se ha pulsado el botón de modificar:
if (isset($_POST["mod"])) {
    // Empiezo con el nombre vacío
    $nombre = "";

    // Si llega el nombre:
    if (isset($_POST["nombre"])) {
        // Lo cojo quitando los espacios del principio y del final
        $nombre = mb_trim($_POST["nombre"]);
    }

    // Si el nombre está vacío o no es válido:
    if (!$nombre || !validaCadena($nombre, 10, $nombre)) {
        // Lo corto a 10 caracteres
        $nombre = mb_substr($nombre, 0, 10);
        // Guardo el error
        $errores["nombre"] = "El nombre no puede estar vacio ni tener 10 caracteres como maximo";
    }

    // Guardo el nombre nuevo para mostrarlo en el formulario
    $datos["nombre"] = $nombre;

    // Si no hay errores:
    if (!$errores) {

        // Preparo la consulta para cambiar el nombre en la base de datos
        $sentencia = "update personas set " .
            "   nombre='$nombre'" .
            "   where id_persona=$id";

        // Ejecuto la consulta
        $res = $bd->execute_query($sentencia);

        // Si ha fallado:
        if (!$res) {
            // Guardo el error
            $errores["general"] = "se ha producido un error en el almacenamiento";
        } else {
            // Voy a la página de ver la persona y paro
            header("location: pru_bd_abrir.php?id=$id");
            exit;
        }
    }
}

// ==========================================================
// PLANTILLA
// ==========================================================

// Cabecera de la página
inicioCabecera($titulo);
cabecera();
finCabecera();

// Cuerpo de la página
inicioCuerpo($titulo);
cuerpo($datos);
finCuerpo();

// ==========================================================
// VISTA
// ==========================================================

// Cabecera vacía
function cabecera() {}

// Muestra el formulario para modificar la persona
function cuerpo(array $datos)
{
?>
    <br><br>
    <!-- Formulario para modificar el nombre -->
    <h3>Modificar persona</h3>
    <form method="POST">
        <input type="hidden" name="id" value="<?= $datos["id_persona"] ?>">
        <p>Nombre: <input type="text" name="nombre" value="<?= $datos["nombre"] ?>"></p>
        <input type="submit" name="mod">
    </form>
<?php
}
