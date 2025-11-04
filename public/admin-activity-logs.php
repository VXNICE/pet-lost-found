<?php
session_start();
require_once '../src/config/database.php';

if (!defined('BASE_URL')) define('BASE_URL', '/pet-lost-found/public');

// ✅ Require admin access
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// ✅ Fetch all activity logs with user names
$stmt = $db->prepare("
    SELECT a.*, u.name AS user_name 
    FROM activity_logs a
    JOIN users u ON a.user_id = u.id
    ORDER BY a.created_at DESC
");
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Admin Activity Logs</title>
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
.hover-row:hover {
  background-color: rgba(255,255,255,0.05);
}
</style>
</head>
<body class="min-h-screen">
  <div class="max-w-6xl mx-auto py-10 px-6">
    <!-- Back Button -->
    <a href="<?= BASE_URL ?>/dashboard.php" 
       class="inline-flex items-center gap-2 text-sm text-blue-300 hover:text-blue-400 transition">
       <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
         <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
       </svg>
       Back to Dashboard
    </a>

    <!-- Main Card -->
    <div class="card-gradient rounded-2xl p-8 mt-6 shadow-lg">
      <div class="flex items-center justify-between mb-6">
        <h1 class="text-3xl font-bold text-white">Activity Logs (Admin Only)</h1>
        <form method="get" class="flex gap-2">
          <input type="text" name="search" placeholder="Search user or action..."
                 value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                 class="px-3 py-2 rounded bg-white/10 text-white focus:ring-2 focus:ring-pink-500 border border-white/20">
          <button type="submit" class="px-4 py-2 bg-pink-600 hover:bg-pink-700 rounded text-white">Search</button>
        </form>
      </div>

      <?php
      // ✅ Optional search feature
      if (!empty($_GET['search'])) {
          $search = '%' . $_GET['search'] . '%';
          $stmt = $db->prepare("
              SELECT a.*, u.name AS user_name 
              FROM activity_logs a
              JOIN users u ON a.user_id = u.id
              WHERE u.name LIKE ? OR a.action LIKE ? OR a.details LIKE ?
              ORDER BY a.created_at DESC
          ");
          $stmt->execute([$search, $search, $search]);
          $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
      }
      ?>

      <?php if ($logs): ?>
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm text-left text-white/80">
            <thead>
              <tr class="border-b border-white/10 text-white/60">
                <th class="px-3 py-2">#</th>
                <th class="px-3 py-2">User</th>
                <th class="px-3 py-2">Action</th>
                <th class="px-3 py-2">Details</th>
                <th class="px-3 py-2">Date</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($logs as $index => $log): ?>
                <tr class="hover-row border-b border-white/10">
                  <td class="px-3 py-2"><?= $index + 1 ?></td>
                  <td class="px-3 py-2"><?= htmlspecialchars($log['user_name']) ?></td>
                  <td class="px-3 py-2"><?= htmlspecialchars($log['action']) ?></td>
                  <td class="px-3 py-2"><?= htmlspecialchars($log['details'] ?? '-') ?></td>
                  <td class="px-3 py-2"><?= date('M j, Y H:i', strtotime($log['created_at'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="text-white/70">No activity logs found.</p>
      <?php endif; ?>
    </div>

    <div class="text-center mt-10 text-xs text-gray-500">© <?= date('Y') ?> Pet Finder — Admin Logs</div>
  </div>
</body>
</html>
