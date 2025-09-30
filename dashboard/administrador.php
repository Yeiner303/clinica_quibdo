<?php
include '../includes/config.php';
include '../includes/auth.php';

if (!isLoggedIn() || getUserType() != 'administrador') {
    header('Location: ../login.php');
    exit;
}

// Obtener estadísticas
$sql_citas = "SELECT COUNT(*) as total FROM citas";
$total_citas = $pdo->query($sql_citas)->fetchColumn();

$sql_citas_hoy = "SELECT COUNT(*) as total FROM citas WHERE DATE(fecha_hora) = CURDATE()";
$citas_hoy = $pdo->query($sql_citas_hoy)->fetchColumn();

$sql_medicos = "SELECT COUNT(*) as total FROM usuarios WHERE tipo_usuario = 'medico'";
$total_medicos = $pdo->query($sql_medicos)->fetchColumn();

$sql_pacientes = "SELECT COUNT(*) as total FROM usuarios WHERE tipo_usuario = 'paciente'";
$total_pacientes = $pdo->query($sql_pacientes)->fetchColumn();

// Obtener citas recientes para el dashboard - CORREGIDO
$sql_citas_recientes = "SELECT c.*, 
                        m.nombre as medico_nombre, 
                        p.nombre as paciente_nombre 
                        FROM citas c 
                        LEFT JOIN medicos med ON c.medico_id = med.id 
                        LEFT JOIN usuarios m ON med.usuario_id = m.id 
                        LEFT JOIN usuarios p ON c.paciente_id = p.id 
                        ORDER BY c.fecha_hora DESC 
                        LIMIT 5";
$citas_recientes = $pdo->query($sql_citas_recientes)->fetchAll(PDO::FETCH_ASSOC);

// Obtener estadísticas para reportes
$sql_citas_mes = "SELECT COUNT(*) as total FROM citas WHERE MONTH(fecha_hora) = MONTH(CURDATE()) AND YEAR(fecha_hora) = YEAR(CURDATE())";
$citas_mes_actual = $pdo->query($sql_citas_mes)->fetchColumn();

$sql_citas_mes_pasado = "SELECT COUNT(*) as total FROM citas WHERE MONTH(fecha_hora) = MONTH(CURDATE() - INTERVAL 1 MONTH) AND YEAR(fecha_hora) = YEAR(CURDATE() - INTERVAL 1 MONTH)";
$citas_mes_pasado = $pdo->query($sql_citas_mes_pasado)->fetchColumn();

// Verificar si existe la columna precio antes de usarla
try {
    $sql_check_precio = "SHOW COLUMNS FROM citas LIKE 'precio'";
    $precio_exists = $pdo->query($sql_check_precio)->fetch();
    if ($precio_exists) {
        $sql_ingresos_mes = "SELECT SUM(precio) as total FROM citas WHERE MONTH(fecha_hora) = MONTH(CURDATE()) AND YEAR(fecha_hora) = YEAR(CURDATE()) AND estado = 'completada'";
        $ingresos_mes = $pdo->query($sql_ingresos_mes)->fetchColumn() ?? 0;
    } else {
        $ingresos_mes = 0;
    }
} catch (Exception $e) {
    $ingresos_mes = 0;
}

// Estadísticas por especialidad - CORREGIDO
$sql_especialidades = "SELECT e.nombre as especialidad, COUNT(c.id) as total_citas 
                       FROM especialidades e 
                       LEFT JOIN medicos m ON e.id = m.especialidad_id 
                       LEFT JOIN citas c ON m.id = c.medico_id 
                       WHERE e.nombre IS NOT NULL 
                       GROUP BY e.id, e.nombre 
                       ORDER BY total_citas DESC";
$especialidades_stats = $pdo->query($sql_especialidades)->fetchAll(PDO::FETCH_ASSOC);

// Obtener especialidades para formularios
$sql_especialidades = "SELECT * FROM especialidades ORDER BY nombre";
$especialidades = $pdo->query($sql_especialidades)->fetchAll(PDO::FETCH_ASSOC);

// Procesar formulario de nuevo usuario
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_usuario'])) {
    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    $telefono = $_POST['telefono'];
    $tipo_usuario = $_POST['tipo_usuario'];
    $especialidad = $_POST['especialidad'] ?? null;
    $numero_documento = $_POST['numero_documento'] ?? null;
    
    try {
        // Verificar la estructura de la tabla usuarios
        $sql_check = "DESCRIBE usuarios";
        $stmt_check = $pdo->query($sql_check);
        $columns = $stmt_check->fetchAll(PDO::FETCH_COLUMN);
        
        // Construir la consulta INSERT basada en las columnas disponibles
        $available_columns = [];
        $placeholders = [];
        $values = [];
        
        // Campos básicos que deberían existir
        $basic_fields = [
            'nombre' => $nombre,
            'email' => $email,
            'telefono' => $telefono,
            'tipo_usuario' => $tipo_usuario,
            'numero_documento' => $numero_documento ?: substr(md5(uniqid()), 0, 10)
        ];
        
        foreach ($basic_fields as $column => $value) {
            if (in_array($column, $columns)) {
                $available_columns[] = $column;
                $placeholders[] = '?';
                $values[] = $value;
            }
        }
        
        // Campo contraseña (si existe)
        if (in_array('contraseña', $columns)) {
            $password_temp = substr(md5(uniqid()), 0, 8);
            $password_hash = password_hash($password_temp, PASSWORD_DEFAULT);
            $available_columns[] = 'contraseña';
            $placeholders[] = '?';
            $values[] = $password_hash;
        }
        
        // Si no hay columnas disponibles, mostrar error
        if (empty($available_columns)) {
            throw new Exception("No se encontraron columnas válidas en la tabla usuarios");
        }
        
        // Construir y ejecutar la consulta
        $sql = "INSERT INTO usuarios (" . implode(', ', $available_columns) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        
        $usuario_id = $pdo->lastInsertId();
        
        // Si es médico, crear registro en tabla medicos
        if ($tipo_usuario == 'medico' && $especialidad) {
            $licencia_medica = 'LM-AUTO-' . str_pad($usuario_id, 6, '0', STR_PAD_LEFT);
            $sql_medico = "INSERT INTO medicos (usuario_id, especialidad_id, licencia_medica) VALUES (?, ?, ?)";
            $stmt_medico = $pdo->prepare($sql_medico);
            $stmt_medico->execute([$usuario_id, $especialidad, $licencia_medica]);
        }
        
        // Mensaje de éxito
        if (in_array('contraseña', $columns)) {
            $mensaje_exito = "Usuario creado exitosamente. ID: $usuario_id, Contraseña temporal: $password_temp";
        } else {
            $mensaje_exito = "Usuario creado exitosamente. ID: $usuario_id";
        }
        
    } catch (PDOException $e) {
        $mensaje_error = "Error al crear usuario: " . $e->getMessage();
    } catch (Exception $e) {
        $mensaje_error = "Error: " . $e->getMessage();
    }
}

