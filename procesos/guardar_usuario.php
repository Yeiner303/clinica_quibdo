<?php
include '../includes/config.php';
include '../includes/auth.php';

if (!isLoggedIn() || getUserType() != 'administrador') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $usuario_id = $_POST['usuario_id'] ?? null;
    $tipo_usuario = $_POST['tipo_usuario'];
    $numero_documento = $_POST['numero_documento'];
    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    $telefono = $_POST['telefono'];
    $contraseña = $_POST['contraseña'];
    
    try {
        if ($usuario_id) {
            // Actualizar usuario existente
            if (!empty($contraseña)) {
                $hashed_password = password_hash($contraseña, PASSWORD_DEFAULT);
                $sql = "UPDATE usuarios SET numero_documento=?, nombre=?, email=?, telefono=?, contraseña=? WHERE id=?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$numero_documento, $nombre, $email, $telefono, $hashed_password, $usuario_id]);
            } else {
                $sql = "UPDATE usuarios SET numero_documento=?, nombre=?, email=?, telefono=? WHERE id=?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$numero_documento, $nombre, $email, $telefono, $usuario_id]);
            }
            
            // Si es médico, actualizar datos de médico
            if ($tipo_usuario == 'medico') {
                $especialidad_id = $_POST['especialidad_id'];
                $licencia_medica = $_POST['licencia_medica'];
                
                $sql_medico = "UPDATE medicos SET especialidad_id=?, licencia_medica=? WHERE usuario_id=?";
                $stmt_medico = $pdo->prepare($sql_medico);
                $stmt_medico->execute([$especialidad_id, $licencia_medica, $usuario_id]);
            }
            
            header('Location: ../administrador/administrador.php?section=usuarios&success=Usuario actualizado correctamente');
        } else {
            // Crear nuevo usuario
            $hashed_password = password_hash($contraseña, PASSWORD_DEFAULT);
            $sql = "INSERT INTO usuarios (numero_documento, nombre, email, telefono, contraseña, tipo_usuario, fecha_registro) 
                    VALUES (?, ?, ?, ?, ?, ?, NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$numero_documento, $nombre, $email, $telefono, $hashed_password, $tipo_usuario]);
            
            $nuevo_usuario_id = $pdo->lastInsertId();
            
            // Si es médico, crear registro en tabla medicos
            if ($tipo_usuario == 'medico') {
                $especialidad_id = $_POST['especialidad_id'];
                $licencia_medica = $_POST['licencia_medica'];
                
                $sql_medico = "INSERT INTO medicos (usuario_id, especialidad_id, licencia_medica) VALUES (?, ?, ?)";
                $stmt_medico = $pdo->prepare($sql_medico);
                $stmt_medico->execute([$nuevo_usuario_id, $especialidad_id, $licencia_medica]);
            }
            
            header('Location: ../administrador/administrador.php?section=usuarios&success=Usuario creado correctamente');
        }
    } catch (PDOException $e) {
        header('Location: ../administrador/administrador.php?section=usuarios&error=Error al guardar usuario: ' . $e->getMessage());
    }
}
?>