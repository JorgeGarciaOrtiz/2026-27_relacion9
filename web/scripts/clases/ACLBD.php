<?php

/**
 * Clase que implementa una ACL guardando los usuarios y los roles en una base de datos
 */
class ACLBD extends ACLBase
{
    // Conexión a la base de datos
    private mysqli $_sqli;
    // Indica si hay conexión con la base de datos
    private bool $_hayConeccion;
    // Prefijo que se añade a la contraseña antes de cifrarla con md5
    private $_prefijo = '_$"_';

    /**
     * Constructor de la clase. Se conecta a la base de datos
     *
     * @param string $servidor Servidor donde está la base de datos
     * @param string $usuario Usuario de la base de datos
     * @param string $contra Contraseña del usuario
     * @param string $bd Nombre de la base de datos
     */
    public function __construct($servidor, $usuario, $contra, $bd)
    {
        $this->_hayConeccion = true;

        $this->_sqli = new mysqli($servidor, $usuario, $contra, $bd);

        if (!$this->_sqli || $this->_sqli->connect_errno <> 0) {
            $this->_hayConeccion = false;
        }
    }

    /**
     * Añade un role a nuestra ACL
     * 
     * @param string $nombre Nombre del role a añadir 
     * @param array $permisos Permisos que tendrá el role. Array con hasta 10 permisos
     * @return bool True si se ha podido crear, false en caso contrario
     */
    public function anadirRole(string $nombre, array $permisos = []): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        $nombre = mb_substr(mb_strtolower($nombre), 0, 30);

        if ($this->existeNombreRole($nombre)) {
            return false;
        }

        $aPermisos = [];
        for ($cont = 1; $cont <= 10; $cont++) {
            if (isset($permisos[$cont])) {
                $aPermisos[$cont] = isset($permisos[$cont]) && (bool)$permisos[$cont] ? '1' : '0';
            } else {
                $aPermisos[$cont] = '0';
            }
        }

        $nombre = $this->_sqli->escape_string($nombre);

