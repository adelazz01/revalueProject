<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$currentUser = getCurrentUser();
$doc_user_id = intval($_GET['doc_user'] ?? 0);
$doc_user = null;
if ($doc_user_id > 0) {
    $stmt = $pdo->prepare("SELECT id, nom, prenom, email, type_compte, certificate, files FROM users WHERE id = ?");
    $stmt->execute([$doc_user_id]);
    $doc_user = $stmt->fetch();
}
if ($currentUser['type_compte'] != 'admin') {
    redirect('index.php');
}


$types = ['particulier', 'commercant', 'technicien', 'entreprise', 'admin'];
$users_by_type = [];
foreach ($types as $t) {
    $stmt = $pdo->prepare("SELECT id, nom, prenom, email, telephone, type_compte, nom_entreprise, actif, is_validated, date_inscription FROM users WHERE type_compte = ? ORDER BY date_inscription DESC");
    $stmt->execute([$t]);
    $users_by_type[$t] = $stmt->fetchAll();
}

$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration des utilisateurs - ReValue</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<header>
    <nav>
        <a href="index.php" class="logo">ReValue</a>
        <ul>
            <li><a href="index.php">Accueil</a></li>
            <li><a href="logout.php">Déconnexion</a></li>
        </ul>
    </nav>
</header>

<div class="container">
    <h1>Gestion des utilisateurs</h1>
    <?php if ($success == 'done'): ?>
        <div class="alert alert-success">Action réalisée avec succès.</div>
    <?php endif; ?>

    <div style="display:flex; gap:1.5rem; align-items:flex-start;">
        <div style="flex:1;">
        <?php foreach ($users_by_type as $type => $list): ?>
            <h2 style="margin-top:1.6rem; text-transform: capitalize;"><?php echo $type; ?>s</h2>
            <?php if (count($list) === 0): ?>
                <p>Aucun utilisateur de type <strong><?php echo $type; ?></strong>.</p>
            <?php else: ?>
                <table style="width:100%; border-collapse: collapse; margin-bottom:1.6rem;">
                    <thead>
                        <tr style="border-bottom:1px solid #eee; text-align:left;">
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Entreprise</th>
                            <th>Inscrit</th>
                            <th>Validé</th>
                            <th>Actif</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($list as $u): ?>
                        <tr style="border-bottom:1px solid #f5f5f5;">
                            <td><?php echo htmlspecialchars($u['prenom'].' '.$u['nom']); ?></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td><?php echo htmlspecialchars($u['nom_entreprise']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($u['date_inscription'])); ?></td>
                            <td><?php echo $u['is_validated'] ? 'Oui' : 'Non'; ?></td>
                            <td><?php echo $u['actif'] ? 'Oui' : 'Non'; ?></td>
                            <td style="display:flex; gap:0.4rem;">
                                <?php if (!$u['is_validated']): ?>
                                <form method="POST" action="admin_actions.php" style="display:inline;">
                                    <input type="hidden" name="action" value="validate_user">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <button class="btn btn-primary" type="submit">Valider</button>
                                </form>
                                <?php endif; ?>

                                <?php if ($u['actif']): ?>
                                <form method="POST" action="admin_actions.php" style="display:inline;" onsubmit="return confirm('Bannir cet utilisateur ?');">
                                    <input type="hidden" name="action" value="ban_user">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <button class="btn btn-warning" type="submit">Bannir</button>
                                </form>
                                <?php else: ?>
                                <form method="POST" action="admin_actions.php" style="display:inline;" onsubmit="return confirm('Débannir cet utilisateur ?');">
                                    <input type="hidden" name="action" value="unban_user">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <button class="btn btn-secondary" type="submit">Débannir</button>
                                </form>
                                <?php endif; ?>

                                <form method="POST" action="admin_actions.php" style="display:inline;" onsubmit="return confirm('Supprimer toutes les annonces de cet utilisateur ?');">
                                    <input type="hidden" name="action" value="delete_posts">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <button class="btn btn-danger" type="submit">Supprimer annonces</button>
                                </form>

                                <?php if ($type === 'commercant' || $type === 'entreprise'): ?>
                                    <button class="btn" type="button" onclick="showDocs(<?php echo $u['id']; ?>)">Voir documents</button>
                                <?php else: ?>
                                    <a class="btn" href="admin_user_view.php?user_id=<?php echo $u['id']; ?>">Détails</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endforeach; ?>
        </div>

        <div style="width:480px;">
            <div class="card">
                <div class="card-header">Documents</div>
                <div style="padding:1rem; min-height:220px;">
                    <?php if ($doc_user): ?>
                        <p><strong><?php echo htmlspecialchars($doc_user['prenom'] ?? $doc_user['nom']); ?> <?php echo htmlspecialchars($doc_user['nom'] ?? ''); ?></strong> — <?php echo htmlspecialchars($doc_user['type_compte']); ?></p>
                        <?php if ($doc_user['type_compte'] === 'commercant' || $doc_user['type_compte'] === 'entreprise'): ?>
                            <h4>KBIS</h4>
                            <?php if (!empty($doc_user['certificate'])): ?>
                                <iframe class="doc-embed" src="admin_download.php?user_id=<?php echo $doc_user['id']; ?>&type=certificate"></iframe>
                            <?php else: ?>
                                <p>Aucun KBIS disponible.</p>
                            <?php endif; ?>

                            <h4 style="margin-top:1rem;">RCS</h4>
                            <?php if (!empty($doc_user['files'])): ?>
                                <iframe class="doc-embed" src="admin_download.php?user_id=<?php echo $doc_user['id']; ?>&type=files"></iframe>
                            <?php else: ?>
                                <p>Aucun RCS disponible.</p>
                            <?php endif; ?>
                        <?php else: ?>
                            <p>Selectionnez un commercant ou une entreprise pour voir leurs documents.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p>Sélectionnez un commercant ou une entreprise à droite pour afficher KBIS / RCS.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<footer>
    <p>&copy; <?php echo date('Y'); ?> ReValue - Hackathon Anti-Gaspillage. Tous droits réservés.</p>
