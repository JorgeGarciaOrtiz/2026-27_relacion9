<?php

// Datos de conexión del archivo .env
$usuario = getenv("MYSQL_USER"); // Usuario de la base de datos
$contrasenia = getenv("MYSQL_PASSWORD"); // Contraseña del usuario de la base de datos
$servidor = getenv("MYSQL_SERVIDOR"); // Servidor donde está la base de datos
$basedatos = getenv("MYSQL_DATABASE"); // Nombre de la base de datos