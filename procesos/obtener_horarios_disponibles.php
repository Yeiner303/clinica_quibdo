<?php
include '../includes/config.php';
include '../includes/auth.php';

if (!isLoggedIn()) {
    header('HTTP/1.1 401 Unauthorized');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['medico_id']) && isset($_POST['fecha'])) {
    $medico_id = $_POST['medico_id'];
    $fecha = $_POST['fecha'];
    
    // Obtener día de la semana
    $timestamp = strtotime($fecha);
    $dia_semana_ingles = date('l', $timestamp);
    
    $dias_map = [
        'Monday' => 'Lunes',
        'Tuesday' => 'Martes', 
        'Wednesday' => 'Miércoles',
        'Thursday' => 'Jueves',
        'Friday' => 'Viernes',
        'Saturday' => 'Sábado',
        'Sunday' => 'Domingo'
    ];
    
    $dia_semana = $dias_map[$dia_semana_ingles];
    
    // Obtener horario laboral del médico
    $sql_horario = "SELECT hora_inicio, hora_fin 
                   FROM horarios_medicos 
                   WHERE medico_id = ? AND dia_semana = ?";
    $stmt_horario = $pdo->prepare($sql_horario);
    $stmt_horario->execute([$medico_id, $dia_semana]);
    $horarios = $stmt_horario->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($horarios)) {
        echo '<option value="">El médico no trabaja este día</option>';
        exit;
    }
    
    // Generar horarios disponibles (cada 30 minutos)
    $horarios_disponibles = [];
    
    foreach ($horarios as $horario) {
        $hora_inicio = new DateTime($horario['hora_inicio']);
        $hora_fin = new DateTime($horario['hora_fin']);
        
        while ($hora_inicio < $hora_fin) {
            $horario_str = $hora_inicio->format('H:i:s');
            $horario_display = $hora_inicio->format('H:i A');
            
            // Verificar si el horario está ocupado
            $sql_ocupado = "SELECT COUNT(*) as count 
                           FROM citas 
                           WHERE medico_id = ? 
                           AND fecha_hora = ? 
                           AND estado NOT IN ('cancelada', 'no_asistio')";
            $stmt_ocupado = $pdo->prepare($sql_ocupado);
            $fecha_hora_completa = $fecha . ' ' . $horario_str;
            $stmt_ocupado->execute([$medico_id, $fecha_hora_completa]);
            $ocupado = $stmt_ocupado->fetch(PDO::FETCH_ASSOC);
            
            if ($ocupado['count'] == 0) {
                $horarios_disponibles[] = [
                    'valor' => $horario_str,
                    'display' => $horario_display
                ];
            }
            
            $hora_inicio->modify('+30 minutes');
        }
    }
    
    if (empty($horarios_disponibles)) {
        echo '<option value="">No hay horarios disponibles para esta fecha</option>';
    } else {
        echo '<option value="">Selecciona un horario</option>';
        foreach ($horarios_disponibles as $horario) {
            echo '<option value="' . $horario['valor'] . '">' . $horario['display'] . '</option>';
        }
    }
} else {
    echo '<option value="">Error en la solicitud</option>';
}
?>