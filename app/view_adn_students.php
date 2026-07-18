<?php
if ($_SESSION['role'] == 'Auxiliar_administrativo'){
    echo "Acceso denegado, no cuenta con los permisos.";
    exit;
}
?>

<link rel="stylesheet" href="../assets/datatables/datatables.min.css">
<style>
    /* Estilos para los botones de DataTables */
    .btn-custom-color {
        background-color: #008B9D !important;
        color: white !important;
        border-color: #008B9D !important;
    }

    .btn-custom-color:hover {
        background-color: #17b7c5ff !important;
        border-color: #17b7c5ff !important;
        color: white !important;
    }

    .btnsee {
        background-color: #008B9D;
        color: white;
    }

    /* Estilo para el botón "Ver" de Acudiente (usa .btnsee) */
    .btnsee:hover {
        background-color: #17b7c5ff !important;
        border-color: #17b7c5ff !important;
        color: white !important;
    }
    
    /* Estilo base para el botón de Observadores */
    .btn-observer {
        background-color: #68BDA2;
        color: white;
        border-color: #68BDA2;
    }

    /* Estilo para el botón de Observadores al pasar el mouse/hacer click */
    .btn-observer:hover,
    .btn-observer:focus,
    .btn-observer:active {
        /* Un tono más claro que #68BDA2 para el efecto deseado */
        background-color: #84D2BB !important;
        border-color: #84D2BB !important;
        color: white !important;
    }
</style>

<?php if (isset($delmsg)) { ?>
    <div class="alert alert-<?php echo $delmsg[1]; ?> alert-dismissible">
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        <strong>Alerta!</strong> <?php echo $delmsg[0]; ?>.
    </div>
<?php } ?>

<!-- Manejo de la creación de anotaciones -->

<?php
if (isset($_POST['btn-create-anotation'])) {
    try {
        // Validación del student_idestudent
        $studentId = $_POST['student_idstudent'];
        $adminId = $_SESSION['idadministrator'];

        if (empty($studentId)) {
            throw new Exception("El ID del estudiante no puede estar vacío");
        }

        if (empty($_POST['type'])) {
            throw new Exception("El tipo de anotación es requerido");
        }

        if (empty($_POST['description'])) {
            throw new Exception("La descripción es requerida");
        }

        $check = $conn->prepare("SELECT idstudent FROM student WHERE idstudent = ?");
        $check->bindParam(1, $studentId);
        $check->execute();

        if ($check->rowCount() > 0) {
            $insert = $conn->prepare('INSERT INTO anotation(type, description, student_idstudent, administrator_idadministrator) VALUES(?,?,?,?)');
            $insert->bindParam(1, $_POST['type']);
            $insert->bindParam(2, $_POST['description']);
            $insert->bindParam(3, $studentId);
            $insert->bindParam(4, $adminId);

            if ($insert->execute()) {
                echo "<div class='alert alert-success alert-dismissible'>
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    Anotación registrada correctamente
                </div>";
            } else {
                throw new Exception("Error al insertar la anotación");
            }
        } else {
            throw new Exception("Estudiante no encontrado con ID: $studentId");
        }
    } catch (Exception $e) {
        echo "<div class='alert alert-danger alert-dismissible'>
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            Error: " . $e->getMessage() . "
        </div>";
    }
}
?>


<div class="modal fade" id="anotation" tabindex="-1" aria-labelledby="miModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

            <!-- Encabezado del modal -->
            <div class="modal-header">
                <h3 id="anotationTitle" style="color: #028c9e;">Nueva Anotación</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <!-- Cuerpo del modal -->
            <div class="modal-body">
                <form action="" method="post" enctype="application/x-www-form-urlencoded">
                    <input type="hidden" name="student_idstudent" id="student_idstudent_annotation">
                    <div class="mb-3 mt-3">
                        <label class="form-label" for="type"><span style="color: grey;">*</span>Tipo de situación:</label>
                        <select id="type" class="form-control" name="type" required>
                            <option value="" disabled selected>Seleccione el tipo de situación</option>
                            <option value="type1">Tipo 1</option>
                            <option value="type2">Tipo 2</option>
                            <option value="type3">Tipo 3</option>
                        </select>
                    </div>

                    <div class="mb-3 mt-3">
                        <label for="description" class="form-label"><span style="color: grey;">*</span>Descripción de la anotación:</label>
                        <textarea class="form-control" id="description" name="description" rows="3" placeholder="Escriba la anotación" required></textarea>
                    </div>

                    <div class="d-grid">
                        <button class="btn text-white" type="submit" name="btn-create-anotation" style="background-color: #68BDA2;">Registrar</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<script>
    const annotationModal = document.getElementById('anotation');
    if (annotationModal) {
        annotationModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const studentId = button.getAttribute('data-id');
            const studentName = button.getAttribute('data-studentname') || '';
            // actualizar título del modal
            const title = document.getElementById('anotationTitle');
            if (title) {
                title.innerText = 'Nueva Anotación' + (studentName ? ' - ' + studentName : '');
            }
            // setear input oculto con el id
            const inputStudent = document.getElementById('student_idstudent_annotation');
            if (inputStudent) {
                inputStudent.value = studentId;
            }
        });
    }