        $sentencia = "insert into acl_roles (" .
            "     nombre, " .
            "    perm1, perm2,perm3,perm4,perm5," .
            "    perm6,perm7, perm8, perm9, perm10" .
            "       ) values (" .
            "     '$nombre', " .
            "    {$aPermisos[1]}, {$aPermisos[2]}," .
            "    {$aPermisos[3]},{$aPermisos[4]}," .
            "    {$aPermisos[5]}, {$aPermisos[6]}," .
            "    {$aPermisos[7]}, {$aPermisos[8]}," .
            "    {$aPermisos[9]}, {$aPermisos[10]}" .
            "          )";
        $resultado = $this->_sqli->query($sentencia);
        return $resultado == true;
    }


    /**
     * Función privada para comprobar que un role (nombre)
     * existe
     *
     * @param string $role Role a comprobar
     * @return boolean Devuelve true si existe, false en otro caso
     */
    private function existeNombreRole(string $role): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        $role = mb_substr(mb_strtolower($role), 0, 30);
        $role = $this->_sqli->escape_string($role);

        $sentencia = "select * from acl_roles where nombre='$role'";
        $resultado = $this->_sqli->query($sentencia);
        if (!$resultado) {
            return false;
        }

        $fila = $resultado->fetch_assoc();

        return ($fila != false);
    }

    /**
     * Función que localiza un role y devuelve el código de ese role o false si no
     * lo encuentra
     *
     * @param string $nombre nombre del role
     * @return integer|false Devuelve el código de role para el nombre indicado o false si no encuentra el role
     */
    public function getCodRole(string $nombre): int|false
    {
        // Si no hay conexión con la base de datos, no puedo hacer nada
        if (!$this->_hayConeccion) {
            return false;
        }

        // Paso el nombre a minúsculas, lo corto a 30 caracteres y lo escapo
        $nombre = mb_strtolower($nombre);
        $nombre = $this->_sqli->escape_string(mb_substr($nombre, 0, 30));

        // Preparo la consulta para buscar el código del role por su nombre
        $consulta = "SELECT cod_acl_role FROM acl_roles " .
            "        WHERE nombre = '$nombre'";

        // Ejecuto la consulta y cojo la primera fila
        $resul = $this->_sqli->query($consulta)->fetch_assoc();

        // Si no hay fila devuelvo false, si la hay devuelvo el código como entero
        return (is_null($resul) ? false : intval($resul["cod_acl_role"]));
    }

    /**
     * Función que comprueba la existencia de un role
     *
     * @param integer $codRole role a buscar
     * @return boolean Devuelve true si lo encuentra o false en caso contrario 
     */
    public function existeRole(int $codRole): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        $consulta = "SELECT * from acl_roles " .
            "      where cod_acl_role = $codRole";

        $resul = $this->_sqli->query($consulta)->fetch_assoc();

        if (is_null($resul)) {
            return false;
        }

        return true;
    }

    /**
     * Función que devuelve los permisos de un role dado
     *
     * @param integer $codRole Role a buscar
     * @return array|false Devuelve los permisos o false si no encuentra el role
     */
    public function getPermisosRole(int $codRole): array|false
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if (!$this->existeRole($codRole)) {
            return false;
        }

        $consulta = "SELECT `perm1`, `perm2`, `perm3`, `perm4`, `perm5`," .
            "      `perm6`, `perm7`, `perm8`, `perm9`, `perm10` " .
            "     FROM `acl_roles` " .
            "     WHERE cod_acl_role = $codRole";


        $resul = $this->_sqli->query($consulta)->fetch_row();
        $perm = [];
        for ($cont = 1; $cont < 11; $cont++) {
            $perm[$cont] = (bool)$resul[$cont - 1];
        }

        return ($perm);
    }

    /**
     * Función que devuelve si un role tiene o no un permiso concreto
     *
     * @param integer $codRole Role a buscar
     * @param integer $numero Número de permiso
     * @return boolean True si encuentra el role y lo tiene. False en cualquier otro caso
     */
    function getPermisoRole(int $codRole, int $numero): bool
    {
        // Si no hay conexión con la base de datos, no puedo hacer nada
        if (!$this->_hayConeccion) {
            return false;
        }

        // Cojo todos los permisos del role
        $resul = $this->getPermisosRole($codRole);

        // Si el role no existe o el número de permiso no está entre 1 y 10, devuelvo false
        if ($resul === false || $numero < 1 || $numero > 10) {
            return false;
        }

        // Devuelvo si tiene ese permiso (true o false)
        return $resul[$numero];
    }

    /**
     * Función que añade un nuevo usuario a nuestra ACL
     *
     * @param string $nombre Nombre del usuario
     * @param string $nick Nick único para el usuario
     * @param string $contrasena contraseña del usuario
     * @param integer $codRole Role a asignarle
     * @return boolean Devuelve true si puede crearlo. False en caso contrario
     */
    public function anadirUsuario(string $nombre, string $nick, string $contrasena, int $codRole): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }


        if (!$this->existeRole($codRole)) {
            return false;
        }

        $nick = mb_strtolower($nick);

        if ($this->existeUsuario($nick)) {
            return false;
        }

        $nombre = $this->_sqli->escape_string(mb_substr($nombre, 0, 50));
        $nick = $this->_sqli->escape_string(mb_substr($nick, 0, 50));

        // Usando md5
        //$contrasena=md5($this->_prefijo.$contrasena);

        // Usando sha1
        $contrasena = mb_substr(sha1($contrasena), 0, 64);

        // Usando blowfish
        //$contrasena= password_hash($contrasena, PASSWORD_BCRYPT);

        $consulta = "INSERT INTO  acl_usuarios (" .
            " nick,nombre,contrasenia,cod_acl_role,borrado" .
            "    ) VALUES (" .
            "'$nick', '$nombre', '$contrasena', $codRole,false)";

        return $this->_sqli->query($consulta);
    }

    /**
     * Obtiene el código de usuario para un nick dado
     *
     * @param string $nick nick del usuario a buscar
     * @return integer|false Devuelve el código del usuario o false si no lo encuentra
     */
    function getCodUsuario(string $nick): int|false
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        $nick = mb_strtolower($nick);
        $nick = $this->_sqli->escape_string(mb_substr($nick, 0, 50));

        $consulta = "SELECT cod_acl_usuario FROM acl_usuarios " .
            "        WHERE nick = '$nick'";

        $resul = $this->_sqli->query($consulta)->fetch_assoc();

        return (is_null($resul) ? false : intval($resul["cod_acl_usuario"]));
    }

    /**
     * Verifica si existe un usuario dado un código
     *
     * @param integer $codUsuario Código del usuario a verificar
     * @return boolean Devuelve si existe o no el usuario
     */
    function existeCodUsuario(int $codUsuario): bool
    {
        // Si no hay conexión con la base de datos, no puedo hacer nada
        if (!$this->_hayConeccion) {
            return false;
        }

        // Preparo la consulta para buscar el usuario por su código
        $consulta = "SELECT * from acl_usuarios " .
            "      where cod_acl_usuario = $codUsuario";

        // Ejecuto la consulta y cojo la primera fila
        $resul = $this->_sqli->query($consulta)->fetch_assoc();

        // Si no hay fila, el usuario no existe
        if (is_null($resul)) {
            return false;
        }

        // Si hay fila, el usuario existe
        return true;
    }

    /**
     * Verifica si existe o no un usuario con el nick dado
     *
     * @param string $nick Nick del usuario a comprobar
     * @return boolean Devuelve true si encuentra el usuario y 
     * false en caso contrario
     */
    function existeUsuario(string $nick): bool
    {
        if ($this->getCodUsuario($nick) !== false) {
            return true;
        }

        return false;
    }

    /**
     * Función que comprueba que existe un usuario y la contraseña indicada es la correcta
     *
     * @param string $nick Nick del usuario a comprobar
     * @param string $contrasena Contraseña del usuario a comprobar
     * @return boolean Devuelve true si existe el usuario y tiene la contraseña indicada. 
     * False en otro caso
     */
    function esValido(string $nick, string $contrasena): bool
    {
        // Si no hay conexión con la base de datos, no puedo hacer nada
        if (!$this->_hayConeccion) {
            return false;
        }

        // Paso el nick a minúsculas, lo corto a 50 caracteres y lo escapo
        $nick = mb_strtolower($nick);
        $nick = $this->_sqli->escape_string(mb_substr($nick, 0, 50));

        // Cifro la contraseña con sha1, igual que al crear el usuario
        $contrasena = mb_substr(sha1($contrasena), 0, 64);

        // Preparo la consulta para buscar un usuario con ese nick y esa contraseña
        $consulta = "SELECT cod_acl_usuario FROM acl_usuarios " .
            "        WHERE nick = '$nick' AND contrasenia = '$contrasena'";

        // Ejecuto la consulta y cojo la primera fila
        $resul = $this->_sqli->query($consulta)->fetch_assoc();

        // Si no hay fila devuelvo false, si la hay devuelvo true
        return (is_null($resul) ? false : true);
    }

    /**
     * Función que comprueba si un usuario tiene un permiso concreto
     *
     * @param integer $codUsuario Usuario a buscar
     * @param integer $numero Permiso a buscar
     * @return boolean Devuelve true si existe el usuario y tiene el permiso. 
     * False en otro caso
     */
    function getPermiso(int $codUsuario, int $numero): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if ($this->existeCodUsuario($codUsuario) === false) {
            return false;
        }

        $resul = $this->getPermisos($codUsuario);

        if ($resul === false || $numero < 1 || $numero > 10) {
            return false;
        }

        return $resul[$numero];
    }

    /**
     * Función que devuelve los permisos de un usuario
     *
     * @param integer $codUsuario Usuario a buscar
     * @return array|false Devuelve los permisos del usuario o false si 
     * no existe el usuario
     */
    function getPermisos(int $codUsuario): array|false
    {
        // Si no hay conexión con la base de datos, no puedo hacer nada
        if (!$this->_hayConeccion) {
            return false;
        }

        // Si el usuario no existe, devuelvo false
        if ($this->existeCodUsuario($codUsuario) === false) {
            return false;
        }

        // Cojo el role del usuario
        $role = $this->getUsuarioRole($codUsuario);

        // Si no tiene role, devuelvo false
        if ($role === false) {
            return false;
        }

        // Devuelvo los permisos de su role
        return $this->getPermisosRole($role);
    }

    /**
     * Función que devuelve el nombre de un usuario
     *
     * @param integer $codUsuario Usuario a buscar
     * @return string|false Devuelve el nombre del usuario o false si no existe
     */
    function getNombre(int $codUsuario): string|false
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if ($this->existeCodUsuario($codUsuario) === false) {
            return false;
        }

        $consulta = "SELECT nombre FROM acl_usuarios " .
            "    WHERE cod_acl_usuario = $codUsuario";

        $resul = $this->_sqli->query($consulta)->fetch_assoc();

        if (is_null($resul)) {
            return false;
        }

        return $resul["nombre"];
    }

    /**
     * Devuelve si un usuario está borrado
     *
     * @param integer $codUsuario Usuario a buscar.
     * @return boolean True si el usuario existe y está borrado, false en otro caso
     */
    function getBorrado(int $codUsuario): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if ($this->existeCodUsuario($codUsuario) === false) {
            return false;
        }

        $consulta = "SELECT borrado FROM acl_usuarios " .
            "    WHERE cod_acl_usuario = $codUsuario";

        $resul = $this->_sqli->query($consulta)->fetch_assoc();

        if (is_null($resul)) {
            return false;
        }

        return boolval($resul["borrado"]);
    }

    /**
     * Devuelve el role que tiene un usuario concreto
     *
     * @param integer $codUsuario Usuario a buscar
     * @return integer|false Devuelve el role del usuario o false si no existe.
     */
    function getUsuarioRole(int $codUsuario): int|false
    {
        // Si no hay conexión con la base de datos, no puedo hacer nada
        if (!$this->_hayConeccion) {
            return false;
        }

        // Si el usuario no existe, devuelvo false
        if ($this->existeCodUsuario($codUsuario) === false) {
            return false;
        }

        // Preparo la consulta para coger el role del usuario
        $consulta = "SELECT cod_acl_role FROM acl_usuarios " .
            "    WHERE cod_acl_usuario = $codUsuario";

        // Ejecuto la consulta y cojo la primera fila
        $resul = $this->_sqli->query($consulta)->fetch_assoc();

        // Si no hay fila, devuelvo false
        if (is_null($resul)) {
            return false;
        }

        // Devuelvo el código del role como entero
        return intval($resul["cod_acl_role"]);
    }

    /**
     * Función que asigna un nombre a un usuario
     *
     * @param integer $codUsuario Usuario a buscar
     * @param string $nombre Nombre a asignar
     * @return boolean Devuelve true si ha podido asignar el nombre, false en otro caso
     */
    function setNombre(int $codUsuario, string $nombre): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        $nombre = $this->_sqli->escape_string(mb_substr($nombre, 0, 50));

        $consulta = "UPDATE acl_usuarios SET nombre = '$nombre' " .
            "    WHERE cod_acl_usuario = '$codUsuario'";

        $this->_sqli->query($consulta);

        return true;
    }

    /**
     * Función que asigna una contraseña a un usuario
     *
     * @param integer $codUsuario usuario a buscar
     * @param string $contrasenia contraseña a asignar
     * @return boolean Devuelve true si ha podido asignar la contraseña, false en otro caso
     */
    function setContrasenia(int $codUsuario, string $contrasenia): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if ($this->existeCodUsuario($codUsuario) === false) {
            return false;
        }

        // Usando md5
        //$contrasenia=md5($this->_prefijo.$contrasenia);

        // Usando sha1
        $contrasenia = mb_substr(sha1($contrasenia), 0, 64);

        // Usando blowfish
        //$contrasenia= password_hash($contrasenia, PASSWORD_BCRYPT);

        $consulta = "UPDATE acl_usuarios SET contrasenia = '$contrasenia'" .
            "    WHERE cod_acl_usuario = '$codUsuario'";

        $this->_sqli->query($consulta);

        return true;
    }

    /**
     * Función que borra/desborra lógicamente un usuario 
     *
     * @param integer $codUsuario Usuario a buscar
     * @param boolean $borrado Estado a asignar
     * @return boolean Devuelve true si ha podido asignar el estado. 
     * False en otro caso
     */
    function setBorrado(int $codUsuario, bool $borrado): bool
    {
        if (!$this->_hayConeccion) {
            return false;
        }

        if ($this->existeCodUsuario($codUsuario) === false) {
            return false;
        }

        $borrado = $borrado ? "1" : "0";

        $consulta = "UPDATE acl_usuarios SET borrado = '$borrado' " .
            "    WHERE cod_acl_usuario  = '$codUsuario'";

        $this->_sqli->query($consulta);

        return true;
    }

    /**
     * Función que cambia el role de un usuario
     *
     * @param integer $codUsuario Usuario a buscar
     * @param integer $role Role a asignar
     * @return boolean Devuelve true si ha podido asignar el role al usuario, false en cualquier otro caso
     */
    function setUsuarioRole(int $codUsuario, int $role): bool
    {
        // Si no hay conexión con la base de datos, no puedo hacer nada
        if (!$this->_hayConeccion) {
            return false;
        }

        // Si el usuario no existe, devuelvo false
        if ($this->existeCodUsuario($codUsuario) === false) {
            return false;
        }

        // Si el role no existe, devuelvo false
        if (!$this->existeRole($role)) {
            return false;
        }

        // Preparo la consulta para cambiar el role del usuario
        $consulta = "UPDATE acl_usuarios SET cod_acl_role = $role " .
            "    WHERE cod_acl_usuario = '$codUsuario'";

        // Ejecuto la consulta y devuelvo si ha ido bien (true) o no (false)
        return $this->_sqli->query($consulta);
    }

    /**
     * Devuelve un array con todos los usuarios existentes. 
     * La clave es el código de usuario, el valor es el nick del usuario 
     *
     * @return array Array con todos los usuarios existentes
     */
    function dameUsuarios(): array
    {
        if (!$this->_hayConeccion) {
            return [];
        }

        $consulta = "SELECT cod_acl_usuario, nick " .
            "      from acl_usuarios " .
            "ORDER BY cod_acl_usuario";

        $datos = $this->_sqli->query($consulta);
        $res = [];

        while ($fila = $datos->fetch_assoc()) {
            $res[(int)$fila["cod_acl_usuario"]] = $fila["nick"];
        }

        return $res;
    }

    /**
     * Devuelve un array con todos los roles existentes. 
     * La clave es el código de role, el valor es el nombre del role 
     *
     * @return array Array con todos los roles existentes
     */
    function dameRoles(): array
    {
        // Si no hay conexión con la base de datos, devuelvo un array vacío
        if (!$this->_hayConeccion) {
            return [];
        }

        // Preparo la consulta para coger el código y el nombre de todos los roles
        $consulta = "SELECT cod_acl_role, nombre " .
            "      from acl_roles " .
            "ORDER BY cod_acl_role";

        // Ejecuto la consulta
        $datos = $this->_sqli->query($consulta);

        // Aquí guardo los roles
        $res = [];

        // Recorro todas las filas del resultado
        while ($fila = $datos->fetch_assoc()) {
            // Guardo el nombre usando el código del role como clave
            $res[(int)$fila["cod_acl_role"]] = $fila["nombre"];
        }

        // Devuelvo los roles
        return $res;
    }
}
