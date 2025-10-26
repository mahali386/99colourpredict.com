<?php
require_once '../common/config.php';
$page_title = "Admin Dashboard - EngiNotesHub";

// Check admin authentication
if (!is_admin_logged_in()) {
    redirect('login.php');
}

// Get dashboard statistics
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM users WHERE status = 'active') as total_users,
    (SELECT COUNT(*) FROM notes WHERE status = 'approved') as total_notes,
    (SELECT COUNT(*) FROM notes WHERE status = 'pending') as pending_notes,
    (SELECT COUNT(*) FROM notes WHERE status = 'rejected') as rejected_notes,
    (SELECT SUM(downloads_count) FROM notes) as total_downloads,
    (SELECT COUNT(*) FROM reviews) as total_reviews,
    (SELECT COUNT(*) FROM users WHERE DATE(created_at) = CURDATE()) as today_users,
    (SELECT COUNT(*) FROM notes WHERE DATE(upload_date) = CURDATE()) as today_notes";

$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get recent users
$recent_users_query = "SELECT id, full_name, email, branch, created_at FROM users WHERE status = 'active' ORDER BY created_at DESC LIMIT 10";
$recent_users_result = $conn->query($recent_users_query);

// Get recent notes
$recent_notes_query = "
    SELECT n.*, u.full_name as uploader_name 
    FROM notes n 
    JOIN users u ON n.user_id = u.id 
    ORDER BY n.upload_date DESC 
    LIMIT 10";
$recent_notes_result = $conn->query($recent_notes_query);

// Get monthly statistics for chart
$monthly_stats_query = "
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as user_count
    FROM users 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month";
$monthly_stats_result = $conn->query($monthly_stats_query);

$monthly_data = [];
while ($row = $monthly_stats_result->fetch_assoc()) {
    $monthly_data[] = $row;
}

include '../common/header.php';
?>

