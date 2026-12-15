<?php

// Incluyo la cabecera y la plantilla de la aplicación
include_once(dirname(__FILE__) . "/../../cabecera.php");

// Si no hay un usuario validado, lo mandamos al login
if (!$acceso->hayUsuario()) {

    // Guardo la página a la que quería entrar para volver después del login
    $_SESSION["volver"] = $_SERVER["REQUEST_URI"];

    header("Location: /aplicacion/acceso/login.php");
    exit;
}

// Si no tiene los permisos 2 y 3, muestro un error
if (!$acceso->puedePermiso(2) || !$acceso->puedePermiso(3)) {
    paginaError("No tienes permiso para acceder a esta página");
    exit;
}

// Variable con el título
$titulo = "Borrar usuario";

// Ruta de navegación de la página
$ubicacion = [
    "Inicio" => "../../index.php",
    "Usuarios" => "index.php",
    $titulo => ""
];

// ==========================================================
// CONTROLADOR
// ==========================================================

// Cojo el código del usuario de la URL (o -1 si no viene)
$cod = intval($_GET["cod"] ?? -1);

// Si no se ha indicado el usuario:
if ($cod == -1) {
    // Muestro una página de error y paro
    paginaError("No se ha indicado el usuario");
    exit;
}

// Me conecto a la base de datos (las variables vienen de acceso_bd.php, incluido en la cabecera)
$bd = mysqli_connect($servidor, $usuario, $contrasenia, $basedatos);

// Si no se ha podido conectar:
if (!$bd) {
    // Muestro una página de error y paro
    paginaError("No se ha podido conectar a la base de datos");
    exit;
}

// Uso utf8 para que salgan bien las tildes y la ñ
$bd->set_charset("utf8");

// Preparo la consulta para buscar el usuario por su código
$sentencia = "select * from usuarios where cod_usuario=$cod";

// Ejecuto la consulta
$consulta = mysqli_query($bd, $sentencia);

// Si la consulta ha fallado:
if (!$consulta) {
    // Muestro una página de error y paro
    paginaError("Se ha producido un error en base de datos");
    exit;
}

// Cojo la fila del usuario
$fila = $consulta->fetch_assoc();

// Si no existe el usuario:
if (!$fila) {
    // Muestro una página de error y paro
    paginaError("No se encuentra el usuario");
    exit;
}

// Creamos un array para meter los posibles errores
$errores = [];

// Si se ha pulsado el botón de confirmar el borrado:
if (isset($_POST["borrar"])) {

    // Preparo la consulta para borrar el usuario de forma lógica (borrado = true)
    $sentencia = "update usuarios set borrado=true where cod_usuario=$cod";

    // Ejecuto la consulta
    $res = mysqli_query($bd, $sentencia);

    // Si ha fallado:
    if (!$res) {
        // Guardo el error
        $errores["general"][] = "Se ha producido un error al borrar el usuario";
    } else {
        // Lo borro también en la ACL (buscándolo por su nick)
        $acl->setBorrado($acl->getCodUsuario($fila["nick"]), true);

        // Vuelvo al listado de usuarios y paro
        header("Location: index.php");
        exit;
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
inicioCuerpo($titulo, $ubicacion);
cuerpo($errores, $fila);
finCuerpo();

// ==========================================================
// VISTA
// ==========================================================

function cabecera() {}

/**
 * Función que muestra los datos del usuario y pide confirmación del borrado
 *
 * @param array $errores Errores al borrar
 * @param array $fila Datos del usuario
 */
function cuerpo(array $errores, array $fila)
{
    // Si hay errores, los mostramos todos (campo => mensaje)
    if ($errores) {
        echo "<div class='error'>";
        foreach ($errores as $clave => $valor) {
            foreach ($valor as $error)
                echo "$clave => $error<br>" . PHP_EOL;
        }
        echo "</div><br>";
    }
?>
    <!-- Datos del usuario (solo lectura) -->
    <form>
        <label>Nick: </label>
        <input type="text" value="<?= htmlspecialchars($fila["nick"]) ?>" readonly><br>

        <label>Nombre: </label>
        <input type="text" value="<?= htmlspecialchars($fila["nombre"]) ?>" readonly><br>

        <label>Provincia: </label>
        <input type="text" value="<?= htmlspecialchars($fila["provincia"]) ?>" readonly><br>

        <label>Borrado: </label>
        <input type="text" value="<?= $fila["borrado"] ? "Sí" : "No" ?>" readonly><br>

        <!-- Foto (si no tiene, la de por defecto) -->
        <label>Foto: </label><br>
        <img src="/imagenes/fotos/<?= $fila["foto"] != "" ? $fila["foto"] : "defecto.png" ?>" alt="Foto" width="100"><br>
    </form>
    <br>

    <!-- Confirmación del borrado -->
    <form action="" method="post">
        <p>¿Seguro que quieres borrar este usuario?</p>
        <input type="submit" name="borrar" value="Borrar">
    </form>
    <br>

    <!-- Enlaces para cancelar -->
    <a href="verUsuario.php?cod=<?= $fila["cod_usuario"] ?>">
        <img src="/imagenes/24x24/ver.png" alt="Ver"> Ver Usuario
    </a>

    <br><br>

    <!-- Volver al listado -->
    <a href="index.php">Volver a usuarios</a>
<?php
}
