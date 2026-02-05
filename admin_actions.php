<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$currentUser = getCurrentUser();
if ($currentUser['type_compte'] != 'admin') {
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin_users.php');
}

$action = $_POST['action'] ?? '';
$user_id = intval($_POST['user_id'] ?? 0);

try {
    if ($action === 'validate_user' && $user_id > 0) {
        $stmt = $pdo->prepare("UPDATE users SET is_validated = 1 WHERE id = ?");
        $stmt->execute([$user_id]);
    } elseif ($action === 'ban_user' && $user_id > 0) {
        $stmt = $pdo->prepare("UPDATE users SET actif = 0 WHERE id = ?");
        $stmt->execute([$user_id]);
    } elseif ($action === 'unban_user' && $user_id > 0) {
        $stmt = $pdo->prepare("UPDATE users SET actif = 1 WHERE id = ?");
        $stmt->execute([$user_id]);
    } elseif ($action === 'delete_posts' && $user_id > 0) {
        $pdo->prepare("DELETE FROM annonces_alimentaires WHERE user_id = ?")->execute([$user_id]);
        $pdo->prepare("DELETE FROM annonces_machines WHERE user_id = ?")->execute([$user_id]);
        $pdo->prepare("DELETE FROM annonces_b2b WHERE user_id = ?")->execute([$user_id]);
        $pdo->prepare("DELETE FROM reservations WHERE user_id = ?")->execute([$user_id]);
    } elseif ($action === 'delete_post') {
        $post_type = $_POST['post_type'] ?? '';
        $post_id = intval($_POST['post_id'] ?? 0);
        $map = ['alimentaire' => 'annonces_alimentaires', 'machine' => 'annonces_machines', 'b2b' => 'annonces_b2b'];
        if ($post_id > 0 && isset($map[$post_type])) {
            $table = $map[$post_type];
            $pdo->prepare("DELETE FROM $table WHERE id = ?")->execute([$post_id]);
            
            $pdo->prepare("DELETE FROM reservations WHERE annonce_id = ?")->execute([$post_id]);
        }
    } elseif ($action === 'validate_post') {
        $post_type = $_POST['post_type'] ?? '';
        $post_id = intval($_POST['post_id'] ?? 0);
        $map = ['alimentaire' => 'annonces_alimentaires', 'machine' => 'annonces_machines', 'b2b' => 'annonces_b2b'];
        if ($post_id > 0 && isset($map[$post_type])) {
            $table = $map[$post_type];
            
            try {
                $pdo->prepare("UPDATE $table SET is_validated = 1 WHERE id = ?")->execute([$post_id]);
            } catch (Exception $e) {
                
                $pdo->prepare("UPDATE $table SET statut = 'disponible' WHERE id = ?")->execute([$post_id]);
            }
        }
    }
} catch (Exception $e) {
    
}

redirect('admin_users.php?success=done');
