<?php
// NOTA: Asegúrate de que tu conexión a la base de datos ($conn) esté disponible y activa.

// --- INICIALIZACIÓN DE VARIABLES ---
$studentId = null;
$studentDetails = null;
$suspensionsList = [];
$errorMessage = '';
$update_msg = null; // Variable para mensajes de edición/actualización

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

// =========================================================================
// LÓGICA DE PROCESAMIENTO PHP PARA LOS 3 MODALES
// =========================================================================
// ... (Toda la lógica de edición PHP se mantiene igual)

// --- MODAL 1: ACTUALIZAR ESTUDIANTE (Correo y Dirección) ---
if (isset($_POST['btn-update-student'])) {
    $idstudent_edit = $_POST['idstudent_edit'];
    $email_edit = trim($_POST['email_edit']);
    $direction_edit = trim($_POST['direction_edit']);

    try {
        $stmt_student = $conn->prepare("UPDATE student SET email = ?, direction = ? WHERE idstudent = ?");
        $stmt_student->execute([$email_edit, $direction_edit, $idstudent_edit]);
        $update_msg = array("✅ Correo y Dirección del estudiante actualizados correctamente.", "success");
    } catch (PDOException $e) {
        $update_msg = array("❌ Error de BD al actualizar estudiante: " . htmlspecialchars($e->getMessage()), "danger");
    }
}

