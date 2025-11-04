<?php
<?php
// ...existing nav code...
$notifCount = 0;
if (isset($_SESSION['user'])) {
    $stmt = $db->prepare("SELECT COUNT(*) as c FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['user']['id']]);
    $notifCount = (int)$stmt->fetchColumn();
}
?>
<nav class="...">
    <!-- other nav items -->
    <div class="flex items-center gap-3">
        <a href="<?= BASE_URL ?>/notifications.php" class="relative">
            <svg class="w-6 h-6 text-white" /* bell svg */></svg>
            <?php if ($notifCount > 0): ?>
                <span class="absolute -top-1 -right-2 bg-red-500 text-xs text-white rounded-full px-1.5"><?= $notifCount ?></span>
            <?php endif; ?>
        </a>

        <!-- Logout form stays here -->
        <form method="post" action="<?= BASE_URL ?>/logout.php" class="inline-block m-0 p-0">
            <button type="submit" class="px-3 py-2 rounded bg-red-600 hover:bg-red-700 text-white text-sm">Logout</button>
        </form>
    </div>
</nav>