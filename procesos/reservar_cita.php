<?php
session_start();
include '../includes/config.php';
include '../includes/auth.php';

if (!isLoggedIn() || getUserType() != 'paciente') {
    $_SESSION['error'] = 'No tienes permisos para realizar esta acción';
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paciente_id = $_SESSION['user_id'];
    $medico_id = $_POST['medico_id'];
    $especialidad_id = $_POST['especialidad_id'];
    $fecha_hora = $_POST['fecha_hora'];
    $motivo_consulta = $_POST['motivo_consulta'];

    try {
        // Validar que la fecha sea futura
        $fecha_seleccionada = new DateTime($fecha_hora);
        $ahora = new DateTime();
        if ($fecha_seleccionada <= $ahora) {
            $_SESSION['error'] = 'La fecha y hora deben ser futuras';
            header('Location: ../dashboard/paciente.php');
            exit;
        }

        // Validar disponibilidad del médico
        $sql_disponibilidad = "SELECT COUNT(*) as count 
                              FROM citas 
                              WHERE medico_id = ? 
                              AND fecha_hora = ? 
                              AND estado NOT IN ('cancelada', 'no_asistio')";
        $stmt_disponibilidad = $pdo->prepare($sql_disponibilidad);
        $stmt_disponibilidad->execute([$medico_id, $fecha_hora]);
        $disponibilidad = $stmt_disponibilidad->fetch(PDO::FETCH_ASSOC);

        if ($disponibilidad['count'] > 0) {
            $_SESSION['error'] = 'El médico no está disponible en ese horario. Por favor, selecciona otro horario.';
            header('Location: ../dashboard/paciente.php');
            exit;
        }

        // Validar horario laboral del médico
        $dia_semana = $fecha_seleccionada->format('l');
        $hora_seleccionada = $fecha_seleccionada->format('H:i:s');
        
        // Mapear días en inglés a español
        $dias_map = [
            'Monday' => 'Lunes',
            'Tuesday' => 'Martes',
            'Wednesday' => 'Miércoles',
            'Thursday' => 'Jueves',
            'Friday' => 'Viernes',
            'Saturday' => 'Sábado',
            'Sunday' => 'Domingo'
        ];
        $dia_semana_es = $dias_map[$dia_semana];

        $sql_horario = "SELECT COUNT(*) as count 
                       FROM horarios_medicos 
                       WHERE medico_id = ? 
                       AND dia_semana = ? 
                       AND hora_inicio <= ? 
                       AND hora_fin >= ?";
        $stmt_horario = $pdo->prepare($sql_horario);
        $stmt_horario->execute([$medico_id, $dia_semana_es, $hora_seleccionada, $hora_seleccionada]);
        $horario = $stmt_horario->fetch(PDO::FETCH_ASSOC);

        if ($horario['count'] == 0) {
            $_SESSION['error'] = 'El médico no trabaja en ese horario. Por favor, selecciona un horario dentro de su jornada laboral.';
            header('Location: ../pacientes/paciente.php');
            exit;
        }

        // Insertar la cita
        $sql = "INSERT INTO citas (paciente_id, medico_id, especialidad_id, fecha_hora, motivo_consulta, estado) 
                VALUES (?, ?, ?, ?, ?, 'pendiente')";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$paciente_id, $medico_id, $especialidad_id, $fecha_hora, $motivo_consulta]);

        // Registrar en el historial
        $cita_id = $pdo->lastInsertId();
        $sql_historial = "INSERT INTO historial_citas (cita_id, accion, usuario_id, observaciones) 
                         VALUES (?, 'creacion', ?, 'Cita creada por el paciente')";
        $stmt_historial = $pdo->prepare($sql_historial);
        $stmt_historial->execute([$cita_id, $paciente_id]);

        $_SESSION['success'] = 'Cita reservada exitosamente. Será confirmada por el médico.';
        header('Location: ../dashboard/paciente.php');
        exit;

    } catch (PDOException $e) {
        $_SESSION['error'] = 'Error al reservar la cita: ' . $e->getMessage();
        header('Location: ../dashboard/paciente.php');
        exit;
    }
} else {
    $_SESSION['error'] = 'Método no permitido';
    header('Location: ../dashborard/paciente.php');
    exit;
}
?>