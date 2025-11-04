<?php
class AuthController {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }

    public function login() {
        $errors = [];
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($email) || empty($password)) {
                $errors[] = 'Please enter both email and password.';
            }

            if (!$errors) {
                $stmt = $this->conn->prepare("SELECT * FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($password, $user['password'])) {
                    $_SESSION['user'] = [
                        'id' => $user['id'],
                        'name' => $user['name'],
                        'email' => $user['email'],
                        'role' => $user['role'] ?? 'user' // ✅ Added role handling
                    ];

                    header('Location: ' . BASE_URL);
                    exit;
                } else {
                    $errors[] = 'Invalid email or password.';
                }
            }
        }

        include_once '../src/views/auth/login.php';
    }

    public function register() {
        $errors = [];
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $contact = trim($_POST['contact_number'] ?? '');

            // Validation
            if (empty($name) || empty($email) || empty($password)) {
                $errors[] = 'Please fill in all required fields.';
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Please enter a valid email address.';
            }

            if (strlen($password) < 6) {
                $errors[] = 'Password must be at least 6 characters long.';
            }

            // Check if email already exists
            if (!$errors) {
                $stmt = $this->conn->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $errors[] = 'Email already registered.';
                }
            }

            // Create new user if no errors
            if (!$errors) {
                try {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $this->conn->prepare(
                        "INSERT INTO users (name, email, password, contact_number, role) 
                         VALUES (?, ?, ?, ?, 'user')"
                    );
                    $stmt->execute([$name, $email, $hash, $contact]);

                    $_SESSION['user'] = [
                        'id' => $this->conn->lastInsertId(),
                        'name' => $name,
                        'email' => $email,
                        'role' => 'user'
                    ];

                    header('Location: /');
                    exit;
                } catch (PDOException $e) {
                    $errors[] = 'Registration failed. Please try again.';
                }
            }
        }

        include_once '../src/views/auth/register.php';
    }

    public function logout() {
        session_start();
        session_destroy();
        header('Location: /');
        exit;
    }

    public function isLoggedIn() {
        return isset($_SESSION['user']);
    }

    public function getCurrentUser() {
        return $_SESSION['user'] ?? null;
    }

    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: /login');
            exit;
        }
    }
}