</script>
<!-- Fin de manejo de la creación de anotaciones -->

<!-- Manejo de la creación de suspensiones -->

<?php
if (isset($_POST['btn-create-suspension'])) {
    try {
        // Validación del student_idestudent
        $studentId = $_POST['student_idstudent'];
        $adminId = $_SESSION['idadministrator'];

        if (empty($studentId)) {
            throw new Exception("El ID del estudiante no puede estar vacío");
        }

        if (empty($_POST['motivo'])) {
            throw new Exception("El motivo es requerido");
        }

        if (empty($_POST['horas'])) {
            throw new Exception("Las horas de suspensión son requeridas");
        }

        if (empty($_POST['fecha_inicio'])) {
            throw new Exception("La fecha de inicio es requerida");
        }

        if (empty($_POST['fecha_fin'])) {
            throw new Exception("La fecha de fin es requerida");
        }

        if (strtotime($_POST['fecha_fin']) < strtotime($_POST['fecha_inicio'])) {
            throw new Exception("La fecha de fin no puede ser anterior a la fecha de inicio");
        }

        $check = $conn->prepare("SELECT idstudent FROM student WHERE idstudent = ?");
        $check->bindParam(1, $studentId);
        $check->execute();

        if ($check->rowCount() > 0) {
            $insert = $conn->prepare('INSERT INTO suspension(description, hours, startdate, enddate, student_idstudent, administrator_idadministrator) VALUES(?,?,?,?,?,?)');
            $insert->bindParam(1, $_POST['motivo']);
            $insert->bindParam(2, $_POST['horas']);
            $insert->bindParam(3, $_POST['fecha_inicio']);
            $insert->bindParam(4, $_POST['fecha_fin']);
            $insert->bindParam(5, $studentId);
            $insert->bindParam(6, $adminId);

            if ($insert->execute()) {
                echo "<div class='alert alert-success alert-dismissible'>
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    Suspensión registrada correctamente
                </div>";
            } else {
                throw new Exception("Error al insertar la suspensión");
            }
        } else {
            throw new Exception("Estudiante no encontrado con ID: $studentId");
        }
    } catch (Exception $e) {
        echo "<div class='alert alert-danger alert-dismissible'>
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            Error: " . $e->getMessage() . "
        </div>";
    }
}
?>


<div class="modal fade" id="suspension" tabindex="-1" aria-labelledby="miModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

            <!-- Encabezado del modal -->
            <div class="modal-header">
                <h3 id="suspensionTitle" style="color: #028c9e;">Nueva Anotación</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <!-- Cuerpo del modal -->
            <div class="modal-body">
                <form action="" method="post" enctype="application/x-www-form-urlencoded">
                    <input type="hidden" name="student_idstudent" id="student_idstudent_suspension">
                    <div class="mb-3">
                        <label for="fecha_inicio" class="form-label">Fecha de Inicio:</label>
                        <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="fecha_fin" class="form-label">Fecha de Fin:</label>
                        <input type="date" id="fecha_fin" name="fecha_fin" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="motivo" class="form-label">
                            <span class="text-secondary">*</span>Motivo de la suspensión:
                        </label>
                        <textarea type="text" class="form-control" placeholder="Escriba el motivo de la suspensión" id="motivo" name="motivo" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="horas" class="form-label">Horas de suspensión:</label>
                        <input type="number" class="form-control" placeholder="Escriba las horas de suspensión" id="horas" name="horas" required>
                    </div>
                    <div class="d-grid">
                        <button class="btn text-white" type="submit" name="btn-create-suspension" style="background-color: #68BDA2;">
                            Registrar
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<script>
    const suspensionModal = document.getElementById('suspension');
    if (suspensionModal) {
        suspensionModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const studentId = button.getAttribute('data-id');
            const studentName = button.getAttribute('data-studentname') || '';

            const title = document.getElementById('suspensionTitle');
            if (title) {
                title.innerText = 'Nueva Suspensión' + (studentName ? ' - ' + studentName : '');
            }

            // Actualizado para usar el nuevo ID
            const inputStudent = document.getElementById('student_idstudent_suspension');
            if (inputStudent) {
                inputStudent.value = studentId;
            }
        });
    }
