<?php
// No iniciar sesión aquí, ya se inicia en config.php

// Verificar si el usuario está logueado
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Verificar tipo de usuario desde la base de datos
function getUserType() {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    // Si ya tenemos el tipo en sesión, usarlo
    if (isset($_SESSION['tipo_usuario'])) {
        return $_SESSION['tipo_usuario'];
    }
    
    // Si no, consultar la base de datos
    global $pdo;
    $user_id = $_SESSION['user_id'];
    
    try {
        $sql = "SELECT tipo FROM usuarios WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            $_SESSION['tipo_usuario'] = $user['tipo'];
            return $user['tipo'];
        }
    } catch (PDOException $e) {
        error_log("Error al obtener tipo de usuario: " . $e->getMessage());
    }
    
    return null;
}

// Redirigir según tipo de usuario
function redirectByUserType() {
    if (isLoggedIn()) {
        $tipo = getUserType();
        switch($tipo) {
            case 'paciente':
                header('Location: dashboard/paciente.php');
                break;
            case 'medico':
                header('Location: dashboard/medico.php');
                break;
            case 'administrador':
                header('Location: dashboard/administrador.php');
                break;
            default:
                // Si no tiene tipo válido, cerrar sesión
                session_destroy();
                header('Location: ../login.php');
                break;
        }
        exit;
    }
}

// Cerrar sesión
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ../index.php');
    exit;
}
?>