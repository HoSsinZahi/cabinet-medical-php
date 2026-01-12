<?php
require_once __DIR__ . '/../config/init.php';

// Vérifier l'authentification et le rôle
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: /auth/login.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$user_id = intval($_GET['id'] ?? 0);

// Ne pas permettre la suppression de soi-même
if ($user_id == $_SESSION['user_id']) {
    header('Location: /admin/utilisateurs.php');
    exit();
}

// Supprimer l'utilisateur (les rendez-vous seront supprimés en cascade)
$stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
$stmt->execute([$user_id]);

header('Location: /admin/utilisateurs.php');
exit();
?>

