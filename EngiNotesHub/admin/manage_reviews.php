<?php
require_once '../common/config.php';
$page_title = "Manage Reviews - Admin Panel";

// Check admin authentication
if (!is_admin_logged_in()) {
    redirect('login.php');
}

$error_message = '';
$success_message = '';

// Handle review actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $review_id = (int)($_POST['review_id'] ?? 0);
    
    switch ($action) {
        case 'delete':
            $stmt = $conn->prepare("DELETE FROM reviews WHERE id = ?");
            $stmt->bind_param("i", $review_id);
            if ($stmt->execute()) {
                $success_message = "Review deleted successfully.";
            } else {
                $error_message = "Error deleting review.";
            }
            break;
    }
}

// Get search/filter parameters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$rating_filter = isset($_GET['rating']) ? (int)$_GET['rating'] : 0;
$sort_by = isset($_GET['sort']) ? sanitize_input($_GET['sort']) : 'created_at';
$order = isset($_GET['order']) && $_GET['order'] === 'asc' ? 'ASC' : 'DESC';

// Build query
$conditions = [];
$params = [];
$types = "";

if (!empty($search)) {
    $conditions[] = "(r.review_text LIKE ? OR n.title LIKE ? OR u.full_name LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $types .= "sss";
}

if ($rating_filter > 0) {
    $conditions[] = "r.rating = ?";
    $params[] = $rating_filter;
    $types .= "i";
}

$where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

// Get reviews with note and user info
$reviews_query = "
    SELECT r.*, n.title as note_title, u.full_name as reviewer_name
    FROM reviews r
    JOIN notes n ON r.note_id = n.id
    JOIN users u ON r.user_id = u.id
    $where_clause
    ORDER BY r.$sort_by $order
    LIMIT 100
";

