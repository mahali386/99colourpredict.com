<?php
require_once 'common/config.php';
$page_title = "My Profile - EngiNotesHub";

// Redirect if not logged in
if (!is_logged_in()) {
    redirect('login.php');
}

$user = get_user_by_id($conn, $_SESSION['user_id']);
if (!$user) {
    redirect('logout.php');
}

$error_message = '';
$success_message = '';
$active_tab = isset($_GET['tab']) ? sanitize_input($_GET['tab']) : 'uploads';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'update_profile':
            $full_name = sanitize_input($_POST['full_name']);
            $branch = sanitize_input($_POST['branch']);
            
            if (empty($full_name) || empty($branch)) {
                $error_message = "Please fill in all fields.";
            } else {
                $stmt = $conn->prepare("UPDATE users SET full_name = ?, branch = ? WHERE id = ?");
                $stmt->bind_param("ssi", $full_name, $branch, $_SESSION['user_id']);
                if ($stmt->execute()) {
                    $success_message = "Profile updated successfully!";
                    $_SESSION['user_name'] = $full_name;
                    $user['full_name'] = $full_name;
                    $user['branch'] = $branch;
                } else {
                    $error_message = "Error updating profile.";
                }
            }
            break;
            
        case 'delete_note':
            $note_id = (int)($_POST['note_id'] ?? 0);
            
            // Verify note belongs to user
            $stmt = $conn->prepare("SELECT file_path FROM notes WHERE id = ? AND user_id = ?");
            $stmt->bind_param("ii", $note_id, $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $note_data = $result->fetch_assoc();
                
                // Delete file
                if (file_exists($note_data['file_path'])) {
                    unlink($note_data['file_path']);
                }
                
                // Delete from database
                $stmt = $conn->prepare("DELETE FROM notes WHERE id = ? AND user_id = ?");
                $stmt->bind_param("ii", $note_id, $_SESSION['user_id']);
                if ($stmt->execute()) {
                    $success_message = "Note deleted successfully!";
                } else {
                    $error_message = "Error deleting note.";
                }
            } else {
                $error_message = "Note not found or access denied.";
            }
            break;
            
        case 'remove_bookmark':
            $note_id = (int)($_POST['note_id'] ?? 0);
            
            $stmt = $conn->prepare("DELETE FROM bookmarks WHERE user_id = ? AND note_id = ?");
            $stmt->bind_param("ii", $_SESSION['user_id'], $note_id);
            if ($stmt->execute()) {
                $success_message = "Bookmark removed!";
            } else {
                $error_message = "Error removing bookmark.";
            }
            $active_tab = 'bookmarks';
            break;
    }
}

// Get user's uploaded notes
$uploads_query = "
    SELECT n.*, AVG(r.rating) as avg_rating, COUNT(r.rating) as review_count
    FROM notes n 
    LEFT JOIN reviews r ON n.id = r.note_id
    WHERE n.user_id = ?
    GROUP BY n.id
    ORDER BY n.upload_date DESC
