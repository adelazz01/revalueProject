<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$currentUser = getCurrentUser();

$annonce_id = $_GET['id'] ?? 0;


$stmt = $pdo->prepare("SELECT a.*, u.nom, u.prenom, u.nom_entreprise, u.telephone, u.email, u.id as user_id 
                       FROM annonces_alimentaires a 
                       JOIN users u ON a.user_id = u.id 
                       WHERE a.id = ?");
$stmt->execute([$annonce_id]);
$annonce = $stmt->fetch();

if (!$annonce) {
    redirect('annonces-alimentaires.php');
}


$stmt = $pdo->prepare("SELECT * FROM reservations WHERE annonce_id = ? AND type_annonce = 'alimentaire' AND user_id = ?");
$stmt->execute([$annonce_id, $currentUser['id']]);
$reservation = $stmt->fetch();


$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$reservation) {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'reserver') {
        $stmt = $pdo->prepare("INSERT INTO reservations (annonce_id, user_id, type_annonce, statut) VALUES (?, ?, 'alimentaire', 'en_attente')");
        if ($stmt->execute([$annonce_id, $currentUser['id']])) {
            $reservation = true;
            $message = "Réservation confirmée ! Le commerçant a été notifié.";
            
            
            $stmt = $pdo->prepare("INSERT INTO messages (expediteur_id, destinataire_id, annonce_type, annonce_id, message) 
                                   VALUES (?, ?, 'alimentaire', ?, ?)");
            $stmt->execute([
                $currentUser['id'], 
                $annonce['user_id'],
                $annonce_id,
                $currentUser['prenom'] . ' ' . $currentUser['nom'] . ' souhaite réserver votre annonce: ' . $annonce['titre']
            ]);
        }
    }
}


