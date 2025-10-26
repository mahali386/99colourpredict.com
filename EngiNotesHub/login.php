<?php
require_once 'common/config.php';
$page_title = "Login - EngiNotesHub";

// Redirect if already logged in
if (is_logged_in()) {
    redirect('index.php');
}

$error_message = '';
$success_message = '';
$form_type = 'login'; // Default to login form

// Handle form toggle
if (isset($_GET['form']) && $_GET['form'] === 'signup') {
    $form_type = 'signup';
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['form_type'])) {
        if ($_POST['form_type'] === 'login') {
            // Handle login
            $email = sanitize_input($_POST['email']);
            $password = $_POST['password'];
            
            if (empty($email) || empty($password)) {
                $error_message = "Please fill in all fields.";
            } else {
                $stmt = $conn->prepare("SELECT id, full_name, password FROM users WHERE email = ? AND status = 'active'");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows === 1) {
                    $user = $result->fetch_assoc();
                    if (password_verify($password, $user['password'])) {
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['full_name'];
                        $_SESSION['success_message'] = "Welcome back, " . $user['full_name'] . "!";
                        redirect('index.php');
                    } else {
                        $error_message = "Invalid email or password.";
                    }
                } else {
                    $error_message = "Invalid email or password.";
                }
            }
        } elseif ($_POST['form_type'] === 'signup') {
            // Handle signup
            $full_name = sanitize_input($_POST['full_name']);
            $email = sanitize_input($_POST['email']);
            $password = $_POST['password'];
            $branch = sanitize_input($_POST['branch']);
            
            if (empty($full_name) || empty($email) || empty($password) || empty($branch)) {
                $error_message = "Please fill in all fields.";
                $form_type = 'signup';
            } elseif (strlen($password) < 6) {
                $error_message = "Password must be at least 6 characters long.";
                $form_type = 'signup';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error_message = "Please enter a valid email address.";
                $form_type = 'signup';
            } else {
                // Check if email already exists
                $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $error_message = "An account with this email already exists.";
                    $form_type = 'signup';
                } else {
                    // Create new user
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, branch) VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("ssss", $full_name, $email, $hashed_password, $branch);
                    
                    if ($stmt->execute()) {
                        $success_message = "Account created successfully! Please login.";
                        $form_type = 'login';
                    } else {
                        $error_message = "Error creating account. Please try again.";
                        $form_type = 'signup';
                    }
                }
            }
        }
    }
}

// Get branches for signup form
$branches_query = "SELECT name FROM categories WHERE type = 'branch' ORDER BY name";
$branches_result = $conn->query($branches_query);
$branches = [];
if ($branches_result) {
    while ($row = $branches_result->fetch_assoc()) {
        $branches[] = $row['name'];
    }
}

include 'common/header.php';
?>

