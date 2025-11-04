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

$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

// verify ownership
$stmt = $db->prepare("SELECT lr.id as report_id, lr.pet_id, lr.location_id, u.id as owner_id FROM lost_reports lr JOIN users u ON lr.user_id = u.id WHERE lr.id = ? LIMIT 1");
$stmt->execute([$id]);
$report = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$report) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

if ($report['owner_id'] != $_SESSION['user']['id']) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

try {
    $db->beginTransaction();

    // delete images files & records
    $imgs = $db->prepare("SELECT image_path FROM images WHERE report_type = 'lost' AND report_id = ?");
    $imgs->execute([$id]);
    $rows = $imgs->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $file = __DIR__ . '/../uploads/' . $r['image_path'];
        if (is_file($file)) @unlink($file);
    }
    $stmt = $db->prepare("DELETE FROM images WHERE report_type = 'lost' AND report_id = ?");
    $stmt->execute([$id]);

    // delete report
    $stmt = $db->prepare("DELETE FROM lost_reports WHERE id = ?");
    $stmt->execute([$id]);

    // delete pet record
    if (!empty($report['pet_id'])) {
        $stmt = $db->prepare("DELETE FROM pets WHERE id = ?");
        $stmt->execute([$report['pet_id']]);
    }

    // optionally delete location
    if (!empty($report['location_id'])) {
        $stmt = $db->prepare("DELETE FROM locations WHERE id = ?");
        $stmt->execute([$report['location_id']]);
    }

    $db->commit();
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
} catch (Exception $e) {
    $db->rollBack();
    echo 'Failed to delete.';
    exit;
}