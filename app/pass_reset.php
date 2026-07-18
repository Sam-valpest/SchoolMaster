<?php
session_start();
require 'conn.php';

if (isset($_GET['id']) && isset($_GET['token'])) {
    $id = base64_decode($_GET['id']);
    $token = $_GET['token'];

    // Buscar al administrador con ese id y token
    $rpass = $conn->prepare('SELECT * FROM administrator WHERE idadministrator = :id AND token = :token');
    $rpass->execute(array(':id' => $id, ':token' => $token));
    $row = $rpass->fetch(PDO::FETCH_ASSOC);

    if ($rpass->rowCount() > 0) {
        if (isset($_POST['btn-resetpass'])) {
            $pass = $_POST['pass'];
            $cpass = $_POST['cpass'];

            if ($pass != $cpass) {
                $msg = array("Las contraseñas no coinciden", "warning");
            } else {
                $npass = password_hash($pass, PASSWORD_DEFAULT);

                // Actualizar la contraseña y limpiar el token
                $uppass = $conn->prepare('UPDATE administrator SET password = :pass, token = NULL WHERE idadministrator = :id');
                $uppass->execute(array(':pass' => $npass, ':id' => $row['idadministrator']));

                $msg = array("Contraseña actualizada correctamente, espera te redireccionamos", "success");
                header('refresh:5; ../');
            }
        }
    } else {
        $msg = array("El enlace es inválido o ha expirado", "danger");
    }
}
?>

<!DOCTYPE html>
<html lang="es-CO" class="h-100">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer contraseña</title>

    <!--Favicon-->
    <link rel="shortcut icon" href="../assets/media/logo.png" type="image/x-icon">

    <!--SEO Tags-->
    <meta name="author" content="Justapp">

    <!--Optimization Tags-->
    <meta name="theme-color" content="#000000">
    <meta name="MobileOptimized" content="width">
    <meta name="HandlhledFriendly" content="true">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-traslucent">

    <!--Styles and complements Bootstrap 5.3-->
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <!--styles Icons Bootstrap-->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<style>
    .custom-navbar {
        transition: all 0.4s ease;
        background-color: rgba(242, 242, 240, 0.85);
        /* transparente al inicio */
        border-radius: 50px;
        margin: 10px 40px;
        padding: 10px 20px;
        backdrop-filter: blur(5px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }
</style>

<body style="background-color: #FEFFEF;">
    <header>
        <nav id="mainNavbar" class="navbar navbar-expand-lg fixed-top custom-navbar">
            <div class="container-fluid">
                <a class="navbar-brand" href="../index.php" style="display: flex;">
                    <img src="../assets/media/logo.png" alt="logo" height="60px" width="60px">

                    <div class="mx-3 my-auto d-flex">
                        <h2 class="text-dark"><b>School</b><span style="color: #008B9D;">Master</span></h2>
                    </div>
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#collapsibleNavbar" aria-label="boton1">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="collapsibleNavbar">
                    <div class="ms-auto">
                        <ul class="navbar-nav">
                            <li class="nav-item">
                                <strong><a class="nav-link bold" style="color: #008B9D;"
                                        href="#main">Inicio</a></strong>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-dark" href="#about-us">Nosotros</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-dark" href="#identy">Identidad</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-dark" href="#comunity">Comunidad</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-dark" href="#contact">Contáctanos</a>
                            </li>
                            <li class="nav-item">
                                <a href="../" class="nav-link text-dark" data-bs-toggle="modal" data-bs-target="#loginModal"><b>Iniciar Sesión</b></a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>
    </header>
    <main>
        <section style="margin-top: 130px;">
            <div class="rounded d-flex align-items-center justify-content-center m-5 p-5" style="background-color: rgba(242, 242, 240, 0.85);">
                <form action="" method="post" enctype="application/x-www-form-urlencoded">
                    <h1>Recuperar Contraseña</h1>
                    <!--Alerts-->
                    <?php
                    if (isset($msg)) {
                    ?>
                        <div class="alert alert-<?php echo $msg[1]; ?> alert-dismissible fade show">
                            <strong>Alerta !</strong> <?php echo $msg[0]; ?>
                        </div>
                    <?php
                    } else {
                    ?>
                        <div class="alert alert-info alert-dismissible fade show">
                            Aquí debes ingresar tu nueva contraseña.
                        </div>
                    <?php
                    }
                    ?>
                    <!--Alerts-->

                    <div class="mb-3 mt-3">
                        <label for="pass" class="form-label">Nueva Contraseña:</label>
                        <input type="password" class="form-control" id="pass" placeholder="Nueva Contraseña" name="pass" requiredrequiredmaxlength="60">
                    </div>
                    <div class="mb-3 mt-3">
                        <label for="cpass" class="form-label">Repita Nueva Contraseña:</label>
                        <input type="password" class="form-control" id="cpass" placeholder="Repita Nueva Contraseña" name="cpass" requiredrequiredmaxlength="60">
                    </div>

                    <div class="d-grid gap-2 mb-4">
                        <button type="submit" class="float-end btn btn-primary" name="btn-resetpass">Cambiar</button>
                    </div>
                    <div class="form-check mb-3 clearfix">
                        <label class="form-check-label float-end">
                            <a href="./">Iniciar Sesión</a>
                        </label>
                    </div>
                </form>
            </div>
        </section>
    </main>
    <footer class="p-4 d-flex justify-content-center align-items-center" style="height: 140px; background-color: #021826;">
        <p class="text-light">&copy; 2025 SchoolMaster. Todos los derechos reservados.</p>
    </footer>
    <!--Complements JS-->
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <!--Script visualización password-->
    <script src="../assets/js/password.viewer.js"></script>
</body>

</html>