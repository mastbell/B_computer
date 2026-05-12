<?php
session_start();
include("../config/database.php");

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (isset($_POST['inscription'])) {

    // Verify CSRF token
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['error'] = "Token de sécurité invalide.";
        header("Location: inscription.php");
        exit();
    }

    $nom = htmlspecialchars($_POST['nom']);
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    $telephone = htmlspecialchars($_POST['telephone']);
    $adresse = htmlspecialchars($_POST['adresse']);
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Adresse email invalide.";
        header("Location: inscription.php");
        exit();
    }
    
    // Check if passwords match
    if ($password !== $confirmPassword) {
        $_SESSION['error'] = "Les mots de passe ne correspondent pas.";
        header("Location: inscription.php");
        exit();
    }
    
    // Validate password strength
    $passwordErrors = [];
    if (strlen($password) < 8) {
        $passwordErrors[] = "Le mot de passe doit contenir au moins 8 caractères.";
    }
    if (!preg_match("/[A-Z]/", $password)) {
        $passwordErrors[] = "Le mot de passe doit contenir au moins une majuscule.";
    }
    if (!preg_match("/[a-z]/", $password)) {
        $passwordErrors[] = "Le mot de passe doit contenir au moins une minuscule.";
    }
    if (!preg_match("/[0-9]/", $password)) {
        $passwordErrors[] = "Le mot de passe doit contenir au moins un chiffre.";
    }
    
    if (!empty($passwordErrors)) {
        $_SESSION['error'] = implode("<br>", $passwordErrors);
        header("Location: inscription.php");
        exit();
    }
    
    // Check if email already exists
    $checkStmt = $pdo->prepare("SELECT id_utilisateur FROM utilisateur WHERE email = ?");
    $checkStmt->execute([$email]);
    if ($checkStmt->fetch()) {
        $_SESSION['error'] = "Cette adresse email est déjà utilisée.";
        header("Location: inscription.php");
        exit();
    }
    
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO utilisateur (nom, email, mot_de_passe, telephone, adresse, role)
                           VALUES (?, ?, ?, ?, ?, 'client')");
    $stmt->execute([$nom, $email, $hashedPassword, $telephone, $adresse]);

    $_SESSION['success'] = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
    header("Location: connection.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - B_Computer</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        
        .auth-container {
            max-width: 450px;
            margin: 50px auto;
            padding: 30px;
            background: #f9f9f9;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .auth-container h1 {
            text-align: center;
            color: #333;
            margin-bottom: 20px;
            font-size: 24px;
        }
        .auth-container p {
            text-align: center;
            color: #666;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: 500;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
            font-size: 14px;
        }
        .form-group input:focus {
            outline: none;
            border-color: #4CAF50;
        }
        .btn-submit {
            width: 100%;
            background: #4CAF50;
            color: white;
            padding: 14px 24px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            transition: background 0.3s;
        }
        .btn-submit:hover {
            background: #45a049;
        }
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .links {
            margin-top: 20px;
            text-align: center;
        }
        .links a {
            color: #4CAF50;
            text-decoration: none;
            font-size: 14px;
        }
        .links a:hover {
            text-decoration: underline;
        }
        .obligatoir {
            color: red;
        }
        .password-requirements {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }*/
    </style>
</head>
<body>
    <?php include("../includes/header.php"); ?>

    <main>
        <div class="auth-container">
            <h1>Inscription</h1>
            
            <?php
            // Display error message if set
            if(isset($_SESSION['error'])) {
                echo '<div class="message error">' . htmlspecialchars($_SESSION['error']) . '</div>';
                unset($_SESSION['error']);
            }
            ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <label for="nom">Nom complet <span class="obligatoir">*</span></label>
                    <input type="text" name="nom" placeholder="Votre nom" required maxlength="100">
                </div>
                
                <div class="form-group">
                    <label for="email">Adresse email <span class="obligatoir">*</span></label>
                    <input type="email" name="email" placeholder="votre@email.com" required maxlength="255">
                </div>
                
                <div class="form-group">
                    <label for="password">Mot de passe <span class="obligatoir">*</span></label>
                    <input type="password" name="password" placeholder="Mot de passe" required minlength="8" maxlength="72">
                    <div class="password-requirements">
                        Minimum 8 caractères, 1 majuscule, 1 minuscule, 1 chiffre
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirmer le mot de passe <span class="obligatoir">*</span></label>
                    <input type="password" name="confirm_password" placeholder="Confirmer le mot de passe" required minlength="8" maxlength="72">
                </div>
                
                <div class="form-group">
                    <label for="telephone">Téléphone</label>
                    <input type="tel" name="telephone" placeholder="Numéro de téléphone" maxlength="20">
                </div>
                
                <div class="form-group">
                    <label for="adresse">Adresse</label>
                    <input type="text" name="adresse" placeholder="Votre adresse" maxlength="255">
                </div>
                
                <button type="submit" name="inscription" class="btn-submit">S'inscrire</button>
            </form>
            
            <div class="links">
                <p>Déjà un compte ? <a href="connection.php">Se connecter</a></p>
            </div>
        </div>
    </main>

</body>
</html>
