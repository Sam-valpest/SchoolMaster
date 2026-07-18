<?php
require_once 'conn.php';

if ($_SESSION['role'] !== 'Auxiliar_administrativo') {
    echo "Acceso denegado, no cuenta con los permisos.";
    exit;
}

$alert = ""; // Variable para mostrar la alerta

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        // === 1. Guardar estudiante ===
        $idestudent = $_POST['idstudent'];
        $names = $_POST['names'];
        $last_name = $_POST['last_name'];
        $email = $_POST['email'];
        $birth_place = $_POST['birth_place'];
        $birthdate = $_POST['birthdate'];
        $direction = $_POST['direction'];
        $grado = $_POST['idgrado'];

        // Verificar que el estudiante no exista ya (evitar violación PK)
        $checkStudent = $conn->prepare("SELECT idstudent FROM student WHERE idstudent = ?");
        $checkStudent->execute([$idestudent]);
        if ($checkStudent->fetch(PDO::FETCH_ASSOC)) {
            $alert = "<div class='alert alert-danger mt-3'>❌ Ya existe un estudiante con documento $idestudent.</div>";
            throw new Exception("Estudiante ya registrado.");
        }

        // === 2. Verificar acudiente ===
        if (isset($_POST['use_existing']) && $_POST['use_existing'] == "1") {
            $doc_acud = $_POST['documento_acudiente_existente'];
            $sql = "SELECT idattendant FROM attendant WHERE idattendant = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$doc_acud]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row) {
                $id_acudiente = $row['idattendant'];
            } else {
                $alert = "<div class='alert alert-danger mt-3'>❌ No se encontró acudiente con documento $doc_acud.</div>";
                throw new Exception("No se encontró acudiente.");
            }
        } else {
            // Caso: acudiente nuevo
            $acud_names = $_POST['nombre_acudiente'];
            $acud_lastname = $_POST['apellido_acudiente'];
            $acud_doc = $_POST['documento_acudiente'];
            $acud_rel = $_POST['relationship'];
            $acud_phone = $_POST['telefono'];
            $acud_email = $_POST['correo'];
            $acud_direction = $_POST['direction'];

            $stmt = $conn->prepare("INSERT INTO attendant (idattendant, names, last_name, relationship, phone_number, email, direction) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$acud_doc, $acud_names, $acud_lastname, $acud_rel, $acud_phone, $acud_email, $acud_direction]);
            $id_acudiente = $acud_doc;
        }

        // === 3. Insertar estudiante ===
        $stmt = $conn->prepare("INSERT INTO student (idstudent, names, last_name, email, birth_place, birthdate, direction, grado_idgrado, attendant_idattendant) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$idestudent, $names, $last_name, $email, $birth_place, $birthdate, $direction, $grado, $id_acudiente]);

        $alert = "<div class='alert alert-success mt-3'>✅ Matrícula registrada con éxito.</div>";
    } catch (Exception $e) {
        if (!$alert) {
            $alert = "<div class='alert alert-danger mt-3'>❌ Error al registrar matrícula: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}
?>

<?= $alert ?>

<div class="m-4 p-5 rounded-5" style="background-color: #FFFFFF;">
    <h2 style="color: #028c9e;">Formulario de Matrícula</h2>
    <form method="POST" action="">
        <ul class="nav nav-tabs" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="estudiante-tab" data-bs-toggle="tab" data-bs-target="#estudiante" type="button" role="tab">Estudiante</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="acudiente-tab" data-bs-toggle="tab" data-bs-target="#acudiente" type="button" role="tab">Acudiente</button>
            </li>
        </ul>

        <div class="tab-content p-3 border border-top-0" id="myTabContent">
            <!-- ================== ESTUDIANTE ================== -->
            <div class="tab-pane fade show active" id="estudiante" role="tabpanel">
                <div class="mb-3 mt-3">
                    <label class="form-label" for="names"><span style="color: grey;">*</span>Nombre:</label>
                    <input id="names" type="text" placeholder="Ingrese su nombre" name="names" class="form-control mayus" maxlength="45" required>
                </div>
                <div class="mb-3 mt-3">
                    <label class="form-label" for="last_names"><span style="color: grey;">*</span>Apellido:</label>
                    <input id="last_names" type="text" placeholder="Ingrese su apellido" name="last_name" class="form-control mayus" maxlength="45" required>
                </div>
                <div class="mb-3 mt-3">
                    <label class="form-label" for="idstudent"><span style="color: grey;">*</span>Documento de identificación:</label>
                    <input id="idstudent" type="number" placeholder="Ingrese documento del estudiante" name="idstudent" class="form-control" min="0" maxlength="10" required>
                </div>
                <div class="mb-3 mt-3">
                    <label class="form-label" for="emails">Correo electrónico:</label>
                    <input id="emails" type="email" placeholder="Ingrese su correo electrónico" name="email" class="form-control" maxlength="254">
                </div>
                <div class="mb-3 mt-3">
                    <label class="form-label" for="birthplaces"><span style="color: grey;">*</span>Lugar de nacimiento:</label>
                    <input id="birthplaces" type="text" placeholder="Ingrese su lugar de nacimiento" name="birth_place" class="form-control mayus" maxlength="45" required>
                </div>
                <div class="mb-3 mt-3">
                    <label class="form-label" for="borndates"><span style="color: grey;">*</span>Fecha de nacimiento:</label>
                    <input id="borndates" type="date" placeholder="Ingrese su fecha de nacimiento" name="birthdate" class="form-control" required>
                </div>
                <div class="mb-3 mt-3">
                    <label class="form-label" for="direction"><span style="color: grey;">*</span>Dirección:</label>
                    <input id="direction" type="text" placeholder="Ingrese la dirección de residencia del estudiante" name="direction" class="form-control" maxlength="45" required>
                </div>
                <div class="mb-3 mt-3">
                    <label class="form-label" for="idgrado"><span style="color: grey;">*</span>Grado a matricular:</label>
                    <select class="form-select" name="idgrado" id="idgrado" required>
                        <option value="" disabled selected>-- Seleccione un grado --</option>
                        <?php
                        $query = "SELECT idgrado, name_course FROM grado";
                        $stmt = $conn->query($query);
                        if ($stmt && $stmt->rowCount() > 0) {
                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                echo '<option value="' . $row['idgrado'] . '">' . htmlspecialchars($row['name_course']) . '</option>';
                            }
                        } else {
                            echo '<option value="">No hay grados registrados</option>';
                        }
                        ?>
                    </select>
                </div>
            </div>

            <!-- ================== ACUDIENTE ================== -->
            <div class="tab-pane fade" id="acudiente" role="tabpanel">
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="toggleAcudiente" name="use_existing" value="1">
                    <label class="form-check-label" for="toggleAcudiente">¿Acudiente existente?</label>
                </div>

                <div id="buscarAcudiente" style="display:none;">
                    <label class="form-label" for="iddocumenta_existente"><span style="color: grey;">*</span>Documento del acudiente existente</label>
                    <input id="iddocumenta_existente" type="number" placeholder="Ingrese documento" name="documento_acudiente_existente" class="form-control mb-3" min="0">
                </div>

                <div id="nuevoAcudiente">
                    <div class="mb-3 mt-3">
                        <label class="form-label" for="namea"><span style="color: grey;">*</span>Nombre:</label>
                        <input id="namea" type="text" placeholder="Ingrese su nombre" name="nombre_acudiente" class="form-control mayus" maxlength="45">
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label" for="last_namea"><span style="color: grey;">*</span>Apellidos:</label>
                        <input id="last_namea" type="text" placeholder="Ingrese su apellido" name="apellido_acudiente" class="form-control mayus" maxlength="45">
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label" for="iddocumenta"><span style="color: grey;">*</span>Documento de identificación:</label>
                        <input id="iddocumenta" type="number" placeholder="Ingrese su documento" name="documento_acudiente" class="form-control" min="0">
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label" for="emaila">Correo electrónico:</label>
                        <input id="emaila" type="email" placeholder="Ingrese su correo electrónico" name="correo" class="form-control" maxlength="254">
                    </div>
                    <div class="mb-3 mt-3">
                        <label class="form-label" for="directiona">Dirección:</label>
                        <input id="directiona" type="text" placeholder="Ingrese la dirección del acudiente" name="direction" class="form-control" maxlength="45">
                    </div>
                </div>

                <div class="mb-3 mt-3">
                    <label class="form-label" for="relation"><span style="color: grey;">*</span>Relación:</label>
                    <select id="relation" name="relationship" class="form-select" required>
                        <option value="Padre">Padre</option>
                        <option value="Madre">Madre</option>
                        <option value="Pariente">Pariente</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>
                <div class="mb-3 mt-3">
                    <label class="form-label" for="phonenumber"><span style="color: grey;">*</span>N. teléfono:</label>
                    <input id="phonenumber" type="number" placeholder="Ingrese su N. de teléfono" name="telefono" class="form-control" min="0" max="9999999999" required>
                </div>
            </div>
        </div>

        <button class="btn text-white mt-3" type="submit" style="background-color: #68BDA2;">Registrar Matrícula</button>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const toggle = document.getElementById("toggleAcudiente");
    const buscarDiv = document.getElementById("buscarAcudiente");
    const nuevoDiv = document.getElementById("nuevoAcudiente");

    const docExistente = document.getElementById("iddocumenta_existente");
    const nombreAcud = document.getElementById("namea");
    const apellidoAcud = document.getElementById("last_namea");
    const docAcud = document.getElementById("iddocumenta");

    function toggleRequired() {
        if (toggle.checked) {
            buscarDiv.style.display = "block";
            nuevoDiv.style.display = "none";
            docExistente.required = true;
            nombreAcud.required = false;
            apellidoAcud.required = false;
            docAcud.required = false;
        } else {
            buscarDiv.style.display = "none";
            nuevoDiv.style.display = "block";
            docExistente.required = false;
            nombreAcud.required = true;
            apellidoAcud.required = true;
            docAcud.required = true;
        }
    }

    document.querySelectorAll('.mayus').forEach(input => {
        input.addEventListener('input', () => {
            input.value = input.value.toUpperCase();
        });
    });

    toggle.addEventListener("change", toggleRequired);
    toggleRequired();
</script>
