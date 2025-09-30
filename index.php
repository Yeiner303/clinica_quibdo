<?php
include 'includes/config.php';
include 'includes/auth.php';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clínica de Quibdó - Sistema de Citas Médicas</title>
    <link rel="stylesheet" href="css/estilo.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&family=Open+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Header con navegación -->
    <header class="main-header">
        <div class="container">
            <div class="header-content">
                <div class="logo-section">
                    <div class="logo-icon">
                        <i class="fas fa-stethoscope"></i>
                    </div>
                    <div class="logo-text">
                        <h1>Clínica de Quibdó</h1>
                        <p>Centro Médico Especializado</p>
                    </div>
                </div>
                
                <nav class="main-nav">
                    <ul>
                        <li><a href="#inicio" class="nav-link active">Inicio</a></li>
                        <li><a href="#servicios" class="nav-link">Servicios</a></li>
                        <li><a href="#especialidades" class="nav-link">Especialidades</a></li>
                        <li><a href="#contacto" class="nav-link">Contacto</a></li>
                    </ul>
                </nav>
                
                <div class="header-actions">
                    <a href="login.php" class="btn btn-outline">Iniciar Sesión</a>
                    <a href="registro.php" class="btn btn-primary">Registrarse</a>
                </div>
                
                <div class="mobile-menu-toggle">
                    <i class="fas fa-bars"></i>
                </div>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero" id="inicio">
        <div class="container">
            <div class="hero-content">
                <div class="hero-text">
                    <h2 class="hero-title">Cuidamos de tu salud con excelencia médica</h2>
                    <p class="hero-subtitle">Reserva tus citas médicas de forma rápida y sencilla con nuestro sistema en línea</p>
                    <div class="hero-actions">
                        <a href="registro.php" class="btn btn-primary btn-large">
                            <i class="fas fa-calendar-plus"></i>
                            Reservar Cita
                        </a>
                        <a href="#servicios" class="btn btn-outline btn-large">
                            <i class="fas fa-info-circle"></i>
                            Conocer Más
                        </a>
                    </div>
                </div>
                <div class="hero-image">
                    <div class="image-placeholder">
                        <i class="fas fa-user-md"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number">50+</h3>
                        <p class="stat-text">Médicos Especialistas</p>
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fas fa-procedures"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number">15+</h3>
                        <p class="stat-text">Especialidades Médicas</p>
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number">10,000+</h3>
                        <p class="stat-text">Citas Atendidas</p>
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-icon">
                        <i class="fas fa-smile"></i>
                    </div>
                    <div class="stat-content">
                        <h3 class="stat-number">98%</h3>
                        <p class="stat-text">Pacientes Satisfechos</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section" id="servicios">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Nuestros Servicios</h2>
                <p class="section-subtitle">Ofrecemos una experiencia médica completa y de calidad</p>
            </div>
            
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3 class="feature-title">Reserva Rápida</h3>
                    <p class="feature-description">Agende su cita en pocos minutos desde cualquier dispositivo con nuestro sistema intuitivo.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <h3 class="feature-title">Confirmación Inmediata</h3>
                    <p class="feature-description">Reciba confirmación de su cita por correo electrónico y recordatorios automáticos.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-calendar-times"></i>
                    </div>
                    <h3 class="feature-title">Cancelación Flexible</h3>
                    <p class="feature-description">Cancele su cita con 24 horas de anticipación sin costo alguno.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-file-medical"></i>
                    </div>
                    <h3 class="feature-title">Historial Digital</h3>
                    <p class="feature-description">Acceda a su historial médico en línea de forma segura y confidencial.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-video"></i>
                    </div>
                    <h3 class="feature-title">Consultas Virtuales</h3>
                    <p class="feature-description">Realice consultas médicas desde la comodidad de su hogar mediante videollamada.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-pills"></i>
                    </div>
                    <h3 class="feature-title">Recetas Digitales</h3>
                    <p class="feature-description">Reciba sus recetas médicas directamente en su correo electrónico.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Specialties Section -->
    <section class="specialties-section" id="especialidades">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Nuestras Especialidades</h2>
                <p class="section-subtitle">Contamos con un equipo de especialistas en diversas áreas médicas</p>
            </div>
            
            <div class="specialties-grid">
                <div class="specialty-card">
                    <div class="specialty-icon">
                        <i class="fas fa-heartbeat"></i>
                    </div>
                    <h3 class="specialty-title">Cardiología</h3>
                    <p class="specialty-description">Especialistas en el cuidado de su corazón y sistema cardiovascular.</p>
                </div>
                
                <div class="specialty-card">
                    <div class="specialty-icon">
                        <i class="fas fa-brain"></i>
                    </div>
                    <h3 class="specialty-title">Neurología</h3>
                    <p class="specialty-description">Diagnóstico y tratamiento de enfermedades del sistema nervioso.</p>
                </div>
                
                <div class="specialty-card">
                    <div class="specialty-icon">
                        <i class="fas fa-baby"></i>
                    </div>
                    <h3 class="specialty-title">Pediatría</h3>
                    <p class="specialty-description">Cuidado integral de la salud de niños y adolescentes.</p>
                </div>
                
                <div class="specialty-card">
                    <div class="specialty-icon">
                        <i class="fas fa-bone"></i>
                    </div>
                    <h3 class="specialty-title">Ortopedia</h3>
                    <p class="specialty-description">Tratamiento de lesiones y enfermedades del sistema musculoesquelético.</p>
                </div>
                
                <div class="specialty-card">
                    <div class="specialty-icon">
                        <i class="fas fa-eye"></i>
                    </div>
                    <h3 class="specialty-title">Oftalmología</h3>
                    <p class="specialty-description">Cuidado de la salud visual y tratamiento de enfermedades oculares.</p>
                </div>
                
                <div class="specialty-card">
                    <div class="specialty-icon">
                        <i class="fas fa-tooth"></i>
                    </div>
                    <h3 class="specialty-title">Odontología</h3>
                    <p class="specialty-description">Atención dental integral para toda la familia.</p>
                </div>
            </div>
            
            <div class="specialties-cta">
                <p>¿No encuentra su especialidad? <a href="#contacto">Contáctenos</a> para más información.</p>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <div class="cta-content">
                <h2 class="cta-title">¿Listo para reservar su cita?</h2>
                <p class="cta-description">Regístrese ahora y acceda a todos nuestros servicios médicos de forma rápida y segura.</p>
                <div class="cta-actions">
                    <a href="registro.php" class="btn btn-primary btn-large">
                        <i class="fas fa-user-plus"></i>
                        Crear Cuenta
                    </a>
                    <a href="login.php" class="btn btn-outline btn-large">
                        <i class="fas fa-sign-in-alt"></i>
                        Iniciar Sesión
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="main-footer" id="contacto">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <div class="footer-logo">
                        <div class="logo-icon">
                            <i class="fas fa-stethoscope"></i>
                        </div>
                        <div class="logo-text">
                            <h3>Clínica de Quibdó</h3>
                            <p>Centro Médico Especializado</p>
                        </div>
                    </div>
                    <p class="footer-description">Brindamos servicios médicos de calidad con un equipo de profesionales altamente calificados y tecnología de vanguardia.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h4 class="footer-title">Enlaces Rápidos</h4>
                    <ul class="footer-links">
                        <li><a href="#inicio">Inicio</a></li>
                        <li><a href="#servicios">Servicios</a></li>
                        <li><a href="#especialidades">Especialidades</a></li>
                        <li><a href="login.php">Iniciar Sesión</a></li>
                        <li><a href="registro.php">Registrarse</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4 class="footer-title">Contacto</h4>
                    <div class="contact-info">
                        <div class="contact-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <p>Calle 12 # 10-45, Quibdó, Chocó</p>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-phone"></i>
                            <p>+57 (604) 123 4567</p>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-envelope"></i>
                            <p>info@clinicadequibdo.com</p>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-clock"></i>
                            <p>Lun - Vie: 7:00 AM - 7:00 PM<br>Sáb: 8:00 AM - 2:00 PM</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Clínica de Quibdó. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>

    <script>
        // JavaScript para funcionalidades básicas
        document.addEventListener('DOMContentLoaded', function() {
            // Navegación suave
            const navLinks = document.querySelectorAll('.nav-link');
            
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    const targetId = this.getAttribute('href');
                    const targetSection = document.querySelector(targetId);
                    
                    window.scrollTo({
                        top: targetSection.offsetTop - 80,
                        behavior: 'smooth'
                    });
                    
                    // Actualizar enlace activo
                    navLinks.forEach(l => l.classList.remove('active'));
                    this.classList.add('active');
                });
            });
            
            // Toggle del menú móvil
            const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
            const mainNav = document.querySelector('.main-nav');
            
            mobileMenuToggle.addEventListener('click', function() {
                mainNav.classList.toggle('active');
                this.querySelector('i').classList.toggle('fa-bars');
                this.querySelector('i').classList.toggle('fa-times');
            });
            
            // Animación de aparición de elementos al hacer scroll
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };
            
            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-in');
                    }
                });
            }, observerOptions);
            
            // Observar elementos para animación
            const elementsToAnimate = document.querySelectorAll('.feature-card, .specialty-card, .stat-item');
            elementsToAnimate.forEach(el => {
                observer.observe(el);
            });
        });
    </script>
</body>
</html>