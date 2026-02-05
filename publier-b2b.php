<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$currentUser = getCurrentUser();

if ($currentUser['type_compte'] != 'entreprise') {
    redirect('index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type_dechet = $_POST['type_dechet'] ?? '';
    $quantite_estimee = trim($_POST['quantite_estimee'] ?? '');
    $unite = $_POST['unite'] ?? 'kg';
    $prix_propose = $_POST['prix_propose'] ?? 0;
    $frequence = $_POST['frequence'] ?? 'ponctuel';
    $adresse = trim($_POST['adresse'] ?? '');
    $latitude = $_POST['latitude'] ?? null;
    $longitude = $_POST['longitude'] ?? null;
    
    if (empty($titre) || empty($type_dechet) || empty($quantite_estimee) || empty($adresse)) {
        $error = "Tous les champs obligatoires doivent être remplis.";
    } else {
        $photo = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
            $max_size = 5 * 1024 * 1024; 
            
            if (in_array($_FILES['photo']['type'], $allowed_types) && $_FILES['photo']['size'] <= $max_size) {
                $upload_dir = 'uploads/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $photo = uniqid() . '.' . $extension;
                move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $photo);
            }
        }
        
        $stmt = $pdo->prepare("INSERT INTO annonces_b2b 
                               (user_id, titre, description, type_dechet, quantite_estimee, unite, prix_propose, frequence, adresse, latitude, longitude, photo) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([
            $currentUser['id'], $titre, $description, $type_dechet, $quantite_estimee, 
            $unite, $prix_propose ?: null, $frequence, $adresse, $latitude, $longitude, $photo
        ])) {
            $success = "Votre offre a été publiée avec succès !";
            $_POST = [];
        } else {
            $error = "Une erreur est survenue lors de la publication.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publier une Offre B2B - ReValue</title>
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
        <div style="max-width: 800px; margin: 0 auto;">
            <h1>Publier une Offre B2B</h1>
            <p style="color: #666; margin-bottom: 2rem;">Vendez vos déchets valorisables à d'autres entreprises</p>

            <div class="card">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Titre de l'offre *</label>
                        <input type="text" name="titre" class="form-control" required 
                               placeholder="Ex: Carton de récupération - Lot mensuel"
                               value="<?php echo htmlspecialchars($_POST['titre'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label>Type de déchet *</label>
                        <select name="type_dechet" class="form-control" required>
                            <option value="">Sélectionnez un type</option>
                            <option value="carton" <?php echo ($_POST['type_dechet'] ?? '') === 'carton' ? 'selected' : ''; ?>>Carton</option>
                            <option value="plastique" <?php echo ($_POST['type_dechet'] ?? '') === 'plastique' ? 'selected' : ''; ?>>Plastique</option>
                            <option value="metal" <?php echo ($_POST['type_dechet'] ?? '') === 'metal' ? 'selected' : ''; ?>>Métal</option>
                            <option value="bois" <?php echo ($_POST['type_dechet'] ?? '') === 'bois' ? 'selected' : ''; ?>>Bois</option>
                            <option value="electronique" <?php echo ($_POST['type_dechet'] ?? '') === 'electronique' ? 'selected' : ''; ?>>Électronique</option>
                            <option value="organique" <?php echo ($_POST['type_dechet'] ?? '') === 'organique' ? 'selected' : ''; ?>>Organique</option>
                            <option value="autre" <?php echo ($_POST['type_dechet'] ?? '') === 'autre' ? 'selected' : ''; ?>>Autre</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Description *</label>
                        <textarea name="description" class="form-control" rows="4" required
                                  placeholder="Décrivez vos déchets, qualité, conditions de récupération..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label>Quantité estimée *</label>
                            <input type="text" name="quantite_estimee" class="form-control" required 
                                   placeholder="Ex: 5, 10, etc."
                                   value="<?php echo htmlspecialchars($_POST['quantite_estimee'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label>Unité *</label>
                            <select name="unite" class="form-control" required>
                                <option value="kg" <?php echo ($_POST['unite'] ?? 'kg') === 'kg' ? 'selected' : ''; ?>>Kilogrammes (kg)</option>
                                <option value="tonnes" <?php echo ($_POST['unite'] ?? '') === 'tonnes' ? 'selected' : ''; ?>>Tonnes (t)</option>
                                <option value="m3" <?php echo ($_POST['unite'] ?? '') === 'm3' ? 'selected' : ''; ?>>Mètres cubes (m³)</option>
                                <option value="unites" <?php echo ($_POST['unite'] ?? '') === 'unites' ? 'selected' : ''; ?>>Unités</option>
                            </select>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label>Prix proposé (DA)</label>
                            <input type="number" step="0.01" name="prix_propose" class="form-control" 
                                   placeholder="Laissez vide pour négocier"
                                   value="<?php echo htmlspecialchars($_POST['prix_propose'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label>Fréquence *</label>
                            <select name="frequence" class="form-control" required>
                                <option value="ponctuel" <?php echo ($_POST['frequence'] ?? 'ponctuel') === 'ponctuel' ? 'selected' : ''; ?>>Ponctuel</option>
                                <option value="hebdomadaire" <?php echo ($_POST['frequence'] ?? '') === 'hebdomadaire' ? 'selected' : ''; ?>>Hebdomadaire</option>
                                <option value="mensuel" <?php echo ($_POST['frequence'] ?? '') === 'mensuel' ? 'selected' : ''; ?>>Mensuel</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Photo (document, facture, etc.)</label>
                        <input type="file" name="photo" class="form-control" accept="image/*">
                        <small style="color: #666;">Format JPG, PNG. Taille max: 5MB</small>
                    </div>

                    <div class="form-group">
                        <label>Adresse de récupération *</label>
                        <input type="text" name="adresse" id="adresse" class="form-control" required 
                               placeholder="Entrez l'adresse complète"
                               value="<?php echo htmlspecialchars($_POST['adresse'] ?? $currentUser['adresse'] ?? ''); ?>">
                        <small style="color: #666;">Tapez votre adresse et sélectionnez-la dans la liste pour la géolocaliser</small>
                    </div>

                    <input type="hidden" name="latitude" id="latitude">
                    <input type="hidden" name="longitude" id="longitude">

                    <div id="map" style="margin-bottom: 1.5rem;"></div>

                    <button type="submit" class="btn btn-primary btn-block">Publier l'offre</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        let map;
        let marker;
        
        function initMap() {
            const mapElement = document.getElementById('map');
            const addressInput = document.getElementById('adresse');
            
            if (!mapElement || !addressInput) return;
            
            try {
                const defaultLocation = [36.7538, 3.0588];
                
                map = L.map(mapElement).setView(defaultLocation, 13);
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(map);
                
                marker = L.marker(defaultLocation, {
                    draggable: true,
                    title: 'Glissez-déposez pour sélectionner l\'adresse'
                }).addTo(map);
                
                marker.on('dragend', function() {
                    const pos = marker.getLatLng();
                    mapElement.style.display = 'block';
                    
                    document.getElementById('latitude').value = pos.lat;
                    document.getElementById('longitude').value = pos.lng;
                });
                
                
                addressInput.addEventListener('change', function() {
                    const address = this.value;
                    
                    fetch(`https://nominatim.openstreetmap.org/search?q=${encodeURIComponent(address)}&format=json&limit=1`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.length > 0) {
                                const lat = parseFloat(data[0].lat);
                                const lng = parseFloat(data[0].lon);
                                
                                marker.setLatLng([lat, lng]);
                                map.setView([lat, lng], 13);
                                mapElement.style.display = 'block';
                                
                                document.getElementById('latitude').value = lat;
                                document.getElementById('longitude').value = lng;
                            }
                        })
                        .catch(error => console.error('Erreur géocodage:', error));
                });
            } catch (e) {
                console.error('Erreur initialisation carte:', e);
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
