<?php
include '../includes/config.php';
include '../includes/auth.php';

if (!isLoggedIn() || getUserType() != 'medico') {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Obtener el id del médico
$sql_medico = "SELECT m.id as medico_id, u.nombre 
               FROM medicos m 
               JOIN usuarios u ON m.usuario_id = u.id 
               WHERE m.usuario_id = ?";
$stmt_medico = $pdo->prepare($sql_medico);
$stmt_medico->execute([$user_id]);
$medico_data = $stmt_medico->fetch(PDO::FETCH_ASSOC);

if (!$medico_data) {
    $_SESSION['error'] = "No se encontró el perfil médico";
    header('Location: ../login.php');
    exit;
}

$medico_id = $medico_data['medico_id'];
$nombre_medico = $medico_data['nombre'];

// Obtener citas del médico
$sql = "SELECT c.*, u.nombre as paciente_nombre, e.nombre as especialidad_nombre 
        FROM citas c 
        JOIN usuarios u ON c.paciente_id = u.id 
        JOIN especialidades e ON c.especialidad_id = e.id 
        WHERE c.medico_id = ? 
        ORDER BY c.fecha_hora DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$medico_id]);
$citas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener horarios existentes del médico
$horarios = [];
if (isset($_GET['section']) && $_GET['section'] == 'horario') {
    $sql_horarios = "SELECT * FROM horarios_medicos WHERE medico_id = ?";
    $stmt_horarios = $pdo->prepare($sql_horarios);
    $stmt_horarios->execute([$medico_id]);
    $horarios_data = $stmt_horarios->fetchAll(PDO::FETCH_ASSOC);
    
    // Organizar horarios por día
    foreach($horarios_data as $horario) {
        $horarios[$horario['dia_semana']] = [
            'hora_inicio' => $horario['hora_inicio'],
            'hora_fin' => $horario['hora_fin']
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Médico - Clínica Quibdó</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary: #10b981;
            --secondary-dark: #059669;
            --danger: #ef4444;
            --warning: #f59e0b;
            --light: #f8fafc;
            --dark: #1e293b;
            --gray: #64748b;
            --gray-light: #e2e8f0;
            --border-radius: 8px;
            --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f1f5f9;
            color: var(--dark);
            line-height: 1.6;
        }

        .container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: linear-gradient(180deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 1.5rem 0;
            box-shadow: var(--shadow);
            z-index: 10;
        }

        .sidebar-header {
            padding: 0 1.5rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 1rem;
        }

        .sidebar-header h2 {
            font-size: 1.2rem;
            font-weight: 600;
        }

        .sidebar-header p {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .sidebar-nav {
            list-style: none;
        }

        .sidebar-nav li {
            margin-bottom: 0.5rem;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
        }

        .sidebar-nav a:hover, .sidebar-nav a.active {
            background-color: rgba(255, 255, 255, 0.1);
            border-left: 4px solid white;
        }

        .sidebar-nav i {
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 1.5rem;
            overflow-y: auto;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-light);
        }

        .header h1 {
            font-size: 1.8rem;
            color: var(--dark);
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .btn-logout {
            background-color: var(--danger);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: background-color 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-logout:hover {
            background-color: #dc2626;
        }

        /* Cards */
        .card {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--gray-light);
        }

        .card-header h2 {
            font-size: 1.4rem;
            color: var(--dark);
        }

        /* Table */
        .table-container {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th, .table td {
            padding: 0.75rem 1rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-light);
        }

        .table th {
            background-color: var(--light);
            font-weight: 600;
            color: var(--dark);
        }

        .table tr:hover {
            background-color: var(--light);
        }

        /* Status badges */
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .badge-pendiente {
            background-color: #fef3c7;
            color: #92400e;
        }

        .badge-confirmada {
            background-color: #d1fae5;
            color: #065f46;
        }

        .badge-completada {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .badge-cancelada {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .badge-no_asistio {
            background-color: #f3f4f6;
            color: #374151;
        }

        /* Buttons */
        .btn {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            font-weight: 500;
            text-decoration: none;
            text-align: center;
            cursor: pointer;
            border: none;
            transition: all 0.3s;
            font-size: 0.9rem;
        }

        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.8rem;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
        }

        .btn-success {
            background-color: var(--secondary);
            color: white;
        }

        .btn-success:hover {
            background-color: var(--secondary-dark);
        }

        .btn-danger {
            background-color: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background-color: #dc2626;
        }

        .btn-secondary {
            background-color: var(--gray-light);
            color: var(--dark);
        }

        .btn-secondary:hover {
            background-color: #cbd5e1;
        }

        /* Schedule Form */
        .schedule-form {
            display: grid;
            gap: 1.5rem;
        }

        .schedule-day {
            background-color: var(--light);
            padding: 1rem;
            border-radius: var(--border-radius);
            transition: all 0.3s;
        }

        .schedule-day.active {
            background-color: #e0f2fe;
            border-left: 4px solid var(--primary);
        }

        .day-header {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .day-checkbox {
            margin-right: 0.75rem;
            transform: scale(1.2);
        }

        .day-title {
            font-weight: 600;
            flex: 1;
        }

        .time-inputs {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .time-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .time-group label {
            font-size: 0.8rem;
            color: var(--gray);
        }

        .time-input {
            padding: 0.5rem;
            border: 1px solid var(--gray-light);
            border-radius: var(--border-radius);
            transition: all 0.3s;
        }

        .time-input:disabled {
            background-color: #f8fafc;
            color: #94a3b8;
            cursor: not-allowed;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 1rem;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            text-align: center;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--gray);
            font-size: 0.9rem;
        }

        /* Alerts */
        .alert {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .alert-success {
            background-color: #d1fae5;
            color: #065f46;
            border-left: 4px solid var(--secondary);
        }

        .alert-error {
            background-color: #fee2e2;
            color: #991b1b;
            border-left: 4px solid var(--danger);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--gray);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                height: auto;
            }
            
            .sidebar-nav {
                display: flex;
                overflow-x: auto;
            }
            
            .sidebar-nav li {
                margin-bottom: 0;
                flex-shrink: 0;
            }
            
            .sidebar-nav a {
                border-left: none;
                border-bottom: 4px solid transparent;
            }
            
            .sidebar-nav a:hover, .sidebar-nav a.active {
                border-left: none;
                border-bottom: 4px solid white;
            }
            
            .time-inputs {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Clínica Quibdó</h2>
                <p>Panel Médico</p>
            </div>
            <ul class="sidebar-nav">
                <li>
                    <a href="?section=citas" class="<?php echo (!isset($_GET['section']) || $_GET['section'] == 'citas') ? 'active' : ''; ?>">
                        <i class="fas fa-calendar-check"></i>
                        Mis Citas
                    </a>
                </li>
                <li>
                    <a href="?section=horario" class="<?php echo (isset($_GET['section']) && $_GET['section'] == 'horario') ? 'active' : ''; ?>">
                        <i class="fas fa-clock"></i>
                        Mi Horario
                    </a>
                </li>
                <li>
                    <a href="?section=pacientes">
                        <i class="fas fa-user-injured"></i>
                        Mis Pacientes
                    </a>
                </li>
                <li>
                    <a href="?section=reportes">
                        <i class="fas fa-chart-bar"></i>
                        Reportes
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Bienvenido, Dr. <?php echo htmlspecialchars($nombre_medico); ?></h1>
                <div class="user-menu">
                    <div class="user-avatar">
                        <?php 
                            $iniciales = '';
                            $partes = explode(' ', $nombre_medico);
                            foreach($partes as $parte) {
                                if (!empty(trim($parte))) {
                                    $iniciales .= strtoupper(substr(trim($parte), 0, 1));
                                }
                            }
                            echo substr($iniciales, 0, 2) ?: 'MD';
                        ?>
                    </div>
                    <a href="../logout.php" class="btn-logout">
                        <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                    </a>
                </div>
            </div>

            <!-- Alertas -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_SESSION['success']); ?>
                    <?php unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($_SESSION['error']); ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <!-- Sección de Citas -->
            <?php if (!isset($_GET['section']) || $_GET['section'] == 'citas'): ?>
                <!-- Estadísticas -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($citas); ?></div>
                        <div class="stat-label">Total Citas</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count(array_filter($citas, function($c) { return $c['estado'] == 'pendiente'; })); ?></div>
                        <div class="stat-label">Pendientes</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count(array_filter($citas, function($c) { return $c['estado'] == 'confirmada'; })); ?></div>
                        <div class="stat-label">Confirmadas</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count(array_filter($citas, function($c) { return $c['estado'] == 'completada'; })); ?></div>
                        <div class="stat-label">Completadas</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-calendar-check"></i> Mis Citas Programadas</h2>
                        <div>
                            <span class="badge badge-pendiente">Pendientes: <?php echo count(array_filter($citas, function($c) { return $c['estado'] == 'pendiente'; })); ?></span>
                            <span class="badge badge-confirmada">Confirmadas: <?php echo count(array_filter($citas, function($c) { return $c['estado'] == 'confirmada'; })); ?></span>
                        </div>
                    </div>
                    <div class="table-container">
                        <?php if (empty($citas)): ?>
                            <div class="empty-state">
                                <i class="fas fa-calendar-times"></i>
                                <h3>No tiene citas programadas</h3>
                                <p>Cuando los pacientes agenden citas, aparecerán aquí.</p>
                            </div>
                        <?php else: ?>
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Paciente</th>
                                        <th>Especialidad</th>
                                        <th>Fecha y Hora</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($citas as $cita): ?>
                                        <tr>
                                            <td>
                                                <div style="display: flex; align-items: center;">
                                                    <div style="width: 32px; height: 32px; border-radius: 50%; background-color: #e2e8f0; display: flex; align-items: center; justify-content: center; margin-right: 10px;">
                                                        <i class="fas fa-user"></i>
                                                    </div>
                                                    <?php echo htmlspecialchars($cita['paciente_nombre']); ?>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($cita['especialidad_nombre']); ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($cita['fecha_hora'])); ?></td>
                                            <td>
                                                <?php 
                                                    $badge_class = 'badge-pendiente';
                                                    switch($cita['estado']) {
                                                        case 'pendiente': $badge_class = 'badge-pendiente'; break;
                                                        case 'confirmada': $badge_class = 'badge-confirmada'; break;
                                                        case 'completada': $badge_class = 'badge-completada'; break;
                                                        case 'cancelada': $badge_class = 'badge-cancelada'; break;
                                                        case 'no_asistio': $badge_class = 'badge-no_asistio'; break;
                                                    }
                                                ?>
                                                <span class="badge <?php echo $badge_class; ?>"><?php echo ucfirst($cita['estado']); ?></span>
                                            </td>
                                            <td>
                                                <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                                    <?php if ($cita['estado'] == 'pendiente'): ?>
                                                        <a href="../procesos/confirmar_cita.php?id=<?php echo $cita['id']; ?>" class="btn btn-success btn-sm">
                                                            <i class="fas fa-check"></i> Confirmar
                                                        </a>
                                                    <?php elseif ($cita['estado'] == 'confirmada'): ?>
                                                        <a href="../procesos/completar_cita.php?id=<?php echo $cita['id']; ?>" class="btn btn-primary btn-sm">
                                                            <i class="fas fa-check-double"></i> Completar
                                                        </a>
                                                    <?php endif; ?>
                                                    <button class="btn btn-secondary btn-sm" onclick="verDetallesCita(<?php echo $cita['id']; ?>)">
                                                        <i class="fas fa-eye"></i> Ver
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            <?php elseif($_GET['section'] == 'horario'): ?>
                <!-- Sección de Horario -->
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-clock"></i> Mi Horario de Atención</h2>
                    </div>
                    <form action="../procesos/guardar_horario.php" method="POST" class="schedule-form">
                        <?php
                        $dias_semana = [
                            'Lunes' => 'Lunes',
                            'Martes' => 'Martes',
                            'Miércoles' => 'Miércoles',
                            'Jueves' => 'Jueves',
                            'Viernes' => 'Viernes',
                            'Sábado' => 'Sábado'
                        ];
                        
                        foreach($dias_semana as $key => $dia):
                            $has_horario = isset($horarios[$key]);
                            $hora_inicio = $has_horario ? substr($horarios[$key]['hora_inicio'], 0, 5) : '';
                            $hora_fin = $has_horario ? substr($horarios[$key]['hora_fin'], 0, 5) : '';
                        ?>
                            <div class="schedule-day <?php echo $has_horario ? 'active' : ''; ?>">
                                <div class="day-header">
                                    <input type="checkbox" 
                                           id="dia_<?php echo $key; ?>" 
                                           name="dias[]" 
                                           value="<?php echo $key; ?>" 
                                           class="day-checkbox" 
                                           <?php echo $has_horario ? 'checked' : ''; ?>>
                                    <label for="dia_<?php echo $key; ?>" class="day-title"><?php echo $dia; ?></label>
                                </div>
                                <div class="time-inputs">
                                    <div class="time-group">
                                        <label for="hora_inicio_<?php echo $key; ?>">Hora de inicio</label>
                                        <input type="time" 
                                               id="hora_inicio_<?php echo $key; ?>" 
                                               name="hora_inicio_<?php echo $key; ?>" 
                                               class="time-input" 
                                               value="<?php echo $hora_inicio; ?>"
                                               <?php echo !$has_horario ? 'disabled' : ''; ?>>
                                    </div>
                                    <div class="time-group">
                                        <label for="hora_fin_<?php echo $key; ?>">Hora de fin</label>
                                        <input type="time" 
                                               id="hora_fin_<?php echo $key; ?>" 
                                               name="hora_fin_<?php echo $key; ?>" 
                                               class="time-input" 
                                               value="<?php echo $hora_fin; ?>"
                                               <?php echo !$has_horario ? 'disabled' : ''; ?>>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="form-actions">
                            <button type="reset" class="btn btn-secondary">Cancelar</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Guardar Horario
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Funcionalidad para mostrar/ocultar campos de horario según el checkbox
        document.querySelectorAll('.day-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const dayContainer = this.closest('.schedule-day');
                const timeInputs = dayContainer.querySelectorAll('.time-input');
                
                if (this.checked) {
                    dayContainer.classList.add('active');
                    timeInputs.forEach(input => {
                        input.disabled = false;
                    });
                } else {
                    dayContainer.classList.remove('active');
                    timeInputs.forEach(input => {
                        input.disabled = true;
                        input.value = '';
                    });
                }
            });
        });

        // Función para ver detalles de la cita
        function verDetallesCita(citaId) {
            alert('Detalles de la cita #' + citaId + '\n\nEsta funcionalidad estará disponible próximamente.');
        }

        // Validación de horarios
        document.querySelector('form').addEventListener('submit', function(e) {
            const checkboxes = document.querySelectorAll('.day-checkbox:checked');
            let hasError = false;
            
            checkboxes.forEach(checkbox => {
                const day = checkbox.value;
                const horaInicio = document.getElementById('hora_inicio_' + day).value;
                const horaFin = document.getElementById('hora_fin_' + day).value;
                
                if (!horaInicio || !horaFin) {
                    alert('Por favor complete ambos horarios para el ' + day);
                    hasError = true;
                } else if (horaInicio >= horaFin) {
                    alert('La hora de inicio debe ser anterior a la hora de fin para el ' + day);
                    hasError = true;
                }
            });
            
            if (hasError) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>