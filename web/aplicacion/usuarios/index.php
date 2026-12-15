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
$titulo = "Usuarios";

// Ruta de navegación de la página
$ubicacion = [
    "Inicio" => "../../index.php",
    $titulo => ""
];

// ==========================================================
// CONTROLADOR
// ==========================================================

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

// Recojo los filtros y el orden de la URL (si no vienen, quedan vacíos)
$filtros = [
    "nick" => trim($_GET["nick"] ?? ""),
    "provincia" => trim($_GET["provincia"] ?? ""),
    "borrado" => $_GET["borrado"] ?? "",
    "orden" => $_GET["orden"] ?? "nick"
];

// Aquí guardo las condiciones de los filtros que se hayan indicado
$condiciones = [];

// Si se ha escrito un nick, filtro por él
if ($filtros["nick"] !== "") {
    $nick = $bd->escape_string($filtros["nick"]);
    $condiciones[] = "nick='$nick'";
}

// Si se ha escrito una provincia, filtro por ella
if ($filtros["provincia"] !== "") {
    $provincia = $bd->escape_string($filtros["provincia"]);
    $condiciones[] = "provincia='$provincia'";
}

// Si se ha elegido borrado sí (1) o no (0), filtro por él
if ($filtros["borrado"] === "0" || $filtros["borrado"] === "1") {
    $condiciones[] = "borrado={$filtros["borrado"]}";
}

// Empiezo la consulta con todos los usuarios
$sentencia = "select * from usuarios";

// Si hay condiciones, las añado unidas con "and"
if (count($condiciones) > 0) {
    $sentencia .= " where " . implode(" and ", $condiciones);
}

// Solo dejo ordenar por estas columnas (por seguridad)
if (!in_array($filtros["orden"], ["nick", "nombre", "fecha_nacimiento", "provincia"])) {
    $filtros["orden"] = "nick";
}

// Añado el orden a la consulta
$sentencia .= " order by {$filtros["orden"]}";

// Ejecuto la consulta
$consulta = mysqli_query($bd, $sentencia);

// Si la consulta ha fallado:
if (!$consulta) {
    // Muestro una página de error y paro
    paginaError("Se ha producido un error en base de datos");
    exit;
}

// Guardo todas las filas en un array
$usuarios = [];
while ($fila = $consulta->fetch_assoc()) {
    $usuarios[] = $fila;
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
cuerpo($usuarios, $filtros, $acceso->puedePermiso(3));
finCuerpo();

// ==========================================================
// VISTA
// ==========================================================

function cabecera() {}

/**
 * Función que muestra el cuerpo de la página.
 *
 * @param array $usuarios Usuarios que se muestran en la tabla
 * @param array $filtros Filtros y orden elegidos
 * @param bool $puedeEditar Si el usuario tiene el permiso 3 (crear, modificar y borrar)
 */
function cuerpo(array $usuarios, array $filtros, bool $puedeEditar)
{
?>
    <!-- Formulario para filtrar y ordenar -->
    <form action="" method="get">
        <fieldset>
            <legend>Filtrado de Usuarios</legend>

            <!-- Filtro por nick -->
            <label for="nick">Nick: </label>
            <input type="text" name="nick" id="nick" value="<?= htmlspecialchars($filtros["nick"]) ?>"><br>

            <!-- Filtro por provincia -->
            <label for="provincia">Provincia: </label>
            <input type="text" name="provincia" id="provincia" value="<?= htmlspecialchars($filtros["provincia"]) ?>"><br>

            <!-- Filtro por borrado -->
            <label for="borrado">Borrado: </label>
            <select name="borrado" id="borrado">
                <option value="" <?= $filtros["borrado"] === "" ? "selected" : "" ?>>Todos</option>
                <option value="0" <?= $filtros["borrado"] === "0" ? "selected" : "" ?>>No</option>
                <option value="1" <?= $filtros["borrado"] === "1" ? "selected" : "" ?>>Sí</option>
            </select><br>

            <!-- Orden -->
            <label for="orden">Ordenar por: </label>
            <select name="orden" id="orden">
                <option value="nick" <?= $filtros["orden"] === "nick" ? "selected" : "" ?>>Nick</option>
                <option value="nombre" <?= $filtros["orden"] === "nombre" ? "selected" : "" ?>>Nombre</option>
                <option value="fecha_nacimiento" <?= $filtros["orden"] === "fecha_nacimiento" ? "selected" : "" ?>>Fecha Nac.</option>
                <option value="provincia" <?= $filtros["orden"] === "provincia" ? "selected" : "" ?>>Provincia</option>
            </select><br><br>

            <input type="submit" value="Filtrar">
        </fieldset>
    </form>
    <br>

    <!-- Tabla con todos los usuarios -->
    <table border="1">
        <tr>
            <th>Nick</th>
            <th>Nombre</th>
            <th>Fecha Nac.</th>
            <th>Provincia</th>
            <th>Borrado</th>
            <th>Foto</th>
            <th>Operaciones</th>
        </tr>

        <?php foreach ($usuarios as $fila) { ?>
            <tr>
                <td><?= htmlspecialchars($fila["nick"]) ?></td>
                <td><?= htmlspecialchars($fila["nombre"]) ?></td>
                <!-- Paso la fecha de 2026-12-20 a 20/12/2026 (si no tiene, la dejo vacía) -->
                <td><?= $fila["fecha_nacimiento"] ? date("d/m/Y", strtotime($fila["fecha_nacimiento"])) : "" ?></td>
                <td><?= htmlspecialchars($fila["provincia"]) ?></td>
                <td><?= $fila["borrado"] ? "Sí" : "No" ?></td>
                <!-- Foto (si no tiene, la que hay por defecto) -->
                <td><img src="/imagenes/fotos/<?= $fila["foto"] != "" ? $fila["foto"] : "defecto.png" ?>" alt="Foto" width="60"></td>
                <td>
                    <!-- Ver: solo hace falta el permiso 2 -->
                    <a href="verUsuario.php?cod=<?= $fila["cod_usuario"] ?>">
                        <img src="/imagenes/24x24/ver.png" alt="Ver" title="Ver">
                    </a>

                    <!-- Modificar y borrar: hace falta también el permiso 3 -->
                    <?php if ($puedeEditar) { ?>
                        <a href="modificarUsuario.php?cod=<?= $fila["cod_usuario"] ?>">
                            <img src="/imagenes/24x24/modificar.png" alt="Modificar" title="Modificar">
                        </a>
                        <a href="borrarUsuario.php?cod=<?= $fila["cod_usuario"] ?>">
                            <img src="/imagenes/24x24/borrar.png" alt="Borrar" title="Borrar">
                        </a>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </table>
    <br>

    <!-- Botón para añadir un usuario (solo con permiso 3) -->
    <?php if ($puedeEditar) { ?>
        <a href="nuevoUsuario.php">
            <img src="/imagenes/24x24/nuevo.png" alt="Añadir"> Añadir Usuario
        </a>
    <?php } ?>
<?php
}
