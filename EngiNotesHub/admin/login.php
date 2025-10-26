<?php
require_once '../common/config.php';
$page_title = "Admin Login - EngiNotesHub";

// Redirect if already logged in as admin
if (is_admin_logged_in()) {
    redirect('index.php');
}

$error_message = '';

// Handle login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize_input($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error_message = "Please fill in all fields.";
    } else {
        $stmt = $conn->prepare("SELECT id, password FROM admin WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $username;
                redirect('index.php');
            } else {
                $error_message = "Invalid username or password.";
            }
        } else {
            $error_message = "Invalid username or password.";
        }
    }
}

include '../common/header.php';
?>

<div class="container mx-auto px-4 py-8 max-w-md">
    <div class="bg-dark-100 rounded-lg shadow-lg p-8">
        <!-- Header -->
        <div class="text-center mb-8">
            <i class="fas fa-shield-alt text-5xl text-red-400 mb-4"></i>
            <h1 class="text-2xl font-bold mb-2">Admin Panel</h1>
            <p class="text-gray-400">Access restricted to administrators</p>
        </div>

        <!-- Error Message -->
        <?php if ($error_message): ?>
            <div class="bg-red-600 text-white p-3 rounded-lg mb-4">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium mb-2">Username</label>
                <div class="relative">
                    <input type="text" name="username" required 
                           class="w-full bg-dark-300 border border-dark-400 rounded-lg pl-10 pr-4 py-3 focus:outline-none focus:ring-2 focus:ring-red-500"
                           placeholder="Enter admin username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    <i class="fas fa-user absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-2">Password</label>
                <div class="relative">
                    <input type="password" name="password" required 
                           class="w-full bg-dark-300 border border-dark-400 rounded-lg pl-10 pr-12 py-3 focus:outline-none focus:ring-2 focus:ring-red-500"
                           placeholder="Enter admin password">
                    <i class="fas fa-lock absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                    <button type="button" onclick="togglePassword()" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-white">
                        <i class="fas fa-eye" id="password-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white py-3 px-4 rounded-lg font-semibold transition-colors">
                <i class="fas fa-sign-in-alt mr-2"></i>Login as Admin
            </button>
        </form>

        <!-- Back to User Site -->
        <div class="text-center mt-6 pt-6 border-t border-dark-300">
            <a href="../index.php" class="text-blue-400 hover:text-blue-300 text-sm">
                <i class="fas fa-arrow-left mr-1"></i>Back to Main Site
            </a>
        </div>

        <!-- Default Credentials Info (for development) -->
        <div class="mt-6 p-3 bg-yellow-600/10 border border-yellow-600/20 rounded-lg">
            <p class="text-yellow-400 text-sm text-center">
                <i class="fas fa-info-circle mr-1"></i>
                Default: admin / admin123
            </p>
        </div>
    </div>
</div>

<script>
    function togglePassword() {
        const input = document.querySelector('input[name="password"]');
        const eye = document.getElementById('password-eye');
        
        if (input.type === 'password') {
            input.type = 'text';
            eye.classList.remove('fa-eye');
            eye.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            eye.classList.remove('fa-eye-slash');
            eye.classList.add('fa-eye');
        }
    }
</script>

<?php include '../common/bottom.php'; ?>
