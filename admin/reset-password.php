<?php
session_start();
include("../config/database.php");

$message = "";
$error = "";

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_GET['token']) || empty($_GET['token'])) {
    $_SESSION['error'] = "Token de réinitialisation invalide.";
    header("Location: forgot-password.php");
    exit();
}

$token = $_GET['token'];

// Verify token
$stmt = $pdo->prepare("SELECT pr.id_utilisateur, pr.expires_at, u.email 
                        FROM password_reset pr 
                        JOIN utilisateur u ON pr.id_utilisateur = u.id_utilisateur 
                        WHERE pr.token = ? AND u.role = 'admin'");
$stmt->execute([$token]);
$resetRequest = $stmt->fetch();

if (!$resetRequest) {
    $_SESSION['error'] = "Token de réinitialisation invalide ou expiré.";
    header("Location: forgot-password.php");
    exit();
}

// Check if token is expired
if (strtotime($resetRequest['expires_at']) < time()) {
    // Delete expired token
    $deleteStmt = $pdo->prepare("DELETE FROM password_reset WHERE token = ?");
    $deleteStmt->execute([$token]);
    
    $_SESSION['error'] = "Le lien de réinitialisation a expiré.";
    header("Location: forgot-password.php");
    exit();
}

if (isset($_POST['reset_password'])) {
    // Verify CSRF token
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['error'] = "Token de sécurité invalide.";
        header("Location: reset-password.php?token=" . $token);
        exit();
    }
    
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];
    
    // Validate password strength
    $passwordErrors = [];
    
    if (strlen($newPassword) < 8) {
        $passwordErrors[] = "Le mot de passe doit contenir au moins 8 caractères.";
    }
    if (!preg_match("/[A-Z]/", $newPassword)) {
        $passwordErrors[] = "Le mot de passe doit contenir au moins une majuscule.";
    }
    if (!preg_match("/[a-z]/", $newPassword)) {
        $passwordErrors[] = "Le mot de passe doit contenir au moins une minuscule.";
    }
    if (!preg_match("/[0-9]/", $newPassword)) {
        $passwordErrors[] = "Le mot de passe doit contenir au moins un chiffre.";
    }
    if (!preg_match("/[^A-Za-z0-9]/", $newPassword)) {
        $passwordErrors[] = "Le mot de passe doit contenir au moins un caractère spécial.";
    }
    
    if (!empty($passwordErrors)) {
        foreach ($passwordErrors as $err) {
            $_SESSION['error'] = $err;
        }
        header("Location: reset-password.php?token=" . $token);
        exit();
    }
    
    // Check if passwords match
    if ($newPassword !== $confirmPassword) {
        $_SESSION['error'] = "Les mots de passe ne correspondent pas.";
        header("Location: reset-password.php?token=" . $token);
        exit();
    }
    
    // Hash the new password
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    
    // Update password in database
    $updateStmt = $pdo->prepare("UPDATE utilisateur SET mot_de_passe = ? WHERE id_utilisateur = ?");
    $updateStmt->execute([$hashedPassword, $resetRequest['id_utilisateur']]);
    
    // Delete used token
    $deleteStmt = $pdo->prepare("DELETE FROM password_reset WHERE token = ?");
    $deleteStmt->execute([$token]);
    
    // Log the password change (in production, log to file)
    error_log("Password reset completed for admin: " . $resetRequest['email']);
    
    $message = "Mot de passe réinitialisé avec succès! <a href='connection-admin.php'>Se connecter</a>";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialiser le mot de passe - Administrateur</title>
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
        .requirements {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
            background: #fff;
            padding: 10px;
            border-radius: 4px;
            border: 1px solid #ddd;
        }
        .requirements li {
            margin-bottom: 3px;
        }
    </style>
</head>
<body>
    <?php include("../includes/header.php"); ?>

    <main>
        <div class="auth-container">
            <h1>Nouveau mot de passe</h1>
            
            <?php if(isset($_SESSION['error'])): ?>
                <div class="message error">
                    <?= htmlspecialchars($_SESSION['error']) ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <?php if($message): ?>
                <div class="message success">
                    <?= $message ?>
                </div>
            <?php else: ?>
            
            <p>Entrez votre nouveau mot de passe.</p>
            <ul class="requirements">
                <li>Au moins 8 caractères</li>
                <li>Au moins une majuscule</li>
                <li>Au moins une minuscule</li>
                <li>Au moins un chiffre</li>
                <li>Au moins un caractère spécial</li>
            </ul>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <label for="new_password">Nouveau mot de passe <span class="obligatoir">*</span></label>
                    <input type="password" id="new_password" name="new_password" 
                           placeholder="Nouveau mot de passe" required minlength="8" maxlength="72">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirmer le mot de passe <span class="obligatoir">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" 
                           placeholder="Confirmer le mot de passe" required minlength="8" maxlength="72">
                </div>
                
                <button type="submit" name="reset_password" class="btn-submit">Réinitialiser le mot de passe</button>
            </form>
            
            <?php endif; ?>
            
            <div class="links">
                <p><a href="connection-admin.php">Retour à la connexion</a></p>
            </div>
        </div>
    </main>

</body>
</html>
