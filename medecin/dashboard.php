<?php
require_once __DIR__ . '/../config/init.php';

// Vérifier l'authentification et le rôle
if (!isLoggedIn() || !hasRole('medecin')) {
    header('Location: /auth/login.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Récupérer les rendez-vous du médecin
$stmt = $conn->prepare("
    SELECT rv.*, u.nom as patient_nom, u.email as patient_email
    FROM rendez_vous rv 
    JOIN users u ON rv.patient_id = u.id 
    WHERE rv.medecin_id = ? 
    ORDER BY rv.date_rdv ASC, rv.heure_rdv ASC
");
$stmt->execute([$_SESSION['user_id']]);
$rendez_vous = $stmt->fetchAll();

// Statistiques
$total_rdv = count($rendez_vous);
$rdv_aujourdhui = count(array_filter($rendez_vous, function($rdv) {
    return date('Y-m-d', strtotime($rdv['date_rdv'])) === date('Y-m-d');
}));
$rdv_en_attente = count(array_filter($rendez_vous, function($rdv) {
    return $rdv['statut'] === 'en_attente';
}));
$rdv_confirme = count(array_filter($rendez_vous, function($rdv) {
    return $rdv['statut'] === 'confirme' || $rdv['statut'] === 'accepte';
}));

// Récupérer les prochains rendez-vous (limité à 10)
$stmt_prochains = $conn->prepare("
    SELECT rv.*, u.nom as patient_nom, u.email as patient_email
    FROM rendez_vous rv 
    JOIN users u ON rv.patient_id = u.id 
    WHERE rv.medecin_id = ? 
    AND (rv.date_rdv > CURDATE() OR (rv.date_rdv = CURDATE() AND rv.heure_rdv >= CURTIME()))
    AND rv.statut != 'refuse' AND rv.statut != 'annule'
    ORDER BY rv.date_rdv ASC, rv.heure_rdv ASC
    LIMIT 10
");
$stmt_prochains->execute([$_SESSION['user_id']]);
$prochains_rdv = $stmt_prochains->fetchAll();

// Compter les patients uniques
$stmt_patients = $conn->prepare("
    SELECT COUNT(DISTINCT patient_id) as total_patients
    FROM rendez_vous 
    WHERE medecin_id = ?
");
$stmt_patients->execute([$_SESSION['user_id']]);
$total_patients = $stmt_patients->fetch()['total_patients'] ?? 0;

// Fonction pour obtenir la couleur du badge selon le statut
function getStatusBadgeClass($statut) {
    switch($statut) {
        case 'confirme':
        case 'accepte':
            return 'badge-success';
        case 'refuse':
            return 'badge-danger';
        case 'annule':
            return 'badge-secondary';
        default:
            return 'badge-warning';
    }
}

function getStatusLabel($statut) {
    $labels = [
        'en_attente' => 'En attente',
        'confirme' => 'Confirmé',
        'accepte' => 'Accepté',
        'refuse' => 'Refusé',
        'annule' => 'Annulé'
    ];
    return $labels[$statut] ?? ucfirst($statut);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Médecin</title>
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
            background: linear-gradient(180deg, #8e44ad 0%, #9b59b6 100%);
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
            background: linear-gradient(135deg, #8e44ad 0%, #9b59b6 100%);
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
        .stat-card.purple {
            border-left-color: #8e44ad;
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
        /* Table */
        .table-container {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            overflow-x: auto;
        }
        .table {
            margin-bottom: 0;
        }
        .table thead th {
            background-color: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #dee2e6;
            padding: 1rem;
        }
        .table tbody td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #f0f0f0;
        }
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        .badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .badge-success {
            background-color: #d4edda;
            color: #155724;
        }
        .badge-warning {
            background-color: #fff3cd;
            color: #856404;
        }
        .badge-danger {
            background-color: #f8d7da;
            color: #721c24;
        }
        .badge-secondary {
            background-color: #e2e3e5;
            color: #383d41;
        }
        .btn-action {
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        .btn-action-success {
            background-color: #2ecc71;
            color: white;
        }
        .btn-action-success:hover {
            background-color: #27ae60;
            color: white;
        }
        .btn-action-danger {
            background-color: #e74c3c;
            color: white;
        }
        .btn-action-danger:hover {
            background-color: #c0392b;
            color: white;
        }
        .btn-action-edit {
            background-color: #3498db;
            color: white;
        }
        .btn-action-edit:hover {
            background-color: #2980b9;
            color: white;
        }
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #7f8c8d;
        }
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.3;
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
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h3><i class="bi bi-heart-pulse-fill"></i> Médecin</h3>
            <p>Espace Professionnel</p>
        </div>
        <nav class="sidebar-menu">
            <a href="/medecin/dashboard.php" class="active">
                <i class="bi bi-speedometer2"></i>
                <span>Tableau de bord</span>
            </a>
            <a href="/medecin/mes_rendez_vous.php">
                <i class="bi bi-calendar-check"></i>
                <span>Mes rendez-vous</span>
            </a>
            <a href="/medecin/profil.php">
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
            <h4>Tableau de bord</h4>
            <div class="user-info-nav">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['nom'], 0, 1)); ?>
                </div>
                <div>
                    <strong>Dr. <?php echo escape($_SESSION['nom']); ?></strong>
                    <br>
                    <small class="text-muted">Médecin</small>
                </div>
            </div>
        </div>

        <!-- Content Wrapper -->
        <div class="content-wrapper">
            <div class="page-header">
                <h1>Bienvenue, Dr. <?php echo escape($_SESSION['nom']); ?> !</h1>
                <p>Gérez vos rendez-vous et vos patients depuis votre espace professionnel</p>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card purple">
                    <div class="stat-card-header">
                        <h6>Total RDV</h6>
                        <i class="bi bi-calendar-check-fill"></i>
                    </div>
                    <div class="stat-card-value"><?php echo $total_rdv; ?></div>
                </div>

                <div class="stat-card blue">
                    <div class="stat-card-header">
                        <h6>RDV Aujourd'hui</h6>
                        <i class="bi bi-calendar-day-fill"></i>
                    </div>
                    <div class="stat-card-value"><?php echo $rdv_aujourdhui; ?></div>
                </div>

                <div class="stat-card green">
                    <div class="stat-card-header">
                        <h6>Confirmés</h6>
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <div class="stat-card-value"><?php echo $rdv_confirme; ?></div>
                </div>

                <div class="stat-card orange">
                    <div class="stat-card-header">
                        <h6>En attente</h6>
                        <i class="bi bi-clock-fill"></i>
                    </div>
                    <div class="stat-card-value"><?php echo $rdv_en_attente; ?></div>
                </div>

                <div class="stat-card purple">
                    <div class="stat-card-header">
                        <h6>Total Patients</h6>
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div class="stat-card-value"><?php echo $total_patients; ?></div>
                </div>
        </div>
        
            <!-- Prochains Rendez-vous -->
            <div class="table-container" id="rendez-vous">
                <h2 class="mb-4" style="color: #2c3e50; font-weight: 600;">
                    <i class="bi bi-calendar-event me-2"></i>Mes prochains rendez-vous
                </h2>
                
                <?php if (empty($prochains_rdv)): ?>
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <h3>Aucun rendez-vous à venir</h3>
                        <p>Vos prochains rendez-vous apparaîtront ici</p>
                    </div>
            <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Heure</th>
                                <th>Patient</th>
                                <th>Statut</th>
                                <th>Notes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($prochains_rdv as $rdv): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo date('d/m/Y', strtotime($rdv['date_rdv'])); ?></strong>
                                        <?php if (date('Y-m-d', strtotime($rdv['date_rdv'])) === date('Y-m-d')): ?>
                                            <span class="badge badge-success ms-2">Aujourd'hui</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('H:i', strtotime($rdv['heure_rdv'])); ?></td>
                                    <td>
                                        <div>
                                            <strong><?php echo escape($rdv['patient_nom']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo escape($rdv['patient_email']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo getStatusBadgeClass($rdv['statut']); ?>">
                                            <?php echo getStatusLabel($rdv['statut']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo escape($rdv['notes'] ?? '-'); ?></td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <?php if ($rdv['statut'] === 'en_attente'): ?>
                                                <a href="/medecin/accepter_rdv.php?id=<?php echo $rdv['id']; ?>" 
                                                   class="btn-action btn-action-success">
                                                    <i class="bi bi-check-circle"></i>
                                                    Accepter
                                                </a>
                                                <a href="/medecin/refuser_rdv.php?id=<?php echo $rdv['id']; ?>" 
                                                   class="btn-action btn-action-danger"
                                                   onclick="return confirm('Êtes-vous sûr de vouloir refuser ce rendez-vous ?');">
                                                    <i class="bi bi-x-circle"></i>
                                                    Refuser
                                                </a>
                                            <?php endif; ?>
                                            <a href="/medecin/modifier_statut.php?id=<?php echo $rdv['id']; ?>" 
                                               class="btn-action btn-action-edit">
                                                <i class="bi bi-pencil"></i>
                                                Modifier
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- Tous les rendez-vous -->
            <?php if (!empty($rendez_vous) && count($rendez_vous) > count($prochains_rdv)): ?>
                <div class="table-container mt-4">
                    <h2 class="mb-4" style="color: #2c3e50; font-weight: 600;">
                        <i class="bi bi-clock-history me-2"></i>Tous mes rendez-vous
                    </h2>
                    <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Heure</th>
                            <th>Patient</th>
                            <th>Statut</th>
                            <th>Notes</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rendez_vous as $rdv): ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($rdv['date_rdv'])); ?></td>
                                <td><?php echo date('H:i', strtotime($rdv['heure_rdv'])); ?></td>
                                    <td>
                                        <div>
                                            <strong><?php echo escape($rdv['patient_nom']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo escape($rdv['patient_email']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo getStatusBadgeClass($rdv['statut']); ?>">
                                            <?php echo getStatusLabel($rdv['statut']); ?>
                                    </span>
                                </td>
                                <td><?php echo escape($rdv['notes'] ?? '-'); ?></td>
                                <td>
                                        <div class="d-flex gap-2">
                                    <?php if ($rdv['statut'] === 'en_attente'): ?>
                                                <a href="/medecin/accepter_rdv.php?id=<?php echo $rdv['id']; ?>" 
                                                   class="btn-action btn-action-success">
                                                    <i class="bi bi-check-circle"></i>
                                                    Accepter
                                                </a>
                                                <a href="/medecin/refuser_rdv.php?id=<?php echo $rdv['id']; ?>" 
                                                   class="btn-action btn-action-danger"
                                                   onclick="return confirm('Êtes-vous sûr de vouloir refuser ce rendez-vous ?');">
                                                    <i class="bi bi-x-circle"></i>
                                                    Refuser
                                                </a>
                                    <?php endif; ?>
                                            <a href="/medecin/modifier_statut.php?id=<?php echo $rdv['id']; ?>" 
                                               class="btn-action btn-action-edit">
                                                <i class="bi bi-pencil"></i>
                                                Modifier
                                            </a>
                                        </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
</body>
</html>
