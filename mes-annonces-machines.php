<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$currentUser = getCurrentUser();

if ($currentUser['type_compte'] != 'particulier') {
    redirect('index.php');
}

$stmt = $pdo->prepare("SELECT * FROM annonces_machines WHERE user_id = ? ORDER BY date_creation DESC");
$stmt->execute([$currentUser['id']]);
$annonces = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $annonce_id = $_POST['annonce_id'] ?? '';
    
    if ($action == 'supprimer') {
        $stmt = $pdo->prepare("DELETE FROM annonces_machines WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$annonce_id, $currentUser['id']])) {
            $pdo->prepare("DELETE FROM reservations WHERE annonce_id = ? AND type_annonce = 'machine'")->execute([$annonce_id]);
            header("Location: mes-annonces-machines.php?success=deleted");
            exit;
        }
    } elseif ($action == 'statut') {
        $nouveau_statut = $_POST['statut'] ?? '';
        $stmt = $pdo->prepare("UPDATE annonces_machines SET statut = ? WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$nouveau_statut, $annonce_id, $currentUser['id']])) {
            header("Location: mes-annonces-machines.php?success=updated");
            exit;
        }
    }
}

$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Annonces Machines - ReValue</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">ReValue</a>
            <ul>
                <li><a href="index.php">Accueil</a></li>
                <li><a href="annonces-machines.php">Machines</a></li>
                <li><a href="mes-annonces-machines.php">Mes Annonces</a></li>
                <li><a href="publier-machine.php">Publier</a></li>
                <li><a href="messages.php">Messages</a></li>
                <li><a href="mon-compte.php">Mon Compte</a></li>
                <li><a href="logout.php">Déconnexion</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <h1>Mes Annonces Machines</h1>
        <p style="color: #666; margin-bottom: 2rem;">Gérez vos annonces de machines</p>

        <?php if ($success == 'deleted'): ?>
            <div class="alert alert-success">Annonce supprimée avec succès !</div>
        <?php elseif ($success == 'updated'): ?>
            <div class="alert alert-success">Statut modifié avec succès !</div>
        <?php endif; ?>

        <div style="margin-bottom: 2rem;">
            <a href="publier-machine.php" class="btn btn-primary">+ Publier une nouvelle annonce</a>
        </div>

        <?php if (count($annonces) > 0): ?>
            <div class="annonces-grid">
                <?php foreach ($annonces as $annonce): ?>
                <div class="annonce-card">
                    <?php if ($annonce['photo']): ?>
                        <img src="uploads/<?php echo htmlspecialchars($annonce['photo']); ?>" 
                             alt="<?php echo htmlspecialchars($annonce['titre']); ?>" 
                             class="annonce-image">
                    <?php else: ?>
                        <div class="annonce-image" style="display: flex; align-items: center; justify-content: center; font-size: 3rem; background: linear-gradient(135deg, #3498db, #2980b9); color: white;">
                            ⚙️
                        </div>
                    <?php endif; ?>
                    
                    <div class="annonce-content">
                        <div class="annonce-title"><?php echo htmlspecialchars($annonce['titre']); ?></div>
                        <div class="annonce-description">
                            <?php echo htmlspecialchars(substr($annonce['description'] ?? '', 0, 100)) . '...'; ?>
                        </div>
                        
                        <div class="annonce-meta">
                            <span class="badge badge-info"><?php echo ucfirst(str_replace('_', ' ', $annonce['categorie'])); ?></span>
                            <span class="badge" style="background: <?php echo $annonce['type_annonce'] == 'vente' ? '#27ae60' : '#9b59b6'; ?>;">
                                <?php echo ucfirst($annonce['type_annonce']); ?>
                            </span>
                        </div>
                        
                        <?php if ($annonce['marque']): ?>
                        <div class="annonce-meta">
                            <span style="font-size: 0.9rem;">
                                <?php echo htmlspecialchars($annonce['marque']); ?>
                                <?php echo $annonce['modele'] ? ' - ' . htmlspecialchars($annonce['modele']) : ''; ?>
                            </span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($annonce['type_annonce'] == 'vente' && $annonce['prix_vente']): ?>
                        <div style="margin: 1rem 0;">
                            <span class="prix"><?php echo number_format($annonce['prix_vente'], 2); ?> DA</span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="annonce-meta">
                            <span class="badge" style="background: <?php echo $annonce['statut'] == 'disponible' ? '#27ae60' : ($annonce['statut'] == 'en_cours' ? '#f39c12' : ($annonce['statut'] == 'vendu' ? '#e74c3c' : '#9b59b6')); ?>;">
                                <?php echo ucfirst($annonce['statut']); ?>
                            </span>
                            <span style="font-size: 0.9rem;">
                                <?php echo date('d/m/Y', strtotime($annonce['date_creation'])); ?>
                            </span>
                        </div>
                        
                        <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                            <a href="detail-machine.php?id=<?php echo $annonce['id']; ?>" class="btn btn-secondary btn-small">Voir</a>
                            
                            <form method="POST" action="" style="flex: 1;">
                                <input type="hidden" name="annonce_id" value="<?php echo $annonce['id']; ?>">
                                <input type="hidden" name="action" value="statut">
                                <select name="statut" class="form-control btn-small" style="display: inline-block; width: auto; flex: 1;" onchange="this.form.submit();">
                                    <option value="disponible" <?php echo $annonce['statut'] == 'disponible' ? 'selected' : ''; ?>>Disponible</option>
                                    <option value="en_cours" <?php echo $annonce['statut'] == 'en_cours' ? 'selected' : ''; ?>>En cours</option>
                                    <option value="vendu" <?php echo $annonce['statut'] == 'vendu' ? 'selected' : ''; ?>>Vendu</option>
                                    <?php if ($annonce['type_annonce'] == 'reparation'): ?>
                                    <option value="repare" <?php echo $annonce['statut'] == 'repare' ? 'selected' : ''; ?>>Réparé</option>
                                    <?php endif; ?>
                                </select>
                            </form>
                            
                            <form method="POST" action="" onsubmit="return confirm('Êtes-vous sûr ?');" style="flex: 1;">
                                <input type="hidden" name="annonce_id" value="<?php echo $annonce['id']; ?>">
                                <input type="hidden" name="action" value="supprimer">
                                <button type="submit" class="btn btn-danger btn-small" style="width: 100%;">Supprimer</button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card">
                <p style="text-align: center; padding: 3rem; color: #95a5a6;">
                    Vous n'avez pas encore publié d'annonce.<br>
                    <a href="publier-machine.php" style="color: #3498db; font-weight: 500;">Publiez votre première annonce</a>
                </p>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; 2026 ReValue - Hackathon Anti-Gaspillage. Tous droits réservés.</p>
    </footer>
</body>
</html>
