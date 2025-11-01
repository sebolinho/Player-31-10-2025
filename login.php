<?php
/**
 * Admin Login Page - Dashboard Security
 * CINE HAX Play - Authentication System
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/Auth.php';
require_once __DIR__ . '/config/EnvironmentConfig.php';
require_once __DIR__ . '/config/TextConfig.php';
require_once __DIR__ . '/config/StyleConfig.php';

// Initialize configurations
$env = EnvironmentConfig::getInstance();
$textConfig = TextConfig::getInstance();
$styleConfig = StyleConfig::getInstance();
$auth = Auth::getInstance();

// Redirect if already logged in
if ($auth->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username and password are required.';
    } else {
        if ($auth->login($username, $password)) {
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}

// Handle admin user creation (only if no admin users exist)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_admin'])) {
    try {
        $db = DatabaseConfig::getInstance()->getConnection();
        $stmt = $db->query("SELECT COUNT(*) FROM tb_admin_users");
        $userCount = $stmt->fetchColumn();
        
        if ($userCount == 0) {
            $username = trim($_POST['new_username'] ?? '');
            $password = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            if (empty($username) || empty($password)) {
                $error = 'Username and password are required.';
            } elseif ($password !== $confirmPassword) {
                $error = 'Passwords do not match.';
            } elseif (strlen($password) < 8) {
                $error = 'Password must be at least 8 characters long.';
            } else {
                if ($auth->createAdminUser($username, $password)) {
                    $success = 'Admin user created successfully. You can now login.';
                } else {
                    $error = 'Failed to create admin user.';
                }
            }
        } else {
            $error = 'Admin users already exist. Please contact your administrator.';
        }
    } catch (Exception $e) {
        $error = 'Database error occurred.';
        error_log("Login page error: " . $e->getMessage());
    }
}

// Check if admin users exist
$hasAdminUsers = false;
try {
    $db = DatabaseConfig::getInstance()->getConnection();
    $stmt = $db->query("SELECT COUNT(*) FROM tb_admin_users");
    $hasAdminUsers = $stmt->fetchColumn() > 0;
} catch (Exception $e) {
    error_log("Database check error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($env->get('DEFAULT_UI_LANGUAGE', 'pt-BR')) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - <?= htmlspecialchars($textConfig->get('site_title', 'en-US', 'CineHax Play')) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: <?= $styleConfig->get('colors.primary_gradient') ?>;
            font-family: <?= $styleConfig->get('typography.font_family') ?>;
        }
        .login-card {
            background: <?= $styleConfig->get('dashboard.card_background') ?>;
            box-shadow: <?= $styleConfig->get('layout.box_shadow') ?>;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center">
    <div class="login-card max-w-md w-full mx-4 p-8 rounded-lg">
        <div class="text-center mb-8">
            <i class="fas fa-shield-alt text-4xl text-blue-600 mb-4"></i>
            <h1 class="text-2xl font-bold text-gray-800">Admin Dashboard</h1>
            <p class="text-gray-600 mt-2">Secure access to CineHax Play administration</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4" role="alert">
                <span class="block sm:inline"><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4" role="alert">
                <span class="block sm:inline"><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$hasAdminUsers): ?>
            <!-- First-time setup: Create admin user -->
            <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-4">
                <p class="font-bold">First-time Setup</p>
                <p class="text-sm">No admin users found. Create the first administrator account.</p>
            </div>
            
            <form method="POST" class="space-y-4">
                <div>
                    <label for="new_username" class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-user mr-2"></i>Username
                    </label>
                    <input type="text" id="new_username" name="new_username" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="Enter admin username">
                </div>

                <div>
                    <label for="new_password" class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-lock mr-2"></i>Password
                    </label>
                    <input type="password" id="new_password" name="new_password" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="Enter password (min 8 characters)">
                </div>

                <div>
                    <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-lock mr-2"></i>Confirm Password
                    </label>
                    <input type="password" id="confirm_password" name="confirm_password" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="Confirm password">
                </div>

                <button type="submit" name="create_admin" 
                        class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded transition duration-300">
                    <i class="fas fa-user-plus mr-2"></i>Create Admin Account
                </button>
            </form>
        <?php else: ?>
            <!-- Regular login form -->
            <form method="POST" class="space-y-6">
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-user mr-2"></i>Username
                    </label>
                    <input type="text" id="username" name="username" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="Enter your username">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-lock mr-2"></i>Password
                    </label>
                    <input type="password" id="password" name="password" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="Enter your password">
                </div>

                <button type="submit" name="login" 
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded transition duration-300">
                    <i class="fas fa-sign-in-alt mr-2"></i>Sign In
                </button>
            </form>
        <?php endif; ?>

        <div class="mt-6 text-center text-sm text-gray-500">
            <p><i class="fas fa-shield-alt mr-1"></i>Secure admin access to CineHax Play</p>
        </div>
    </div>

    <script>
        // Basic client-side validation
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const passwords = form.querySelectorAll('input[type="password"]');
                    if (passwords.length === 2) {
                        if (passwords[0].value !== passwords[1].value) {
                            e.preventDefault();
                            alert('Passwords do not match!');
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>