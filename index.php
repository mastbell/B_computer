<?php include("includes/header.php"); ?>
<?php include("config/database.php"); ?>


<h2>Liste des produits</h2>

<?php
$stmt = $pdo->query("SELECT * FROM produit");
while($produit = $stmt->fetch()) {
    echo "<div class>";
    echo "<h3>" . $produit['nom'] . "</h3>";

    echo "<img src='/B_computer" . $produit['image'] . "' alt='" . $produit['nom'] . "' style='width:200px;height:200px;'><br>";
    echo "<p>" . $produit['description'] . "</p>";
    echo "<p>" . $produit['prix'] . " FCFA</p>";
    echo "<a href='panier/ajouter.php?id=".$produit['id_produit']."'>Ajouter au panier</a>";
    echo "</div><hr>";
}
?>

<?php include("includes/footer.php"); ?> 