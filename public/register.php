<?php
session_start();
require_once '../src/config/database.php';
require_once '../src/controllers/AuthController.php';

if (!defined('BASE_URL')) {
    define('BASE_URL', '/pet-lost-found/public');
}

$database = new Database();
$db = $database->getConnection();
$authController = new AuthController($db);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $errors[] = 'All fields are required';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }

    if (!$errors) {
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email already registered';
        } else {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
                $stmt->execute([$name, $email, $hash]);

                // Don't auto-login — redirect to login page
                header('Location: ' . BASE_URL . '/login.php');
                exit;
            } catch (PDOException $e) {
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Pet Finder</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background: linear-gradient(-45deg, #330666ff, #610427ff, #055810ff, #0b2d6bff);
            background-size: 400% 400%;
            animation: gradient 15s ease infinite;
        }
        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="container backdrop-blur-md bg-white/10 border border-white/20 rounded-2xl p-8 shadow-2xl max-w-md w-full animate-[slideUp_1s_ease-out]">
        <div class="text-center mb-8">
            <a href="<?= BASE_URL ?>" class="text-white/70 hover:text-white inline-flex items-center gap-2 mb-6">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Back to Home
            </a>
            <h1 class="text-4xl font-bold text-white mb-2">Create Account</h1>
            <p class="text-white/70">Join our pet-finding community</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="mb-6 bg-red-500/20 border border-red-500/50 text-red-100 p-4 rounded-lg text-center animate-fade-in">
                <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="space-y-6">
            <div>
                <label class="block text-white/70 text-sm mb-2" for="name">Full Name</label>
                <input type="text" 
                       id="name" 
                       name="name" 
                       required 
                       value="<?= htmlspecialchars($name ?? '') ?>"
                       class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white 
                              placeholder-white/50 focus:outline-none focus:ring-2 focus:ring-white/50 
                              focus:border-transparent transition-all duration-300"
                       placeholder="Enter your full name">
            </div>

            <div>
                <label class="block text-white/70 text-sm mb-2" for="email">Email Address</label>
                <input type="email" 
                       id="email" 
                       name="email" 
                       required 
                       value="<?= htmlspecialchars($email ?? '') ?>"
                       class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white 
                              placeholder-white/50 focus:outline-none focus:ring-2 focus:ring-white/50 
                              focus:border-transparent transition-all duration-300"
                       placeholder="Enter your email">
            </div>

            <div>
                <label class="block text-white/70 text-sm mb-2" for="password">Password</label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       required 
                       class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white 
                              placeholder-white/50 focus:outline-none focus:ring-2 focus:ring-white/50 
                              focus:border-transparent transition-all duration-300"
                       placeholder="Create a password">
            </div>

            <div>
                <label class="block text-white/70 text-sm mb-2" for="confirm_password">Confirm Password</label>
                <input type="password" 
                       id="confirm_password" 
                       name="confirm_password" 
                       required 
                       class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white 
                              placeholder-white/50 focus:outline-none focus:ring-2 focus:ring-white/50 
                              focus:border-transparent transition-all duration-300"
                       placeholder="Confirm your password">
            </div>

            <button type="submit" 
                    class="w-full bg-gradient-to-r from-purple-500 to-pink-500 hover:from-purple-600 
                           hover:to-pink-600 text-white font-semibold py-3 px-6 rounded-lg 
                           transition-all duration-300 transform hover:scale-105 shadow-lg 
                           hover:shadow-xl focus:outline-none focus:ring-2 focus:ring-purple-500 
                           focus:ring-offset-2 focus:ring-offset-transparent">
                Create Account
            </button>

            <div class="text-center">
                <p class="text-white/70">
                    Already have an account? 
                    <a href="<?= BASE_URL ?>/login.php" class="text-purple-400 hover:text-purple-300 transition-colors">
                        Login here
                    </a>
                </p>
            </div>
        </form>
    </div>
</body>
</html>