if (!empty($params)) {
    $stmt = $conn->prepare($reviews_query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $reviews_result = $stmt->get_result();
} else {
    $reviews_result = $conn->query($reviews_query);
}

// Get review statistics
$stats_query = "
    SELECT 
        COUNT(*) as total_reviews,
        AVG(rating) as avg_rating,
        COUNT(CASE WHEN rating = 5 THEN 1 END) as five_stars,
        COUNT(CASE WHEN rating = 4 THEN 1 END) as four_stars,
        COUNT(CASE WHEN rating = 3 THEN 1 END) as three_stars,
        COUNT(CASE WHEN rating = 2 THEN 1 END) as two_stars,
        COUNT(CASE WHEN rating = 1 THEN 1 END) as one_star
    FROM reviews";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

include '../common/header.php';
?>

<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold mb-2">Manage Reviews</h1>
            <p class="text-gray-400">Monitor and manage user reviews and ratings</p>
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

    <!-- Statistics Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-8">
        <div class="bg-dark-100 rounded-lg p-4 text-center">
            <div class="text-2xl font-bold text-blue-400"><?php echo number_format($stats['total_reviews']); ?></div>
            <div class="text-sm text-gray-400">Total Reviews</div>
        </div>
        
        <div class="bg-dark-100 rounded-lg p-4 text-center">
            <div class="text-2xl font-bold text-yellow-400"><?php echo number_format($stats['avg_rating'], 1); ?></div>
            <div class="text-sm text-gray-400">Avg Rating</div>
        </div>
        
        <div class="bg-dark-100 rounded-lg p-4 text-center">
            <div class="flex items-center justify-center mb-1">
                <span class="text-lg font-bold"><?php echo $stats['five_stars']; ?></span>
                <i class="fas fa-star text-yellow-400 ml-1"></i>
            </div>
            <div class="text-sm text-gray-400">5 Stars</div>
        </div>
        
        <div class="bg-dark-100 rounded-lg p-4 text-center">
            <div class="flex items-center justify-center mb-1">
                <span class="text-lg font-bold"><?php echo $stats['four_stars']; ?></span>
                <i class="fas fa-star text-yellow-400 ml-1"></i>
            </div>
            <div class="text-sm text-gray-400">4 Stars</div>
        </div>
        
        <div class="bg-dark-100 rounded-lg p-4 text-center">
            <div class="flex items-center justify-center mb-1">
                <span class="text-lg font-bold"><?php echo $stats['three_stars']; ?></span>
                <i class="fas fa-star text-yellow-400 ml-1"></i>
            </div>
            <div class="text-sm text-gray-400">3 Stars</div>
        </div>
        
        <div class="bg-dark-100 rounded-lg p-4 text-center">
            <div class="flex items-center justify-center mb-1">
                <span class="text-lg font-bold"><?php echo $stats['two_stars'] + $stats['one_star']; ?></span>
                <i class="fas fa-star text-red-400 ml-1"></i>
            </div>
            <div class="text-sm text-gray-400">≤2 Stars</div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-dark-100 rounded-lg p-4 mb-6">
        <form method="GET" class="space-y-4 md:space-y-0 md:flex md:items-end md:space-x-4">
            <div class="flex-1">
                <label class="block text-sm font-medium mb-2">Search Reviews</label>
                <div class="relative">
                    <input type="text" name="search" placeholder="Search by review text, note title, or reviewer..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="w-full bg-dark-300 text-white border border-dark-400 rounded-lg pl-10 pr-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-2">Rating</label>
                <select name="rating" class="bg-dark-300 border border-dark-400 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="0">All Ratings</option>
                    <option value="5" <?php echo $rating_filter === 5 ? 'selected' : ''; ?>>5 Stars</option>
                    <option value="4" <?php echo $rating_filter === 4 ? 'selected' : ''; ?>>4 Stars</option>
                    <option value="3" <?php echo $rating_filter === 3 ? 'selected' : ''; ?>>3 Stars</option>
                    <option value="2" <?php echo $rating_filter === 2 ? 'selected' : ''; ?>>2 Stars</option>
                    <option value="1" <?php echo $rating_filter === 1 ? 'selected' : ''; ?>>1 Star</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-2">Sort By</label>
                <select name="sort" class="bg-dark-300 border border-dark-400 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="created_at" <?php echo $sort_by === 'created_at' ? 'selected' : ''; ?>>Date</option>
                    <option value="rating" <?php echo $sort_by === 'rating' ? 'selected' : ''; ?>>Rating</option>
                    <option value="reviewer_name" <?php echo $sort_by === 'reviewer_name' ? 'selected' : ''; ?>>Reviewer</option>
                    <option value="note_title" <?php echo $sort_by === 'note_title' ? 'selected' : ''; ?>>Note Title</option>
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

    <!-- Reviews List -->
    <?php if ($reviews_result && $reviews_result->num_rows > 0): ?>
        <div class="bg-dark-100 rounded-lg shadow-lg overflow-hidden">
            <div class="divide-y divide-dark-300">
                <?php while ($review = $reviews_result->fetch_assoc()): ?>
                    <div class="p-6 hover:bg-dark-200/50 transition-colors">
                        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between">
                            <div class="flex-1">
                                <!-- Review Header -->
                                <div class="flex items-start justify-between mb-3">
                                    <div class="flex-1">
                                        <div class="flex items-center mb-2">
                                            <div class="flex mr-2">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-yellow-400' : 'text-gray-600'; ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                            <span class="text-sm font-semibold"><?php echo htmlspecialchars($review['reviewer_name']); ?></span>
                                            <span class="text-sm text-gray-400 ml-2">•</span>
                                            <span class="text-sm text-gray-400 ml-2"><?php echo format_time_ago($review['created_at']); ?></span>
                                        </div>
                                        
                                        <h4 class="font-medium text-blue-400 mb-2">
                                            <a href="../note_details.php?id=<?php echo $review['note_id']; ?>" target="_blank" class="hover:text-blue-300">
                                                <?php echo htmlspecialchars($review['note_title']); ?>
                                                <i class="fas fa-external-link-alt text-xs ml-1"></i>
                                            </a>
                                        </h4>
                                    </div>
                                </div>

                                <!-- Review Text -->
                                <?php if (!empty($review['review_text'])): ?>
                                    <div class="bg-dark-300 rounded-lg p-4 mb-3">
                                        <p class="text-gray-300"><?php echo nl2br(htmlspecialchars($review['review_text'])); ?></p>
                                    </div>
                                <?php else: ?>
                                    <div class="bg-dark-300 rounded-lg p-4 mb-3">
                                        <p class="text-gray-500 italic">No written review - rating only</p>
                                    </div>
                                <?php endif; ?>

                                <!-- Review Actions -->
                                <div class="flex items-center space-x-4">
                                    <a href="../note_details.php?id=<?php echo $review['note_id']; ?>" target="_blank" 
                                       class="text-blue-400 hover:text-blue-300 text-sm">
                                        <i class="fas fa-eye mr-1"></i>View Note
                                    </a>
                                    
                                    <form method="POST" class="inline" onsubmit="return confirm('Delete this review permanently?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="review_id" value="<?php echo $review['id']; ?>">
                                        <button type="submit" class="text-red-400 hover:text-red-300 text-sm">
                                            <i class="fas fa-trash mr-1"></i>Delete Review
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    <?php else: ?>
        <!-- No reviews found -->
        <div class="bg-dark-100 rounded-lg text-center py-12">
            <i class="fas fa-star text-6xl text-gray-600 mb-4"></i>
            <h3 class="text-xl font-semibold mb-2">No reviews found</h3>
            <p class="text-gray-400">No reviews match your current search criteria.</p>
        </div>
    <?php endif; ?>

    <!-- Review Moderation Guidelines -->
    <div class="bg-yellow-600/10 border border-yellow-600/20 rounded-lg p-6 mt-8">
        <h3 class="font-semibold text-yellow-400 mb-3">
            <i class="fas fa-exclamation-triangle mr-2"></i>Review Moderation Guidelines
        </h3>
        <ul class="text-sm text-gray-300 space-y-2">
            <li>• Monitor reviews for inappropriate content, spam, or harassment</li>
            <li>• Reviews with 1-2 stars may require investigation to ensure fairness</li>
            <li>• Delete reviews that violate community guidelines or contain offensive language</li>
            <li>• Encourage constructive feedback that helps improve note quality</li>
            <li>• Consider reaching out to users who consistently leave very low ratings</li>
        </ul>
    </div>
</div>

<?php include '../common/bottom.php'; ?>
