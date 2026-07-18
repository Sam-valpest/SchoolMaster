<?php
include 'conn.php';

if (isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $newStatus = intval($_POST['status']);

    $stmt = $conn->prepare("UPDATE administrator SET active = ? WHERE idadministrator = ?");
    $stmt->execute([$newStatus, $id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false]);
    }
}
?>
