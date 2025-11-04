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

// Mark single as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read_id'])) {
    $id = (int)$_POST['mark_read_id'];
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $_SESSION['user']['id']]);
    header('Location: ' . BASE_URL . '/notifications.php');
    exit;
}

// Mark all read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all'])) {
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$_SESSION['user']['id']]);
    header('Location: ' . BASE_URL . '/notifications.php');
    exit;
}

// Fetch notifications
$stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 100");
$stmt->execute([$_SESSION['user']['id']]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Notifications</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
body {
  background: radial-gradient(circle at top left, #1a1a2e 0%, #16213e 50%, #0f172a 100%);
  color: #f1f5f9;
  font-family: 'Inter', sans-serif;
}
.card-gradient {
  background: linear-gradient(145deg, rgba(255,255,255,0.06), rgba(255,255,255,0.02));
  backdrop-filter: blur(12px);
  border: 1px solid rgba(255,255,255,0.1);
}
.hover-fade {
  transition: all 0.3s ease;
}
.hover-fade:hover {
  background-color: rgba(255, 255, 255, 0.05);
}
</style>
</head>
<body class="min-h-screen">
  <div class="max-w-5xl mx-auto py-10 px-6">
    <a href="<?= BASE_URL ?>/dashboard.php" 
       class="inline-flex items-center gap-2 text-sm text-blue-300 hover:text-blue-400 transition">
       <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
         <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
       </svg>
       Back to Dashboard
    </a>

    <div class="card-gradient rounded-2xl p-8 mt-6 shadow-lg">
      <div class="flex items-center justify-between mb-6">
        <h1 class="text-3xl font-bold text-white">Notifications</h1>
        <form method="post">
          <button name="mark_all" value="1" 
            class="bg-gradient-to-r from-purple-500 via-pink-500 to-rose-500 text-white px-4 py-2 rounded-lg text-sm hover:scale-[1.03] transition-all shadow">
            Mark All Read
          </button>
        </form>
      </div>

      <?php if ($notes): ?>
        <div class="space-y-4">
          <?php foreach ($notes as $n): ?>
            <div class="p-4 rounded-lg hover-fade <?= $n['is_read'] ? 'opacity-70' : 'bg-white/5' ?>">
              <div class="flex items-start justify-between">
                <div class="flex-1">
                  <!-- ✅ FIXED: Safe check for 'text' or 'message' key -->
                  <p class="text-sm text-white/90 mb-1">
                    <?= htmlspecialchars($n['text'] ?? $n['message'] ?? 'Notification') ?>
                  </p>
                  <p class="text-xs text-white/50"><?= date('M j, Y H:i', strtotime($n['created_at'])) ?></p>
                </div>
                <div class="flex flex-col items-end gap-2">
                  <?php if (!empty($n['link'])): ?>
                    <a href="<?= BASE_URL . htmlspecialchars($n['link']) ?>" 
                       class="px-3 py-1 text-xs rounded bg-gradient-to-r from-teal-400 to-green-400 text-black hover:scale-105 transition">
                       Open
                    </a>
                  <?php endif; ?>
                  <?php if (!$n['is_read']): ?>
                    <form method="post">
                      <input type="hidden" name="mark_read_id" value="<?= (int)$n['id'] ?>">
                      <button type="submit" class="px-3 py-1 text-xs rounded bg-gradient-to-r from-purple-500 via-pink-500 to-rose-500 text-white hover:scale-105 transition">
                        Mark Read
                      </button>
                    </form>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="text-white/70">No notifications found.</p>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
