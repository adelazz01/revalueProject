<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$currentUser = getCurrentUser();
if ($currentUser['type_compte'] != 'admin') {
    redirect('index.php');
}

$stmt = $pdo->query("SELECT a.id, a.user_id, a.titre, a.description, a.date_creation, 'alimentaire' AS type FROM annonces_alimentaires a ORDER BY a.date_creation DESC");
$alim = $stmt->fetchAll();

$stmt = $pdo->query("SELECT a.id, a.user_id, a.titre, a.description, a.date_creation, 'machine' AS type FROM annonces_machines a ORDER BY a.date_creation DESC");
$mach = $stmt->fetchAll();

$stmt = $pdo->query("SELECT a.id, a.user_id, a.titre, a.description, a.date_creation, 'b2b' AS type FROM annonces_b2b a ORDER BY a.date_creation DESC");
$b2b = $stmt->fetchAll();

$posts = array_merge($alim, $mach, $b2b);

//  filter by type
$filter = $_GET['type'] ?? '';
if ($filter) {
    $posts = array_filter($posts, function($p) use ($filter) { return $p['type'] === $filter; });
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des annonces - ReValue</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<header>
    <nav>
        <a href="index.php" class="logo">ReValue</a>
        <ul>
            <li><a href="index.php">Accueil</a></li>
            <li><a href="admin_users.php">Utilisateurs</a></li>
            <li><a href="logout.php">Déconnexion</a></li>
        </ul>
    </nav>
</header>

<div class="container">
    <h1>Gestion des annonces</h1>

    <div style="margin-bottom:1rem;">
        <a class="btn" href="admin_posts.php">Tous</a>
        <a class="btn" href="admin_posts.php?type=alimentaire">Alimentaires</a>
        <a class="btn" href="admin_posts.php?type=machine">Machines</a>
        <a class="btn" href="admin_posts.php?type=b2b">B2B</a>
    </div>

    <?php if (count($posts) === 0): ?>
        <p>Aucune annonce trouvée.</p>
    <?php else: ?>
        <?php foreach ($posts as $p): ?>
            <?php
                // fetch user
                $stmt = $pdo->prepare("SELECT id, nom, prenom, email FROM users WHERE id = ?");
                $stmt->execute([$p['user_id']]);
                $user = $stmt->fetch();
            ?>
            <div class="card" style="margin-bottom:1rem;">
                <div class="card-header"><?php echo htmlspecialchars($p['titre']); ?> <small style="float:right;"><?php echo htmlspecialchars($p['type']); ?></small></div>
                <div style="padding:1rem;">
                    <p><?php echo nl2br(htmlspecialchars(substr($p['description'] ?? '', 0, 400))); ?></p>
                    <p><strong>Par:</strong> <?php echo htmlspecialchars($user['prenom'].' '.$user['nom'].' ('.$user['email'].')'); ?></p>
                    <div style="display:flex; gap:0.5rem;">
                        <form method="POST" action="admin_actions.php">
                            <input type="hidden" name="action" value="delete_post">
                            <input type="hidden" name="post_type" value="<?php echo $p['type']; ?>">
                            <input type="hidden" name="post_id" value="<?php echo $p['id']; ?>">
                            <button class="btn btn-danger" type="submit" onclick="return confirm('Supprimer cette annonce ?')">Supprimer</button>
                        </form>
                        <form method="POST" action="admin_actions.php">
                            <input type="hidden" name="action" value="validate_post">
                            <input type="hidden" name="post_type" value="<?php echo $p['type']; ?>">
                            <input type="hidden" name="post_id" value="<?php echo $p['id']; ?>">
                            <button class="btn btn-primary" type="submit">Valider</button>
                        </form>
                        <form method="POST" action="admin_actions.php" onsubmit="return confirm('Bannir l\'utilisateur de cette annonce ?');">
                            <input type="hidden" name="action" value="ban_user">
                            <input type="hidden" name="user_id" value="<?php echo $p['user_id']; ?>">
                            <button class="btn btn-warning" type="submit">Bannir utilisateur</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>

<footer>
    <p>&copy; <?php echo date('Y'); ?> ReValue - Hackathon Anti-Gaspillage. Tous droits réservés.</p>
</footer>
</body>
</html>
