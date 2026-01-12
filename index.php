<?php
/**
 * Page d'accueil - Redirection selon l'état de connexion
 */
require_once __DIR__ . '/config/init.php';

if (isLoggedIn()) {
    // Rediriger vers le tableau de bord selon le rôle
    redirectByRole();
} else {
    // Rediriger vers la page de connexion
    header('Location: ' . url('auth/login.php'));
    exit();
}
?>