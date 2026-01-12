<?php
require_once __DIR__ . '/../config/init.php';

// Vérifier l'authentification et le rôle
if (!isLoggedIn() || !hasRole('admin')) {
    header('Location: /auth/login.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$patient_id = intval($_GET['id'] ?? 0);

// Vérifier que c'est bien un patient
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'patient'");
$stmt->execute([$patient_id]);

if ($stmt->fetch()) {
    // Supprimer le patient (les rendez-vous seront supprimés en cascade)
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'patient'");
    $stmt->execute([$patient_id]);
}

header('Location: /admin/patients.php');
exit();
?>

