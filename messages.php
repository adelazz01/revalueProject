<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$currentUser = getCurrentUser();

// Récupérer les conversations
$stmt = $pdo->prepare("
    SELECT DISTINCT 
        CASE 
            WHEN m.expediteur_id = ? THEN m.destinataire_id 
            ELSE m.expediteur_id 
        END as contact_id,
        u.nom, u.prenom, u.type_compte,
        (SELECT message FROM messages 
         WHERE (expediteur_id = ? AND destinataire_id = contact_id) 
            OR (expediteur_id = contact_id AND destinataire_id = ?)
         ORDER BY date_envoi DESC LIMIT 1) as dernier_message,
        (SELECT date_envoi FROM messages 
         WHERE (expediteur_id = ? AND destinataire_id = contact_id) 
            OR (expediteur_id = contact_id AND destinataire_id = ?)
         ORDER BY date_envoi DESC LIMIT 1) as derniere_date,
        (SELECT COUNT(*) FROM messages 
         WHERE expediteur_id = contact_id 
           AND destinataire_id = ? 
           AND lu = 0) as non_lus
    FROM messages m
    JOIN users u ON u.id = CASE 
        WHEN m.expediteur_id = ? THEN m.destinataire_id 
        ELSE m.expediteur_id 
    END
    WHERE m.expediteur_id = ? OR m.destinataire_id = ?
    ORDER BY derniere_date DESC
");

$stmt->execute([
    $currentUser['id'], $currentUser['id'], $currentUser['id'],
    $currentUser['id'], $currentUser['id'], $currentUser['id'],
    $currentUser['id'], $currentUser['id'], $currentUser['id']
]);

$conversations = $stmt->fetchAll();

// Conversation active
$contact_id = $_GET['contact'] ?? ($conversations[0]['contact_id'] ?? null);
$contact = null;

if ($contact_id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$contact_id]);
    $contact = $stmt->fetch();
    
    // Marquer les messages comme lus
    $stmt = $pdo->prepare("UPDATE messages SET lu = 1 WHERE expediteur_id = ? AND destinataire_id = ?");
    $stmt->execute([$contact_id, $currentUser['id']]);
    
    // Récupérer les messages
    $stmt = $pdo->prepare("
        SELECT m.*, u.nom, u.prenom 
        FROM messages m
        JOIN users u ON u.id = m.expediteur_id
        WHERE (m.expediteur_id = ? AND m.destinataire_id = ?) 
           OR (m.expediteur_id = ? AND m.destinataire_id = ?)
        ORDER BY m.date_envoi ASC
    ");
    $stmt->execute([$currentUser['id'], $contact_id, $contact_id, $currentUser['id']]);
    $messages = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['message'])) {
    $message = trim($_POST['message']);
    $destinataire = $_POST['destinataire'];
    
    if (!empty($message) && !empty($destinataire)) {
        $stmt = $pdo->prepare("INSERT INTO messages (expediteur_id, destinataire_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$currentUser['id'], $destinataire, $message]);
        
        redirect("messages.php?contact=$destinataire");
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - ReValue</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">ReValue</a>
            <ul>
                <li><a href="index.php">Accueil</a></li>
                <li><a href="messages.php">Messages</a></li>
                <li><a href="mon-compte.php">Mon Compte</a></li>
                <li><a href="logout.php">Déconnexion</a></li>
            </ul>
        </nav>
    </header>

    <div class="container">
        <h1>Messagerie</h1>

        <div class="chat-container">
            <div class="chat-list">
                <?php if (count($conversations) > 0): ?>
                    <?php foreach ($conversations as $conv): ?>
                    <div class="chat-item <?php echo $conv['contact_id'] == $contact_id ? 'active' : ''; ?>" 
                         onclick="window.location.href='messages.php?contact=<?php echo $conv['contact_id']; ?>'">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 0.5rem;">
                            <strong><?php echo htmlspecialchars($conv['prenom'] . ' ' . $conv['nom']); ?></strong>
                            <?php if ($conv['non_lus'] > 0): ?>
                                <span class="badge badge-danger"><?php echo $conv['non_lus']; ?></span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size: 0.85rem; color: #666;">
                            <?php echo htmlspecialchars(substr($conv['dernier_message'], 0, 50)) . '...'; ?>
                        </div>
                        <div style="font-size: 0.75rem; color: #999; margin-top: 0.3rem;">
                            <?php 
                            $date = new DateTime($conv['derniere_date']);
                            $now = new DateTime();
                            $diff = $now->diff($date);
                            
                            if ($diff->days == 0) {
                                echo $date->format('H:i');
                            } elseif ($diff->days == 1) {
                                echo 'Hier';
                            } else {
                                echo $date->format('d/m/Y');
                            }
                            ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="padding: 2rem; text-align: center; color: #95a5a6;">
                        <p>Aucune conversation</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="chat-messages">
                <?php if ($contact): ?>
                    <div style="padding: 1rem; border-bottom: 1px solid #ecf0f1; background: white;">
                        <strong><?php echo htmlspecialchars($contact['prenom'] . ' ' . $contact['nom']); ?></strong>
                        <div style="font-size: 0.85rem; color: #666;">
                            <?php echo ucfirst($contact['type_compte']); ?>
                            <?php if ($contact['telephone']): ?>
                                • <?php echo htmlspecialchars($contact['telephone']); ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="messages-area" id="messagesArea">
                        <?php if (isset($messages) && count($messages) > 0): ?>
                            <?php foreach ($messages as $msg): ?>
                            <div class="message <?php echo $msg['expediteur_id'] == $currentUser['id'] ? 'message-sent' : 'message-received'; ?>">
                                <div><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                                <div style="font-size: 0.75rem; opacity: 0.8; margin-top: 0.3rem;">
                                    <?php echo date('H:i', strtotime($msg['date_envoi'])); ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="text-align: center; padding: 2rem; color: #95a5a6;">
                                Aucun message. Commencez la conversation !
                            </div>
                        <?php endif; ?>
                    </div>

                    <form method="POST" action="" class="message-input">
                        <input type="hidden" name="destinataire" value="<?php echo $contact_id; ?>">
                        <input type="text" name="message" class="form-control" 
                               placeholder="Écrivez votre message..." required>
                        <button type="submit" class="btn btn-primary">Envoyer</button>
                    </form>
                <?php else: ?>
                    <div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #95a5a6;">
                        <p>Sélectionnez une conversation pour commencer</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        const messagesArea = document.getElementById('messagesArea');
        if (messagesArea) {
            messagesArea.scrollTop = messagesArea.scrollHeight;
        }

        <?php if ($contact_id): ?>
        setInterval(function() {
            location.reload();
        }, 10000);
        <?php endif; ?>
    </script>

    <footer>
        <p>&copy; 2026 ReValue - Hackathon Anti-Gaspillage. Tous droits réservés.</p>
    </footer>
</body>
</html>
