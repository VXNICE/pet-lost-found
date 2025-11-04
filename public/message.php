<?php
session_start();
require_once '../src/config/database.php';

if (!defined('BASE_URL')) define('BASE_URL', '/pet-lost-found/public');
if (!isset($_SESSION['user'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

$to = (int)($_GET['to'] ?? 0);
$report = (int)($_GET['report'] ?? 0);
$type = ($_GET['type'] ?? 'lost') === 'found' ? 'found' : 'lost';

if ($to <= 0 || $report <= 0) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

// send message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $text = trim($_POST['message'] ?? '');
    if ($text !== '') {
        $stmt = $db->prepare("INSERT INTO messages (from_user, to_user, report_type, report_id, message, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$_SESSION['user']['id'], $to, $type, $report, $text]);

        // Create notification for recipient
        $notification_text = "You have a new message from " . $_SESSION['user']['name'] . " regarding a " . $type . " pet report.";
        $notification_link = "/message.php?to=" . $_SESSION['user']['id'] . "&report=" . $report . "&type=" . $type;
        $stmt = $db->prepare("INSERT INTO notifications (user_id, message, link, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$to, $notification_text, $notification_link]);

        header('Location: ' . BASE_URL . "/message.php?to={$to}&report={$report}&type={$type}");
        exit;
    }
}

// load thread
$stmt = $db->prepare("
    SELECT m.*, u.name as sender_name
    FROM messages m
    JOIN users u ON m.from_user = u.id
    WHERE (m.from_user = ? AND m.to_user = ?) OR (m.from_user = ? AND m.to_user = ?)
    AND m.report_id = ? AND m.report_type = ?
    ORDER BY m.created_at ASC
");
$stmt->execute([$_SESSION['user']['id'], $to, $to, $_SESSION['user']['id'], $report, $type]);
$thread = $stmt->fetchAll(PDO::FETCH_ASSOC);

// get recipient name
$stmt = $db->prepare("SELECT id, name FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$to]);
$recipient = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Messages</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
body {
    background-color: #1a1a1a;
}
.gradient-bg {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(45deg, #1a1a1a, #2d3748);
    z-index: -1;
}
</style>
</head>
<body class="min-h-screen text-white relative">
<div class="gradient-bg"></div>

<div class="max-w-3xl mx-auto p-6 relative">
    <a href="<?= BASE_URL ?>/dashboard.php" class="text-white/70 hover:text-white flex items-center gap-2 mb-6">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
        Back to Dashboard
    </a>

    <div class="backdrop-blur-md bg-white/10 border border-white/20 rounded-xl p-8">
        <h1 class="text-2xl font-bold text-white mb-6">Conversation with <?= htmlspecialchars($recipient['name'] ?? 'User') ?></h1>

        <div class="space-y-4 mb-6 max-h-96 overflow-y-auto">
            <?php if ($thread): foreach ($thread as $m): ?>
                <div class="<?= $m['from_user'] === $_SESSION['user']['id'] ? 'text-right' : 'text-left' ?>">
                    <div class="inline-block p-3 rounded-lg <?= $m['from_user'] === $_SESSION['user']['id'] ? 'bg-teal-500/20 border border-teal-400/30' : 'bg-white/10 border border-white/20' ?>">
                        <div class="text-sm text-white"><?= htmlspecialchars($m['message']) ?></div>
                        <div class="text-xs text-white/50 mt-1"><?= date('M j, Y H:i', strtotime($m['created_at'])) ?></div>
                    </div>
                </div>
            <?php endforeach; else: ?>
                <p class="text-white/70">No messages yet. Start the conversation.</p>
            <?php endif; ?>
        </div>

        <form method="post" class="space-y-4">
            <div>
                <label class="block text-white/70 text-sm mb-2">Message</label>
                <textarea name="message" rows="3" class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-teal-400" placeholder="Write a message..." required></textarea>
            </div>
            <div class="flex gap-4">
                <button type="submit"
                        class="bg-gradient-to-r from-teal-400 to-green-400 text-white font-semibold px-6 py-3 rounded-lg shadow hover:from-teal-500 hover:to-green-500 transition-all duration-200">
                    Send Message
                </button>
                <a href="<?= BASE_URL ?>/view.php?type=<?= $type ?>&id=<?= $report ?>"
                   class="px-6 py-3 border border-white/20 rounded-lg text-white/70 hover:text-white hover:border-white/40 transition-all duration-200">
                    View Report
                </a>
            </div>
        </form>
    </div>
</div>
</body>
</html>
