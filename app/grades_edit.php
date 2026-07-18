<?php
if ($_SESSION['role'] !== 'Auxiliar_administrativo') {
    echo "Acceso denegado, no cuenta con los permisos.";
    exit;
}
?>

<link rel="stylesheet" href="../assets/datatables/datatables.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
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
</style>

<?php
// Manejo de eliminación MOVIDO fuera del loop - se procesa antes de listar
if (isset($_POST['btndelete'])) {
    // Asegurar que recibimos un entero
    $idgrado_a_eliminar = isset($_POST['idgrado']) ? (int) $_POST['idgrado'] : 0;

    if ($idgrado_a_eliminar > 0) {
        // Verificar si hay estudiantes matriculados en este grado
        $check_students = $conn->prepare("SELECT COUNT(*) FROM student WHERE grado_idgrado = ?");
        $check_students->execute([$idgrado_a_eliminar]);
        $student_count = $check_students->fetchColumn();

        if ($student_count > 0) {
            $delmsg = array("Error: El grupo tiene $student_count estudiantes matriculados. Debe eliminar o reasignar a los estudiantes primero.", "danger");
        } else {
            // Proceder con la eliminación
            $delete = $conn->prepare("DELETE FROM grado WHERE idgrado = ?");
            $delete->execute([$idgrado_a_eliminar]);

            if ($delete->rowCount() > 0) {
                $delmsg = array("Grado eliminado correctamente", "success");
            } else {
                $delmsg = array("Error al eliminar el grado. El grado no existe o hubo un problema.", "danger");
            }
        }
    } else {
        $msg = array("Error: ID de grado inválido.", "danger");
    }
}

?>

<?php
// Asegúrate de que la conexión PDO $conn está definida antes de este bloque.
$msg = null; // Inicializa la variable para los mensajes

// --- Array de Mapeo de Números a Ordinales ---
$ordinal_map = [
    '0' => 'Preescolar',
    '1' => 'Primero',
    '2' => 'Segundo',
    '3' => 'Tercero',
    '4' => 'Cuarto',
    '5' => 'Quinto',
    '6' => 'Sexto',
    '7' => 'Séptimo',
    '8' => 'Octavo',
    '9' => 'Noveno',
    '10' => 'Décimo',
    '11' => 'Undécimo'
];
// ---------------------------------------------

if (isset($_POST['btn-create-group'])) {

    // 1. Recoger y Sanitizar los datos
    $course = $_POST['course'] ?? null;
    $num_course_raw = trim($_POST['num_course'] ?? ''); // ¡El nombre debe ser 'num_course' en el HTML!
    $director_id = $_POST['director'] ?? null;

    // Saneamiento de num_course (se mantiene)
    $num_course = strtoupper(preg_replace('/[^A-Za-z]/', '', $num_course_raw));

    // 2. Generar el nuevo name_course
    $ordinal_name = $ordinal_map[$course] ?? 'Grado Desconocido';
    $name_course = $ordinal_name . ' ' . htmlspecialchars($num_course);

    // 3. Validación de campos obligatorios
    // La clave es cambiar la validación de $course

    // El campo $course se valida: si es null (no enviado) O si es estrictamente la cadena vacía (""). 
    // Esto permite el valor "0".
    $is_course_missing = ($course === null || $course === '');
    $is_num_course_missing = empty($num_course);
    $is_director_missing = empty($director_id);

    if ($is_course_missing || $is_num_course_missing || $is_director_missing) {
        $msg = ["Error: Todos los campos obligatorios deben ser llenados.", "danger"];
    }
    // 4. Validación de formato de letra
    else if (!preg_match('/^[A-Z]$/', $num_course)) {
        $msg = ["Error: El número de grupo debe ser una sola letra (A-Z).", "danger"];
    }
    // 5. Inserción a la base de datos
    else {
        try {
            $sql_insert = "INSERT INTO grado (name_course, course, num_course, administrator_idadministrator) 
                           VALUES (?, ?, ?, ?)";

            $stmt_insert = $conn->prepare($sql_insert);
            $success = $stmt_insert->execute([$name_course, $course, $num_course, $director_id]);

            if ($success) {
                $msg = ["Grupo **$name_course** registrado exitosamente.", "success"];
            } else {
                $msg = ["Error: No se pudo registrar el grupo. Intente de nuevo.", "danger"];
            }
        } catch (PDOException $e) {
            $error_code = $e->getCode();

            if ($error_code === '23000') {
                // Error de duplicidad
                $msg = ["Advertencia: El grupo $name_course ya existe o su número de grupo ya está registrado en ese grado. Elija una letra diferente o verifique la lista de grupos.", "warning"];
            } else {
                $msg = ["Error de base de datos: " . $e->getMessage(), "danger"];
            }
        }
    }
}
?>

<style>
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
</style>