</footer>
</div>

<!-- Documents modal -->
<div id="docModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:10000; align-items:center; justify-content:center;"> 
    <div style="background:#fff; width:85%; max-width:1000px; max-height:90%; overflow:auto; border-radius:8px; padding:0.5rem; position:relative;">
        <button onclick="closeDocs()" style="position:absolute; right:8px; top:8px; background:#e74c3c; color:#fff; border:none; padding:6px 10px; border-radius:4px; cursor:pointer;">Fermer</button>
        <div style="padding:1rem;">
            <h3 id="docTitle">Documents</h3>
            <div id="docContent">
                <h4>KBIS</h4>
                <iframe id="kbisFrame" src="about:blank" style="width:100%; height:360px; border:1px solid #eee;"></iframe>
                <h4 style="margin-top:1rem;">RCS</h4>
                <iframe id="rcsFrame" src="about:blank" style="width:100%; height:360px; border:1px solid #eee;"></iframe>
            </div>
        </div>
    </div>
</div>

<script>
function showDocs(userId) {
    
    document.getElementById('kbisFrame').src = 'admin_download.php?user_id=' + encodeURIComponent(userId) + '&type=certificate';
    document.getElementById('rcsFrame').src = 'admin_download.php?user_id=' + encodeURIComponent(userId) + '&type=files';
    document.getElementById('docModal').style.display = 'flex';
    document.getElementById('docTitle').textContent = 'Documents utilisateur #' + userId;
}
function closeDocs() {
    
    document.getElementById('kbisFrame').src = 'about:blank';
    document.getElementById('rcsFrame').src = 'about:blank';
    document.getElementById('docModal').style.display = 'none';
}
</script>
</body>
</html>
