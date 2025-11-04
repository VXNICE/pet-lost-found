<?php
session_start();
require_once '../src/config/database.php';

if (!defined('BASE_URL')) define('BASE_URL', '/pet-lost-found/public');

// ✅ Require user login
if (!isset($_SESSION['user'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// ✅ Sanitize input
$type = ($_POST['type'] ?? 'lost') === 'found' ? 'found' : 'lost';
$report_id = (int)($_POST['report_id'] ?? 0);
$comment = trim($_POST['comment'] ?? '');

if ($report_id <= 0 || $comment === '') {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

try {
    // ✅ Insert comment
    $stmt = $db->prepare("
        INSERT INTO comments (user_id, report_type, report_id, comment, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$_SESSION['user']['id'], $type, $report_id, $comment]);

    // ✅ Get report owner
    if ($type === 'lost') {
        $ownerQ = $db->prepare("SELECT user_id FROM lost_reports WHERE id = ? LIMIT 1");
    } else {
        $ownerQ = $db->prepare("SELECT user_id FROM found_reports WHERE id = ? LIMIT 1");
    }
    $ownerQ->execute([$report_id]);
    $owner = $ownerQ->fetch(PDO::FETCH_ASSOC);

    // ✅ Create notification for report owner (use correct table structure)
    if ($owner && $owner['user_id'] != $_SESSION['user']['id']) {
        $notifMsg = $_SESSION['user']['name'] . " commented: " . substr($comment, 0, 100);
        $nstmt = $db->prepare("
            INSERT INTO notifications (user_id, actor_id, message, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $nstmt->execute([$owner['user_id'], $_SESSION['user']['id'], $notifMsg]);
    }

    // ✅ Redirect back
    header('Location: ' . BASE_URL . "/view.php?type={$type}&id={$report_id}");
    exit;

} catch (PDOException $e) {
    echo "<pre>❌ SQL Error: " . htmlspecialchars($e->getMessage()) . "</pre>";
    exit;
}
?>
