<?php
require_once '../common/config.php';
$page_title = "Manage Users - Admin Panel";

// Check admin authentication
if (!is_admin_logged_in()) {
    redirect('login.php');
}

$error_message = '';
$success_message = '';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = (int)($_POST['user_id'] ?? 0);
    
    switch ($action) {
        case 'suspend':
            $stmt = $conn->prepare("UPDATE users SET status = 'suspended' WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                $success_message = "User suspended successfully.";
            } else {
                $error_message = "Error suspending user.";
            }
            break;
            
        case 'activate':
            $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                $success_message = "User activated successfully.";
            } else {
                $error_message = "Error activating user.";
            }
            break;
            
        case 'delete':
            // First delete user's notes and related data
            $stmt = $conn->prepare("SELECT file_path FROM notes WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $notes = $stmt->get_result();
            
            // Delete note files
            while ($note = $notes->fetch_assoc()) {
                if (file_exists($note['file_path'])) {
                    unlink($note['file_path']);
                }
            }
            
            // Delete user (CASCADE will handle related records)
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                $success_message = "User and all associated data deleted successfully.";
            } else {
                $error_message = "Error deleting user.";
            }
            break;
    }
}

// Get search/filter parameters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
$branch_filter = isset($_GET['branch']) ? sanitize_input($_GET['branch']) : '';
$sort_by = isset($_GET['sort']) ? sanitize_input($_GET['sort']) : 'created_at';
$order = isset($_GET['order']) && $_GET['order'] === 'asc' ? 'ASC' : 'DESC';

// Build query
$conditions = [];
$params = [];
$types = "";

if (!empty($search)) {
    $conditions[] = "(full_name LIKE ? OR email LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term]);
    $types .= "ss";
}

if (!empty($status_filter)) {
    $conditions[] = "status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($branch_filter)) {
    $conditions[] = "branch = ?";
    $params[] = $branch_filter;
    $types .= "s";
}

$where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

// Get users with statistics
$users_query = "
    SELECT u.*, 
           COUNT(DISTINCT n.id) as notes_count,
           COUNT(DISTINCT b.id) as bookmarks_count,
           COUNT(DISTINCT r.id) as reviews_count,
           SUM(n.downloads_count) as total_downloads
    FROM users u
    LEFT JOIN notes n ON u.id = n.user_id
    LEFT JOIN bookmarks b ON u.id = b.user_id
    LEFT JOIN reviews r ON u.id = r.user_id
    $where_clause
    GROUP BY u.id
    ORDER BY $sort_by $order
    LIMIT 50
";

