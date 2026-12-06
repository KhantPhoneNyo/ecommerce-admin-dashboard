<?php
// Enable comprehensive error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session if it's not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// This assumes 'connect.php' returns a PDO object named $conn
$conn = require_once 'connect.php';

$error_message = "";
$success_message = "";

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirmPassword = trim($_POST['confirmPassword']);
    $terms = isset($_POST['terms']);
    $gender = $_POST['gender'];
    
    // Server-side validation
    if (empty($username) || empty($email) || empty($password) || empty($confirmPassword)) {
        $error_message = "Please fill in all required fields.";
    } elseif (strlen($username) < 3) {
        $error_message = "Username must be at least 3 characters long.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirmPassword) {
        $error_message = "Passwords do not match.";
    } elseif (!$terms) {
        $error_message = "You must accept the terms and conditions.";
    } else {
        try {
            // Check if email already exists in the 'users' table
            $check_email = $conn->prepare("SELECT email FROM users WHERE email = ?");
            $check_email->execute([$email]);
            
            if ($check_email->rowCount() > 0) {
                $error_message = "An account with this email already exists.";
            } else {
                // FIX: Storing password without hashing as requested.
                // NOTE: Storing passwords in plain text is a significant security risk.
                
                // Insert new user into the 'users' table
                $sql = "INSERT INTO users (username, email, password, gender) VALUES (?,?,?,?)";
                $stmt = $conn->prepare($sql);

                if ($stmt->execute([$username, $email, $password, $gender])) {
                    $success_message = "Account created successfully! Redirecting to login...";
                    $_POST = array(); 
                    
                    // Use JavaScript to show a modal and then redirect
                    echo "<script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const successModal = document.getElementById('successModal');
                            if (successModal) {
                                successModal.classList.remove('hidden');
                                setTimeout(function() {
                                    window.location.href = 'signin.php';
                                }, 2000);
                            }
                        });
                      </script>";
                } else {
                    $error_message = "Registration failed. Please try again.";
                }
            }
        } catch(PDOException $e) {
            error_log("Signup PDO Error: ". $e->getMessage());
            $error_message = "Registration failed due to a database error. Please try again later.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DASHBOARD - Sign Up</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>

<body class="bg-slate-900 text-gray-200 flex items-center justify-center min-h-screen p-4">
    <div class="w-full max-w-sm sm:max-w-md md:max-w-lg">
        <div class="bg-slate-800 rounded-xl shadow-2xl p-6 sm:p-8">
            <div class="flex items-center justify-between mb-6">
                <a href="" class="flex items-center">
                    <h3 class="text-blue-500 text-2xl sm:text-3xl font-bold">
                        <i class="fa fa-hashtag mr-2"></i>DASHBOARD
                    </h3>
                </a>
                <h3 class="text-2xl sm:text-3xl font-bold">Sign Up</h3>
            </div>

            <div id="successModal" class="hidden fixed inset-0 bg-gray-900 bg-opacity-75 z-50 flex items-center justify-center p-4">
                <div class="bg-slate-700 p-8 rounded-xl shadow-lg text-center border border-green-500">
                    <i class="fas fa-check-circle text-green-500 text-6xl mb-4 animate-bounce"></i>
                    <p class="text-xl font-bold">Account created successfully!</p>
                    <p class="text-sm mt-2 text-gray-400">Redirecting to the sign-in page...</p>
                </div>
            </div>

            <?php if (!empty($error_message)): ?>
                <div class="bg-red-500/20 text-red-400 p-4 rounded-lg flex items-center gap-2 mb-4 font-semibold">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error_message); ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($success_message)): ?>
                <div class="bg-green-500/20 text-green-400 p-4 rounded-lg flex items-center gap-2 mb-4 font-semibold">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($success_message); ?></span>
                </div>
            <?php endif; ?>

            <form id="signupForm" class="space-y-4" method="post" action="signup.php">
                <div class="relative">
                    <label for="username" class="sr-only">Username</label>
                    <input type="text" id="username" name="username" placeholder="Username" class="w-full px-4 py-3 bg-slate-700 text-white rounded-lg border-2 border-transparent focus:border-blue-500 focus:outline-none transition-colors" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '';?>" required>
                </div>
                <div class="relative">
                    <label for="email" class="sr-only">Email address</label>
                    <input type="email" id="email" name="email" placeholder="Email address" class="w-full px-4 py-3 bg-slate-700 text-white rounded-lg border-2 border-transparent focus:border-blue-500 focus:outline-none transition-colors" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '';?>" required>
                </div>
                <div class="relative">
                    <label for="gender" class="sr-only">Gender</label>
                    <select id="gender" name="gender" class="w-full px-4 py-3 bg-slate-700 text-white rounded-lg border-2 border-transparent focus:border-blue-500 focus:outline-none transition-colors" required>
                        <option value="">Select your gender</option>
                        <option value="male" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'male') ? 'selected' : '';?>>Male</option>
                        <option value="female" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'female') ? 'selected' : '';?>>Female</option>
                        <option value="other" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'other') ? 'selected' : '';?>>Other</option>
                        <option value="prefer-not-to-say" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'prefer-not-to-say') ? 'selected' : '';?>>Prefer not to say</option>
                    </select>
                </div>
                <div class="space-y-2">
                    <div class="relative password-input-wrapper">
                        <label for="password" class="sr-only">Password</label>
                        <input type="password" id="password" name="password" placeholder="Password" class="w-full px-4 py-3 bg-slate-700 text-white rounded-lg border-2 border-transparent focus:border-blue-500 focus:outline-none transition-colors" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="relative password-input-wrapper">
                    <label for="confirmPassword" class="sr-only">Confirm Password</label>
                    <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Confirm Password" class="w-full px-4 py-3 bg-slate-700 text-white rounded-lg border-2 border-transparent focus:border-blue-500 focus:outline-none transition-colors" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('confirmPassword')">
                        <i class="fas fa-eye"></i>
                        </button>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <div class="flex items-center">
                        <input type="checkbox" id="terms" name="terms" class="form-checkbox h-4 w-4 text-blue-500 bg-gray-700 border-gray-600 rounded" <?php echo (isset($_POST['terms'])) ? 'checked' : '';?> required>
                        <label for="terms" class="ml-2 text-gray-400">
                            I agree to the <a href="#" class="text-blue-500 hover:underline">Terms & Conditions</a>
                        </label>
                    </div>
                </div>
                
                <div class="flex items-center text-sm">
                    <input type="checkbox" id="newsletter" name="newsletter" class="form-checkbox h-4 w-4 text-blue-500 bg-gray-700 border-gray-600 rounded" <?php echo (isset($_POST['newsletter'])) ? 'checked' : '';?>>
                    <label for="newsletter" class="ml-2 text-gray-400 flex items-center">
                        <i class="fas fa-envelope-open mr-2 text-blue-500"></i>
                        Subscribe to our newsletter
                    </label>
                </div>

                <button type="submit" name="submit" class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg transition-colors">
                    <i class="fas fa-user-plus mr-2"></i>Sign Up
                </button>
            </form>

            <div class="relative text-center my-6">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-gray-700"></div>
                </div>
                <div class="relative inline-block px-4 bg-slate-800 text-sm text-gray-400">
                    Or sign up with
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

            <p class="text-center mt-6 text-sm">
                Already have an Account?
                <a href="signin.php" class="text-blue-500 hover:underline font-bold">Sign In</a>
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
