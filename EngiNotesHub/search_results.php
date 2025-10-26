<?php
require_once 'common/config.php';

$search_query = isset($_GET['q']) ? sanitize_input($_GET['q']) : '';
$page_title = !empty($search_query) ? "Search: " . htmlspecialchars($search_query) . " - EngiNotesHub" : "Search - EngiNotesHub";

// Redirect if no search query
if (empty($search_query)) {
    redirect('index.php');
}

// Get filter parameters
$branch_filter = isset($_GET['branch']) ? sanitize_input($_GET['branch']) : '';
$semester_filter = isset($_GET['semester']) ? sanitize_input($_GET['semester']) : '';
$subject_filter = isset($_GET['subject']) ? sanitize_input($_GET['subject']) : '';
$sort_by = isset($_GET['sort']) ? sanitize_input($_GET['sort']) : 'relevance';

// Build search conditions
$search_conditions = [];
$search_params = [];
$search_types = "";

// Main search query - search in title, description, tags, and subject
$search_sql = "(n.title LIKE ? OR n.description LIKE ? OR n.tags LIKE ? OR n.subject LIKE ?)";
$search_term = "%$search_query%";
$search_conditions[] = $search_sql;
$search_params = array_merge($search_params, [$search_term, $search_term, $search_term, $search_term]);
$search_types .= "ssss";

// Add filters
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

// Combine all conditions
$all_conditions = array_merge($conditions, $search_conditions);
$all_params = array_merge($params, $search_params);
$all_types = $types . $search_types;

// Build ORDER BY clause
$order_by = "n.upload_date DESC";
switch ($sort_by) {
    case 'relevance':
        // Order by relevance - title matches first, then others
        $order_by = "
            CASE 
                WHEN n.title LIKE ? THEN 1
                WHEN n.subject LIKE ? THEN 2
                WHEN n.tags LIKE ? THEN 3
                ELSE 4
            END, n.downloads_count DESC, n.upload_date DESC";
        $all_params = array_merge([$search_term, $search_term, $search_term], $all_params);
        $all_types = "sss" . $all_types;
        break;
    case 'downloads':
        $order_by = "n.downloads_count DESC";
        break;
    case 'rating':
        $order_by = "avg_rating DESC";
        break;
    case 'recent':
        $order_by = "n.upload_date DESC";
        break;
    case 'title':
        $order_by = "n.title ASC";
        break;
}

// Get search results
$results_query = "
    SELECT n.*, u.full_name as uploader_name,
           COALESCE(AVG(r.rating), 0) as avg_rating,
           COUNT(r.rating) as review_count
    FROM notes n 
    JOIN users u ON n.user_id = u.id 
    LEFT JOIN reviews r ON n.id = r.note_id
    WHERE " . implode(" AND ", $all_conditions) . "
    GROUP BY n.id, u.full_name
    ORDER BY " . $order_by . "
    LIMIT 50
";

$stmt = $conn->prepare($results_query);
if (!empty($all_params)) {
    $stmt->bind_param($all_types, ...$all_params);
}
$stmt->execute();
$results = $stmt->get_result();

// Get total results count for display
$count_query = "
    SELECT COUNT(DISTINCT n.id) as total
    FROM notes n 
    JOIN users u ON n.user_id = u.id 
    WHERE " . implode(" AND ", $all_conditions);

$stmt = $conn->prepare($count_query);
if (!empty($all_params)) {
    // Remove relevance ordering params for count query
    $count_params = $all_params;
    $count_types = $all_types;
    if ($sort_by === 'relevance') {
        $count_params = array_slice($all_params, 3); // Remove first 3 relevance params
        $count_types = substr($all_types, 3); // Remove first 3 types
    }
    if (!empty($count_params)) {
        $stmt->bind_param($count_types, ...$count_params);
    }
}
$stmt->execute();
$total_results = $stmt->get_result()->fetch_assoc()['total'];

// Get filter options
$branches_result = $conn->query("SELECT DISTINCT name FROM categories WHERE type = 'branch' ORDER BY name");
$semesters_result = $conn->query("SELECT DISTINCT name FROM categories WHERE type = 'semester' ORDER BY name");
$subjects_result = $conn->query("SELECT DISTINCT name FROM categories WHERE type = 'subject' ORDER BY name");

include 'common/header.php';
?>

