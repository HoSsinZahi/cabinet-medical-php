<?php
require_once __DIR__ . '/../config/init.php';

// Vérifier l'authentification et le rôle
if (!isLoggedIn() || !hasRole('patient')) {
    header('Location: /auth/login.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$error = '';
$success = '';

// Récupérer la liste des médecins
$stmt = $conn->prepare("SELECT id, nom FROM users WHERE role = 'medecin' ORDER BY nom");
$stmt->execute();
$medecins = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $medecin_id = intval($_POST['medecin_id'] ?? 0);
    $date_rdv = $_POST['date_rdv'] ?? '';
    $heure_rdv = $_POST['heure_rdv'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    
    // Validation
    if (empty($medecin_id) || empty($date_rdv) || empty($heure_rdv)) {
        $error = 'Veuillez remplir tous les champs obligatoires.';
    } else {
        // Vérifier que la date n'est pas dans le passé
        $date_rdv_obj = new DateTime($date_rdv);
        $today = new DateTime();
        $today->setTime(0, 0, 0);
        
        if ($date_rdv_obj < $today) {
            $error = 'La date ne peut pas être dans le passé.';
        } else {
            // Vérifier si le médecin a déjà un rendez-vous à cette date/heure
            $stmt = $conn->prepare("SELECT id FROM rendez_vous WHERE medecin_id = ? AND date_rdv = ? AND heure_rdv = ? AND statut != 'annule'");
            $stmt->execute([$medecin_id, $date_rdv, $heure_rdv]);
            
            if ($stmt->fetch()) {
                $error = 'Ce créneau est déjà réservé. Veuillez choisir un autre horaire.';
            } else {
                // Créer le rendez-vous
                $stmt = $conn->prepare("INSERT INTO rendez_vous (patient_id, medecin_id, date_rdv, heure_rdv, statut, notes) VALUES (?, ?, ?, ?, 'en_attente', ?)");
                
                if ($stmt->execute([$_SESSION['user_id'], $medecin_id, $date_rdv, $heure_rdv, $notes])) {
                    $success = 'Rendez-vous réservé avec succès!';
                    header('Location: /patient/mes_rdv.php');
                    exit();
                } else {
                    $error = 'Erreur lors de la réservation du rendez-vous.';
                }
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
    <title>Prendre un rendez-vous - Patient</title>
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
            background-color: #f5f7fa;
            overflow-x: hidden;
        }
        /* Sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 260px;
            background: linear-gradient(180deg, #16a085 0%, #1abc9c 100%);
            color: white;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            overflow-y: auto;
        }
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }
        .sidebar-header h3 {
            color: white;
            font-weight: 700;
            font-size: 1.3rem;
            margin: 0;
        }
        .sidebar-header p {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.85rem;
            margin: 0.25rem 0 0 0;
        }
        .sidebar-menu {
            padding: 1rem 0;
        }
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 0.85rem 1.5rem;
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        .sidebar-menu a:hover {
            background-color: rgba(255, 255, 255, 0.1);
            border-left-color: #ffffff;
            color: white;
        }
        .sidebar-menu a.active {
            background-color: rgba(255, 255, 255, 0.15);
            border-left-color: #ffffff;
            color: white;
            font-weight: 600;
        }
        .sidebar-menu a i {
            margin-right: 0.75rem;
            font-size: 1.1rem;
            width: 20px;
            text-align: center;
        }
        .sidebar-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        .sidebar-footer a {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            transition: all 0.3s ease;
            border-radius: 8px;
            background-color: rgba(239, 68, 68, 0.2);
        }
        .sidebar-footer a:hover {
            background-color: rgba(239, 68, 68, 0.3);
            color: white;
        }
        /* Main Content */
        .main-content {
            margin-left: 260px;
            min-height: 100vh;
        }
        /* Top Navbar */
        .top-navbar {
            background: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 999;
        }
        .top-navbar h4 {
            margin: 0;
            color: #2c3e50;
            font-weight: 600;
        }
        .user-info-nav {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #16a085 0%, #1abc9c 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        /* Content Area */
        .content-wrapper {
            padding: 2rem;
        }
        .page-header {
            margin-bottom: 2rem;
        }
        .page-header h1 {
            color: #2c3e50;
            font-weight: 700;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        .page-header p {
            color: #7f8c8d;
            font-size: 1rem;
        }
        /* Form Card */
        .form-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            max-width: 600px;
            margin: 0 auto;
        }
        .form-label {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }
        .form-control, .form-select {
            border: 1.5px solid #e1e8ed;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: #16a085;
            box-shadow: 0 0 0 0.2rem rgba(22, 160, 133, 0.15);
        }
        .input-group-text {
            background-color: #f8f9fa;
            border: 1.5px solid #e1e8ed;
            border-right: none;
            color: #7f8c8d;
        }
        .input-group .form-control, .input-group .form-select {
            border-left: none;
        }
        .input-group:focus-within .input-group-text {
            border-color: #16a085;
        }
        .form-text {
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-top: 0.25rem;
        }
        .alert {
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            border: none;
        }
        .alert-danger {
            background-color: #fee;
            color: #c33;
        }
        .alert-success {
            background-color: #efe;
            color: #3c3;
        }
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            justify-content: flex-end;
        }
        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 1rem;
        }
        .btn-primary {
            background: linear-gradient(135deg, #16a085 0%, #1abc9c 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(22, 160, 133, 0.3);
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(22, 160, 133, 0.4);
            color: white;
        }
        .btn-secondary {
            background: #ecf0f1;
            color: #2c3e50;
        }
        .btn-secondary:hover {
            background: #d5dbdb;
            color: #2c3e50;
        }
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            .sidebar.show {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
            .form-card {
                margin: 0;
            }
            .form-actions {
                flex-direction: column;
            }
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h3><i class="bi bi-heart-pulse-fill"></i> Patient</h3>
            <p>Espace Personnel</p>
        </div>
        <nav class="sidebar-menu">
            <a href="/patient/dashboard.php">
                <i class="bi bi-speedometer2"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="/patient/prendre_rdv.php" class="active">
                <i class="bi bi-calendar-plus"></i>
                <span>Prendre un rendez-vous</span>
            </a>
            <a href="/patient/mes_rdv.php">
                <i class="bi bi-calendar-check"></i>
                <span>Mes rendez-vous</span>
            </a>
            <a href="/patient/profil.php">
                <i class="bi bi-person-circle"></i>
                <span>Mon Profil</span>
            </a>
        </nav>
        <div class="sidebar-footer">
            <a href="/auth/logout.php">
                <i class="bi bi-box-arrow-right"></i>
                <span>Déconnexion</span>
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <div class="top-navbar">
            <h4>Prendre un rendez-vous</h4>
            <div class="user-info-nav">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['nom'], 0, 1)); ?>
                </div>
                <div>
                    <strong><?php echo escape($_SESSION['nom']); ?></strong>
                    <br>
                    <small class="text-muted">Patient</small>
                </div>
            </div>
        </div>

        <!-- Content Wrapper -->
        <div class="content-wrapper">
            <div class="page-header">
                <h1><i class="bi bi-calendar-plus me-2"></i>Réserver un rendez-vous</h1>
                <p>Remplissez le formulaire ci-dessous pour prendre rendez-vous avec un médecin</p>
            </div>

            <div class="form-card">
                <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo escape($error); ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i><?php echo escape($success); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-4">
                        <label for="medecin_id" class="form-label">
                            <i class="bi bi-person-badge me-1"></i> Médecin *
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-person-badge-fill"></i>
                            </span>
                            <select class="form-select" id="medecin_id" name="medecin_id" required>
                                <option value="">Sélectionnez un médecin</option>
                                <?php foreach ($medecins as $medecin): ?>
                                    <option value="<?php echo $medecin['id']; ?>" <?php echo (isset($_POST['medecin_id']) && $_POST['medecin_id'] == $medecin['id']) ? 'selected' : ''; ?>>
                                        Dr. <?php echo escape($medecin['nom']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="date_rdv" class="form-label">
                            <i class="bi bi-calendar me-1"></i> Date du rendez-vous *
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-calendar-fill"></i>
                            </span>
                            <input type="date" 
                                   class="form-control" 
                                   id="date_rdv" 
                                   name="date_rdv" 
                                   required 
                                   min="<?php echo date('Y-m-d'); ?>"
                                   value="<?php echo escape($_POST['date_rdv'] ?? ''); ?>">
                        </div>
                        <div class="form-text">La date ne peut pas être dans le passé</div>
                    </div>

                    <div class="mb-4">
                        <label for="heure_rdv" class="form-label">
                            <i class="bi bi-clock me-1"></i> Heure du rendez-vous *
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-clock-fill"></i>
                            </span>
                            <input type="time" 
                                   class="form-control" 
                                   id="heure_rdv" 
                                   name="heure_rdv" 
                                   required 
                                   value="<?php echo escape($_POST['heure_rdv'] ?? ''); ?>">
                        </div>
                        <div class="form-text">Format : HH:MM (ex: 14:30)</div>
                    </div>

                    <div class="mb-4">
                        <label for="notes" class="form-label">
                            <i class="bi bi-file-text me-1"></i> Motif / Notes
                        </label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-file-text-fill"></i>
                            </span>
                            <textarea class="form-control" 
                                      id="notes" 
                                      name="notes" 
                                      rows="4" 
                                      placeholder="Décrivez brièvement le motif de votre consultation (optionnel)"><?php echo escape($_POST['notes'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="/patient/dashboard.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle"></i>
                            Annuler
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i>
                            Réserver le rendez-vous
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
</body>
</html>