// Procesar edición de usuario
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['editar_usuario'])) {
    $usuario_id = $_POST['usuario_id'];
    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    $telefono = $_POST['telefono'];
    $tipo_usuario = $_POST['tipo_usuario'];
    $especialidad = $_POST['especialidad'] ?? null;
    $numero_documento = $_POST['numero_documento'] ?? null;
    
    try {
        // Verificar la estructura de la tabla usuarios
        $sql_check = "DESCRIBE usuarios";
        $stmt_check = $pdo->query($sql_check);
        $columns = $stmt_check->fetchAll(PDO::FETCH_COLUMN);
        
        // Construir la consulta UPDATE basada en las columnas disponibles
        $update_fields = [];
        $values = [];
        
        // Campos básicos
        $basic_fields = [
            'nombre' => $nombre,
            'email' => $email,
            'telefono' => $telefono,
            'tipo_usuario' => $tipo_usuario,
            'numero_documento' => $numero_documento
        ];
        
        foreach ($basic_fields as $column => $value) {
            if (in_array($column, $columns)) {
                $update_fields[] = "$column = ?";
                $values[] = $value;
            }
        }
        
        // Agregar ID al final para el WHERE
        $values[] = $usuario_id;
        
        // Construir y ejecutar la consulta
        $sql = "UPDATE usuarios SET " . implode(', ', $update_fields) . " WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        
        // Si es médico, actualizar registro en tabla medicos
        if ($tipo_usuario == 'medico' && $especialidad) {
            // Verificar si ya existe registro en medicos
            $sql_check_medico = "SELECT id FROM medicos WHERE usuario_id = ?";
            $stmt_check = $pdo->prepare($sql_check_medico);
            $stmt_check->execute([$usuario_id]);
            $medico_existente = $stmt_check->fetch();
            
            if ($medico_existente) {
                // Actualizar
                $sql_update_medico = "UPDATE medicos SET especialidad_id = ? WHERE usuario_id = ?";
                $stmt_update = $pdo->prepare($sql_update_medico);
                $stmt_update->execute([$especialidad, $usuario_id]);
            } else {
                // Crear nuevo
                $licencia_medica = 'LM-AUTO-' . str_pad($usuario_id, 6, '0', STR_PAD_LEFT);
                $sql_insert_medico = "INSERT INTO medicos (usuario_id, especialidad_id, licencia_medica) VALUES (?, ?, ?)";
                $stmt_insert = $pdo->prepare($sql_insert_medico);
                $stmt_insert->execute([$usuario_id, $especialidad, $licencia_medica]);
            }
        }
        
        $mensaje_exito = "Usuario actualizado exitosamente.";
        
    } catch (PDOException $e) {
        $mensaje_error = "Error al actualizar usuario: " . $e->getMessage();
    }
}

// Procesar eliminación de usuario
if (isset($_GET['eliminar'])) {
    $usuario_id = $_GET['eliminar'];
    
    try {
        // Verificar si el usuario tiene citas asociadas como paciente
        $sql_check_citas = "SELECT COUNT(*) FROM citas WHERE paciente_id = ?";
        $stmt_check = $pdo->prepare($sql_check_citas);
        $stmt_check->execute([$usuario_id]);
        $citas_asociadas = $stmt_check->fetchColumn();
        
        // Verificar si es médico y tiene citas
        $sql_check_medico_citas = "SELECT COUNT(*) FROM citas c 
                                  JOIN medicos m ON c.medico_id = m.id 
                                  WHERE m.usuario_id = ?";
        $stmt_check_medico = $pdo->prepare($sql_check_medico_citas);
        $stmt_check_medico->execute([$usuario_id]);
        $citas_medico_asociadas = $stmt_check_medico->fetchColumn();
        
        $total_citas_asociadas = $citas_asociadas + $citas_medico_asociadas;
        
        if ($total_citas_asociadas > 0) {
            $mensaje_error = "No se puede eliminar el usuario porque tiene citas asociadas.";
        } else {
            // Primero eliminar de tabla medicos si es médico
            $sql_check_medico = "SELECT id FROM medicos WHERE usuario_id = ?";
            $stmt_check = $pdo->prepare($sql_check_medico);
            $stmt_check->execute([$usuario_id]);
            $medico = $stmt_check->fetch();
            
            if ($medico) {
                $sql_delete_medico = "DELETE FROM medicos WHERE usuario_id = ?";
                $stmt_delete_medico = $pdo->prepare($sql_delete_medico);
                $stmt_delete_medico->execute([$usuario_id]);
            }
            
            // Luego eliminar de usuarios
            $sql = "DELETE FROM usuarios WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$usuario_id]);
            $mensaje_exito = "Usuario eliminado exitosamente.";
        }
        
    } catch (PDOException $e) {
        $mensaje_error = "Error al eliminar usuario: " . $e->getMessage();
    }
}

