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
$titulo = "Nuevo usuario";

// Ruta de navegación de la página
$ubicacion = [
    "Inicio" => "../../index.php",
    "Usuarios" => "index.php",
    $titulo => ""
];

// ==========================================================
// CONTROLADOR
// ==========================================================

// Cojo todos los roles de la ACL para el select (código => nombre)
$roles = $acl->dameRoles();

// Creamos un array para meter los posibles errores
$errores = [];

// Creo un array con los datos del formulario (valores por defecto)
$datos = [
    "nick" => "",
    "nombre" => "",
    "nif" => "",
    "direccion" => "",
    "poblacion" => "",
    "provincia" => "",
    "cp" => "00000",
    "fecha_nacimiento" => "",
    "role" => $acl->getCodRole("normales")
];

// Si se ha pulsado el botón de crear:
if (isset($_POST["crear"])) {

    // Inicializamos el nick con el valor inicial del array de datos
    $nick = $datos["nick"];

    // Si el nick ha llegado desde el formulario:
    if (isset($_POST["nick"])) {

        // Asigno el valor del formulario a la variable para el nick
        $nick = $_POST["nick"];

        // Le quito los espacios de los extremos y lo paso a minúsculas
        $nick = mb_strtolower(trim($nick));
    }

    // Si está vacío o es muy largo dará error
    if ($nick === "" || !validaCadena($nick, 50, "")) {
        $errores["nick"][] = "El nick es obligatorio y tiene como máximo 50 caracteres";
    } else if ($acl->existeUsuario($nick)) {
        // Si ya existe en la ACL dará error
        $errores["nick"][] = "Ya existe un usuario con ese nick";
    }

    // Guardamos el nick para mostrarlo en el formulario
    $datos["nick"] = $nick;

    // ==========================================================

    // Inicializamos el nombre con el valor inicial del array de datos
    $nombre = $datos["nombre"];

    // Si el nombre ha llegado desde el formulario:
    if (isset($_POST["nombre"])) {

        // Asigno el valor del formulario a la variable para el nombre
        $nombre = $_POST["nombre"];

        // Le quito los espacios de los extremos
        $nombre = trim($nombre);
    }

    // Si es muy largo dará error
    if (!validaCadena($nombre, 50, "")) {
        $errores["nombre"][] = "El nombre tiene como máximo 50 caracteres";
    }

    // Guardamos el nombre para mostrarlo en el formulario
    $datos["nombre"] = $nombre;

    // ==========================================================

    // Inicializamos las contraseñas vacías
    $contrasena = "";
    $contrasena2 = "";

    // Si las contraseñas han llegado desde el formulario:
    if (isset($_POST["contrasena"])) {
        $contrasena = $_POST["contrasena"];
    }
    if (isset($_POST["contrasena2"])) {
        $contrasena2 = $_POST["contrasena2"];
    }

    // Si está vacía o no coinciden dará error
    if ($contrasena === "") {
        $errores["contrasena"][] = "La contraseña es obligatoria";
    } else if ($contrasena !== $contrasena2) {
        $errores["contrasena"][] = "Las contraseñas no coinciden";
    }

    // ==========================================================

    // Inicializamos el nif con el valor inicial del array de datos
    $nif = $datos["nif"];

    // Si el nif ha llegado desde el formulario:
    if (isset($_POST["nif"])) {

        // Asigno el valor del formulario a la variable para el nif
        $nif = $_POST["nif"];

        // Le quito los espacios de los extremos
        $nif = trim($nif);
    }

    // Si es muy largo dará error
    if (!validaCadena($nif, 10, "")) {
        $errores["nif"][] = "El nif tiene como máximo 10 caracteres";
    }

    // Guardamos el nif para mostrarlo en el formulario
    $datos["nif"] = $nif;

    // ==========================================================

    // Inicializamos la dirección con el valor inicial del array de datos
    $direccion = $datos["direccion"];

    // Si la dirección ha llegado desde el formulario:
    if (isset($_POST["direccion"])) {

        // Asigno el valor del formulario a la variable para la dirección
        $direccion = $_POST["direccion"];

        // Le quito los espacios de los extremos
        $direccion = trim($direccion);
    }

    // Si es muy larga dará error
    if (!validaCadena($direccion, 50, "")) {
        $errores["direccion"][] = "La dirección tiene como máximo 50 caracteres";
    }

    // Guardamos la dirección para mostrarla en el formulario
    $datos["direccion"] = $direccion;

    // ==========================================================

    // Inicializamos la población con el valor inicial del array de datos
    $poblacion = $datos["poblacion"];

    // Si la población ha llegado desde el formulario:
    if (isset($_POST["poblacion"])) {

        // Asigno el valor del formulario a la variable para la población
        $poblacion = $_POST["poblacion"];

        // Le quito los espacios de los extremos
        $poblacion = trim($poblacion);
    }

    // Si es muy larga dará error
    if (!validaCadena($poblacion, 30, "")) {
        $errores["poblacion"][] = "La población tiene como máximo 30 caracteres";
    }

    // Guardamos la población para mostrarla en el formulario
    $datos["poblacion"] = $poblacion;

    // ==========================================================

    // Inicializamos la provincia con el valor inicial del array de datos
    $provincia = $datos["provincia"];

    // Si la provincia ha llegado desde el formulario:
    if (isset($_POST["provincia"])) {

        // Asigno el valor del formulario a la variable para la provincia
        $provincia = $_POST["provincia"];

        // Le quito los espacios de los extremos
        $provincia = trim($provincia);
    }

    // Si es muy larga dará error
    if (!validaCadena($provincia, 30, "")) {
        $errores["provincia"][] = "La provincia tiene como máximo 30 caracteres";
    }

    // Guardamos la provincia para mostrarla en el formulario
    $datos["provincia"] = $provincia;

    // ==========================================================

    // Inicializamos el cp con el valor inicial del array de datos
    $cp = $datos["cp"];

    // Si el cp ha llegado desde el formulario:
    if (isset($_POST["cp"])) {

        // Asigno el valor del formulario a la variable para el cp
        $cp = $_POST["cp"];

        // Le quito los espacios de los extremos
        $cp = trim($cp);
    }

    // Si no son 5 números dará error
    if (!validaExpresion($cp, '#^[0-9]{5}$#', "00000")) {
        $errores["cp"][] = "El CP tiene que tener 5 números";
    }

    // Guardamos el cp para mostrarlo en el formulario
    $datos["cp"] = $cp;

    // ==========================================================

    // Inicializamos la fecha con el valor inicial del array de datos
    $fecha = $datos["fecha_nacimiento"];

    // Si la fecha ha llegado desde el formulario:
    if (isset($_POST["fecha_nacimiento"])) {

        // Asigno el valor del formulario a la variable para la fecha
        $fecha = $_POST["fecha_nacimiento"];

        // Le quito los espacios de los extremos
        $fecha = trim($fecha);
    }

    // Es opcional, pero si se pone y no es válida dará error
    if ($fecha !== "" && !validaFecha($fecha, "")) {
        $errores["fecha_nacimiento"][] = "La fecha no es válida (formato dd/mm/aaaa)";
    }

    // Guardamos la fecha para mostrarla en el formulario
    $datos["fecha_nacimiento"] = $fecha;

    // ==========================================================

    // Inicializamos el role con el valor inicial del array de datos
    $role = $datos["role"];

    // Si el role ha llegado desde el formulario:
    if (isset($_POST["role"])) {

        // Asigno el valor del formulario a la variable para el role (como número)
        $role = intval($_POST["role"]);
    }

    // Si el role no existe en la ACL dará error
    if (!$acl->existeRole($role)) {
        $errores["role"][] = "El rol no es válido";
    }

    // Guardamos el role para mostrarlo en el formulario
    $datos["role"] = $role;

    // ==========================================================

    // Inicializamos la foto vacía (si no se sube, se usará la foto por defecto)
    $foto = "";

    // Si se ha subido una foto (el nombre no está vacío):
    if (isset($_FILES["foto"]) && $_FILES["foto"]["name"] !== "") {

        // Separo el nombre del archivo por los puntos y cojo la última parte (la extensión)
        $partes = explode(".", $_FILES["foto"]["name"]);
        $extension = mb_strtolower($partes[count($partes) - 1]);

        // Si ha habido un error al subir o no es una imagen, dará error
        if ($_FILES["foto"]["error"] !== 0) {
            $errores["foto"][] = "Se ha producido un error al subir la foto";
        } else if (!in_array($extension, ["jpg", "jpeg", "png", "gif"])) {
            $errores["foto"][] = "La foto tiene que ser jpg, jpeg, png o gif";
        } else {
            // Genero un nombre aleatorio de 20 caracteres (md5 de un número aleatorio, cortado a 20) + la extensión
            $foto = mb_substr(md5(rand()), 0, 20) . "." . $extension;
        }
    }

    // ==========================================================

    // Si no ha habido ningún error:
    if (count($errores) === 0) {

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

        // Escapo los textos para evitar inyección SQL
        $nickBD = $bd->escape_string($datos["nick"]);
        $nombreBD = $bd->escape_string($datos["nombre"]);
        $nifBD = $bd->escape_string($datos["nif"]);
        $direccionBD = $bd->escape_string($datos["direccion"]);
        $poblacionBD = $bd->escape_string($datos["poblacion"]);
        $provinciaBD = $bd->escape_string($datos["provincia"]);
        $cpBD = $bd->escape_string($datos["cp"]);

        // Paso la fecha de dd/mm/aaaa a aaaa-mm-dd (como la guarda la BD), o null si no hay
        if ($datos["fecha_nacimiento"] !== "") {
            $partes = explode("/", $datos["fecha_nacimiento"]);
            $fechaBD = "'" . $partes[2] . "-" . $partes[1] . "-" . $partes[0] . "'";
        } else {
            $fechaBD = "null";
        }

        // Si se ha subido una foto, la muevo a la carpeta /imagenes/fotos con su nombre aleatorio
        if ($foto !== "") {
            if (!move_uploaded_file($_FILES["foto"]["tmp_name"], RUTABASE . "/imagenes/fotos/" . $foto)) {
                // Si no se ha podido mover, la dejo sin foto (se verá la de por defecto)
                $foto = "";
            }
        }

        // Escapo el nombre de la foto para la consulta
        $fotoBD = $bd->escape_string($foto);

        // Preparo la consulta para insertar el usuario
        $sentencia = "insert into usuarios " .
            "(nick, nombre, nif, direccion, poblacion, provincia, cp, fecha_nacimiento, borrado, foto) " .
            "values ('$nickBD', '$nombreBD', '$nifBD', '$direccionBD', '$poblacionBD', " .
            "'$provinciaBD', '$cpBD', $fechaBD, false, '$fotoBD')";

        // Ejecuto la consulta
        $res = mysqli_query($bd, $sentencia);

        // Si ha fallado:
        if (!$res) {
            // Guardo el error
            $errores["general"][] = "Se ha producido un error al guardar el usuario";
        } else {
            // Cojo el código que la BD le ha dado al nuevo usuario
            $cod = $bd->insert_id;

            // Lo añado también a la ACL (mismo nick y nombre, con su contraseña y su role)
            $acl->anadirUsuario($datos["nombre"], $datos["nick"], $contrasena, $datos["role"]);

            // Voy a la página de ver el usuario y paro
            header("Location: verUsuario.php?cod=$cod");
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
inicioCuerpo($titulo, $ubicacion);
cuerpo($errores, $datos, $roles);
finCuerpo();

// ==========================================================
// VISTA
// ==========================================================

function cabecera() {}

/**
 * Función que muestra el formulario para crear un usuario
 *
 * @param array $errores Errores de validación del formulario
 * @param array $datos Datos que se muestran en el formulario
 * @param array $roles Roles posibles (código => nombre)
 */
function cuerpo(array $errores, array $datos, array $roles)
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
    <!-- Formulario para crear un usuario (multipart para poder subir la foto) -->
    <form action="" method="post" enctype="multipart/form-data">

        <label for="nick">Nick: </label>
        <input type="text" name="nick" id="nick" value="<?= htmlspecialchars($datos["nick"]) ?>"><br>

        <label for="nombre">Nombre: </label>
        <input type="text" name="nombre" id="nombre" value="<?= htmlspecialchars($datos["nombre"]) ?>"><br>

        <label for="contrasena">Contraseña: </label>
        <input type="password" name="contrasena" id="contrasena"><br>

        <label for="contrasena2">Repetir Contraseña: </label>
        <input type="password" name="contrasena2" id="contrasena2"><br>

        <label for="nif">Nif: </label>
        <input type="text" name="nif" id="nif" value="<?= htmlspecialchars($datos["nif"]) ?>"><br>

        <label for="direccion">Dirección: </label>
        <input type="text" name="direccion" id="direccion" value="<?= htmlspecialchars($datos["direccion"]) ?>"><br>

        <label for="poblacion">Población: </label>
        <input type="text" name="poblacion" id="poblacion" value="<?= htmlspecialchars($datos["poblacion"]) ?>"><br>

        <label for="provincia">Provincia: </label>
        <input type="text" name="provincia" id="provincia" value="<?= htmlspecialchars($datos["provincia"]) ?>"><br>

        <label for="cp">CP: </label>
        <input type="text" name="cp" id="cp" value="<?= htmlspecialchars($datos["cp"]) ?>"><br>

        <label for="fecha_nacimiento">Fecha Nacimiento: </label>
        <input type="text" name="fecha_nacimiento" id="fecha_nacimiento" value="<?= htmlspecialchars($datos["fecha_nacimiento"]) ?>"> (formato dd/mm/aaaa)<br>

        <!-- Select con los roles de la ACL -->
        <label for="role">Rol: </label>
        <select name="role" id="role">
            <?php foreach ($roles as $codRole => $nombreRole) { ?>
                <option value="<?= $codRole ?>" <?= $datos["role"] == $codRole ? "selected" : "" ?>><?= htmlspecialchars($nombreRole) ?></option>
            <?php } ?>
        </select><br><br>

        <!-- Foto (opcional) -->
        <label for="foto">Foto: </label>
        <input type="file" name="foto" id="foto"><br><br>

        <input type="submit" name="crear" value="Crear usuario">
    </form>
    <br>

    <!-- Volver al listado -->
    <a href="index.php">Volver a usuarios</a>
<?php
}
