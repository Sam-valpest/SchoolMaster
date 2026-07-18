<?php

include_once 'conn.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if ($_SESSION['role'] !== 'Rectora') {
    echo "Acceso denegado, no cuenta con los permisos.";
    exit;
}

if (isset($_SESSION['administrator']) && isset($_SESSION['role'])) {
    $login = $conn->prepare('SELECT * FROM administrator WHERE email = ? AND role = ?');
    $login->bindParam(1, $_SESSION['administrator']);
    $login->bindParam(2, $_SESSION['role']);
    $login->execute();
    $result = $login->fetch(PDO::FETCH_ASSOC);
    if (is_array($result)) {
?>
        <!DOCTYPE html>
        <html lang="es-CO" class="h-100">

        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Inicio</title>

            <link rel="shortcut icon" href="../assets/media/logo.webp" type="image/x-icon">

            <meta name="author" content="Justapp">

            <meta name="theme-color" content="#000000">
            <meta name="MobileOptimized" content="width">
            <meta name="HandlhledFriendly" content="true">
            <meta name="mobile-web-app-capable" content="yes">
            <meta name="apple-mobile-web-app-status-bar-style" content="black-traslucent">

            <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
            <!---Scripts Bootstrap-->
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
            <!-- ENLACE A TU NUEVO ARCHIVO DE ESTILO EXTERNO -->
            <link rel="stylesheet" href="../assets/css/style_home.css">

        </head>

        <body style="background: linear-gradient(45deg, #F2F2F0, #e2e7ffff)">
            <!-- Navbar Responsive (visible solo en móviles) -->
            <nav class="navbar navbar-dark d-md-none navbar-mobile">
                <div class="container-fluid">
                    <!-- Logo y Título -->
                    <a class="navbar-brand d-flex align-items-center" href="?page=init">
                        <img src="../assets/media/logo.webp" alt="logo" height="40px" width="40px" class="d-inline-block align-text-top me-2">
                        <h2 class="text-light mb-0"><b>School</b><span style="color: #008B9D;">Master</span></h2>
                    </a>
                    <!-- Botón para abrir el menú offcanvas, ahora sin texto y con navbar-toggler -->
                    <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMobile" aria-controls="sidebarMobile">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                </div>
            </nav>

            <!-- Menú lateral para móviles (offcanvas) -->
            <div class="offcanvas offcanvas-start" tabindex="-1" id="sidebarMobile" style="background: linear-gradient(45deg, #021826, #0D208C); color: white;">
                <div class="offcanvas-header d-flex flex-column align-items-center">
                    <!-- Logo y título dentro del offcanvas-header -->
                    <div class="sidebar-header d-flex flex-column align-items-center mb-3">
                        <img src="../assets/media/logo.webp" alt="logo" height="60px" width="60px" class="mb-2">
                        <h2 class="text-light mb-0"><b>School</b><span style="color: #008B9D;">Master</span></h2>
                    </div>
                    <!-- Botón de cerrar -->
                    <button type="button" class="btn-close text-reset position-absolute top-0 end-0 me-3 mt-3" data-bs-dismiss="offcanvas" aria-label="Close" style="filter: invert(1);"></button>
                </div>
                <div class="offcanvas-body">
                    <?php
                    $currentPage = isset($_GET['page']) ? $_GET['page'] : 'init';
                    ?>
                    <!-- El contenido del menú móvil es el mismo que el del menú principal -->
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <div class="container-fluid rounded hover-grow-shadow mb-1 <?= $currentPage == 'init' ? 'custom-highlight' : '' ?>" style="border: 2px solid transparent;">
                                <a class="nav-link <?= $currentPage == 'init' ? 'fw-bold' : '' ?>" href="?page=init" style="color: white;">
                                    <i class="bi bi-house-fill"></i> Inicio
                                </a>
                            </div>
                        </li>
                        <li class="nav-item">
                            <div class="container-fluid rounded hover-grow-shadow my-1 <?= $currentPage == 'view_adn_students' ? 'custom-highlight' : '' ?>" style="border: 2px solid transparent;">
                                <a class="nav-link <?= $currentPage == 'view_adn_students' ? 'fw-bold' : '' ?>" href="?page=view_adn_students" style="color: white;">
                                    <i class="bi bi-people-fill"></i> Estudiantes
                                </a>
                            </div>
                        </li>
                        <li class="nav-item">
                            <div class="container-fluid rounded hover-grow-shadow my-1 <?= $currentPage == 'grades' ? 'custom-highlight' : '' ?>" style="border: 2px solid transparent;">
                                <a class="nav-link <?= $currentPage == 'grades' ? 'fw-bold' : '' ?>" href="?page=grades" style="color: white;">
                                    <i class="bi bi-journal-bookmark-fill"></i> Grados
                                </a>
                            </div>
                        </li>
                        <li class="nav-item">
                            <div class="container-fluid rounded hover-grow-shadow my-1 <?= $currentPage == 'admin' ? 'custom-highlight' : '' ?>" style="border: 2px solid transparent;">
                                <a class="nav-link <?= $currentPage == 'admin' ? 'fw-bold' : '' ?>" href="?page=admin" style="color: white;">
                                    <i class="bi bi-person-circle"></i> Administradores
                                </a>
                            </div>
                        </li>
                        <li class="nav-item">
                            <div class="container-fluid rounded hover-grow-shadow my-1" style="border: 2px solid transparent;">
                                <a class="nav-link" href="logout" style="color: #008B9D;">
                                    <strong><i class="bi bi-box-arrow-left"></i> Salir</strong>
                                </a>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            <?php
            // detector de pagina
            $currentPage = isset($_GET['page']) ? $_GET['page'] : 'init';
            ?>

            <!-- Sidebar en móviles -->
            <div class="sidebar p-3 d-none d-md-block" style="background: linear-gradient(45deg, #021826, #0D208C)">
                <div class="sidebar-header">
                    <img src="../assets/media/logo.webp" alt="logo" height="60px" width="60px" class="mb-2">
                    <h2 class="text-light mb-0"><b>School</b><span style="color: #008B9D;">Master</span></h2>
                </div>
                <ul class="nav flex-column">

                    <li class="nav-item">
                        <div class="container-fluid rounded hover-grow-shadow mb-1 <?= $currentPage == 'init' ? 'custom-highlight' : '' ?>" style="border: 2px solid transparent;">
                            <a class="nav-link <?= $currentPage == 'init' ? 'fw-bold' : '' ?>" href="?page=init" style="color: white;">
                                <i class="bi bi-house-fill"></i> Inicio
                            </a>
                        </div>
                    </li>

                    <li class="nav-item">
                        <div class="container-fluid rounded hover-grow-shadow my-1 <?= $currentPage == 'view_adn_students' ? 'custom-highlight' : '' ?>" style="border: 2px solid transparent;">
                            <a class="nav-link <?= $currentPage == 'view_adn_students' ? 'fw-bold' : '' ?>" href="?page=view_adn_students" style="color: white;">
                                <i class="bi bi-people-fill"></i> Estudiantes
                            </a>
                        </div>
                    </li>
                    <li class="nav-item">
                        <div class="container-fluid rounded hover-grow-shadow my-1 <?= $currentPage == 'admin' ? 'custom-highlight' : '' ?>" style="border: 2px solid transparent;">
                            <a class="nav-link <?= $currentPage == 'admin' ? 'fw-bold' : '' ?>" href="?page=admin" style="color: white;">
                                <i class="bi bi-person-circle"></i> Administradores
                            </a>
                        </div>
                    </li>
                    <li class="nav-item">
                        <div class="container-fluid rounded hover-grow-shadow my-1 <?= $currentPage == 'grades' ? 'custom-highlight' : '' ?>" style="border: 2px solid transparent;">
                            <a class="nav-link <?= $currentPage == 'grades' ? 'fw-bold' : '' ?>" href="?page=grades" style="color: white;">
                                <i class="bi bi-journal-bookmark-fill"></i> Grados
                            </a>
                        </div>
                    </li>
                    <li class="nav-item">
                        <div class="container-fluid rounded hover-grow-shadow my-1" style="border: 2px solid transparent;">
                            <a class="nav-link" href="logout" style="color: #008B9D;">
                                <strong><i class="bi bi-box-arrow-left"></i> Salir</strong>
                            </a>
                        </div>
                    </li>
                </ul>
            </div>

            <main>
                <?php
                //Controlador de modulos o subpáginas
                $page = isset($_GET['page']) ? strtolower($_GET['page']) : 'homep';
                require_once $page . '.php';

                if ($page == 'homep') {
                    require_once 'init.php';
                }
                ?>
            </main>
            <script src="../assets/js/bootstrap.bundle.min.js"></script>
        </body>

        </html>
<?php
    }
} else {
    header('Location: ../');
}
?>