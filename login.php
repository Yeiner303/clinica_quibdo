<?php
include 'includes/config.php';
include 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    $sql = "SELECT id, tipo_usuario, nombre, contraseña FROM usuarios WHERE email = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['contraseña'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['tipo_usuario'] = $user['tipo_usuario'];
        $_SESSION['nombre'] = $user['nombre'];
        
        // Si es médico, verificar que exista en tabla medicos
        if ($user['tipo_usuario'] == 'medico') {
            $sql_medico = "SELECT id, usuario_id FROM medicos WHERE usuario_id = ?";
            $stmt_medico = $pdo->prepare($sql_medico);
            $stmt_medico->execute([$user['id']]);
            $medico = $stmt_medico->fetch(PDO::FETCH_ASSOC);
            
            // Si no existe, crear registro automáticamente
            if (!$medico) {
                try {
                    // Obtener la especialidad_id del usuario si existe
                    $sql_especialidad = "SELECT especialidad_id FROM usuarios WHERE id = ?";
                    $stmt_especialidad = $pdo->prepare($sql_especialidad);
                    $stmt_especialidad->execute([$user['id']]);
                    $usuario_especialidad = $stmt_especialidad->fetch(PDO::FETCH_ASSOC);
                    
                    $especialidad_id = ($usuario_especialidad && $usuario_especialidad['especialidad_id'] > 0) ? 
                                      $usuario_especialidad['especialidad_id'] : 1; // Default a Medicina General
                    
                    // Generar licencia médica automática
                    $licencia_medica = 'LM-AUTO-' . str_pad($user['id'], 6, '0', STR_PAD_LEFT);
                    
                    $sql_insert_medico = "INSERT INTO medicos (usuario_id, especialidad_id, licencia_medica) VALUES (?, ?, ?)";
                    $stmt_insert = $pdo->prepare($sql_insert_medico);
                    $stmt_insert->execute([$user['id'], $especialidad_id, $licencia_medica]);
                    
                    // Obtener el ID del médico recién creado
                    $medico_id = $pdo->lastInsertId();
                    $_SESSION['medico_id'] = $medico_id;
                    $_SESSION['success'] = "Perfil médico creado automáticamente con licencia: " . $licencia_medica;
                    
                } catch (PDOException $e) {
                    error_log("Error creando perfil médico para usuario ID " . $user['id'] . ": " . $e->getMessage());
                    $_SESSION['error'] = "Error al crear perfil médico. Contacte al administrador.";
                }
            } else {
                // Si ya existe, guardar el ID del médico en la sesión
                $_SESSION['medico_id'] = $medico['id'];
            }
        }
        
        // Redirección según tipo de usuario
        if (function_exists('redirectByUserType')) {
            redirectByUserType();
        } else {
            // Redirección por defecto si la función no existe
            if ($user['tipo_usuario'] == 'administrador') {
                header('Location: admin/dashboard.php');
            } elseif ($user['tipo_usuario'] == 'medico') {
                header('Location: medico/dashboard.php');
            } else {
                header('Location: paciente/dashboard.php');
            }
            exit();
        }
    } else {
        $error = "Credenciales incorrectas. Por favor, verifique su email y contraseña.";
    }
}

// Mostrar mensaje de éxito si viene del registro
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

