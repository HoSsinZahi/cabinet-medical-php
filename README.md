# Système de Gestion de Rendez-Vous Médicaux

Application web pour la gestion des rendez-vous médicaux développée en PHP avec MySQL.

## 📋 Description

Ce projet permet de gérer les rendez-vous médicaux entre patients et médecins, avec un système d'administration complet. Il comprend trois types d'utilisateurs : Administrateur, Médecin et Patient.

## 🚀 Installation

### Prérequis

- XAMPP (Apache, MySQL, PHP 8+)
- Navigateur web moderne

### Étapes d'installation

1. **Cloner ou copier le projet** dans le dossier `htdocs` de XAMPP :
   ```
   C:\xampp\htdocs\PROJET TOUMI BACK AND
   ```

2. **Créer la base de données** :
   - Ouvrir phpMyAdmin (http://localhost/phpmyadmin)
   - Importer le fichier `database/schema.sql`
   - Ou exécuter manuellement les commandes SQL du fichier

3. **Configurer la base de données** (si nécessaire) :
   - Modifier `config/database.php` si vos paramètres MySQL sont différents
   - Par défaut : host='localhost', db_name='gestion_rdv_medical', username='root', password=''

4. **Démarrer les services** :
   - Démarrer Apache et MySQL dans XAMPP

5. **Accéder à l'application** :
   - Ouvrir : `http://localhost/PROJET%20TOUMI%20BACK%20AND/`

## 👥 Comptes par défaut

### Administrateur
- **Email** : admin@example.com
- **Mot de passe** : admin123

## 🔐 Rôles et fonctionnalités

### 👨‍⚕️ Patient
- Créer un compte
- Se connecter
- Consulter la liste des médecins
- Réserver un rendez-vous
- Modifier un rendez-vous
- Annuler un rendez-vous
- Consulter l'historique de ses rendez-vous

### 👨‍⚕️ Médecin
- Se connecter
- Consulter ses rendez-vous
- Accepter ou refuser un rendez-vous
- Modifier le statut d'un rendez-vous

### 👨‍💼 Administrateur
- Ajouter / modifier / supprimer un médecin
- Gérer les patients
- Consulter tous les rendez-vous
- Supprimer un rendez-vous
- Gérer les comptes utilisateurs

## 🗂️ Structure du projet

```
/project
│── /config
│   ├── database.php      # Configuration de la base de données
│   └── init.php          # Initialisation (sessions, fonctions)
│── /auth
│   ├── login.php         # Page de connexion
│   ├── register.php      # Page d'inscription
│   └── logout.php        # Déconnexion
│── /admin
│   ├── dashboard.php     # Tableau de bord admin
│   ├── medecins.php     # Liste des médecins
│   ├── ajouter_medecin.php
│   ├── modifier_medecin.php
│   ├── supprimer_medecin.php
│   ├── patients.php      # Liste des patients
│   ├── supprimer_patient.php
│   ├── rendez_vous.php  # Liste de tous les RDV
│   ├── supprimer_rdv.php
│   └── utilisateurs.php # Gestion des utilisateurs
│── /medecin
│   ├── dashboard.php    # Tableau de bord médecin
│   ├── accepter_rdv.php
│   ├── refuser_rdv.php
│   └── modifier_statut.php
│── /patient
│   ├── dashboard.php    # Tableau de bord patient
│   ├── reserver.php     # Réserver un RDV
│   ├── modifier_rdv.php
│   ├── annuler_rdv.php
│   └── liste_medecins.php
│── /includes
│   └── header.php       # En-tête commun
│── /assets
│   └── /css
│       └── style.css    # Styles CSS
│── /database
│   └── schema.sql       # Schéma de la base de données
│── index.php            # Point d'entrée
│── .htaccess           # Configuration Apache
└── README.md           # Documentation
```

## 🗄️ Base de données

### Table `users`
- `id` : Identifiant unique
- `nom` : Nom complet
- `email` : Email (unique)
- `password` : Mot de passe hashé
- `role` : Rôle (admin, medecin, patient)
- `created_at` : Date de création

### Table `rendez_vous`
- `id` : Identifiant unique
- `patient_id` : ID du patient (FK)
- `medecin_id` : ID du médecin (FK)
- `date_rdv` : Date du rendez-vous
- `heure_rdv` : Heure du rendez-vous
- `statut` : Statut (en_attente, accepte, refuse, termine, annule)
- `notes` : Notes optionnelles
- `created_at` : Date de création
- `updated_at` : Date de mise à jour

## 🔒 Sécurité

- **Hashage des mots de passe** : Utilisation de `password_hash()` et `password_verify()`
- **Requêtes préparées** : Protection contre les injections SQL avec PDO
- **Gestion des sessions** : Vérification de l'authentification et des rôles
- **Validation des données** : Vérification des entrées utilisateur
- **Protection CSRF** : (À implémenter si nécessaire)

## 🛠️ Technologies utilisées

- **Back-End** : PHP 8, PDO
- **Base de données** : MySQL
- **Front-End** : HTML5, CSS3
- **Serveur** : Apache (XAMPP)

## 📝 Notes

- Les mots de passe doivent contenir au moins 6 caractères
- Les rendez-vous ne peuvent pas être réservés dans le passé
- Un médecin ne peut pas avoir deux rendez-vous au même créneau horaire
- Les rendez-vous sont supprimés en cascade lors de la suppression d'un utilisateur

## 👨‍💻 Développement

Pour contribuer au projet :
1. Respecter la structure MVC simplifiée
2. Commenter le code
3. Utiliser des requêtes préparées
4. Valider toutes les entrées utilisateur

## 📄 Licence

Ce projet est développé dans le cadre d'un projet éducatif.

