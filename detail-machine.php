<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$currentUser = getCurrentUser();

$annonce_id = $_GET['id'] ?? 0;


$stmt = $pdo->prepare("SELECT am.*, u.nom, u.prenom, u.telephone, u.email, u.id as user_id, u.type_compte 
                       FROM annonces_machines am 
                       JOIN users u ON am.user_id = u.id 
                       WHERE am.id = ?");
$stmt->execute([$annonce_id]);
$annonce = $stmt->fetch();

if (!$annonce) {
    redirect('annonces-machines.php');
}


$stmt = $pdo->prepare("SELECT * FROM reservations WHERE annonce_id = ? AND type_annonce = 'machine' AND user_id = ?");
$stmt->execute([$annonce_id, $currentUser['id']]);
$reservation = $stmt->fetch();


$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$reservation) {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'reserver') {
        $stmt = $pdo->prepare("INSERT INTO reservations (annonce_id, user_id, type_annonce, statut) VALUES (?, ?, 'machine', 'en_attente')");
        if ($stmt->execute([$annonce_id, $currentUser['id']])) {
            $reservation = true;
            $message = "Intérêt confirmé ! Le propriétaire a été notifié.";
            
            
            $stmt = $pdo->prepare("INSERT INTO messages (expediteur_id, destinataire_id, annonce_type, annonce_id, message) 
                                   VALUES (?, ?, 'machine', ?, ?)");
            $stmt->execute([
                $currentUser['id'], 
                $annonce['user_id'],
                $annonce_id,
                $currentUser['prenom'] . ' ' . $currentUser['nom'] . ' est intéressé par: ' . $annonce['titre']
            ]);
        }
    }
}