<div class="container mx-auto px-4 py-6">
    <!-- Search Header -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold mb-2">Search Results</h1>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
            <p class="text-gray-400">
                <i class="fas fa-search mr-2"></i>
                <?php echo $total_results; ?> results found for "<?php echo htmlspecialchars($search_query); ?>"
            </p>
            <a href="index.php" class="text-blue-400 hover:text-blue-300 text-sm mt-2 sm:mt-0">
                <i class="fas fa-arrow-left mr-1"></i>Back to Home
            </a>
        </div>
    </div>

    <!-- Advanced Filters -->
    <div class="bg-dark-100 rounded-lg p-4 mb-6">
        <form method="GET" class="space-y-4 md:space-y-0 md:flex md:items-end md:space-x-4">
            <input type="hidden" name="q" value="<?php echo htmlspecialchars($search_query); ?>">
            
            <div class="flex-1">
                <label class="block text-sm font-medium mb-2">Refine Search</label>
                <div class="relative">
                    <input type="text" name="q" placeholder="Search notes..." 
                           value="<?php echo htmlspecialchars($search_query); ?>"
                           class="w-full bg-dark-300 text-white border border-dark-400 rounded-lg pl-10 pr-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                </div>
            </div>
            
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
                    <option value="relevance" <?php echo $sort_by === 'relevance' ? 'selected' : ''; ?>>Most Relevant</option>
                    <option value="recent" <?php echo $sort_by === 'recent' ? 'selected' : ''; ?>>Most Recent</option>
                    <option value="downloads" <?php echo $sort_by === 'downloads' ? 'selected' : ''; ?>>Most Downloaded</option>
                    <option value="rating" <?php echo $sort_by === 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
                    <option value="title" <?php echo $sort_by === 'title' ? 'selected' : ''; ?>>Title A-Z</option>
                </select>
            </div>

            <div>
                <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 px-6 py-2 rounded-lg transition-colors">
                    <i class="fas fa-search mr-2"></i>Search
                </button>
            </div>
        </form>
        
        <?php if (!empty($branch_filter) || !empty($semester_filter) || !empty($subject_filter)): ?>
            <div class="mt-4">
                <a href="search_results.php?q=<?php echo urlencode($search_query); ?>" class="text-blue-400 hover:text-blue-300 text-sm">
                    <i class="fas fa-times mr-1"></i>Clear filters
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Search Results -->
    <?php if ($results && $results->num_rows > 0): ?>
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            <?php while ($note = $results->fetch_assoc()): ?>
                <div class="bg-dark-100 rounded-lg shadow-lg overflow-hidden hover:shadow-xl transition-shadow">
                    <!-- Note Header -->
                    <div class="p-4">
                        <div class="flex items-start justify-between mb-3">
                            <h3 class="text-lg font-semibold line-clamp-2 flex-1">
                                <a href="note_details.php?id=<?php echo $note['id']; ?>" class="hover:text-blue-400 transition-colors">
                                    <?php 
                                    // Highlight search terms in title
                                    $highlighted_title = preg_replace('/(' . preg_quote($search_query, '/') . ')/i', '<mark class="bg-yellow-400 text-black px-1 rounded">$1</mark>', htmlspecialchars($note['title']));
                                    echo $highlighted_title;
                                    ?>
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
                                <span class="ml-2">
                                    <?php 
                                    // Highlight search terms in subject
                                    $highlighted_subject = preg_replace('/(' . preg_quote($search_query, '/') . ')/i', '<mark class="bg-yellow-400 text-black px-1 rounded">$1</mark>', htmlspecialchars($note['subject']));
                                    echo $highlighted_subject;
                                    ?>
                                </span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-user w-4"></i>
                                <span class="ml-2"><?php echo htmlspecialchars($note['uploader_name']); ?></span>
                            </div>
                        </div>

                        <!-- Description -->
                        <?php if (!empty($note['description'])): ?>
                            <p class="text-gray-300 text-sm mt-3 line-clamp-2">
                                <?php 
                                // Highlight search terms in description
                                $description = substr($note['description'], 0, 100);
                                $highlighted_desc = preg_replace('/(' . preg_quote($search_query, '/') . ')/i', '<mark class="bg-yellow-400 text-black px-1 rounded">$1</mark>', htmlspecialchars($description));
                                echo $highlighted_desc . (strlen($note['description']) > 100 ? '...' : '');
                                ?>
                            </p>
                        <?php endif; ?>

                        <!-- Tags -->
                        <?php if (!empty($note['tags'])): ?>
                            <div class="mt-3">
                                <div class="flex flex-wrap gap-1">
                                    <?php foreach (array_slice(explode(',', $note['tags']), 0, 3) as $tag): ?>
                                        <span class="bg-blue-600/20 text-blue-400 px-2 py-1 rounded text-xs">
                                            <?php 
                                            // Highlight search terms in tags
                                            $highlighted_tag = preg_replace('/(' . preg_quote($search_query, '/') . ')/i', '<mark class="bg-yellow-400 text-black px-1 rounded">$1</mark>', '#' . htmlspecialchars(trim($tag)));
                                            echo $highlighted_tag;
                                            ?>
                                        </span>
                                    <?php endforeach; ?>
                                    <?php if (count(explode(',', $note['tags'])) > 3): ?>
                                        <span class="text-xs text-gray-400">+<?php echo count(explode(',', $note['tags'])) - 3; ?> more</span>
                                    <?php endif; ?>
                                </div>
                            </div>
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
        </div>
    <?php else: ?>
        <!-- No results found -->
        <div class="text-center py-12">
            <i class="fas fa-search text-6xl text-gray-600 mb-4"></i>
            <h3 class="text-xl font-semibold mb-2">No results found</h3>
            <p class="text-gray-400 mb-6">
                We couldn't find any notes matching "<?php echo htmlspecialchars($search_query); ?>"
                <?php if (!empty($branch_filter) || !empty($semester_filter) || !empty($subject_filter)): ?>
                    with your current filters
                <?php endif; ?>
            </p>
            
            <div class="space-y-2 text-sm text-gray-400 mb-6">
                <p>Try:</p>
                <ul class="list-disc list-inside space-y-1">
                    <li>Using different keywords</li>
                    <li>Checking your spelling</li>
                    <li>Using more general terms</li>
                    <?php if (!empty($branch_filter) || !empty($semester_filter) || !empty($subject_filter)): ?>
                        <li>Removing some filters</li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="index.php" class="bg-blue-600 hover:bg-blue-700 px-6 py-3 rounded-lg transition-colors">
                    <i class="fas fa-home mr-2"></i>Browse All Notes
                </a>
                
                <?php if (is_logged_in()): ?>
                    <a href="upload.php" class="bg-green-600 hover:bg-green-700 px-6 py-3 rounded-lg transition-colors">
                        <i class="fas fa-plus mr-2"></i>Upload Notes
                    </a>
                <?php endif; ?>
            </div>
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
    
    mark {
        background-color: #fbbf24;
        color: #000;
        padding: 1px 2px;
        border-radius: 2px;
    }
</style>

<?php include 'common/bottom.php'; ?>
