<?php
include '../includes/config.php';
include '../includes/auth.php';

if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

if (isset($_GET['id'])) {
    $cita_id = $_GET['id'];
    $usuario_id = $_SESSION['user_id'];
    $tipo_usuario = $_SESSION['tipo_usuario'];
    
    try {
        // Verificar que la cita existe y pertenece al usuario
        $sql = "SELECT c.*, u.nombre as paciente_nombre, m.nombre as medico_nombre, u.email 
                FROM citas c 
                JOIN usuarios u ON c.paciente_id = u.id 
                JOIN usuarios m ON c.medico_id = m.id 
                WHERE c.id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$cita_id]);
        $cita = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$cita) {
            $_SESSION['error'] = "Cita no encontrada";
            header('Location: ../dashboard/paciente.php');
            exit;
        }
        
        // Verificar permisos (solo paciente dueño o administrador)
        if ($tipo_usuario == 'paciente' && $cita['paciente_id'] != $usuario_id) {
            $_SESSION['error'] = "No tiene permisos para cancelar esta cita";
            header('Location: ../dashboard/paciente.php');
            exit;
        }
        
        // Verificar que sea al menos 24 horas antes
        $fecha_cita = new DateTime($cita['fecha_hora']);
        $fecha_actual = new DateTime();
        $diferencia = $fecha_actual->diff($fecha_cita);
        $horas_restantes = $diferencia->h + ($diferencia->days * 24);
        
        if ($horas_restantes < 24 && $tipo_usuario == 'paciente') {
            $_SESSION['error'] = "No puede cancelar la cita con menos de 24 horas de anticipación";
            header('Location: ../dashboard/paciente.php');
            exit;
        }
        
        // Actualizar estado de la cita
        $sql_update = "UPDATE citas SET estado = 'cancelada' WHERE id = ?";
        $stmt_update = $pdo->prepare($sql_update);
        $stmt_update->execute([$cita_id]);
        
        // Registrar en historial
        $sql_historial = "INSERT INTO historial_citas (cita_id, accion, usuario_id, observaciones) 
                         VALUES (?, 'cancelacion', ?, ?)";
        $stmt_historial = $pdo->prepare($sql_historial);
        $observaciones = "Cita cancelada " . ($horas_restantes < 24 ? "CON MENOS de 24h" : "con más de 24h") . " de anticipación";
        $stmt_historial->execute([$cita_id, $usuario_id, $observaciones]);
        
        // Enviar email de cancelación (simulado)
        $asunto = "Cancelación de Cita Médica - Clínica Quibdó";
        $mensaje = "Estimado/a {$cita['paciente_nombre']},\n\n";
        $mensaje .= "Su cita programada para el {$cita['fecha_hora']} con el Dr. {$cita['medico_nombre']} ha sido cancelada.\n";
        $mensaje .= "El cupo ha sido liberado para otros pacientes.\n\n";
        $mensaje .= "Atentamente,\nClínica de Quibdó";
        
        error_log("EMAIL CANCELACIÓN ENVIADO A: {$cita['email']}");
        
        $_SESSION['success'] = "Cita cancelada exitosamente. El cupo ha sido liberado.";
        
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error al cancelar la cita: " . $e->getMessage();
    }
}

// Redirigir según el tipo de usuario
if ($tipo_usuario == 'paciente') {
    header('Location: ../dashboard/paciente.php?section=mis-citas');
} elseif ($tipo_usuario == 'medico') {
    header('Location: ../dashboard/medico.php');
} else {
    header('Location: ../dashboard/administrador.php');
}
exit;
?>