$reservations_list = [];
if ($currentUser['id'] == $annonce['user_id']) {
    $stmt = $pdo->prepare("SELECT r.*, u.nom, u.prenom, u.telephone, u.email, u.type_compte FROM reservations r 
                           JOIN users u ON r.user_id = u.id 
                           WHERE r.annonce_id = ? AND r.type_annonce = 'machine' ORDER BY r.date_reservation DESC");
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
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">ReValue</a>
            <ul>
                <li><a href="index.php">Accueil</a></li>
                <li><a href="annonces-machines.php">Machines</a></li>
                <li><a href="messages.php">Messages</a></li>
                <li><a href="mon-compte.php">Mon Compte</a></li>
                <li><a href="logout.php">Déconnexion</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <a href="annonces-machines.php" style="color: #3498db; text-decoration: none;">← Retour aux annonces</a>
        
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 2rem;">
            
            <div>
                <?php if ($annonce['photo']): ?>
                    <img src="uploads/<?php echo htmlspecialchars($annonce['photo']); ?>" 
                         alt="<?php echo htmlspecialchars($annonce['titre']); ?>" 
                         style="width: 100%; border-radius: 8px; margin-bottom: 1.5rem;">
                <?php else: ?>
                    <div style="width: 100%; height: 300px; display: flex; align-items: center; justify-content: center; font-size: 5rem; background: linear-gradient(135deg, #3498db, #2980b9); color: white; border-radius: 8px; margin-bottom: 1.5rem;">
                        ⚙️
                    </div>
                <?php endif; ?>

                <div class="card">
                    <h2><?php echo htmlspecialchars($annonce['titre']); ?></h2>
                    
                    <div style="margin: 1.5rem 0;">
                        <span class="badge badge-info"><?php echo ucfirst(str_replace('_', ' ', $annonce['categorie'])); ?></span>
                        <span class="badge" style="background: <?php echo $annonce['type_annonce'] == 'vente' ? '#27ae60' : '#9b59b6'; ?>;">
                            <?php echo ucfirst($annonce['type_annonce']); ?>
                        </span>
                        <span class="badge" style="background: <?php echo $annonce['statut'] == 'disponible' ? '#27ae60' : ($annonce['statut'] == 'en_cours' ? '#f39c12' : ($annonce['statut'] == 'vendu' ? '#e74c3c' : '#9b59b6')); ?>;">
                            <?php echo ucfirst($annonce['statut']); ?>
                        </span>
                    </div>

                    <p style="color: #666; font-size: 1.1rem;"><?php echo nl2br(htmlspecialchars($annonce['description'] ?? '')); ?></p>

                    <div style="margin: 1.5rem 0; padding: 1.5rem; background: #f8f9fa; border-radius: 8px;">
                        <h3 style="margin-top: 0;">Spécifications</h3>
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="padding: 0.5rem 0; font-weight: bold; color: #7f8c8d;">Catégorie:</td>
                                <td style="padding: 0.5rem 0;"><?php echo ucfirst(str_replace('_', ' ', $annonce['categorie'])); ?></td>
                            </tr>
                            <?php if ($annonce['marque']): ?>
                            <tr>
                                <td style="padding: 0.5rem 0; font-weight: bold; color: #7f8c8d;">Marque:</td>
                                <td style="padding: 0.5rem 0;"><?php echo htmlspecialchars($annonce['marque']); ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if ($annonce['modele']): ?>
                            <tr>
                                <td style="padding: 0.5rem 0; font-weight: bold; color: #7f8c8d;">Modèle:</td>
                                <td style="padding: 0.5rem 0;"><?php echo htmlspecialchars($annonce['modele']); ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <td style="padding: 0.5rem 0; font-weight: bold; color: #7f8c8d;">Type:</td>
                                <td style="padding: 0.5rem 0;"><?php echo ucfirst($annonce['type_annonce']); ?></td>
                            </tr>
                            <?php if ($annonce['type_annonce'] == 'vente' && $annonce['prix_vente']): ?>
                            <tr>
                                <td style="padding: 0.5rem 0; font-weight: bold; color: #7f8c8d;">Prix:</td>
                                <td style="padding: 0.5rem 0; font-size: 1.3rem; color: #27ae60; font-weight: bold;">
                                    <?php echo number_format($annonce['prix_vente'], 2); ?> DA
                                </td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <td style="padding: 0.5rem 0; font-weight: bold; color: #7f8c8d;">Publié le:</td>
                                <td style="padding: 0.5rem 0;"><?php echo date('d/m/Y', strtotime($annonce['date_creation'])); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            
            <div>
                <div class="card" style="margin-bottom: 1.5rem;">
                    <h3><?php echo $annonce['type_annonce'] == 'vente' ? 'Vendeur' : 'Propriétaire'; ?></h3>
                    <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                        <div style="font-size: 3rem; margin-right: 1rem;">👤</div>
                        <div>
                            <div style="font-weight: bold; font-size: 1.1rem;">
                                <?php echo htmlspecialchars($annonce['prenom'] . ' ' . $annonce['nom']); ?>
                            </div>
                            <div style="color: #7f8c8d; font-size: 0.9rem;">
                                <?php echo ucfirst($annonce['type_compte']); ?>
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
                                    ✓ Vous avez signalé votre intérêt
                                </div>
                            <?php else: ?>
                                <form method="POST" action="">
                                    <input type="hidden" name="action" value="reserver">
                                    <button type="submit" class="btn btn-primary btn-block" <?php echo $annonce['statut'] != 'disponible' && $annonce['statut'] != 'en_cours' ? 'disabled' : ''; ?>>
                                        <?php echo $annonce['type_annonce'] == 'vente' ? 'Signaler mon intérêt' : 'Je peux réparer'; ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <a href="messages.php?contact=<?php echo $annonce['user_id']; ?>" class="btn btn-secondary btn-block" style="margin-top: 0.5rem;">
                                💬 Envoyer un message
                            </a>
                        </div>
                    <?php else: ?>
                        <div style="margin-top: 1rem;">
                            <a href="mes-annonces-machines.php" class="btn btn-secondary btn-block">Gérer cette annonce</a>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($currentUser['id'] == $annonce['user_id'] && count($reservations_list) > 0): ?>
                <div class="card">
                    <h3>Intéressés (<?php echo count($reservations_list); ?>)</h3>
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
                                Type: <?php echo ucfirst($res['type_compte']); ?>
                            </div>
                            <div style="color: #7f8c8d; font-size: 0.9rem;">
                                Intéressé le: <?php echo date('d/m/Y H:i', strtotime($res['date_reservation'])); ?>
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

    <footer>
        <p>&copy; 2026 ReValue - Hackathon Anti-Gaspillage. Tous droits réservés.</p>
    </footer>
</body>
</html>
