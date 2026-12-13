<?php

// Incluimos la cabecera y la plantilla de la aplicación
include_once(dirname(__FILE__) . "/../../cabecera.php");

// Si no hay un usuario validado, lo mandamos al login
if (!$acceso->hayUsuario()) {
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

// Variable con el titulo
$titulo = "Pruebas";

// Ruta de navegación de la página
$ubicacion = [
    "Inicio" => "../../../index.php",
    $titulo => ""
];

// ==========================================================
// CONTROLADOR
// ==========================================================

// ==========================================================
// PLANTILLA
// ==========================================================

// Cabecera de la página
inicioCabecera($titulo);
cabecera();
finCabecera();

// Cuerpo de la página
inicioCuerpo($titulo, $ubicacion);
cuerpo();
finCuerpo();

// ==========================================================
// VISTA
// ==========================================================

function cabecera() {}

function cuerpo()
{
?>
    <a href="pruebas01.php">Pruebas 01</a>
    <br>
    <a href="pruebas02.php">Pruebas 02</a>
    <br>
    <a href="arrays.php">Arrays</a>
    <br>
    <a href="fechas.php">Fechas</a>
    <br>
    <a href="cadenas.php">Cadenas</a>
    <br>
    <a href="expresionesRegulares.php">Expresiones regulares</a>
    <br>
    <a href="./funciones/index_funciones.php">Funciones</a>
    <br>
    <a href="clases.php">Clases</a>
    <br>
    <a href="metodosMagicos.php">Metodos magicos</a>
    <br>
    <a href="pruebaCookies-Sesiones.php">Cookies y sesiones</a>
    <br>
    <a href="pru_bd.php">Base de datos</a>
<?php
}
