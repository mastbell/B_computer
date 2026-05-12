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

$page_title = "Gérer les Utilisateurs";

// Traitement de la mise à jour du rôle
if (isset($_POST['update_role'])) {
    $user_id = $_POST['user_id'];
    $new_role = $_POST['role'];
    
    // Empêcher de se retirer soi-même les droits admin
    if ($user_id == $_SESSION['user_id'] && $new_role !== 'admin') {
        $_SESSION['error'] = "Vous ne pouvez pas retirer vos propres droits d'administrateur.";
    } else {
        $stmt = $pdo->prepare("UPDATE utilisateur SET role = ? WHERE id_utilisateur = ?");
        $stmt->execute([$new_role, $user_id]);
        $_SESSION['success'] = "Rôle de l'utilisateur #$user_id mis à jour.";
    }
    header("Location: utilisateurs.php");
    exit();
}

// Traitement de la suppression d'utilisateur
if (isset($_POST['delete_user'])) {
    $user_id = $_POST['user_id'];
    
    // Empêcher de se supprimer soi-même
    if ($user_id == $_SESSION['user_id']) {
        $_SESSION['error'] = "Vous ne pouvez pas supprimer votre propre compte.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM utilisateur WHERE id_utilisateur = ?");
        $stmt->execute([$user_id]);
        $_SESSION['success'] = "Utilisateur #$user_id supprimé.";
    }
    header("Location: utilisateurs.php");
    exit();
}

// Récupérer tous les utilisateurs
$stmt = $pdo->query("SELECT * FROM utilisateur ORDER BY id_utilisateur DESC");
$utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
        
        /* Role badges */
        .role {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .role-admin { background: #ffa502; color: #1a1a2e; }
        .role-client { background: #00d4ff; color: #1a1a2e; }
        
        /* Formulaire */
        .action-form {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .action-form select {
            padding: 8px 12px;
            border: 1px solid #00d4ff;
            border-radius: 5px;
            background: #16213e;
            color: #fff;
            font-size: 14px;
        }
        
        .action-form button {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
            width: auto;
        }
        
        .btn-update {
            background: #00d4ff;
            color: #1a1a2e;
        }
        
        .btn-update:hover {
            background: #00b8e6;
        }
        
        .btn-delete {
            background: #ff4757;
            color: #fff;
        }
        
        .btn-delete:hover {
            background: #ff3344;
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
        
        /* Stats */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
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
        <div class="admin-container">
            <!-- En-tête -->
            <div class="admin-header">
                <div>
                    <h1>👥 Gestion des Utilisateurs</h1>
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
            
            <!-- Statistiques -->
            <div class="stats-row">
                <?php
                $total_users = count($utilisateurs);
                $total_admins = count(array_filter($utilisateurs, function($u) { return $u['role'] === 'admin'; }));
                $total_clients = count(array_filter($utilisateurs, function($u) { return $u['role'] === 'client'; }));
                ?>
                <div class="stat-box">
                    <div class="stat-number"><?= $total_users ?></div>
                    <div class="stat-label">Total Utilisateurs</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?= $total_admins ?></div>
                    <div class="stat-label">Administrateurs</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?= $total_clients ?></div>
                    <div class="stat-label">Clients</div>
                </div>
            </div>
            
            <!-- Tableau des utilisateurs -->
            <div class="table-container">
                <?php if(count($utilisateurs) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Prénom</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Date inscription</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($utilisateurs as $user): ?>
                                <tr>
                                    <td>#<?= $user['id_utilisateur'] ?></td>
                                    <td><?= htmlspecialchars($user['nom']) ?></td>
                                    <td><?= htmlspecialchars($user['prenom']) ?></td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td>
                                        <span class="role role-<?= $user['role'] ?>">
                                            <?= htmlspecialchars($user['role']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($user['date_inscription'])) ?></td>
                                    <td>
                                        <form method="POST" class="action-form">
                                            <input type="hidden" name="user_id" value="<?= $user['id_utilisateur'] ?>">
                                            <select name="role">
                                                <option value="client" <?= $user['role'] == 'client' ? 'selected' : '' ?>>Client</option>
                                                <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                                            </select>
                                            <button type="submit" name="update_role" class="btn-update">✓</button>
                                        </form>
                                        <?php if($user['id_utilisateur'] != $_SESSION['user_id']): ?>
                                            <form method="POST" class="action-form" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                                <input type="hidden" name="user_id" value="<?= $user['id_utilisateur'] ?>">
                                                <button type="submit" name="delete_user" class="btn-delete">🗑</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <span>👥</span>
                        <p>Aucun utilisateur trouvé.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php include("../includes/footer.php"); ?>
</body>
</html>

