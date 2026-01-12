<?php
/**
 * Fichier d'initialisation
 * Gestion des sessions et inclusion des fichiers nécessaires
 */
session_start();

// Définir le chemin de base du projet (ajuster selon votre configuration XAMPP)
// Détection automatique du chemin de base
$document_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
$script_file = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME']);
$project_dir = str_replace('\\', '/', dirname(__DIR__));

// Calculer le chemin relatif du projet depuis la racine du serveur web
$base_path = str_replace($document_root, '', $project_dir);
$base_path = str_replace('\\', '/', $base_path);
if ($base_path && $base_path !== '/') {
    $base_path = rtrim($base_path, '/') . '/';
} else {
    $base_path = '';
}
define('BASE_PATH', $base_path);

// Inclusion de la configuration de la base de données
require_once __DIR__ . '/database.php';

/**
 * Fonction pour vérifier si l'utilisateur est connecté
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Fonction pour vérifier le rôle de l'utilisateur
 */
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Fonction pour rediriger selon le rôle
 */
function redirectByRole() {
    if (!isLoggedIn()) {
        header('Location: /auth/login.php');
        exit();
    }
    
    $role = $_SESSION['role'];
    switch($role) {
        case 'admin':
            header('Location: /admin/dashboard.php');
            break;
        case 'medecin':
            header('Location: /medecin/dashboard.php');
            break;
        case 'patient':
            header('Location: /patient/dashboard.php');
            break;
        default:
            header('Location: /auth/login.php');
    }
    exit();
}

/**
 * Fonction pour sécuriser les sorties
 */
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Fonction pour générer une URL avec le chemin de base
 */
function url($path = '') {
    // Enlever le slash initial si présent
    $path = ltrim($path, '/');
    return BASE_PATH . $path;
}

/**
 * Fonction pour obtenir le chemin relatif depuis un fichier
 */
function relativePath($target_path) {
    // Enlever le slash initial si présent
    $target_path = ltrim($target_path, '/');
    return BASE_PATH . $target_path;
}
?>

