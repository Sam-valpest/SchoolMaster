<?php

$servername = "localhost";
$username   = "TU_USUARIO";
$password   = "TU_CONTRASEÑA";
$dbname     = "NOMBRE_BASE_DATOS";

try {

    $conn = new PDO(
        "mysql:host=$servername;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch(PDOException $e) {

    // Manejo de errores

}

?>