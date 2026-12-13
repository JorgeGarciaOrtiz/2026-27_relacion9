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

// Partes de la consulta SQL
$sentSelect = "*";
$sentFrom = "personas";
$sentWhere = "";
$sentOrder = "nombre";

// Si se ha pulsado el botón de filtrar:
if (isset($_POST["f"])) {

    // Cojo el nombre escrito (o vacío si no hay)
    $nombre = $_POST["nombre"] ?? "";

    // Si se ha escrito un nombre:
    if ($nombre) {
        // Lo paso a mayúsculas
        $nombre = mb_strtoupper($nombre);
        // Busco los nombres que empiezan por lo escrito
        $sentWhere = "upper(nombre) regexp '$nombre.*'";
    }
}

// Monto la consulta básica
$sentencia = "SELECT $sentSelect " .
    "   from $sentFrom";

// Si hay filtro:
if ($sentWhere) {
    // Añado el where
    $sentencia .= "   where $sentWhere";
}

// Si hay orden:
if ($sentOrder) {
    // Añado el order by
    $sentencia .= "   order by $sentOrder";
}

// Ejecuto la consulta
$consulta = mysqli_query($bd, $sentencia);

// Aquí guardo todas las filas
$filas = [];

// Recorro las filas una a una
while ($fila = mysqli_fetch_assoc($consulta)) {
    // Creo los enlaces para ver y modificar la persona
    $fila["enlace"] = "<a href=\"pru_bd_abrir.php?id={$fila["id_persona"]}\">" .
        "<img src=\"/imagenes/24x24/ver.png\" alt=\"ver\">" .
        "</a>" .
        "<a href=\"pru_bd_modificar.php?id={$fila["id_persona"]}\">" .
        "<img src=\"/imagenes/24x24/modificar.png\" alt=\"modificar\">" .
        "</a>";

    // Guardo la fila en el array
    $filas[] = $fila;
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
cuerpo($filas);
finCuerpo();

// ==========================================================
// VISTA
// ==========================================================

// Cabecera vacía
function cabecera() {}

// Muestra el formulario de filtro y la tabla de personas
function cuerpo(array $f)
{
?>
    <!-- Formulario para filtrar por nombre -->
    <h3>Criterios de filtrado</h3>
    <form method="post">
        <p>Nombre: <input type="text" name="nombre"></p>
        <input type="submit" value="filtrar" name="f">
    </form><br>

    <!-- Tabla con las personas -->
    <table>
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Operaciones</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Recorro las filas
            foreach ($f as $fila) {
                // Escribo una fila de la tabla con el nombre y los enlaces
                echo "<tr>";
                echo "<td>{$fila["nombre"]}</td>";
                echo "<td>{$fila["enlace"]}</td>";
                echo "</tr>" . PHP_EOL;
            }
            ?>
        </tbody>
    </table>
<?php
}
