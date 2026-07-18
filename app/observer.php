<?php
// Asegúrate de que $conn esté disponible para la conexión a la base de datos
// y que la sesión esté iniciada si necesitas $_SESSION['role'] o similar.

// 1. Función para traducir el tipo de anotación
function getAnotationTypeLabel($type) {
    switch ($type) {
        case 'type1':
            return 'Tipo 1';
        case 'type2':
            return 'Tipo 2';
        case 'type3':
            return 'Tipo 3';
        default:
            return $type; // Devolver el valor original si no coincide
    }
}

// 2. Obtener el ID del Grado de la URL
if (!isset($_GET['grado_id']) || empty($_GET['grado_id'])) {
    echo "<div class='alert alert-danger'>Error: ID del Grado no especificado.</div>";
    exit;
}

$id_grado = $_GET['grado_id'];

try {
    // 3. Obtener los Estudiantes y su Acudiente para el Grado
    $sql_students = "
        SELECT 
            s.idstudent, s.names AS student_name, s.last_name AS student_last_name,
            a.names AS attendant_name, a.last_name AS attendant_last_name, a.phone_number AS attendant_phone,
            g.name_course AS grado_name
        FROM student s
        INNER JOIN attendant a ON s.attendant_idattendant = a.idattendant
        INNER JOIN grado g ON s.grado_idgrado = g.idgrado
        WHERE s.grado_idgrado = ?
        ORDER BY s.last_name, s.names
    ";
    $stmt_students = $conn->prepare($sql_students);
    $stmt_students->bindParam(1, $id_grado, PDO::PARAM_INT);
    $stmt_students->execute();
    $students = $stmt_students->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Error de Base de Datos al cargar estudiantes: " . $e->getMessage() . "</div>";
    exit;
}
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<style>
    /* REGLA CRÍTICA: Ocultar la portada por defecto en la vista del navegador */
    .cover-page {
        display: none; /* Ocultar por defecto */
        height: 95vh;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
        page-break-after: always !important; 
    }

    .cover-logo {
        max-width: 250px; /* Tamaño visible para el logo */
        height: auto;
        margin: 20px;
    }
    
    /* 1. CONFIGURACIÓN PARA EVITAR CORTES Y FORZAR SALTO DE PÁGINA */
    /* Estilos para que cada estudiante esté en una página separada (salto de página ANTES) */
    .card-student-break {
        page-break-before: always !important;
    }

    /* Regla para evitar que las tarjetas se corten (NUNCA PARTIR UN CARD) */
    .card {
        page-break-inside: avoid !important;
        -webkit-column-break-inside: avoid !important; /* Para WebKit */
    }

    /* Regla para que los elementos dentro del card (como las listas de procesos) no se corten */
    .list-group-item {
        page-break-inside: avoid !important;
        -webkit-column-break-inside: avoid !important;
    }
    
    /* Regla para asegurar que la portada se muestre al imprimir (aunque el JS es la solución principal) */
    @media print {
        .cover-page {
            display: flex !important; 
        }
    }
</style>