</script>
<!-- Fin de manejo de la creación de suspensiones -->

<!-- Manejo de la creación de sanciones -->

<?php
if (isset($_POST['btn-create-sanction'])) {
    try {
        // Validación del student_idestudent
        $studentId = $_POST['student_idstudent'];
        $adminId = $_SESSION['idadministrator'];

        if (empty($studentId)) {
            throw new Exception("El ID del estudiante no puede estar vacío");
        }

        if (empty($_POST['objective'])) {
            throw new Exception("El objetivo es requerido");
        }

        if (empty($_POST['descriptionSanction'])) {
            throw new Exception("La descripción es requerida");
        }

        $check = $conn->prepare("SELECT idstudent FROM student WHERE idstudent = ?");
        $check->bindParam(1, $studentId);
        $check->execute();

        if ($check->rowCount() > 0) {
            $insert = $conn->prepare('INSERT INTO pedagogic_sanction(objective, description, student_idstudent, administrator_idadministrator) VALUES(?,?,?,?)');
            $insert->bindParam(1, $_POST['objective']);
            $insert->bindParam(2, $_POST['descriptionSanction']);
            $insert->bindParam(3, $studentId);
            $insert->bindParam(4, $adminId);

            if ($insert->execute()) {
                echo "<div class='alert alert-success alert-dismissible'>
                    <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
                    Sanción registrada correctamente
                </div>";
            } else {
                throw new Exception("Error al insertar la Sanción");
            }
        } else {
            throw new Exception("Estudiante no encontrado con ID: $studentId");
        }
    } catch (Exception $e) {
        echo "<div class='alert alert-danger alert-dismissible'>
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
            Error: " . $e->getMessage() . "
        </div>";
    }
}
?>


<div class="modal fade" id="pedagogic_sanction" tabindex="-1" aria-labelledby="miModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

            <!-- Encabezado del modal -->
            <div class="modal-header">
                <h3 id="sanctionTitle" style="color: #028c9e;">Nueva Sanción pedagógicas</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <!-- Cuerpo del modal -->
            <div class="modal-body">
                <form action="" method="post" enctype="application/x-www-form-urlencoded">
                    <input type="hidden" name="student_idstudent" id="student_idstudent_sanction">
                    <div class="mb-3">
                        <label class="form-label" for="objective"><span style="color: grey;">*</span>Objetivo de la sanción:</label>
                        <input type="text" id="objective" class="form-control" name="objective" placeholder="Escriba el objetivo de la sanción" required>
                    </div>

                    <div class="mb-3 mt-3">
                        <label for="descriptionSanction" class="form-label"><span style="color: grey;">*</span>Descripción de la sanción:</label>
                        <textarea class="form-control" id="descriptionSanction" name="descriptionSanction" rows="3" placeholder="Escriba la anotación" required></textarea>
                    </div>

                    <div class="d-grid">
                        <button class="btn text-white" type="submit" name="btn-create-sanction" style="background-color: #68BDA2;">Registrar</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>

<script>
    const pedagogicModal = document.getElementById('pedagogic_sanction');
    if (pedagogicModal) {  // ← CORRECCIÓN AQUÍ
        pedagogicModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const studentId = button.getAttribute('data-id');
            const studentName = button.getAttribute('data-studentname') || '';
            
            // actualizar título del modal
            const title = document.getElementById('sanctionTitle');
            if (title) {
                title.innerText = 'Nueva Sanción' + (studentName ? ' - ' + studentName : '');
            }
            
            // setear input oculto con el id
            const inputStudent = document.getElementById('student_idstudent_sanction');
            if (inputStudent) {
                inputStudent.value = studentId;
            }
        });
    }
</script>
<!-- Fin de manejo de la creación de sanciones -->

