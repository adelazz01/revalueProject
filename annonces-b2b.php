<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$currentUser = getCurrentUser();

if ($currentUser['type_compte'] != 'entreprise') {
    redirect('index.php');
}

$type_dechet = $_GET['type_dechet'] ?? '';
$recherche = $_GET['recherche'] ?? '';


$sql = "SELECT ab.*, u.nom_entreprise, u.telephone 
        FROM annonces_b2b ab 
        JOIN users u ON ab.user_id = u.id 
        WHERE ab.statut = 'disponible' AND ab.user_id != ?";

$params = [$currentUser['id']];

if ($type_dechet) {
    $sql .= " AND ab.type_dechet = ?";
    $params[] = $type_dechet;
}

if ($recherche) {
    $sql .= " AND (ab.titre LIKE ? OR ab.description LIKE ?)";
    $params[] = "%$recherche%";
    $params[] = "%$recherche%";
}

$sql .= " ORDER BY ab.date_creation DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$annonces = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marché B2B - ReValue</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">ReValue</a>
            <ul>
                <li><a href="index.php">Accueil</a></li>
                <li><a href="annonces-b2b.php">Marché B2B</a></li>
                <li><a href="publier-b2b.php">Publier</a></li>
                <li><a href="messages.php">Messages</a></li>
                <li><a href="mon-compte.php">Mon Compte</a></li>
                <li><a href="logout.php">Déconnexion</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <h1>Marché B2B - Déchets Valorisables</h1>
        <p style="color: #666; margin-bottom: 2rem;">Achetez et vendez des matières recyclables entre entreprises</p>

        <div style="margin-bottom: 2rem;">
            <a href="publier-b2b.php" class="btn btn-primary">Publier une offre</a>
        </div>

        
        <div class="filters">
            <form method="GET" action="">
                <div class="filters-grid">
                    <div class="form-group">
                        <label>Rechercher</label>
                        <input type="text" name="recherche" class="form-control" 
                               placeholder="Mot-clé..." 
                               value="<?php echo htmlspecialchars($recherche); ?>">
                    </div>

                    <div class="form-group">
                        <label>Type de déchet</label>
                        <select name="type_dechet" class="form-control">
                            <option value="">Tous les types</option>
                            <option value="carton" <?php echo $type_dechet == 'carton' ? 'selected' : ''; ?>>Carton</option>
                            <option value="plastique" <?php echo $type_dechet == 'plastique' ? 'selected' : ''; ?>>Plastique</option>
                            <option value="metal" <?php echo $type_dechet == 'metal' ? 'selected' : ''; ?>>Métal</option>
                            <option value="bois" <?php echo $type_dechet == 'bois' ? 'selected' : ''; ?>>Bois</option>
                            <option value="electronique" <?php echo $type_dechet == 'electronique' ? 'selected' : ''; ?>>Électronique</option>
                            <option value="organique" <?php echo $type_dechet == 'organique' ? 'selected' : ''; ?>>Organique</option>
                            <option value="autre" <?php echo $type_dechet == 'autre' ? 'selected' : ''; ?>>Autre</option>
                        </select>
                    </div>

                    <div class="form-group" style="display: flex; align-items: flex-end; gap: 0.5rem;">
                        <button type="submit" class="btn btn-primary">Filtrer</button>
                        <a href="annonces-b2b.php" class="btn btn-secondary">Réinitialiser</a>
                    </div>
                </div>
            </form>
        </div>

        
        <div class="card">
            <div class="card-header">Localisation des offres</div>
            <div id="map"></div>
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
                        <div class="annonce-image" style="display: flex; align-items: center; justify-content: center; font-size: 3rem; background: linear-gradient(135deg, #f39c12, #e67e22); color: white;">
                            ♻️
                        </div>
                    <?php endif; ?>
                    
                    <div class="annonce-content">
                        <div class="annonce-title"><?php echo htmlspecialchars($annonce['titre']); ?></div>
                        <div class="annonce-description">
                            <?php echo htmlspecialchars(substr($annonce['description'], 0, 100)) . '...'; ?>
                        </div>
                        
                        <div class="annonce-meta">
                            <span class="badge badge-warning"><?php echo ucfirst($annonce['type_dechet']); ?></span>
                            <span><?php echo htmlspecialchars($annonce['quantite_estimee'] . ' ' . $annonce['unite']); ?></span>
                        </div>
                        
                        <?php if ($annonce['prix_propose']): ?>
                            <div style="margin: 1rem 0;">
                                <span class="prix"><?php echo number_format($annonce['prix_propose'], 2); ?> DA</span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="annonce-meta">
                            <span>🏢 <?php echo htmlspecialchars($annonce['nom_entreprise']); ?></span>
                        </div>
                        
                        <div class="annonce-meta">
                            <span class="badge badge-info"><?php echo ucfirst($annonce['frequence']); ?></span>
                            <span><?php echo date('d/m/Y', strtotime($annonce['date_creation'])); ?></span>
                        </div>
                        
                        <a href="detail-b2b.php?id=<?php echo $annonce['id']; ?>" class="btn btn-primary btn-block">
                            Voir les détails
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card">
                <p style="text-align: center; padding: 3rem; color: #95a5a6;">
                    Aucune offre ne correspond à vos critères de recherche.
                </p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function initMap() {
            const mapElement = document.getElementById('map');
            if (!mapElement) return;
            
            
            const map = L.map('map').setView([36.7538, 3.0588], 10);
            
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(map);
            
            
            const annonces = <?php echo json_encode($annonces); ?>;
            const markers = [];
            
            if (Array.isArray(annonces) && annonces.length > 0) {
                annonces.forEach(function(annonce) {
                    if (annonce.latitude && annonce.longitude) {
                        try {
                            const marker = L.marker([parseFloat(annonce.latitude), parseFloat(annonce.longitude)], {
                                title: annonce.titre
                            }).addTo(map);
                            
                            const popupContent = `
                                <div style="max-width: 200px;">
                                    <h3 style="margin: 0 0 0.5rem 0; font-size: 1rem;">${annonce.titre}</h3>
                                    <p style="margin: 0.3rem 0; font-size: 0.9rem;">${annonce.type_dechet}</p>
                                    <p style="margin: 0.3rem 0; font-size: 0.9rem;">${annonce.quantite_estimee} ${annonce.unite}</p>
                                    <p style="margin: 0.3rem 0; font-weight: bold; color: #f39c12;">${annonce.prix_propose ? annonce.prix_propose + ' DA' : 'Prix à négocier'}</p>
                                    <a href="detail-b2b.php?id=${annonce.id}" style="color: #f39c12; font-weight: 500;">Voir les détails</a>
                                </div>
                            `;
                            
                            marker.bindPopup(popupContent);
                            markers.push(marker);
                        } catch (e) {
                            console.error('Erreur lors de l\'ajout du marqueur:', e);
                        }
                    }
                });
                
                
                if (markers.length > 0) {
                    const group = new L.featureGroup(markers);
                    map.fitBounds(group.getBounds().pad(0.1));
                }
            }
        }
        
        
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initMap);
        } else {
            initMap();
        }
    </script>

    <footer>
        <p>&copy; 2026 ReValue - Hackathon Anti-Gaspillage. Tous droits réservés.</p>
    </footer>
</body>
</html>
