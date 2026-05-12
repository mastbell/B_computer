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

include("config/database.php"); 

// Debug: Check connection
echo "<div style='background: yellow; padding: 10px; margin-bottom: 10px;'><strong>DEBUG:</strong> DB Connected: " . (isset($pdo) ? 'YES' : 'NO') . "</div>";

include("includes/header.php"); 
?>

<div style="max-width: 1200px; margin: 0 auto; padding: 20px;">

<h2>Liste des produits</h2>

<a href="ajouter-produit.php" style="display: inline-block; background: #4CAF50; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold; margin-bottom: 20px;">➕ Ajouter un produit</a>

<?php
try {
    $stmt = $pdo->query("SELECT * FROM produit");
    $rowcount = $stmt->rowCount();
    
    // Debug row count
    echo "<div style='background: lightblue; padding: 10px; margin-bottom: 10px;'><strong>DEBUG:</strong> Products found: " . $rowcount . "</div>";
    
    if ($rowcount === 0) {
        echo "<p>Aucun produit disponible. <a href='ajouter-produit.php'>Ajoutez le premier produit !</a></p>";
    } else {
    while($produit = $stmt->fetch()) {
        echo "<div style='border: 1px solid #ddd; padding: 20px; margin-bottom: 20px; border-radius: 8px; background: white;'>";
        echo "<h3>" . htmlspecialchars($produit['nom']) . "</h3>";
        if ($produit['image']) {
            echo "<img src='/B_computer" . htmlspecialchars($produit['image']) . "' alt='" . htmlspecialchars($produit['nom']) . "' style='max-width:200px; max-height:200px; border-radius: 5px;'>";
        }
        echo "<p><strong>Description:</strong> " . htmlspecialchars($produit['description']) . "</p>";
        echo "<p><strong>Prix:</strong> " . number_format($produit['prix'], 0) . " FCFA</p>";
        echo "</div>";
    }
}

    
} catch (PDOException $e) {
    echo "<div style='background: red; color: white; padding: 10px;'><strong>DB ERROR:</strong> " . $e->getMessage() . "</div>";
}
?>
</div>

<?php include("includes/footer.php"); ?>
