<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$currentUser = getCurrentUser();

if ($currentUser['type_compte'] != 'commercant') {
    redirect('index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categorie = $_POST['categorie'] ?? '';
    $quantite = trim($_POST['quantite'] ?? '');
    $prix_initial = $_POST['prix_initial'] ?? 0;
    $prix_reduit = $_POST['prix_reduit'] ?? 0;
    $adresse_recuperation = trim($_POST['adresse_recuperation'] ?? '');
    $latitude = $_POST['latitude'] ?? null;
    $longitude = $_POST['longitude'] ?? null;
    $heure_limite = $_POST['heure_limite'] ?? null;
    $date_disponibilite = $_POST['date_disponibilite'] ?? date('Y-m-d');
    
    // Validation
    if (empty($titre) || empty($categorie) || empty($prix_reduit) || empty($adresse_recuperation)) {
        $error = "Tous les champs obligatoires doivent être remplis.";
    } elseif ($prix_reduit <= 0) {
        $error = "Le prix réduit doit être supérieur à 0.";
    } elseif ($prix_initial && $prix_reduit >= $prix_initial) {
        $error = "Le prix réduit doit être inférieur au prix initial.";
    } else {
        // Gestion de l'upload de photo
        $photo = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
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
        
        // Insertion dans la base de données
        $stmt = $pdo->prepare("INSERT INTO annonces_alimentaires 
                               (user_id, titre, description, categorie, quantite, prix_initial, prix_reduit, 
                                adresse_recuperation, latitude, longitude, heure_limite, date_disponibilite, photo) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([
            $currentUser['id'], $titre, $description, $categorie, $quantite, 
            $prix_initial, $prix_reduit, $adresse_recuperation, $latitude, $longitude, 
            $heure_limite, $date_disponibilite, $photo
        ])) {
            $success = "Votre annonce a été publiée avec succès !";
            // Réinitialiser le formulaire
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
    <title>Publier une Annonce - ReValue</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet-geocoder/1.7.1/leaflet-geocoder.min.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet-geocoder/1.7.1/leaflet-geocoder.umd.js"></script>
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">ReValue</a>
            <ul>
                <li><a href="index.php">Accueil</a></li>
                <li><a href="mes-annonces.php">Mes Annonces</a></li>
                <li><a href="publier-alimentaire.php">Publier</a></li>
                <li><a href="messages.php">Messages</a></li>
                <li><a href="mon-compte.php">Mon Compte</a></li>
                <li><a href="logout.php">Déconnexion</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <div style="max-width: 800px; margin: 0 auto;">
            <h1>Publier une Annonce Alimentaire</h1>
            <p style="color: #666; margin-bottom: 2rem;">Évitez le gaspillage et vendez vos invendus</p>

            <div class="card">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Titre de l'annonce *</label>
                        <input type="text" name="titre" class="form-control" required 
                               placeholder="Ex: Pain frais de la journée"
                               value="<?php echo htmlspecialchars($_POST['titre'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label>Catégorie *</label>
                        <select name="categorie" class="form-control" required>
                            <option value="">Sélectionnez une catégorie</option>
                            <option value="pain">Pain</option>
                            <option value="patisserie">Pâtisserie</option>
                            <option value="fruits_legumes">Fruits & Légumes</option>
                            <option value="viande">Viande</option>
                            <option value="poisson">Poisson</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="4" 
                                  placeholder="Décrivez votre produit..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Quantité</label>
                        <input type="text" name="quantite" class="form-control" 
                               placeholder="Ex: 10 baguettes, 2 kg, etc."
                               value="<?php echo htmlspecialchars($_POST['quantite'] ?? ''); ?>">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label>Prix initial (DA)</label>
                            <input type="number" step="0.01" name="prix_initial" class="form-control" 
                                   placeholder="Prix normal"
                                   value="<?php echo htmlspecialchars($_POST['prix_initial'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label>Prix réduit (DA) *</label>
                            <input type="number" step="0.01" name="prix_reduit" class="form-control" required 
                                   placeholder="Prix de vente"
                                   value="<?php echo htmlspecialchars($_POST['prix_reduit'] ?? ''); ?>">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label>Date de disponibilité *</label>
                            <input type="date" name="date_disponibilite" class="form-control" required 
                                   value="<?php echo $_POST['date_disponibilite'] ?? date('Y-m-d'); ?>"
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>

                        <div class="form-group">
                            <label>Heure limite de retrait</label>
                            <input type="time" name="heure_limite" class="form-control"
                                   value="<?php echo htmlspecialchars($_POST['heure_limite'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Photo du produit</label>
                        <input type="file" name="photo" class="form-control" accept="image/*">
                        <small style="color: #666;">Format JPG, PNG. Taille max: 5MB</small>
                    </div>

                    <div class="form-group">
                        <label>Adresse de récupération *</label>
                        <input type="text" name="adresse_recuperation" id="adresse" class="form-control" required 
                               placeholder="Entrez l'adresse complète"
                               value="<?php echo htmlspecialchars($_POST['adresse_recuperation'] ?? $currentUser['adresse'] ?? ''); ?>">
                        <small style="color: #666;">Tapez votre adresse et sélectionnez-la dans la liste pour la géolocaliser</small>
                    </div>

                    <input type="hidden" name="latitude" id="latitude">
                    <input type="hidden" name="longitude" id="longitude">

                    <div id="map" style="margin-bottom: 1.5rem;"></div>

                    <button type="submit" class="btn btn-primary btn-block">Publier l'annonce</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        let map;
        let marker;

        function geocodeAndSetMarker(address) {
            return fetch(`https://nominatim.openstreetmap.org/search?q=${encodeURIComponent(address)}&format=json&limit=1`)
                .then(response => response.json())
                .then(data => {
                    if (data && data.length > 0) {
                        const lat = parseFloat(data[0].lat);
                        const lng = parseFloat(data[0].lon);

                        marker.setLatLng([lat, lng]);
                        map.setView([lat, lng], 13);

                        document.getElementById('latitude').value = lat;
                        document.getElementById('longitude').value = lng;

                        marker.bindPopup(address).openPopup();
                        return { lat, lng };
                    }
                    return null;
                });
        }

        function initMap() {
            const mapElement = document.getElementById('map');
            if (!mapElement) return;

            try {
                const defaultLocation = [36.7538, 3.0588];

                map = L.map(mapElement).setView(defaultLocation, 13);

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(map);

                marker = L.marker(defaultLocation, { draggable: true }).addTo(map);

                marker.on('dragend', function() {
                    const pos = marker.getLatLng();
                    document.getElementById('latitude').value = pos.lat;
                    document.getElementById('longitude').value = pos.lng;
                });

                map.on('dblclick', function(e) {
                    const lat = e.latlng.lat;
                    const lng = e.latlng.lng;

                    marker.setLatLng([lat, lng]);
                    map.setView([lat, lng], 13);

                    document.getElementById('latitude').value = lat;
                    document.getElementById('longitude').value = lng;
                });

                const addressInput = document.getElementById('adresse');
                const latInput = document.getElementById('latitude');
                const lngInput = document.getElementById('longitude');

                const latVal = parseFloat(latInput.value);
                const lngVal = parseFloat(lngInput.value);
                if (!isNaN(latVal) && !isNaN(lngVal)) {
                    marker.setLatLng([latVal, lngVal]);
                    map.setView([latVal, lngVal], 13);
                } else if (addressInput && addressInput.value && addressInput.value.trim() !== '') {
                    geocodeAndSetMarker(addressInput.value.trim()).catch(() => {});
                }

                if (addressInput) {
                    addressInput.addEventListener('change', function() {
                        const address = this.value;
                        if (!address || address.trim() === '') return;
                        geocodeAndSetMarker(address.trim()).catch(error => console.error('Erreur géocodage:', error));
                    });

                    addressInput.addEventListener('blur', function() {
                        const address = this.value;
                        if (!address || address.trim() === '') return;
                        geocodeAndSetMarker(address.trim()).catch(() => {});
                    });
                }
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
