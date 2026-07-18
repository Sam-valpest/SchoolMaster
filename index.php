<?php

/*Validación de usuarios
Seguridad de la aplicación*/

include 'app/conn.php';
session_start();

/*Validar si el usuario ya se encuentra Logueado
Si el usuario ya se encuentra logueado, redirigirlo a la pagina de inicio */

/*if (isset($_SESSION['administrator'])) {
    header('Location: app/home');
    exit();
}*/

if (isset($_POST['btn-login'])) {
    $login = $conn->prepare('SELECT * FROM administrator WHERE email = ?');
    $login->bindParam(1, $_POST['email']);
    $login->execute();
    $result = $login->fetch(PDO::FETCH_ASSOC);

    if (is_array($result)) {
        
        // --- Nuevo bloque de validación para el campo 'active' ---
        if ($result['active'] == 0) {
            $msg = array("Usuario inhabilitado", "danger");
        } 
        // --- Fin del nuevo bloque ---
        else { 
            if (password_verify($_POST['password'], $result['password'])) {

                switch ($result['role']) {
                    case 'Rectora':
                        $_SESSION['administrator'] = $result['email'];
                        $_SESSION['idadministrator'] = $result['idadministrator'];
                        $_SESSION['role'] = $result['role'];
                        header('Location: app/homep');
                        break;
                    case 'Coordinadora':
                        $_SESSION['administrator'] = $result['email'];
                        $_SESSION['idadministrator'] = $result['idadministrator'];
                        $_SESSION['role'] = $result['role'];
                        header('Location: app/homec');
                        break;
                    case 'Auxiliar_administrativo':
                        $_SESSION['administrator'] = $result['email'];
                        $_SESSION['idadministrator'] = $result['idadministrator'];
                        $_SESSION['role'] = $result['role'];
                        header('Location: app/homes');
                        break;
                    case 'Docente':
                        $_SESSION['administrator'] = $result['email'];
                        $_SESSION['idadministrator'] = $result['idadministrator'];
                        $_SESSION['role'] = $result['role'];
                        header('Location: app/homet');
                        break;
                    default:
                        header('Location: ./');
                        break;
                }
            } else {
                $msg = array("Contraseña incorrecta", "warning");
            }
        }
    } else {
        $msg = array("El correo no existe", "danger");
    }
}
?>

<!DOCTYPE html>
<html lang="es-CO">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SchoolMaster | Sistema de Gestión Escolar</title>
    <link rel="shortcut icon" href="assets/media/logo.webp" type="image/x-icon">
    <meta name="author" content="Justapp">
    <meta name="robots" content="index, follow">
    <meta name="description" content="Schoolmaster, el mejor sistema de gestión administrativa escolar de la I.E.FC.D">
    <meta name="keywords"
        content="SchoolMaster, Schoolmaster, SCHOOLMASTER, schoolmaster, Sistema de gestión, SISTEMA DE GESTIÓN, sistema de gestión, Gestión, GESTIÓN, gestion, Administración escolar, ADMINISTRACIÓN ESCOLAR, administración escolar, Directivas docentes, DIRECTIVAS DOCENTES, directivas docentes, Gestión docente, GESTIÓN DOCENTE, gestión docente">
    <!-- META SOCIAL (para compartir en redes) -->
    <meta property="og:title" content="SchoolMaster - Sistema de Gestión Escolar">
    <meta property="og:description" content="Schoolmaster, el mejor sistema de gestión administrativa escolar de la I.E.FC.D">
    <meta property="og:image" content="https://schoolmaster.top/assets/media/logo.webp">
    <meta property="og:url" content="https://schoolmaster.top/">
    <meta property="og:type" content="website">
    <meta name="theme-color" content="#008b9d">
    <meta name="MobileOptimized" content="width">
    <meta name="HandlhledFriendly" content="true">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-wep-app-status-bar-style" content="black-translucent">
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style_index.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script type="text/javascript">
        window.onhashchange = function() {
            window.history.pushState('', document.title, window.location.pathname)
        }
    </script>
</head>

