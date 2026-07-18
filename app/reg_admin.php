<?php
require_once 'conn.php';

if ($_SESSION['role'] !== 'Rectora') {
    echo "Acceso denegado, no cuenta con los permisos.";
    exit;
}

if (isset($_POST['btn-reg'])) {
    $insert = $conn->prepare('INSERT INTO administrator(names,last_name,idadministrator,role,birthdate,email,password) VALUES(?,?,?,?,?,?,?)');
    $insert->bindParam(1, $_POST['names']);
    $insert->bindParam(2, $_POST['last_name']);
    $insert->bindParam(3, $_POST['id_document']);
    $insert->bindParam(4, $_POST['role']);
    $insert->bindParam(5, $_POST['birthdate']);
    $insert->bindParam(6, $_POST['email']);
    $pass = password_hash($_POST['pass'], PASSWORD_DEFAULT);
    $insert->bindParam(7, $pass);

    /* Data Validation */
    $search = $conn->prepare('SELECT * FROM administrator WHERE idadministrator = ?');
    $search->bindParam(1, $_POST['id_document']);
    $search->execute();
    $result = $search->fetch(PDO::FETCH_ASSOC);

    // Validar si el correo ya existe
    $searchEmail = $conn->prepare('SELECT * FROM administrator WHERE email = ?');
    $searchEmail->bindParam(1, $_POST['email']);
    $searchEmail->execute();
    $resultEmail = $searchEmail->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        $msg = array("El documento de identidad ya existe", "danger");
    } elseif ($resultEmail) {
        $msg = array("El correo ya está registrado", "danger");
    } elseif ($insert->execute()) {
        $msg = array("Usuario Creado", "success");
    } else {
        $msg = array("Usuario no Creado", "danger");
    }
}

?>
<div class="m-4 p-5 rounded-5" style="background-color: #FFFFFF;">
    <form style="margin-top: 10px;" action="" method="post" enctype="application/x-www-form-urlencoded">
        <h1 style="color: #028c9e;">Registrar Administrador</h1>
        <!--Alerts-->
        <?php if (isset($msg)) { ?>

            <div class="m-3 alert alert-<?php echo $msg[1]; ?> alert-dismissible">
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                <?php echo $msg[0]; ?>.
            </div>

        <?php } ?>
        <!--Alerts-->
        <div class="mb-3 mt-3">
            <label for="names" class="form-label"><span style="color: grey;">*</span>Nombre:</label>
            <input type="text" class="form-control mayus" id="names" placeholder="Ingrese Nombre del Nuevo Administrador"
                name="names" requiredrequiredmaxlength="45">
        </div>
        <div class="mb-3 mt-3">
            <label for="last_name" class="form-label"><span style="color: grey;">*</span>Apellidos:</label>
            <input type="text" class="form-control mayus" id="last_name" placeholder="Ingrese Apellidos del Nuevo Administrador"
                name="last_name" requiredrequiredmaxlength="45">
        </div>
        <div class="mb-3 mt-3">
            <label for="id_document" class="form-label"><span style="color: grey;">*</span>Documento de Identidad:</label>
            <input type="text" class="form-control" id="id_document" name="id_document"
                placeholder="Ingrese Documento de Identidad del Nuevo Administrador" requiredrequiredmaxlength="10"
                title="El documento de identidad debe contener solo números enteros">
        </div>
        <div class="mb-3 mt-3">
            <label for="role" class="form-label"><span style="color: grey;">*</span>Rol:</label>
            <select class="form-control" id="role" name="role" required>
                <option value="" disabled selected>Seleccione un rol</option>
                <option value="Rectora">Rector@</option>
                <option value="Auxiliar_administrativo">Secretari@</option>
                <option value="Coordinadora">Coordinador@</option>
                <option value="Docente">Profesor@</option>
            </select>
        </div>
        <div class="mb-3 mt-3">
            <label for="birthdate" class="form-label"><span style="color: grey;">*</span>Fecha de Nacimiento</label>
            <input type="date" class="form-control" id="birthdate" name="birthdate" required>
        </div>
        <div class="mb-3 mt-3">
            <label for="email" class="form-label"><span style="color: grey;">*</span>Correo Electronico:</label>
            <input type="email" class="form-control" id="email" placeholder="Ingrese Correo Electronico del Nuevo Administrador" name="email"
                requiredrequiredmaxlength="254">
        </div>

        <div class="mb-3">
            <label for="pass" class="form-label"><span style="color: grey;">*</span>Contraseña:</label>
            <div class="input-group">
                <input type="password" class="form-control" id="password"
                    placeholder="Ingrese Contraseña del Nuevo Administrador" name="pass" requiredrequiredmaxlength="60">
                <span class="input-group-text" onclick="pass_show_hide();">
                    <i class="bi bi-eye-fill d-none" id="showeye"></i>
                    <i class="bi bi-eye-slash-fill" id="hideeye"></i>
                </span>
            </div>
        </div>
        <div class="d-grid">
            <button class="btn text-white" type="submit" name="btn-reg" style="background-color: #68BDA2;">Registrar</button>
        </div>
    </form>
</div>
<script src="../assets/js/password.viewer.js"></script>

<script>
    document.querySelectorAll('.mayus').forEach(input => {
        input.addEventListener('input', () => {
            input.value = input.value.toUpperCase();
        });
    });
</script>