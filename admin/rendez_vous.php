<?php
require_once __DIR__ . '/../config/init.php';

// Vérifier l'authentification et le rôle
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: /auth/login.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Filtrer par statut si demandé
$filter = $_GET['filter'] ?? '';

// Récupérer tous les rendez-vous
$sql = "
    SELECT rv.*, 
           p.nom as patient_nom, 
           p.email as patient_email,
           m.nom as medecin_nom,
           m.email as medecin_email
    FROM rendez_vous rv 
    JOIN users p ON rv.patient_id = p.id 
    JOIN users m ON rv.medecin_id = m.id 
";

if ($filter) {
    $sql .= " WHERE rv.statut = :filter";
    $sql .= " ORDER BY rv.date_rdv DESC, rv.heure_rdv DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['filter' => $filter]);
} else {
    $sql .= " ORDER BY rv.date_rdv DESC, rv.heure_rdv DESC";
    $stmt = $conn->prepare($sql);
$stmt->execute();
}

$rendez_vous = $stmt->fetchAll();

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
    <title>Gestion des rendez-vous - Administrateur</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    <!-- DataTables Buttons CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .page-header h1 {
            color: #2c3e50;
            font-weight: 700;
            font-size: 2rem;
            margin: 0;
        }
        .filter-badges {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .filter-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        .filter-badge.active {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
        }
        .filter-badge:not(.active) {
            background: #ecf0f1;
            color: #2c3e50;
        }
        .filter-badge:not(.active):hover {
            background: #d5dbdb;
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
        .btn-action-delete {
            background-color: #e74c3c;
            color: white;
        }
        .btn-action-delete:hover {
            background-color: #c0392b;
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
        /* DataTables Styling */
        .dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter, .dataTables_wrapper .dataTables_info, .dataTables_wrapper .dataTables_paginate {
            margin-bottom: 1rem;
        }
        .dataTables_wrapper .dataTables_filter input {
            border-radius: 8px;
            border: 2px solid #e9ecef;
            padding: 0.5rem;
            font-size: 0.9rem;
        }
        .dataTables_wrapper .dataTables_filter input:focus {
            border-color: #1e3a5f;
            box-shadow: 0 0 0 3px rgba(30, 58, 95, 0.1);
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            padding: 0.5rem 1rem;
            margin: 0 0.25rem;
            border-radius: 6px;
            border: 1px solid #dee2e6;
            background: white;
            color: #6c757d;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #1e3a5f;
            color: white;
            border-color: #1e3a5f;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: #1e3a5f;
            color: white;
            border-color: #1e3a5f;
        }
        /* DataTables Buttons Styling */
        .dt-buttons {
            margin-bottom: 1rem;
        }
        .dt-button {
            border: none !important;
            border-radius: 5px !important;
            padding: 0.5rem 1rem !important;
            margin-right: 0.5rem !important;
            font-size: 0.9rem !important;
            font-weight: 500 !important;
            transition: all 0.3s ease !important;
        }
        .dt-button:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2) !important;
        }
        .buttons-copy {
            background-color: #007bff !important;
            color: white !important;
        }
        .buttons-copy:hover {
            background-color: #0056b3 !important;
        }
        .buttons-excel {
            background-color: #28a745 !important;
            color: white !important;
        }
        .buttons-excel:hover {
            background-color: #1e7e34 !important;
        }
        .buttons-pdf {
            background-color: #dc3545 !important;
            color: white !important;
        }
        .buttons-pdf:hover {
            background-color: #bd2130 !important;
        }
        .buttons-print {
            background-color: #6c757d !important;
            color: white !important;
        }
        .buttons-print:hover {
            background-color: #545b62 !important;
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
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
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
            <a href="/admin/dashboard.php">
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
            <a href="/admin/rendez_vous.php" class="active">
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
            <h4>Gestion des rendez-vous</h4>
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
                <div>
                    <h1><i class="bi bi-calendar-check me-2"></i>Liste des rendez-vous</h1>
                    <div class="filter-badges mt-3">
                        <a href="/admin/rendez_vous.php" class="filter-badge <?php echo !$filter ? 'active' : ''; ?>">
                            Tous
                        </a>
                        <a href="/admin/rendez_vous.php?filter=en_attente" class="filter-badge <?php echo $filter === 'en_attente' ? 'active' : ''; ?>">
                            En attente
                        </a>
                        <a href="/admin/rendez_vous.php?filter=confirme" class="filter-badge <?php echo $filter === 'confirme' ? 'active' : ''; ?>">
                            Confirmés
                        </a>
                        <a href="/admin/rendez_vous.php?filter=refuse" class="filter-badge <?php echo $filter === 'refuse' ? 'active' : ''; ?>">
                            Refusés
                        </a>
                    </div>
                </div>
        </div>
        
            <div class="table-container">
        <?php if (empty($rendez_vous)): ?>
                    <div class="empty-state">
                        <i class="bi bi-inbox"></i>
                        <h3>Aucun rendez-vous enregistré</h3>
                        <p>Les rendez-vous apparaîtront ici une fois créés</p>
                    </div>
        <?php else: ?>
                    <table id="dataTable" class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Heure</th>
                        <th>Patient</th>
                        <th>Médecin</th>
                        <th>Statut</th>
                        <th>Notes</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rendez_vous as $rdv): ?>
                        <tr>
                                    <td><strong>#<?php echo $rdv['id']; ?></strong></td>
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
                                        <div>
                                            <strong><?php echo escape($rdv['medecin_nom']); ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo escape($rdv['medecin_email']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo getStatusBadgeClass($rdv['statut']); ?>">
                                            <?php echo getStatusLabel($rdv['statut']); ?>
                                </span>
                            </td>
                            <td><?php echo escape($rdv['notes'] ?? '-'); ?></td>
                            <td>
                                        <a href="/admin/supprimer_rdv.php?id=<?php echo $rdv['id']; ?>" 
                                           class="btn-action btn-action-delete"
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce rendez-vous ?');">
                                            <i class="bi bi-trash"></i>
                                            Supprimer
                                        </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
        </div>
    </div>

    <!-- DataTables JS -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <!-- DataTables Buttons JS -->
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script>
        $(document).ready(function() {
            $('#dataTable').DataTable({
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.13.7/i18n/fr-FR.json"
                },
                "pageLength": 10,
                "responsive": true,
                "dom": 'Bfrtip',
                "buttons": [
                    'copy', 'excel', 'pdf', 'print'
                ]
            });
        });
    </script>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
</body>
</html>
