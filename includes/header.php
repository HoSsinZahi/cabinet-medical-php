<header class="main-header">
    <div class="header-content">
        <h1 class="logo">Gestion RDV Médicaux</h1>
        <nav class="main-nav">
            <span class="user-info"><?php echo escape($_SESSION['nom']); ?> (<?php echo escape($_SESSION['role']); ?>)</span>
            <a href="<?php echo url('auth/logout.php'); ?>" class="btn btn-small btn-danger">Déconnexion</a>
        </nav>
    </div>
    
    <?php if (hasRole('admin')): ?>
        <nav class="role-nav">
            <a href="<?php echo url('admin/dashboard.php'); ?>">Tableau de bord</a>
            <a href="<?php echo url('admin/medecins.php'); ?>">Médecins</a>
            <a href="<?php echo url('admin/patients.php'); ?>">Patients</a>
            <a href="<?php echo url('admin/rendez_vous.php'); ?>">Rendez-vous</a>
            <a href="<?php echo url('admin/utilisateurs.php'); ?>">Utilisateurs</a>
        </nav>
    <?php elseif (hasRole('medecin')): ?>
        <nav class="role-nav">
            <a href="<?php echo url('medecin/dashboard.php'); ?>">Mes rendez-vous</a>
        </nav>
    <?php elseif (hasRole('patient')): ?>
        <nav class="role-nav">
            <a href="<?php echo url('patient/dashboard.php'); ?>">Tableau de bord</a>
            <a href="<?php echo url('patient/liste_medecins.php'); ?>">Liste des médecins</a>
            <a href="<?php echo url('patient/reserver.php'); ?>">Réserver un rendez-vous</a>
        </nav>
    <?php endif; ?>
</header>

