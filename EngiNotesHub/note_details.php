<?php
require_once 'common/config.php';

// Get note ID
$note_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$note_id) {
    redirect('index.php');
}

// Get note details with user info and ratings
$note_query = "
    SELECT n.*, u.full_name as uploader_name, u.branch as uploader_branch,
           AVG(r.rating) as avg_rating, COUNT(r.rating) as review_count
    FROM notes n 
    JOIN users u ON n.user_id = u.id 
    LEFT JOIN reviews r ON n.id = r.note_id
    WHERE n.id = ? AND n.status = 'approved'
    GROUP BY n.id, u.full_name, u.branch
";

$stmt = $conn->prepare($note_query);
$stmt->bind_param("i", $note_id);
$stmt->execute();
$note_result = $stmt->get_result();

if (!$note_result || $note_result->num_rows === 0) {
    redirect('index.php');
}

$note = $note_result->fetch_assoc();
$page_title = htmlspecialchars($note['title']) . " - EngiNotesHub";

$error_message = '';
$success_message = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && is_logged_in()) {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add_bookmark':
            $stmt = $conn->prepare("INSERT IGNORE INTO bookmarks (user_id, note_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $_SESSION['user_id'], $note_id);
            if ($stmt->execute()) {
                $success_message = "Note bookmarked successfully!";
            }
            break;
            
        case 'remove_bookmark':
            $stmt = $conn->prepare("DELETE FROM bookmarks WHERE user_id = ? AND note_id = ?");
            $stmt->bind_param("ii", $_SESSION['user_id'], $note_id);
            if ($stmt->execute()) {
                $success_message = "Bookmark removed!";
            }
            break;
            
        case 'download':
            // Increment download count
            $stmt = $conn->prepare("UPDATE notes SET downloads_count = downloads_count + 1 WHERE id = ?");
            $stmt->bind_param("i", $note_id);
            $stmt->execute();
            
            // Serve file download
            if (file_exists($note['file_path'])) {
                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . basename($note['title']) . get_file_extension($note['file_type']) . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($note['file_path']));
                readfile($note['file_path']);
                exit;
            } else {
                $error_message = "File not found.";
            }
            break;
            
        case 'add_review':
            $rating = (int)($_POST['rating'] ?? 0);
            $review_text = sanitize_input($_POST['review_text'] ?? '');
            
            if ($rating >= 1 && $rating <= 5) {
                $stmt = $conn->prepare("INSERT INTO reviews (note_id, user_id, rating, review_text) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE rating = ?, review_text = ?");
                $stmt->bind_param("iiiiss", $note_id, $_SESSION['user_id'], $rating, $review_text, $rating, $review_text);
                if ($stmt->execute()) {
                    $success_message = "Your review has been added!";
                    // Refresh note data to show updated rating
                    $stmt = $conn->prepare($note_query);
                    $stmt->bind_param("i", $note_id);
                    $stmt->execute();
                    $note = $stmt->get_result()->fetch_assoc();
                } else {
                    $error_message = "Error adding review.";
                }
            } else {
                $error_message = "Please provide a valid rating.";
            }
            break;
            
        case 'add_comment':
            $comment_text = sanitize_input($_POST['comment_text'] ?? '');
            
            if (!empty($comment_text)) {
                $stmt = $conn->prepare("INSERT INTO comments (note_id, user_id, comment_text) VALUES (?, ?, ?)");
                $stmt->bind_param("iis", $note_id, $_SESSION['user_id'], $comment_text);
                if ($stmt->execute()) {
                    $success_message = "Comment added successfully!";
                } else {
                    $error_message = "Error adding comment.";
                }
            } else {
                $error_message = "Please enter a comment.";
            }
            break;
    }
}

// Check if user has bookmarked this note
$is_bookmarked = false;
if (is_logged_in()) {
    $bookmark_check = $conn->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND note_id = ?");
    $bookmark_check->bind_param("ii", $_SESSION['user_id'], $note_id);
    $bookmark_check->execute();
    $is_bookmarked = $bookmark_check->get_result()->num_rows > 0;
}