// Obtener datos de usuario para edición
$usuario_editar = null;
if (isset($_GET['editar'])) {
    $usuario_id = $_GET['editar'];
    $sql = "SELECT u.*, m.especialidad_id 
            FROM usuarios u 
            LEFT JOIN medicos m ON u.id = m.usuario_id 
            WHERE u.id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$usuario_id]);
    $usuario_editar = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Obtener lista de médicos - CORREGIDO
$sql_medicos_lista = "SELECT u.*, m.especialidad_id, m.licencia_medica, e.nombre as especialidad_nombre 
                      FROM usuarios u 
                      JOIN medicos m ON u.id = m.usuario_id 
                      LEFT JOIN especialidades e ON m.especialidad_id = e.id 
                      WHERE u.tipo_usuario = 'medico' 
                      ORDER BY u.nombre";
$medicos = $pdo->query($sql_medicos_lista)->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de pacientes
$sql_pacientes_lista = "SELECT * FROM usuarios WHERE tipo_usuario = 'paciente' ORDER BY nombre";
$pacientes = $pdo->query($sql_pacientes_lista)->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de administradores
$sql_admin_lista = "SELECT * FROM usuarios WHERE tipo_usuario = 'administrador' ORDER BY nombre";
$administradores = $pdo->query($sql_admin_lista)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Administrador - Clínica Quibdó</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #1a365d;
            --secondary: #2b6cb0;
            --accent: #4299e1;
            --success: #38a169;
            --warning: #d69e2e;
            --danger: #e53e3e;
            --info: #3182ce;
            --light: #f7fafc;
            --dark: #2d3748;
            --gray: #718096;
            --white: #ffffff;
            --sidebar-width: 280px;
            --header-height: 70px;
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Roboto', 'Oxygen', 'Ubuntu', 'Cantarell', sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
            overflow-x: hidden;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary) 0%, #2c5282 100%);
            color: var(--white);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: var(--transition);
            z-index: 1000;
            box-shadow: var(--shadow-lg);
        }

        .sidebar-header {
            padding: 25px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.1);
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .sidebar-header h2 i {
            color: var(--accent);
            font-size: 1.8rem;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .sidebar-menu ul {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 5px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            color: rgba(255, 255, 255, 0.85);
            text-decoration: none;
            transition: var(--transition);
            border-left: 4px solid transparent;
            font-weight: 500;
        }

        .sidebar-menu a:hover, 
        .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.1);
            color: var(--white);
            border-left-color: var(--accent);
            padding-left: 30px;
        }

        .sidebar-menu a i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: var(--transition);
        }

        /* Header */
        .header {
            height: var(--header-height);
            background: var(--white);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-left h1 {
            font-size: 1.5rem;
            color: var(--primary);
            font-weight: 700;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            padding: 8px 15px;
            border-radius: 50px;
            transition: var(--transition);
        }

        .user-profile:hover {
            background: rgba(66, 153, 225, 0.1);
        }

        .user-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-weight: bold;
            box-shadow: var(--shadow);
        }

        .logout-btn {
            background: var(--danger);
            color: var(--white);
            border: none;
            padding: 10px 18px;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
            font-weight: 500;
            box-shadow: var(--shadow);
        }

        .logout-btn:hover {
            background: #c53030;
            transform: translateY(-2px);
        }

        /* Content Area */
        .content {
            padding: 30px;
        }

        .page-title {
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .page-title h2 {
            font-size: 1.8rem;
            color: var(--primary);
            font-weight: 700;
            position: relative;
            padding-bottom: 10px;
        }

        .page-title h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 50px;
            height: 3px;
            background: var(--accent);
            border-radius: 3px;
        }

        /* Cards */
        .card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
            overflow: hidden;
            transition: var(--transition);
        }

        .card:hover {
            box-shadow: var(--shadow-lg);
        }

        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--light);
        }

        .card-header h3 {
            font-size: 1.3rem;
            color: var(--primary);
            font-weight: 700;
        }

        .card-body {
            padding: 25px;
        }

        /* Forms */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #cbd5e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
            background: var(--white);
        }

        .form-control:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.2);
            outline: none;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            box-shadow: var(--shadow);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--secondary), var(--accent));
            color: var(--white);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #2c5aa0, #3182ce);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success), #48bb78);
            color: var(--white);
        }

        .btn-success:hover {
            background: linear-gradient(135deg, #2f855a, #38a169);
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--warning), #ed8936);
            color: var(--white);
        }

        .btn-warning:hover {
            background: linear-gradient(135deg, #d69e2e, #dd6b20);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--danger), #fc8181);
            color: var(--white);
        }

        .btn-danger:hover {
            background: linear-gradient(135deg, #e53e3e, #f56565);
        }

        .btn-sm {
            padding: 8px 15px;
            font-size: 0.9rem;
        }

        /* Tables */
        .table-responsive {
            overflow-x: auto;
            border-radius: 8px;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th, .table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        .table th {
            background: #f7fafc;
            font-weight: 700;
            color: var(--dark);
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        .table tbody tr {
            transition: var(--transition);
        }

        .table tbody tr:hover {
            background: #f7fafc;
            transform: scale(1.01);
        }

        .badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .badge-success {
            background: rgba(56, 161, 105, 0.15);
            color: var(--success);
        }

        .badge-warning {
            background: rgba(214, 158, 46, 0.15);
            color: var(--warning);
        }

        .badge-danger {
            background: rgba(229, 62, 62, 0.15);
            color: var(--danger);
        }

        .badge-secondary {
            background: rgba(116, 127, 140, 0.15);
            color: var(--gray);
        }

        /* Tabs */
        .tabs {
            display: flex;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 25px;
            background: var(--white);
            border-radius: 8px 8px 0 0;
            overflow: hidden;
        }

        .tab {
            padding: 15px 25px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: var(--transition);
            font-weight: 600;
            color: var(--gray);
        }

        .tab.active {
            color: var(--accent);
            border-bottom-color: var(--accent);
            background: rgba(66, 153, 225, 0.05);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }

        /* Search Box */
        .search-box {
            position: relative;
            width: 300px;
        }

        .search-box .form-control {
            padding-left: 40px;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }

        /* Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            padding: 20px;
        }

        .modal-overlay.active {
            display: flex;
            animation: fadeIn 0.3s ease;
        }

        .modal {
            background: var(--white);
            border-radius: 12px;
            width: 100%;
            max-width: 600px;
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            transform: translateY(-20px);
            opacity: 0;
            transition: var(--transition);
        }

        .modal-overlay.active .modal {
            transform: translateY(0);
            opacity: 1;
        }

        .modal-header {
            padding: 20px 25px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--light);
        }

        .modal-header h3 {
            font-size: 1.3rem;
            color: var(--primary);
            font-weight: 700;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--gray);
            transition: var(--transition);
        }

        .modal-close:hover {
            color: var(--danger);
        }

        .modal-body {
            padding: 25px;
            max-height: 70vh;
            overflow-y: auto;
        }

        .modal-footer {
            padding: 20px 25px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: flex-end;
            gap: 15px;
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-success {
            background: rgba(56, 161, 105, 0.15);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .alert-danger {
            background: rgba(229, 62, 62, 0.15);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        /* Confirmation Modal */
        .confirmation-modal .modal {
            max-width: 500px;
        }

        .confirmation-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        /* Additional styles for stats cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--white);
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--shadow);
            text-align: center;
            transition: var(--transition);
            border-left: 4px solid var(--accent);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-card.primary { border-left-color: var(--primary); }
        .stat-card.success { border-left-color: var(--success); }
        .stat-card.warning { border-left-color: var(--warning); }
        .stat-card.danger { border-left-color: var(--danger); }
        .stat-card.info { border-left-color: var(--info); }

        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            opacity: 0.8;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--dark);
        }

        .stat-label {
            color: var(--gray);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        .stat-change {
            margin-top: 10px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .stat-change.positive { color: var(--success); }
        .stat-change.negative { color: var(--danger); }

        .chart-container {
            background: var(--white);
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .chart-title {
            font-size: 1.3rem;
            color: var(--primary);
            margin-bottom: 20px;
            font-weight: 700;
        }

        .recent-activities {
            background: var(--white);
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--shadow);
        }

        .activity-item {
            display: flex;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(66, 153, 225, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            color: var(--accent);
        }

        .activity-content {
            flex: 1;
        }

        .activity-title {
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .activity-time {
            color: var(--gray);
            font-size: 0.9rem;
        }

        .report-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: var(--white);
            border-radius: 12px;
            padding: 25px;
            box-shadow: var(--shadow);
        }

        .summary-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .summary-label {
            color: var(--gray);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }

        .comparison {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
            font-size: 0.9rem;
        }

        .comparison.positive { color: var(--success); }
        .comparison.negative { color: var(--danger); }

        .specialty-stats {
            margin-top: 20px;
        }

        .specialty-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .specialty-item:last-child {
            border-bottom: none;
        }

        .specialty-name {
            font-weight: 500;
        }

        .specialty-count {
            background: var(--accent);
            color: var(--white);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .text-muted {
            color: var(--gray);
        }

        .content-grid {
            display: grid;
            gap: 30px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .sidebar {
                width: 80px;
                overflow: visible;
            }

            .sidebar-header h2 span, 
            .sidebar-menu a span {
                display: none;
            }

            .sidebar-header {
                padding: 20px 10px;
            }

            .sidebar-menu a {
                justify-content: center;
                padding: 18px 10px;
            }

            .sidebar-menu a i {
                margin-right: 0;
                font-size: 1.3rem;
            }

            .main-content {
                margin-left: 80px;
            }
            
            .search-box {
                width: 200px;
            }

            .content-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .header {
                padding: 0 20px;
            }

            .content {
                padding: 20px;
            }

            .user-profile span {
                display: none;
            }
            
            .tabs {
                flex-direction: column;
            }
            
            .tab {
                border-bottom: none;
                border-left: 3px solid transparent;
            }
            
            .tab.active {
                border-bottom-color: transparent;
                border-left-color: var(--accent);
            }
            
            .page-title {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .modal-overlay {
                padding: 10px;
            }
            
            .table-responsive {
                font-size: 0.9rem;
            }
            
            .btn-sm {
                padding: 6px 10px;
                font-size: 0.8rem;
            }

            .report-summary {
                grid-template-columns: 1fr;
            }

            .stat-value {
                font-size: 1.5rem;
            }
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in {
            animation: fadeIn 0.5s ease forwards;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-heartbeat"></i> <span>Clínica Quibdó</span></h2>
            </div>
            <nav class="sidebar-menu">
                <ul>
                    <li><a href="?section=inicio" class="<?php echo (!isset($_GET['section']) || $_GET['section'] == 'inicio') ? 'active' : ''; ?>"><i class="fas fa-home"></i> <span>Inicio</span></a></li>
                    <li><a href="?section=reportes" class="<?php echo (isset($_GET['section']) && $_GET['section'] == 'reportes') ? 'active' : ''; ?>"><i class="fas fa-chart-bar"></i> <span>Reportes</span></a></li>
                    <li><a href="?section=usuarios" class="<?php echo (isset($_GET['section']) && $_GET['section'] == 'usuarios') ? 'active' : ''; ?>"><i class="fas fa-users-cog"></i> <span>Gestión de Usuarios</span></a></li>
                    <li><a href="?section=configuracion"><i class="fas fa-cogs"></i> <span>Configuración</span></a></li>
                </ul>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <header class="header">
                <div class="header-left">
                    <h1>Panel de Administración</h1>
                </div>
                <div class="header-right">
                    <div class="user-profile">
                        <div class="user-avatar">A</div>
                        <span>Administrador</span>
                    </div>
                    <a href="?logout=1" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
                </div>
            </header>

            <!-- Content -->
            <div class="content">
                <?php if (!isset($_GET['section']) || $_GET['section'] == 'inicio'): ?>
                    <!-- Sección de Inicio/Dashboard -->
                    <div class="page-title">
                        <h2>Dashboard Principal</h2>
                        <div class="header-actions">
                            <span class="text-muted"><?php echo date('d/m/Y'); ?></span>
                        </div>
                    </div>

                    <!-- Estadísticas principales -->
                    <div class="stats-grid">
                        <div class="stat-card primary">
                            <div class="stat-icon">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                            <div class="stat-value"><?php echo $total_citas; ?></div>
                            <div class="stat-label">Total Citas</div>
                            <div class="stat-change positive">
                                <i class="fas fa-arrow-up"></i> <?php echo $citas_hoy; ?> hoy
                            </div>
                        </div>

                        <div class="stat-card success">
                            <div class="stat-icon">
                                <i class="fas fa-user-md"></i>
                            </div>
                            <div class="stat-value"><?php echo $total_medicos; ?></div>
                            <div class="stat-label">Médicos Activos</div>
                        </div>

                        <div class="stat-card warning">
                            <div class="stat-icon">
                                <i class="fas fa-user-injured"></i>
                            </div>
                            <div class="stat-value"><?php echo $total_pacientes; ?></div>
                            <div class="stat-label">Pacientes Registrados</div>
                        </div>

                        <div class="stat-card info">
                            <div class="stat-icon">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                            <div class="stat-value">$<?php echo number_format($ingresos_mes, 0, ',', '.'); ?></div>
                            <div class="stat-label">Ingresos del Mes</div>
                        </div>
                    </div>

                    <div class="content-grid" style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
                        <!-- Citas Recientes -->
                        <div class="card">
                            <div class="card-header">
                                <h3>Citas Recientes</h3>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($citas_recientes)): ?>
                                    <div class="table-responsive">
                                        <table class="table">
                                            <thead>
                                                <tr>
                                                    <th>Paciente</th>
                                                    <th>Médico</th>
                                                    <th>Fecha</th>
                                                    <th>Estado</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($citas_recientes as $cita): ?>
                                                <tr>
                                                    <td><?php echo $cita['paciente_nombre']; ?></td>
                                                    <td><?php echo $cita['medico_nombre']; ?></td>
                                                    <td><?php echo date('d/m/Y H:i', strtotime($cita['fecha_hora'])); ?></td>
                                                    <td>
                                                        <?php 
                                                        $estado = $cita['estado'] ?? 'pendiente';
                                                        $badge_class = $estado == 'completada' ? 'badge-success' : 
                                                                      ($estado == 'cancelada' ? 'badge-danger' : 'badge-warning');
                                                        ?>
                                                        <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($estado); ?></span>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No hay citas recientes.</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Actividad Reciente -->
                        <div class="recent-activities">
                            <h3 style="margin-bottom: 20px; color: var(--primary);">Actividad Reciente</h3>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">Nuevo médico registrado</div>
                                    <div class="activity-time">Hace 2 horas</div>
                                </div>
                            </div>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-calendar-plus"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">5 nuevas citas programadas</div>
                                    <div class="activity-time">Hoy</div>
                                </div>
                            </div>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-file-invoice-dollar"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">Reporte mensual generado</div>
                                    <div class="activity-time">Ayer</div>
                                </div>
                            </div>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-user-shield"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">Sistema actualizado</div>
                                    <div class="activity-time">Hace 3 días</div>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php elseif ($_GET['section'] == 'reportes'): ?>
                    <!-- Sección de Reportes -->
                    <div class="page-title">
                        <h2>Reportes y Estadísticas</h2>
                        <div class="header-actions">
                            <button class="btn btn-primary">
                                <i class="fas fa-download"></i> Exportar Reporte
                            </button>
                        </div>
                    </div>

                    <!-- Resumen de Reportes -->
                    <div class="report-summary">
                        <div class="summary-card">
                            <div class="summary-value"><?php echo $citas_mes_actual; ?></div>
                            <div class="summary-label">Citas Este Mes</div>
                            <div class="comparison <?php echo ($citas_mes_actual > $citas_mes_pasado) ? 'positive' : 'negative'; ?>">
                                <?php 
                                $diferencia = $citas_mes_actual - $citas_mes_pasado;
                                $porcentaje = $citas_mes_pasado > 0 ? abs(($diferencia / $citas_mes_pasado) * 100) : 0;
                                ?>
                                <i class="fas fa-arrow-<?php echo ($diferencia >= 0) ? 'up' : 'down'; ?>"></i>
                                <?php echo abs($diferencia); ?> citas (<?php echo number_format($porcentaje, 1); ?>%) 
                                <?php echo ($diferencia >= 0) ? 'más' : 'menos'; ?> que el mes pasado
                            </div>
                        </div>

                        <div class="summary-card">
                            <div class="summary-value">$<?php echo number_format($ingresos_mes, 0, ',', '.'); ?></div>
                            <div class="summary-label">Ingresos del Mes</div>
                            <div class="comparison positive">
                                <i class="fas fa-arrow-up"></i> Meta mensual: $10,000,000
                            </div>
                        </div>

                        <div class="summary-card">
                            <div class="summary-value"><?php echo $total_medicos; ?></div>
                            <div class="summary-label">Médicos Activos</div>
                            <div class="comparison positive">
                                <i class="fas fa-user-check"></i> <?php echo count(array_filter($medicos, function($m) { return ($m['estado'] ?? 'activo') == 'activo'; })); ?> activos
                            </div>
                        </div>
                    </div>

                    <!-- Estadísticas por Especialidad -->
                    <div class="card">
                        <div class="card-header">
                            <h3>Citas por Especialidad</h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($especialidades_stats)): ?>
                                <div class="specialty-stats">
                                    <?php foreach($especialidades_stats as $especialidad): ?>
                                        <div class="specialty-item">
                                            <div class="specialty-name">
                                                <i class="fas fa-stethoscope" style="margin-right: 10px; color: var(--accent);"></i>
                                                <?php echo $especialidad['especialidad']; ?>
                                            </div>
                                            <div class="specialty-count">
                                                <?php echo $especialidad['total_citas']; ?> citas
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted">No hay datos de especialidades disponibles.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Gráficos y Métricas -->
                    <div class="content-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                        <div class="chart-container">
                            <div class="chart-title">Distribución de Citas</div>
                            <div style="height: 300px; background: #f8f9fa; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: var(--gray);">
                                <i class="fas fa-chart-pie" style="font-size: 3rem; margin-right: 15px;"></i>
                                Gráfico de distribución
                            </div>
                        </div>

                        <div class="chart-container">
                            <div class="chart-title">Tendencia Mensual</div>
                            <div style="height: 300px; background: #f8f9fa; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: var(--gray);">
                                <i class="fas fa-chart-line" style="font-size: 3rem; margin-right: 15px;"></i>
                                Gráfico de tendencias
                            </div>
                        </div>
                    </div>

                <?php elseif ($_GET['section'] == 'usuarios'): ?>
                    <!-- Contenido de gestión de usuarios -->
                    <div class="page-title">
                        <h2>Gestión de Usuarios</h2>
                        <button class="btn btn-success" id="btnNuevoUsuario"><i class="fas fa-plus"></i> Nuevo Usuario</button>
                    </div>

                    <!-- Mostrar mensajes de éxito o error -->
                    <?php if (isset($mensaje_exito)): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> <?php echo $mensaje_exito; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($mensaje_error)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $mensaje_error; ?>
                        </div>
                    <?php endif; ?>

                    <div class="tabs">
                        <div class="tab active" data-tab="medicos">Médicos</div>
                        <div class="tab" data-tab="pacientes">Pacientes</div>
                        <div class="tab" data-tab="administradores">Administradores</div>
                    </div>

                    <div class="tab-content active" id="medicos">
                        <div class="card">
                            <div class="card-header">
                                <h3>Lista de Médicos</h3>
                                <div class="search-box">
                                    <i class="fas fa-search"></i>
                                    <input type="text" class="form-control" placeholder="Buscar médico...">
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Nombre</th>
                                                <th>Especialidad</th>
                                                <th>Email</th>
                                                <th>Teléfono</th>
                                                <th>Estado</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($medicos as $medico): ?>
                                            <tr>
                                                <td><?php echo $medico['id']; ?></td>
                                                <td><?php echo $medico['nombre']; ?></td>
                                                <td><?php echo $medico['especialidad_nombre'] ?? 'No especificada'; ?></td>
                                                <td><?php echo $medico['email']; ?></td>
                                                <td><?php echo $medico['telefono']; ?></td>
                                                <td>
                                                    <?php 
                                                    $estado = $medico['estado'] ?? 'activo';
                                                    $badge_class = $estado == 'activo' ? 'badge-success' : ($estado == 'inactivo' ? 'badge-secondary' : 'badge-warning');
                                                    ?>
                                                    <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($estado); ?></span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-primary btn-sm btn-editar" data-id="<?php echo $medico['id']; ?>">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm btn-eliminar" data-id="<?php echo $medico['id']; ?>" data-nombre="<?php echo $medico['nombre']; ?>">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-content" id="pacientes">
                        <div class="card">
                            <div class="card-header">
                                <h3>Lista de Pacientes</h3>
                                <div class="search-box">
                                    <i class="fas fa-search"></i>
                                    <input type="text" class="form-control" placeholder="Buscar paciente...">
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Nombre</th>
                                                <th>Email</th>
                                                <th>Teléfono</th>
                                                <th>Estado</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($pacientes as $paciente): ?>
                                            <tr>
                                                <td><?php echo $paciente['id']; ?></td>
                                                <td><?php echo $paciente['nombre']; ?></td>
                                                <td><?php echo $paciente['email']; ?></td>
                                                <td><?php echo $paciente['telefono']; ?></td>
                                                <td>
                                                    <?php 
                                                    $estado = $paciente['estado'] ?? 'activo';
                                                    $badge_class = $estado == 'activo' ? 'badge-success' : ($estado == 'inactivo' ? 'badge-secondary' : 'badge-warning');
                                                    ?>
                                                    <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($estado); ?></span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-primary btn-sm btn-editar" data-id="<?php echo $paciente['id']; ?>">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm btn-eliminar" data-id="<?php echo $paciente['id']; ?>" data-nombre="<?php echo $paciente['nombre']; ?>">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-content" id="administradores">
                        <div class="card">
                            <div class="card-header">
                                <h3>Lista de Administradores</h3>
                                <div class="search-box">
                                    <i class="fas fa-search"></i>
                                    <input type="text" class="form-control" placeholder="Buscar administrador...">
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Nombre</th>
                                                <th>Email</th>
                                                <th>Teléfono</th>
                                                <th>Estado</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($administradores as $admin): ?>
                                            <tr>
                                                <td><?php echo $admin['id']; ?></td>
                                                <td><?php echo $admin['nombre']; ?></td>
                                                <td><?php echo $admin['email']; ?></td>
                                                <td><?php echo $admin['telefono']; ?></td>
                                                <td>
                                                    <?php 
                                                    $estado = $admin['estado'] ?? 'activo';
                                                    $badge_class = $estado == 'activo' ? 'badge-success' : ($estado == 'inactivo' ? 'badge-secondary' : 'badge-warning');
                                                    ?>
                                                    <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($estado); ?></span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-primary btn-sm btn-editar" data-id="<?php echo $admin['id']; ?>">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-danger btn-sm btn-eliminar" data-id="<?php echo $admin['id']; ?>" data-nombre="<?php echo $admin['nombre']; ?>">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php elseif ($_GET['section'] == 'configuracion'): ?>
                    <!-- Sección de Configuración -->
                    <div class="page-title">
                        <h2>Configuración del Sistema</h2>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3>Configuración General</h3>
                        </div>
                        <div class="card-body">
                            <p>Esta sección está en desarrollo. Próximamente podrás configurar los parámetros del sistema.</p>
                        </div>
                    </div>

                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal para nuevo usuario -->
    <div class="modal-overlay" id="modalNuevoUsuario">
        <div class="modal">
            <div class="modal-header">
                <h3>Crear Nuevo Usuario</h3>
                <button class="modal-close" id="cerrarModal">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="nombre">Nombre Completo:</label>
                        <input type="text" id="nombre" name="nombre" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="telefono">Teléfono:</label>
                        <input type="tel" id="telefono" name="telefono" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="tipo_usuario">Tipo de Usuario:</label>
                        <select id="tipo_usuario" name="tipo_usuario" class="form-control" required>
                            <option value="">Seleccione un tipo</option>
                            <option value="medico">Médico</option>
                            <option value="paciente">Paciente</option>
                            <option value="administrador">Administrador</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="especialidadGroup" style="display: none;">
                        <label for="especialidad">Especialidad:</label>
                        <select id="especialidad" name="especialidad" class="form-control">
                            <option value="">Seleccione una especialidad</option>
                            <?php foreach($especialidades as $esp): ?>
                                <option value="<?php echo $esp['id']; ?>"><?php echo $esp['nombre']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="numero_documento">Número de Documento:</label>
                        <input type="text" id="numero_documento" name="numero_documento" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" id="cancelarModal">Cancelar</button>
                    <button type="submit" class="btn btn-success" name="crear_usuario">Crear Usuario</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal para editar usuario -->
    <div class="modal-overlay" id="modalEditarUsuario">
        <div class="modal">
            <div class="modal-header">
                <h3>Editar Usuario</h3>
                <button class="modal-close" id="cerrarModalEditar">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" id="usuario_id" name="usuario_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="editar_nombre">Nombre Completo:</label>
                        <input type="text" id="editar_nombre" name="nombre" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_email">Email:</label>
                        <input type="email" id="editar_email" name="email" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_telefono">Teléfono:</label>
                        <input type="tel" id="editar_telefono" name="telefono" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_tipo_usuario">Tipo de Usuario:</label>
                        <select id="editar_tipo_usuario" name="tipo_usuario" class="form-control" required>
                            <option value="medico">Médico</option>
                            <option value="paciente">Paciente</option>
                            <option value="administrador">Administrador</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="editar_especialidadGroup">
                        <label for="editar_especialidad">Especialidad:</label>
                        <select id="editar_especialidad" name="especialidad" class="form-control">
                            <option value="">Seleccione una especialidad</option>
                            <?php foreach($especialidades as $esp): ?>
                                <option value="<?php echo $esp['id']; ?>"><?php echo $esp['nombre']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="editar_numero_documento">Número de Documento:</label>
                        <input type="text" id="editar_numero_documento" name="numero_documento" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="editar_estado">Estado:</label>
                        <select id="editar_estado" name="estado" class="form-control">
                            <option value="activo">Activo</option>
                            <option value="inactivo">Inactivo</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" id="cancelarModalEditar">Cancelar</button>
                    <button type="submit" class="btn btn-primary" name="editar_usuario">Actualizar Usuario</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de confirmación para eliminar -->
    <div class="modal-overlay confirmation-modal" id="modalConfirmarEliminar">
        <div class="modal">
            <div class="modal-header">
                <h3>Confirmar Eliminación</h3>
                <button class="modal-close" id="cerrarModalConfirmar">&times;</button>
            </div>
            <div class="modal-body">
                <p>¿Está seguro de que desea eliminar al usuario <strong id="nombreUsuarioEliminar"></strong>?</p>
                <p class="text-muted">Esta acción no se puede deshacer.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" id="cancelarEliminar">Cancelar</button>
                <a href="#" class="btn btn-danger" id="confirmarEliminar">Eliminar</a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Tabs functionality
            const tabs = document.querySelectorAll('.tab');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    // Remove active class from all tabs and contents
                    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                    
                    // Add active class to clicked tab
                    this.classList.add('active');
                    
                    // Show corresponding content
                    const tabId = this.getAttribute('data-tab');
                    document.getElementById(tabId).classList.add('active');
                });
            });
            
            // Modal functionality for new user
            const btnNuevoUsuario = document.getElementById('btnNuevoUsuario');
            const modalNuevoUsuario = document.getElementById('modalNuevoUsuario');
            const cerrarModal = document.getElementById('cerrarModal');
            const cancelarModal = document.getElementById('cancelarModal');
            const tipoUsuarioSelect = document.getElementById('tipo_usuario');
            const especialidadGroup = document.getElementById('especialidadGroup');
            
            // Open modal for new user
            btnNuevoUsuario.addEventListener('click', function() {
                modalNuevoUsuario.classList.add('active');
            });
            
            // Close modal for new user
            function closeNewUserModal() {
                modalNuevoUsuario.classList.remove('active');
            }
            
            cerrarModal.addEventListener('click', closeNewUserModal);
            cancelarModal.addEventListener('click', closeNewUserModal);
            
            // Show/hide specialty field based on user type for new user
            tipoUsuarioSelect.addEventListener('change', function() {
                if (this.value === 'medico') {
                    especialidadGroup.style.display = 'block';
                    document.getElementById('especialidad').required = true;
                } else {
                    especialidadGroup.style.display = 'none';
                    document.getElementById('especialidad').required = false;
                }
            });
            
            // Modal functionality for edit user
            const modalEditarUsuario = document.getElementById('modalEditarUsuario');
            const cerrarModalEditar = document.getElementById('cerrarModalEditar');
            const cancelarModalEditar = document.getElementById('cancelarModalEditar');
            const editarTipoUsuarioSelect = document.getElementById('editar_tipo_usuario');
            const editarEspecialidadGroup = document.getElementById('editar_especialidadGroup');
            
            // Close modal for edit user
            function closeEditUserModal() {
                modalEditarUsuario.classList.remove('active');
            }
            
            cerrarModalEditar.addEventListener('click', closeEditUserModal);
            cancelarModalEditar.addEventListener('click', closeEditUserModal);
            
            // Show/hide specialty field based on user type for edit user
            editarTipoUsuarioSelect.addEventListener('change', function() {
                if (this.value === 'medico') {
                    editarEspecialidadGroup.style.display = 'block';
                    document.getElementById('editar_especialidad').required = true;
                } else {
                    editarEspecialidadGroup.style.display = 'none';
                    document.getElementById('editar_especialidad').required = false;
                }
            });
            
            // Edit button functionality
            const btnEditar = document.querySelectorAll('.btn-editar');
            btnEditar.forEach(btn => {
                btn.addEventListener('click', function() {
                    const usuarioId = this.getAttribute('data-id');
                    // Redirigir a la página con parámetro de edición
                    window.location.href = '?section=usuarios&editar=' + usuarioId;
                });
            });
            
            // Si hay un parámetro de edición en la URL, abrir el modal de edición
            <?php if (isset($_GET['editar']) && $usuario_editar): ?>
                // Llenar el formulario con los datos del usuario
                document.getElementById('usuario_id').value = '<?php echo $usuario_editar['id']; ?>';
                document.getElementById('editar_nombre').value = '<?php echo addslashes($usuario_editar['nombre']); ?>';
                document.getElementById('editar_email').value = '<?php echo addslashes($usuario_editar['email']); ?>';
                document.getElementById('editar_telefono').value = '<?php echo addslashes($usuario_editar['telefono']); ?>';
                document.getElementById('editar_tipo_usuario').value = '<?php echo $usuario_editar['tipo_usuario']; ?>';
                document.getElementById('editar_numero_documento').value = '<?php echo addslashes($usuario_editar['numero_documento']); ?>';
                document.getElementById('editar_estado').value = '<?php echo $usuario_editar['estado'] ?? 'activo'; ?>';
                
                // Preseleccionar la especialidad si es médico
                <?php if ($usuario_editar['tipo_usuario'] === 'medico' && isset($usuario_editar['especialidad_id'])): ?>
                    document.getElementById('editar_especialidad').value = '<?php echo $usuario_editar['especialidad_id']; ?>';
                <?php endif; ?>
                
                // Mostrar/ocultar campo de especialidad según el tipo de usuario
                if ('<?php echo $usuario_editar['tipo_usuario']; ?>' === 'medico') {
                    editarEspecialidadGroup.style.display = 'block';
                    document.getElementById('editar_especialidad').required = true;
                } else {
                    editarEspecialidadGroup.style.display = 'none';
                    document.getElementById('editar_especialidad').required = false;
                }
                
                // Abrir el modal de edición
                modalEditarUsuario.classList.add('active');
            <?php endif; ?>
            
            // Delete button functionality
            const btnEliminar = document.querySelectorAll('.btn-eliminar');
            const modalConfirmarEliminar = document.getElementById('modalConfirmarEliminar');
            const cerrarModalConfirmar = document.getElementById('cerrarModalConfirmar');
            const cancelarEliminar = document.getElementById('cancelarEliminar');
            const confirmarEliminar = document.getElementById('confirmarEliminar');
            const nombreUsuarioEliminar = document.getElementById('nombreUsuarioEliminar');
            
            let usuarioAEliminar = null;
            
            btnEliminar.forEach(btn => {
                btn.addEventListener('click', function() {
                    usuarioAEliminar = this.getAttribute('data-id');
                    const nombreUsuario = this.getAttribute('data-nombre');
                    nombreUsuarioEliminar.textContent = nombreUsuario;
                    modalConfirmarEliminar.classList.add('active');
                });
            });
            
            // Close confirmation modal
            function closeConfirmModal() {
                modalConfirmarEliminar.classList.remove('active');
                usuarioAEliminar = null;
            }
            
            cerrarModalConfirmar.addEventListener('click', closeConfirmModal);
            cancelarEliminar.addEventListener('click', closeConfirmModal);
            
            // Confirm deletion
            confirmarEliminar.addEventListener('click', function(e) {
                e.preventDefault();
                if (usuarioAEliminar) {
                    window.location.href = '?section=usuarios&eliminar=' + usuarioAEliminar;
                }
            });
            
            // Close modals when clicking outside
            const modals = document.querySelectorAll('.modal-overlay');
            modals.forEach(modal => {
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) {
                        if (modal.id === 'modalNuevoUsuario') closeNewUserModal();
                        if (modal.id === 'modalEditarUsuario') closeEditUserModal();
                        if (modal.id === 'modalConfirmarEliminar') closeConfirmModal();
                    }
                });
            });
        });
    </script>
</body>
</html>