<body style="background-color: rgb(242, 242, 240);">


    <div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background-color: rgba(242, 242, 242, 0.8);">
                <div class="modal-header justify-content-center" style="background-color: rgba(242, 242, 242, 0.8);">
                    <i class="bi bi-person-circle d-flex justify-content-center m-2" style="font-size: 25px; color: #008B9D;"></i>
                    <h5 class="modal-title" style="color: #008B9D;" id="loginModalLabel">Iniciar sesión</h5>
                    <button type="button" class="btn-close btn-grow" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <?php if (isset($msg)) { ?>

                    <div class="m-3 alert alert-<?php echo $msg[1]; ?> alert-dismissible">
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        <?php echo $msg[0]; ?>.
                    </div>

                <?php } ?>
                <div class="modal-body rounded" style="background-color: rgba(242, 242, 242, 0.8);">
                    <form action="" method="post" enctype="application/x-www-form-urlencoded">
                        <label for="email" class="form-label">Correo electronico:</label>
                        <div class="input-group mb-3">
                            <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                            <input type="email" class="form-control" id="email" placeholder="Ingresa tu correo" name="email" required>
                        </div>
                        <label for="password" class="form-label">Contraseña:</label>
                        <div class="input-group mb-3">
                            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                            <input type="password" class="form-control" id="password" placeholder="Ingresa tu contraseña" name="password" required>
                            <span class="input-group-text" onclick="pass_show_hide();">
                                <i class="bi bi-eye-fill d-none" id="showeye"></i>
                                <i class="bi bi-eye-slash-fill" id="hideeye"></i>
                            </span>
                        </div>
                        <button name="btn-login" type="submit" class="btn w-100 text-white grow" style="background-color: #68BDA2;">Ingresar</button>
                        <div class="text-center mt-3">
                            <a href="app/pass_recovery.php">¿Olvidaste tu contraseña?</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <header>
        <nav id="mainNavbar" class="navbar navbar-expand-lg fixed-top custom-navbar">
            <div class="container-fluid">
                <div class="d-flex align-items-center w-100" id="navbarBrandContent">
                    <img src="assets/media/logo.webp" alt="logo" height="60px" width="60px" class="me-2">
                    <div class="d-flex align-items-center">
                        <h2 class="text-dark mb-0"><b>School</b><span style="color: #008B9D;">Master</span></h2>
                    </div>
                </div>

                <button class="navbar-toggler d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#collapsibleNavbar"
                    aria-controls="collapsibleNavbar" aria-expanded="false" aria-label="Toggle navigation" id="mobileMenuToggle" style="border: none !important; position: absolute;">
                </button>

                <!-- Eliminar el botón hamburguesa -->

                <div class="collapse navbar-collapse" id="collapsibleNavbar">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item">
                            <strong><a class="nav-link bold" style="color: #008B9D;" href="#main">Inicio</a></strong>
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
                        <li class="nav-item" style="white-space: nowrap;">
                            <a href="#" class="nav-link text-dark" data-bs-toggle="modal" data-bs-target="#loginModal"><b>Iniciar Sesión</b></a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>
    <main>
        <section id="main" class="justify-content-center p-5 align-items-start d-flex flex-column" style="height: 100vh;">
            <div class="overlay"></div>
            <div class="contenido">
                <h1 class="text-light display-3 m-0" style="font-weight: 600">School<span style="color: #008B9D;">Master</span></h1>
                <p class="fs-4">Tu mejor opción en gestión administrativa en educación.</p>
                <div class="grow">
                    <button type="button" class="btn text-white grow" data-bs-toggle="modal" data-bs-target="#loginModal" style="background-color: #68BDA2;">Empieza ahora</button>
                </div>
            </div>
        </section>
        <section id="about-us">
            <div class="row w-auto h-auto d-flex justify-content-center rounded-5 align-items-center m-4 grow-section slide-up" style="background-color: white;">
                <div class="col-md-6 p-4 d-flex flex-column align-items-start justify-content-center">
                    <h1 class="display-4" style="color: #008B9D;"><b>¿Quiénes Somos?</b></h1>
                    <p class="fs-5">Somos un equipo de estudiantes de ultimo grado inspirados por mejorar las
                        condiciones laborales de el personal administrativo de las instituciones educativas, creando
                        “SchoolMaster” como nuestro proyecto de grado.</p>
                </div>
                <div class="col-md-6 p-4 d-flex justify-content-center align-items-center">
                    <div class="rounded-4 p-3" style="background-color: #68BDA2;">
                        <img class="d-flex align-items-center rounded-4" style="height: 20rem; width: 100%; object-fit: cover;"
                            src="assets/media/us.jpg" alt="imagen ilustrativa de IEFCD">
                    </div>
                </div>
            </div>
            <div>

                <section id="identy">
                    <div class="row w-auto h-auto d-flex justify-content-center align-items-stretch m-4">
                        <div class="col-sm-12 col-md-4 col-lg-4 d-flex mb-4">
                            <div class="caja rounded-5 grow-section w-100 slide-up d-flex flex-column">
                                <h1 class="text-center" style="color: #008B9D;">Misión</h1>
                                <p class="flex-grow-1">Nuestra misión es mejorar la gestión de la institución educativa Celia Duque a través de una plataforma digital eficiente y segura, que facilite la comunicación entre docentes, estudiantes y familias, y que optimice los procesos administrativos.</p>
                            </div>
                        </div>
                        <div class="col-sm-12 col-md-4 col-lg-4 d-flex mb-4">
                            <div class="caja rounded-5 grow-section w-100 slide-up d-flex flex-column">
                                <h1 class="text-center" style="color: #008B9D;">Visión</h1>
                                <p class="flex-grow-1">Nuestro sitio web, busca reducir la carga administrativa, mediante herramientas accesibles que permitan hacer la experiencia administrativa mas eficiente a partir del aplicativo “SchoolMaster”.</p>
                            </div>
                        </div>
                        <div class="col-sm-12 col-md-4 col-lg-4 d-flex mb-4">
                            <div class="caja rounded-5 grow-section w-100 slide-up d-flex flex-column">
                                <h1 class="text-center" style="color: #008B9D;">Objetivo</h1>
                                <p class="flex-grow-1">Este proyecto tiene como objetivo optimizar la eficiencia de los procesos manuales en la institución, incluyendo la gestión de matrículas e informes como anotaciones y suspensiones. También se pretende crear un horario accesible para los estudiantes, lo que ayudará en la organización de las actividades académicas.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="comunity">
                    <div>
                        <h1 class="community-title slide-up">
                            Comunidad SchoolMaster
                        </h1>

                        <section class="container-fluid">
                            <div class="row d-flex justify-content-center align-items-stretch">
                                <div class="col-sm-6 col-md-4 col-lg-3 d-flex align-items-stretch mb-4">
                                    <div class="caja rounded-5 grow-section w-100 slide-up d-flex flex-column">
                                        <img src="assets/media/logo1.png" alt="logo" height="120px" width="120px" class="d-block mx-auto mb-3">
                                        <h1 class="text-center" style="color: #008B9D;">Docentes</h1>
                                        <ul class="list-unstyled">
                                            <li>
                                                <i class="bi bi-file-earmark-person"></i> Edición de su perfil
                                            </li>
                                             <li>
                                            <i class="bi bi-file-earmark-pdf-fill"></i> Exportación de formatos
                                            </li>
                                            <li>
                                                <i class="bi bi-file-earmark-zip-fill"></i> Realización y visualización de observadores
                                            </li>
                                            <li>
                                                 <i class="bi bi-journal-text"></i> Vizualización de hojas de vida
                                            </li>
                                            <li>
                                                <i class="bi bi-journal-bookmark-fill"></i> Visualizacion de grados
                                            </li>
                                        </ul>
                                    </div>
                                </div>

                                <div class="col-sm-6 col-md-4 col-lg-3 d-flex align-items-stretch mb-4">
                                    <div class="caja rounded-5 grow-section w-100 slide-up d-flex flex-column">
                                        <img src="assets/media/logo2.png" alt="logo" height="120px" width="120px" class="d-block mx-auto mb-3">
                                        <h1 class="text-center" style="color: #008B9D;">Rector</h1>
                                        <ul class="list-unstyled">
                                            <li>
                                                <i class="bi bi-file-earmark-person"></i> Edición de su perfil
                                            </li>
                                            <li>
                                                <i class="bi bi-person-circle"></i> Registro, habilitar e inhabilitar administradores
                                            </li>
                                            <li>
                                           <i class="bi bi-file-earmark-pdf-fill"></i> Exportación de formatos
                                            </li>
                                            <li>
                                                <i class="bi bi-person-vcard-fill"></i> Visualizacion de matriculas
                                            </li>
                                            <li>
                                                 <i class="bi bi-journal-text"></i> Vizualización de hojas de vida
                                            </li>
                                            <li>
                                                <i class="bi bi-file-earmark-zip-fill"></i> Realización y visualización de bservadores
                                            </li>
                                            <li>
                                                <i class="bi bi-shield-lock-fill"></i> Seguridad del sistema
                                            </li>
                                            <li>
                                                <i class="bi bi-journal-bookmark-fill"></i> Visualizacion de grados
                                            </li>
                                        </ul>
                                    </div>
                                </div>

                                <div class="col-sm-6 col-md-4 col-lg-3 d-flex align-items-stretch mb-4">
                                    <div class="caja rounded-5 grow-section w-100 slide-up d-flex flex-column">
                                        <img src="assets/media/logo3.png" alt="logo" height="120px" width="120px" class="d-block mx-auto mb-3">
                                        <h1 class="text-center" style="color: #008B9D;">Coordinador</h1>
                                        <ul class="list-unstyled">
                                            <li>
                                                <i class="bi bi-file-earmark-person"></i> Edición de su perfil
                                            </li>
                                             <li>
                                            <i class="bi bi-file-earmark-pdf-fill"></i> Exportación de formatos
                                            </li>
                                            <li>
                                                <i class="bi bi-file-earmark-zip-fill"></i> Realización y visualización de observadores
                                            </li>
                                            <li>
                                                 <i class="bi bi-journal-text"></i> Vizualización de hojas de vida
                                            </li>
                                            <li>
                                                <i class="bi bi-journal-bookmark-fill"></i> Visualizacion de grados
                                            </li>
                                        </ul>
                                    </div>
                                </div>

                                <div class="col-sm-6 col-md-4 col-lg-3 d-flex align-items-stretch mb-4">
                                    <div class="caja rounded-5 grow-section w-100 slide-up d-flex flex-column">
                                        <img src="assets/media/logo4.png" alt="logo" height="120px" width="120px" class="d-block mx-auto mb-3">
                                        <h1 class="text-center" style="color: #008B9D;">Auxiliar administrativo</h1>
                                        <ul class="list-unstyled">
                                            <li>
                                                <i class="bi bi-file-earmark-person"></i> Edición de su perfil
                                            </li>
                                             <li>
                                            <i class="bi bi-file-earmark-pdf-fill"></i> Exportación de formatos
                                            </li>
                                            <li>
                                                <i class="bi bi-person-vcard-fill"></i> Crear y eliminar matriculas  
                                            </li>
                                            <li>
                                                 <i class="bi bi-journal-text"></i> Vizualización y edición de hojas de vida
                                            </li>
                                            <li>
                                                <i class="bi bi-file-earmark-zip-fill"></i> Vizualización de observadores
                                            </li>

                                            <li>
                                                <i class="bi bi-journal-bookmark-fill"></i> Visualizacion, creación y eliminación de grupos
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section id="contact" class="w-auto h-auto">
                            <div class="w-auto rounded-5 p-5 m-4 grow-section slide-up" style="height: auto; background-color: white;">
                                <h1 style="font-weight: 600; color: #008B9D;">Contáctanos</h1>
                                <ul class="fs-5">
                                    <li><a style="color: #008B9D;" href="mailto:schoolmaster3101@gmail.com">Schoolmasterifcd@gmail.com</a></li>
                                    <li><i class="bi bi-instagram" style="color: #008B9D;"></i><a style="color: #008B9D;" href="https://www.instagram.com/schoolmaster_ifcd/">@SchoolMaster_ifcd</a></li>
                                </ul>
                            </div>
                        </section>
    </main>
    <footer class="p-4 d-flex justify-content-center align-items-center" style="height: 140px; background-color: #021826;">
        <p class="text-light">&copy; 2025 SchoolMaster. Todos los derechos reservados.</p>
    </footer>
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            <?php if (isset($msg)) { ?>
                let loginModal = new bootstrap.Modal(document.getElementById('loginModal'));
                loginModal.show();
            <?php } ?>
        });
    </script>
    <script>
        window.addEventListener('scroll', function() {
            const navbar = document.getElementById('mainNavbar');
            if (window.scrollY > 100) {
                navbar.classList.add('nav-scrolled');
            } else {
                navbar.classList.remove('nav-scrolled');
            }
        });
    </script>
    <script src="assets/js/bootstrap.bundle.js"></script>
    <script type="text/javascript"></script>
    <script src="assets/js/password.viewer.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                    } else {
                        entry.target.classList.remove('visible');
                    }
                });
            }, {
                threshold: 0.1
            });

            const elements = document.querySelectorAll('.slide-up');
            elements.forEach(el => {
                observer.observe(el);
            });
        });


        document.addEventListener('DOMContentLoaded', function() {
            const logoContainer = document.getElementById('navbarBrandContent');
            const mobileToggle = document.getElementById('mobileMenuToggle');

            // Solo aplicar el evento si estamos en móvil (o en el punto de quiebre del toggler)
            logoContainer.addEventListener('click', function() {
                // Comprobamos si el botón hamburguesa está visible
                // Si la visibilidad es 'none', significa que estamos en PC (>=lg) y no hacemos nada.
                if (window.getComputedStyle(mobileToggle).display !== 'none') {
                    mobileToggle.click();
                }
            });
        });
    </script>
</body>

</html>