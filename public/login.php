<?php
session_start();
require_once '../src/config/database.php';
require_once '../src/controllers/AuthController.php';

// Define base URL if not already defined
if (!defined('BASE_URL')) {
    define('BASE_URL', '/pet-lost-found/public');
}

// Initialize the database connection
$database = new Database();
$db = $database->getConnection();

$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $errors[] = 'Please enter both email and password.';
    }

    if (!$errors) {
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'] ?? 'user' // ✅ Added this line
            ];

            header('Location: ' . BASE_URL . '/dashboard.php');
            exit;
        } else {
            $errors[] = 'Invalid email or password.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Pet Finder</title>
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
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    animation: {
                        'fade-in': 'fadeIn 1s ease-in-out',
                        'slide-up': 'slideUp 0.8s ease-out',
                    },
                    keyframes: {
                        fadeIn: {
                            '0%': { opacity: '0' },
                            '100%': { opacity: '1' },
                        },
                        slideUp: {
                            '0%': { transform: 'translateY(20px)', opacity: '0' },
                            '100%': { transform: 'translateY(0)', opacity: '1' },
                        },
                    },
                },
            },
        }
    </script>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="container backdrop-blur-md bg-white/10 border border-white/20 rounded-2xl p-8 shadow-2xl max-w-md w-full animate-slide-up">
        <div class="text-center mb-8">
            <a href="<?= BASE_URL ?>" class="text-white/70 hover:text-white inline-flex items-center gap-2 mb-6">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Back to Home
            </a>
            <h1 class="text-4xl font-bold text-white mb-2">Welcome!</h1>
            <p class="text-white/70">Login to report lost or found pets</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="mb-6 bg-red-500/20 border border-red-500/50 text-red-100 p-4 rounded-lg text-center animate-fade-in">
                <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="space-y-6">
            <div>
                <label class="block text-white/70 text-sm mb-2" for="email">Email Address</label>
                <input type="email" 
                       id="email" 
                       name="email" 
                       required 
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
                       placeholder="Enter your password">
            </div>

            <button type="submit" 
                    class="w-full bg-gradient-to-r from-teal-500 to-green-500 hover:from-teal-600 
                           hover:to-green-600 text-white font-semibold py-3 px-6 rounded-lg 
                           transition-all duration-300 transform hover:scale-105 shadow-lg 
                           hover:shadow-xl focus:outline-none focus:ring-2 focus:ring-teal-500 
                           focus:ring-offset-2 focus:ring-offset-transparent">
                Login
            </button>

            <div class="text-center">
                <p class="text-white/70">
                    Don't have an account? 
                    <a href="<?= BASE_URL ?>/register.php" class="text-teal-400 hover:text-teal-300 transition-colors">
                        Register here
                    </a>
                </p>
            </div>
        </form>
    </div>
</body>
</html>