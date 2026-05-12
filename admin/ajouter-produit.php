<?php
include("../config/database.php");
session_start();

// Vérifier admin connecté
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/connection.php");
    exit();
}

$message = "";
$type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nom         = trim($_POST['nom']);
    $description = trim($_POST['description']);
    $prix        = floatval($_POST['prix']);
    $stock       = intval($_POST['stock']);
    $id_categorie = intval($_POST['id_categorie']);

    $errors = [];

    // Vérifications
    if (empty($nom)) {
        $errors[] = "Le nom est obligatoire.";
    }

    if ($prix <= 0) {
        $errors[] = "Prix invalide.";
    }

    if ($stock < 0) {
        $errors[] = "Stock invalide.";
    }

    if ($id_categorie <= 0) {
        $errors[] = "Catégorie invalide.";
    }

    // Upload image
    $image_path = null;

    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {

        $dossier = "../img/";

        if (!is_dir($dossier)) {
            mkdir($dossier, 0777, true);
        }

        $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

        $extensions_autorisees = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($extension, $extensions_autorisees)) {
            $errors[] = "Format image non autorisé.";
        } else {

            $nouveau_nom = time() . "_" . uniqid() . "." . $extension;
            $destination = $dossier . $nouveau_nom;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
                $image_path = "img/" . $nouveau_nom;
            } else {
                $errors[] = "Erreur upload image.";
            }
        }

    } else {
        $errors[] = "Image obligatoire.";
    }

    // Insertion SQL
    if (empty($errors)) {

        try {

            $sql = "INSERT INTO produit(nom, description, prix, stock, image, id_categorie)
                    VALUES (?, ?, ?, ?, ?, ?)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $nom,
                $description,
                $prix,
                $stock,
                $image_path,
                $id_categorie
            ]);

            $message = "Produit ajouté avec succès.";
            $type = "success";

        } catch (PDOException $e) {
            $message = "Erreur SQL : " . $e->getMessage();
            $type = "error";
        }

    } else {
        $message = implode("<br>", $errors);
        $type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Ajouter Produit</title>
<style>
body{
    font-family: Arial;
    background:#111;
    color:white;
}
.container{
    width:500px;
    margin:auto;
    margin-top:40px;
    background:#222;
    padding:30px;
    border-radius:10px;
}
input, textarea, select{
    width:100%;
    padding:12px;
    margin-bottom:15px;
}
button{
    width:100%;
    padding:15px;
    background:#00bcd4;
    border:none;
    color:white;
    font-size:18px;
}
.success{
    background:green;
    padding:10px;
}
.error{
    background:red;
    padding:10px;
}
</style>
</head>
<body>

<div class="container">

<h2>Ajouter Produit</h2>

<?php if($message): ?>
<div class="<?= $type ?>">
    <?= $message ?>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">

<input type="text" name="nom" placeholder="Nom produit" required>

<textarea name="description" placeholder="Description"></textarea>

<input type="number" step="0.01" name="prix" placeholder="Prix" required>

<input type="number" name="stock" placeholder="Stock" required>

<input type="number" name="id_categorie" placeholder="ID Catégorie" required>

<input type="file" name="image" required>

<button type="submit">Ajouter Produit</button>

</form>

</div>

</body>
</html>