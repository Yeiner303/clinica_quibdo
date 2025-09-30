<?php
include '../includes/config.php';
include '../includes/auth.php';

if (!isLoggedIn() || getUserType() != 'paciente') {
    header('Location: ../login.php');
    exit;
}

$paciente_id = $_SESSION['user_id'];

// Obtener información del paciente
$sql_paciente = "SELECT nombre FROM usuarios WHERE id = ?";
$stmt_paciente = $pdo->prepare($sql_paciente);
$stmt_paciente->execute([$paciente_id]);
$paciente = $stmt_paciente->fetch(PDO::FETCH_ASSOC);

// Obtener citas del paciente - CORREGIDO para mostrar nombre real del médico
$sql = "SELECT c.*, 
               u_medico.nombre as medico_nombre, 
               u_medico.id as medico_user_id,
               e.nombre as especialidad_nombre 
        FROM citas c 
        JOIN medicos m ON c.medico_id = m.id 
        JOIN usuarios u_medico ON m.usuario_id = u_medico.id 
        JOIN especialidades e ON c.especialidad_id = e.id 
        WHERE c.paciente_id = ? 
        ORDER BY c.fecha_hora DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$paciente_id]);
$citas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener especialidades para nueva cita
$sql_especialidades = "SELECT * FROM especialidades";
$especialidades = $pdo->query($sql_especialidades)->fetchAll(PDO::FETCH_ASSOC);

