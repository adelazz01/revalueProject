<?php
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND actif = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $is_validated = isset($user['is_validated']) ? intval($user['is_validated']) : 0;
            if ($user['type_compte'] !== 'admin' && $is_validated !== 1) {
                $error = "Votre compte doit être validé par un administrateur avant de pouvoir vous connecter.";
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_type'] = $user['type_compte'];
                redirect('index.php');
            }
        } else {
            $error = "Email ou mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - ReValue</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">ReValue</a>
            <ul>
                <li><a href="index.php">Accueil</a></li>
                <li><a href="login.php">Connexion</a></li>
                <li><a href="register.php">Inscription</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <div class="auth-container">
            <div class="card">
                <div class="card-header" style="text-align: center;">Connexion</div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" required placeholder="votre@email.com">
                    </div>

                    <div class="form-group">
                        <label>Mot de passe</label>
                        <input type="password" name="password" class="form-control" required placeholder="Votre mot de passe">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
                </form>

                <div style="text-align: center; margin-top: 1.5rem;">
                    <p>Pas encore de compte ? <a href="register.php" style="color: #2ecc71; font-weight: 500;">S'inscrire</a></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
