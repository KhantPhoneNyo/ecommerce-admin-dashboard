<?php
// Enable comprehensive error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start a new session or resume the existing one
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include the database connection file
// This assumes 'connect.php' returns a PDO object named $conn
$conn = require_once 'connect.php';

$error_message = '';
$success_message = '';

// Check if the form has been submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error_message = "Please enter both email and password.";
   
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DASHBOARD - Sign In</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
        /* Custom styling for the password toggle button */
        .password-input-wrapper {
            position: relative;
        }
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #9CA3AF;
            background: none;
            border: none;
            padding: 0;
            transition: color 0.2s;
        }
        .password-toggle:hover {
            color: #fff;
        }
    </style>
</head>

<body class="bg-slate-900 text-gray-200 flex items-center justify-center min-h-screen p-4">
    <!-- The main sign-in container -->
    <div class="w-full max-w-sm sm:max-w-md md:max-w-lg">
        <div class="bg-slate-800 rounded-xl shadow-2xl p-6 sm:p-8">
            <div class="flex items-center justify-between mb-6">
                <a href="" class="flex items-center">
                    <h3 class="text-blue-500 text-2xl sm:text-3xl font-bold">
                        <i class="fa fa-hashtag mr-2"></i>DASHBOARD
                    </h3>
                </a>
                <h3 class="text-2xl sm:text-3xl font-bold">Sign In</h3>
            </div>

            <!-- Display error message -->
            <?php if (!empty($error_message)): ?>
                <div class="bg-red-500/20 text-red-400 p-4 rounded-lg flex items-center gap-2 mb-4 font-semibold">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error_message); ?></span>
                </div>
            <?php endif; ?>
            
            <!-- Display success message -->
            <?php if (!empty($success_message)): ?>
                <div class="bg-green-500/20 text-green-400 p-4 rounded-lg flex items-center gap-2 mb-4 font-semibold">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($success_message); ?></span>
                </div>
            <?php endif; ?>

            <!-- Sign In Form -->
            <form id="signinForm" class="space-y-4" method="post" action="signin.php">
                <!-- Email Input -->
                <div class="relative">
                    <label for="email" class="sr-only">Email address</label>
                    <input type="email" id="email" name="email" placeholder="Email address" class="w-full px-4 py-3 bg-slate-700 text-white rounded-lg border-2 border-transparent focus:border-blue-500 focus:outline-none transition-colors" required>
                </div>
                <!-- Password Input with toggle button -->
                <div class="relative password-input-wrapper">
                    <label for="password" class="sr-only">Password</label>
                    <input type="password" id="password" name="password" placeholder="Password" class="w-full px-4 py-3 bg-slate-700 text-white rounded-lg border-2 border-transparent focus:border-blue-500 focus:outline-none transition-colors" required>
                    <button type="button" class="password-toggle" onclick="togglePassword('password')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                
                <div class="flex items-center justify-between text-sm">
                    <div class="flex items-center">
                        <input type="checkbox" id="rememberMe" name="rememberMe" class="form-checkbox h-4 w-4 text-blue-500 bg-gray-700 border-gray-600 rounded">
                        <label for="rememberMe" class="ml-2 text-gray-400">
                            Remember Me
                        </label>
                    </div>
                </div>

                <!-- Sign In Button -->
                <button type="submit" name="submit" class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg transition-colors">
                    <i class="fas fa-sign-in-alt mr-2"></i>Sign In
                </button>
            </form>

            <!-- Divider or Social Login options -->
            <div class="relative text-center my-6">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-gray-700"></div>
                </div>
                <div class="relative inline-block px-4 bg-slate-800 text-sm text-gray-400">
                    Or sign in with
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-4">
                <button class="flex-1 py-3 px-4 bg-slate-700 text-gray-300 font-bold rounded-lg hover:bg-slate-600 transition-colors">
                    <i class="fab fa-google mr-2 text-red-500"></i>Google
                </button>
                <button class="flex-1 py-3 px-4 bg-slate-700 text-gray-300 font-bold rounded-lg hover:bg-slate-600 transition-colors">
                    <i class="fab fa-facebook-f mr-2 text-blue-500"></i>Facebook
                </button>
            </div>

            <!-- Footer with Sign Up Link -->
            <p class="text-center mt-6 text-sm">
                Don't have an Account?
                <a href="signup.php" class="text-blue-500 hover:underline font-bold">Sign Up</a>
            </p>
        </div>
    </div>
    
    <script>
        // Toggles the visibility of a password input field.
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = field.nextElementSibling.querySelector("i");
            if (field.type === "password") {
                field.type = "text";
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
            } else {
                field.type = "password";
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
            }
        }
    </script>
</body>
</html>

