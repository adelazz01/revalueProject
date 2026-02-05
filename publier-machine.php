<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$currentUser = getCurrentUser();

if ($currentUser['type_compte'] != 'particulier') {
    redirect('index.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type_annonce = $_POST['type_annonce'] ?? '';
    $categorie = $_POST['categorie'] ?? '';
    $marque = trim($_POST['marque'] ?? '');
    $modele = trim($_POST['modele'] ?? '');
    $prix_vente = $_POST['prix_vente'] ?? 0;
    $adresse = trim($_POST['adresse'] ?? '');
    $latitude = $_POST['latitude'] ?? null;
    $longitude = $_POST['longitude'] ?? null;
    
    if (empty($titre) || empty($type_annonce) || empty($categorie)) {
        $error = "Tous les champs obligatoires doivent être remplis.";
    } elseif ($type_annonce == 'vente' && $prix_vente <= 0) {
        $error = "Le prix doit être supérieur à 0 pour une vente.";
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
        
        $stmt = $pdo->prepare("INSERT INTO annonces_machines 
                               (user_id, titre, description, type_annonce, categorie, marque, modele, prix_vente, adresse, latitude, longitude, photo) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([
            $currentUser['id'], $titre, $description, $type_annonce, $categorie, 
            $marque, $modele, $prix_vente ?: null, $adresse ?: null, $latitude, $longitude, $photo
        ])) {
            $success = "Votre annonce a été publiée avec succès !";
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
    <title>Publier une Annonce Machine - ReValue</title>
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
        <div style="max-width: 800px; margin: 0 auto;">
            <h1>Publier une Annonce Machine</h1>
            <p style="color: #666; margin-bottom: 2rem;">Vendez ou proposez une réparation</p>

            <div class="card">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Type d'annonce *</label>
                        <select name="type_annonce" class="form-control" required onchange="document.getElementById('prix_group').style.display = this.value === 'vente' ? 'block' : 'none';">
                            <option value="">Sélectionnez un type</option>
                            <option value="vente" <?php echo ($_POST['type_annonce'] ?? '') === 'vente' ? 'selected' : ''; ?>>Vente</option>
                            <option value="reparation" <?php echo ($_POST['type_annonce'] ?? '') === 'reparation' ? 'selected' : ''; ?>>Demande de réparation</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Titre de l'annonce *</label>
                        <input type="text" name="titre" class="form-control" required 
                               placeholder="Ex: Lave-linge Samsung - À vendre"
                               value="<?php echo htmlspecialchars($_POST['titre'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label>Catégorie *</label>
                        <select name="categorie" class="form-control" required>
                            <option value="">Sélectionnez une catégorie</option>
                            <option value="electromenager" <?php echo ($_POST['categorie'] ?? '') === 'electromenager' ? 'selected' : ''; ?>>Électroménager</option>
                            <option value="informatique" <?php echo ($_POST['categorie'] ?? '') === 'informatique' ? 'selected' : ''; ?>>Informatique</option>
                            <option value="telephonie" <?php echo ($_POST['categorie'] ?? '') === 'telephonie' ? 'selected' : ''; ?>>Téléphonie</option>
                            <option value="outillage" <?php echo ($_POST['categorie'] ?? '') === 'outillage' ? 'selected' : ''; ?>>Outillage</option>
                            <option value="autre" <?php echo ($_POST['categorie'] ?? '') === 'autre' ? 'selected' : ''; ?>>Autre</option>
                        </select>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div class="form-group">
                            <label>Marque</label>
                            <input type="text" name="marque" class="form-control" 
                                   placeholder="Ex: Samsung, LG..."
                                   value="<?php echo htmlspecialchars($_POST['marque'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label>Modèle</label>
                            <input type="text" name="modele" class="form-control" 
                                   placeholder="Ex: WF-1200..."
                                   value="<?php echo htmlspecialchars($_POST['modele'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="form-group" id="prix_group" style="display: none;">
                        <label>Prix de vente (DA) *</label>
                        <input type="number" step="0.01" name="prix_vente" class="form-control" 
                               placeholder="Entrez le prix"
                               value="<?php echo htmlspecialchars($_POST['prix_vente'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label>Description *</label>
                        <textarea name="description" class="form-control" rows="5" required
                                  placeholder="Décrivez l'état, les défauts, les réparations effectuées, etc..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Photo de la machine</label>
                        <input type="file" name="photo" class="form-control" accept="image/*">
                        <small style="color: #666;">Format JPG, PNG. Taille max: 5MB</small>
                    </div>

                    <div class="form-group">
                        <label>Adresse (si vente)</label>
                        <input type="text" name="adresse" id="adresse" class="form-control" 
                               placeholder="Où retirer la machine ?"
                               value="<?php echo htmlspecialchars($_POST['adresse'] ?? ''); ?>">
                        <small style="color: #666;">Tapez votre adresse et sélectionnez-la dans la liste</small>
                    </div>

                    <input type="hidden" name="latitude" id="latitude">
                    <input type="hidden" name="longitude" id="longitude">

                    <div id="map" style="margin-bottom: 1.5rem; display: none;"></div>

                    <button type="submit" class="btn btn-primary btn-block">Publier l'annonce</button>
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
            document.addEventListener('DOMContentLoaded', function() {
                initMap();
                
                const typeSelect = document.querySelector('select[name="type_annonce"]');
                if (typeSelect && typeSelect.value) {
                    document.getElementById('prix_group').style.display = typeSelect.value === 'vente' ? 'block' : 'none';
                }
            });
        } else {
            initMap();
            
            const typeSelect = document.querySelector('select[name="type_annonce"]');
            if (typeSelect && typeSelect.value) {
                document.getElementById('prix_group').style.display = typeSelect.value === 'vente' ? 'block' : 'none';
            }
        }
    </script>

    <footer>
        <p>&copy; 2026 ReValue - Hackathon Anti-Gaspillage. Tous droits réservés.</p>
    </footer>
</body>
</html>
