<?php

define("RUTABASE", dirname(__FILE__));
define("MODO_TRABAJO", "desarrollo");

if (MODO_TRABAJO == "produccion")
    error_reporting(0);
else
    error_reporting(E_ALL);

spl_autoload_register(function ($clase) {
    $ruta = RUTABASE . "/aplicacion/clases/";
    $fichero = $ruta . "$clase.php";
    $fichero2 = RUTABASE . "/scripts/clases/$clase.php";

    if (file_exists($fichero)) {
        require_once($fichero);

    } else if (file_exists($fichero2)) {
        require_once($fichero2);

    } else {
        throw new Exception("La clase $clase no se ha encontrado.");
    }
});

// Incluyo la plantilla y la librería de validación de la aplicación
include_once(RUTABASE . "/aplicacion/plantilla/plantilla.php");
include_once(RUTABASE . "/scripts/librerias/validacion.php");
// Incluyo los datos de conexión a la base de datos (sacados del .env)
include_once(RUTABASE . "/aplicacion/config/acceso_bd.php");

// Desactivo las excepciones de mysqli para controlar yo los errores
mysqli_report(MYSQLI_REPORT_OFF);

// Inicio la sesión para poder usar $_SESSION
session_start();

// Creo el objeto ACL: guarda los usuarios, los roles y los permisos en la base de datos
$acl = new ACLBD($servidor, $usuario, $contrasenia, $basedatos);

// Si todavía no hay roles en la BD, creo los roles iniciales
if (!$acl->dameRoles()) {

    // Role normal: solo permiso 1
    $acl->anadirRole("normales", [1 => true]);

    // Role administrador: permisos 1, 2 (acceso a tablas) y 3 (edición de tablas)
    $acl->anadirRole("administradores", [1 => true, 2 => true, 3 => true]);

    // Usuario administrador inicial para poder entrar al CRUD
    $acl->anadirUsuario("Jorge García", "jorge", "jorge1234", $acl->getCodRole("administradores"));
}

// Creo el objeto Acceso: guarda quién está conectado en este momento
$acceso = new Acceso();

// Creo una constante para los colores del texto
const COLORESTEXTO = [
    "negro" => "black",
    "azul" => "blue",
    "blanco" => "white",
    "rojo" => "red",
];

// Creo una constante para los colores de fondo
const COLORESFONDO = [
    "blanco" => "white",
    "rojo" => "red",
    "verde" => "green",
    "azul" => "blue",
    "amarillo" => "yellow"
];