<div class="container mt-4" id="export-content">
    
    <div class="d-flex justify-content-between align-items-center mb-4" id="export-controls">
        <?php if (isset($students[0]['grado_name'])): ?>
            <h2 style="color: #028c9e;">Observadores - Grado: <?php echo htmlspecialchars($students[0]['grado_name']); ?></h2>
        <?php else: ?>
            <h2 style="color: #028c9e;">Observadores - Grado ID: <?php echo htmlspecialchars($id_grado); ?></h2>
        <?php endif; ?>
        <button class="btn text-white" id="export-pdf-btn" style="background-color: #008B9D;">
            <i class="bi bi-file-earmark-pdf-fill"></i> Exportar a PDF
        </button>
    </div>
    
    <div class="cover-page" id="cover-page-content">
        <div class="mb-4">
            <img src="../assets/media/logo.webp" alt="Logo SchoolMaster" class="cover-logo me-5">
            <img src="../assets/media/logo.celia.jpg" alt="Logo I.E." class="cover-logo ms-5">
        </div>
        
        <p class="fs-4 fw-light text-secondary mt-5 mb-5">
            Documento exportado por SchoolMaster en función de la I.E.F.C.D.D
        </p>

        <?php if (isset($students[0]['grado_name'])): ?>
            <h1 class="display-5" style="color: #028c9e;">Observador - Grado: <?php echo htmlspecialchars($students[0]['grado_name']); ?></h1>
        <?php else: ?>
            <h1 class="display-5" style="color: #028c9e;">Observador - Grado ID: <?php echo htmlspecialchars($id_grado); ?></h1>
        <?php endif; ?>
    </div>
    <?php 
    // 4. Iterar sobre cada estudiante para mostrar sus procesos disciplinarios
    foreach ($students as $index => $student):
        $student_id = $student['idstudent'];
        $full_name = htmlspecialchars($student['student_name'] . ' ' . $student['student_last_name']);
        $attendant_info = htmlspecialchars($student['attendant_name'] . ' ' . $student['attendant_last_name']);
        $attendant_phone = htmlspecialchars($student['attendant_phone']);
        
        // Aplica la clase de salto de página a todas las tarjetas excepto la primera (índice 0).
        $page_break_class = ($index > 0) ? 'card-student-break' : '';
    ?>
    
    <div class="card mb-5 border-0 rounded-4 <?php echo $page_break_class; ?>">
        <div class="card-header text-white rounded-4" style="background-color: #008B9D; border-bottom: 0px;">
            <h4 class="mb-0"><?php echo $full_name; ?></h4>
            <small>Acudiente: <?php echo $attendant_info; ?> | Teléfono: <?php echo $attendant_phone; ?></small>
        </div>
        <div class="card-body">
            
            <h5 style="color: #68BDA2;">Anotaciones:</h5>
            <?php
            $sql_anotation = "
                SELECT 
                    a.type, a.description, a.regdate,
                    adm.names AS admin_name, adm.last_name AS admin_last_name
                FROM anotation a
                INNER JOIN administrator adm ON a.administrator_idadministrator = adm.idadministrator
                WHERE a.student_idstudent = ?
                ORDER BY a.regdate ASC
            ";
            $stmt_anotation = $conn->prepare($sql_anotation);
            $stmt_anotation->bindParam(1, $student_id, PDO::PARAM_INT);
            $stmt_anotation->execute();
            $anotations = $stmt_anotation->fetchAll(PDO::FETCH_ASSOC);

            if (empty($anotations)):
                echo "<p class='text-muted'>No hay anotaciones registradas.</p>";
            else:
                echo "<ul class='list-group mb-4'>";
                foreach ($anotations as $anotation):
                    $admin_full_name = htmlspecialchars($anotation['admin_name'] . ' ' . $anotation['admin_last_name']);
                    $type_label = getAnotationTypeLabel($anotation['type']);
            ?>
                <li class="list-group-item d-flex justify-content-between align-items-start">
                    <div class="ms-2 me-auto">
                        <div><span class="fw-bold">Tipo de situación:</span> <?php echo htmlspecialchars($type_label); ?></div>
                        <small class="text-secondary">Fecha: <?php echo date('Y-m-d H:i', strtotime($anotation['regdate'])); ?> - Registró: <?php echo $admin_full_name; ?></small>
                        <p><?php echo htmlspecialchars($anotation['description']); ?></p>
                    </div>
                </li>
            <?php
                endforeach;
                echo "</ul>";
            endif;
            ?>

            <hr>

            <h5 style="color: #68BDA2;">Suspensiones:</h5>
            <?php
            $sql_suspension = "
                SELECT 
                    s.startdate, s.enddate, s.hours, s.description, s.regdate,
                    adm.names AS admin_name, adm.last_name AS admin_last_name
                FROM suspension s
                INNER JOIN administrator adm ON s.administrator_idadministrator = adm.idadministrator
                WHERE s.student_idstudent = ?
                ORDER BY s.regdate ASC
            ";
            $stmt_suspension = $conn->prepare($sql_suspension);
            $stmt_suspension->bindParam(1, $student_id, PDO::PARAM_INT);
            $stmt_suspension->execute();
            $suspensions = $stmt_suspension->fetchAll(PDO::FETCH_ASSOC);

            if (empty($suspensions)):
                echo "<p class='text-muted'>No hay suspensiones registradas.</p>";
            else:
                echo "<ul class='list-group mb-4'>";
                foreach ($suspensions as $suspension):
                    $admin_full_name = htmlspecialchars($suspension['admin_name'] . ' ' . $suspension['admin_last_name']);
                    $regdate_formatted = date('Y-m-d H:i', strtotime($suspension['regdate']));
            ?>
                <li class="list-group-item d-flex justify-content-between align-items-start">
                    <div class="ms-2 me-auto">
                        <small class="text-secondary">
                            Inicio: <?php echo htmlspecialchars($suspension['startdate']); ?> | Fin: <?php echo htmlspecialchars($suspension['enddate']); ?> | Horas: <?php echo htmlspecialchars($suspension['hours']); ?>
                        </small>
                        <br>
                        <small class="text-secondary mb-2 d-block">
                            Registrada: <?php echo $regdate_formatted; ?> - Registró: <?php echo $admin_full_name; ?>
                        </small>
                        <div><span class="fw-bold">Motivo:</span></div>
                        <p class="mb-0"><?php echo htmlspecialchars($suspension['description']); ?></p>
                    </div>
                </li>
            <?php
                endforeach;
                echo "</ul>";
            endif;
            ?>

            <hr>

            <h5 style="color: #68BDA2;">Sanciones Pedagógicas:</h5>
            <?php
            $sql_sanction = "
                SELECT 
                    ps.objective, ps.description, ps.regdate,
                    adm.names AS admin_name, adm.last_name AS admin_last_name
                FROM pedagogic_sanction ps
                INNER JOIN administrator adm ON ps.administrator_idadministrator = adm.idadministrator
                WHERE ps.student_idstudent = ?
                ORDER BY ps.regdate ASC
            ";
            $stmt_sanction = $conn->prepare($sql_sanction);
            $stmt_sanction->bindParam(1, $student_id, PDO::PARAM_INT);
            $stmt_sanction->execute();
            $sanctions = $stmt_sanction->fetchAll(PDO::FETCH_ASSOC);

            if (empty($sanctions)):
                echo "<p class='text-muted'>No hay sanciones pedagógicas registradas.</p>";
            else:
                echo "<ul class='list-group mb-4'>";
                foreach ($sanctions as $sanction):
                    $admin_full_name = htmlspecialchars($sanction['admin_name'] . ' ' . $sanction['admin_last_name']);
            ?>
                <li class="list-group-item d-flex justify-content-between align-items-start">
                    <div class="ms-2 me-auto">
                        <div><span class="fw-bold">Objetivo:</span> <?php echo htmlspecialchars($sanction['objective']); ?></div>
                        <small class="text-secondary">Fecha: <?php echo date('Y-m-d H:i', strtotime($sanction['regdate'])); ?> - Registró: <?php echo $admin_full_name; ?></small>
                        <p><?php echo htmlspecialchars($sanction['description']); ?></p>
                    </div>
                </li>
            <?php
                endforeach;
                echo "</ul>";
            endif;
            ?>

        </div>
    </div>
    <?php endforeach; // Fin del bucle de estudiantes ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Lógica para exportar a PDF
    const exportButton = document.getElementById('export-pdf-btn');
    const exportContent = document.getElementById('export-content');
    const exportControls = document.getElementById('export-controls');
    const coverPage = document.getElementById('cover-page-content');
    
    if (exportButton && exportContent && exportControls && coverPage) {
        exportButton.addEventListener('click', async function() {
            // 1. Ocultar los controles correctamente
            exportControls.classList.add('d-none');
            
            // 2. Mostrar la portada
            coverPage.style.display = 'flex';

            // 3. Opciones de configuración del PDF
            const options = {
                margin: 10,
                filename: 'Observadores_Grado_<?php echo htmlspecialchars($id_grado); ?>.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, logging: true, dpi: 192, letterRendering: true },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            try {
                // 4. Generar y guardar el PDF
                await html2pdf().set(options).from(exportContent).save();
            } finally {
                // 5. Restaurar la visibilidad sin importar si hubo éxito o error
                coverPage.style.display = 'none';
                exportControls.classList.remove('d-none');
            }
        });
    }
</script>