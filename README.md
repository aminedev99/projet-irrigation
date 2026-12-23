# Gestion des projets d'irrigation

Application web de gestion et de suivi de projets d'irrigation, réalisée comme projet test pour une agence. Après connexion, l'utilisateur gère ses propres projets et suit leurs volumes d'eau depuis un tableau de bord.

## Fonctionnalités
- Page d'accueil, connexion et déconnexion
- Ajout, modification et suppression de projets
- Trois types d'irrigation : goutte à goutte, aspersion, submersion
- Saisie des points de coordonnées à la création d'un projet
- Tableau de bord : statistiques et graphiques (évolution mensuelle, répartition par type)
- Recherche instantanée et export CSV

## Technologies
| Partie | Outils |
|---|---|
| Back-end | PHP (PDO, sessions) |
| Base de données | MariaDB / MySQL |
| Front-end | HTML, CSS, JavaScript, Tailwind CSS |
| Bibliothèques | Chart.js, Font Awesome |
| Environnement | XAMPP |

## Sécurité
- Mots de passe hachés avec bcrypt (`password_verify`)
- Requêtes préparées PDO
- Pages de gestion réservées aux utilisateurs connectés

## Installation
1. Installer [XAMPP](https://www.apachefriends.org/).
2. Placer le dossier `projet-irrigation` dans `htdocs`.
3. Démarrer **Apache** et **MySQL**.
4. Dans phpMyAdmin, importer `database/login_db.sql`.
5. Ouvrir http://localhost/projet-irrigation/introduction.php

Une connexion internet est nécessaire (bibliothèques chargées par CDN).

La configuration de la base se trouve dans `config.php` (par défaut : utilisateur `root`, sans mot de passe).

## Connexion
Cliquer sur **Se connecter**, puis saisir le compte de démonstration :

| Email | Mot de passe |
|---|---|
| `test@example.com` | `admin` |

Ce compte est destiné uniquement aux tests en local.
