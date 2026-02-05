<?php
// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'hhhhhhh');
define('DB_USER', 'root');
define('DB_PASS', '');

// Connexion à la base de données
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}


session_start();


function isLoggedIn() {
    return isset($_SESSION['user_id']);
}


function getCurrentUser() {
    global $pdo;
    if (!isLoggedIn()) {
        return null;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}


function redirect($url) {
    header("Location: $url");
    exit;
}


define('GOOGLE_MAPS_API_KEY', 'VOTRE_CLE_API_GOOGLE_MAPS');


define('SITE_NAME', 'ReValue');


try {
    $stmt = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'users' AND COLUMN_NAME = 'is_validated'");
    $stmt->execute([DB_NAME]);
    $col = $stmt->fetch();
    if (!$col) {
        $pdo->exec("ALTER TABLE users ADD COLUMN is_validated TINYINT(1) DEFAULT 0");
    }
} catch (Exception $e) {
    
}
?>