<div class="container mx-auto px-4 py-8 max-w-md">
    <div class="bg-dark-100 rounded-lg shadow-lg p-8">
        <!-- Header -->
        <div class="text-center mb-8">
            <i class="fas fa-graduation-cap text-5xl text-blue-400 mb-4"></i>
            <h1 class="text-2xl font-bold mb-2">Welcome to EngiNotesHub</h1>
            <p class="text-gray-400">Your engineering notes companion</p>
        </div>

        <!-- Form Toggle Buttons -->
        <div class="flex mb-6 bg-dark-200 rounded-lg p-1">
            <button onclick="showForm('login')" id="loginBtn" 
                    class="flex-1 py-2 px-4 rounded-md text-center transition-colors <?php echo $form_type === 'login' ? 'bg-blue-600 text-white' : 'text-gray-400 hover:text-white'; ?>">
                Login
            </button>
            <button onclick="showForm('signup')" id="signupBtn" 
                    class="flex-1 py-2 px-4 rounded-md text-center transition-colors <?php echo $form_type === 'signup' ? 'bg-blue-600 text-white' : 'text-gray-400 hover:text-white'; ?>">
                Sign Up
            </button>
        </div>

        <!-- Error/Success Messages -->
        <?php if ($error_message): ?>
            <div class="bg-red-600 text-white p-3 rounded-lg mb-4">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="bg-green-600 text-white p-3 rounded-lg mb-4">
                <i class="fas fa-check-circle mr-2"></i>
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form id="loginForm" method="POST" class="space-y-4 <?php echo $form_type === 'login' ? '' : 'hidden'; ?>">
            <input type="hidden" name="form_type" value="login">
            
            <div>
                <label class="block text-sm font-medium mb-2">Email Address</label>
                <div class="relative">
                    <input type="email" name="email" required 
                           class="w-full bg-dark-300 border border-dark-400 rounded-lg pl-10 pr-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="Enter your email" value="<?php echo isset($_POST['email']) && $_POST['form_type'] === 'login' ? htmlspecialchars($_POST['email']) : ''; ?>">
                    <i class="fas fa-envelope absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-2">Password</label>
                <div class="relative">
                    <input type="password" name="password" required 
                           class="w-full bg-dark-300 border border-dark-400 rounded-lg pl-10 pr-12 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="Enter your password">
                    <i class="fas fa-lock absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                    <button type="button" onclick="togglePassword('password')" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-white">
                        <i class="fas fa-eye" id="password-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 px-4 rounded-lg font-semibold transition-colors">
                <i class="fas fa-sign-in-alt mr-2"></i>Login
            </button>

            <div class="text-center mt-4">
                <a href="#" class="text-blue-400 hover:text-blue-300 text-sm">Forgot Password?</a>
            </div>
        </form>

        <!-- Signup Form -->
        <form id="signupForm" method="POST" class="space-y-4 <?php echo $form_type === 'signup' ? '' : 'hidden'; ?>">
            <input type="hidden" name="form_type" value="signup">
            
            <div>
                <label class="block text-sm font-medium mb-2">Full Name</label>
                <div class="relative">
                    <input type="text" name="full_name" required 
                           class="w-full bg-dark-300 border border-dark-400 rounded-lg pl-10 pr-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="Enter your full name" value="<?php echo isset($_POST['full_name']) && $_POST['form_type'] === 'signup' ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                    <i class="fas fa-user absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-2">Email Address</label>
                <div class="relative">
                    <input type="email" name="email" required 
                           class="w-full bg-dark-300 border border-dark-400 rounded-lg pl-10 pr-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="Enter your email" value="<?php echo isset($_POST['email']) && $_POST['form_type'] === 'signup' ? htmlspecialchars($_POST['email']) : ''; ?>">
                    <i class="fas fa-envelope absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-2">Password</label>
                <div class="relative">
                    <input type="password" name="password" required minlength="6"
                           class="w-full bg-dark-300 border border-dark-400 rounded-lg pl-10 pr-12 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="Enter your password (min 6 chars)">
                    <i class="fas fa-lock absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                    <button type="button" onclick="togglePassword('password')" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-white">
                        <i class="fas fa-eye" id="password-eye"></i>
                    </button>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-2">Branch</label>
                <div class="relative">
                    <select name="branch" required 
                            class="w-full bg-dark-300 border border-dark-400 rounded-lg pl-10 pr-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 appearance-none">
                        <option value="">Select your branch</option>
                        <?php foreach ($branches as $branch): ?>
                            <option value="<?php echo htmlspecialchars($branch); ?>" 
                                    <?php echo (isset($_POST['branch']) && $_POST['form_type'] === 'signup' && $_POST['branch'] === $branch) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($branch); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <i class="fas fa-graduation-cap absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                    <i class="fas fa-chevron-down absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                </div>
            </div>

            <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white py-3 px-4 rounded-lg font-semibold transition-colors">
                <i class="fas fa-user-plus mr-2"></i>Create Account
            </button>
        </form>

        <!-- Social Login Options -->
        <div class="mt-6">
            <div class="relative mb-4">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-dark-400"></div>
                </div>
                <div class="relative flex justify-center text-sm">
                    <span class="px-2 bg-dark-100 text-gray-400">Or continue with</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <button class="flex items-center justify-center px-4 py-2 border border-dark-400 rounded-lg hover:bg-dark-300 transition-colors">
                    <i class="fab fa-google mr-2 text-red-400"></i>
                    Google
                </button>
                <button class="flex items-center justify-center px-4 py-2 border border-dark-400 rounded-lg hover:bg-dark-300 transition-colors">
                    <i class="fab fa-github mr-2 text-gray-300"></i>
                    GitHub
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function showForm(formType) {
        const loginForm = document.getElementById('loginForm');
        const signupForm = document.getElementById('signupForm');
        const loginBtn = document.getElementById('loginBtn');
        const signupBtn = document.getElementById('signupBtn');
        
        if (formType === 'login') {
            loginForm.classList.remove('hidden');
            signupForm.classList.add('hidden');
            loginBtn.classList.add('bg-blue-600', 'text-white');
            loginBtn.classList.remove('text-gray-400');
            signupBtn.classList.remove('bg-blue-600', 'text-white');
            signupBtn.classList.add('text-gray-400');
        } else {
            signupForm.classList.remove('hidden');
            loginForm.classList.add('hidden');
            signupBtn.classList.add('bg-blue-600', 'text-white');
            signupBtn.classList.remove('text-gray-400');
            loginBtn.classList.remove('bg-blue-600', 'text-white');
            loginBtn.classList.add('text-gray-400');
        }
    }
    
    function togglePassword(inputName) {
        const input = document.querySelector(`input[name="${inputName}"]`);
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
    
    // Initialize form based on PHP variable
    document.addEventListener('DOMContentLoaded', function() {
        showForm('<?php echo $form_type; ?>');
    });
</script>

<?php include 'common/bottom.php'; ?>
