<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user = getCurrentUser();

$stmt = $pdo->prepare("SELECT * FROM annonces_alimentaires WHERE user_id = ? ORDER BY date_creation DESC");
$stmt->execute([$user['id']]);
$annonces_alim = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM annonces_machines WHERE user_id = ? ORDER BY date_creation DESC");
$stmt->execute([$user['id']]);
$annonces_mach = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM annonces_b2b WHERE user_id = ? ORDER BY date_creation DESC");
$stmt->execute([$user['id']]);
$annonces_b2b = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Compte - ReValue</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<header>
    <nav>
        <a href="index.php" class="logo">ReValue</a>
        <ul>
            <li><a href="index.php">Accueil</a></li>
            <li><a href="logout.php">Déconnexion</a></li>
        </ul>
    </nav>
</header>

<div class="container">
    <h1>Mon Compte</h1>
    <div class="card">
        <div class="card-header">Informations personnelles</div>
        <div style="padding:1rem;">
            <p><strong>Nom :</strong> <?php echo htmlspecialchars($user['nom']); ?></p>
            <p><strong>Prénom :</strong> <?php echo htmlspecialchars($user['prenom']); ?></p>
            <p><strong>Email :</strong> <?php echo htmlspecialchars($user['email']); ?></p>
            <p><strong>Téléphone :</strong> <?php echo htmlspecialchars($user['telephone']); ?></p>
            <p><strong>Type de compte :</strong> <?php echo htmlspecialchars($user['type_compte']); ?></p>
            <p><strong>Entreprise :</strong> <?php echo htmlspecialchars($user['nom_entreprise']); ?></p>
            <p><strong>Inscrit le :</strong> <?php echo date('d/m/Y', strtotime($user['date_inscription'])); ?></p>
            <p><strong>Validé :</strong> <?php echo $user['is_validated'] ? 'Oui' : 'Non'; ?></p>
            <?php if (!empty($user['certificate'])): ?>
                <p><a href="admin_download.php?user_id=<?php echo $user['id']; ?>&type=certificate">Télécharger KBIS/Certificat</a></p>
            <?php endif; ?>
            <?php if (!empty($user['files'])): ?>
                <p><a href="admin_download.php?user_id=<?php echo $user['id']; ?>&type=files">Télécharger RCS</a></p>
            <?php endif; ?>
        </div>
    </div>

    <h2 style="margin-top:1rem;">Mes annonces alimentaires</h2>
    <?php if (count($annonces_alim) === 0): ?>
        <p>Aucune annonce alimentaire.</p>
    <?php else: ?>
        <div class="annonces-grid">
            <?php foreach ($annonces_alim as $a): ?>
                <div class="annonce-card">
                    <div class="annonce-content">
                        <div class="annonce-title"><?php echo htmlspecialchars($a['titre']); ?></div>
                        <div class="annonce-description"><?php echo htmlspecialchars(substr($a['description'] ?? '',0,100)); ?></div>
                        <div class="annonce-meta">Statut: <?php echo htmlspecialchars($a['statut']); ?></div>
                        <a href="detail-alimentaire.php?id=<?php echo $a['id']; ?>" class="btn">Voir</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2 style="margin-top:1rem;">Mes annonces machines</h2>
    <?php if (count($annonces_mach) === 0): ?>
        <p>Aucune annonce machine.</p>
    <?php else: ?>
        <div class="annonces-grid">
            <?php foreach ($annonces_mach as $a): ?>
                <div class="annonce-card">
                    <div class="annonce-content">
                        <div class="annonce-title"><?php echo htmlspecialchars($a['titre']); ?></div>
                        <div class="annonce-description"><?php echo htmlspecialchars(substr($a['description'] ?? '',0,100)); ?></div>
                        <div class="annonce-meta">Statut: <?php echo htmlspecialchars($a['statut']); ?></div>
                        <a href="detail-machine.php?id=<?php echo $a['id']; ?>" class="btn">Voir</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2 style="margin-top:1rem;">Mes annonces B2B</h2>
    <?php if (count($annonces_b2b) === 0): ?>
        <p>Aucune annonce B2B.</p>
    <?php else: ?>
        <div class="annonces-grid">
            <?php foreach ($annonces_b2b as $a): ?>
                <div class="annonce-card">
                    <div class="annonce-content">
                        <div class="annonce-title"><?php echo htmlspecialchars($a['titre']); ?></div>
                        <div class="annonce-description"><?php echo htmlspecialchars(substr($a['description'] ?? '',0,100)); ?></div>
                        <div class="annonce-meta">Statut: <?php echo htmlspecialchars($a['statut']); ?></div>
                        <a href="detail-b2b.php?id=<?php echo $a['id']; ?>" class="btn">Voir</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<footer>
    <p>&copy; <?php echo date('Y'); ?> ReValue - Hackathon Anti-Gaspillage. Tous droits réservés.</p>
</footer>
</body>
</html>
