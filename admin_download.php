<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}
$currentUser = getCurrentUser();
if ($currentUser['type_compte'] != 'admin') {
    redirect('index.php');
}

$user_id = intval($_GET['user_id'] ?? 0);
$type = $_GET['type'] ?? '';

if ($user_id <= 0) {
    die('Invalid user');
}

if ($type !== 'certificate' && $type !== 'files') {
    die('Invalid type');
}

$stmt = $pdo->prepare("SELECT certificate, files FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$row = $stmt->fetch();
if (!$row) die('Utilisateur introuvable');

$data = $type === 'certificate' ? $row['certificate'] : $row['files'];
if ($data === null || $data === '') {
    echo 'Aucun document.';
    exit;
}


$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_buffer($finfo, $data) ?: 'application/octet-stream';
finfo_close($finfo);

header('Content-Type: ' . $mime);
header('Content-Length: ' . strlen($data));
header('Content-Disposition: inline; filename="document"');
echo $data;
exit;
