<?php
require_once __DIR__ . '/../config/init.php';

// Vérifier l'authentification et le rôle
if (!isLoggedIn() || !hasRole('medecin')) {
    header('Location: /auth/login.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$rdv_id = intval($_GET['id'] ?? 0);

// Vérifier que le rendez-vous appartient au médecin
$stmt = $conn->prepare("SELECT * FROM rendez_vous WHERE id = ? AND medecin_id = ?");
$stmt->execute([$rdv_id, $_SESSION['user_id']]);
$rdv = $stmt->fetch();

if (!$rdv) {
    header('Location: /medecin/dashboard.php');
    exit();
}

// Accepter le rendez-vous
$stmt = $conn->prepare("UPDATE rendez_vous SET statut = 'accepte' WHERE id = ? AND medecin_id = ?");
$stmt->execute([$rdv_id, $_SESSION['user_id']]);

header('Location: /medecin/dashboard.php');
exit();
?>

