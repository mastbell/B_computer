<?php
session_start();

// Vérifier si l'utilisateur est connecté et est admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = "Accès refusé. Vous devez être administrateur.";
    header("Location: ../auth/connection.php");
    exit();
}

// Vérifier le timeout de session (30 minutes d'inactivité)
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
    session_unset();
    session_destroy();
    header("Location: ../auth/connection.php?timeout=1");
    exit();
}
$_SESSION['last_activity'] = time();

$page_title = "Dashboard Administrateur";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - B-Computer</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        /* Dashboard Styles */
        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid #00d4ff;
        }
        
        .dashboard-header h1 {
            color: #00d4ff;
            font-size: 28px;
            margin: 0;
        }
        
        .admin-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .admin-name {
            color: #fff;
            font-size: 16px;
        }
        
        .btn-deconnexion {
            background: #ff4757;
            color: #fff;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            transition: background 0.3s;
        }
        
        .btn-deconnexion:hover {
            background: #ff3344;
        }
        
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }
        
        .dashboard-card {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            border-radius: 15px;
            padding: 40px 30px;
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
            border: 1px solid rgba(0,212,255,0.1);
        }
        
        .dashboard-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 8px 25px rgba(0,212,255,0.2);
            border-color: #00d4ff;
        }
        
        .card-icon {
            font-size: 60px;
            margin-bottom: 20px;
            display: block;
        }
        
        .card-title {
            color: #fff;
            font-size: 22px;
            font-weight: bold;
            margin-bottom: 15px;
        }
        
        .card-description {
            color: #ccc;
            font-size: 14px;
            margin-bottom: 25px;
            line-height: 1.6;
        }
        
        .card-btn {
            display: inline-block;
            background: #00d4ff;
            color: #1a1a2e;
            padding: 12px 30px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }
        
        .card-btn:hover {
            background: #00b8e6;
            transform: scale(1.05);
        }
        
        .card-produits { border-top: 4px solid #4CAF50; }
        .card-commandes { border-top: 4px solid #ffa502; }
        .card-utilisateurs { border-top: 4px solid #ff4757; }
        
        .welcome-message {
            background: rgba(0,212,255,0.1);
            border-left: 4px solid #00d4ff;
            padding: 15px 20px;
            margin-bottom: 30px;
            border-radius: 0 5px 5px 0;
        }
        
        .welcome-message p {
            margin: 0;
            color: #fff;
            font-size: 16px;
        }
        
        /* Stats mini */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-box {
            background: #16213e;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid rgba(0,212,255,0.2);
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #00d4ff;
        }
        
        .stat-label {
            color: #ccc;
            font-size: 14px;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <?php include("../includes/header.php"); ?>

    <main class="main-content">
        <div class="dashboard-container">
            <!-- En-tête du dashboard -->
            <div class="dashboard-header">
                <h1>📊 Dashboard Administrateur</h1>
                <div class="admin-info">
                    <span class="admin-name">Bienvenue, <strong><?= htmlspecialchars($_SESSION['nom']) ?></strong></span>
                    <a href="../auth/deconnection.php" class="btn-deconnexion">Déconnexion</a>
                </div>
            </div>
            
            <!-- Message de bienvenue -->
            <div class="welcome-message">
                <p>👋 Vous êtes connecté en tant qu'administrateur. Gérez votre boutique depuis ce tableau de bord.</p>
            </div>
            
            <!-- Cartes de navigation -->
            <div class="dashboard-cards">
                <!-- Gérer Produits -->
                <div class="dashboard-card card-produits">
                    <span class="card-icon">📦</span>
                    <h2 class="card-title">Gérer Produits</h2>
                    <p class="card-description">Ajoutez, modifiez ou supprimez des produits dans votre catalogue. Gérez les stocks et les catégories.</p>
                    <a href="produits.php" class="card-btn">Accéder</a>
                </div>
                
                <!-- Gérer Commandes -->
                <div class="dashboard-card card-commandes">
                    <span class="card-icon">🛒</span>
                    <h2 class="card-title">Gérer Commandes</h2>
                    <p class="card-description">Suivez et traitez les commandes des clients. Mettez à jour le statut des commandes.</p>
                    <a href="commandes.php" class="card-btn">Accéder</a>
                </div>
                
                <!-- Gérer Utilisateurs -->
                <div class="dashboard-card card-utilisateurs">
                    <span class="card-icon">👥</span>
                    <h2 class="card-title">Gérer Utilisateurs</h2>
                    <p class="card-description">Gérez les comptes utilisateurs. Accordez des droits d'administration ou désactivez des comptes.</p>
                    <a href="utilisateurs.php" class="card-btn">Accéder</a>
                </div>
            </div>
        </div>
    </main>

    <?php include("../includes/footer.php"); ?>
</body>
</html>

