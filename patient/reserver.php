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

// Récupérer les informations du médecin sélectionné
$medecin_id = intval($_GET['medecin_id'] ?? 0);
$stmt = $conn->prepare("SELECT id, nom, email FROM users WHERE id = ? AND role = 'medecin'");
$stmt->execute([$medecin_id]);
$medecin = $stmt->fetch();

if (!$medecin) {
    header('Location: /patient/liste_medecins.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date_rdv = $_POST['date_rdv'] ?? '';
    $heure_rdv = $_POST['heure_rdv'] ?? '';
    $notes = trim($_POST['notes'] ?? '');
    
    // Validation
    if (empty($date_rdv) || empty($heure_rdv)) {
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
    <title>Réserver un rendez-vous - Patient</title>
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
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: calc(100vh - 80px);
        }
        .form-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            padding: 2.5rem;
            max-width: 500px;
            width: 100%;
        }
        .form-card h2 {
            color: #2c3e50;
            font-weight: 700;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .medecin-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid #16a085;
        }
        .medecin-info h5 {
            color: #16a085;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        .medecin-info p {
            color: #7f8c8d;
            margin: 0;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2c3e50;
            font-weight: 600;
        }
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #16a085;
            box-shadow: 0 0 0 3px rgba(22, 160, 133, 0.1);
        }
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }
        .btn {
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-weight: 600;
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
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(22, 160, 133, 0.3);
        }
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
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
            .content-wrapper {
                padding: 1rem;
            }
            .form-card {
                padding: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h3><i class="bi bi-heart-pulse-fill"></i> Espace Patient</h3>
            <p><?php echo isset($_SESSION['nom']) ? escape($_SESSION['nom']) : 'Patient'; ?></p>
        </div>
        <nav class="sidebar-menu">
            <a href="/patient/dashboard.php">
                <i class="bi bi-speedometer2"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="/patient/liste_medecins.php">
                <i class="bi bi-person-badge"></i>
                <span>Médecins</span>
            </a>
            <a href="/patient/mes_rdv.php">
                <i class="bi bi-calendar-check"></i>
                <span>Mes rendez-vous</span>
            </a>
            <a href="/patient/prendre_rdv.php" class="active">
                <i class="bi bi-calendar-plus"></i>
                <span>Prendre RDV</span>
            </a>
            <a href="/patient/profil.php">
                <i class="bi bi-person"></i>
                <span>Mon profil</span>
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
            <h4>Réserver un rendez-vous</h4>
            <div class="user-info-nav">
                <div class="user-avatar">
                    <?php echo isset($_SESSION['nom']) ? strtoupper(substr($_SESSION['nom'], 0, 1)) : 'P'; ?>
                </div>
                <span><?php echo isset($_SESSION['nom']) ? escape($_SESSION['nom']) : 'Patient'; ?></span>
            </div>
        </div>

        <!-- Content -->
        <div class="content-wrapper">
            <div class="form-card">
                <h2><i class="bi bi-calendar-plus"></i> Réserver un rendez-vous</h2>

                <!-- Médecin Info -->
                <div class="medecin-info">
                    <h5><i class="bi bi-person-circle"></i> Médecin sélectionné</h5>
                    <p><strong><?php echo escape($medecin['nom']); ?></strong></p>
                    <p><?php echo escape($medecin['email']); ?></p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo escape($error); ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle"></i> <?php echo escape($success); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="date_rdv"><i class="bi bi-calendar"></i> Date *</label>
                        <input type="date" id="date_rdv" name="date_rdv" required value="<?php echo escape($_POST['date_rdv'] ?? ''); ?>" min="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <div class="form-group">
                        <label for="heure_rdv"><i class="bi bi-clock"></i> Heure *</label>
                        <input type="time" id="heure_rdv" name="heure_rdv" required value="<?php echo escape($_POST['heure_rdv'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="notes"><i class="bi bi-sticky"></i> Notes (optionnel)</label>
                        <textarea id="notes" name="notes" rows="4"><?php echo escape($_POST['notes'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check2"></i> Réserver
                        </button>
                        <a href="/patient/liste_medecins.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Retour
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
</body>
</html>

