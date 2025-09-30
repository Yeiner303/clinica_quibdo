<?php
include '../includes/config.php';
include '../includes/auth.php';

if (!isLoggedIn()) {
    header('HTTP/1.1 401 Unauthorized');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['especialidad_id'])) {
    $especialidad_id = $_POST['especialidad_id'];
    
    // Consulta para obtener médicos por especialidad
    $sql = "SELECT m.id, u.nombre, u.email, e.nombre as especialidad_nombre, m.licencia_medica
            FROM medicos m
            JOIN usuarios u ON m.usuario_id = u.id
            JOIN especialidades e ON m.especialidad_id = e.id
            WHERE m.especialidad_id = ?
            ORDER BY u.nombre";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$especialidad_id]);
    $medicos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($medicos)) {
        echo '<div class="empty-state">';
        echo '<i class="fas fa-user-md"></i>';
        echo '<h3>No hay médicos disponibles</h3>';
        echo '<p>No hay médicos disponibles para esta especialidad en este momento</p>';
        echo '</div>';
    } else {
        foreach ($medicos as $medico) {
            echo '<div class="medico-card" data-id="' . $medico['id'] . '">';
            echo '<div class="medico-avatar">';
            echo '<i class="fas fa-user-md"></i>';
            echo '</div>';
            echo '<h3 class="medico-name">' . htmlspecialchars($medico['nombre']) . '</h3>';
            echo '<p class="medico-especialidad">' . htmlspecialchars($medico['especialidad_nombre']) . '</p>';
            echo '<p class="medico-experiencia">Licencia: ' . htmlspecialchars($medico['licencia_medica']) . '</p>';
            echo '</div>';
        }
    }
} else {
    header('HTTP/1.1 400 Bad Request');
    echo 'Solicitud inválida';
}
?>