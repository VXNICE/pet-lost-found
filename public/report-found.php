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

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $species = trim($_POST['species'] ?? '');
    $color = trim($_POST['color'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $date_found = $_POST['date_found'] ?? null;
    $barangay = trim($_POST['barangay'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $region = trim($_POST['region'] ?? '');

    if ($species === '' || $city === '' || $description === '') {
        $errors[] = 'Species, city and description are required.';
    }

    if (!$errors) {
        try {
            $db->beginTransaction();

            $location_link = trim($_POST['location_link'] ?? '');
            $stmt = $db->prepare("INSERT INTO locations (barangay, city, region, location_link) VALUES (?, ?, ?, ?)");
            $stmt->execute([$barangay, $city, $region, $location_link]);
            $location_id = $db->lastInsertId();

            $pet_description = "Species: {$species}, Color: {$color}, Description: {$description}";
            $stmt = $db->prepare("INSERT INTO found_reports (user_id, pet_description, location_id, date_found, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$_SESSION['user']['id'], $pet_description, $location_id, $date_found]);
            $report_id = $db->lastInsertId();

            if (!empty($_FILES['image']['name'])) {
                $upload_dir = __DIR__ . '/../uploads/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $filename = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                $target = $upload_dir . $filename;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                    $stmt = $db->prepare("INSERT INTO images (report_type, report_id, image_path) VALUES (?, ?, ?)");
                    $stmt->execute(['found', $report_id, $filename]);
                }
            }

            $db->commit();

            // ✅ Log the action
            $log = $db->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, ?, ?)");
            $log->execute([$_SESSION['user']['id'], 'Reported Found Pet', $species . ' - ' . substr($description, 0, 100)]);

            header('Location: ' . BASE_URL . "/view.php?type=found&id={$report_id}");
            exit;
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $errors[] = 'Failed to submit report.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Report Found Pet</title>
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
        <h1 class="text-2xl font-bold text-white mb-6">Report Found Pet</h1>

        <?php if ($errors): ?>
            <div class="mb-6 bg-red-500/20 border border-red-500/50 text-red-100 p-4 rounded">
                <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="space-y-6">
            <div class="grid md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-white/70 text-sm mb-2">Species</label>
                    <input name="species" type="text" required
                        value="<?= htmlspecialchars($_POST['species'] ?? '') ?>"
                        class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-purple-400">
                </div>

                <div>
                    <label class="block text-white/70 text-sm mb-2">Color</label>
                    <input name="color" type="text"
                        value="<?= htmlspecialchars($_POST['color'] ?? '') ?>"
                        class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-purple-400">
                </div>

                <div>
                    <label class="block text-white/70 text-sm mb-2">Date Found</label>
                    <input name="date_found" type="date"
                        value="<?= htmlspecialchars($_POST['date_found'] ?? '') ?>"
                        class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-purple-400">
                </div>
            </div>

            <div>
                <label class="block text-white/70 text-sm mb-2">Description</label>
                <textarea name="description" rows="4" required
                    class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-purple-400"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>

            <div class="grid md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-white/70 text-sm mb-2">Barangay</label>
                    <input name="barangay" type="text"
                        value="<?= htmlspecialchars($_POST['barangay'] ?? '') ?>"
                        class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-purple-400">
                </div>
                <div>
                    <label class="block text-white/70 text-sm mb-2">City</label>
                    <input name="city" type="text" required
                        value="<?= htmlspecialchars($_POST['city'] ?? '') ?>"
                        class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-purple-400">
                </div>
                <div>
                    <label class="block text-white/70 text-sm mb-2">Region</label>
                    <input name="region" type="text"
                        value="<?= htmlspecialchars($_POST['region'] ?? '') ?>"
                        class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-purple-400">
                </div>
            </div>

            <div>
                <label class="block text-white/70 text-sm mb-2">Location Link (Optional)</label>
                <input name="location_link" type="url"
                    value="<?= htmlspecialchars($_POST['location_link'] ?? '') ?>"
                    placeholder="https://earth.google.com/web/search/..."
                    class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-purple-400">
            </div>

            <div>
                <label class="block text-white/70 text-sm mb-2">Upload Photo</label>
                <input type="file" name="image" accept="image/*"
                    class="block w-full text-sm text-white/70
                           file:mr-4 file:py-2 file:px-4
                           file:rounded-full file:border-0
                           file:text-sm file:font-semibold
                           file:bg-white/10 file:text-white
                           hover:file:bg-white/20
                           cursor-pointer border rounded-lg
                           p-2 border-white/20">
            </div>

            <div class="flex gap-4">
                <button type="submit"
                        class="bg-gradient-to-r from-purple-500 to-pink-500 text-white font-semibold px-6 py-3 rounded-lg shadow hover:from-purple-600 hover:to-pink-600 transition-all duration-200">
                    Submit Report
                </button>
                <a href="<?= BASE_URL ?>/dashboard.php"
                   class="px-6 py-3 border border-white/20 rounded-lg text-white/70 hover:text-white hover:border-white/40 transition-all duration-200">
                    Cancel
                </a>
            </div>
    </form>
</div>
</body>
</html>
