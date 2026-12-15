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

// Si no tiene el permiso 2 (acceso a tablas de administración), muestro un error
if (!$acceso->puedePermiso(2)) {
    paginaError("No tienes permiso para acceder a esta página");
    exit;
}

// Variable con el título
$titulo = "Datos de usuario";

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

// Busco el usuario en la ACL por su nick (es el mismo en las dos tablas)
$codAcl = $acl->getCodUsuario($fila["nick"]);

// Cojo todos los roles (código => nombre)
$roles = $acl->dameRoles();

// Cojo el código del role del usuario
$codRole = $acl->getUsuarioRole($codAcl);

// Guardo el nombre del role junto al resto de datos (si no tiene, lo dejo vacío)
$fila["role"] = $roles[$codRole] ?? "";

// ==========================================================
// PLANTILLA
// ==========================================================

// Cabecera de la página
inicioCabecera($titulo);
cabecera();
finCabecera();

// Cuerpo de la página
inicioCuerpo($titulo, $ubicacion);
cuerpo($fila, $acceso->puedePermiso(3));
finCuerpo();

// ==========================================================
// VISTA
// ==========================================================

function cabecera() {}

/**
 * Función que muestra los datos del usuario
 *
 * @param array $fila Datos del usuario
 * @param bool $puedeEditar Si el usuario tiene el permiso 3 (modificar y borrar)
 */
function cuerpo(array $fila, bool $puedeEditar)
{
?>
    <!-- Datos del usuario (solo lectura) -->
    <form>
        <label>Nick: </label>
        <input type="text" value="<?= htmlspecialchars($fila["nick"]) ?>" readonly><br>

        <label>Nombre: </label>
        <input type="text" value="<?= htmlspecialchars($fila["nombre"]) ?>" readonly><br>

        <label>Nif: </label>
        <input type="text" value="<?= htmlspecialchars($fila["nif"]) ?>" readonly><br>

        <label>Dirección: </label>
        <input type="text" value="<?= htmlspecialchars($fila["direccion"]) ?>" readonly><br>

        <label>Población: </label>
        <input type="text" value="<?= htmlspecialchars($fila["poblacion"]) ?>" readonly><br>

        <label>Provincia: </label>
        <input type="text" value="<?= htmlspecialchars($fila["provincia"]) ?>" readonly><br>

        <label>CP: </label>
        <input type="text" value="<?= htmlspecialchars($fila["cp"]) ?>" readonly><br>

        <label>Fecha Nacimiento: </label>
        <input type="text" value="<?= $fila["fecha_nacimiento"] ? date("d/m/Y", strtotime($fila["fecha_nacimiento"])) : "" ?>" readonly><br>

        <label>Rol: </label>
        <input type="text" value="<?= htmlspecialchars($fila["role"]) ?>" readonly><br>

        <label>Borrado: </label>
        <input type="text" value="<?= $fila["borrado"] ? "Sí" : "No" ?>" readonly><br>

        <!-- Foto (si no tiene, la que hay por defecto) -->
        <label>Foto: </label><br>
        <img src="/imagenes/fotos/<?= $fila["foto"] != "" ? $fila["foto"] : "defecto.png" ?>" alt="Foto" width="100"><br>
    </form>
    <br>

    <!-- Modificar y borrar: solo con permiso 3 -->
    <?php if ($puedeEditar) { ?>
        <a href="modificarUsuario.php?cod=<?= $fila["cod_usuario"] ?>">
            <img src="/imagenes/24x24/modificar.png" alt="Modificar"> Modificar Usuario
        </a>
        <a href="borrarUsuario.php?cod=<?= $fila["cod_usuario"] ?>">
            <img src="/imagenes/24x24/borrar.png" alt="Borrar"> Borrar Usuario
        </a>
    <?php } ?>

    <br><br>

    <!-- Volver al listado -->
    <a href="index.php">Volver a usuarios</a>
<?php
}
