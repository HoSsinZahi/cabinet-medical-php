<?php
require_once __DIR__ . '/../config/init.php';

// Rediriger si déjà connecté
if (isLoggedIn()) {
    redirectByRole();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = 'patient'; // Par défaut, les nouveaux utilisateurs sont des patients
    
    // Validation
    if (empty($nom) || empty($email) || empty($password)) {
        $error = 'Tous les champs sont requis.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email invalide.';
    } elseif (strlen($password) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
    } elseif ($password !== $confirm_password) {
        $error = 'Les mots de passe ne correspondent pas.';
    } else {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Vérifier si l'email existe déjà
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            $error = 'Cet email est déjà utilisé.';
        } else {
            // Créer le compte
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (nom, email, password, role) VALUES (?, ?, ?, ?)");
            
            if ($stmt->execute([$nom, $email, $hashed_password, $role])) {
                $success = 'Compte créé avec succès! Vous pouvez maintenant vous connecter.';
                // Optionnel: connecter automatiquement
                // $_SESSION['user_id'] = $conn->lastInsertId();
                // $_SESSION['nom'] = $nom;
                // $_SESSION['role'] = $role;
                // header('Location: /patient/dashboard.php');
                // exit();
            } else {
                $error = 'Erreur lors de la création du compte.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Gestion RDV Médicaux</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
        }
        .split-container {
            min-height: 100vh;
            display: flex;
        }
        .image-section {
            width: 50%;
            background-image: url('https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?auto=format&fit=crop&q=80&w=1920');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .image-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(52, 152, 219, 0.7) 0%, rgba(41, 128, 185, 0.8) 100%);
            z-index: 1;
        }
        .image-content {
            position: relative;
            z-index: 2;
            color: white;
            text-align: center;
            padding: 2rem;
        }
        .image-content h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
        }
        .image-content p {
            font-size: 1.1rem;
            opacity: 0.95;
            text-shadow: 0 1px 5px rgba(0, 0, 0, 0.2);
        }
        .form-section {
            width: 50%;
            background-color: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .login-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            padding: 2.5rem;
            width: 100%;
            max-width: 420px;
        }
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .login-header h2 {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        .login-header p {
            color: #7f8c8d;
            font-size: 0.95rem;
        }
        .form-label {
            color: #34495e;
            font-weight: 500;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }
        .form-control {
            border: 1.5px solid #e1e8ed;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.15);
        }
        .input-group-text {
            background-color: #f8f9fa;
            border: 1.5px solid #e1e8ed;
            border-right: none;
            color: #7f8c8d;
        }
        .input-group .form-control {
            border-left: none;
        }
        .input-group:focus-within .input-group-text {
            border-color: #3498db;
        }
        .btn-login {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            border: none;
            border-radius: 8px;
            padding: 0.75rem;
            font-weight: 600;
            font-size: 1rem;
            width: 100%;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }
        .btn-login:hover {
            background: linear-gradient(135deg, #2980b9 0%, #1f5f8b 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
        }
        .btn-login:active {
            transform: translateY(0);
        }
        .alert-danger {
            border-radius: 8px;
            border: none;
            background-color: #fee;
            color: #c33;
            padding: 0.75rem 1rem;
            font-size: 0.9rem;
        }
        .alert-success {
            border-radius: 8px;
            border: none;
            background-color: #efe;
            color: #3c3;
            padding: 0.75rem 1rem;
            font-size: 0.9rem;
        }
        .auth-link {
            text-align: center;
            margin-top: 1.5rem;
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        .auth-link a {
            color: #3498db;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }
        .auth-link a:hover {
            color: #2980b9;
            text-decoration: underline;
        }
        /* Mobile Responsive */
        @media (max-width: 992px) {
            .image-section {
                display: none;
            }
            .form-section {
                width: 100%;
                background-color: #f5f7fa;
            }
        }
        @media (max-width: 576px) {
            .form-section {
                padding: 1rem;
            }
            .login-card {
                padding: 2rem 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="split-container">
        <!-- Section Image (Gauche) -->
        <div class="image-section">
            <div class="image-content">
                <h1><i class="bi bi-heart-pulse-fill"></i> Santé & Bien-être</h1>
                <p>Rejoignez notre communauté et prenez soin de votre santé avec des professionnels qualifiés.</p>
            </div>
        </div>
        
        <!-- Section Formulaire (Droite) -->
        <div class="form-section">
            <div class="login-card">
                <div class="login-header">
                    <h2><i class="bi bi-person-plus-fill text-primary"></i> Créer un compte</h2>
                    <p>Rejoignez notre plateforme médicale</p>
                </div>
            
            <?php if ($error): ?>
                    <div class="alert alert-danger mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo escape($error); ?>
                    </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                    <div class="alert alert-success mb-4" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i><?php echo escape($success); ?>
                    </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                    <div class="mb-3">
                        <label for="nom" class="form-label">
                            <i class="bi bi-person me-1"></i> Nom complet
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-person-fill"></i>
                            </span>
                            <input type="text" 
                                   class="form-control" 
                                   id="nom" 
                                   name="nom" 
                                   placeholder="Jean Dupont" 
                                   required 
                                   value="<?php echo escape($_POST['nom'] ?? ''); ?>"
                                   autocomplete="name">
                        </div>
                </div>
                
                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <i class="bi bi-envelope me-1"></i> Email
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-envelope"></i>
                            </span>
                            <input type="email" 
                                   class="form-control" 
                                   id="email" 
                                   name="email" 
                                   placeholder="votre@email.com" 
                                   required 
                                   value="<?php echo escape($_POST['email'] ?? ''); ?>"
                                   autocomplete="email">
                        </div>
                </div>
                
                    <div class="mb-3">
                        <label for="password" class="form-label">
                            <i class="bi bi-lock me-1"></i> Mot de passe
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-lock-fill"></i>
                            </span>
                            <input type="password" 
                                   class="form-control" 
                                   id="password" 
                                   name="password" 
                                   placeholder="••••••••" 
                                   required 
                                   minlength="6"
                                   autocomplete="new-password">
                        </div>
                        <small class="text-muted">Minimum 6 caractères</small>
                </div>
                
                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">
                            <i class="bi bi-lock me-1"></i> Confirmer le mot de passe
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-lock-fill"></i>
                            </span>
                            <input type="password" 
                                   class="form-control" 
                                   id="confirm_password" 
                                   name="confirm_password" 
                                   placeholder="••••••••" 
                                   required 
                                   minlength="6"
                                   autocomplete="new-password">
                        </div>
                </div>
                
                    <button type="submit" class="btn btn-primary btn-login">
                        <i class="bi bi-person-plus me-2"></i>S'inscrire
                    </button>
            </form>
            
            <p class="auth-link">
                    Déjà un compte? <a href="login.php">Se connecter</a>
            </p>
        </div>
    </div>
    </div>
    
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
</body>
</html>

