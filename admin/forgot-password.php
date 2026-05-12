<?php
session_start();
include("../config/database.php");

$message = "";
$error = "";

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (isset($_POST['request_reset'])) {
    // Verify CSRF token
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['error'] = "Token de sécurité invalide.";
        header("Location: forgot-password.php");
        exit();
    }

    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Adresse email invalide.";
        header("Location: forgot-password.php");
        exit();
    }

    // Check if admin exists with this email
    $stmt = $pdo->prepare("SELECT id_utilisateur FROM utilisateur WHERE email = ? AND role = 'admin'");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if ($admin) {
        // Generate reset token
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Delete any existing reset tokens for this user
        $deleteStmt = $pdo->prepare("DELETE FROM password_reset WHERE id_utilisateur = ?");
        $deleteStmt->execute([$admin['id_utilisateur']]);
        
        // Insert new reset token
        $insertStmt = $pdo->prepare("INSERT INTO password_reset (id_utilisateur, token, expires_at) VALUES (?, ?, ?)");
        $insertStmt->execute([$admin['id_utilisateur'], $token, $expires]);
        
        // In production, send email with reset link
        // For now, show the token (for testing purposes)
        $resetLink = "http://localhost/B_computer/admin/reset-password.php?token=" . $token;
        
        $message = "Lien de réinitialisation (pour test): <a href='" . htmlspecialchars($resetLink) . "'>Cliquer ici</a>";
        
        // Log the reset request (in production, log to file not visible to user)
        error_log("Password reset requested for admin: " . $email);
    } else {
        // Don't reveal if email exists or not (security)
        $message = "Si un compte administrateur existe avec cet email, un lien de réinitialisation sera envoyé.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié - Administrateur</title>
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
    </style>
</head>
<body>
    <?php include("../includes/header.php"); ?>

    <main>
        <div class="auth-container">
            <h1>Mot de passe oublié</h1>
            <p>Entrez votre adresse email administrateur pour recevoir un lien de réinitialisation.</p>
            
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
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <label for="email">Adresse email administrateur <span class="obligatoir">*</span></label>
                    <input type="email" id="email" name="email" placeholder="admin@exemple.com" required maxlength="255">
                </div>
                
                <button type="submit" name="request_reset" class="btn-submit">Envoyer le lien de réinitialisation</button>
            </form>
            
            <div class="links">
                <p><a href="connection-admin.php">Retour à la connexion</a></p>
            </div>
        </div>
    </main>

</body>
</html>
