<link rel="stylesheet" href="../assets/datatables/datatables.min.css">
<?php
if ($_SESSION['role'] !== 'Auxiliar_administrativo') {
    echo "Acceso denegado, no cuenta con los permisos.";
    exit;
}


if (isset($_POST['btndelete'])) {
    $idstudent = $_POST['iduser'];
    $conn->beginTransaction(); // Iniciar transacción para asegurar la integridad

    try {
        // 1. Eliminar Sanciones Pedagógicas
        $delete_ps = $conn->prepare("DELETE FROM pedagogic_sanction WHERE student_idstudent = ?");
        $delete_ps->bindParam(1, $idstudent);
        $delete_ps->execute();

        // 2. Eliminar Suspensiones
        $delete_sus = $conn->prepare("DELETE FROM suspension WHERE student_idstudent = ?");
        $delete_sus->bindParam(1, $idstudent);
        $delete_sus->execute();

        // 3. Eliminar Anotaciones
        $delete_ann = $conn->prepare("DELETE FROM anotation WHERE student_idstudent = ?");
        $delete_ann->bindParam(1, $idstudent);
        $delete_ann->execute();

        // 4. Eliminar Estudiante
        $delete_st = $conn->prepare("DELETE FROM student WHERE idstudent = ?");
        $delete_st->bindParam(1, $idstudent);
        $delete_st->execute();

        if ($delete_st->rowCount() > 0) {
            $conn->commit(); // Confirmar si el estudiante fue eliminado
            $delmsg = array("Usuario eliminado correctamente", "success");
        } else {
            // Si el estudiante no existía, pero todo el proceso fue exitoso hasta aquí
            $conn->rollback(); // Revertir cambios si no se eliminó al estudiante (opcional, podrías solo commitear si las anteriores fueron 0 también)
            // En este contexto, un rollback es más seguro si la operación final falló
            $delmsg = array("Error al eliminar el usuario (el estudiante no fue encontrado o no se pudo eliminar)", "danger");
        }
    } catch (PDOException $e) {
        $conn->rollback(); // Revertir todos los cambios en caso de cualquier error
        $delmsg = array("Error al eliminar el usuario: " . $e->getMessage(), "danger");
    }
}
?>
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

    .btnsee {
        background-color: #008B9D;
        color: white;
    }

    .btnsee:hover {
        background-color: #17b7c5ff !important;
        border-color: #17b7c5ff !important;
        color: white !important;
    }

    .btndelete:hover {
        background-color: #ff4c4cff !important;
        border-color: #ff4c4cff !important;
        color: white !important;
    }
</style>

<!--Section Alerts-->
<?php if (isset($delmsg)) { ?>
    <div class="alert alert-<?php echo $delmsg[1]; ?> alert-dismissible">
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        <strong>Alerta!</strong> <?php echo $delmsg[0]; ?>.
    </div>
<?php } ?>
<!--Section Alerts-->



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
                    <div class="btn-group" role="group" style="background-color: #db3545;">
                        <button class="btn btnsee" title="Ver hoja de vida" type="button" onclick="window.location.href = '?page=edit_adn_curriculum&student_id=<?php echo htmlspecialchars($row['idstudent']); ?>'">
                            <i class="bi bi-journal-text"></i>
                        </button>
                        <!-- Eliminar-->
                        <form action="" method="post" onsubmit="return confirm('Está seguro de eliminar el estudiante con número de documento: \n<?php echo $row['idstudent']; ?> Se borraran todos los procesos disciplinarios vinculados a el. Le recomendamos exportar información primero.');">
                            <input type="hidden" name="iduser" value="<?php echo $row['idstudent']; ?>">
                            <button type="submit" class="btn btn-danger" name="btndelete"><i class="bi bi-trash3-fill"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php
        }

        ?>
    </tbody>
</table>

<!-- Modal para mostrar datos del acudiente -->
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

            {
                text: '<i class="bi bi-plus-lg"></i> Nueva Matrícula',
                titleAttr: 'Crear nueva matricula',
                className: 'btn-custom-color',
                action: function(e, dt, node, config) {
                    // Acción para el nuevo botón. Por ejemplo, redirigir a una página de registro
                    window.location.href = 'homes?page=tuition';
                }
            },

        ]
    });


    window.onclick = function(event) {
        const modal = document.getElementById("modaleliminarmatricula");
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
</script>