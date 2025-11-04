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

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

// Fetch report with all related data
$stmt = $db->prepare("
    SELECT
        lr.*,
        p.id as pet_id,
        p.name as pet_name,
        p.species,
        p.color,
        l.id as location_id,
        l.barangay,
        l.city,
        l.region,
        l.location_link,
        u.id as owner_id,
        i.image_path
    FROM lost_reports lr
    JOIN pets p ON lr.pet_id = p.id
    LEFT JOIN locations l ON lr.location_id = l.id
    JOIN users u ON lr.user_id = u.id
    LEFT JOIN images i ON i.report_type = 'lost' AND i.report_id = lr.id

    WHERE lr.id = ?
    LIMIT 1
");

$stmt->execute([$id]);
$report = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$report || $report['owner_id'] != $_SESSION['user']['id']) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

// Debug information - remove after fixing
error_log('Image path from DB: ' . ($report['image_path'] ?? 'none'));
error_log('Full image path: ' . __DIR__ . '/../uploads/' . ($report['image_path'] ?? 'none'));

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pet_name = trim($_POST['pet_name'] ?? '');
    $species = trim($_POST['species'] ?? '');
    $color = trim($_POST['color'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $last_seen = $_POST['last_seen_date'] ?? '';
    $barangay = trim($_POST['barangay'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $region = trim($_POST['region'] ?? '');
    $location_link = trim($_POST['location_link'] ?? '');

    if (empty($pet_name) || empty($species) || empty($city)) {
        $errors[] = 'Pet name, species, and city are required.';
    }

    // Add this in the POST handling section before processing the upload
    if (!empty($_FILES['image']['name'])) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $maxSize = 5 * 1024 * 1024; // 5MB

        if (!in_array($_FILES['image']['type'], $allowedTypes)) {
            $errors[] = 'Only JPG, PNG and GIF images are allowed.';
        }
        if ($_FILES['image']['size'] > $maxSize) {
            $errors[] = 'Image size must be less than 5MB.';
        }
    }

    if (!$errors) {
        try {
            $db->beginTransaction();

            // Update location
            $stmt = $db->prepare("
                UPDATE locations
                SET barangay = ?, city = ?, region = ?, location_link = ?
                WHERE id = ?
            ");
            $stmt->execute([$barangay, $city, $region, $location_link, $report['location_id']]);

            // Update pet details
            $stmt = $db->prepare("
                UPDATE pets 
                SET name = ?, species = ?, color = ? 
                WHERE id = ?
            ");
            $stmt->execute([$pet_name, $species, $color, $report['pet_id']]);

            // Update report
            $stmt = $db->prepare("
                UPDATE lost_reports 
                SET description = ?, last_seen_date = ? 
                WHERE id = ?
            ");
            $stmt->execute([$description, $last_seen, $id]);

            // Handle new image if uploaded
            if (!empty($_FILES['image']['name'])) {
                $upload_dir = __DIR__ . '/../uploads/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                $filename = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                $target = $upload_dir . $filename;

                if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                    error_log('Image uploaded successfully to: ' . $target);
                    // Delete old image file if it exists
                    if (!empty($report['image_path'])) {
                        $old_file = $upload_dir . $report['image_path'];
                        if (file_exists($old_file)) {
                            unlink($old_file);
                        }
                    }

                    // Update or insert image record
                    $stmt = $db->prepare("
                        INSERT INTO images (report_type, report_id, image_path) 
                        VALUES ('lost', ?, ?)
                        ON DUPLICATE KEY UPDATE image_path = ?
                    ");
                    $stmt->execute([$id, $filename, $filename]);
                } else {
                    error_log('Image upload failed. Upload error code: ' . $_FILES['image']['error']);
                    $errors[] = 'Failed to upload image. Error code: ' . $_FILES['image']['error'];
                    $db->rollBack();
                }
            }

            $db->commit();
            header('Location: ' . BASE_URL . "/view.php?type=lost&id={$id}");
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'Failed to update report: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Lost Pet Report</title>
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
            <h1 class="text-2xl font-bold text-white mb-6">Edit Lost Pet Report</h1>

            <?php if ($errors): ?>
                <div class="mb-6 bg-red-500/20 border border-red-500/50 text-red-100 p-4 rounded">
                    <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
                </div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" class="space-y-6">
                <input type="hidden" name="id" value="<?= $id ?>">

                <div class="grid md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-white/70 text-sm mb-2">Pet Name</label>
                        <input type="text" name="pet_name" required
                               value="<?= htmlspecialchars($report['pet_name'] ?? '') ?>"
                               class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white">
                    </div>
                    <div>
                        <label class="block text-white/70 text-sm mb-2">Species</label>
                        <input type="text" name="species" required
                               value="<?= htmlspecialchars($report['species'] ?? '') ?>"
                               class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white">
                    </div>
                    <div>
                        <label class="block text-white/70 text-sm mb-2">Color</label>
                        <input type="text" name="color"
                               value="<?= htmlspecialchars($report['color'] ?? '') ?>"
                               class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white">
                    </div>
                    <div>
                        <label class="block text-white/70 text-sm mb-2">Last Seen Date</label>
                        <input type="date" name="last_seen_date"
                               value="<?= htmlspecialchars($report['last_seen_date'] ?? '') ?>"
                               class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white">
                    </div>
                </div>

                <div>
                    <label class="block text-white/70 text-sm mb-2">Description</label>
                    <textarea name="description" rows="4" required
                              class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white"><?= htmlspecialchars($report['description'] ?? '') ?></textarea>
                </div>

                <div class="grid md:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-white/70 text-sm mb-2">Barangay</label>
                        <input type="text" name="barangay"
                               value="<?= htmlspecialchars($report['barangay'] ?? '') ?>"
                               class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white">
                    </div>
                    <div>
                        <label class="block text-white/70 text-sm mb-2">City</label>
                        <input type="text" name="city" required
                               value="<?= htmlspecialchars($report['city'] ?? '') ?>"
                               class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white">
                    </div>
                    <div>
                        <label class="block text-white/70 text-sm mb-2">Region</label>
                        <input type="text" name="region"
                               value="<?= htmlspecialchars($report['region'] ?? '') ?>"
                               class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white">
                    </div>
                </div>

                <div>
                    <label class="block text-white/70 text-sm mb-2">Location Link (Optional)</label>
                    <input name="location_link" type="url"
                        value="<?= htmlspecialchars($report['location_link'] ?? '') ?>"
                        placeholder="https://earth.google.com/web/search/..."
                        class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white focus:outline-none focus:ring-2 focus:ring-teal-400">
                </div>

                <?php if (!empty($report['image_path'])): ?>
                    <div class="space-y-2">
                        <label class="block text-white/70 text-sm">Current Image</label>
                        <div class="relative w-48 h-48 rounded-lg overflow-hidden bg-white/5">
                            <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($report['image_path']) ?>" 
                                 alt="Current pet image"
                                 class="w-full h-full object-cover"
                                 onerror="this.parentElement.innerHTML='<div class=\'flex items-center justify-center w-full h-full text-white/30\'>No image available</div>'">
                        </div>
                    </div>
                <?php endif; ?>

                <div>
                    <label class="block text-white/70 text-sm mb-2">Update Image (optional)</label>
                    <input type="file" 
                           name="image" 
                           accept="image/*"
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
                            class="bg-gradient-to-r from-teal-400 to-green-400 text-white font-semibold 
                                   px-6 py-3 rounded-lg shadow hover:from-teal-500 hover:to-green-500 
                                   transition-all duration-200">
                        Save Changes
                    </button>
                    <a href="<?= BASE_URL ?>/dashboard.php"
                       class="px-6 py-3 border border-white/20 rounded-lg text-white/70 hover:text-white 
                              hover:border-white/40 transition-all duration-200">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>