if (!empty($params)) {
    $stmt = $conn->prepare($users_query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $users_result = $stmt->get_result();
} else {
    $users_result = $conn->query($users_query);
}

// Get filter options
$branches_result = $conn->query("SELECT DISTINCT branch FROM users ORDER BY branch");

include '../common/header.php';
?>

<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold mb-2">Manage Users</h1>
            <p class="text-gray-400">View and manage user accounts</p>
        </div>
        <a href="index.php" class="text-blue-400 hover:text-blue-300 text-sm mt-2 md:mt-0">
            <i class="fas fa-arrow-left mr-1"></i>Back to Dashboard
        </a>
    </div>

    <!-- Messages -->
    <?php if ($error_message): ?>
        <div class="bg-red-600 text-white p-4 rounded-lg mb-6">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <?php echo $error_message; ?>
        </div>
    <?php endif; ?>

    <?php if ($success_message): ?>
        <div class="bg-green-600 text-white p-4 rounded-lg mb-6">
            <i class="fas fa-check-circle mr-2"></i>
            <?php echo $success_message; ?>
        </div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="bg-dark-100 rounded-lg p-4 mb-6">
        <form method="GET" class="space-y-4 md:space-y-0 md:flex md:items-end md:space-x-4">
            <div class="flex-1">
                <label class="block text-sm font-medium mb-2">Search Users</label>
                <div class="relative">
                    <input type="text" name="search" placeholder="Search by name or email..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="w-full bg-dark-300 text-white border border-dark-400 rounded-lg pl-10 pr-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-2">Status</label>
                <select name="status" class="bg-dark-300 border border-dark-400 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="suspended" <?php echo $status_filter === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-2">Branch</label>
                <select name="branch" class="bg-dark-300 border border-dark-400 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Branches</option>
                    <?php while ($branch = $branches_result->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($branch['branch']); ?>" 
                                <?php echo $branch_filter === $branch['branch'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($branch['branch']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-2">Sort By</label>
                <select name="sort" class="bg-dark-300 border border-dark-400 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="created_at" <?php echo $sort_by === 'created_at' ? 'selected' : ''; ?>>Join Date</option>
                    <option value="full_name" <?php echo $sort_by === 'full_name' ? 'selected' : ''; ?>>Name</option>
                    <option value="notes_count" <?php echo $sort_by === 'notes_count' ? 'selected' : ''; ?>>Notes Count</option>
                    <option value="total_downloads" <?php echo $sort_by === 'total_downloads' ? 'selected' : ''; ?>>Downloads</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-2">Order</label>
                <select name="order" class="bg-dark-300 border border-dark-400 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="desc" <?php echo $order === 'DESC' ? 'selected' : ''; ?>>Descending</option>
                    <option value="asc" <?php echo $order === 'ASC' ? 'selected' : ''; ?>>Ascending</option>
                </select>
            </div>
            
            <div>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 px-6 py-2 rounded-lg transition-colors">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Users Table -->
    <div class="bg-dark-100 rounded-lg shadow-lg overflow-hidden">
        <?php if ($users_result && $users_result->num_rows > 0): ?>
            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-dark-200">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Statistics</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Joined</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dark-300">
                        <?php while ($user = $users_result->fetch_assoc()): ?>
                            <tr class="hover:bg-dark-200/50">
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center mr-3">
                                            <i class="fas fa-user text-white"></i>
                                        </div>
                                        <div>
                                            <div class="text-sm font-medium"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                            <div class="text-sm text-gray-400"><?php echo htmlspecialchars($user['email']); ?></div>
                                            <div class="text-xs text-gray-500"><?php echo htmlspecialchars($user['branch']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 text-xs rounded-full <?php 
                                        echo $user['status'] === 'active' ? 'bg-green-600/20 text-green-400' : 'bg-red-600/20 text-red-400'; 
                                    ?>">
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm space-y-1">
                                        <div><?php echo number_format($user['notes_count']); ?> notes</div>
                                        <div><?php echo number_format($user['bookmarks_count']); ?> bookmarks</div>
                                        <div><?php echo number_format($user['total_downloads'] ?? 0); ?> downloads</div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-400">
                                    <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex space-x-2">
                                        <?php if ($user['status'] === 'active'): ?>
                                            <form method="POST" class="inline" onsubmit="return confirm('Suspend this user?')">
                                                <input type="hidden" name="action" value="suspend">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="text-yellow-400 hover:text-yellow-300 text-sm">
                                                    <i class="fas fa-pause mr-1"></i>Suspend
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" class="inline" onsubmit="return confirm('Activate this user?')">
                                                <input type="hidden" name="action" value="activate">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="text-green-400 hover:text-green-300 text-sm">
                                                    <i class="fas fa-play mr-1"></i>Activate
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <form method="POST" class="inline" onsubmit="return confirm('Delete this user permanently? This will also delete all their notes and cannot be undone!')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="text-red-400 hover:text-red-300 text-sm">
                                                <i class="fas fa-trash mr-1"></i>Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Cards -->
            <div class="md:hidden p-4 space-y-4">
                <?php
                // Reset result for mobile view
                if (!empty($params)) {
                    $stmt = $conn->prepare($users_query);
                    $stmt->bind_param($types, ...$params);
                    $stmt->execute();
                    $users_result = $stmt->get_result();
                } else {
                    $users_result = $conn->query($users_query);
                }
                ?>
                <?php while ($user = $users_result->fetch_assoc()): ?>
                    <div class="bg-dark-200 rounded-lg p-4">
                        <div class="flex items-start justify-between mb-3">
                            <div class="flex items-center">
                                <div class="w-12 h-12 bg-blue-600 rounded-full flex items-center justify-center mr-3">
                                    <i class="fas fa-user text-white"></i>
                                </div>
                                <div>
                                    <div class="font-medium"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                    <div class="text-sm text-gray-400"><?php echo htmlspecialchars($user['email']); ?></div>
                                </div>
                            </div>
                            <span class="px-2 py-1 text-xs rounded-full <?php 
                                echo $user['status'] === 'active' ? 'bg-green-600/20 text-green-400' : 'bg-red-600/20 text-red-400'; 
                            ?>">
                                <?php echo ucfirst($user['status']); ?>
                            </span>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4 text-sm mb-3">
                            <div>
                                <div class="text-gray-400">Branch</div>
                                <div><?php echo htmlspecialchars($user['branch']); ?></div>
                            </div>
                            <div>
                                <div class="text-gray-400">Joined</div>
                                <div><?php echo date('M j, Y', strtotime($user['created_at'])); ?></div>
                            </div>
                            <div>
                                <div class="text-gray-400">Notes</div>
                                <div><?php echo number_format($user['notes_count']); ?></div>
                            </div>
                            <div>
                                <div class="text-gray-400">Downloads</div>
                                <div><?php echo number_format($user['total_downloads'] ?? 0); ?></div>
                            </div>
                        </div>
                        
                        <div class="flex space-x-2">
                            <?php if ($user['status'] === 'active'): ?>
                                <form method="POST" class="flex-1" onsubmit="return confirm('Suspend this user?')">
                                    <input type="hidden" name="action" value="suspend">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" class="w-full bg-yellow-600 hover:bg-yellow-700 py-2 rounded-lg text-sm transition-colors">
                                        <i class="fas fa-pause mr-1"></i>Suspend
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="POST" class="flex-1" onsubmit="return confirm('Activate this user?')">
                                    <input type="hidden" name="action" value="activate">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" class="w-full bg-green-600 hover:bg-green-700 py-2 rounded-lg text-sm transition-colors">
                                        <i class="fas fa-play mr-1"></i>Activate
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <form method="POST" class="flex-1" onsubmit="return confirm('Delete this user permanently?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" class="w-full bg-red-600 hover:bg-red-700 py-2 rounded-lg text-sm transition-colors">
                                    <i class="fas fa-trash mr-1"></i>Delete
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-12">
                <i class="fas fa-users text-6xl text-gray-600 mb-4"></i>
                <h3 class="text-xl font-semibold mb-2">No users found</h3>
                <p class="text-gray-400">No users match your current search criteria.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../common/bottom.php'; ?>
