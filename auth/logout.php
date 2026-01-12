<?php
require_once __DIR__ . '/../config/init.php';

// Détruire la session
session_destroy();

// Rediriger vers la page de connexion
header('Location: /auth/login.php');
exit();
?>

