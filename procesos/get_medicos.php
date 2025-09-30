<?php
include '../includes/config.php';

if (isset($_GET['especialidad_id'])) {
    $especialidad_id = $_GET['especialidad_id'];
    
    $sql = "SELECT u.id, u.nombre 
            FROM usuarios u 
            JOIN medicos m ON u.id = m.usuario_id 
            WHERE m.especialidad_id = ? AND u.tipo_usuario = 'medico'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$especialidad_id]);
    $medicos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    echo json_encode($medicos);
}
?>