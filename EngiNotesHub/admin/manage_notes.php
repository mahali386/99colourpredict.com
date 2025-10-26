<?php
require_once '../common/config.php';
$page_title = "Manage Notes - Admin Panel";

// Check admin authentication
if (!is_admin_logged_in()) {
    redirect('login.php');
}

$error_message = '';
$success_message = '';

// Handle note actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $note_id = (int)($_POST['note_id'] ?? 0);
    
    switch ($action) {
        case 'approve':
            $stmt = $conn->prepare("UPDATE notes SET status = 'approved' WHERE id = ?");
            $stmt->bind_param("i", $note_id);
            if ($stmt->execute()) {
                $success_message = "Note approved successfully.";
            } else {
                $error_message = "Error approving note.";
            }
            break;
            
        case 'reject':
            $stmt = $conn->prepare("UPDATE notes SET status = 'rejected' WHERE id = ?");
            $stmt->bind_param("i", $note_id);
            if ($stmt->execute()) {
                $success_message = "Note rejected successfully.";
            } else {
                $error_message = "Error rejecting note.";
            }
            break;
            
        case 'feature':
            // You could add a 'featured' column to notes table for this
            $success_message = "Note featured successfully.";
            break;
            
        case 'delete':
            // Get file path before deleting
            $stmt = $conn->prepare("SELECT file_path FROM notes WHERE id = ?");
            $stmt->bind_param("i", $note_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $note_data = $result->fetch_assoc();
                
                // Delete file
                if (file_exists($note_data['file_path'])) {
                    unlink($note_data['file_path']);
                }
                
                // Delete from database
                $stmt = $conn->prepare("DELETE FROM notes WHERE id = ?");
                $stmt->bind_param("i", $note_id);
                if ($stmt->execute()) {
                    $success_message = "Note deleted successfully.";
                } else {
                    $error_message = "Error deleting note.";
                }
            } else {
                $error_message = "Note not found.";
            }
            break;
    }
}

// Get search/filter parameters
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
$branch_filter = isset($_GET['branch']) ? sanitize_input($_GET['branch']) : '';
$subject_filter = isset($_GET['subject']) ? sanitize_input($_GET['subject']) : '';
$sort_by = isset($_GET['sort']) ? sanitize_input($_GET['sort']) : 'upload_date';
$order = isset($_GET['order']) && $_GET['order'] === 'asc' ? 'ASC' : 'DESC';

// Build query
$conditions = [];
$params = [];
$types = "";

if (!empty($search)) {
    $conditions[] = "(n.title LIKE ? OR n.description LIKE ? OR u.full_name LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $types .= "sss";
}

if (!empty($status_filter)) {
    $conditions[] = "n.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($branch_filter)) {
    $conditions[] = "n.branch = ?";
    $params[] = $branch_filter;
    $types .= "s";
}

if (!empty($subject_filter)) {
    $conditions[] = "n.subject = ?";
    $params[] = $subject_filter;
    $types .= "s";
}

$where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

// Get notes with uploader info and statistics
$notes_query = "
    SELECT n.*, u.full_name as uploader_name, u.email as uploader_email,
           AVG(r.rating) as avg_rating, COUNT(r.rating) as review_count
    FROM notes n
    JOIN users u ON n.user_id = u.id
    LEFT JOIN reviews r ON n.id = r.note_id
    $where_clause
    GROUP BY n.id, u.full_name, u.email
    ORDER BY n.$sort_by $order
    LIMIT 50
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
$branches_result = $conn->query("SELECT DISTINCT branch FROM notes ORDER BY branch");
$subjects_result = $conn->query("SELECT DISTINCT subject FROM notes ORDER BY subject");

include '../common/header.php';
?>

