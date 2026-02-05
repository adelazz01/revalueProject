<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$currentUser = getCurrentUser();

// Filtres
$categorie = $_GET['categorie'] ?? '';
$recherche = $_GET['recherche'] ?? '';
$prix_max = $_GET['prix_max'] ?? '';

// Construction de la requête
$sql = "SELECT a.*, u.nom_entreprise, u.adresse as adresse_commercant, u.telephone 
        FROM annonces_alimentaires a 
        JOIN users u ON a.user_id = u.id 
        WHERE a.statut = 'disponible' 
        AND a.date_disponibilite >= CURDATE()";

$params = [];

if ($categorie) {
    $sql .= " AND a.categorie = ?";
    $params[] = $categorie;
}

if ($recherche) {
    $sql .= " AND (a.titre LIKE ? OR a.description LIKE ?)";
    $params[] = "%$recherche%";
    $params[] = "%$recherche%";
}

if ($prix_max) {
    $sql .= " AND a.prix_reduit <= ?";
    $params[] = $prix_max;
}

$sql .= " ORDER BY a.date_creation DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$annonces = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produits Alimentaires - ReValue</title>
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
                <li><a href="annonces-alimentaires.php">Produits Alimentaires</a></li>
                <li><a href="annonces-machines.php">Machines</a></li>
                <li><a href="messages.php">Messages</a></li>
                <li><a href="mon-compte.php">Mon Compte</a></li>
                <li><a href="logout.php">Déconnexion</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <h1>Produits Alimentaires Disponibles</h1>
        <p style="color: #666; margin-bottom: 2rem;">Récupérez des produits frais à prix réduit près de chez vous</p>

        <!-- Filtres -->
        <div class="filters">
            <form method="GET" action="">
                <div class="filters-grid">
                    <div class="form-group">
                        <label>Rechercher</label>
                        <input type="text" name="recherche" class="form-control" 
                               placeholder="Nom du produit..." 
                               value="<?php echo htmlspecialchars($recherche); ?>">
                    </div>

                    <div class="form-group">
                        <label>Catégorie</label>
                        <select name="categorie" class="form-control">
                            <option value="">Toutes les catégories</option>
                            <option value="pain" <?php echo $categorie == 'pain' ? 'selected' : ''; ?>>Pain</option>
                            <option value="patisserie" <?php echo $categorie == 'patisserie' ? 'selected' : ''; ?>>Pâtisserie</option>
                            <option value="fruits_legumes" <?php echo $categorie == 'fruits_legumes' ? 'selected' : ''; ?>>Fruits & Légumes</option>
                            <option value="viande" <?php echo $categorie == 'viande' ? 'selected' : ''; ?>>Viande</option>
                            <option value="poisson" <?php echo $categorie == 'poisson' ? 'selected' : ''; ?>>Poisson</option>
                            <option value="autre" <?php echo $categorie == 'autre' ? 'selected' : ''; ?>>Autre</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Prix maximum (DA)</label>
                        <input type="number" name="prix_max" class="form-control" 
                               placeholder="Ex: 500" 
                               value="<?php echo htmlspecialchars($prix_max); ?>">
                    </div>

                    <div class="form-group" style="display: flex; align-items: flex-end;">
                        <button type="submit" class="btn btn-primary" style="margin-right: 0.5rem;">Filtrer</button>
                        <a href="annonces-alimentaires.php" class="btn btn-secondary">Réinitialiser</a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Carte -->
        <div class="card">
            <div class="card-header">Localisation des offres</div>
            <div id="map"></div>
        </div>

        <!-- Annonces -->
        <?php if (count($annonces) > 0): ?>
            <div class="annonces-grid">
                <?php foreach ($annonces as $annonce): ?>
                <div class="annonce-card" onclick="window.location.href='detail-alimentaire.php?id=<?php echo $annonce['id']; ?>'">
                    <?php if ($annonce['photo']): ?>
                        <img src="uploads/<?php echo htmlspecialchars($annonce['photo']); ?>" 
                             alt="<?php echo htmlspecialchars($annonce['titre']); ?>" 
                             class="annonce-image">
                    <?php else: ?>
                        <div class="annonce-image" style="display: flex; align-items: center; justify-content: center; font-size: 3rem; background: linear-gradient(135deg, #2ecc71, #27ae60); color: white;">
                            🥖
                        </div>
                    <?php endif; ?>
                    
                    <div class="annonce-content">
                        <div class="annonce-title"><?php echo htmlspecialchars($annonce['titre']); ?></div>
                        <div class="annonce-description">
                            <?php echo htmlspecialchars(substr($annonce['description'], 0, 100)) . '...'; ?>
                        </div>
                        
                        <div class="annonce-meta">
                            <span class="badge badge-info"><?php echo ucfirst(str_replace('_', ' ', $annonce['categorie'])); ?></span>
                            <span><?php echo htmlspecialchars($annonce['quantite']); ?></span>
                        </div>
                        
                        <div style="margin: 1rem 0;">
                            <span class="prix"><?php echo number_format($annonce['prix_reduit'], 2); ?> DA</span>
                            <?php if ($annonce['prix_initial']): ?>
                                <span class="prix-initial"><?php echo number_format($annonce['prix_initial'], 2); ?> DA</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="annonce-meta">
                            <span>📍 <?php echo htmlspecialchars($annonce['nom_entreprise']); ?></span>
                        </div>
                        
                        <?php if ($annonce['heure_limite']): ?>
                            <div class="annonce-meta">
                                <span>⏰ Jusqu'à <?php echo date('H:i', strtotime($annonce['heure_limite'])); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <a href="detail-alimentaire.php?id=<?php echo $annonce['id']; ?>" 
                           class="btn btn-primary btn-block" 
                           onclick="event.stopPropagation();">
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

    <script>
        function initMap() {
            const mapElement = document.getElementById('map');
            if (!mapElement) return;
            
            
            const map = L.map('map').setView([36.7538, 3.0588], 12);
            
            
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
                                    <p style="margin: 0.3rem 0; font-weight: bold; color: #2ecc71;">${annonce.prix_reduit} DA</p>
                                    <p style="margin: 0.3rem 0; font-size: 0.9rem;">${annonce.nom_entreprise}</p>
                                    <a href="detail-alimentaire.php?id=${annonce.id}" style="color: #2ecc71; font-weight: 500;">Voir les détails</a>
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
