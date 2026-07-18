<?php
if ($_SESSION['role'] !== 'Rectora') {
    echo "Acceso denegado, no cuenta con los permisos.";
    exit;
}

// Manejo de eliminación MOVIDO fuera del loop - se procesa antes de listar
if (isset($_POST['btndelete'])) {
    // Asegurar que recibimos un entero
    $idadmin_a_eliminar = isset($_POST['idadministrator']) ? (int) $_POST['idadministrator'] : 0;

    if ($idadmin_a_eliminar > 0) {
        // Verificar si hay grupos matriculados en este grado
        $check_groups = $conn->prepare("SELECT COUNT(*) FROM grado WHERE administrator_idadministrator = ?");
        $check_groups->execute([$idadmin_a_eliminar]);
        $group_count = $check_groups->fetchColumn();

        if ($group_count > 0) {
            $delmsg = array("Error: El admin tiene $group_count grupo matriculado. Debe eliminar o reasignar el grupo primero.", "danger");
        } else {
            // Proceder con la eliminación
            $delete = $conn->prepare("DELETE FROM administrator WHERE idadministrator = ?");
            $delete->execute([$idadmin_a_eliminar]);

            if ($delete->rowCount() > 0) {
                $delmsg = array("Admin eliminado correctamente", "success");
            } else {
                $delmsg = array("Error al eliminar el admin. El admin no existe o hubo un problema.", "danger");
            }
        }
    } else {
        $delmsg = array("Error: ID de admin inválido.", "danger");
    }
}
?>
<link rel="stylesheet" href="../assets/datatables/datatables.min.css">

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

<?php

// --- CAMBIO DE ESTADO ---
if (isset($_POST['toggle_id'])) {
    $id = $_POST['toggle_id'];
    $status = $_POST['toggle_status'];

    $newStatus = $status == 1 ? 0 : 1; // alterna el estado

    $update = $conn->prepare("UPDATE administrator SET active = ? WHERE idadministrator = ?");
    $update->execute([$newStatus, $id]);

    if ($update->rowCount() > 0) {
        if ($newStatus == 1) {
            $delmsg = array("Administrador activado con éxito", "success");
        } else {
            $delmsg = array("Administrador desactivado con éxito", "warning");
        }
    } else {
        $delmsg = array("No se pudo actualizar el estado del administrador", "danger");
    }
}

// --- CONSULTA DE ADMINISTRADORES ---
$query = $conn->query("SELECT * FROM administrator");
$admins = $query->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- ALERTA -->
<?php if (isset($delmsg)): ?>
    <div class="alert alert-<?= $delmsg[1] ?> alert-dismissible fade show mt-2" role="alert">
        <?= htmlspecialchars($delmsg[0]) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<table class="table table-striped table-hover table-bordered m-1" id="tableusers">
    <thead>
        <tr>
            <th>Nombres</th>
            <th>Apellidos</th>
            <th>N° documento</th>
            <th>Rol</th>
            <th>Correo</th>
            <th>Estado</th>
        </tr>
    </thead>
    <tbody>
        <?php

        // Consulta con INNER JOIN para unir estudiantes y acudientes
        $data = $conn->prepare("
            SELECT 
        idadministrator,
        names,
        last_name,
        role,
        email,
        active
        FROM administrator
        ");
        $data->execute();

        foreach ($data as $row) {
        ?>
            <tr>
                <td><?php echo $row['names']; ?></td>
                <td><?php echo $row['last_name']; ?></td>
                <td><?php echo $row['idadministrator']; ?></td>
                <td><?php echo $row['role']; ?></td>
                <td><?php echo $row['email']; ?></td>
                <td class="text-center">
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="toggle_id" value="<?= $row['idadministrator'] ?>">
                        <input type="hidden" name="toggle_status" value="<?= $row['active'] ?>">
                        <div class="form-check form-switch d-inline-flex align-items-center justify-content-center">
                            <input class="form-check-input"
                                type="checkbox"
                                id="switch<?= $row['idadministrator'] ?>"
                                onchange="this.form.submit()"
                                <?= $row['active'] ? 'checked' : '' ?>
                                <?= ($row['idadministrator'] == $_SESSION['idadministrator']) ? 'disabled' : '' ?>>
                            <label class="form-check-label ms-2" for="switch<?= $row['idadministrator'] ?>">
                                <?= $row['active'] ? 'Activo' : 'Inhabilitado' ?>
                                <?= ($row['idadministrator'] == $_SESSION['idadministrator']) ? ' (tú)' : '' ?>
                            </label>
                        </div>
                    </form>
                </td>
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
                text: '<i class="bi bi-plus-lg"></i> Nuevo Administrador',
                titleAttr: 'Crear nuevo administrador',
                className: 'btn-custom-color',
                action: function(e, dt, node, config) {
                    // Acción para el nuevo botón. Por ejemplo, redirigir a una página de registro
                    window.location.href = 'homep?page=reg_admin';
                }
            },

        ]
    });
</script>