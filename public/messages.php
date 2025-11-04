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

// Get all conversations for the current user
$stmt = $db->prepare("
    SELECT DISTINCT
        CASE
            WHEN m.from_user = ? THEN m.to_user
            ELSE m.from_user
        END as other_user_id,
        u.name as other_user_name,
        m.report_type,
        m.report_id,
        MAX(m.created_at) as last_message_time,
        (SELECT message FROM messages WHERE (from_user = ? AND to_user = other_user_id) OR (from_user = other_user_id AND to_user = ?) ORDER BY created_at DESC LIMIT 1) as last_message,
        (SELECT COUNT(*) FROM messages WHERE to_user = ? AND from_user = other_user_id AND is_read = 0) as unread_count
    FROM messages m
    JOIN users u ON u.id = CASE
        WHEN m.from_user = ? THEN m.to_user
        ELSE m.from_user
    END
    WHERE m.from_user = ? OR m.to_user = ?
    GROUP BY other_user_id, u.name, m.report_type, m.report_id
    ORDER BY last_message_time DESC
");
$stmt->execute([
    $_SESSION['user']['id'],
    $_SESSION['user']['id'],
    $_SESSION['user']['id'],
    $_SESSION['user']['id'],
    $_SESSION['user']['id'],
    $_SESSION['user']['id'],
    $_SESSION['user']['id']
]);
$conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>My Messages - Pet Finder</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
body {
    background: linear-gradient(135deg,#1a1a2e 0%,#16213e 50%,#1a1a2e 100%);
}
body::before {
    content: '';
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: linear-gradient(135deg,rgba(103,58,183,0.1),rgba(81,45,168,0.1));
    z-index: 0;
}
main { position: relative; z-index: 1; }
</style>
</head>
<body class="min-h-screen text-white">
<nav class="backdrop-blur-md bg-white/5 border-b border-white/10">
  <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between">
    <a href="<?= BASE_URL ?>" class="text-xl font-bold">🐾 Pet Finder</a>
    <div class="flex items-center gap-4">
      <span class="text-sm text-white/80">Hello, <?= htmlspecialchars($_SESSION['user']['name']) ?></span>
      <a href="<?= BASE_URL ?>/dashboard.php" class="text-white/90">Lost Pets</a>
      <a href="<?= BASE_URL ?>/found-dashboard.php" class="text-white/90">Found Pets</a>
      <a href="<?= BASE_URL ?>/notifications.php" class="relative p-2 rounded hover:bg-white/10" title="Notifications">
        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V4a2 2 0 10-4 0v1.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
      </a>
      <a href="<?= BASE_URL ?>/messages.php" class="p-2 rounded hover:bg-white/10" title="Messages">
        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
        </svg>
      </a>
      <form method="post" action="<?= BASE_URL ?>/logout.php" class="inline-block m-0 p-0">
        <button type="submit" class="px-3 py-2 rounded bg-red-600 hover:bg-red-700 text-white text-sm">Logout</button>
      </form>
    </div>
  </div>
</nav>

<main class="max-w-4xl mx-auto px-4 py-8">
  <div class="flex items-center justify-between mb-6">
    <h1 class="text-3xl font-bold">My Messages</h1>
  </div>

  <div class="space-y-4">
    <?php if ($conversations): ?>
      <?php foreach ($conversations as $conv): ?>
        <div class="bg-white/5 rounded-lg p-4 border border-white/10 hover:bg-white/10 transition">
          <div class="flex items-center justify-between">
            <div class="flex-1">
              <div class="flex items-center gap-3 mb-2">
                <h3 class="text-lg font-semibold text-white">
                  Conversation with <?= htmlspecialchars($conv['other_user_name']) ?>
                </h3>
                <?php if ($conv['unread_count'] > 0): ?>
                  <span class="bg-red-500 text-white text-xs px-2 py-1 rounded-full">
                    <?= $conv['unread_count'] ?> new
                  </span>
                <?php endif; ?>
              </div>
              <p class="text-white/70 text-sm mb-1">
                Regarding: <?= ucfirst($conv['report_type']) ?> pet report #<?= $conv['report_id'] ?>
              </p>
              <p class="text-white/60 text-sm truncate">
                Last message: <?= htmlspecialchars(substr($conv['last_message'], 0, 100)) ?>...
              </p>
              <p class="text-white/50 text-xs mt-1">
                <?= date('M j, Y H:i', strtotime($conv['last_message_time'])) ?>
              </p>
            </div>
            <div class="ml-4">
              <a href="<?= BASE_URL ?>/message.php?to=<?= $conv['other_user_id'] ?>&report=<?= $conv['report_id'] ?>&type=<?= $conv['report_type'] ?>"
                 class="bg-gradient-to-r from-purple-500 to-pink-500 text-white px-4 py-2 rounded-lg shadow hover:from-purple-600 hover:to-pink-600 transition">
                View Conversation
              </a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="bg-white/5 rounded-lg p-8 border border-white/10 text-center">
        <svg class="w-16 h-16 text-white/30 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
        </svg>
        <h3 class="text-xl font-semibold text-white mb-2">No messages yet</h3>
        <p class="text-white/70">Start a conversation by messaging pet owners from the dashboard.</p>
        <a href="<?= BASE_URL ?>/dashboard.php" class="inline-block mt-4 bg-gradient-to-r from-teal-400 to-green-400 text-black px-4 py-2 rounded-lg shadow hover:from-teal-500 hover:to-green-500 transition">
          Browse Lost Pets
        </a>
      </div>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
