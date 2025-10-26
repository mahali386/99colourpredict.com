<?php
require_once 'common/config.php';
$page_title = "Home - EngiNotesHub";

// Get filter parameters
$branch_filter = isset($_GET['branch']) ? sanitize_input($_GET['branch']) : '';
$semester_filter = isset($_GET['semester']) ? sanitize_input($_GET['semester']) : '';
$subject_filter = isset($_GET['subject']) ? sanitize_input($_GET['subject']) : '';
$sort_by = isset($_GET['sort']) ? sanitize_input($_GET['sort']) : 'recent';

// Build query conditions
$conditions = ["n.status = 'approved'"];
$params = [];
$types = "";

if (!empty($branch_filter)) {
    $conditions[] = "n.branch = ?";
    $params[] = $branch_filter;
    $types .= "s";
}

if (!empty($semester_filter)) {
    $conditions[] = "n.semester = ?";
    $params[] = $semester_filter;
    $types .= "s";
}

if (!empty($subject_filter)) {
    $conditions[] = "n.subject = ?";
    $params[] = $subject_filter;
    $types .= "s";
}

// Build ORDER BY clause
$order_by = "n.upload_date DESC";
switch ($sort_by) {
    case 'downloads':
        $order_by = "n.downloads_count DESC";
        break;
    case 'rating':
        $order_by = "avg_rating DESC";
        break;
    case 'title':
        $order_by = "n.title ASC";
        break;
}

// Get notes with user info and average rating
$notes_query = "
    SELECT n.*, u.full_name as uploader_name,
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(r.rating) as review_count
    FROM notes n 
    JOIN users u ON n.user_id = u.id 
    LEFT JOIN reviews r ON n.id = r.note_id
    WHERE " . implode(" AND ", $conditions) . "
    GROUP BY n.id, u.full_name
    ORDER BY " . $order_by . "
    LIMIT 20
";

