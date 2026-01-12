<?php
require_once __DIR__ . '/../config/init.php';

// Vérifier l'authentification et le rôle
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: /auth/login.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$medecin_id = intval($_GET['id'] ?? 0);

// Vérifier que c'est bien un médecin
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'medecin'");
$stmt->execute([$medecin_id]);

if ($stmt->fetch()) {
    // Supprimer le médecin (les rendez-vous seront supprimés en cascade)
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'medecin'");
    $stmt->execute([$medecin_id]);
}

header('Location: /admin/medecins.php');
exit();
?>

