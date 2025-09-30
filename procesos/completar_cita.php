<?php
include '../includes/config.php';
include '../includes/auth.php';

if (!isLoggedIn() || getUserType() != 'medico') {
    header('Location: ../login.php');
    exit;
}

if (isset($_GET['id'])) {
    $cita_id = $_GET['id'];
    $user_id = $_SESSION['user_id'];
    
    try {
        // Obtener el id del médico desde la tabla medicos
        $sql_medico = "SELECT id FROM medicos WHERE usuario_id = ?";
        $stmt_medico = $pdo->prepare($sql_medico);
        $stmt_medico->execute([$user_id]);
        $medico = $stmt_medico->fetch(PDO::FETCH_ASSOC);
        
        if (!$medico) {
            $_SESSION['error'] = "No se encontró el perfil médico asociado";
            header('Location: ../dashboard/medico.php');
            exit;
        }
        
        $medico_id = $medico['id'];
        
        // Verificar que la cita pertenece al médico
        $sql = "SELECT c.*, u.nombre as paciente_nombre, u.email 
                FROM citas c 
                JOIN usuarios u ON c.paciente_id = u.id 
                WHERE c.id = ? AND c.medico_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cita_id, $medico_id]);
        $cita = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$cita) {
            $_SESSION['error'] = "Cita no encontrada o no tiene permisos";
            header('Location: ../dashboard/medico.php');
            exit;
        }
        
        // Verificar que la cita está en estado confirmada
        if ($cita['estado'] != 'confirmada') {
            $_SESSION['error'] = "Solo se pueden completar citas confirmadas";
            header('Location: ../dashboard/medico.php');
            exit;
        }
        
        // Actualizar estado de la cita
        $sql_update = "UPDATE citas SET estado = 'completada' WHERE id = ?";
        $stmt_update = $pdo->prepare($sql_update);
        $stmt_update->execute([$cita_id]);
        
        // Registrar en historial
        $sql_historial = "INSERT INTO historial_citas (cita_id, accion, usuario_id, observaciones) VALUES (?, 'completada', ?, 'Cita marcada como completada por el médico')";
        $stmt_historial = $pdo->prepare($sql_historial);
        $stmt_historial->execute([$cita_id, $user_id]);
        
        // Enviar email de completación (simulado)
        $asunto = "Cita Completada - Clínica Quibdó";
        $mensaje = "Estimado/a {$cita['paciente_nombre']},\n\n";
        $mensaje .= "Su cita médica del " . date('d/m/Y H:i', strtotime($cita['fecha_hora'])) . " ha sido marcada como completada.\n";
        $mensaje .= "Agradecemos su confianza en nuestros servicios.\n\n";
        $mensaje .= "Atentamente,\nClínica de Quibdó";
        
        // En un entorno real, aquí se enviaría el email
        error_log("EMAIL COMPLETACIÓN ENVIADO A: {$cita['email']} - ASUNTO: $asunto");
        
        $_SESSION['success'] = "Cita marcada como completada exitosamente";
        
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error al completar la cita: " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = "ID de cita no especificado";
}

header('Location: ../dashboard/medico.php');
exit;
?>