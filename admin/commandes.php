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

// Connexion à la base de données
include("../config/database.php");

$page_title = "Gérer les Commandes";

// Traitement de la mise à jour du statut
if (isset($_POST['update_status'])) {
    $commande_id = $_POST['commande_id'];
    $new_status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE commande SET statut = ? WHERE id_commande = ?");
    $stmt->execute([$new_status, $commande_id]);
    
    $_SESSION['success'] = "Statut de la commande #$commande_id mis à jour.";
    header("Location: commandes.php");
    exit();
}

// Récupérer toutes les commandes avec les infos client
$query = "
    SELECT c.*, u.nom, u.email 
    FROM commande c 
    LEFT JOIN utilisateur u ON c.id_client = u.id_utilisateur 
    ORDER BY c.date_commande DESC
";
$stmt = $pdo->query($query);
$commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - B-Computer</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #00d4ff;
        }
        
        .admin-header h1 {
            color: #00d4ff;
            font-size: 28px;
            margin: 0;
        }
        
        .back-link {
            color: #00d4ff;
            text-decoration: none;
            padding: 10px 20px;
            border: 1px solid #00d4ff;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .back-link:hover {
            background: #00d4ff;
            color: #1a1a2e;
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
        
        .admin-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        /* Messages */
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Table Styles */
        .table-container {
            background: #1a1a2e;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #16213e;
            color: #00d4ff;
            padding: 15px;
            text-align: left;
            font-weight: bold;
        }
        
        td {
            padding: 15px;
            color: #ccc;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        tr:hover td {
            background: rgba(0,212,255,0.05);
        }
        
        /* Statut badges */
        .status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-en_attente { background: #fff3cd; color: #856404; }
        .status-confirmee { background: #cce5ff; color: #004085; }
        .status-expediee { background: #d4edda; color: #155724; }
        .status-livree { background: #28a745; color: #fff; }
        .status-annulee { background: #f8d7da; color: #721c24; }
        
        /* Formulaire de mise à jour */
        .status-form {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .status-form select {
            padding: 8px 12px;
            border: 1px solid #00d4ff;
            border-radius: 5px;
            background: #16213e;
            color: #fff;
            font-size: 14px;
        }
        
        .status-form button {
            padding: 8px 15px;
            background: #00d4ff;
            color: #1a1a2e;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
            width: auto;
        }
        
        .status-form button:hover {
            background: #00b8e6;
        }
        
        .total {
            font-weight: bold;
            color: #00d4ff;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px;
            color: #ccc;
        }
        
        .empty-state span {
            font-size: 50px;
            display: block;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <?php include("../includes/header.php"); ?>

    <main class="main-content">
        <div class="admin-container">
            <!-- En-tête -->
            <div class="admin-header">
                <div>
                    <h1>🛒 Gestion des Commandes</h1>
                    <a href="dashboard.php" class="back-link">← Retour au Dashboard</a>
                </div>
                <div class="admin-info">
                    <span style="color: #fff;">Bienvenue, <strong><?= htmlspecialchars($_SESSION['nom']) ?></strong></span>
                    <a href="../auth/deconnection.php" class="btn-deconnexion">Déconnexion</a>
                </div>
            </div>
            
            <!-- Messages -->
            <?php if(isset($_SESSION['success'])): ?>
                <div class="message success"><?= htmlspecialchars($_SESSION['success']) ?></div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            
            <?php if(isset($_SESSION['error'])): ?>
                <div class="message error"><?= htmlspecialchars($_SESSION['error']) ?></div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            
            <!-- Tableau des commandes -->
            <div class="table-container">
                <?php if(count($commandes) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Client</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($commandes as $cmd): ?>
                                <tr>
                                    <td>#<?= $cmd['id_commande'] ?></td>
                                    <td>
                                        <?= htmlspecialchars($cmd['prenom'] . ' ' . $cmd['nom']) ?><br>
                                        <small style="color: #888;"><?= htmlspecialchars($cmd['email']) ?></small>
                                    </td>
                                    <td><?= date('d/m/Y H:i', strtotime($cmd['date_commande'])) ?></td>
                                    <td class="total"><?= number_format($cmd['total'], 0, ',', ' ') ?> FCF</td>
                                    <td>
                                        <span class="status status-<?= $cmd['statut'] ?>">
                                            <?= htmlspecialchars($cmd['statut']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" class="status-form">
                                            <input type="hidden" name="commande_id" value="<?= $cmd['id_commande'] ?>">
                                            <select name="status">
                                                <option value="en_attente" <?= $cmd['statut'] == 'en_attente' ? 'selected' : '' ?>>En attente</option>
                                                <option value="confirmee" <?= $cmd['statut'] == 'confirmee' ? 'selected' : '' ?>>Confirmée</option>
                                                <option value="expediee" <?= $cmd['statut'] == 'expediee' ? 'selected' : '' ?>>Expédiée</option>
                                                <option value="livree" <?= $cmd['statut'] == 'livree' ? 'selected' : '' ?>>Livrée</option>
                                                <option value="annulee" <?= $cmd['statut'] == 'annulee' ? 'selected' : '' ?>>Annulée</option>
                                            </select>
                                            <button type="submit" name="update_status">✓</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <span>🛒</span>
                        <p>Aucune commande trouvée.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php include("../includes/footer.php"); ?>
</body>
</html>

