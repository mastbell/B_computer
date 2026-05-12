<?php session_start(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>B-Computer - Votre boutique informatique</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="site-header">
        <div class="header-container">
            <!-- Logo -->
            <div class="logo">
                <a href="/B_computer/index.php">
                    <span class="logo-icon">💻</span>
                    <span class="logo-text">B-Computer</span>
                </a>
            </div>

            <!-- Barre de recherche -->
            <div class="search-bar">
                <form action="/B_computer/index.php" method="GET">
                    <input type="text" name="search" placeholder="Rechercher un produit..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    <button type="submit"><i class="search-icon">🔍</i></button>
                </form>
            </div>

            <!-- Navigation et utilisateur -->
            <nav class="header-nav">
                <a href="/B_computer/index.php" class="nav-link">Accueil</a>
                <a href="/B_computer/panier/" class="nav-link">Panier</a>
                
                <?php if(isset($_SESSION['user_id'])): ?>
                    <span class="user-greeting">Bonjour, <?php echo htmlspecialchars($_SESSION['nom']); ?></span>
                    <a href="/B_computer/auth/deconnection.php" class="nav-link btn-logout">Déconnexion</a>

                    <?php if($_SESSION['role'] == 'admin'): ?>
                        <a href="/B_computer/admin/dashboard.php" class="nav-link btn-admin">Dashboard</a>
                    <?php endif; ?>

                <?php else: ?>
                    <a href="/B_computer/auth/connection.php" class="nav-link btn-login">Connexion</a>
                    <a href="/B_computer/auth/inscription.php" class="nav-link btn-register">Inscription</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="main-content">
