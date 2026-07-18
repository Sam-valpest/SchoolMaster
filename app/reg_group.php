<?php
require_once 'conn.php';

if (isset($_POST['btn-reg'])) {
    $insert = $conn->prepare('INSERT INTO grado(name_course,course,num_course) VALUES(?,?,?)');
    $insert->bindParam(1, $_POST['name_course']);
    $insert->bindParam(2, $_POST['course']);
    $insert->bindParam(3, $_POST['num_course']);

    /* Data Validation */
    $search = $conn->prepare('SELECT * FROM grado WHERE name_course = ?');
    $search->bindParam(1, $_POST['name_course']);
    $search->execute();
    $result = $search->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        $msg = array("El nombre del grupo ya existe", "danger");
    } elseif ($insert->execute()) {
        $msg = array("Grupo Creado", "success");
    } else {
        $msg = array("Grupo no Creado", "danger");
    }
}

?>
<div class="m-4 p-5 rounded-5" style="background-color: #FFFFFF;">
    <form style="margin-top: 10px;" action="" method="post" enctype="application/x-www-form-urlencoded">
        <h1 style="color: #028c9e;">Registrar Grado</h1>
        <!--Alerts-->
        <?php if (isset($msg)) { ?>

            <div class="m-3 alert alert-<?php echo $msg[1]; ?> alert-dismissible">
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                <?php echo $msg[0]; ?>.
            </div>

        <?php } ?>
        <!--Alerts-->
        <div class="mb-3 mt-3">
            <label for="name_course" class="form-label"><span style="color: grey;">*</span>Nombre del Grupo:</label>
            <input type="text" class="form-control" id="name_course" placeholder="Ingrese El Nombre del Grupo"
                name="name_course" required>
        </div>
        <div class="mb-3 mt-3">
            <label for="course" class="form-label"><span style="color: grey;">*</span>Grado:</label>
            <select class="form-control" id="course" name="course" required>
                <option value="" disabled selected>Seleccione un grado</option>
                <option value="0">0</option>
                <option value="1">1</option>
                <option value="2">2</option>
                <option value="3">3</option>
                <option value="4">4</option>
                <option value="5">5</option>
                <option value="6">6</option>
                <option value="7">7</option>
                <option value="8">8</option>
                <option value="9">9</option>
                <option value="10">10</option>
                <option value="11">11</option>
            </select>
        </div>
        <div class="mb-3 mt-3">
            <label for="num_course" class="form-label"><span style="color: grey;">*</span>Número del Grupo:</label>
            <input type="number" class="form-control" id="num_course" placeholder="Ingrese el número del grupo"
                name="num_course" required>
        </div>
        <div class="d-grid">
            <button class="btn text-white" type="submit" name="btn-reg" style="background-color: #68BDA2;">Registrar</button>
        </div>
    </form>
</div>
<script src="../assets/js/password.viewer.js"></script>