// Mostrar mensaje de error si existe
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Clínica Quibdó</title>
    <link rel="stylesheet" href="css/estilo.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a73e8;
            --primary-dark: #0d47a1;
            --primary-light: #e8f0fe;
            --secondary-color: #34a853;
            --accent-color: #fbbc04;
            --error-color: #d93025;
            --success-color: #0f9d58;
            --text-dark: #202124;
            --text-medium: #5f6368;
            --text-light: #ffffff;
            --background-light: #f8f9fa;
            --background-white: #ffffff;
            --border-light: #dadce0;
            --shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 30px rgba(0, 0, 0, 0.15);
            --border-radius: 8px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Open Sans', sans-serif;
            line-height: 1.6;
            color: var(--text-medium);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: cover;
        }

        .login-container {
            display: flex;
            width: 100%;
            max-width: 1000px;
            min-height: 600px;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            position: relative;
            z-index: 1;
        }

        .login-left {
            flex: 1;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: var(--text-light);
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .login-left::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: cover;
        }

        .logo {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
            position: relative;
            z-index: 1;
        }

        .logo-icon {
            background-color: rgba(255, 255, 255, 0.2);
            color: var(--text-light);
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin-right: 15px;
        }

        .logo-text h1 {
            font-size: 24px;
            color: var(--text-light);
            margin-bottom: 5px;
        }

        .logo-text p {
            font-size: 14px;
            opacity: 0.9;
        }

        .welcome-content {
            position: relative;
            z-index: 1;
        }

        .welcome-content h2 {
            font-size: 32px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .welcome-content p {
            margin-bottom: 25px;
            opacity: 0.9;
            line-height: 1.7;
        }

        .features-list {
            list-style: none;
            margin-top: 30px;
        }

        .features-list li {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .features-list i {
            margin-right: 12px;
            color: var(--accent-color);
            font-size: 18px;
        }

        .login-right {
            flex: 1;
            background-color: var(--background-white);
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-header {
            margin-bottom: 30px;
            text-align: center;
        }

        .login-header h2 {
            font-size: 28px;
            color: var(--text-dark);
            margin-bottom: 10px;
            font-weight: 600;
        }

        .login-header p {
            color: var(--text-medium);
        }

        .login-form {
            width: 100%;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-dark);
        }

        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid var(--border-light);
            border-radius: var(--border-radius);
            font-size: 16px;
            transition: var(--transition);
            background-color: var(--background-light);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px var(--primary-light);
            background-color: var(--background-white);
        }

        .form-control.error {
            border-color: var(--error-color);
            box-shadow: 0 0 0 2px rgba(217, 48, 37, 0.2);
        }

        .form-control-icon {
            position: relative;
        }

        .form-control-icon i {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-medium);
            font-size: 18px;
        }

        .password-toggle {
            cursor: pointer;
            transition: var(--transition);
        }

        .password-toggle:hover {
            color: var(--primary-color);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 14px 24px;
            border-radius: var(--border-radius);
            font-weight: 500;
            text-decoration: none;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            font-size: 16px;
            gap: 8px;
            width: 100%;
            margin-top: 10px;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: var(--text-light);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-outline {
            background-color: transparent;
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
        }

        .btn-outline:hover {
            background-color: var(--primary-light);
            transform: translateY(-2px);
        }

        .alert {
            padding: 12px 16px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-error {
            background-color: #ffebee;
            color: var(--error-color);
            border-left: 4px solid var(--error-color);
        }

        .alert-success {
            background-color: #e8f5e9;
            color: var(--success-color);
            border-left: 4px solid var(--success-color);
        }

        .error-message {
            color: var(--error-color);
            font-size: 14px;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
            display: none;
        }

        .error-message i {
            font-size: 16px;
        }

        .login-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 20px 0;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .remember-me input {
            width: 16px;
            height: 16px;
        }

        .forgot-password {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 14px;
        }

        .forgot-password:hover {
            text-decoration: underline;
        }

        .register-link {
            text-align: center;
            margin-top: 25px;
            color: var(--text-medium);
        }

        .register-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        .user-types {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .user-type-btn {
            flex: 1;
            padding: 10px;
            border: 1px solid var(--border-light);
            border-radius: var(--border-radius);
            background: var(--background-light);
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
            font-size: 14px;
        }

        .user-type-btn:hover {
            border-color: var(--primary-color);
            background: var(--primary-light);
        }

        .user-type-btn.active {
            border-color: var(--primary-color);
            background: var(--primary-color);
            color: white;
        }

        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
                max-width: 500px;
            }
            
            .login-left {
                padding: 30px;
            }
            
            .login-right {
                padding: 30px;
            }
            
            .login-options {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 10px;
            }
            
            .login-left, .login-right {
                padding: 25px;
            }
            
            .welcome-content h2 {
                font-size: 26px;
            }
            
            .login-header h2 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Panel izquierdo con información -->
        <div class="login-left">
            <div class="logo">
                <div class="logo-icon">
                    <i class="fas fa-stethoscope"></i>
                </div>
                <div class="logo-text">
                    <h1>Clínica de Quibdó</h1>
                    <p>Centro Médico Especializado</p>
                </div>
            </div>
            
            <div class="welcome-content">
                <h2>Bienvenido de nuevo</h2>
                <p>Acceda a su cuenta para gestionar sus citas médicas y consultar su historial de salud.</p>
                
                <ul class="features-list">
                    <li><i class="fas fa-check-circle"></i> Gestione sus citas médicas</li>
                    <li><i class="fas fa-check-circle"></i> Consulte su historial clínico</li>
                    <li><i class="fas fa-check-circle"></i> Acceda a resultados de exámenes</li>
                    <li><i class="fas fa-check-circle"></i> Comunique con su médico</li>
                </ul>
            </div>
        </div>
        
        <!-- Panel derecho con formulario -->
        <div class="login-right">
            <div class="login-header">
                <h2>Iniciar Sesión</h2>
                <p>Ingrese a su cuenta para continuar</p>
            </div>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="login-form" id="loginForm">
                <div class="form-group">
                    <label for="email">Correo Electrónico</label>
                    <div class="form-control-icon">
                        <input type="email" id="email" name="email" class="form-control" required 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                               placeholder="ejemplo@correo.com">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="error-message" id="emailError">
                        <i class="fas fa-exclamation-circle"></i>
                        <span>Por favor ingrese un correo electrónico válido</span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <div class="form-control-icon">
                        <input type="password" id="password" name="password" class="form-control" required 
                               placeholder="Ingrese su contraseña">
                        <i class="fas fa-lock password-toggle" id="togglePassword"></i>
                    </div>
                    <div class="error-message" id="passwordError">
                        <i class="fas fa-exclamation-circle"></i>
                        <span>La contraseña es obligatoria</span>
                    </div>
                </div>
                
                <div class="login-options">
                    <div class="remember-me">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">Recordar sesión</label>
                    </div>
                    <a href="#" class="forgot-password">¿Olvidó su contraseña?</a>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i>
                    Iniciar Sesión
                </button>
                
                <!-- Demo de credenciales para testing -->
                <div class="user-types" style="margin-top: 20px;">
                    <div class="user-type-btn" data-email="admin@clinicaquibdo.com" data-password="password">
                        Administrador
                    </div>
                    <div class="user-type-btn" data-email="yeiner1@gmail.com" data-password="password">
                        Médico
                    </div>
                    <div class="user-type-btn" data-email="ana.garcia@email.com" data-password="password">
                        Paciente
                    </div>
                </div>
            </form>
            
            <div class="register-link">
                <p>¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a></p>
            </div>
        </div>
    </div>

    <script>
        // Mostrar/ocultar contraseña
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Cambiar icono
            this.classList.toggle('fa-lock');
            this.classList.toggle('fa-lock-open');
        });

        // Validación en tiempo real
        const form = document.getElementById('loginForm');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const emailError = document.getElementById('emailError');
        const passwordError = document.getElementById('passwordError');

        function validateEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        emailInput.addEventListener('blur', function() {
            if (!validateEmail(this.value)) {
                this.classList.add('error');
                emailError.style.display = 'flex';
            } else {
                this.classList.remove('error');
                emailError.style.display = 'none';
            }
        });

        passwordInput.addEventListener('blur', function() {
            if (this.value.length === 0) {
                this.classList.add('error');
                passwordError.style.display = 'flex';
            } else {
                this.classList.remove('error');
                passwordError.style.display = 'none';
            }
        });

        // Limpiar errores al empezar a escribir
        emailInput.addEventListener('input', function() {
            if (this.classList.contains('error')) {
                this.classList.remove('error');
                emailError.style.display = 'none';
            }
        });

        passwordInput.addEventListener('input', function() {
            if (this.classList.contains('error')) {
                this.classList.remove('error');
                passwordError.style.display = 'none';
            }
        });

        // Validación antes del envío
        form.addEventListener('submit', function(e) {
            let isValid = true;

            if (!validateEmail(emailInput.value)) {
                emailInput.classList.add('error');
                emailError.style.display = 'flex';
                isValid = false;
            }

            if (passwordInput.value.length === 0) {
                passwordInput.classList.add('error');
                passwordError.style.display = 'flex';
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });

        // Demo de credenciales (para testing)
        document.querySelectorAll('.user-type-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const email = this.getAttribute('data-email');
                const password = this.getAttribute('data-password');
                
                emailInput.value = email;
                passwordInput.value = password;
                
                // Remover active de todos los botones
                document.querySelectorAll('.user-type-btn').forEach(b => {
                    b.classList.remove('active');
                });
                
                // Agregar active al botón clickeado
                this.classList.add('active');
                
                // Validar automáticamente
                if (validateEmail(email)) {
                    emailInput.classList.remove('error');
                    emailError.style.display = 'none';
                }
                
                if (password.length > 0) {
                    passwordInput.classList.remove('error');
                    passwordError.style.display = 'none';
                }
            });
        });

        // Efectos de enfoque en los campos
        const inputs = document.querySelectorAll('.form-control');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            input.addEventListener('blur', function() {
                if (this.value === '') {
                    this.parentElement.classList.remove('focused');
                }
            });
        });
    </script>
</body>
</html>