// --- MODAL 2: ACTUALIZAR ACUDIENTE ACTUAL (Correo, Teléfono, Dirección) ---
if (isset($_POST['btn-update-attendant'])) {
    $idattendant_edit = $_POST['idattendant_edit'];
    $email_edit = trim($_POST['email_attendant_edit']);
    $phone_edit = trim($_POST['phone_attendant_edit']);
    $direction_edit = trim($_POST['direction_attendant_edit']);

    try {
        $stmt_attendant = $conn->prepare("
            UPDATE attendant 
            SET email = ?, phone_number = ?, direction = ?
            WHERE idattendant = ?
        ");
        $stmt_attendant->execute([$email_edit, $phone_edit, $direction_edit, $idattendant_edit]);
        $update_msg = array("✅ Datos de contacto del Acudiente actualizados correctamente.", "success");
    } catch (PDOException $e) {
        $update_msg = array("❌ Error de BD al actualizar acudiente: " . htmlspecialchars($e->getMessage()), "danger");
    }
}

// --- MODAL 3: REEMPLAZAR ACUDIENTE (Nuevo o Existente) ---
if (isset($_POST['btn-replace-attendant'])) {
    $conn->beginTransaction();
    $idstudent_edit = $_POST['idstudent_replace'];

    try {
        $id_acudiente = null;
        if (isset($_POST['use_existing_replace']) && $_POST['use_existing_replace'] == "1") {
            // Caso: Acudiente existente (Buscar por documento)
            $doc_acud_existente = trim($_POST['documento_acudiente_existente_replace']);
            
            if (empty($doc_acud_existente)) {
                throw new Exception("Debe ingresar el documento del acudiente existente.");
            }

            $checkAttendant = $conn->prepare("SELECT idattendant FROM attendant WHERE idattendant = ?");
            $checkAttendant->execute([$doc_acud_existente]);

            if (!$row = $checkAttendant->fetch(PDO::FETCH_ASSOC)) {
                throw new Exception("No se encontró acudiente con documento $doc_acud_existente. Verifique el documento.");
            }
            $id_acudiente = $row['idattendant'];

        } else {
            // Caso: Acudiente nuevo (Registrar o Actualizar si el documento existe)
            $acud_names = trim($_POST['nombre_acudiente_replace']);
            $acud_lastname = trim($_POST['apellido_acudiente_replace']);
            $acud_doc = trim($_POST['documento_acudiente_replace']);
            $acud_rel = trim($_POST['relationship_replace']);
            $acud_phone = trim($_POST['telefono_replace']);
            $acud_email = trim($_POST['correo_replace']);
            $acud_dir = trim($_POST['direction_replace']);

            if (empty($acud_names) || empty($acud_lastname) || empty($acud_doc) || empty($acud_rel) || empty($acud_phone)) {
                 throw new Exception("Faltan campos requeridos para el registro de un nuevo acudiente.");
            }

            // Usar INSERT...ON DUPLICATE KEY UPDATE para manejar la creación o actualización
            $stmt_attendant = $conn->prepare("
                INSERT INTO attendant (idattendant, names, last_name, relationship, phone_number, email, direction) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                names = VALUES(names), 
                last_name = VALUES(last_name), 
                relationship = VALUES(relationship), 
                phone_number = VALUES(phone_number), 
                email = VALUES(email),
                direction = VALUES(direction)
            ");
            $stmt_attendant->execute([$acud_doc, $acud_names, $acud_lastname, $acud_rel, $acud_phone, $acud_email, $acud_dir]);
            
            $id_acudiente = $acud_doc;
        }

        // Actualizar la relación del estudiante con el nuevo/existente acudiente
        $stmt_update_att = $conn->prepare("UPDATE student SET attendant_idattendant = ? WHERE idstudent = ?");
        $stmt_update_att->execute([$id_acudiente, $idstudent_edit]);

        $conn->commit();
        $update_msg = array("✅ Acudiente del estudiante reemplazado y asociado correctamente.", "success");

    } catch (Exception $e) {
        $conn->rollback();
        $update_msg = array("❌ Error al reemplazar acudiente: " . htmlspecialchars($e->getMessage()), "danger");
    } catch (PDOException $e) {
         $conn->rollback();
         $update_msg = array("❌ Error de BD al reemplazar acudiente: " . htmlspecialchars($e->getMessage()), "danger");
    }
}

// Si hubo una actualización, forzar la recarga de los datos del estudiante para mostrar los cambios
if (isset($update_msg) && $update_msg[1] === 'success' && $studentId > 0) {
    // Recargar datos (lógica de recarga omitida por brevedad, pero debe estar)
    // ... (Código de recarga de datos)
    try {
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

        $stmtSuspensions = $conn->prepare("
            SELECT 
                s.description, s.hours, s.startdate, s.enddate, s.regdate,
                a.names AS admin_names, a.last_name AS admin_last_name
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
        // Ignorar error de recarga de datos
    }
}
?>

<style>
    .divider-line {
        margin: 4px 0 4px 0;
        border: none;
        border-top: 1px solid #6b757d;
    }
    .acudiente-title {
        display: inline-block;
        width: auto;
        background: linear-gradient(to right, #68BDA2, #0396A6);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
        white-space: nowrap;
    }
    /* NUEVA CLASE PARA OCULTAR EN PDF */
    .no-print {
        /* Estilo general para elementos que no deben aparecer en el PDF */
    }
</style>

<?php if (isset($update_msg)) { ?>
    <div class="alert alert-<?php echo $update_msg[1]; ?> alert-dismissible fade show no-print" role="alert">
        <strong>Alerta!</strong> <?php echo $update_msg[0]; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php } ?>

<div class="modal fade" id="modalEditStudent" tabindex="-1" aria-labelledby="modalEditStudentLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content rounded-4" style="border: none;">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="modalEditStudentLabel">Editar Datos del Estudiante</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <input type="hidden" name="idstudent_edit" value="<?php echo htmlspecialchars($studentDetails['idstudent']); ?>">

                    <div class="mb-3">
                        <label class="form-label">Nombre Completo:</label>
                        <p class="form-control-static fw-bold"><?php echo htmlspecialchars($studentDetails['names'] . ' ' . $studentDetails['last_name']); ?></p>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="email_edit"><span style="color: grey;">*</span>Correo electrónico:</label>
                        <input id="email_edit" type="email" placeholder="Ingrese nuevo correo electrónico" name="email_edit" class="form-control" 
                            value="<?php echo htmlspecialchars($studentDetails['email']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label" for="direction_edit">Dirección:</label>
                        <input id="direction_edit" type="text" placeholder="Ingrese nueva dirección" name="direction_edit" class="form-control" 
                            value="<?php echo htmlspecialchars($studentDetails['direction']); ?>">
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="submit" name="btn-update-student" class="btn btn-warning">Guardar Estudiante</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEditAttendant" tabindex="-1" aria-labelledby="modalEditAttendantLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content rounded-4" style="border: none;">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="modalEditAttendantLabel">Editar Datos de Contacto del Acudiente Actual</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form method="post">
                <div class="modal-body">
                    <input type="hidden" name="idattendant_edit" value="<?php echo htmlspecialchars($studentDetails['attendant_idattendant']); ?>">

                    <div class="mb-3">
                        <label class="form-label">Acudiente:</label>
                        <p class="form-control-static fw-bold"><?php echo htmlspecialchars($studentDetails['attendant_names'] . ' ' . $studentDetails['attendant_last_name']); ?></p>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="email_attendant_edit">Correo electrónico:</label>
                        <input id="email_attendant_edit" type="email" placeholder="Ingrese nuevo correo electrónico" name="email_attendant_edit" class="form-control" 
                            value="<?php echo htmlspecialchars($studentDetails['attendant_email']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label" for="phone_attendant_edit"><span style="color: grey;">*</span>N. teléfono:</label>
                        <input id="phone_attendant_edit" type="number" placeholder="Ingrese N. de teléfono" name="phone_attendant_edit" class="form-control" 
                            value="<?php echo htmlspecialchars($studentDetails['attendant_phone']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="direction_attendant_edit">Dirección:</label>
                        <input id="direction_attendant_edit" type="text" placeholder="Ingrese nueva dirección" name="direction_attendant_edit" class="form-control" 
                            value="<?php echo htmlspecialchars($studentDetails['attendant_direction']); ?>">
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="submit" name="btn-update-attendant" class="btn btn-info text-white">Guardar Contacto</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalReplaceAttendant" tabindex="-1" aria-labelledby="modalReplaceAttendantLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content rounded-4" style="border: none;">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="modalReplaceAttendantLabel">REEMPLAZAR Acudiente Asociado al Estudiante</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form method="post" id="formReplaceAttendant">
                <div class="modal-body">
                    <input type="hidden" name="idstudent_replace" value="<?php echo htmlspecialchars($studentDetails['idstudent']); ?>">

                    <div class="alert alert-warning">
                        <strong>Advertencia:</strong> Esta acción cambiará permanentemente el acudiente asociado a este estudiante. El acudiente anterior no se elimina de la base de datos.
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" id="toggleReplaceAcudiente" name="use_existing_replace" value="1">
                        <label class="form-check-label fw-bold" for="toggleReplaceAcudiente">¿Asociar a Acudiente existente?</label>
                    </div>

                    <div id="buscarAcudiente_replace" style="display:none;" class="p-3 border rounded mb-3">
                        <h6>Buscar Acudiente Existente por Documento</h6>
                        <label class="form-label" for="iddocumenta_existente_replace"><span style="color: red;">*</span>Documento de identificación del Acudiente:</label>
                        <input id="iddocumenta_existente_replace" type="number" placeholder="Ingrese el documento del acudiente existente" name="documento_acudiente_existente_replace" class="form-control">
                    </div>

                    <div id="nuevoAcudiente_replace" class="p-3 border rounded">
                        <h6>Registrar Nuevo Acudiente para Asociar</h6>
                        <div class="row">
                            <div class="mb-3 col-md-6">
                                <label class="form-label" for="namea_replace"><span style="color: red;">*</span>Nombre(s):</label>
                                <input id="namea_replace" type="text" placeholder="Ingrese nombre" name="nombre_acudiente_replace" class="form-control mayus">
                            </div>
                            <div class="mb-3 col-md-6">
                                <label class="form-label" for="last_namea_replace"><span style="color: red;">*</span>Apellido(s):</label>
                                <input id="last_namea_replace" type="text" placeholder="Ingrese apellido" name="apellido_acudiente_replace" class="form-control mayus">
                            </div>
                        </div>
                        <div class="row">
                            <div class="mb-3 col-md-6">
                                <label class="form-label" for="iddocumenta_replace"><span style="color: red;">*</span>Documento de identificación:</label>
                                <input id="iddocumenta_replace" type="number" placeholder="Ingrese documento" name="documento_acudiente_replace" class="form-control">
                            </div>
                            <div class="mb-3 col-md-6">
                                <label class="form-label" for="relation_replace"><span style="color: red;">*</span>Relación:</label>
                                <select id="relation_replace" name="relationship_replace" class="form-select">
                                    <option value="Padre">Padre</option>
                                    <option value="Madre">Madre</option>
                                    <option value="Pariente">Pariente</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="mb-3 col-md-6">
                                <label class="form-label" for="phonenumber_replace"><span style="color: red;">*</span>N. teléfono:</label>
                                <input id="phonenumber_replace" type="number" placeholder="Ingrese N. de teléfono" name="telefono_replace" class="form-control">
                            </div>
                            <div class="mb-3 col-md-6">
                                <label class="form-label" for="emaila_replace">Correo electrónico:</label>
                                <input id="emaila_replace" type="email" placeholder="Ingrese correo electrónico" name="correo_replace" class="form-control">
                            </div>
                        </div>
                         <div class="mb-3">
                            <label class="form-label" for="direction_replace">Dirección:</label>
                            <input id="direction_replace" type="text" placeholder="Ingrese dirección" name="direction_replace" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="submit" name="btn-replace-attendant" class="btn btn-danger">Reemplazar Acudiente</button>
                </div>
            </form>
        </div>
    </div>
</div>
<div id="curriculumContent" class="m-4 p-5 rounded-5" style="background-color: #FFFFFF;">
    <div class="row align-items-center mb-3">
        <div class="col-12 col-md-8 text-center text-md-start">
            <h3 style="color: #0396A6; display:inline-block;" class="fw-bold"><?php echo htmlspecialchars($studentDetails['names'] . ' ' . $studentDetails['last_name']); ?></h3>
            
            <button type="button" data-bs-toggle="modal" data-bs-target="#modalEditStudent" class="btn btn-link p-0 ms-2 align-middle no-print" title="Editar información del estudiante" style="vertical-align: middle;">
                <i class="bi bi-pencil-square fs-5" style="color: #0396A6;"></i>
            </button>
            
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
        
        <button type="button" data-bs-toggle="modal" data-bs-target="#modalEditAttendant" class="btn ms-3 no-print" title="Editar Contacto del Acudiente Actual" style="color: #0396A6;">
            <i class="bi bi-pencil-square"></i> Editar Contacto
        </button>
        <button type="button" data-bs-toggle="modal" data-bs-target="#modalReplaceAttendant" class="btn ms-2 no-print" title="Reemplazar Acudiente" style="color: #0396A6;">
            <i class="bi bi-person-fill-up"></i> Reemplazar Acudiente
        </button>
        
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
    <button type="button" class="btn btn-lg text-white" style="background-color: #0396A6;" onclick="exportPDF('<?php echo htmlspecialchars($studentDetails['idstudent']); ?>')">
        <i class="bi bi-filetype-pdf"></i> Exportar a PDF
    </button>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
    // =========================================================================
    // FUNCIÓN DE EXPORTACIÓN A PDF (Implementación para contenido largo)
    // =========================================================================
    function exportPDF(studentId) {
        // Objeto que contiene el contenido a capturar
        const content = document.getElementById('curriculumContent');
        
        // Elementos a ocultar antes de la captura (botones de edición y exportación)
        const elementsToHide = document.querySelectorAll('.no-print');
        elementsToHide.forEach(el => el.style.display = 'none');

        // Opciones de html2canvas (scale: 2 para mejor calidad)
        const options = {
            scale: 2,
            useCORS: true, // Importante si hay imágenes
            allowTaint: true,
        };

        html2canvas(content, options).then(canvas => {
            const imgData = canvas.toDataURL('image/png');
            const { jsPDF } = window.jspdf;
            
            // Configuración del PDF (tamaño A4)
            const pdf = new jsPDF({
                orientation: 'p',
                unit: 'mm',
                format: 'a4'
            });
            const pdfWidth = pdf.internal.pageSize.getWidth();
            const pdfHeight = pdf.internal.pageSize.getHeight();
            
            // Calcular las dimensiones de la imagen
            const imgHeight = canvas.height * pdfWidth / canvas.width;
            let heightLeft = imgHeight;
            let position = 0;

            // 1. Añadir la primera página
            pdf.addImage(imgData, 'PNG', 0, position, pdfWidth, imgHeight);
            heightLeft -= pdfHeight;

            // 2. Añadir páginas adicionales si el contenido es más largo que una página
            while (heightLeft > 0) {
                position = heightLeft - imgHeight;
                pdf.addPage();
                pdf.addImage(imgData, 'PNG', 0, position, pdfWidth, imgHeight);
                heightLeft -= pdfHeight;
            }
            
            // Restaurar la visibilidad de los elementos ocultos
            elementsToHide.forEach(el => el.style.display = '');

            pdf.save(`HojaDeVida_Estudiante_${studentId}.pdf`);

        }).catch(error => {
            console.error('Error al generar el PDF:', error);
            // Asegurar que se restaure la visibilidad incluso si hay error
            elementsToHide.forEach(el => el.style.display = '');
        });
    }

    // =========================================================================
    // LÓGICA DEL MODAL 3 (SE MANTIENE IGUAL)
    // ... (Código JavaScript existente de los modales) ...

    const modalReplaceAttendant = document.getElementById('modalReplaceAttendant');
    
    // Elementos de control del switch
    const toggleReplace = document.getElementById("toggleReplaceAcudiente");
    const buscarDivReplace = document.getElementById("buscarAcudiente_replace");
    const nuevoDivReplace = document.getElementById("nuevoAcudiente_replace");

    // Inputs requeridos para la lógica del switch
    const docExistenteReplace = document.getElementById("iddocumenta_existente_replace");
    const nombreAcudReplace = document.getElementById("namea_replace");
    const apellidoAcudReplace = document.getElementById("last_namea_replace");
    const docAcudReplace = document.getElementById("iddocumenta_replace");
    const telefonoAcudReplace = document.getElementById("phonenumber_replace");
    const relacionAcudReplace = document.getElementById("relation_replace");

    function toggleRequiredReplace() {
        if (toggleReplace.checked) {
            // Modo: acudiente existente
            buscarDivReplace.style.display = "block";
            nuevoDivReplace.style.display = "none";

            // Requerir solo el documento existente
            docExistenteReplace.required = true;
            
            // Desactivar y limpiar campos de nuevo acudiente
            nombreAcudReplace.required = false;
            apellidoAcudReplace.required = false;
            docAcudReplace.required = false;
            telefonoAcudReplace.required = false;
            relacionAcudReplace.required = false;

            // Limpiar valores de nuevo acudiente para evitar envío de datos no deseados
            nombreAcudReplace.value = '';
            apellidoAcudReplace.value = '';
            docAcudReplace.value = '';
            document.getElementById("emaila_replace").value = '';
            telefonoAcudReplace.value = '';
            document.getElementById("direction_replace").value = '';

        } else {
            // Modo: acudiente nuevo
            buscarDivReplace.style.display = "none";
            nuevoDivReplace.style.display = "block";

            // Desactivar y limpiar campos de acudiente existente
            docExistenteReplace.required = false;
            docExistenteReplace.value = '';

            // Requerir campos de nuevo acudiente
            nombreAcudReplace.required = true;
            apellidoAcudReplace.required = true;
            docAcudReplace.required = true;
            telefonoAcudReplace.required = true;
            relacionAcudReplace.required = true;
        }
    }

    // Escuchar el cambio del switch
    toggleReplace.addEventListener("change", toggleRequiredReplace);

    // Inicializar el estado y pre-llenar los datos al abrir el modal (Siempre empieza en Nuevo Acudiente)
    modalReplaceAttendant.addEventListener('show.bs.modal', function (event) {
        toggleReplace.checked = false; 
        toggleRequiredReplace();

        // Limpiar todos los campos de los dos sub-formularios al abrir el modal para un nuevo registro
        docExistenteReplace.value = '';

        nombreAcudReplace.value = '';
        apellidoAcudReplace.value = '';
        docAcudReplace.value = '';
        document.getElementById("emaila_replace").value = '';
        telefonoAcudReplace.value = '';
        relacionAcudReplace.value = 'Padre'; // Resetear a la primera opción
        document.getElementById("direction_replace").value = '';
    });


    // Convertir a mayúsculas
    document.querySelectorAll('.mayus').forEach(input => {
        input.addEventListener('input', () => {
            input.value = input.value.toUpperCase();
        });
    });

</script>