<div class="container mx-auto px-4 py-6">
    <!-- Dashboard Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold mb-2">Admin Dashboard</h1>
        <p class="text-gray-400">Welcome back, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</p>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Total Users -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-700 rounded-lg p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-sm">Total Users</p>
                    <p class="text-3xl font-bold"><?php echo number_format($stats['total_users']); ?></p>
                    <?php if ($stats['today_users'] > 0): ?>
                        <p class="text-blue-200 text-sm">+<?php echo $stats['today_users']; ?> today</p>
                    <?php endif; ?>
                </div>
                <i class="fas fa-users text-4xl text-blue-200"></i>
            </div>
        </div>

        <!-- Total Notes -->
        <div class="bg-gradient-to-r from-green-600 to-green-700 rounded-lg p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-100 text-sm">Total Notes</p>
                    <p class="text-3xl font-bold"><?php echo number_format($stats['total_notes']); ?></p>
                    <?php if ($stats['today_notes'] > 0): ?>
                        <p class="text-green-200 text-sm">+<?php echo $stats['today_notes']; ?> today</p>
                    <?php endif; ?>
                </div>
                <i class="fas fa-file-alt text-4xl text-green-200"></i>
            </div>
        </div>

        <!-- Pending Notes -->
        <div class="bg-gradient-to-r from-yellow-600 to-yellow-700 rounded-lg p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-yellow-100 text-sm">Pending Review</p>
                    <p class="text-3xl font-bold"><?php echo number_format($stats['pending_notes']); ?></p>
                    <?php if ($stats['pending_notes'] > 0): ?>
                        <p class="text-yellow-200 text-sm">Requires attention</p>
                    <?php endif; ?>
                </div>
                <i class="fas fa-clock text-4xl text-yellow-200"></i>
            </div>
        </div>

        <!-- Total Downloads -->
        <div class="bg-gradient-to-r from-purple-600 to-purple-700 rounded-lg p-6 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-purple-100 text-sm">Total Downloads</p>
                    <p class="text-3xl font-bold"><?php echo number_format($stats['total_downloads']); ?></p>
                    <p class="text-purple-200 text-sm"><?php echo number_format($stats['total_reviews']); ?> reviews</p>
                </div>
                <i class="fas fa-download text-4xl text-purple-200"></i>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="bg-dark-100 rounded-lg p-6 mb-8">
        <h2 class="text-xl font-bold mb-4">Quick Actions</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <a href="manage_users.php" class="bg-blue-600 hover:bg-blue-700 text-center py-4 rounded-lg transition-colors">
                <i class="fas fa-users text-2xl mb-2 block"></i>
                <span class="text-sm">Manage Users</span>
            </a>
            <a href="manage_notes.php" class="bg-green-600 hover:bg-green-700 text-center py-4 rounded-lg transition-colors">
                <i class="fas fa-file-alt text-2xl mb-2 block"></i>
                <span class="text-sm">Manage Notes</span>
            </a>
            <a href="manage_categories.php" class="bg-purple-600 hover:bg-purple-700 text-center py-4 rounded-lg transition-colors">
                <i class="fas fa-tags text-2xl mb-2 block"></i>
                <span class="text-sm">Categories</span>
            </a>
            <a href="manage_reviews.php" class="bg-orange-600 hover:bg-orange-700 text-center py-4 rounded-lg transition-colors">
                <i class="fas fa-star text-2xl mb-2 block"></i>
                <span class="text-sm">Reviews</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Recent Users -->
        <div class="bg-dark-100 rounded-lg shadow-lg">
            <div class="p-6 border-b border-dark-300">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold">Recent Users</h3>
                    <a href="manage_users.php" class="text-blue-400 hover:text-blue-300 text-sm">
                        View All <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
            <div class="p-6">
                <?php if ($recent_users_result && $recent_users_result->num_rows > 0): ?>
                    <div class="space-y-4">
                        <?php while ($user = $recent_users_result->fetch_assoc()): ?>
                            <div class="flex items-center justify-between py-2">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center">
                                        <i class="fas fa-user text-white"></i>
                                    </div>
                                    <div>
                                        <p class="font-semibold"><?php echo htmlspecialchars($user['full_name']); ?></p>
                                        <p class="text-sm text-gray-400"><?php echo htmlspecialchars($user['branch']); ?></p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm text-gray-400"><?php echo format_time_ago($user['created_at']); ?></p>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-400 text-center py-4">No users found</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Notes -->
        <div class="bg-dark-100 rounded-lg shadow-lg">
            <div class="p-6 border-b border-dark-300">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold">Recent Notes</h3>
                    <a href="manage_notes.php" class="text-blue-400 hover:text-blue-300 text-sm">
                        View All <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
            <div class="p-6">
                <?php if ($recent_notes_result && $recent_notes_result->num_rows > 0): ?>
                    <div class="space-y-4">
                        <?php while ($note = $recent_notes_result->fetch_assoc()): ?>
                            <div class="flex items-start justify-between py-2">
                                <div class="flex-1">
                                    <p class="font-semibold line-clamp-1"><?php echo htmlspecialchars($note['title']); ?></p>
                                    <div class="flex items-center space-x-4 text-sm text-gray-400 mt-1">
                                        <span>By <?php echo htmlspecialchars($note['uploader_name']); ?></span>
                                        <span class="<?php 
                                            echo $note['status'] === 'approved' ? 'text-green-400' : 
                                                ($note['status'] === 'rejected' ? 'text-red-400' : 'text-yellow-400'); 
                                        ?>">
                                            <?php echo ucfirst($note['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="text-right ml-4">
                                    <p class="text-sm text-gray-400"><?php echo format_time_ago($note['upload_date']); ?></p>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-400 text-center py-4">No notes found</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- System Status -->
    <div class="bg-dark-100 rounded-lg p-6 mt-8">
        <h3 class="text-lg font-semibold mb-4">System Status</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <div class="flex items-center justify-between p-3 bg-dark-200 rounded">
                <span>Database Connection</span>
                <span class="text-green-400"><i class="fas fa-check-circle mr-1"></i>Online</span>
            </div>
            <div class="flex items-center justify-between p-3 bg-dark-200 rounded">
                <span>File Upload System</span>
                <span class="text-green-400"><i class="fas fa-check-circle mr-1"></i>Working</span>
            </div>
            <div class="flex items-center justify-between p-3 bg-dark-200 rounded">
                <span>User Sessions</span>
                <span class="text-green-400"><i class="fas fa-check-circle mr-1"></i>Active</span>
            </div>
        </div>
    </div>
</div>

<style>
    .line-clamp-1 {
        display: -webkit-box;
        -webkit-line-clamp: 1;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
</style>

<?php include '../common/bottom.php'; ?>
