<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../src/config/database.php';
require_once '../src/controllers/AuthController.php';

if (!defined('BASE_URL')) define('BASE_URL', '/pet-lost-found/public');
if (!isset($_SESSION['user'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// all found reports
$search = trim($_GET['search'] ?? '');
$sort = $_GET['sort'] ?? 'newest';
$query = "
    SELECT fr.id as report_id, fr.pet_description, fr.created_at as report_created,
           u.id as owner_id, u.name as owner_name,
           l.barangay, l.city, l.region,
           i.image_path
    FROM found_reports fr
    JOIN users u ON fr.user_id = u.id
    LEFT JOIN locations l ON fr.location_id = l.id
    LEFT JOIN images i ON i.report_type = 'found' AND i.report_id = fr.id
";
$where = [];
$params = [];
if ($search !== '') {
    $where[] = "(fr.pet_description LIKE ?)";
    $params[] = "%$search%";
}
if ($where) {
    $query .= " WHERE " . implode(' AND ', $where);
}
$orderBy = match ($sort) {
    'oldest' => 'fr.created_at ASC',
    'species' => 'fr.pet_description ASC',
    'description' => 'fr.pet_description ASC',
    default => 'fr.created_at DESC'
};
$query .= " ORDER BY $orderBy";
$stmt = $db->prepare($query);
$stmt->execute($params);
$allFound = $stmt->fetchAll(PDO::FETCH_ASSOC);

// user’s own found reports
$stmt2 = $db->prepare("
    SELECT fr.id as report_id, fr.pet_description, fr.created_at as report_created,
           i.image_path
    FROM found_reports fr
    LEFT JOIN images i ON i.report_type = 'found' AND i.report_id = fr.id
    WHERE fr.user_id = ?
    ORDER BY fr.created_at DESC
    LIMIT 6
");
$stmt2->execute([$_SESSION['user']['id']]);
$myReports = $stmt2->fetchAll(PDO::FETCH_ASSOC);

// notifications count
$stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$_SESSION['user']['id']]);
$notifCount = (int)$stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Found Pets Dashboard - Pet Finder</title>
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
        <?php if ($notifCount > 0): ?>
        <span class="absolute -top-1 -right-1 bg-red-500 text-xs text-white rounded-full px-1.5"><?= $notifCount ?></span>
        <?php endif; ?>
      </a>
      <form method="post" action="<?= BASE_URL ?>/logout.php" class="inline-block m-0 p-0">
        <button type="submit" class="px-3 py-2 rounded bg-red-600 hover:bg-red-700 text-white text-sm">Logout</button>
      </form>
    </div>
  </div>
</nav>

<main class="max-w-7xl mx-auto px-4 py-8 grid lg:grid-cols-3 gap-8">
  <!-- Found Feed -->
  <section class="lg:col-span-2 space-y-6">
    <div class="flex items-center justify-between">
      <h1 class="text-3xl font-bold">Found Pets Feed</h1>
      <a href="<?= BASE_URL ?>/report-found.php" class="bg-gradient-to-r from-purple-500 to-pink-500 text-white font-semibold px-4 py-2 rounded-lg shadow">
        + Report Found Pet
      </a>
    </div>

    <!-- Search and Sort Bar -->
    <form method="get" class="bg-white/5 rounded-lg p-4 border border-white/10">
      <div class="flex gap-2 flex-wrap">
        <input type="text" name="search" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" placeholder="Search by species, color, or description..." class="flex-1 p-2 rounded bg-white/10 text-white placeholder-white/60 focus:ring-2 focus:ring-purple-500">
        <select name="sort" class="p-2 rounded bg-white/10 text-black border border-white/20">
          <option value="newest" <?= ($_GET['sort'] ?? 'newest') === 'newest' ? 'selected' : '' ?>>Newest First</option>
          <option value="oldest" <?= ($_GET['sort'] ?? 'newest') === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
          <option value="species" <?= ($_GET['sort'] ?? 'newest') === 'species' ? 'selected' : '' ?>>Species A-Z</option>
          <option value="description" <?= ($_GET['sort'] ?? 'newest') === 'description' ? 'selected' : '' ?>>Description A-Z</option>
        </select>
        <button type="submit" class="bg-gradient-to-r from-purple-500 to-pink-500 text-white px-4 py-2 rounded font-semibold">Search</button>
        <?php if ((isset($_GET['search']) && $_GET['search'] !== '') || (isset($_GET['sort']) && $_GET['sort'] !== 'newest')): ?>
          <a href="<?= BASE_URL ?>/found-dashboard.php" class="px-4 py-2 border border-white/20 rounded text-white/80 hover:bg-white/10">Clear</a>
        <?php endif; ?>
      </div>
    </form>

    <?php if ($allFound): foreach ($allFound as $post): ?>
    <article class="bg-white/5 rounded-lg overflow-hidden border border-white/10 shadow-sm">
      <div class="md:flex">
        <?php if (!empty($post['image_path'])): ?>
          <div class="w-full md:w-48 h-48">
            <img src="<?= BASE_URL ?>/../uploads/<?= htmlspecialchars($post['image_path']) ?>" class="w-full h-full object-cover">
          </div>
        <?php else: ?>
          <div class="w-full md:w-48 h-48 bg-white/6 flex items-center justify-center text-white/60">No image</div>
        <?php endif; ?>

        <div class="p-4 flex-1">
          <div class="flex items-start justify-between">
            <div>
              <h2 class="text-2xl font-semibold">Found Pet</h2>
              <?php
              $pet_description = $post['pet_description'] ?? '';
              $species = '';
              $color = '';
              if (preg_match('/Species: ([^,]+), Color: ([^,]+), Description: (.+)/', $pet_description, $matches)) {
                  $species = trim($matches[1]);
                  $color = trim($matches[2]);
                  $description = trim($matches[3]);
              } else {
                  $description = $pet_description;
              }
              ?>
              <p class="text-sm text-white/70"><?= htmlspecialchars($species) ?> • <?= htmlspecialchars($color) ?></p>
            </div>
            <time class="text-xs text-white/60"><?= date('M j, Y', strtotime($post['report_created'])) ?></time>
          </div>
          <p class="mt-3 text-white/80"><?= nl2br(htmlspecialchars(substr($description, 0, 400))) ?></p>

          <div class="mt-4 flex flex-wrap gap-2">
            <a href="<?= BASE_URL ?>/view.php?type=found&id=<?= (int)$post['report_id'] ?>" 
               class="text-sm bg-white/10 hover:bg-white/20 px-3 py-2 rounded text-white/90">
               View Details
            </a>

            <a href="<?= BASE_URL ?>/message.php?to=<?= (int)$post['owner_id'] ?>&report=<?= (int)$post['report_id'] ?>" 
               class="text-sm bg-gradient-to-r from-purple-500 to-pink-500 px-3 py-2 rounded shadow">
               Message Finder (<?= htmlspecialchars($post['owner_name']) ?>)
            </a>

            <!-- ✅ ADMIN EDIT/DELETE BUTTONS -->
            <?php if (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin'): ?>
              <!-- For found reports, no edit/delete yet, but can add if needed -->
            <?php elseif ($_SESSION['user']['id'] == $post['owner_id']): ?>
              <!-- User can edit/delete their own found reports if implemented -->
            <?php endif; ?>
          </div>
        </div>
      </div>
    </article>
    <?php endforeach; else: ?>
      <p class="text-white/70">No found reports found.</p>
    <?php endif; ?>
  </section>

  <!-- Sidebar -->
  <aside class="space-y-6">
    <div class="bg-white/5 rounded-lg p-4 border border-white/10 flex flex-col">
      <h3 class="font-semibold mb-2">Quick Actions</h3>

      <a href="<?= BASE_URL ?>/report-lost.php"
         class="block w-full text-center bg-gradient-to-r from-teal-400 to-green-400 text-black py-2 rounded mb-2">
         Report Lost
      </a>

      <a href="<?= BASE_URL ?>/report-found.php"
         class="block w-full text-center bg-gradient-to-r from-purple-500 to-pink-500 text-black py-2 rounded mb-3">
         Report Found
      </a>

      <!-- ✅ ADMIN-ONLY BUTTON -->
      <?php if (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin'): ?>
      <div class="mt-4 border-t border-white/10 pt-3">
        <a href="<?= BASE_URL ?>/admin-activity-logs.php"
           class="block w-full text-center bg-gradient-to-r from-yellow-400 to-orange-400 text-black py-2 rounded shadow hover:scale-[1.02] transition">
           🛠 View Activity Logs
        </a>
      </div>
      <?php endif; ?>
    </div>

    <!-- ✅ My Recent Reports -->
    <div class="bg-white/5 rounded-lg p-4 border border-white/10">
      <h3 class="font-semibold mb-3">🕓 My Recent Found Reports</h3>
      <?php if ($myReports): ?>
        <ul class="space-y-3">
          <?php foreach ($myReports as $report): ?>
            <li class="flex items-center gap-3">
              <?php if (!empty($report['image_path'])): ?>
                <img src="<?= BASE_URL ?>/../uploads/<?= htmlspecialchars($report['image_path']) ?>" 
                     class="w-12 h-12 object-cover rounded border border-white/10">
              <?php else: ?>
                <div class="w-12 h-12 flex items-center justify-center bg-white/10 rounded text-xs text-white/60">No Image</div>
              <?php endif; ?>
              <div class="flex-1">
                <p class="text-sm font-medium text-white">Found Pet</p>
                <p class="text-xs text-white/60"><?= date('M j, Y', strtotime($report['report_created'])) ?></p>
              </div>
              <a href="<?= BASE_URL ?>/view.php?type=found&id=<?= (int)$report['report_id'] ?>" 
                 class="text-xs bg-white/10 hover:bg-white/20 px-2 py-1 rounded text-white/80">
                 View
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="text-sm text-white/60">No reports yet.</p>
      <?php endif; ?>
    </div>

    <div class="bg-white/5 rounded-lg p-4 border border-white/10 text-sm text-white/70">
      <strong>Tip:</strong> Use "Message Finder" to ask for contact details or arrange pick-up. Messages open a private thread.
    </div>
  </aside>
</main>
</body>
</html>
