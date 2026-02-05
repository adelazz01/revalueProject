<?php
require_once 'config.php';

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ReValue - Plateforme Anti-Gaspillage</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">ReValue</a>
            <ul>
                <?php if (isLoggedIn()): ?>
                    <li><a href="index.php">Accueil</a></li>
                    <?php if ($currentUser['type_compte'] == 'commercant'): ?>
                        <li><a href="mes-annonces.php">Mes Annonces</a></li>
                        <li><a href="publier-alimentaire.php">Publier</a></li>
                    <?php elseif ($currentUser['type_compte'] == 'particulier'): ?>
                        <li><a href="annonces-alimentaires.php">Produits Alimentaires</a></li>
                        <li><a href="annonces-machines.php">Machines</a></li>
                        <li><a href="mes-annonces-machines.php">Mes Annonces</a></li>
                    <?php elseif ($currentUser['type_compte'] == 'technicien'): ?>
                        <li><a href="annonces-machines.php">Réparations</a></li>
                    <?php elseif ($currentUser['type_compte'] == 'entreprise'): ?>
                        <li><a href="annonces-b2b.php">Marché B2B</a></li>
                        <li><a href="publier-b2b.php">Publier</a></li>
                    <?php elseif ($currentUser['type_compte'] == 'admin'): ?>
                        <li><a href="admin_users.php">Gestion utilisateurs</a></li>
                        <li><a href="admin_posts.php">Gestion annonces</a></li>
                    <?php endif; ?>
                    <li><a href="messages.php">Messages</a></li>
                    <li><a href="mon-compte.php">Mon Compte</a></li>
                    <li><a href="logout.php">Déconnexion</a></li>
                <?php else: ?>
                    <li><a href="login.php">Connexion</a></li>
                    <li><a href="register.php">Inscription</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <div class="container">
        <?php if (!isLoggedIn()): ?>
            <div class="card" style="text-align: center; padding: 3rem;">
                <h1 style="font-size: 2.5rem; color: #2ecc71; margin-bottom: 1rem;">
                    Bienvenue sur ReValue
                </h1>
                <p style="font-size: 1.2rem; color: #666; margin-bottom: 2rem;">
                    La plateforme qui lutte contre le gaspillage et favorise l'économie circulaire
                </p>
                <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                    <a href="register.php" class="btn btn-primary" style="font-size: 1.1rem;">Créer un compte</a>
                    <a href="login.php" class="btn btn-secondary" style="font-size: 1.1rem;">Se connecter</a>
                </div>
            </div>

            <div class="annonces-grid" style="margin-top: 3rem;">
                <div class="card">
                    <h3 style="color: #2ecc71; margin-bottom: 1rem;">🥖 Pour les Commerçants</h3>
                    <p>Publiez vos invendus alimentaires et évitez le gaspillage tout en gagnant de l'argent.</p>
                </div>
                <div class="card">
                    <h3 style="color: #3498db; margin-bottom: 1rem;">🛒 Pour les Particuliers</h3>
                    <p>Récupérez des produits à prix réduit et réparez vos appareils avec des techniciens qualifiés.</p>
                </div>
                <div class="card">
                    <h3 style="color: #e74c3c; margin-bottom: 1rem;">🔧 Pour les Techniciens</h3>
                    <p>Trouvez des clients qui ont besoin de réparations et développez votre activité.</p>
                </div>
                <div class="card">
                    <h3 style="color: #f39c12; margin-bottom: 1rem;">🏢 Pour les Entreprises</h3>
                    <p>Vendez vos déchets valorisables à d'autres entreprises via notre plateforme B2B.</p>
                </div>
            </div>

        <?php else: ?>
            <h1 style="margin-bottom: 2rem;">Bonjour <?php echo htmlspecialchars($currentUser['prenom']); ?> !</h1>

            <?php if ($currentUser['type_compte'] == 'commercant'): ?>
                <div class="dashboard-stats">
                    <?php
                    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM annonces_alimentaires WHERE user_id = ? AND statut = 'disponible'");
                    $stmt->execute([$currentUser['id']]);
                    $stats_dispo = $stmt->fetch();
                    
                    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM annonces_alimentaires WHERE user_id = ? AND statut = 'vendu'");
                    $stmt->execute([$currentUser['id']]);
                    $stats_vendu = $stmt->fetch();
                    ?>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats_dispo['total']; ?></div>
                        <div class="stat-label">Annonces actives</div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #3498db, #2980b9);">
                        <div class="stat-number"><?php echo $stats_vendu['total']; ?></div>
                        <div class="stat-label">Produits vendus</div>
                    </div>
                </div>

                <div style="display: flex; gap: 1rem; margin-bottom: 2rem;">
                    <a href="publier-alimentaire.php" class="btn btn-primary">Publier une nouvelle annonce</a>
                    <a href="mes-annonces.php" class="btn btn-secondary">Gérer mes annonces</a>
                </div>

                <div class="card">
                    <div class="card-header">Mes dernières annonces</div>
                    <?php
                    $stmt = $pdo->prepare("SELECT * FROM annonces_alimentaires WHERE user_id = ? ORDER BY date_creation DESC LIMIT 5");
                    $stmt->execute([$currentUser['id']]);
                    $annonces = $stmt->fetchAll();
                    
                    if (count($annonces) > 0):
                    ?>
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="border-bottom: 2px solid #ecf0f1;">
                                    <th style="padding: 1rem; text-align: left;">Titre</th>
                                    <th style="padding: 1rem; text-align: left;">Prix</th>
                                    <th style="padding: 1rem; text-align: left;">Statut</th>
                                    <th style="padding: 1rem; text-align: left;">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($annonces as $annonce): ?>
                                <tr style="border-bottom: 1px solid #ecf0f1;">
                                    <td style="padding: 1rem;"><?php echo htmlspecialchars($annonce['titre']); ?></td>
                                    <td style="padding: 1rem;"><?php echo number_format($annonce['prix_reduit'], 2); ?> DA</td>
                                    <td style="padding: 1rem;">
                                        <span class="badge badge-<?php 
                                            echo $annonce['statut'] == 'disponible' ? 'success' : 
                                                ($annonce['statut'] == 'reserve' ? 'warning' : 'info'); 
                                        ?>">
                                            <?php echo ucfirst($annonce['statut']); ?>
                                        </span>
                                    </td>
                                    <td style="padding: 1rem;"><?php echo date('d/m/Y', strtotime($annonce['date_creation'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="color: #95a5a6; text-align: center; padding: 2rem;">Vous n'avez pas encore d'annonces. Commencez par en publier une !</p>
                    <?php endif; ?>
                </div>

            <?php elseif ($currentUser['type_compte'] == 'particulier'): ?>
                <div class="annonces-grid">
                    <div class="card" style="text-align: center;">
                        <h3 style="color: #2ecc71; margin-bottom: 1rem;">🥖 Produits Alimentaires</h3>
                        <p style="margin-bottom: 1.5rem;">Trouvez des produits à prix réduit près de chez vous</p>
                        <a href="annonces-alimentaires.php" class="btn btn-primary">Voir les offres</a>
                    </div>
                    <div class="card" style="text-align: center;">
                        <h3 style="color: #e74c3c; margin-bottom: 1rem;">🔧 Machines</h3>
                        <p style="margin-bottom: 1.5rem;">Vendez ou réparez vos appareils</p>
                        <a href="annonces-machines.php" class="btn btn-primary">Parcourir</a>
                    </div>
                </div>

            <?php elseif ($currentUser['type_compte'] == 'technicien'): ?>
                <div class="card">
                    <div class="card-header">Demandes de réparation disponibles</div>
                    <?php
                    $stmt = $pdo->query("SELECT am.*, u.nom, u.prenom, u.telephone 
                                        FROM annonces_machines am 
                                        JOIN users u ON am.user_id = u.id 
                                        WHERE am.type_annonce = 'reparation' 
                                        AND am.statut = 'disponible' 
                                        ORDER BY am.date_creation DESC 
                                        LIMIT 10");
                    $annonces = $stmt->fetchAll();
                    
                    if (count($annonces) > 0):
                    ?>
                        <div class="annonces-grid">
                            <?php foreach ($annonces as $annonce): ?>
                            <div class="annonce-card">
                                <div class="annonce-content">
                                    <div class="annonce-title"><?php echo htmlspecialchars($annonce['titre']); ?></div>
                                    <div class="annonce-description">
                                        <?php echo htmlspecialchars(substr($annonce['description'], 0, 100)) . '...'; ?>
                                    </div>
                                    <div class="annonce-meta">
                                        <span><?php echo ucfirst($annonce['categorie']); ?></span>
                                        <span><?php echo date('d/m/Y', strtotime($annonce['date_creation'])); ?></span>
                                    </div>
                                    <a href="detail-machine.php?id=<?php echo $annonce['id']; ?>" class="btn btn-primary btn-block">Voir les détails</a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="color: #95a5a6; text-align: center; padding: 2rem;">Aucune demande de réparation disponible pour le moment.</p>
                    <?php endif; ?>
                </div>

            <?php elseif ($currentUser['type_compte'] == 'entreprise'): ?>
                <div class="dashboard-stats">
                    <?php
                    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM annonces_b2b WHERE user_id = ? AND statut = 'disponible'");
                    $stmt->execute([$currentUser['id']]);
                    $stats_dispo = $stmt->fetch();
                    
                    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM annonces_b2b WHERE user_id = ? AND statut = 'vendu'");
                    $stmt->execute([$currentUser['id']]);
                    $stats_vendu = $stmt->fetch();
                    ?>
                    <div class="stat-card" style="background: linear-gradient(135deg, #f39c12, #e67e22);">
                        <div class="stat-number"><?php echo $stats_dispo['total']; ?></div>
                        <div class="stat-label">Offres actives</div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #2ecc71, #27ae60);">
                        <div class="stat-number"><?php echo $stats_vendu['total']; ?></div>
                        <div class="stat-label">Transactions réalisées</div>
                    </div>
                </div>

                <div style="display: flex; gap: 1rem; margin-bottom: 2rem;">
                    <a href="publier-b2b.php" class="btn btn-primary">Publier une offre B2B</a>
                    <a href="annonces-b2b.php" class="btn btn-secondary">Parcourir le marché</a>
                </div>

            <?php endif; ?>

        <?php endif; ?>
    </div>

    <footer>
        <p>&copy; 2026 ReValue - Hackathon Anti-Gaspillage. Tous droits réservés.</p>
    </footer>
</body>
</html>
