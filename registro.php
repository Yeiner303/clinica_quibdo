<?php
include 'includes/config.php';
include 'includes/auth.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tipo_usuario = 'paciente';
    $numero_documento = trim($_POST['numero_documento']);
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $telefono = trim($_POST['telefono']);
    
    // Validaciones
    if (empty($numero_documento)) {
        $errors[] = "El número de documento es obligatorio";
    }
    
    if (empty($nombre)) {
        $errors[] = "El nombre completo es obligatorio";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "El correo electrónico no es válido";
    }
    
    if (strlen($password) < 8) {
        $errors[] = "La contraseña debe tener al menos 8 caracteres";
    }
    
    // Verificar si el documento ya existe
    if (empty($errors)) {
        try {
            $sql = "SELECT id FROM usuarios WHERE numero_documento = ? OR email = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$numero_documento, $email]);
            $existing_user = $stmt->fetch();
            
            if ($existing_user) {
                $errors[] = "El número de documento o correo electrónico ya está registrado";
            }
        } catch(PDOException $e) {
            $errors[] = "Error al verificar datos: " . $e->getMessage();
        }
    }
    
    // Si no hay errores, proceder con el registro
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $sql = "INSERT INTO usuarios (tipo_usuario, numero_documento, nombre, email, contraseña, telefono) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$tipo_usuario, $numero_documento, $nombre, $email, $hashed_password, $telefono]);
            
            $_SESSION['success'] = "Registro exitoso. Ahora puede iniciar sesión.";
            header('Location: login.php');
            exit;
        } catch(PDOException $e) {
            // Manejo específico de errores de duplicado
            if ($e->getCode() == 23000) {
                $errors[] = "El número de documento o correo electrónico ya está registrado en el sistema";
            } else {
                $errors[] = "Error al registrar: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Clínica Quibdó</title>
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
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .register-container {
            display: flex;
            width: 100%;
            max-width: 1000px;
            min-height: 650px;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
        }

        .register-left {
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

        .register-left::before {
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

        .register-right {
            flex: 1;
            background-color: var(--background-white);
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .register-header {
            margin-bottom: 30px;
        }

        .register-header h2 {
            font-size: 28px;
            color: var(--text-dark);
            margin-bottom: 10px;
            font-weight: 600;
        }

        .register-header p {
            color: var(--text-medium);
        }

        .register-form {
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

        .form-control.success {
            border-color: var(--success-color);
            box-shadow: 0 0 0 2px rgba(15, 157, 88, 0.2);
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

        .password-strength {
            margin-top: 5px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .strength-bar {
            height: 4px;
            flex: 1;
            background-color: #e0e0e0;
            border-radius: 2px;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            width: 0%;
            transition: var(--transition);
        }

        .strength-weak .strength-fill {
            width: 33%;
            background-color: var(--error-color);
        }

        .strength-medium .strength-fill {
            width: 66%;
            background-color: var(--accent-color);
        }

        .strength-strong .strength-fill {
            width: 100%;
            background-color: var(--success-color);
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

        .btn:disabled {
            background-color: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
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
        }

        .error-message i {
            font-size: 16px;
        }

        .login-link {
            text-align: center;
            margin-top: 25px;
            color: var(--text-medium);
        }

        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .form-row {
            display: flex;
            gap: 15px;
        }

        .form-row .form-group {
            flex: 1;
        }

        @media (max-width: 768px) {
            .register-container {
                flex-direction: column;
                max-width: 500px;
            }
            
            .register-left {
                padding: 30px;
            }
            
            .register-right {
                padding: 30px;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 10px;
            }
            
            .register-left, .register-right {
                padding: 25px;
            }
            
            .welcome-content h2 {
                font-size: 26px;
            }
            
            .register-header h2 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <!-- Panel izquierdo con información -->
        <div class="register-left">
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
                <h2>Únase a nuestra comunidad de pacientes</h2>
                <p>Regístrese para acceder a todos nuestros servicios médicos y agendar sus citas de forma rápida y sencilla.</p>
                
                <ul class="features-list">
                    <li><i class="fas fa-check-circle"></i> Acceso a especialistas calificados</li>
                    <li><i class="fas fa-check-circle"></i> Historial médico digital</li>
                    <li><i class="fas fa-check-circle"></i> Recordatorios de citas automáticos</li>
                    <li><i class="fas fa-check-circle"></i> Consultas virtuales disponibles</li>
                </ul>
            </div>
        </div>
        
        <!-- Panel derecho con formulario -->
        <div class="register-right">
            <div class="register-header">
                <h2>Crear Cuenta</h2>
                <p>Complete sus datos para registrarse</p>
            </div>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <strong>Error en el registro:</strong>
                    <ul style="margin-top: 8px; margin-left: 20px;">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="register-form" id="registerForm">
                <div class="form-group">
                    <label for="numero_documento">Número de Documento *</label>
                    <div class="form-control-icon">
                        <input type="text" id="numero_documento" name="numero_documento" class="form-control" required 
                               value="<?php echo isset($_POST['numero_documento']) ? htmlspecialchars($_POST['numero_documento']) : ''; ?>"
                               placeholder="Ingrese su número de documento">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <div class="error-message" id="documentoError" style="display: none;">
                        <i class="fas fa-exclamation-circle"></i>
                        <span id="documentoErrorText"></span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="nombre">Nombre Completo *</label>
                    <div class="form-control-icon">
                        <input type="text" id="nombre" name="nombre" class="form-control" required 
                               value="<?php echo isset($_POST['nombre']) ? htmlspecialchars($_POST['nombre']) : ''; ?>"
                               placeholder="Ingrese su nombre completo">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="error-message" id="nombreError" style="display: none;">
                        <i class="fas fa-exclamation-circle"></i>
                        <span>El nombre completo es obligatorio</span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">Correo Electrónico *</label>
                    <div class="form-control-icon">
                        <input type="email" id="email" name="email" class="form-control" required 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                               placeholder="ejemplo@correo.com">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="error-message" id="emailError" style="display: none;">
                        <i class="fas fa-exclamation-circle"></i>
                        <span id="emailErrorText"></span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="telefono">Teléfono</label>
                    <div class="form-control-icon">
                        <input type="tel" id="telefono" name="telefono" class="form-control" 
                               value="<?php echo isset($_POST['telefono']) ? htmlspecialchars($_POST['telefono']) : ''; ?>"
                               placeholder="Número de contacto">
                        <i class="fas fa-phone"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña *</label>
                    <div class="form-control-icon">
                        <input type="password" id="password" name="password" class="form-control" required 
                               placeholder="Mínimo 8 caracteres">
                        <i class="fas fa-lock password-toggle" id="togglePassword"></i>
                    </div>
                    <div class="password-strength" id="passwordStrength">
                        <span id="strengthText">Seguridad de la contraseña</span>
                        <div class="strength-bar">
                            <div class="strength-fill"></div>
                        </div>
                    </div>
                    <div class="error-message" id="passwordError" style="display: none;">
                        <i class="fas fa-exclamation-circle"></i>
                        <span>La contraseña debe tener al menos 8 caracteres</span>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <i class="fas fa-user-plus"></i>
                    Crear Cuenta
                </button>
            </form>
            
            <div class="login-link">
                <p>¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a></p>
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

        // Validación de fortaleza de contraseña
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('passwordStrength');
            const strengthFill = strengthBar.querySelector('.strength-fill');
            const strengthText = document.getElementById('strengthText');
            
            let strength = 0;
            let text = 'Débil';
            
            if (password.length >= 8) strength++;
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
            if (password.match(/\d/)) strength++;
            if (password.match(/[^a-zA-Z\d]/)) strength++;
            
            strengthBar.className = 'password-strength';
            if (strength > 0) {
                strengthBar.classList.add(`strength-${strength === 1 ? 'weak' : strength === 2 ? 'medium' : 'strong'}`);
                text = strength === 1 ? 'Débil' : strength === 2 ? 'Media' : 'Fuerte';
            }
            
            strengthText.textContent = `Seguridad: ${text}`;
        });

        // Validación en tiempo real
        const form = document.getElementById('registerForm');
        const inputs = form.querySelectorAll('input[required]');
        
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });
            
            input.addEventListener('input', function() {
                // Remover estado de error cuando el usuario empiece a escribir
                if (this.classList.contains('error')) {
                    this.classList.remove('error');
                    const errorElement = document.getElementById(this.id + 'Error');
                    if (errorElement) errorElement.style.display = 'none';
                }
            });
        });

        function validateField(field) {
            const value = field.value.trim();
            const errorElement = document.getElementById(field.id + 'Error');
            
            if (!value) {
                showError(field, errorElement, 'Este campo es obligatorio');
                return false;
            }
            
            if (field.type === 'email' && !isValidEmail(value)) {
                showError(field, errorElement, 'El correo electrónico no es válido');
                return false;
            }
            
            if (field.id === 'password' && value.length < 8) {
                showError(field, errorElement, 'La contraseña debe tener al menos 8 caracteres');
                return false;
            }
            
            // Si pasa todas las validaciones
            field.classList.remove('error');
            field.classList.add('success');
            if (errorElement) errorElement.style.display = 'none';
            return true;
        }

        function showError(field, errorElement, message) {
            field.classList.remove('success');
            field.classList.add('error');
            if (errorElement) {
                const errorText = errorElement.querySelector('span');
                if (errorText) errorText.textContent = message;
                errorElement.style.display = 'flex';
            }
        }

        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }

        // Validación antes del envío
        form.addEventListener('submit', function(e) {
            let isValid = true;
            
            inputs.forEach(input => {
                if (!validateField(input)) {
                    isValid = false;
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                // Mostrar mensaje general de error
                if (!document.querySelector('.alert-error')) {
                    const alert = document.createElement('div');
                    alert.className = 'alert alert-error';
                    alert.innerHTML = '<strong>Por favor corrija los errores en el formulario antes de continuar.</strong>';
                    form.insertBefore(alert, form.firstChild);
                }
            }
        });

        // Efectos de enfoque en los campos
        const allInputs = document.querySelectorAll('.form-control');
        allInputs.forEach(input => {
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