<table class="table table-striped table-hover table-bordered m-1" id="tableusers">
    <thead>
        <tr>
            <th>Nombres</th>
            <th>Apellidos</th>
            <th>N° documento</th>
            <th>Lugar de nacimiento</th>
            <th>Grado</th>
            <th>Fecha de nacimiento</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php

        // Consulta con INNER JOIN para unir estudiantes y acudientes
        $data = $conn->prepare("
            SELECT 
    s.idstudent,
    s.names, 
    s.last_name, 
    s.birth_place, 
    s.birthdate,
    a.idattendant, 
    a.names AS attendant_name, 
    a.last_name AS attendant_last, 
    a.idattendant AS attendant_doc, 
    a.relationship,
    a.phone_number,
    a.email AS emaila,
    g.name_course AS grado_name
    FROM student s
    INNER JOIN attendant a 
    ON s.attendant_idattendant = a.idattendant
    INNER JOIN grado g
    ON s.grado_idgrado = g.idgrado;
        ");
        $data->execute();

        foreach ($data as $row) {
        ?>
            <tr>
                <td><?php echo $row['names']; ?></td>
                <td><?php echo $row['last_name']; ?></td>
                <td><?php echo $row['idstudent']; ?></td>
                <td><?php echo $row['birth_place']; ?></td>
                <td><?php echo $row['grado_name']; ?></td>
                <td><?php echo $row['birthdate']; ?></td>
                <td>
                    <div class="btn-group" role="group">
                        <!-- Añadir data-studentname con nombre completo -->
                        <button title="Hacer anotación" type="button" class="btn btnsee" data-bs-toggle="modal" data-bs-target="#anotation"
                            data-id="<?php echo htmlspecialchars($row['idstudent']); ?>"
                            data-studentname="<?php echo htmlspecialchars($row['names'] . ' ' . $row['last_name']); ?>">
                            <i class="bi bi-journal-bookmark-fill"></i>
                        </button>
                        <button title="Hacer suspensión" type="button" class="btn btnsee" data-bs-toggle="modal" data-bs-target="#suspension"
                            data-id="<?php echo htmlspecialchars($row['idstudent']); ?>"
                            data-studentname="<?php echo htmlspecialchars($row['names'] . ' ' . $row['last_name']); ?>">
                            <i class="bi bi-calendar-week-fill"></i>
                        </button>
                        <button title="Sanción pedagogica" type="button" class="btn btnsee" data-bs-toggle="modal" data-bs-target="#pedagogic_sanction"
                            data-id="<?php echo htmlspecialchars($row['idstudent']); ?>"
                            data-studentname="<?php echo htmlspecialchars($row['names'] . ' ' . $row['last_name']); ?>">
                            <i class="bi bi-book-half"></i>
                        </button>
                        <button class="btn btnsee" title="Ver hoja de vida" type="button" onclick="window.location.href = '?page=view_adn_curriculum&student_id=<?php echo htmlspecialchars($row['idstudent']); ?>'">
                            <i class="bi bi-journal-text"></i>
                        </button>
                    </div>
                </td>
            </tr>
        <?php
        }
        ?>
    </tbody>
</table>

<div class="modal fade" id="modalAcudiente" tabindex="-1" aria-labelledby="modalAcudienteLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalAcudienteLabel">Información del Acudiente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p><strong>Nombre:</strong> <span id="acudienteNombre"></span></p>
                <p><strong>Documento:</strong> <span id="acudienteDocumento"></span></p>
                <p><strong>Relación:</strong> <span id="acudienteRelacion"></span></p>
                <p><strong>Número de telefono:</strong> <span id="acudienteTelefono"></span></p>
                <p><strong>Correo:</strong> <span id="acudienteCorreo"></span></p>
            </div>
        </div>
    </div>
</div>


<script src="../assets/datatables/datatables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


<script>
    // Inicializar DataTable
    let table = new DataTable('#tableusers', {
        responsive: true,
        language: {
            url: '../assets/datatables/es-ES.json',
        },
        dom: 'Bfrtip', // 'B' habilita los botones
        buttons: [{
                extend: 'copyHtml5',
                text: '<i class="bi bi-copy"></i>',
                titleAttr: 'Copiar',
                className: 'btn-custom-color',
            },
            {
                extend: 'excelHtml5',
                text: '<i class="bi bi-file-earmark-excel"></i></i>',
                titleAttr: 'Exportar a Excel',
                className: 'btn-custom-color',
            },
            {
                extend: 'csvHtml5',
                text: '<i class="bi bi-filetype-csv"></i>',
                titleAttr: 'Exportar a CSV',
                className: 'btn-custom-color',
            },
            {
                extend: 'pdfHtml5',
                text: '<i class="bi bi-filetype-pdf"></i>',
                titleAttr: 'Exportar a PDF',
                className: 'btn-custom-color',
            },
            {
                extend: 'print',
                text: '<i class="bi bi-printer"></i>',
                titleAttr: 'Imprimir',
                className: 'btn-custom-color',
            },

        ]
    });

    // Función para abrir el modal con datos
    function EliminarId(button) {
        const id = button.getAttribute('data-id');
        const nombre = button.getAttribute('data-nombredlt');
        const documento = button.getAttribute('data-documentodlt');

        document.getElementById('deleteid').innerText = id;
        document.getElementById('namedltest').innerText = nombre;
        document.getElementById('iddltest').innerText = documento;

        // Guardar id en el input hidden
        document.getElementById('id_matricula').value = id;

        new bootstrap.Modal(document.getElementById('modaleliminarmatricula')).show();
    }


    window.onclick = function(event) {
        const modal = document.getElementById("modalAcudiente");
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
</script>