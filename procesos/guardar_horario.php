<?php
include '../includes/config.php';
include '../includes/auth.php';

if (!isLoggedIn() || getUserType() != 'medico') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    
    try {
        // Obtener el id del médico desde la tabla medicos
        $sql_medico = "SELECT id FROM medicos WHERE usuario_id = ?";
        $stmt_medico = $pdo->prepare($sql_medico);
        $stmt_medico->execute([$user_id]);
        $medico = $stmt_medico->fetch(PDO::FETCH_ASSOC);
        
        if (!$medico) {
            $_SESSION['error'] = "No se encontró el perfil médico asociado";
            header('Location: ../dashboard/medico.php?section=horario');
            exit;
        }
        
        $medico_id = $medico['id'];
        
        // Eliminar horarios existentes
        $sql_delete = "DELETE FROM horarios_medicos WHERE medico_id = ?";
        $stmt_delete = $pdo->prepare($sql_delete);
        $stmt_delete->execute([$medico_id]);
        
        // Insertar nuevos horarios
        $dias = $_POST['dias'] ?? [];
        $sql_insert = "INSERT INTO horarios_medicos (medico_id, dia_semana, hora_inicio, hora_fin) VALUES (?, ?, ?, ?)";
        $stmt_insert = $pdo->prepare($sql_insert);
        
        foreach($dias as $dia) {
            $hora_inicio = $_POST['hora_inicio_' . $dia] ?? '';
            $hora_fin = $_POST['hora_fin_' . $dia] ?? '';
            
            if (!empty($hora_inicio) && !empty($hora_fin)) {
                $stmt_insert->execute([$medico_id, $dia, $hora_inicio, $hora_fin]);
            }
        }
        
        $_SESSION['success'] = "Horario actualizado exitosamente";
        
    } catch(PDOException $e) {
        $_SESSION['error'] = "Error al guardar el horario: " . $e->getMessage();
    }
}

header('Location: ../dashboard/medico.php?section=horario');
exit;
?>