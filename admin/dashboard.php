<?php
require_once __DIR__ . '/../config/init.php';

// Vérifier l'authentification et le rôle
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: /auth/login.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Statistiques
$stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'patient'");
$total_patients = $stmt->fetch()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'medecin'");
$total_medecins = $stmt->fetch()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM rendez_vous");
$total_rdv = $stmt->fetch()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM rendez_vous WHERE statut = 'en_attente'");
$rdv_en_attente = $stmt->fetch()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM rendez_vous WHERE statut = 'confirme'");
$rdv_confirme = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Administrateur</title>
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
            background: linear-gradient(180deg, #1e3a5f 0%, #2c5282 100%);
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
            border-left-color: #60a5fa;
            color: white;
        }
        .sidebar-menu a.active {
            background-color: rgba(255, 255, 255, 0.15);
            border-left-color: #60a5fa;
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
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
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
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border-left: 4px solid;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.12);
        }
        .stat-card.blue {
            border-left-color: #3498db;
        }
        .stat-card.green {
            border-left-color: #2ecc71;
        }
        .stat-card.orange {
            border-left-color: #f39c12;
        }
        .stat-card.red {
            border-left-color: #e74c3c;
        }
        .stat-card.purple {
            border-left-color: #9b59b6;
        }
        .stat-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        .stat-card-header h6 {
            color: #7f8c8d;
            font-size: 0.9rem;
            font-weight: 500;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .stat-card-header i {
            font-size: 1.5rem;
            opacity: 0.3;
        }
        .stat-card-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        .stat-card-link {
            color: #3498db;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        .stat-card-link:hover {
            color: #2980b9;
        }
        /* Actions Section */
        .actions-section {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }
        .actions-section h2 {
            color: #2c3e50;
            font-weight: 600;
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
        }
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        .action-btn {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            text-align: center;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .action-btn-primary {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }
        .action-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
            color: white;
        }
        .action-btn-secondary {
            background: #ecf0f1;
            color: #2c3e50;
        }
        .action-btn-secondary:hover {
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
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .actions-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h3><i class="bi bi-heart-pulse-fill"></i> Admin Panel</h3>
            <p>Gestion Médicale</p>
        </div>
        <nav class="sidebar-menu">
            <a href="/admin/dashboard.php" class="active">
                <i class="bi bi-speedometer2"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="/admin/medecins.php">
                <i class="bi bi-person-badge"></i>
                <span>Médecins</span>
            </a>
            <a href="/admin/patients.php">
                <i class="bi bi-people"></i>
                <span>Patients</span>
            </a>
            <a href="/admin/rendez_vous.php">
                <i class="bi bi-calendar-check"></i>
                <span>Rendez-vous</span>
            </a>
            <a href="/admin/utilisateurs.php">
                <i class="bi bi-person-gear"></i>
                <span>Utilisateurs</span>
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
            <h4>Tableau de bord</h4>
            <div class="user-info-nav">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['nom'], 0, 1)); ?>
                </div>
                <div>
                    <strong><?php echo escape($_SESSION['nom']); ?></strong>
                    <br>
                    <small class="text-muted">Administrateur</small>
                </div>
            </div>
        </div>

        <!-- Content Wrapper -->
        <div class="content-wrapper">
            <div class="page-header">
                <h1>Bienvenue, <?php echo escape($_SESSION['nom']); ?> !</h1>
                <p>Gérez votre plateforme médicale depuis ce tableau de bord</p>
        </div>
        
            <!-- Statistics Cards -->
        <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-card-header">
                        <h6>Patients</h6>
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div class="stat-card-value"><?php echo $total_patients; ?></div>
                    <a href="/admin/patients.php" class="stat-card-link">
                        Voir tous <i class="bi bi-arrow-right"></i>
                    </a>
                </div>

                <div class="stat-card green">
                    <div class="stat-card-header">
                        <h6>Médecins</h6>
                        <i class="bi bi-person-badge-fill"></i>
                    </div>
                    <div class="stat-card-value"><?php echo $total_medecins; ?></div>
                    <a href="/admin/medecins.php" class="stat-card-link">
                        Voir tous <i class="bi bi-arrow-right"></i>
                    </a>
                </div>

                <div class="stat-card orange">
                    <div class="stat-card-header">
                        <h6>Rendez-vous</h6>
                        <i class="bi bi-calendar-check-fill"></i>
                    </div>
                    <div class="stat-card-value"><?php echo $total_rdv; ?></div>
                    <a href="/admin/rendez_vous.php" class="stat-card-link">
                        Voir tous <i class="bi bi-arrow-right"></i>
                    </a>
                </div>

                <div class="stat-card red">
                    <div class="stat-card-header">
                        <h6>En attente</h6>
                        <i class="bi bi-clock-fill"></i>
            </div>
                    <div class="stat-card-value"><?php echo $rdv_en_attente; ?></div>
                    <a href="/admin/rendez_vous.php?filter=en_attente" class="stat-card-link">
                        Voir <i class="bi bi-arrow-right"></i>
                    </a>
            </div>

                <div class="stat-card purple">
                    <div class="stat-card-header">
                        <h6>Confirmés</h6>
                        <i class="bi bi-check-circle-fill"></i>
            </div>
                    <div class="stat-card-value"><?php echo $rdv_confirme; ?></div>
                    <a href="/admin/rendez_vous.php?filter=confirme" class="stat-card-link">
                        Voir <i class="bi bi-arrow-right"></i>
                    </a>
            </div>
        </div>
        
            <!-- Actions Section -->
            <div class="actions-section">
                <h2><i class="bi bi-lightning-fill me-2"></i>Actions rapides</h2>
            <div class="actions-grid">
                    <a href="/admin/ajouter_medecin.php" class="action-btn action-btn-primary">
                        <i class="bi bi-person-plus"></i>
                        <span>Ajouter un médecin</span>
                    </a>
                    <a href="/admin/medecins.php" class="action-btn action-btn-secondary">
                        <i class="bi bi-person-badge"></i>
                        <span>Gérer les médecins</span>
                    </a>
                    <a href="/admin/patients.php" class="action-btn action-btn-secondary">
                        <i class="bi bi-people"></i>
                        <span>Gérer les patients</span>
                    </a>
                    <a href="/admin/rendez_vous.php" class="action-btn action-btn-secondary">
                        <i class="bi bi-calendar-check"></i>
                        <span>Gérer les rendez-vous</span>
                    </a>
                    <a href="/admin/utilisateurs.php" class="action-btn action-btn-secondary">
                        <i class="bi bi-person-gear"></i>
                        <span>Gérer les utilisateurs</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
</body>
</html>
