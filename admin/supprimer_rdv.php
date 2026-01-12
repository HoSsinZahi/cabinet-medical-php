<?php
require_once __DIR__ . '/../config/init.php';

// Vérifier l'authentification et le rôle
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: /auth/login.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$rdv_id = intval($_GET['id'] ?? 0);

// Supprimer le rendez-vous
$stmt = $conn->prepare("DELETE FROM rendez_vous WHERE id = ?");
$stmt->execute([$rdv_id]);

header('Location: /admin/rendez_vous.php');
exit();
?>

