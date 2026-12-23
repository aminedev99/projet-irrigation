<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: signin.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bienvenue - ABH Errachidia</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(#d3e5ff, #ffffff);
            margin: 0;
            padding: 0;
        }

        header {
            background-color: #005aa7;
            color: white;
            padding: 20px;
            text-align: center;
        }

        .intro {
            max-width: 800px;
            margin: 50px auto;
            padding: 30px;
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }

        .intro h1 {
            color: #005aa7;
        }

        .intro p {
            font-size: 18px;
            line-height: 1.6;
        }

        .login-btn {
            display: inline-block;
            margin-top: 30px;
            padding: 12px 24px;
            background-color: #005aa7;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: background 0.3s ease;
        }

        .login-btn:hover {
            background-color: #003d73;
        }
    </style>
</head>
<body>
    <header>
        <h1>Agence du Bassin Hydraulique - Errachidia</h1>
    </header>

    <div class="intro">
        <h1>Bienvenue sur notre plateforme de gestion des projets d'irrigation</h1>
        <p>
            Cette application a été développée pour faciliter la gestion et le suivi des projets d'irrigation
            au sein de l'Agence du Bassin Hydraulique de la région Errachidia.
        </p>
        <p>
            Grâce à cet outil, les utilisateurs peuvent suivre les projets en temps réel, gérer les données,
            et assurer un meilleur contrôle de l'avancement des travaux.
        </p>

        <a href="signin.php" class="login-btn">Se connecter</a>
    </div>
</body>
</html>
