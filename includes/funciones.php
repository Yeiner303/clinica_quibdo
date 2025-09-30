<?php
// Validar disponibilidad de médico
function validarDisponibilidad($medico_id, $fecha_hora) {
    global $pdo;
    
    // Convertir a objeto DateTime
    $fecha_cita = new DateTime($fecha_hora);
    $dia_semana = $fecha_cita->format('l');
    $hora_cita = $fecha_cita->format('H:i:s');
    
    // Verificar si el médico trabaja ese día y hora
    $sql = "SELECT * FROM horarios_medicos 
            WHERE medico_id = ? AND dia_semana = ? 
            AND hora_inicio <= ? AND hora_fin >= ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$medico_id, $dia_semana, $hora_cita, $hora_cita]);
    
    if (!$stmt->fetch()) {
        return false; // No trabaja en ese horario
    }
    
    // Verificar si ya tiene cita en ese horario
    $sql = "SELECT COUNT(*) FROM citas 
            WHERE medico_id = ? AND fecha_hora = ? 
            AND estado IN ('pendiente', 'confirmada')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$medico_id, $fecha_hora]);
    $count = $stmt->fetchColumn();
    
    return $count == 0;
}

// Enviar correo de confirmación (simulado)
function enviarConfirmacionEmail($email, $nombre, $fecha_hora, $medico) {
    // En un sistema real, aquí se implementaría el envío de email
    $asunto = "Confirmación de Cita Médica - Clínica Quibdó";
    $mensaje = "Estimado/a $nombre,\n\n";
    $mensaje .= "Su cita ha sido confirmada para el $fecha_hora con el Dr. $medico.\n";
    $mensaje .= "Por favor llegue 15 minutos antes de su cita.\n\n";
    $mensaje .= "Si necesita cancelar, hágalo con al menos 24 horas de anticipación.\n\n";
    $mensaje .= "Atentamente,\nClínica de Quibdó";
    
    // Simular envío (en producción usar mail() o librería de email)
    error_log("EMAIL ENVIADO A: $email - ASUNTO: $asunto");
    return true;
}

// Obtener médicos por especialidad
function getMedicosPorEspecialidad($especialidad_id) {
    global $pdo;
    
    $sql = "SELECT u.id, u.nombre, m.licencia_medica 
            FROM usuarios u 
            JOIN medicos m ON u.id = m.usuario_id 
            WHERE m.especialidad_id = ? AND u.tipo_usuario = 'medico'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$especialidad_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>