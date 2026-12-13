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

// ==========================================================
// PLANTILLA
// ==========================================================

// Cabecera de la página
inicioCabecera($titulo);
cabecera();
finCabecera();

// Cuerpo de la página
inicioCuerpo($titulo);
cuerpo($fila);
finCuerpo();

// ==========================================================
// VISTA
// ==========================================================

// Cabecera vacía
function cabecera() {}

// Muestra los datos de la persona
function cuerpo(array $fila)
{
?>
    <!-- Datos de la persona -->
    <h3>Persona</h3>
    <p>Nombre: <?= htmlspecialchars($fila["nombre"]) ?></p>
<?php
}
