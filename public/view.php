<?php 
session_start();
require_once '../src/config/database.php';

if (!defined('BASE_URL')) define('BASE_URL', '/pet-lost-found/public');

$database = new Database();
$db = $database->getConnection();

$type = ($_GET['type'] ?? 'lost') === 'found' ? 'found' : 'lost';
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

// fetch report
if ($type === 'lost') {
    $stmt = $db->prepare("
        SELECT lr.*, p.name as pet_name, p.species, p.color, u.id as owner_id, u.name as owner_name,
               l.barangay, l.city, l.region, l.location_link
        FROM lost_reports lr
        JOIN pets p ON lr.pet_id = p.id
        JOIN users u ON lr.user_id = u.id
        LEFT JOIN locations l ON lr.location_id = l.id
        WHERE lr.id = ?
        LIMIT 1
    ");
} else {
    $stmt = $db->prepare("
        SELECT fr.*, u.id as owner_id, u.name as owner_name, l.barangay, l.city, l.region, l.location_link
        FROM found_reports fr
        JOIN users u ON fr.user_id = u.id
        LEFT JOIN locations l ON fr.location_id = l.id
        WHERE fr.id = ?
        LIMIT 1
    ");
}
$stmt->execute([$id]);
$report = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$report) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

// images
$imgs = $db->prepare("SELECT image_path FROM images WHERE report_type = ? AND report_id = ?");
$imgs->execute([$type, $id]);
$images = $imgs->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>View Report</title>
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
.image-shadow {
  box-shadow: 0 4px 20px rgba(0,0,0,0.4);
}
.carousel-img {
  display: none;
  transition: opacity 0.4s ease;
}
.carousel-img.active {
  display: block;
  opacity: 1;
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
      <div class="grid md:grid-cols-2 gap-8 items-start">
        <!-- IMAGE CAROUSEL -->
        <div class="relative">
          <?php if ($images): ?>
            <?php $index = 0; foreach ($images as $im): ?>
              <img src="<?= BASE_URL ?>/../uploads/<?= htmlspecialchars($im['image_path']) ?>"
                   alt="<?= htmlspecialchars($report['pet_name'] ?? 'Pet') ?>"
                   class="carousel-img <?= $index === 0 ? 'active' : '' ?> w-full rounded-xl image-shadow object-cover"
                   onerror="this.src='https://placekitten.com/400/300'">
            <?php $index++; endforeach; ?>

            <?php if (count($images) > 1): ?>
              <!-- arrows -->
              <button id="prevBtn" 
                      class="absolute top-1/2 left-2 transform -translate-y-1/2 bg-black/40 hover:bg-black/60 text-white rounded-full w-8 h-8 flex items-center justify-center shadow">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
              </button>
              <button id="nextBtn" 
                      class="absolute top-1/2 right-2 transform -translate-y-1/2 bg-black/40 hover:bg-black/60 text-white rounded-full w-8 h-8 flex items-center justify-center shadow">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
              </button>
            <?php endif; ?>
          <?php else: ?>
            <div class="w-full h-64 bg-gray-800/50 rounded-xl flex items-center justify-center text-gray-400">No image available</div>
          <?php endif; ?>
        </div>

        <!-- DETAILS -->
        <div class="flex flex-col gap-3">
          <h1 class="text-3xl font-bold tracking-tight text-white">Found Pet</h1>
          <?php
          $pet_description = $report['pet_description'] ?? '';
          $species = '';
          $color = '';
          $description = $pet_description;
          if (preg_match('/Species: ([^,]+), Color: ([^,]+), Description: (.+)/', $pet_description, $matches)) {
              $species = trim($matches[1]);
              $color = trim($matches[2]);
              $description = trim($matches[3]);
          }
          ?>
          <p class="text-sm uppercase tracking-wide text-gray-400"><?= htmlspecialchars($species) ?> <?= htmlspecialchars($color) ?></p>

          <p class="mt-3 text-gray-200 leading-relaxed whitespace-pre-line">
            <?= nl2br(htmlspecialchars($description)) ?>
          </p>

          <div class="mt-6 flex gap-4">
            <?php if (isset($_SESSION['user'])): ?>
              <a href="<?= BASE_URL ?>/message.php?to=<?= (int)$report['owner_id'] ?>&report=<?= $id ?>&type=<?= $type ?>"
                 class="inline-block bg-gradient-to-r from-purple-500 via-pink-500 to-rose-500 text-white px-5 py-2 rounded-lg shadow hover:shadow-xl hover:scale-[1.02] transition-all">
                 💬 Message Owner
              </a>
              <?php if (!empty($report['location_link'])): ?>
                <a href="<?= htmlspecialchars($report['location_link']) ?>" target="_blank"
                   class="inline-block bg-gradient-to-r from-blue-500 to-cyan-500 text-white px-5 py-2 rounded-lg shadow hover:shadow-xl hover:scale-[1.02] transition-all">
                   📍 View Location
                </a>
              <?php endif; ?>
            <?php else: ?>
              <a href="<?= BASE_URL ?>/login.php"
                 class="inline-block border border-white/20 px-5 py-2 rounded-lg text-gray-200 hover:bg-white/10 transition">Login to Message</a>
            <?php endif; ?>
          </div>

          <div class="mt-6 border-t border-white/10 pt-4 text-sm text-gray-400">
            <div><span class="text-gray-500">Reported by:</span> <?= htmlspecialchars($report['owner_name']) ?></div>
            <div><span class="text-gray-500">Location:</span> <?= htmlspecialchars($report['barangay'] ?? '') ?> <?= htmlspecialchars($report['city'] ?? '') ?> <?= htmlspecialchars($report['region'] ?? '') ?></div>
            <div><span class="text-gray-500">Date:</span> <?= date('F j, Y', strtotime($report['created_at'] ?? 'now')) ?></div>
          </div>
        </div>
      </div>
    </div>

    <!-- COMMENTS SECTION -->
    <div class="mt-10 card-gradient rounded-2xl p-6">
      <h2 class="text-xl font-semibold mb-4 text-white">Comments</h2>

      <?php
        $cstmt = $db->prepare("SELECT c.*, u.name FROM comments c
                               JOIN users u ON c.user_id = u.id
                               WHERE c.report_type = ? AND c.report_id = ?
                               ORDER BY c.created_at DESC");
        $cstmt->execute([$type, $id]);
        $comments = $cstmt->fetchAll(PDO::FETCH_ASSOC);
      ?>

      <?php if ($comments): ?>
        <div class="space-y-4 mb-6">
          <?php foreach ($comments as $c): ?>
            <div class="bg-white/5 p-3 rounded-lg">
              <div class="text-sm text-white/90">
                <strong><?= htmlspecialchars($c['name']) ?>:</strong>
                <?= nl2br(htmlspecialchars($c['comment'])) ?>
              </div>
              <div class="text-xs text-white/50 mt-1">
                <?= date('M j, Y H:i', strtotime($c['created_at'])) ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="text-white/70 mb-4">No comments yet. Be the first to comment!</p>
      <?php endif; ?>

      <?php if (isset($_SESSION['user'])): ?>
      <form method="post" action="<?= BASE_URL ?>/comment.php" class="space-y-2">
          <input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>">
          <input type="hidden" name="report_id" value="<?= (int)$id ?>">
          <textarea name="comment" rows="3" class="w-full p-3 rounded bg-white/10 text-white focus:ring-2 focus:ring-pink-500" placeholder="Write a comment..." required></textarea>
          <button type="submit" class="bg-gradient-to-r from-purple-500 via-pink-500 to-rose-500 text-white px-4 py-2 rounded-lg">Post Comment</button>
      </form>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/login.php" class="text-sm text-blue-300">Login to comment</a>
      <?php endif; ?>
    </div>
  </div>

<script>
// Simple JS carousel
const imgs = document.querySelectorAll('.carousel-img');
let current = 0;
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');

function showImage(index) {
  imgs.forEach((img, i) => img.classList.toggle('active', i === index));
}

if (prevBtn && nextBtn) {
  prevBtn.addEventListener('click', () => {
    current = (current - 1 + imgs.length) % imgs.length;
    showImage(current);
  });
  nextBtn.addEventListener('click', () => {
    current = (current + 1) % imgs.length;
    showImage(current);
  });
}
</script>
</body>
</html>