";
$stmt = $conn->prepare($uploads_query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$uploads_result = $stmt->get_result();

// Get user's bookmarked notes
$bookmarks_query = "
    SELECT n.*, u.full_name as uploader_name, b.created_at as bookmark_date,
           AVG(r.rating) as avg_rating, COUNT(r.rating) as review_count
    FROM bookmarks b
    JOIN notes n ON b.note_id = n.id
    JOIN users u ON n.user_id = u.id
    LEFT JOIN reviews r ON n.id = r.note_id
    WHERE b.user_id = ? AND n.status = 'approved'
    GROUP BY n.id, u.full_name, b.created_at
    ORDER BY b.created_at DESC
";
$stmt = $conn->prepare($bookmarks_query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$bookmarks_result = $stmt->get_result();

// Get user statistics
$stats_query = "
    SELECT 
        (SELECT COUNT(*) FROM notes WHERE user_id = ?) as total_uploads,
        (SELECT COUNT(*) FROM bookmarks WHERE user_id = ?) as total_bookmarks,
        (SELECT SUM(downloads_count) FROM notes WHERE user_id = ?) as total_downloads,
        (SELECT AVG(rating) FROM reviews r JOIN notes n ON r.note_id = n.id WHERE n.user_id = ?) as avg_rating
";
$stmt = $conn->prepare($stats_query);
$stmt->bind_param("iiii", $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();

// Get branches for profile update
$branches_result = $conn->query("SELECT name FROM categories WHERE type = 'branch' ORDER BY name");

include 'common/header.php';
?>

<div class="container mx-auto px-4 py-6 max-w-6xl">
    <!-- Profile Header -->
    <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-lg p-6 text-white mb-6">
        <div class="flex flex-col md:flex-row items-center space-y-4 md:space-y-0 md:space-x-6">
            <!-- Avatar -->
            <div class="w-24 h-24 bg-white/20 rounded-full flex items-center justify-center">
                <i class="fas fa-user text-4xl"></i>
            </div>
            
            <!-- User Info -->
            <div class="flex-1 text-center md:text-left">
                <h1 class="text-2xl font-bold mb-2"><?php echo htmlspecialchars($user['full_name']); ?></h1>
                <p class="text-blue-100 mb-1"><?php echo htmlspecialchars($user['email']); ?></p>
                <p class="text-blue-200 text-sm"><?php echo htmlspecialchars($user['branch']); ?></p>
                <p class="text-blue-200 text-sm">Member since <?php echo date('M Y', strtotime($user['created_at'])); ?></p>
            </div>
            
            <!-- Quick Stats -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
                <div>
                    <div class="text-2xl font-bold"><?php echo $stats['total_uploads'] ?? 0; ?></div>
                    <div class="text-sm text-blue-200">Notes Uploaded</div>
                </div>
                <div>
                    <div class="text-2xl font-bold"><?php echo $stats['total_bookmarks'] ?? 0; ?></div>
                    <div class="text-sm text-blue-200">Bookmarked</div>
                </div>
                <div>
                    <div class="text-2xl font-bold"><?php echo number_format($stats['total_downloads'] ?? 0); ?></div>
                    <div class="text-sm text-blue-200">Downloads</div>
                </div>
                <div>
                    <div class="text-2xl font-bold"><?php echo $stats['avg_rating'] ? number_format($stats['avg_rating'], 1) : '0.0'; ?></div>
                    <div class="text-sm text-blue-200">Avg Rating</div>
                </div>
            </div>
        </div>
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

    <!-- Tabs -->
    <div class="bg-dark-100 rounded-lg shadow-lg">
        <!-- Tab Navigation -->
        <div class="flex border-b border-dark-300">
            <button onclick="showTab('uploads')" 
                    class="flex-1 py-4 px-6 text-center font-semibold border-b-2 transition-colors <?php echo $active_tab === 'uploads' ? 'border-blue-500 text-blue-400' : 'border-transparent text-gray-400 hover:text-white'; ?>">
                <i class="fas fa-cloud-upload-alt mr-2"></i>My Uploads (<?php echo $stats['total_uploads'] ?? 0; ?>)
            </button>
            <button onclick="showTab('bookmarks')" 
                    class="flex-1 py-4 px-6 text-center font-semibold border-b-2 transition-colors <?php echo $active_tab === 'bookmarks' ? 'border-blue-500 text-blue-400' : 'border-transparent text-gray-400 hover:text-white'; ?>">
                <i class="fas fa-bookmark mr-2"></i>Bookmarks (<?php echo $stats['total_bookmarks'] ?? 0; ?>)
            </button>
            <button onclick="showTab('settings')" 
                    class="flex-1 py-4 px-6 text-center font-semibold border-b-2 transition-colors <?php echo $active_tab === 'settings' ? 'border-blue-500 text-blue-400' : 'border-transparent text-gray-400 hover:text-white'; ?>">
                <i class="fas fa-cog mr-2"></i>Settings
            </button>
        </div>

        <!-- Tab Content -->
        <div class="p-6">
            <!-- My Uploads Tab -->
            <div id="uploads-tab" class="<?php echo $active_tab !== 'uploads' ? 'hidden' : ''; ?>">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-bold">My Uploaded Notes</h2>
                    <a href="upload.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors">
                        <i class="fas fa-plus mr-2"></i>Upload New Note
                    </a>
                </div>
                
                <?php if ($uploads_result && $uploads_result->num_rows > 0): ?>
                    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                        <?php while ($note = $uploads_result->fetch_assoc()): ?>
                            <div class="bg-dark-200 rounded-lg p-4 hover:bg-dark-300 transition-colors">
                                <div class="flex items-start justify-between mb-3">
                                    <h3 class="font-semibold line-clamp-2 flex-1">
                                        <a href="note_details.php?id=<?php echo $note['id']; ?>" class="hover:text-blue-400 transition-colors">
                                            <?php echo htmlspecialchars($note['title']); ?>
                                        </a>
                                    </h3>
                                    
                                    <!-- Status badge -->
                                    <span class="ml-2 px-2 py-1 text-xs rounded-full <?php 
                                        echo $note['status'] === 'approved' ? 'bg-green-600/20 text-green-400' : 
                                            ($note['status'] === 'rejected' ? 'bg-red-600/20 text-red-400' : 'bg-yellow-600/20 text-yellow-400'); 
                                    ?>">
                                        <?php echo ucfirst($note['status']); ?>
                                    </span>
                                </div>
                                
                                <!-- Note info -->
                                <div class="space-y-1 text-sm text-gray-400 mb-3">
                                    <div><?php echo htmlspecialchars($note['subject']); ?> • <?php echo htmlspecialchars($note['semester']); ?></div>
                                    <div class="flex items-center justify-between">
                                        <span><?php echo format_time_ago($note['upload_date']); ?></span>
                                        <span><?php echo number_format($note['downloads_count']); ?> downloads</span>
                                    </div>
                                </div>
                                
                                <!-- Rating -->
                                <div class="flex items-center justify-between mb-4">
                                    <div class="flex items-center text-sm">
                                        <div class="flex mr-1">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star text-xs <?php echo $i <= round($note['avg_rating']) ? 'text-yellow-400' : 'text-gray-600'; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <span><?php echo $note['avg_rating'] ? number_format($note['avg_rating'], 1) : '0.0'; ?> (<?php echo $note['review_count']; ?>)</span>
                                    </div>
                                </div>
                                
                                <!-- Actions -->
                                <div class="flex space-x-2">
                                    <a href="note_details.php?id=<?php echo $note['id']; ?>" 
                                       class="flex-1 bg-blue-600 hover:bg-blue-700 text-center py-2 rounded-lg text-sm transition-colors">
                                        <i class="fas fa-eye mr-1"></i>View
                                    </a>
                                    <form method="POST" class="flex-1" onsubmit="return confirm('Are you sure you want to delete this note? This action cannot be undone.')">
                                        <input type="hidden" name="action" value="delete_note">
                                        <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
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
                        <i class="fas fa-cloud-upload-alt text-6xl text-gray-600 mb-4"></i>
                        <h3 class="text-xl font-semibold mb-2">No notes uploaded yet</h3>
                        <p class="text-gray-400 mb-4">Start sharing your knowledge with the community!</p>
                        <a href="upload.php" class="bg-blue-600 hover:bg-blue-700 px-6 py-3 rounded-lg transition-colors inline-block">
                            <i class="fas fa-plus mr-2"></i>Upload Your First Note
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Bookmarks Tab -->
            <div id="bookmarks-tab" class="<?php echo $active_tab !== 'bookmarks' ? 'hidden' : ''; ?>">
                <div class="mb-6">
                    <h2 class="text-xl font-bold">My Bookmarked Notes</h2>
                    <p class="text-gray-400">Quick access to your saved notes</p>
                </div>
                
                <?php if ($bookmarks_result && $bookmarks_result->num_rows > 0): ?>
                    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                        <?php while ($note = $bookmarks_result->fetch_assoc()): ?>
                            <div class="bg-dark-200 rounded-lg p-4 hover:bg-dark-300 transition-colors">
                                <h3 class="font-semibold line-clamp-2 mb-3">
                                    <a href="note_details.php?id=<?php echo $note['id']; ?>" class="hover:text-blue-400 transition-colors">
                                        <?php echo htmlspecialchars($note['title']); ?>
                                    </a>
                                </h3>
                                
                                <!-- Note info -->
                                <div class="space-y-1 text-sm text-gray-400 mb-3">
                                    <div><?php echo htmlspecialchars($note['subject']); ?> • <?php echo htmlspecialchars($note['semester']); ?></div>
                                    <div>By <?php echo htmlspecialchars($note['uploader_name']); ?></div>
                                    <div>Bookmarked <?php echo format_time_ago($note['bookmark_date']); ?></div>
                                </div>
                                
                                <!-- Rating -->
                                <div class="flex items-center justify-between mb-4">
                                    <div class="flex items-center text-sm">
                                        <div class="flex mr-1">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star text-xs <?php echo $i <= round($note['avg_rating']) ? 'text-yellow-400' : 'text-gray-600'; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <span><?php echo $note['avg_rating'] ? number_format($note['avg_rating'], 1) : '0.0'; ?> (<?php echo $note['review_count']; ?>)</span>
                                    </div>
                                    <span class="text-sm text-gray-400"><?php echo number_format($note['downloads_count']); ?> downloads</span>
                                </div>
                                
                                <!-- Actions -->
                                <div class="flex space-x-2">
                                    <a href="note_details.php?id=<?php echo $note['id']; ?>" 
                                       class="flex-1 bg-blue-600 hover:bg-blue-700 text-center py-2 rounded-lg text-sm transition-colors">
                                        <i class="fas fa-eye mr-1"></i>View
                                    </a>
                                    <form method="POST" class="flex-1" onsubmit="return confirm('Remove this bookmark?')">
                                        <input type="hidden" name="action" value="remove_bookmark">
                                        <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
                                        <button type="submit" class="w-full bg-red-600 hover:bg-red-700 py-2 rounded-lg text-sm transition-colors">
                                            <i class="fas fa-bookmark mr-1"></i>Remove
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-12">
                        <i class="fas fa-bookmark text-6xl text-gray-600 mb-4"></i>
                        <h3 class="text-xl font-semibold mb-2">No bookmarks yet</h3>
                        <p class="text-gray-400 mb-4">Start bookmarking notes to access them quickly!</p>
                        <a href="index.php" class="bg-blue-600 hover:bg-blue-700 px-6 py-3 rounded-lg transition-colors inline-block">
                            <i class="fas fa-search mr-2"></i>Browse Notes
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Settings Tab -->
            <div id="settings-tab" class="<?php echo $active_tab !== 'settings' ? 'hidden' : ''; ?>">
                <div class="max-w-2xl">
                    <h2 class="text-xl font-bold mb-6">Account Settings</h2>
                    
                    <!-- Profile Update Form -->
                    <div class="bg-dark-200 rounded-lg p-6 mb-6">
                        <h3 class="font-semibold mb-4">Personal Information</h3>
                        
                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div>
                                <label class="block text-sm font-medium mb-2">Full Name</label>
                                <input type="text" name="full_name" required 
                                       value="<?php echo htmlspecialchars($user['full_name']); ?>"
                                       class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium mb-2">Email Address</label>
                                <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" 
                                       class="w-full bg-dark-400 border border-dark-400 rounded-lg px-4 py-3 text-gray-400" readonly>
                                <p class="text-xs text-gray-500 mt-1">Email cannot be changed</p>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium mb-2">Branch</label>
                                <select name="branch" required 
                                        class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <?php while ($branch = $branches_result->fetch_assoc()): ?>
                                        <option value="<?php echo htmlspecialchars($branch['name']); ?>"
                                                <?php echo $user['branch'] === $branch['name'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($branch['name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-6 rounded-lg transition-colors">
                                <i class="fas fa-save mr-2"></i>Update Profile
                            </button>
                        </form>
                    </div>
                    
                    <!-- Account Actions -->
                    <div class="bg-dark-200 rounded-lg p-6">
                        <h3 class="font-semibold mb-4">Account Actions</h3>
                        
                        <div class="space-y-3">
                            <a href="logout.php" class="flex items-center text-red-400 hover:text-red-300 transition-colors">
                                <i class="fas fa-sign-out-alt mr-2"></i>
                                Logout
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function showTab(tabName) {
        // Hide all tabs
        document.querySelectorAll('[id$="-tab"]').forEach(tab => {
            tab.classList.add('hidden');
        });
        
        // Show selected tab
        document.getElementById(tabName + '-tab').classList.remove('hidden');
        
        // Update tab buttons
        document.querySelectorAll('button[onclick^="showTab"]').forEach(btn => {
            btn.classList.remove('border-blue-500', 'text-blue-400');
            btn.classList.add('border-transparent', 'text-gray-400');
        });
        
        // Highlight active tab button
        event.target.classList.add('border-blue-500', 'text-blue-400');
        event.target.classList.remove('border-transparent', 'text-gray-400');
        
        // Update URL
        const url = new URL(window.location);
        url.searchParams.set('tab', tabName);
        window.history.replaceState(null, '', url);
    }
    
    // Initialize correct tab on page load
    document.addEventListener('DOMContentLoaded', function() {
        const activeTab = '<?php echo $active_tab; ?>';
        showTab(activeTab);
    });
</script>

<style>
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
</style>

<?php include 'common/bottom.php'; ?>
