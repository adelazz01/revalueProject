<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$currentUser = getCurrentUser();


$type_annonce = $_GET['type_annonce'] ?? '';
$categorie = $_GET['categorie'] ?? '';
$recherche = $_GET['recherche'] ?? '';


$sql = "SELECT am.*, u.nom, u.prenom, u.telephone, u.type_compte 
        FROM annonces_machines am 
        JOIN users u ON am.user_id = u.id 
        WHERE am.statut IN ('disponible', 'en_cours')";

$params = [];

if ($type_annonce) {
    $sql .= " AND am.type_annonce = ?";
    $params[] = $type_annonce;
}

if ($categorie) {
    $sql .= " AND am.categorie = ?";
    $params[] = $categorie;
}

if ($recherche) {
    $sql .= " AND (am.titre LIKE ? OR am.description LIKE ?)";
    $params[] = "%$recherche%";
    $params[] = "%$recherche%";
}

$sql .= " ORDER BY am.date_creation DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$annonces = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Machines - ReValue</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">ReValue</a>
            <ul>
                <li><a href="index.php">Accueil</a></li>
                <li><a href="annonces-alimentaires.php">Produits Alimentaires</a></li>
                <li><a href="annonces-machines.php">Machines</a></li>
                <?php if ($currentUser['type_compte'] == 'particulier'): ?>
                    <li><a href="mes-annonces-machines.php">Mes Annonces</a></li>
                <?php endif; ?>
                <li><a href="messages.php">Messages</a></li>
                <li><a href="mon-compte.php">Mon Compte</a></li>
                <li><a href="logout.php">Déconnexion</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <h1>Machines - Vente et Réparation</h1>
        <p style="color: #666; margin-bottom: 2rem;">
            <?php if ($currentUser['type_compte'] == 'technicien'): ?>
                Trouvez des machines à réparer et développez votre activité
            <?php else: ?>
                Achetez ou faites réparer vos appareils
            <?php endif; ?>
        </p>

        <?php if ($currentUser['type_compte'] == 'particulier'): ?>
            <div style="margin-bottom: 2rem;">
                <a href="publier-machine.php" class="btn btn-primary">Publier une annonce</a>
            </div>
        <?php endif; ?>

        
        <div class="filters">
            <form method="GET" action="">
                <div class="filters-grid">
                    <div class="form-group">
                        <label>Rechercher</label>
                        <input type="text" name="recherche" class="form-control" 
                               placeholder="Nom de la machine..." 
                               value="<?php echo htmlspecialchars($recherche); ?>">
                    </div>

                    <div class="form-group">
                        <label>Type d'annonce</label>
                        <select name="type_annonce" class="form-control">
                            <option value="">Tous</option>
                            <option value="vente" <?php echo $type_annonce == 'vente' ? 'selected' : ''; ?>>À vendre</option>
                            <option value="reparation" <?php echo $type_annonce == 'reparation' ? 'selected' : ''; ?>>À réparer</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Catégorie</label>
                        <select name="categorie" class="form-control">
                            <option value="">Toutes</option>
                            <option value="electromenager" <?php echo $categorie == 'electromenager' ? 'selected' : ''; ?>>Électroménager</option>
                            <option value="informatique" <?php echo $categorie == 'informatique' ? 'selected' : ''; ?>>Informatique</option>
                            <option value="telephonie" <?php echo $categorie == 'telephonie' ? 'selected' : ''; ?>>Téléphonie</option>
                            <option value="outillage" <?php echo $categorie == 'outillage' ? 'selected' : ''; ?>>Outillage</option>
                            <option value="autre" <?php echo $categorie == 'autre' ? 'selected' : ''; ?>>Autre</option>
                        </select>
                    </div>

                    <div class="form-group" style="display: flex; align-items: flex-end;">
                        <button type="submit" class="btn btn-primary" style="margin-right: 0.5rem;">Filtrer</button>
                        <a href="annonces-machines.php" class="btn btn-secondary">Réinitialiser</a>
                    </div>
                </div>
            </form>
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
                        <div class="annonce-image" style="display: flex; align-items: center; justify-content: center; font-size: 3rem; background: linear-gradient(135deg, #e74c3c, #c0392b); color: white;">
                            🔧
                        </div>
                    <?php endif; ?>
                    
                    <div class="annonce-content">
                        <div class="annonce-title"><?php echo htmlspecialchars($annonce['titre']); ?></div>
                        <div class="annonce-description">
                            <?php echo htmlspecialchars(substr($annonce['description'], 0, 100)) . '...'; ?>
                        </div>
                        
                        <div class="annonce-meta">
                            <span class="badge badge-<?php echo $annonce['type_annonce'] == 'vente' ? 'success' : 'warning'; ?>">
                                <?php echo $annonce['type_annonce'] == 'vente' ? 'À vendre' : 'À réparer'; ?>
                            </span>
                            <span class="badge badge-info"><?php echo ucfirst($annonce['categorie']); ?></span>
                        </div>
                        
                        <?php if ($annonce['type_annonce'] == 'vente' && $annonce['prix_vente']): ?>
                            <div style="margin: 1rem 0;">
                                <span class="prix"><?php echo number_format($annonce['prix_vente'], 2); ?> DA</span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($annonce['marque'] || $annonce['modele']): ?>
                            <div class="annonce-meta">
                                <span><?php echo htmlspecialchars(($annonce['marque'] ?? '') . ' ' . ($annonce['modele'] ?? '')); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="annonce-meta">
                            <span><?php echo htmlspecialchars($annonce['prenom'] . ' ' . $annonce['nom']); ?></span>
                            <span><?php echo date('d/m/Y', strtotime($annonce['date_creation'])); ?></span>
                        </div>
                        
                        <a href="detail-machine.php?id=<?php echo $annonce['id']; ?>" class="btn btn-primary btn-block">
                            Voir les détails
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card">
                <p style="text-align: center; padding: 3rem; color: #95a5a6;">
                    Aucune annonce ne correspond à vos critères de recherche.
                </p>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; 2026 ReValue - Hackathon Anti-Gaspillage. Tous droits réservés.</p>
    </footer>
</body>
</html>