if (!empty($params)) {
    $stmt = $conn->prepare($notes_query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $notes_result = $stmt->get_result();
} else {
    $notes_result = $conn->query($notes_query);
}

// Get filter options
$branches_result = $conn->query("SELECT DISTINCT name FROM categories WHERE type = 'branch' ORDER BY name");
$semesters_result = $conn->query("SELECT DISTINCT name FROM categories WHERE type = 'semester' ORDER BY name");
$subjects_result = $conn->query("SELECT DISTINCT name FROM categories WHERE type = 'subject' ORDER BY name");

// Get statistics for logged-in users
$stats = [];
if (is_logged_in()) {
    $stats_query = "SELECT 
                        (SELECT COUNT(*) FROM notes WHERE status = 'approved') as total_notes,
                        (SELECT COUNT(*) FROM users WHERE status = 'active') as total_users,
                        (SELECT SUM(downloads_count) FROM notes) as total_downloads";
    $stats_result = $conn->query($stats_query);
    $stats = $stats_result->fetch_assoc();
}

include 'common/header.php';
?>

<div class="container mx-auto px-4 py-6">
    <!-- Welcome Section -->
    <div class="mb-8">
        <?php if (is_logged_in()): ?>
            <?php $user = get_user_by_id($conn, $_SESSION['user_id']); ?>
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-lg p-6 text-white">
                <h1 class="text-2xl font-bold mb-2">Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>!</h1>
                <p class="text-blue-100">Discover and share engineering notes with your community</p>
                
                <?php if (!empty($stats)): ?>
                <div class="grid grid-cols-3 gap-4 mt-4">
                    <div class="text-center">
                        <div class="text-2xl font-bold"><?php echo number_format($stats['total_notes']); ?></div>
                        <div class="text-sm text-blue-200">Notes Available</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold"><?php echo number_format($stats['total_users']); ?></div>
                        <div class="text-sm text-blue-200">Active Users</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold"><?php echo number_format($stats['total_downloads']); ?></div>
                        <div class="text-sm text-blue-200">Total Downloads</div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-lg p-6 text-white text-center">
                <h1 class="text-3xl font-bold mb-2">Welcome to EngiNotesHub</h1>
                <p class="text-blue-100 mb-4">Your ultimate destination for engineering notes and study materials</p>
                <a href="login.php" class="bg-white text-blue-600 px-6 py-3 rounded-lg font-semibold hover:bg-gray-100 transition-colors">
                    <i class="fas fa-sign-in-alt mr-2"></i>Get Started
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Filters Section -->
    <div class="bg-dark-100 rounded-lg p-4 mb-6">
        <form method="GET" class="space-y-4 md:space-y-0 md:flex md:items-end md:space-x-4">
            <div class="flex-1">
                <label class="block text-sm font-medium mb-2">Branch</label>
                <select name="branch" class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Branches</option>
                    <?php while ($branch = $branches_result->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($branch['name']); ?>" 
                                <?php echo $branch_filter === $branch['name'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($branch['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="flex-1">
                <label class="block text-sm font-medium mb-2">Semester</label>
                <select name="semester" class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Semesters</option>
                    <?php while ($semester = $semesters_result->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($semester['name']); ?>" 
                                <?php echo $semester_filter === $semester['name'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($semester['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="flex-1">
                <label class="block text-sm font-medium mb-2">Subject</label>
                <select name="subject" class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Subjects</option>
                    <?php while ($subject = $subjects_result->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($subject['name']); ?>" 
                                <?php echo $subject_filter === $subject['name'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($subject['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="flex-1">
                <label class="block text-sm font-medium mb-2">Sort By</label>
                <select name="sort" class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="recent" <?php echo $sort_by === 'recent' ? 'selected' : ''; ?>>Most Recent</option>
                    <option value="downloads" <?php echo $sort_by === 'downloads' ? 'selected' : ''; ?>>Most Downloaded</option>
                    <option value="rating" <?php echo $sort_by === 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
                    <option value="title" <?php echo $sort_by === 'title' ? 'selected' : ''; ?>>Title A-Z</option>
                </select>
            </div>

            <div>
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 px-6 py-2 rounded-lg transition-colors">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </div>
        </form>
        
        <?php if (!empty($branch_filter) || !empty($semester_filter) || !empty($subject_filter)): ?>
            <div class="mt-4">
                <a href="index.php" class="text-blue-400 hover:text-blue-300 text-sm">
                    <i class="fas fa-times mr-1"></i>Clear all filters
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Notes Grid -->
    <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
        <?php if ($notes_result && $notes_result->num_rows > 0): ?>
            <?php while ($note = $notes_result->fetch_assoc()): ?>
                <div class="bg-dark-100 rounded-lg shadow-lg overflow-hidden hover:shadow-xl transition-shadow">
                    <!-- Note Header -->
                    <div class="p-4">
                        <div class="flex items-start justify-between mb-3">
                            <h3 class="text-lg font-semibold line-clamp-2 flex-1">
                                <a href="note_details.php?id=<?php echo $note['id']; ?>" class="hover:text-blue-400 transition-colors">
                                    <?php echo htmlspecialchars($note['title']); ?>
                                </a>
                            </h3>
                            
                            <!-- File type icon -->
                            <div class="ml-2">
                                <?php
                                $icon = 'fas fa-file';
                                if (strpos($note['file_type'], 'pdf') !== false) $icon = 'fas fa-file-pdf text-red-400';
                                elseif (strpos($note['file_type'], 'word') !== false) $icon = 'fas fa-file-word text-blue-400';
                                elseif (strpos($note['file_type'], 'powerpoint') !== false || strpos($note['file_type'], 'presentation') !== false) $icon = 'fas fa-file-powerpoint text-orange-400';
                                ?>
                                <i class="<?php echo $icon; ?> text-xl"></i>
                            </div>
                        </div>

                        <!-- Note info -->
                        <div class="space-y-2 text-sm text-gray-400">
                            <div class="flex items-center">
                                <i class="fas fa-graduation-cap w-4"></i>
                                <span class="ml-2"><?php echo htmlspecialchars($note['branch']); ?></span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-calendar w-4"></i>
                                <span class="ml-2"><?php echo htmlspecialchars($note['semester']); ?></span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-book w-4"></i>
                                <span class="ml-2"><?php echo htmlspecialchars($note['subject']); ?></span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-user w-4"></i>
                                <span class="ml-2"><?php echo htmlspecialchars($note['uploader_name']); ?></span>
                            </div>
                        </div>

                        <!-- Description -->
                        <?php if (!empty($note['description'])): ?>
                            <p class="text-gray-300 text-sm mt-3 line-clamp-2">
                                <?php echo htmlspecialchars(substr($note['description'], 0, 100)) . (strlen($note['description']) > 100 ? '...' : ''); ?>
                            </p>
                        <?php endif; ?>

                        <!-- Stats -->
                        <div class="flex items-center justify-between mt-4 pt-3 border-t border-dark-300">
                            <div class="flex items-center space-x-4 text-sm text-gray-400">
                                <!-- Rating -->
                                <div class="flex items-center">
                                    <div class="flex">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star text-xs <?php echo $i <= round($note['avg_rating']) ? 'text-yellow-400' : 'text-gray-600'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <span class="ml-1"><?php echo number_format($note['avg_rating'], 1); ?></span>
                                    <span class="ml-1">(<?php echo $note['review_count']; ?>)</span>
                                </div>
                                
                                <!-- Downloads -->
                                <div class="flex items-center">
                                    <i class="fas fa-download text-xs"></i>
                                    <span class="ml-1"><?php echo number_format($note['downloads_count']); ?></span>
                                </div>
                            </div>
                            
                            <!-- Upload time -->
                            <span class="text-xs text-gray-500">
                                <?php echo format_time_ago($note['upload_date']); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Action buttons -->
                    <div class="px-4 pb-4">
                        <div class="flex space-x-2">
                            <a href="note_details.php?id=<?php echo $note['id']; ?>" 
                               class="flex-1 bg-blue-600 hover:bg-blue-700 text-center py-2 rounded-lg text-sm transition-colors">
                                <i class="fas fa-eye mr-1"></i>View Details
                            </a>
                            
                            <?php if (is_logged_in()): ?>
                                <?php
                                // Check if already bookmarked
                                $bookmark_check = $conn->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND note_id = ?");
                                $bookmark_check->bind_param("ii", $_SESSION['user_id'], $note['id']);
                                $bookmark_check->execute();
                                $is_bookmarked = $bookmark_check->get_result()->num_rows > 0;
                                ?>
                                <form method="POST" action="note_details.php?id=<?php echo $note['id']; ?>" class="flex-1">
                                    <input type="hidden" name="action" value="<?php echo $is_bookmarked ? 'remove_bookmark' : 'add_bookmark'; ?>">
                                    <button type="submit" class="w-full <?php echo $is_bookmarked ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700'; ?> py-2 rounded-lg text-sm transition-colors">
                                        <i class="fas <?php echo $is_bookmarked ? 'fa-bookmark' : 'fa-bookmark-o'; ?> mr-1"></i>
                                        <?php echo $is_bookmarked ? 'Bookmarked' : 'Bookmark'; ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <!-- No notes found -->
            <div class="col-span-full text-center py-12">
                <i class="fas fa-file-alt text-6xl text-gray-600 mb-4"></i>
                <h3 class="text-xl font-semibold mb-2">No notes found</h3>
                <p class="text-gray-400 mb-4">
                    <?php if (!empty($branch_filter) || !empty($semester_filter) || !empty($subject_filter)): ?>
                        No notes match your current filters. Try adjusting your search criteria.
                    <?php else: ?>
                        Be the first to share your notes with the community!
                    <?php endif; ?>
                </p>
                
                <?php if (is_logged_in()): ?>
                    <a href="upload.php" class="bg-blue-600 hover:bg-blue-700 px-6 py-3 rounded-lg transition-colors inline-block">
                        <i class="fas fa-cloud-upload-alt mr-2"></i>Upload Notes
                    </a>
                <?php else: ?>
                    <a href="login.php" class="bg-blue-600 hover:bg-blue-700 px-6 py-3 rounded-lg transition-colors inline-block">
                        <i class="fas fa-sign-in-alt mr-2"></i>Login to Upload
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
</style>

<?php include 'common/bottom.php'; ?>
