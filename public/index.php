<?php
session_start();
require_once '../src/config/database.php';
require_once '../src/controllers/AuthController.php';
require_once '../src/controllers/PetController.php';

// Define base URL constant (keep existing define if present)
if (!defined('BASE_URL')) {
    define('BASE_URL', '/pet-lost-found/public');
}

// ✅ FIXED: Redirect targets for the hero buttons
if (isset($_SESSION['user'])) {
    // Logged-in users → go to working pages
    $reportHref = BASE_URL . '/report-lost.php';
    $viewHref   = BASE_URL . '/dashboard.php';
} else {
    // Guests → go to login.php
    $reportHref = BASE_URL . '/login.php';
    $viewHref   = BASE_URL . '/login.php';
}

// Initialize the database connection
$database = new Database();
$db = $database->getConnection();

// Initialize controllers
$authController = new AuthController($db);
$petController = new PetController($db);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pet Lost & Found System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
      body {
        background: linear-gradient(-45deg, #2a0055, #5a007c, #5a007c, #002d5b);
        background-size: 400% 400%;
        animation: gradient 15s ease infinite;
      }
      @keyframes gradient {
        0%   { background-position: 0% 50%; }
        50%  { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
      }
    </style>
</head>
<body class="min-h-screen">
    <nav class="backdrop-blur-md bg-white/10 border-b border-white/20">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between items-center h-16">
                <a href="<?= BASE_URL ?>/" class="text-white text-xl font-bold">🐾 Pet Finder</a>
                <div class="flex gap-4">
                    <a href="<?= BASE_URL ?>/register.php" class="text-white/80 hover:text-white">Register</a>
                    <a href="<?= BASE_URL ?>/login.php" class="text-white/80 hover:text-white">Login</a>
                </div>
            </div>
        </div>
    </nav>

    <main class="container mx-auto px-4 py-8">
        <div class="text-center text-white space-y-6 animate-[slideUp_1s_ease-out]">
            <h1 class="text-5xl font-bold mb-4">Help Find Lost Pets</h1>
            <p class="text-xl text-white/80 max-w-2xl mx-auto">
                Connect lost pets with their families. Report lost pets or help others find their beloved companions.
            </p>
            <div class="flex justify-center gap-4 mt-8">
                <a href="<?= $reportHref ?>" 
                   class="bg-gradient-to-r from-teal-500 to-green-500 hover:from-teal-600 hover:to-green-600 
                          text-white font-semibold py-3 px-6 rounded-lg transition-all duration-300 
                          transform hover:scale-105 shadow-lg hover:shadow-xl">
                    Report Lost Pet
                </a>
                <a href="<?= $viewHref ?>" 
                   class="bg-white/10 hover:bg-white/20 text-white font-semibold py-3 px-6 rounded-lg 
                          transition-all duration-300 backdrop-blur-md border border-white/20">
                    View Lost Pets
                </a>
            </div>
        </div>

        <div class="mt-12">
            <div class="max-w-6xl mx-auto">
                <!-- Spline embed -->
                <div class="rounded-xl shadow-lg overflow-hidden">
                    <iframe
                        src="https://my.spline.design/100followers-zQ4U4kCSMCO2jQeoaHczQ5WB/"
                        style="width:100%; height:80vh; min-height:560px; border:0; display:block;"
                        allowfullscreen
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        title="Spline 3D Scene">
                    </iframe>
                </div>
            </div>
        </div>

        <?php
        // Existing routing logic untouched
        $requestUri = $_SERVER['REQUEST_URI'];
        $basePath = parse_url(BASE_URL, PHP_URL_PATH);
        $route = str_replace($basePath, '', $requestUri);
        $route = strtok($route, '?');

        switch ($route) {
            case '/login.php':
                $authController->login();
                break;
            case '/register.php':
                $authController->register();
                break;
            case '/pets':
                $petController->index();
                break;
            case '/pets/create':
                $petController->create();
                break;
            default:
                if (preg_match('/\/pets\/(\d+)/', $route, $matches)) {
                    $petController->show($matches[1]);
                } elseif (preg_match('/\/pets\/edit\/(\d+)/', $route, $matches)) {
                    $petController->edit($matches[1]);
                }
        }
        ?>
    </main>
</body>
</html>
