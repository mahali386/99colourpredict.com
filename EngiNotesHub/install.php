<?php
// Database Installation Script
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EngiNotesHub - Installation</title>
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
</head>
<body class="bg-dark-200 text-white min-h-screen">
    <div class="container mx-auto px-4 py-8 max-w-2xl">
        <div class="bg-dark-100 rounded-lg shadow-lg p-8">
            <div class="text-center mb-8">
                <i class="fas fa-graduation-cap text-6xl text-blue-400 mb-4"></i>
                <h1 class="text-3xl font-bold mb-2">EngiNotesHub</h1>
                <p class="text-gray-400">Database Installation & Setup</p>
            </div>

            <?php
            if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                try {
                    // Database connection details
                    $host = '127.0.0.1';
                    $username = 'root';
                    $password = 'root';
                    $database = 'enginoteshub_db';
                    
                    // Create connection without selecting database
                    $conn = new mysqli($host, $username, $password);
                    
                    if ($conn->connect_error) {
                        throw new Exception("Connection failed: " . $conn->connect_error);
                    }
                    
                    // Create database
                    $sql = "CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
                    if (!$conn->query($sql)) {
                        throw new Exception("Error creating database: " . $conn->error);
                    }
                    
                    // Select the database
                    $conn->select_db($database);
                    
                    // Create tables
                    $tables = [
                        // Users table
                        "CREATE TABLE IF NOT EXISTS `users` (
                            `id` int(11) NOT NULL AUTO_INCREMENT,
                            `full_name` varchar(100) NOT NULL,
                            `email` varchar(100) NOT NULL UNIQUE,
                            `password` varchar(255) NOT NULL,
                            `branch` varchar(50) NOT NULL,
                            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                            `status` enum('active','suspended') DEFAULT 'active',
                            PRIMARY KEY (`id`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                        
                        // Admin table
                        "CREATE TABLE IF NOT EXISTS `admin` (
                            `id` int(11) NOT NULL AUTO_INCREMENT,
                            `username` varchar(50) NOT NULL UNIQUE,
                            `password` varchar(255) NOT NULL,
                            PRIMARY KEY (`id`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                        
                        // Notes table
                        "CREATE TABLE IF NOT EXISTS `notes` (
                            `id` int(11) NOT NULL AUTO_INCREMENT,
                            `user_id` int(11) NOT NULL,
                            `title` varchar(200) NOT NULL,
                            `description` text,
                            `file_path` varchar(255) NOT NULL,
                            `file_type` varchar(50) NOT NULL,
                            `branch` varchar(50) NOT NULL,
                            `semester` varchar(20) NOT NULL,
                            `subject` varchar(100) NOT NULL,
                            `tags` text,
                            `upload_date` timestamp DEFAULT CURRENT_TIMESTAMP,
                            `status` enum('pending','approved','rejected') DEFAULT 'approved',
                            `downloads_count` int(11) DEFAULT 0,
                            PRIMARY KEY (`id`),
                            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                        
                        // Reviews table
                        "CREATE TABLE IF NOT EXISTS `reviews` (
                            `id` int(11) NOT NULL AUTO_INCREMENT,
                            `note_id` int(11) NOT NULL,
                            `user_id` int(11) NOT NULL,
                            `rating` int(1) NOT NULL CHECK (rating >= 1 AND rating <= 5),
                            `review_text` text,
                            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                            PRIMARY KEY (`id`),
                            FOREIGN KEY (`note_id`) REFERENCES `notes`(`id`) ON DELETE CASCADE,
                            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
                            UNIQUE KEY `unique_user_note_review` (`user_id`, `note_id`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                        
                        // Bookmarks table
                        "CREATE TABLE IF NOT EXISTS `bookmarks` (
                            `id` int(11) NOT NULL AUTO_INCREMENT,
                            `user_id` int(11) NOT NULL,
                            `note_id` int(11) NOT NULL,
                            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                            PRIMARY KEY (`id`),
                            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
                            FOREIGN KEY (`note_id`) REFERENCES `notes`(`id`) ON DELETE CASCADE,
                            UNIQUE KEY `unique_user_note_bookmark` (`user_id`, `note_id`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                        
                        // Comments table
                        "CREATE TABLE IF NOT EXISTS `comments` (
                            `id` int(11) NOT NULL AUTO_INCREMENT,
                            `note_id` int(11) NOT NULL,
                            `user_id` int(11) NOT NULL,
                            `comment_text` text NOT NULL,
                            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
                            PRIMARY KEY (`id`),
                            FOREIGN KEY (`note_id`) REFERENCES `notes`(`id`) ON DELETE CASCADE,
                            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
                        
                        // Categories table
                        "CREATE TABLE IF NOT EXISTS `categories` (
                            `id` int(11) NOT NULL AUTO_INCREMENT,
                            `type` enum('branch','semester','subject') NOT NULL,
                            `name` varchar(100) NOT NULL,
                            PRIMARY KEY (`id`),
                            UNIQUE KEY `unique_type_name` (`type`, `name`)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
                    ];
                    
                    foreach ($tables as $table_sql) {
                        if (!$conn->query($table_sql)) {
                            throw new Exception("Error creating table: " . $conn->error);
                        }
                    }
                    
                    // Insert default admin credentials
                    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("INSERT IGNORE INTO admin (username, password) VALUES (?, ?)");
                    $stmt->bind_param("ss", $admin_username, $admin_password);
                    $admin_username = 'admin';
                    $stmt->execute();
                    
                    // Insert default categories
                    $default_categories = [
                        // Branches
                        ['branch', 'Computer Science Engineering (CSE)'],
                        ['branch', 'Mechanical Engineering (ME)'],
                        ['branch', 'Electrical & Electronics Engineering (EEE)'],
                        ['branch', 'Electronics & Communication Engineering (ECE)'],
                        ['branch', 'Civil Engineering (CE)'],
                        ['branch', 'Chemical Engineering (ChE)'],
                        ['branch', 'Information Technology (IT)'],
                        ['branch', 'Aerospace Engineering (AE)'],
                        
                        // Semesters
                        ['semester', '1st Semester'],
                        ['semester', '2nd Semester'],
                        ['semester', '3rd Semester'],
                        ['semester', '4th Semester'],
                        ['semester', '5th Semester'],
                        ['semester', '6th Semester'],
                        ['semester', '7th Semester'],
                        ['semester', '8th Semester'],
                        
                        // Common Subjects
                        ['subject', 'Mathematics'],
                        ['subject', 'Physics'],
                        ['subject', 'Chemistry'],
                        ['subject', 'Programming'],
                        ['subject', 'Data Structures'],
                        ['subject', 'Algorithms'],
                        ['subject', 'Database Management'],
                        ['subject', 'Operating Systems'],
                        ['subject', 'Computer Networks'],
                        ['subject', 'Software Engineering'],
                        ['subject', 'Machine Learning'],
                        ['subject', 'Artificial Intelligence'],
                        ['subject', 'Web Development'],
                        ['subject', 'Mobile Development'],
                        ['subject', 'Digital Electronics'],
                        ['subject', 'Microprocessors'],
                        ['subject', 'Control Systems'],
                        ['subject', 'Signal Processing'],
                        ['subject', 'Engineering Mechanics'],
                        ['subject', 'Thermodynamics'],
                        ['subject', 'Fluid Mechanics'],
                        ['subject', 'Materials Science']
                    ];
                    
                    $stmt = $conn->prepare("INSERT IGNORE INTO categories (type, name) VALUES (?, ?)");
                    foreach ($default_categories as $category) {
                        $stmt->bind_param("ss", $category[0], $category[1]);
                        $stmt->execute();
                    }
                    
                    $conn->close();
                    
                    echo '<div class="bg-green-600 text-white p-4 rounded-lg mb-6">
                            <i class="fas fa-check-circle mr-2"></i>
                            Database installation completed successfully!
                          </div>';
                    
                    echo '<div class="bg-blue-600 text-white p-4 rounded-lg mb-6">
                            <h3 class="font-semibold mb-2">Default Admin Credentials:</h3>
                            <p><strong>Username:</strong> admin</p>
                            <p><strong>Password:</strong> admin123</p>
                          </div>';
                    
                    echo '<div class="text-center">
                            <a href="login.php" class="bg-blue-600 hover:bg-blue-700 px-6 py-3 rounded-lg transition-colors inline-block">
                                <i class="fas fa-arrow-right mr-2"></i>Go to Login Page
                            </a>
                          </div>';
                    
                } catch (Exception $e) {
                    echo '<div class="bg-red-600 text-white p-4 rounded-lg mb-6">
                            <i class="fas fa-exclamation-circle mr-2"></i>
                            Installation Error: ' . $e->getMessage() . '
                          </div>';
                    
                    echo '<div class="text-center">
                            <button onclick="location.reload()" class="bg-orange-600 hover:bg-orange-700 px-6 py-3 rounded-lg transition-colors">
                                <i class="fas fa-redo mr-2"></i>Try Again
                            </button>
                          </div>';
                }
            } else {
            ?>
            
            <div class="space-y-6">
                <div class="bg-yellow-600 text-white p-4 rounded-lg">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <strong>Before proceeding:</strong> Make sure MySQL server is running and accessible with the following credentials:
                    <ul class="mt-2 ml-4">
                        <li>• Host: 127.0.0.1</li>
                        <li>• Username: root</li>
                        <li>• Password: root</li>
                    </ul>
                </div>
                
                <div class="bg-dark-300 p-6 rounded-lg">
                    <h3 class="text-xl font-semibold mb-4">Installation will:</h3>
                    <ul class="space-y-2 text-gray-300">
                        <li><i class="fas fa-check text-green-400 mr-2"></i>Create database: enginoteshub_db</li>
                        <li><i class="fas fa-check text-green-400 mr-2"></i>Create all required tables</li>
                        <li><i class="fas fa-check text-green-400 mr-2"></i>Insert default admin credentials</li>
                        <li><i class="fas fa-check text-green-400 mr-2"></i>Setup default categories (branches, semesters, subjects)</li>
                    </ul>
                </div>
                
                <form method="POST" class="text-center">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 px-8 py-4 rounded-lg text-lg font-semibold transition-colors">
                        <i class="fas fa-download mr-2"></i>Install Database
                    </button>
                </form>
            </div>
            
            <?php } ?>
        </div>
    </div>
</body>
</html>