<!-- Contenedor principal del modal -->
<div class="modal fade" id="reg_modal" tabindex="-1" aria-labelledby="miModalLabel" aria-hidden="true">
    <!-- Diálogo que contiene el contenido -->
    <div class="modal-dialog">
        <div class="modal-content">
            <!-- Encabezado del modal -->
            <div class="modal-header">
                <h3 style="color: #028c9e;">Nuevo grupo</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <!-- Cuerpo del modal -->
            <div class="modal-body">
                <form action="" method="post" enctype="application/x-www-form-urlencoded">
                    <div class="mb-3">
                        <label class="form-label" for="course"><span style="color: grey;">*</span>Grado:</label>
                        <select id="course" class="form-control" name="course" required>
                            <option value="" disabled selected>Seleccione un grado:</option>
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
                        <label for="num_group" class="form-label"><span style="color: grey;">*</span>Número de grupo (A a la Z):</label>
                        <input maxlength="1" class="form-control" pattern="[A-Z]" id="num_group" name="num_course" rows="3" oninput="this.value = this.value.toUpperCase().replace(/[^A-Z]/g, '')" placeholder="Escriba el número de grupo" required>
                    </div>
                    <div class="mb-3 mt-3">
                        <label for="director" class="form-label">Director de grupo:</label>
                        <select class="form-control" id="director" name="director" required>
                            <option value="" disabled selected>Seleccione un director:</option>
                            <?php
                            // 1. Consulta para obtener los ID de los administradores (docentes) que ya son directores de un grupo.
                            // Asumo que 'grado' es la tabla de grupos y 'administrator_idadministrator' es la columna.
                            $stmt_directors_assigned = $conn->prepare("SELECT DISTINCT administrator_idadministrator FROM grado WHERE administrator_idadministrator IS NOT NULL");
                            $stmt_directors_assigned->execute();
                            $assigned_ids = $stmt_directors_assigned->fetchAll(PDO::FETCH_COLUMN);

                            // Convertir el array de IDs a una cadena para usar en la cláusula NOT IN
                            $assigned_ids_string = empty($assigned_ids) ? '0' : implode(',', $assigned_ids);

                            // 2. Consulta para obtener todos los docentes *excluyendo* los que ya están asignados.
                            $sql_teachers = "SELECT idadministrator, names, last_name 
                         FROM administrator 
                         WHERE role = 'Docente' 
                         AND idadministrator NOT IN ({$assigned_ids_string}) 
                         ORDER BY names ASC";

                            $teachers = $conn->prepare($sql_teachers);
                            $teachers->execute();

                            // 3. Generar las opciones del select con los docentes disponibles.
                            foreach ($teachers as $teacher) {
                                echo '<option value="' . $teacher['idadministrator'] . '">' . htmlspecialchars($teacher['names'] . ' ' . $teacher['last_name']) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="d-grid">
                        <button class="btn text-white" type="submit" name="btn-create-group" style="background-color: #68BDA2;">Registrar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if (isset($msg)): ?>
    <div class="alert alert-<?= $msg[1] ?> alert-dismissible fade show mt-2" role="alert">
        <?= htmlspecialchars($msg[0]) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (isset($delmsg)): ?>
    <div class="alert alert-<?= $delmsg[1] ?> alert-dismissible fade show mt-2" role="alert">
        <?= htmlspecialchars($delmsg[0]) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
<table class="table table-striped table-hover table-bordered m-1" id="tableusers">
    <thead>
        <tr>
            <th>Nombre del grupo</th>
            <th>Grado</th>
            <th>N° de alumnos</th>
            <th>Director</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php
        // Sacamos todos los grados
        $data = $conn->prepare("
    SELECT
        g.idgrado,
        g.name_course, 
        g.course, 
        COUNT(s.idstudent) AS total_alumnos,
        a.names,
        a.last_name
    FROM grado g
    LEFT JOIN student s ON s.grado_idgrado = g.idgrado
    LEFT JOIN administrator a ON g.administrator_idadministrator = a.idadministrator
    GROUP BY g.idgrado, g.name_course, g.course, g.num_course, a.names, a.last_name
");
        $data->execute();

        foreach ($data as $row) {
        ?>
            <tr>
                <td><?php echo $row['name_course']; ?></td>
                <td><?php echo $row['course']; ?></td>
                <td><?php echo $row['total_alumnos']; ?></td>
                <td><?php echo $row['names'] ?> <?php echo $row['last_name'] ?></td>
                <td>
                    <!-- Eliminación: el manejo ya se hizo arriba, aquí solo el formulario -->
                    <form action="" method="post" onsubmit="return confirm('Está seguro de eliminar el grado <?php echo $row['name_course']; ?>');">
                        <input type="hidden" name="idgrado" value="<?php echo $row['idgrado']; ?>">
                        <button type="submit" class="btn btn-danger" name="btndelete"><i class="bi bi-trash3-fill"></i></button>

                        <button class="btn btnsee" title="Ver observador" type="button" onclick="window.location.href = '?page=observer&grado_id=<?php echo htmlspecialchars($row['idgrado']); ?>'">
                        <i class="bi bi-journal-text"></i>
                    </button>
                    </form>
                    
                </td>
            </tr>
        <?php
        }
        ?>
    </tbody>

</table>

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
            {
                text: '<i class="bi bi-plus-lg"></i> Nuevo Grupo',
                titleAttr: 'Crear nuevo grupo',
                className: 'btn-custom-color',
                action: function(e, dt, node, config) {
                    // Abrir el modal con id "modalDelete"
                    $('#reg_modal').modal('show');
                }
            },

        ]
    });
</script>