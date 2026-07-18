<?php
if (isset($_POST['btn-update'])) {
    $nuevocorreo = $_POST['email'];
    $correoactual = $_POST['emailcurrent'];
    $adminid = $_SESSION['idadministrator'];

    // Verificar si el correo ya existe en otro administrador
    if ($nuevocorreo !== $correoactual) {
        $check = $conn->prepare("SELECT * FROM administrator WHERE email = ? AND idadministrator != ?");
        $check->bindParam(1, $nuevocorreo);
        $check->bindParam(2, $adminid);
        $check->execute();
        $exists = $check->fetchColumn();

        if ($exists > 0) {
            $_SESSION['update_danger'] = "El correo ya está en uso";
        } else {
            updateprofile();
        }
    } else {
        updateprofile();
    }
}

// Función actualizar perfil
function updateprofile() {
    global $conn;
    $adminid = $_SESSION['idadministrator'];

    $updprofile = $conn->prepare("UPDATE administrator 
        SET names = ?, last_name = ?, email = ?, birthdate = ?, picture = ?, aboutme = ? 
        WHERE idadministrator = ?");
    
    $updprofile->bindParam(1, $_POST['names']);
    $updprofile->bindParam(2, $_POST['last_name']);
    $updprofile->bindParam(3, $_POST['email']);
    $updprofile->bindParam(4, $_POST['birthdate']);

    // --- Manejo de imagen ---
    $name = $_FILES['picture']['name'];
    $tmp_name = $_FILES['picture']['tmp_name'];
    $folder = "profile/";

    if (!empty($name)) {
        // El usuario subió una nueva imagen
        $oldPic = $_POST['picture_current'] ?? null;
        if ($oldPic && file_exists($oldPic) && basename($oldPic) !== "picture.png") {
            unlink($oldPic); // eliminar archivo anterior
        }
        $ext = pathinfo($name, PATHINFO_EXTENSION);
        $newName = "profilepic" . $adminid . "." . $ext;
        $way = $folder . $newName;
        move_uploaded_file($tmp_name, $way);
    } else {
        // No se subió nueva imagen, mantener la actual
        $way = $_POST['picture_current'] ?? "profile/picture.png";
    }

    $updprofile->bindParam(5, $way);
    $updprofile->bindParam(6, $_POST['aboutme']);
    $updprofile->bindParam(7, $adminid);

    if ($updprofile->execute()) {
        $_SESSION['update_success'] = "Perfil actualizado correctamente ✅";
    } else {
        $_SESSION['update_danger'] = "Hubo un error al actualizar el perfil ❌";
    }
}

?>

<!-- Mostrar alertas Bootstrap -->
<?php if (isset($_SESSION['update_success'])): ?>
    <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
        <?php echo $_SESSION['update_success']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <script>
        // Recargar solo una vez
        if (!sessionStorage.getItem("reloaded")) {
            sessionStorage.setItem("reloaded", "true");
            location.reload();
        } else {
            sessionStorage.removeItem("reloaded");
        }
    </script>
    <?php unset($_SESSION['update_success']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['update_danger'])): ?>
    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
        <?php echo $_SESSION['update_danger']; unset($_SESSION['update_danger']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>


<!--Alerts-->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    #welcome {
        display: inline-block;
        width: auto;
        /* Asegura que el ancho se ajuste al contenido */
        background: linear-gradient(to right, #68BDA2, #0396A6);
        -webkit-background-clip: text;
        /* Recorta el fondo al texto (Chrome, Safari) */
        background-clip: text;
        /* Recorta el fondo al texto (estándar) */
        color: transparent;
        /* Hace el texto transparente para que se vea el fondo */
        white-space: nowrap;
        /* Opcional: evita que el texto se divida en varias líneas */
    }
</style>
<div class="m-4 p-5 rounded-5" style="background-color: #FFFFFF;">
    <!-- Foto + Nombre -->
    <div class="row align-items-center mb-3">
        <div class="col-12 col-md-2 text-center">
            <img src="<?php echo $result['picture']; ?>" alt="imagen inicio sesion" class="rounded-circle mb-2" style="width: 150px; height: 150px;">
        </div>
        <div class="col-12 col-md-8 text-center text-md-start">
            <h1 id="welcome" class="fw-bold">¡Bienvenid@!</h1>
            <p class="fs-4 mb-1">
                <strong><?php echo $result['names'] . " " . $result['last_name']; ?></strong>
                <button type="button" onclick="abrirModal()" class="btn btn-link p-0 ms-2 align-middle" title="Editar perfil" style="vertical-align: middle;">
                    <i class="bi bi-pencil-square fs-5" style="color: #0396A6;"></i>
                </button>
            </p>
            <p class="text-muted mb-0"><?php echo $result['role']; ?></p>
        </div>
        <div class="col-12 col-md-2 text-center">
            <!-- Puedes dejar vacío o agregar otra información aquí -->
        </div>
    </div>

    <!-- Datos -->
    <div class="col-12 col-md-9">
        <div class="row">
            <div class="col-12 col-md-6 mb-2">
                <strong>Correo:</strong><br>
                <hr style="margin: 4px 0 4px 0; border: none; border-top: 1px solid #6b757d;">
                <p><?php echo $result['email']; ?></p>
            </div>
            <div class="col-12 col-md-6 mb-2">
                <strong>Registro de inicio:</strong><br>
                <hr style="margin: 4px 0 4px 0; border: none; border-top: 1px solid #6b757d;">
                <p><?php echo $result['regdate']; ?></p>
            </div>
            <div class="col-12 col-md-6 mb-2">
                <strong>Fecha de nacimiento:</strong><br>
                <hr style="margin: 4px 0 4px 0; border: none; border-top: 1px solid #6b757d;">
                <p><?php echo $result['birthdate']; ?></p>
            </div>
            <div class="col-12 col-md-6 mb-2">
                <strong>Sobre mí:</strong><br>
                <hr style="margin: 4px 0 4px 0; border: none; border-top: 1px solid #6b757d;">
                <p><?php echo $result['aboutme']; ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Modal Bootstrap básico -->
<div class="modal fade" id="miModal" tabindex="-1" aria-labelledby="modalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content rounded-4" style="border: none;">
            <div class="modal-body">
                <h2 class="text-center mb-4" style="color: #028c9e;">Editar Perfil</h2>
                <form method="post" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="names" class="form-label">Nombre Completo:</label>
                        <input type="text" class="form-control" id="names" name="names" placeholder="Ingrese su Nombre Completo" value="<?php echo $result['names']; ?>">
                    </div>
                    <div class="mb-3">
                        <label for="last_name" class="form-label">Apellido:</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" placeholder="Ingrese su Apellido" value="<?php echo $result['last_name']; ?>">
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Correo:</label>
                        <input type="email" class="form-control" id="email" name="email" placeholder="Ingrese su Correo" value="<?php echo $result['email']; ?>">
                        <input type="hidden" name="emailcurrent" value="<?php echo $result['email']; ?>">
                    </div>
                    <div class="mb-3">
                        <label for="borndate" class="form-label">Fecha de Nacimiento:</label>
                        <input type="date" class="form-control" id="borndate" name="birthdate" value="<?php echo $result['birthdate']; ?>">
                    </div>
                    <input type="hidden" name="picture_current" value="<?php echo $result['picture']; ?>">
                    <div class="mb-3">
                        <label for="picture" class="form-label">Foto de perfil</label>
                        <input class="form-control" type="file" name="picture" id="picture">
                    </div>
                    <div class="mb-3">
                        <label for="aboutme" class="form-label">Sobre Mí:</label>
                        <textarea id="aboutme" name="aboutme" class="form-control" rows="2" placeholder="Escribe Algo..."><?php echo $result['aboutme']; ?></textarea>
                    </div>
                    <button type="submit" name="btn-update" class="btn w-100" style="background-color: #61baa2; color: #fff;">Guardar</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Bootstrap -->


<script>
    function abrirModal() {
        var modal = new bootstrap.Modal(document.getElementById('miModal'));
        modal.show();
    }

    // Opcional: cerrar al hacer clic fuera del modal
    window.onclick = function(event) {
        const modal = document.getElementById("miModal");
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>