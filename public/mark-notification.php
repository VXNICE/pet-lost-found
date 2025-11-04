<?php
<?php
session_start();
require_once '../src/config/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['error' => 'unauthenticated']);
    exit;
}

$database = new Database();
$db = $database->getConnection();

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$action = $_POST['action'] ?? '';

if ($action === 'all') {
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$_SESSION['user']['id']]);
    echo json_encode(['ok' => true]);
    exit;
}

if ($id > 0) {
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $_SESSION['user']['id']]);
    echo json_encode(['ok' => true]);
    exit;
}

echo json_encode(['error' => 'invalid']);