// Determinar la sección activa
$section = isset($_GET['section']) ? $_GET['section'] : 'reservar';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Paciente - Clínica Quibdó</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c5aa0;
            --primary-light: #4a76c4;
            --primary-dark: #1a3d7a;
            --secondary: #00a896;
            --accent: #ff6b6b;
            --light: #f8f9fa;
            --dark: #343a40;
            --gray: #6c757d;
            --gray-light: #e9ecef;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --border-radius: 12px;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }

        body {
            background-color: #f5f7fb;
            color: var(--dark);
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header Styles */
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 1.5rem 0;
            border-radius: 0 0 var(--border-radius) var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .user-welcome h1 {
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-welcome p {
            opacity: 0.9;
            font-size: 0.95rem;
        }

        .dashboard-nav {
            display: flex;
            gap: 1rem;
        }

        .nav-link {
            color: white;
            text-decoration: none;
            padding: 0.6rem 1.2rem;
            border-radius: 30px;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }

        .nav-link:hover, .nav-link.active {
            background-color: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }

        /* Dashboard Content */
        .dashboard-content {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .section-title {
            color: var(--primary);
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--gray-light);
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
        }

        /* Form Styles */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark);
        }

        .form-control {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: var(--transition);
            background-color: white;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(44, 90, 160, 0.2);
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        /* Button Styles */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0.85rem 1.8rem;
            border: none;
            border-radius: 30px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(to right, var(--primary), var(--primary-light));
            color: white;
            box-shadow: 0 4px 10px rgba(44, 90, 160, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(44, 90, 160, 0.4);
        }

        .btn-danger {
            background: linear-gradient(to right, var(--danger), #e74c3c);
            color: white;
            box-shadow: 0 4px 10px rgba(220, 53, 69, 0.3);
        }

        .btn-danger:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(220, 53, 69, 0.4);
        }

        .btn-disabled {
            background-color: var(--gray);
            color: white;
            cursor: not-allowed;
            opacity: 0.7;
        }

        /* Citas List */
        .citas-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.5rem;
        }

        .cita-card {
            border: 1px solid #e0e0e0;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            transition: var(--transition);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            background: white;
        }

        .cita-card:hover {
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
            transform: translateY(-5px);
        }

        .cita-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .cita-title {
            color: var(--primary);
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
        }

        .cita-detail {
            margin-bottom: 0.75rem;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .cita-detail i {
            color: var(--primary);
            margin-top: 3px;
            width: 20px;
        }

        /* Estado Badges */
        .estado-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 0.35rem 0.9rem;
            border-radius: 30px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .estado-pendiente {
            background-color: #fff3cd;
            color: #856404;
        }

        .estado-confirmada {
            background-color: #d1ecf1;
            color: #0c5460;
        }

        .estado-completada {
            background-color: #d4edda;
            color: #155724;
        }

        .estado-cancelada {
            background-color: #f8d7da;
            color: #721c24;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--gray);
            grid-column: 1 / -1;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .empty-state h3 {
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        /* Médicos Grid */
        .medicos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
        }

        .medico-card {
            border: 1px solid #e0e0e0;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            transition: var(--transition);
            cursor: pointer;
            text-align: center;
            background: white;
        }

        .medico-card:hover {
            border-color: var(--primary);
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }

        .medico-card.selected {
            border-color: var(--primary);
            background-color: rgba(44, 90, 160, 0.05);
            box-shadow: 0 4px 10px rgba(44, 90, 160, 0.2);
        }

        .medico-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            color: white;
            font-size: 2rem;
        }

        .medico-name {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }

        .medico-especialidad {
            color: var(--primary);
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .medico-experiencia {
            color: var(--gray);
            font-size: 0.9rem;
        }

        /* Notification Styles */
        .notification-info {
            background-color: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid var(--primary);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            
            .dashboard-nav {
                width: 100%;
                justify-content: space-between;
            }
            
            .nav-link {
                flex: 1;
                justify-content: center;
            }
            
            .citas-grid, .medicos-grid {
                grid-template-columns: 1fr;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Notifications */
        .notification {
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .notification-success {
            background-color: #d4edda;
            color: #155724;
            border-left: 4px solid var(--success);
        }

        .notification-error {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 4px solid var(--danger);
        }

        /* Modal de Logout */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
        }

        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .modal {
            background: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            transform: translateY(-20px);
            transition: var(--transition);
        }

        .modal-overlay.active .modal {
            transform: translateY(0);
        }

        .modal-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 1rem;
        }

        .modal-header i {
            color: var(--danger);
            font-size: 1.5rem;
        }

        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1.5rem;
        }

        .btn-cancel {
            background-color: var(--gray-light);
            color: var(--dark);
        }

        .btn-cancel:hover {
            background-color: #d1d5db;
        }

        /* Secciones ocultas */
        .section {
            display: none;
        }

        .section.active {
            display: block;
        }
    </style>
</head>
<body>
    <div class="container">
        <header class="dashboard-header">
            <div class="header-content">
                <div class="user-welcome">
                    <h1><i class="fas fa-user-injured"></i> Bienvenido, <?php echo htmlspecialchars($paciente['nombre']); ?></h1>
                    <p>Gestiona tus citas médicas de forma fácil y rápida</p>
                </div>
                <nav class="dashboard-nav">
                    <a href="#" class="nav-link active" data-section="reservar">
                        <i class="fas fa-calendar-plus"></i> Reservar Cita
                    </a>
                    <a href="#" class="nav-link" data-section="mis-citas">
                        <i class="fas fa-calendar-alt"></i> Mis Citas
                    </a>
                    <a href="#" class="nav-link" id="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                    </a>
                </nav>
            </div>
        </header>

        <main class="dashboard-content">
            <!-- Mostrar mensajes de éxito/error -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="notification notification-success">
                    <i class="fas fa-check-circle"></i>
                    <div><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="notification notification-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <div><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                </div>
            <?php endif; ?>

            <!-- Sección de Reservar Cita -->
            <section id="reservar" class="section active">
                <h2 class="section-title"><i class="fas fa-calendar-plus"></i> Reservar Nueva Cita</h2>
                
                <div class="notification notification-info">
                    <i class="fas fa-info-circle"></i>
                    <div>Selecciona una especialidad, médico y fecha para ver los horarios disponibles</div>
                </div>
                
                <form action="../procesos/reservar_cita.php" method="POST" class="form-grid">
                    <!-- Campos ocultos -->
                    <input type="hidden" id="medico_id" name="medico_id" value="" required>
                    
                    <div class="form-group">
                        <label for="especialidad" class="form-label">Especialidad Médica</label>
                        <select id="especialidad" name="especialidad_id" class="form-control" required>
                            <option value="">Seleccione una especialidad</option>
                            <?php foreach ($especialidades as $especialidad): ?>
                                <option value="<?php echo $especialidad['id']; ?>">
                                    <?php echo htmlspecialchars($especialidad['nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label class="form-label">Seleccionar Médico</label>
                        <div class="medicos-grid" id="medicos-container">
                            <div class="empty-state">
                                <i class="fas fa-user-md"></i>
                                <h3>Selecciona una especialidad</h3>
                                <p>Elige una especialidad para ver los médicos disponibles</p>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="fecha" class="form-label">Fecha</label>
                        <input type="date" id="fecha" name="fecha" class="form-control" min="<?php echo date('Y-m-d'); ?>" required disabled>
                    </div>
                    
                    <div class="form-group">
                        <label for="hora" class="form-label">Hora Disponible</label>
                        <select id="hora" name="hora" class="form-control" required disabled>
                            <option value="">Primero selecciona médico y fecha</option>
                        </select>
                        <input type="hidden" id="fecha_hora" name="fecha_hora" value="">
                    </div>
                    
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label for="motivo_consulta" class="form-label">Motivo de Consulta</label>
                        <textarea id="motivo_consulta" name="motivo_consulta" class="form-control" rows="4" placeholder="Describa brevemente el motivo de su consulta" required></textarea>
                    </div>
                    
                    <div class="form-group" style="grid-column: 1 / -1; text-align: center;">
                        <button type="submit" class="btn btn-primary" id="submit-btn" disabled>
                            <i class="fas fa-calendar-check"></i> Reservar Cita
                        </button>
                    </div>
                </form>
            </section>

            <!-- Sección de Mis Citas - CORREGIDO para mostrar nombre real del médico -->
            <section id="mis-citas" class="section">
                <h2 class="section-title"><i class="fas fa-calendar-alt"></i> Mis Citas</h2>
                
                <div class="citas-grid" id="citas-container">
                    <?php if (empty($citas)): ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <h3>No tienes citas programadas</h3>
                            <p>Reserva tu primera cita médica</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($citas as $cita): ?>
                            <div class="cita-card">
                                <div class="cita-header">
                                    <h3 class="cita-title"><?php echo htmlspecialchars($cita['especialidad_nombre']); ?></h3>
                                    <span class="estado-badge estado-<?php echo $cita['estado']; ?>">
                                        <i class="fas 
                                            <?php 
                                            switch($cita['estado']) {
                                                case 'pendiente': echo 'fa-clock'; break;
                                                case 'confirmada': echo 'fa-check-circle'; break;
                                                case 'completada': echo 'fa-check-double'; break;
                                                case 'cancelada': echo 'fa-times-circle'; break;
                                                default: echo 'fa-clock';
                                            }
                                            ?>
                                        "></i>
                                        <?php echo ucfirst($cita['estado']); ?>
                                    </span>
                                </div>
                                
                                <div class="cita-detail">
                                    <i class="fas fa-user-md"></i>
                                    <div>
                                        <strong>Médico:</strong> <?php echo htmlspecialchars($cita['medico_nombre']); ?>
                                    </div>
                                </div>
                                
                                <div class="cita-detail">
                                    <i class="fas fa-calendar-day"></i>
                                    <div>
                                        <strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($cita['fecha_hora'])); ?>
                                    </div>
                                </div>
                                
                                <div class="cita-detail">
                                    <i class="fas fa-clock"></i>
                                    <div>
                                        <strong>Hora:</strong> <?php echo date('H:i A', strtotime($cita['fecha_hora'])); ?>
                                    </div>
                                </div>

                                <?php if ($cita['motivo_consulta']): ?>
                                <div class="cita-detail">
                                    <i class="fas fa-stethoscope"></i>
                                    <div>
                                        <strong>Motivo:</strong> <?php echo htmlspecialchars($cita['motivo_consulta']); ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (in_array($cita['estado'], ['pendiente', 'confirmada'])): ?>
                                    <div style="margin-top: 1rem;">
                                        <?php 
                                        $fecha_cita = new DateTime($cita['fecha_hora']);
                                        $ahora = new DateTime();
                                        $diferencia = $ahora->diff($fecha_cita);
                                        $horas_restantes = $diferencia->h + ($diferencia->days * 24);
                                        ?>
                                        
                                        <?php if ($horas_restantes > 24): ?>
                                            <a href="../procesos/cancelar_cita.php?id=<?php echo $cita['id']; ?>" class="btn btn-danger" onclick="return confirm('¿Está seguro de que desea cancelar esta cita?')">
                                                <i class="fas fa-times-circle"></i> Cancelar Cita
                                            </a>
                                        <?php else: ?>
                                            <button disabled class="btn btn-disabled">
                                                <i class="fas fa-ban"></i> No se puede cancelar (menos de 24h)
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>

    <!-- Modal de Confirmación de Logout -->
    <div class="modal-overlay" id="logout-modal">
        <div class="modal">
            <div class="modal-header">
                <i class="fas fa-exclamation-triangle"></i>
                <h2>Confirmar Cierre de Sesión</h2>
            </div>
            <p>¿Está seguro de que desea cerrar su sesión? Será redirigido a la página de inicio de sesión.</p>
            <div class="modal-actions">
                <button class="btn btn-cancel" id="cancel-logout">Cancelar</button>
                <a href="../procesos/logout.php" class="btn btn-danger" id="confirm-logout">Cerrar Sesión</a>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.querySelectorAll('.nav-link[data-section]');
            const sections = document.querySelectorAll('.section');
            const submitBtn = document.getElementById('submit-btn');
            const medicoIdInput = document.getElementById('medico_id');
            const fechaInput = document.getElementById('fecha');
            const horaSelect = document.getElementById('hora');
            const fechaHoraInput = document.getElementById('fecha_hora');
            let medicoSeleccionado = null;
            let fechaSeleccionada = null;

            // Función para cambiar de sección
            function showSection(sectionId) {
                sections.forEach(section => section.classList.remove('active'));
                document.getElementById(sectionId).classList.add('active');
                
                navLinks.forEach(link => {
                    if (link.getAttribute('data-section') === sectionId) {
                        link.classList.add('active');
                    } else {
                        link.classList.remove('active');
                    }
                });
                
                sessionStorage.setItem('activeSection', sectionId);
            }

            // Configurar eventos de navegación
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    showSection(this.getAttribute('data-section'));
                });
            });

            // Cargar sección activa desde sessionStorage
            const savedSection = sessionStorage.getItem('activeSection');
            if (savedSection) showSection(savedSection);

            // Cargar médicos por especialidad
            document.getElementById('especialidad').addEventListener('change', function() {
                const especialidadId = this.value;
                const medicosContainer = document.getElementById('medicos-container');
                
                resetFormulario();
                
                if (especialidadId) {
                    medicosContainer.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:2rem;"><div class="loading"></div> Cargando médicos disponibles...</div>';
                    
                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', '../procesos/obtener_medicos.php', true);
                    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                    
                    xhr.onreadystatechange = function() {
                        if (xhr.readyState === 4 && xhr.status === 200) {
                            medicosContainer.innerHTML = xhr.responseText;
                            
                            const newMedicoCards = document.querySelectorAll('.medico-card');
                            newMedicoCards.forEach(card => {
                                card.addEventListener('click', function() {
                                    newMedicoCards.forEach(c => c.classList.remove('selected'));
                                    this.classList.add('selected');
                                    medicoSeleccionado = this.getAttribute('data-id');
                                    medicoIdInput.value = medicoSeleccionado;
                                    console.log('Médico seleccionado:', medicoSeleccionado);
                                    
                                    // Habilitar fecha si hay médico seleccionado
                                    fechaInput.disabled = !medicoSeleccionado;
                                    actualizarEstadoBoton();
                                });
                            });
                        }
                    };
                    
                    xhr.send('especialidad_id=' + encodeURIComponent(especialidadId));
                } else {
                    medicosContainer.innerHTML = '<div class="empty-state"><i class="fas fa-user-md"></i><h3>Selecciona una especialidad</h3><p>Elige una especialidad para ver los médicos disponibles</p></div>';
                }
            });

            // Cargar horarios disponibles cuando se selecciona fecha
            fechaInput.addEventListener('change', function() {
                fechaSeleccionada = this.value;
                
                if (medicoSeleccionado && fechaSeleccionada) {
                    cargarHorariosDisponibles(medicoSeleccionado, fechaSeleccionada);
                } else {
                    resetHorarios();
                }
            });

            // Actualizar fecha_hora cuando se selecciona hora
            horaSelect.addEventListener('change', function() {
                if (this.value && fechaSeleccionada) {
                    fechaHoraInput.value = fechaSeleccionada + ' ' + this.value;
                    actualizarEstadoBoton();
                }
            });

            function cargarHorariosDisponibles(medicoId, fecha) {
                horaSelect.innerHTML = '<option value="">Cargando horarios disponibles...</option>';
                horaSelect.disabled = true;

                const xhr = new XMLHttpRequest();
                xhr.open('POST', '../procesos/obtener_horarios_disponibles.php', true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                
                xhr.onreadystatechange = function() {
                    if (xhr.readyState === 4) {
                        if (xhr.status === 200) {
                            horaSelect.innerHTML = xhr.responseText;
                            horaSelect.disabled = false;
                        } else {
                            horaSelect.innerHTML = '<option value="">Error al cargar horarios</option>';
                        }
                    }
                };
                
                xhr.send('medico_id=' + encodeURIComponent(medicoId) + '&fecha=' + encodeURIComponent(fecha));
            }

            function resetFormulario() {
                medicoSeleccionado = null;
                fechaSeleccionada = null;
                medicoIdInput.value = '';
                fechaInput.value = '';
                fechaInput.disabled = true;
                resetHorarios();
                actualizarEstadoBoton();
                
                const medicosCards = document.querySelectorAll('.medico-card');
                medicosCards.forEach(card => card.classList.remove('selected'));
            }

            function resetHorarios() {
                horaSelect.innerHTML = '<option value="">Primero selecciona médico y fecha</option>';
                horaSelect.disabled = true;
                fechaHoraInput.value = '';
            }

            function actualizarEstadoBoton() {
                submitBtn.disabled = !(medicoIdInput.value && fechaHoraInput.value);
            }

            // Validar formulario antes de enviar
            document.querySelector('form').addEventListener('submit', function(e) {
                if (!medicoIdInput.value || !fechaHoraInput.value) {
                    e.preventDefault();
                    alert('Por favor, completa todos los campos requeridos.');
                    return false;
                }

                // Mostrar loading
                submitBtn.innerHTML = '<div class="loading"></div> Procesando...';
                submitBtn.disabled = true;
            });

            // Funcionalidad de Logout
            const logoutBtn = document.getElementById('logout-btn');
            const logoutModal = document.getElementById('logout-modal');
            const cancelLogout = document.getElementById('cancel-logout');
            
            logoutBtn.addEventListener('click', function(e) {
                e.preventDefault();
                logoutModal.classList.add('active');
            });
            
            cancelLogout.addEventListener('click', function() {
                logoutModal.classList.remove('active');
            });
            
            logoutModal.addEventListener('click', function(e) {
                if (e.target === logoutModal) {
                    logoutModal.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>