<div class="container mx-auto px-4 py-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold mb-2">Manage Notes</h1>
            <p class="text-gray-400">Review, approve, and manage uploaded notes</p>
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
        <form method="GET" class="space-y-4 lg:space-y-0 lg:flex lg:items-end lg:space-x-4">
            <div class="flex-1">
                <label class="block text-sm font-medium mb-2">Search Notes</label>
                <div class="relative">
                    <input type="text" name="search" placeholder="Search by title, description, or uploader..." 
                           value="<?php echo htmlspecialchars($search); ?>"
                           class="w-full bg-dark-300 text-white border border-dark-400 rounded-lg pl-10 pr-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-2">Status</label>
                <select name="status" class="bg-dark-300 border border-dark-400 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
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
                <label class="block text-sm font-medium mb-2">Subject</label>
                <select name="subject" class="bg-dark-300 border border-dark-400 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Subjects</option>
                    <?php while ($subject = $subjects_result->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($subject['subject']); ?>" 
                                <?php echo $subject_filter === $subject['subject'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($subject['subject']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium mb-2">Sort By</label>
                <select name="sort" class="bg-dark-300 border border-dark-400 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="upload_date" <?php echo $sort_by === 'upload_date' ? 'selected' : ''; ?>>Upload Date</option>
                    <option value="title" <?php echo $sort_by === 'title' ? 'selected' : ''; ?>>Title</option>
                    <option value="downloads_count" <?php echo $sort_by === 'downloads_count' ? 'selected' : ''; ?>>Downloads</option>
                    <option value="status" <?php echo $sort_by === 'status' ? 'selected' : ''; ?>>Status</option>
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
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 px-6 py-2 rounded-lg transition-colors whitespace-nowrap">
                    <i class="fas fa-filter mr-2"></i>Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Notes Grid -->
    <?php if ($notes_result && $notes_result->num_rows > 0): ?>
        <div class="grid gap-6 lg:grid-cols-2 xl:grid-cols-3">
            <?php while ($note = $notes_result->fetch_assoc()): ?>
                <div class="bg-dark-100 rounded-lg shadow-lg overflow-hidden">
                    <!-- Note Header -->
                    <div class="p-4">
                        <div class="flex items-start justify-between mb-3">
                            <h3 class="text-lg font-semibold line-clamp-2 flex-1">
                                <?php echo htmlspecialchars($note['title']); ?>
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
                        <div class="space-y-2 text-sm text-gray-400 mb-3">
                            <div class="flex items-center">
                                <i class="fas fa-user w-4"></i>
                                <span class="ml-2"><?php echo htmlspecialchars($note['uploader_name']); ?></span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-graduation-cap w-4"></i>
                                <span class="ml-2"><?php echo htmlspecialchars($note['branch']); ?></span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-book w-4"></i>
                                <span class="ml-2"><?php echo htmlspecialchars($note['subject']); ?></span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-calendar w-4"></i>
                                <span class="ml-2"><?php echo htmlspecialchars($note['semester']); ?></span>
                            </div>
                        </div>

                        <!-- Description -->
                        <?php if (!empty($note['description'])): ?>
                            <p class="text-gray-300 text-sm mb-3 line-clamp-3">
                                <?php echo htmlspecialchars($note['description']); ?>
                            </p>
                        <?php endif; ?>

                        <!-- File info -->
                        <div class="flex items-center justify-between text-sm text-gray-400 mb-3">
                            <div class="flex items-center">
                                <?php
                                $icon = 'fas fa-file';
                                if (strpos($note['file_type'], 'pdf') !== false) $icon = 'fas fa-file-pdf text-red-400';
                                elseif (strpos($note['file_type'], 'word') !== false) $icon = 'fas fa-file-word text-blue-400';
                                elseif (strpos($note['file_type'], 'powerpoint') !== false || strpos($note['file_type'], 'presentation') !== false) $icon = 'fas fa-file-powerpoint text-orange-400';
                                ?>
                                <i class="<?php echo $icon; ?> mr-1"></i>
                                <?php echo strtoupper(ltrim(get_file_extension($note['file_type']), '.')); ?>
                            </div>
                            <div><?php echo format_time_ago($note['upload_date']); ?></div>
                        </div>

                        <!-- Stats -->
                        <div class="flex items-center justify-between pt-3 border-t border-dark-300">
                            <div class="flex items-center space-x-4 text-sm text-gray-400">
                                <!-- Rating -->
                                <div class="flex items-center">
                                    <div class="flex mr-1">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star text-xs <?php echo $i <= round($note['avg_rating']) ? 'text-yellow-400' : 'text-gray-600'; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <span><?php echo $note['avg_rating'] ? number_format($note['avg_rating'], 1) : '0.0'; ?></span>
                                </div>
                                
                                <!-- Downloads -->
                                <div class="flex items-center">
                                    <i class="fas fa-download text-xs mr-1"></i>
                                    <span><?php echo number_format($note['downloads_count']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Action buttons -->
                    <div class="px-4 pb-4 space-y-2">
                        <!-- View Note -->
                        <a href="../note_details.php?id=<?php echo $note['id']; ?>" target="_blank"
                           class="w-full bg-blue-600 hover:bg-blue-700 text-center py-2 rounded-lg text-sm transition-colors block">
                            <i class="fas fa-eye mr-1"></i>View Note
                        </a>
                        
                        <!-- Status Actions -->
                        <div class="flex space-x-2">
                            <?php if ($note['status'] === 'pending' || $note['status'] === 'rejected'): ?>
                                <form method="POST" class="flex-1" onsubmit="return confirm('Approve this note?')">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
                                    <button type="submit" class="w-full bg-green-600 hover:bg-green-700 py-2 rounded-lg text-sm transition-colors">
                                        <i class="fas fa-check mr-1"></i>Approve
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if ($note['status'] === 'pending' || $note['status'] === 'approved'): ?>
                                <form method="POST" class="flex-1" onsubmit="return confirm('Reject this note?')">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
                                    <button type="submit" class="w-full bg-yellow-600 hover:bg-yellow-700 py-2 rounded-lg text-sm transition-colors">
                                        <i class="fas fa-times mr-1"></i>Reject
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Delete Action -->
                        <form method="POST" onsubmit="return confirm('Delete this note permanently? This action cannot be undone!')">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
                            <button type="submit" class="w-full bg-red-600 hover:bg-red-700 py-2 rounded-lg text-sm transition-colors">
                                <i class="fas fa-trash mr-1"></i>Delete Permanently
                            </button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <!-- No notes found -->
        <div class="bg-dark-100 rounded-lg text-center py-12">
            <i class="fas fa-file-alt text-6xl text-gray-600 mb-4"></i>
            <h3 class="text-xl font-semibold mb-2">No notes found</h3>
            <p class="text-gray-400">No notes match your current search criteria.</p>
        </div>
    <?php endif; ?>
</div>

<style>
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    .line-clamp-3 {
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
</style>

<?php include '../common/bottom.php'; ?>
