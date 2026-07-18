<?php
if ($_SESSION['role'] == 'Auxiliar_administrativo') {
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
                    <button class="btn btnsee" title="Ver observador" type="button" onclick="window.location.href = '?page=observer&grado_id=<?php echo htmlspecialchars($row['idgrado']); ?>'">
                        <i class="bi bi-journal-text"></i> Ver observador
                    </button>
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

        ]
    });
</script>