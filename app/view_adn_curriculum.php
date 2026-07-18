<?php
// Archivo: view_adn_curriculum.php
// Perfil de estudiante de SOLO VISUALIZACIÓN

// NOTA: Asegúrate de que tu conexión a la base de datos ($conn) esté disponible y activa.

// --- INICIALIZACIÓN DE VARIABLES ---
$studentId = null;
$studentDetails = null;
$suspensionsList = [];
$errorMessage = '';
// Se omite $update_msg y toda la lógica de edición/POST

if (isset($_GET['student_id'])) {
    $studentId = intval($_GET['student_id']);

    if ($studentId > 0) {
        // --- 1. CONSULTA PRINCIPAL: Estudiante, Acudiente, y Grupo (Detalles únicos) ---
        try {
            // Unimos student (s), attendant (a), y grado (g). S.* incluye 'direction'.
            $stmtDetails = $conn->prepare("
                SELECT 
                    s.*, 
                    a.idattendant AS attendant_idattendant, 
                    a.names AS attendant_names, 
                    a.last_name AS attendant_last_name, 
                    a.relationship AS attendant_relationship,
                    a.phone_number AS attendant_phone,
                    a.email AS attendant_email,
                    a.direction AS attendant_direction,
                    g.name_course AS grado_name
                FROM student s
                INNER JOIN attendant a ON s.attendant_idattendant = a.idattendant
                INNER JOIN grado g ON s.grado_idgrado = g.idgrado
                WHERE s.idstudent = ?
            ");
            $stmtDetails->bindParam(1, $studentId);
            $stmtDetails->execute();

            $studentDetails = $stmtDetails->fetch(PDO::FETCH_ASSOC);

            if (!$studentDetails) {
                $errorMessage = "No se encontró ningún estudiante con el documento: " . htmlspecialchars($studentId) . ".";
            }
        } catch (PDOException $e) {
            $errorMessage = "Error de base de datos al buscar los detalles principales: " . $e->getMessage();
        }

        // --- 2. CONSULTA DE SUSPENSIONES ---
        if (empty($errorMessage)) {
            try {
                $stmtSuspensions = $conn->prepare("
                    SELECT 
                        s.description, 
                        s.hours, 
                        s.startdate, 
                        s.enddate, 
                        s.regdate,
                        a.names AS admin_names,
                        a.last_name AS admin_last_name
                    FROM suspension s
                    INNER JOIN administrator a 
                    ON s.administrator_idadministrator = a.idadministrator
                    WHERE s.student_idstudent = ?
                    ORDER BY s.regdate DESC
                ");
                $stmtSuspensions->bindParam(1, $studentId);
                $stmtSuspensions->execute();
                $suspensionsList = $stmtSuspensions->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                // Mensaje de error si la consulta de suspensiones falla
                $errorMessage = "Error al cargar suspensiones: " . $e->getMessage();
            }
        }

    } else {
        $errorMessage = "ID de estudiante inválido.";
    }
} else {
    $errorMessage = "El identificador del estudiante no ha sido proporcionado.";
}
?>

<style>
    .divider-line {
        margin: 4px 0 4px 0;
        border: none;
        border-top: 1px solid #6b757d;
    }
     /* NUEVA CLASE PARA OCULTAR EN PDF */
    .no-print {
        /* Estilo general para elementos que no deben aparecer en el PDF */
    }
</style>

<?php if (isset($errorMessage) && !empty($errorMessage) && !$studentDetails) { ?>
    <div class="alert alert-danger" role="alert">
        <strong>Error:</strong> <?php echo $errorMessage; ?>
    </div>
<?php return; } ?>

<div id="curriculumContent" class="m-4 p-5 rounded-5" style="background-color: #FFFFFF;">
    <div class="row align-items-center mb-3">
        <div class="col-12 col-md-8 text-center text-md-start">
            <h3 style="color: #0396A6;" class="fw-bold"><?php echo htmlspecialchars($studentDetails['names'] . ' ' . $studentDetails['last_name']); ?></h3>
            
            <p class="fs-4 mb-1">
                <strong>D.I: <?php echo htmlspecialchars($studentDetails['idstudent']); ?></strong>
            </p>
            <p class="text-muted mb-0"><?php echo htmlspecialchars($studentDetails['grado_name']); ?></p>
        </div>
        <div class="col-12 col-md-2 text-center">
            </div>
    </div>

    <p class="fs-4 mb-1" style="border-bottom: 2px solid #0396A6;">
        <strong>Datos del Estudiante</strong>
    </p>

    <div class="col-12 col-md-9">
        <div class="row">
            <div class="col-12 col-md-6 mb-2"><strong>Nombre:</strong><br><hr class="divider-line"><p><?php echo htmlspecialchars($studentDetails['names']); ?></p></div>
            <div class="col-12 col-md-6 mb-2"><strong>Apellidos:</strong><br><hr class="divider-line"><p><?php echo htmlspecialchars($studentDetails['last_name']); ?></p></div>
            <div class="col-12 col-md-6 mb-2"><strong>Correo Electronico:</strong><br><hr class="divider-line"><p><?php echo htmlspecialchars($studentDetails['email']); ?></p></div>
            <div class="col-12 col-md-6 mb-2"><strong>Dirección:</strong><br><hr class="divider-line"><p><?php echo htmlspecialchars($studentDetails['direction']); ?></p></div>
            <div class="col-12 col-md-6 mb-2"><strong>Fecha de Nacimiento:</strong><br><hr class="divider-line"><p><?php echo htmlspecialchars($studentDetails['birthdate']); ?></p></div>
            <div class="col-12 col-md-6 mb-2"><strong>Lugar de Nacimiento:</strong><br><hr class="divider-line"><p><?php echo htmlspecialchars($studentDetails['birth_place']); ?></p></div>
            <div class="col-12 col-md-6 mb-2"><strong>Matriculado la Fecha:</strong><br><hr class="divider-line"><p><?php echo htmlspecialchars($studentDetails['regdate']); ?></p></div>
        </div>
    </div>

    <p class="fs-4 mb-1 mt-4" style="border-bottom: 2px solid #0396A6;">
        <strong>Acudiente</strong>
    </p>
    <div class="col-12 col-md-9 mt-3">
        <div class="row">
            <div class="col-12 col-md-6 mb-2"><strong>Nombre:</strong><br><hr class="divider-line"><p><?php echo htmlspecialchars($studentDetails['attendant_names']); ?></p></div>
            <div class="col-12 col-md-6 mb-2"><strong>Apellidos:</strong><br><hr class="divider-line"><p><?php echo htmlspecialchars($studentDetails['attendant_last_name']); ?></p></div>
            <div class="col-12 col-md-6 mb-2"><strong>N. Documento:</strong><br><hr class="divider-line"><p><?php echo htmlspecialchars($studentDetails['attendant_idattendant']); ?></p></div>
            <div class="col-12 col-md-6 mb-2"><strong>Relación:</strong><br><hr class="divider-line"><p><?php echo htmlspecialchars($studentDetails['attendant_relationship']); ?></p></div>
            <div class="col-12 col-md-6 mb-2"><strong>Correo Electronico:</strong><br><hr class="divider-line"><p><?php echo htmlspecialchars($studentDetails['attendant_email']); ?></p></div>
            <div class="col-12 col-md-6 mb-2"><strong>N. Telefono:</strong><br><hr class="divider-line"><p><?php echo htmlspecialchars($studentDetails['attendant_phone']); ?></p></div>
             <div class="col-12 col-md-6 mb-2"><strong>Dirección:</strong><br><hr class="divider-line"><p><?php echo htmlspecialchars($studentDetails['attendant_direction']); ?></p></div>
        </div>
    </div>

    <p class="fs-4 mb-1 mt-4" style="border-bottom: 2px solid #0396A6;">
        <strong>Suspensiones</strong>
    </p>
    <div class="row mt-3">
        <?php if (empty($suspensionsList)): ?>
            <div class="col-12">
                <div class="alert alert-light text-center" role="alert">
                    **Sin suspensiones hasta la fecha**
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($suspensionsList as $suspension): ?>
                <div class="col-12 mb-3">
                    <div class="card shadow-sm" style="border: 1px solid #0396A6;">
                        <div class="card-header text-white" style="background-color: #0396A6;">
                            <h6 class="mb-0">Suspensión Registrada el: <?php echo htmlspecialchars(date('Y-m-d H:i', strtotime($suspension['regdate']))); ?></h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6"><strong>Horas de Suspensión:</strong><p><?php echo htmlspecialchars($suspension['hours']); ?> horas</p></div>
                                <div class="col-md-6"><strong>Administrador que Registró:</strong><p><?php echo htmlspecialchars($suspension['admin_names'] . ' ' . $suspension['admin_last_name']); ?></p></div>
                            </div>
                            <div class="row">
                                <div class="col-md-6"><strong>Fecha de Inicio:</strong><p><?php echo htmlspecialchars($suspension['startdate']); ?></p></div>
                                <div class="col-md-6"><strong>Fecha de Fin:</strong><p><?php echo htmlspecialchars($suspension['enddate']); ?></p></div>
                            </div>
                            <strong>Motivo/Descripción:</strong>
                            <p class="card-text border p-2 rounded"><?php echo nl2br(htmlspecialchars($suspension['description'])); ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    </div>

<div class="text-center mt-4 mb-5 no-print">
    <button type="button" class="btn text-white btn-lg" style="background-color: #0396A6;" onclick="exportPDF('<?php echo htmlspecialchars($studentDetails['idstudent']); ?>')">
        <i class="bi bi-filetype-pdf"></i> Exportar a PDF
    </button>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
    // =========================================================================
    // FUNCIÓN DE EXPORTACIÓN A PDF (Implementación para contenido largo)
    // =========================================================================
    function exportPDF(studentId) {
        const content = document.getElementById('curriculumContent');
        
        // Elementos a ocultar (Solo el botón de exportación)
        const elementsToHide = document.querySelectorAll('.no-print');
        elementsToHide.forEach(el => el.style.display = 'none');

        const options = {
            scale: 2,
            useCORS: true,
            allowTaint: true,
        };

        html2canvas(content, options).then(canvas => {
            const imgData = canvas.toDataURL('image/png');
            const { jsPDF } = window.jspdf;
            
            const pdf = new jsPDF({
                orientation: 'p',
                unit: 'mm',
                format: 'a4'
            });
            const pdfWidth = pdf.internal.pageSize.getWidth();
            const pdfHeight = pdf.internal.pageSize.getHeight();
            
            const imgHeight = canvas.height * pdfWidth / canvas.width;
            let heightLeft = imgHeight;
            let position = 0;

            pdf.addImage(imgData, 'PNG', 0, position, pdfWidth, imgHeight);
            heightLeft -= pdfHeight;

            while (heightLeft > 0) {
                position = heightLeft - imgHeight;
                pdf.addPage();
                pdf.addImage(imgData, 'PNG', 0, position, pdfWidth, imgHeight);
                heightLeft -= pdfHeight;
            }
            
            // Restaurar la visibilidad
            elementsToHide.forEach(el => el.style.display = '');

            pdf.save(`HojaDeVida_Estudiante_${studentId}.pdf`);

        }).catch(error => {
            console.error('Error al generar el PDF:', error);
            elementsToHide.forEach(el => el.style.display = '');
        });
    }
</script>