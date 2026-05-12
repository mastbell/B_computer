<?php
session_start();
include("../config/database.php");

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Rate limiting - Max 5 attempts per 15 minutes
$maxAttempts = 5;
$lockoutTime = 900; // 15 minutes in seconds

if (!isset($_SESSION['login_attempts_user'])) {
    $_SESSION['login_attempts_user'] = 0;
}

if (!isset($_SESSION['lockout_time_user'])) {
    $_SESSION['lockout_time_user'] = 0;
}

// Check if account is locked
if ($_SESSION['login_attempts_user'] >= $maxAttempts) {
    $timeSinceLockout = time() - $_SESSION['lockout_time_user'];
    if ($timeSinceLockout < $lockoutTime) {
        $remainingTime = ceil(($lockoutTime - $timeSinceLockout) / 60);
        $_SESSION['error'] = "Trop de tentatives de connexion. Réessayez dans $remainingTime minutes.";
    } else {
        // Reset attempts after lockout period
        $_SESSION['login_attempts_user'] = 0;
        $_SESSION['lockout_time_user'] = 0;
    }
}

if(isset($_POST['connection'])) {

    // Check if account is locked before processing
    if ($_SESSION['login_attempts_user'] >= $maxAttempts && (time() - $_SESSION['lockout_time_user']) < $lockoutTime) {
        header("Location: connection.php");
        exit();
    }

    // Verify CSRF token
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['error'] = "Token de sécurité invalide.";
        header("Location: connection.php");
        exit();
    }

    // Validate and sanitize email
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];

    // Validate that email is valid format
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Adresse email invalide.";
        $_SESSION['login_attempts_user']++;
        if ($_SESSION['login_attempts_user'] == 1) {
            $_SESSION['lockout_time_user'] = time();
        }
        header("Location: connection.php");
        exit();
    }

    $stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if($user && password_verify($password, $user['mot_de_passe'])) {
        
        // Regenerate session ID to prevent session fixation
        session_regenerate_id(true);
        
        // Login successful - reset failed attempts
        $_SESSION['login_attempts_user'] = 0;
        $_SESSION['lockout_time_user'] = 0;
        $_SESSION['user_id'] = $user['id_utilisateur'];
        $_SESSION['nom'] = $user['nom'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['last_activity'] = time();

        header("Location: ../index.php");
        exit();

    } else {
        // Increment failed attempts
        $_SESSION['login_attempts_user']++;
        if ($_SESSION['login_attempts_user'] == 1) {
            $_SESSION['lockout_time_user'] = time();
        }
        
        if ($_SESSION['login_attempts_user'] >= $maxAttempts) {
            $_SESSION['error'] = "Trop de tentatives de connexion. Votre compte est verrouillé pour 15 minutes.";
        } else {
            $remainingAttempts = $maxAttempts - $_SESSION['login_attempts_user'];
            $_SESSION['error'] = "Email ou mot de passe incorrect. Il vous reste $remainingAttempts tentatives.";
        }
        
        header("Location: connection.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - B_Computer</title>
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
        .btn-submit:disabled {
            background: #cccccc;
            cursor: not-allowed;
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
        .info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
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
        .attempts-info {
            font-size: 12px;
            color: #666;
            margin-top: 10px;
            text-align: center;
        }
        .obligatoir {
            color: red;
        }
    </style>
</head>
<body>
    

    
        <div class="auth-container">
            <h1>Connexion</h1>
            
            <?php
            // Display error message if set
            if(isset($_SESSION['error'])) {
                echo '<div class="message error">' . htmlspecialchars($_SESSION['error']) . '</div>';
                unset($_SESSION['error']);
            }
            ?>
            
            <?php if($_SESSION['login_attempts_user'] >= $maxAttempts): ?>
                <div class="message info">
                    Votre compte est temporairement verrouillé en raison de trop nombreuses tentatives de connexion infructueuses.
                </div>
            <?php endif; ?>

            <form method="POST" id="loginForm">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <label for="email">Adresse email <span class="obligatoir">*</span></label>
                    <input type="email" id="email" name="email" 
                           placeholder="votre@email.com" 
                           required 
                           maxlength="255"
                           autocomplete="email">
                </div>
                
                <div class="form-group">
                    <label for="password">Mot de passe <span class="obligatoir">*</span></label>
                    <input type="password" id="password" name="password" 
                           placeholder="Mot de passe" 
                           required 
                           minlength="8"
                           maxlength="72"
                           autocomplete="current-password">
                </div>
                
                <button type="submit" name="connection" class="btn-submit"
                        <?= ($_SESSION['login_attempts_user'] >= $maxAttempts) ? 'disabled' : '' ?>>
                    Se connecter
                </button>
            </form>
            
            <?php if($_SESSION['login_attempts_user'] > 0 && $_SESSION['login_attempts_user'] < $maxAttempts): ?>
                <div class="attempts-info">
                    Il vous reste <?= ($maxAttempts - $_SESSION['login_attempts_user']) ?> tentatives avant verrouillage.
                </div>
            <?php endif; ?>
            
            <div class="links">
                <p><a href="inscription.php">Pas encore de compte ? S'inscrire</a></p>
                <p><a href="../admin/connection-admin.php">Connexion administrateur</a></p>
            </div>
        </div>
    </main>

</body>
</html>
