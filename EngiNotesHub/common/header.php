<?php
if (!isset($page_title)) {
    $page_title = "EngiNotesHub";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        dark: {
                            100: '#1e293b',
                            200: '#0f172a',
                            300: '#334155',
                            400: '#475569'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        /* Disable text selection */
        * {
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
            user-select: none;
        }
        
        /* Allow text selection for form inputs */
        input, textarea, select {
            -webkit-user-select: text;
            -moz-user-select: text;
            -ms-user-select: text;
            user-select: text;
        }
        
        /* Disable zoom */
        body {
            touch-action: pan-x pan-y;
        }
    </style>
</head>
<body class="bg-dark-200 text-white min-h-screen">
    <!-- Top Navigation -->
    <header class="bg-dark-100 border-b border-dark-300 sticky top-0 z-50">
        <div class="container mx-auto px-4 py-3">
            <div class="flex items-center justify-between">
                <!-- Logo -->
                <a href="<?php echo is_admin_logged_in() ? 'admin/' : ''; ?>index.php" class="text-xl font-bold text-blue-400">
                    <i class="fas fa-graduation-cap mr-2"></i>EngiNotesHub
                </a>
                
                <!-- Search Bar (only for user panel) -->
                <?php if (!is_admin_logged_in()): ?>
                <div class="flex-1 max-w-md mx-4">
                    <form method="GET" action="search_results.php" class="relative">
                        <input type="text" name="q" placeholder="Search notes..." 
                               value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>"
                               class="w-full bg-dark-300 text-white border border-dark-400 rounded-lg pl-10 pr-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button type="submit" class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
                <?php endif; ?>
                
                <!-- User Menu -->
                <div class="flex items-center space-x-4">
                    <!-- Theme Toggle -->
                    <button onclick="toggleTheme()" class="p-2 rounded-lg bg-dark-300 hover:bg-dark-400 transition-colors">
                        <i class="fas fa-moon" id="theme-icon"></i>
                    </button>
                    
                    <?php if (is_logged_in() || is_admin_logged_in()): ?>
                        <div class="flex items-center space-x-2">
                            <?php if (is_admin_logged_in()): ?>
                                <span class="text-sm text-gray-300">Admin Panel</span>
                                <a href="logout.php" class="bg-red-600 hover:bg-red-700 px-3 py-2 rounded-lg text-sm transition-colors">
                                    <i class="fas fa-sign-out-alt mr-1"></i>Logout
                                </a>
                            <?php else: ?>
                                <?php 
                                $user = get_user_by_id($conn, $_SESSION['user_id']);
                                if ($user): 
                                ?>
                                    <span class="text-sm text-gray-300">Hi, <?php echo htmlspecialchars($user['full_name']); ?></span>
                                    <a href="profile.php" class="bg-blue-600 hover:bg-blue-700 px-3 py-2 rounded-lg text-sm transition-colors">
                                        <i class="fas fa-user mr-1"></i>Profile
                                    </a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <a href="login.php" class="bg-blue-600 hover:bg-blue-700 px-4 py-2 rounded-lg transition-colors">
                            <i class="fas fa-sign-in-alt mr-1"></i>Login
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <script>
        // Disable right-click context menu
        document.addEventListener('contextmenu', function(e) {
            e.preventDefault();
        });
        
        // Disable common keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Disable Ctrl+A (select all)
            if (e.ctrlKey && e.key === 'a') {
                e.preventDefault();
            }
            // Disable Ctrl+U (view source)
            if (e.ctrlKey && e.key === 'u') {
                e.preventDefault();
            }
            // Disable Ctrl+Shift+I (developer tools)
            if (e.ctrlKey && e.shiftKey && e.key === 'I') {
                e.preventDefault();
            }
            // Disable F12 (developer tools)
            if (e.key === 'F12') {
                e.preventDefault();
            }
            // Disable Ctrl+S (save)
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
            }
            // Disable Ctrl++ and Ctrl+- (zoom)
            if (e.ctrlKey && (e.key === '+' || e.key === '-' || e.key === '=')) {
                e.preventDefault();
            }
            // Disable Ctrl+0 (reset zoom)
            if (e.ctrlKey && e.key === '0') {
                e.preventDefault();
            }
        });
        
        // Disable zoom with mouse wheel
        document.addEventListener('wheel', function(e) {
            if (e.ctrlKey) {
                e.preventDefault();
            }
        }, { passive: false });
        
        // Theme toggle functionality
        function toggleTheme() {
            const html = document.documentElement;
            const themeIcon = document.getElementById('theme-icon');
            
            if (html.classList.contains('dark')) {
                html.classList.remove('dark');
                themeIcon.className = 'fas fa-sun';
                localStorage.setItem('theme', 'light');
                document.body.className = 'bg-gray-100 text-gray-900 min-h-screen';
            } else {
                html.classList.add('dark');
                themeIcon.className = 'fas fa-moon';
                localStorage.setItem('theme', 'dark');
                document.body.className = 'bg-dark-200 text-white min-h-screen';
            }
        }
        
        // Load theme from localStorage
        document.addEventListener('DOMContentLoaded', function() {
            const savedTheme = localStorage.getItem('theme') || 'dark';
            const html = document.documentElement;
            const themeIcon = document.getElementById('theme-icon');
            
            if (savedTheme === 'dark') {
                html.classList.add('dark');
                themeIcon.className = 'fas fa-moon';
                document.body.className = 'bg-dark-200 text-white min-h-screen';
            } else {
                html.classList.remove('dark');
                themeIcon.className = 'fas fa-sun';
                document.body.className = 'bg-gray-100 text-gray-900 min-h-screen';
            }
        });
    </script>