// Get user's review if exists
$user_review = null;
if (is_logged_in()) {
    $review_check = $conn->prepare("SELECT * FROM reviews WHERE user_id = ? AND note_id = ?");
    $review_check->bind_param("ii", $_SESSION['user_id'], $note_id);
    $review_check->execute();
    $user_review = $review_check->get_result()->fetch_assoc();
}

// Get all reviews
$reviews_query = "
    SELECT r.*, u.full_name as reviewer_name 
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.note_id = ? 
    ORDER BY r.created_at DESC
";
$stmt = $conn->prepare($reviews_query);
$stmt->bind_param("i", $note_id);
$stmt->execute();
$reviews_result = $stmt->get_result();

// Get all comments
$comments_query = "
    SELECT c.*, u.full_name as commenter_name 
    FROM comments c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.note_id = ? 
    ORDER BY c.created_at ASC
";
$stmt = $conn->prepare($comments_query);
$stmt->bind_param("i", $note_id);
$stmt->execute();
$comments_result = $stmt->get_result();

include 'common/header.php';
?>

<div class="container mx-auto px-4 py-6 max-w-4xl">
    <!-- Note Header -->
    <div class="bg-dark-100 rounded-lg shadow-lg p-6 mb-6">
        <div class="flex flex-col lg:flex-row lg:items-start lg:space-x-6">
            <!-- File Icon -->
            <div class="text-center mb-4 lg:mb-0">
                <?php
                $icon = 'fas fa-file text-gray-400';
                $bg_color = 'bg-gray-600';
                if (strpos($note['file_type'], 'pdf') !== false) {
                    $icon = 'fas fa-file-pdf text-red-400';
                    $bg_color = 'bg-red-600/20';
                } elseif (strpos($note['file_type'], 'word') !== false) {
                    $icon = 'fas fa-file-word text-blue-400';
                    $bg_color = 'bg-blue-600/20';
                } elseif (strpos($note['file_type'], 'powerpoint') !== false || strpos($note['file_type'], 'presentation') !== false) {
                    $icon = 'fas fa-file-powerpoint text-orange-400';
                    $bg_color = 'bg-orange-600/20';
                }
                ?>
                <div class="w-20 h-20 <?php echo $bg_color; ?> rounded-lg flex items-center justify-center mx-auto mb-2">
                    <i class="<?php echo $icon; ?> text-3xl"></i>
                </div>
                <span class="text-sm text-gray-400"><?php echo strtoupper(ltrim(get_file_extension($note['file_type']), '.')); ?></span>
            </div>
            
            <!-- Note Info -->
            <div class="flex-1">
                <h1 class="text-2xl font-bold mb-3"><?php echo htmlspecialchars($note['title']); ?></h1>
                
                <!-- Academic Info -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4 text-sm">
                    <div class="flex items-center">
                        <i class="fas fa-graduation-cap w-5 text-blue-400"></i>
                        <span class="ml-2 text-gray-300"><?php echo htmlspecialchars($note['branch']); ?></span>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-calendar w-5 text-green-400"></i>
                        <span class="ml-2 text-gray-300"><?php echo htmlspecialchars($note['semester']); ?></span>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-book w-5 text-purple-400"></i>
                        <span class="ml-2 text-gray-300"><?php echo htmlspecialchars($note['subject']); ?></span>
                    </div>
                </div>
                
                <!-- Uploader Info -->
                <div class="flex items-center mb-4 text-sm">
                    <i class="fas fa-user w-5 text-gray-400"></i>
                    <span class="ml-2 text-gray-300">
                        Uploaded by <span class="font-semibold"><?php echo htmlspecialchars($note['uploader_name']); ?></span>
                        (<?php echo htmlspecialchars($note['uploader_branch']); ?>) 
                        • <?php echo format_time_ago($note['upload_date']); ?>
                    </span>
                </div>
                
                <!-- Rating and Stats -->
                <div class="flex items-center space-x-6 mb-4">
                    <div class="flex items-center">
                        <div class="flex mr-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?php echo $i <= round($note['avg_rating']) ? 'text-yellow-400' : 'text-gray-600'; ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <span class="text-sm"><?php echo number_format($note['avg_rating'], 1); ?> (<?php echo $note['review_count']; ?> reviews)</span>
                    </div>
                    
                    <div class="flex items-center text-sm text-gray-400">
                        <i class="fas fa-download mr-1"></i>
                        <?php echo number_format($note['downloads_count']); ?> downloads
                    </div>
                </div>
                
                <!-- Description -->
                <?php if (!empty($note['description'])): ?>
                    <div class="bg-dark-200 rounded-lg p-4 mb-4">
                        <h3 class="font-semibold mb-2">Description</h3>
                        <p class="text-gray-300"><?php echo nl2br(htmlspecialchars($note['description'])); ?></p>
                    </div>
                <?php endif; ?>
                
                <!-- Tags -->
                <?php if (!empty($note['tags'])): ?>
                    <div class="mb-4">
                        <h3 class="font-semibold mb-2">Tags</h3>
                        <div class="flex flex-wrap gap-2">
                            <?php foreach (explode(',', $note['tags']) as $tag): ?>
                                <span class="bg-blue-600/20 text-blue-400 px-3 py-1 rounded-full text-sm">
                                    #<?php echo htmlspecialchars(trim($tag)); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row gap-4 mt-6 pt-6 border-t border-dark-300">
            <?php if (is_logged_in()): ?>
                <form method="POST" class="flex-1">
                    <input type="hidden" name="action" value="download">
                    <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white py-3 px-6 rounded-lg font-semibold transition-colors">
                        <i class="fas fa-download mr-2"></i>Download
                    </button>
                </form>
                
                <form method="POST" class="flex-1">
                    <input type="hidden" name="action" value="<?php echo $is_bookmarked ? 'remove_bookmark' : 'add_bookmark'; ?>">
                    <button type="submit" class="w-full <?php echo $is_bookmarked ? 'bg-red-600 hover:bg-red-700' : 'bg-blue-600 hover:bg-blue-700'; ?> text-white py-3 px-6 rounded-lg font-semibold transition-colors">
                        <i class="fas <?php echo $is_bookmarked ? 'fa-bookmark' : 'fa-bookmark-o'; ?> mr-2"></i>
                        <?php echo $is_bookmarked ? 'Remove Bookmark' : 'Add Bookmark'; ?>
                    </button>
                </form>
            <?php else: ?>
                <div class="flex-1 bg-gray-600 text-center py-3 px-6 rounded-lg">
                    <span class="text-gray-300">
                        <i class="fas fa-lock mr-2"></i>
                        <a href="login.php" class="text-blue-400 hover:text-blue-300">Login</a> to download and bookmark
                    </span>
                </div>
            <?php endif; ?>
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

    <!-- Reviews Section -->
    <div class="bg-dark-100 rounded-lg shadow-lg p-6 mb-6">
        <h2 class="text-xl font-bold mb-4">
            <i class="fas fa-star mr-2 text-yellow-400"></i>Reviews & Ratings
        </h2>
        
        <?php if (is_logged_in()): ?>
            <!-- Add/Edit Review Form -->
            <div class="bg-dark-200 rounded-lg p-4 mb-6">
                <h3 class="font-semibold mb-3">
                    <?php echo $user_review ? 'Update Your Review' : 'Write a Review'; ?>
                </h3>
                
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="add_review">
                    
                    <div>
                        <label class="block text-sm font-medium mb-2">Rating</label>
                        <div class="flex space-x-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <label class="cursor-pointer">
                                    <input type="radio" name="rating" value="<?php echo $i; ?>" class="sr-only" 
                                           <?php echo ($user_review && $user_review['rating'] == $i) ? 'checked' : ''; ?>
                                           onchange="updateStars(<?php echo $i; ?>)">
                                    <i class="fas fa-star text-2xl star-rating <?php echo ($user_review && $i <= $user_review['rating']) ? 'text-yellow-400' : 'text-gray-600'; ?> hover:text-yellow-400 transition-colors" 
                                       data-rating="<?php echo $i; ?>"></i>
                                </label>
                            <?php endfor; ?>
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium mb-2">Review (Optional)</label>
                        <textarea name="review_text" rows="3" 
                                  class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                  placeholder="Share your thoughts about this note..."><?php echo $user_review ? htmlspecialchars($user_review['review_text']) : ''; ?></textarea>
                    </div>
                    
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-6 rounded-lg transition-colors">
                        <i class="fas fa-star mr-2"></i><?php echo $user_review ? 'Update Review' : 'Submit Review'; ?>
                    </button>
                </form>
            </div>
        <?php endif; ?>
        
        <!-- Reviews List -->
        <div class="space-y-4">
            <?php if ($reviews_result && $reviews_result->num_rows > 0): ?>
                <?php while ($review = $reviews_result->fetch_assoc()): ?>
                    <div class="bg-dark-200 rounded-lg p-4">
                        <div class="flex items-start justify-between mb-2">
                            <div>
                                <div class="flex items-center mb-1">
                                    <span class="font-semibold mr-2"><?php echo htmlspecialchars($review['reviewer_name']); ?></span>
                                    <div class="flex mr-2">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star text-sm <?php echo $i <= $review['rating'] ? 'text-yellow-400' : 'text-gray-600'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <span class="text-sm text-gray-400"><?php echo format_time_ago($review['created_at']); ?></span>
                            </div>
                        </div>
                        
                        <?php if (!empty($review['review_text'])): ?>
                            <p class="text-gray-300"><?php echo nl2br(htmlspecialchars($review['review_text'])); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="text-gray-400 text-center py-6">
                    <i class="fas fa-star mr-2"></i>No reviews yet. Be the first to review this note!
                </p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Comments Section -->
    <div class="bg-dark-100 rounded-lg shadow-lg p-6">
        <h2 class="text-xl font-bold mb-4">
            <i class="fas fa-comments mr-2 text-blue-400"></i>Discussion
        </h2>
        
        <?php if (is_logged_in()): ?>
            <!-- Add Comment Form -->
            <div class="bg-dark-200 rounded-lg p-4 mb-6">
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="add_comment">
                    
                    <div>
                        <label class="block text-sm font-medium mb-2">Add a comment</label>
                        <textarea name="comment_text" rows="3" required
                                  class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                  placeholder="Ask questions, share insights, or discuss this note..."></textarea>
                    </div>
                    
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white py-2 px-6 rounded-lg transition-colors">
                        <i class="fas fa-comment mr-2"></i>Post Comment
                    </button>
                </form>
            </div>
        <?php endif; ?>
        
        <!-- Comments List -->
        <div class="space-y-4">
            <?php if ($comments_result && $comments_result->num_rows > 0): ?>
                <?php while ($comment = $comments_result->fetch_assoc()): ?>
                    <div class="bg-dark-200 rounded-lg p-4">
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-semibold"><?php echo htmlspecialchars($comment['commenter_name']); ?></span>
                            <span class="text-sm text-gray-400"><?php echo format_time_ago($comment['created_at']); ?></span>
                        </div>
                        <p class="text-gray-300"><?php echo nl2br(htmlspecialchars($comment['comment_text'])); ?></p>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="text-gray-400 text-center py-6">
                    <i class="fas fa-comment mr-2"></i>No comments yet. Start the discussion!
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // Star rating interaction
    function updateStars(rating) {
        const stars = document.querySelectorAll('.star-rating');
        stars.forEach((star, index) => {
            if (index < rating) {
                star.classList.add('text-yellow-400');
                star.classList.remove('text-gray-600');
            } else {
                star.classList.remove('text-yellow-400');
                star.classList.add('text-gray-600');
            }
        });
    }
    
    // Add hover effect to stars
    document.querySelectorAll('.star-rating').forEach(star => {
        star.addEventListener('mouseover', () => {
            const rating = parseInt(star.dataset.rating);
            updateStars(rating);
        });
    });
    
    // Reset stars on mouse leave if no rating selected
    document.querySelector('.flex').addEventListener('mouseleave', () => {
        const selectedRating = document.querySelector('input[name="rating"]:checked');
        if (selectedRating) {
            updateStars(parseInt(selectedRating.value));
        } else {
            updateStars(0);
        }
    });
</script>

<?php include 'common/bottom.php'; ?>