$reservations_list = [];
if ($currentUser['id'] == $annonce['user_id']) {
    $stmt = $pdo->prepare("SELECT r.*, u.nom, u.prenom, u.telephone, u.email FROM reservations r 
                           JOIN users u ON r.user_id = u.id 
                           WHERE r.annonce_id = ? AND r.type_annonce = 'alimentaire' ORDER BY r.date_reservation DESC");
    $stmt->execute([$annonce_id]);
    $reservations_list = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($annonce['titre']); ?> - ReValue</title>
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
                <li><a href="messages.php">Messages</a></li>
                <li><a href="mon-compte.php">Mon Compte</a></li>
                <li><a href="logout.php">Déconnexion</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <a href="annonces-alimentaires.php" style="color: #f39c12; text-decoration: none;">← Retour aux annonces</a>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 2rem;">
            
            <div>
                <?php if ($annonce['photo']): ?>
                    <img src="uploads/<?php echo htmlspecialchars($annonce['photo']); ?>" 
                         alt="<?php echo htmlspecialchars($annonce['titre']); ?>" 
                         style="width: 100%; border-radius: 8px; margin-bottom: 1.5rem;">
                <?php else: ?>
                    <div style="width: 100%; height: 300px; display: flex; align-items: center; justify-content: center; font-size: 5rem; background: linear-gradient(135deg, #27ae60, #229954); color: white; border-radius: 8px; margin-bottom: 1.5rem;">
                        🍎
                    </div>
                <?php endif; ?>

                <div class="card">
                    <h2><?php echo htmlspecialchars($annonce['titre']); ?></h2>
                    
                    <div style="margin: 1.5rem 0;">
                        <span class="badge badge-info"><?php echo ucfirst(str_replace('_', ' ', $annonce['categorie'])); ?></span>
                        <span class="badge" style="background: <?php echo $annonce['statut'] == 'disponible' ? '#27ae60' : ($annonce['statut'] == 'reserve' ? '#f39c12' : '#e74c3c'); ?>;">
                            <?php echo ucfirst($annonce['statut']); ?>
                        </span>
                    </div>

                    <p style="color: #666; font-size: 1.1rem;"><?php echo nl2br(htmlspecialchars($annonce['description'] ?? '')); ?></p>

                    <div style="margin: 1.5rem 0; padding: 1.5rem; background: #f8f9fa; border-radius: 8px;">
                        <h3 style="margin-top: 0;">Informations</h3>
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="padding: 0.5rem 0; font-weight: bold; color: #7f8c8d;">Quantité:</td>
                                <td style="padding: 0.5rem 0;"><?php echo htmlspecialchars($annonce['quantite'] ?? 'N/A'); ?></td>
                            </tr>
                            <tr>
                                <td style="padding: 0.5rem 0; font-weight: bold; color: #7f8c8d;">Prix initial:</td>
                                <td style="padding: 0.5rem 0; text-decoration: line-through;">
                                    <?php echo number_format($annonce['prix_initial'] ?? 0, 2); ?> DA
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 0.5rem 0; font-weight: bold; color: #7f8c8d;">Prix réduit:</td>
                                <td style="padding: 0.5rem 0; font-size: 1.3rem; color: #27ae60; font-weight: bold;">
                                    <?php echo number_format($annonce['prix_reduit'], 2); ?> DA
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 0.5rem 0; font-weight: bold; color: #7f8c8d;">Économie:</td>
                                <td style="padding: 0.5rem 0;">
                                    <?php 
                                    if ($annonce['prix_initial']) {
                                        $economie = (($annonce['prix_initial'] - $annonce['prix_reduit']) / $annonce['prix_initial']) * 100;
                                        echo number_format($economie, 0) . '%';
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 0.5rem 0; font-weight: bold; color: #7f8c8d;">Disponible le:</td>
                                <td style="padding: 0.5rem 0;"><?php echo date('d/m/Y', strtotime($annonce['date_disponibilite'])); ?></td>
                            </tr>
                            <?php if ($annonce['heure_limite']): ?>
                            <tr>
                                <td style="padding: 0.5rem 0; font-weight: bold; color: #7f8c8d;">Retrait avant:</td>
                                <td style="padding: 0.5rem 0;"><?php echo substr($annonce['heure_limite'], 0, 5); ?></td>
                            </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>


            <div>
                <div class="card" style="margin-bottom: 1.5rem;">
                    <h3>Localisation</h3>
                    <div id="map" style="height: 300px; margin: 1rem 0; border-radius: 8px;"></div>
                    <p style="color: #666; font-size: 0.95rem; margin: 1rem 0 0 0;">
                        <strong>Adresse:</strong><br>
                        <?php echo htmlspecialchars($annonce['adresse_recuperation']); ?>
                    </p>
                </div>

                <div class="card" style="margin-bottom: 1.5rem;">
                    <h3>Commerçant</h3>
                    <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                        <div style="font-size: 3rem; margin-right: 1rem;">🏪</div>
                        <div>
                            <div style="font-weight: bold; font-size: 1.1rem;">
                                <?php echo htmlspecialchars($annonce['nom_entreprise'] ?? ($annonce['prenom'] . ' ' . $annonce['nom'])); ?>
                            </div>
                            <div style="color: #7f8c8d; font-size: 0.9rem;">
                                <?php echo htmlspecialchars($annonce['prenom'] . ' ' . $annonce['nom']); ?>
                            </div>
                        </div>
                    </div>
                    
                    <div style="padding: 1rem 0; border-top: 1px solid #ecf0f1; border-bottom: 1px solid #ecf0f1;">
                        <div style="margin: 0.5rem 0;">
                            <span style="color: #7f8c8d;">📞 </span>
                            <?php echo htmlspecialchars($annonce['telephone'] ?? 'Non disponible'); ?>
                        </div>
                        <div style="margin: 0.5rem 0;">
                            <span style="color: #7f8c8d;">✉️ </span>
                            <?php echo htmlspecialchars($annonce['email']); ?>
                        </div>
                    </div>

                    <?php if ($currentUser['id'] != $annonce['user_id']): ?>
                        <div style="margin-top: 1rem;">
                            <?php if ($reservation): ?>
                                <div class="alert alert-success" style="margin: 0;">
                                    ✓ Vous avez réservé cette annonce
                                </div>
                            <?php else: ?>
                                <form method="POST" action="">
                                    <input type="hidden" name="action" value="reserver">
                                    <button type="submit" class="btn btn-primary btn-block" <?php echo $annonce['statut'] != 'disponible' ? 'disabled' : ''; ?>>
                                        Réserver cette annonce
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <a href="messages.php?contact=<?php echo $annonce['user_id']; ?>" class="btn btn-secondary btn-block" style="margin-top: 0.5rem;">
                                Envoyer un message
                            </a>
                        </div>
                    <?php else: ?>
                        <div style="margin-top: 1rem;">
                            <a href="mes-annonces.php" class="btn btn-secondary btn-block">Gérer cette annonce</a>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($currentUser['id'] == $annonce['user_id'] && count($reservations_list) > 0): ?>
                <div class="card">
                    <h3>Réservations (<?php echo count($reservations_list); ?>)</h3>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php foreach ($reservations_list as $res): ?>
                        <div style="padding: 1rem; border-bottom: 1px solid #ecf0f1;">
                            <div style="font-weight: bold;">
                                <?php echo htmlspecialchars($res['prenom'] . ' ' . $res['nom']); ?>
                            </div>
                            <div style="color: #7f8c8d; font-size: 0.9rem;">
                                <?php echo htmlspecialchars($res['email']); ?> | <?php echo htmlspecialchars($res['telephone']); ?>
                            </div>
                            <div style="color: #7f8c8d; font-size: 0.9rem;">
                                Réservé le: <?php echo date('d/m/Y H:i', strtotime($res['date_reservation'])); ?>
                            </div>
                            <div style="margin-top: 0.5rem;">
                                <span class="badge badge-info"><?php echo ucfirst($res['statut']); ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($message): ?>
        <script>
            alert("<?php echo htmlspecialchars($message); ?>");
        </script>
        <?php endif; ?>
    </div>

    <script>
        function initMap() {
            const mapElement = document.getElementById('map');
            if (!mapElement) return;
            
            const location = [
                <?php echo floatval($annonce['latitude'] ?? 36.7538); ?>,
                <?php echo floatval($annonce['longitude'] ?? 3.0588); ?>
            ];

            try {
                const map = L.map('map').setView(location, 15);
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(map);

                
                L.marker(location, {
                    title: "<?php echo htmlspecialchars($annonce['titre']); ?>"
                }).addTo(map).bindPopup("<strong><?php echo htmlspecialchars($annonce['titre']); ?></strong>");

                
                <?php if ($currentUser['latitude'] && $currentUser['longitude']): ?>
                const userLocation = [
                    <?php echo floatval($currentUser['latitude']); ?>,
                    <?php echo floatval($currentUser['longitude']); ?>
                ];
                
                L.marker(userLocation, {
                    title: "Votre position",
                    icon: L.icon({
                        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-blue.png',
                        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
                        iconSize: [25, 41],
                        iconAnchor: [12, 41],
                        popupAnchor: [1, -34],
                        shadowSize: [41, 41]
                    })
                }).addTo(map).bindPopup("Votre position");
                <?php endif; ?>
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
