<?php
require_once '../common/config.php';
$page_title = "Manage Categories - Admin Panel";

// Check admin authentication
if (!is_admin_logged_in()) {
    redirect('login.php');
}

$error_message = '';
$success_message = '';

// Handle category actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'add':
            $type = sanitize_input($_POST['type']);
            $name = sanitize_input($_POST['name']);
            
            if (empty($type) || empty($name)) {
                $error_message = "Please fill in all fields.";
            } else {
                $stmt = $conn->prepare("INSERT INTO categories (type, name) VALUES (?, ?)");
                $stmt->bind_param("ss", $type, $name);
                if ($stmt->execute()) {
                    $success_message = "Category added successfully.";
                } else {
                    if ($conn->errno === 1062) { // Duplicate key error
                        $error_message = "This category already exists.";
                    } else {
                        $error_message = "Error adding category.";
                    }
                }
            }
            break;
            
        case 'edit':
            $id = (int)($_POST['category_id'] ?? 0);
            $name = sanitize_input($_POST['name']);
            
            if (empty($name) || !$id) {
                $error_message = "Please provide a valid category name.";
            } else {
                $stmt = $conn->prepare("UPDATE categories SET name = ? WHERE id = ?");
                $stmt->bind_param("si", $name, $id);
                if ($stmt->execute()) {
                    $success_message = "Category updated successfully.";
                } else {
                    if ($conn->errno === 1062) { // Duplicate key error
                        $error_message = "This category name already exists.";
                    } else {
                        $error_message = "Error updating category.";
                    }
                }
            }
            break;
            
        case 'delete':
            $id = (int)($_POST['category_id'] ?? 0);
            
            if (!$id) {
                $error_message = "Invalid category ID.";
            } else {
                // Check if category is in use
                $stmt = $conn->prepare("SELECT type FROM categories WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $category = $result->fetch_assoc();
                    $type = $category['type'];
                    
                    // Check usage
                    $usage_query = "";
                    switch ($type) {
                        case 'branch':
                            $usage_query = "SELECT COUNT(*) as count FROM notes WHERE branch = (SELECT name FROM categories WHERE id = ?)";
                            break;
                        case 'semester':
                            $usage_query = "SELECT COUNT(*) as count FROM notes WHERE semester = (SELECT name FROM categories WHERE id = ?)";
                            break;
                        case 'subject':
                            $usage_query = "SELECT COUNT(*) as count FROM notes WHERE subject = (SELECT name FROM categories WHERE id = ?)";
                            break;
                    }
                    
                    if (!empty($usage_query)) {
                        $stmt = $conn->prepare($usage_query);
                        $stmt->bind_param("i", $id);
                        $stmt->execute();
                        $usage_result = $stmt->get_result();
                        $usage = $usage_result->fetch_assoc();
                        
                        if ($usage['count'] > 0) {
                            $error_message = "Cannot delete category as it is being used by " . $usage['count'] . " notes.";
                        } else {
                            // Safe to delete
                            $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
                            $stmt->bind_param("i", $id);
                            if ($stmt->execute()) {
                                $success_message = "Category deleted successfully.";
                            } else {
                                $error_message = "Error deleting category.";
                            }
                        }
                    }
                } else {
                    $error_message = "Category not found.";
                }
            }
            break;
    }
}

// Get all categories grouped by type
$categories_query = "SELECT * FROM categories ORDER BY type, name";
$categories_result = $conn->query($categories_query);

$categories = ['branch' => [], 'semester' => [], 'subject' => []];
if ($categories_result) {
    while ($row = $categories_result->fetch_assoc()) {
        $categories[$row['type']][] = $row;
    }
}

// Get usage statistics for each category
function getCategoryUsage($conn, $type, $name) {
    $column = $type; // branch, semester, subject
    $query = "SELECT COUNT(*) as count FROM notes WHERE $column = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $name);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['count'];
}

include '../common/header.php';
?>

<div class="container mx-auto px-4 py-6 max-w-6xl">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold mb-2">Manage Categories</h1>
            <p class="text-gray-400">Manage branches, semesters, and subjects for better organization</p>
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

    <!-- Add New Category Form -->
    <div class="bg-dark-100 rounded-lg p-6 mb-8">
        <h2 class="text-xl font-semibold mb-4">Add New Category</h2>
        
        <form method="POST" class="space-y-4 md:space-y-0 md:flex md:items-end md:space-x-4">
            <input type="hidden" name="action" value="add">
            
            <div class="flex-1">
                <label class="block text-sm font-medium mb-2">Category Type</label>
                <select name="type" required class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Select Type</option>
                    <option value="branch">Branch</option>
                    <option value="semester">Semester</option>
                    <option value="subject">Subject</option>
                </select>
            </div>
            
            <div class="flex-2">
                <label class="block text-sm font-medium mb-2">Category Name</label>
                <input type="text" name="name" required 
                       class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                       placeholder="Enter category name">
            </div>
            
            <div>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 px-6 py-3 rounded-lg transition-colors whitespace-nowrap">
                    <i class="fas fa-plus mr-2"></i>Add Category
                </button>
            </div>
        </form>
    </div>

    <!-- Categories Grid -->
    <div class="grid gap-8 lg:grid-cols-3">
        <!-- Branches -->
        <div class="bg-dark-100 rounded-lg shadow-lg">
            <div class="p-6 border-b border-dark-300">
                <h3 class="text-lg font-semibold flex items-center">
                    <i class="fas fa-graduation-cap text-blue-400 mr-2"></i>
                    Branches (<?php echo count($categories['branch']); ?>)
                </h3>
            </div>
            <div class="p-6 max-h-96 overflow-y-auto">
                <?php if (!empty($categories['branch'])): ?>
                    <div class="space-y-3">
                        <?php foreach ($categories['branch'] as $branch): ?>
                            <?php $usage = getCategoryUsage($conn, 'branch', $branch['name']); ?>
                            <div class="bg-dark-200 rounded-lg p-3">
                                <div class="flex items-start justify-between mb-2">
                                    <div class="flex-1">
                                        <h4 class="font-medium"><?php echo htmlspecialchars($branch['name']); ?></h4>
                                        <p class="text-sm text-gray-400"><?php echo $usage; ?> notes</p>
                                    </div>
                                    <div class="flex space-x-1 ml-2">
                                        <button onclick="editCategory(<?php echo $branch['id']; ?>, '<?php echo htmlspecialchars($branch['name'], ENT_QUOTES); ?>')" 
                                                class="text-blue-400 hover:text-blue-300 text-sm">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($usage == 0): ?>
                                            <form method="POST" class="inline" onsubmit="return confirm('Delete this branch?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="category_id" value="<?php echo $branch['id']; ?>">
                                                <button type="submit" class="text-red-400 hover:text-red-300 text-sm">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-400 text-center py-4">No branches added yet</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Semesters -->
        <div class="bg-dark-100 rounded-lg shadow-lg">
            <div class="p-6 border-b border-dark-300">
                <h3 class="text-lg font-semibold flex items-center">
                    <i class="fas fa-calendar text-green-400 mr-2"></i>
                    Semesters (<?php echo count($categories['semester']); ?>)
                </h3>
            </div>
            <div class="p-6 max-h-96 overflow-y-auto">
                <?php if (!empty($categories['semester'])): ?>
                    <div class="space-y-3">
                        <?php foreach ($categories['semester'] as $semester): ?>
                            <?php $usage = getCategoryUsage($conn, 'semester', $semester['name']); ?>
                            <div class="bg-dark-200 rounded-lg p-3">
                                <div class="flex items-start justify-between mb-2">
                                    <div class="flex-1">
                                        <h4 class="font-medium"><?php echo htmlspecialchars($semester['name']); ?></h4>
                                        <p class="text-sm text-gray-400"><?php echo $usage; ?> notes</p>
                                    </div>
                                    <div class="flex space-x-1 ml-2">
                                        <button onclick="editCategory(<?php echo $semester['id']; ?>, '<?php echo htmlspecialchars($semester['name'], ENT_QUOTES); ?>')" 
                                                class="text-blue-400 hover:text-blue-300 text-sm">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($usage == 0): ?>
                                            <form method="POST" class="inline" onsubmit="return confirm('Delete this semester?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="category_id" value="<?php echo $semester['id']; ?>">
                                                <button type="submit" class="text-red-400 hover:text-red-300 text-sm">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-400 text-center py-4">No semesters added yet</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Subjects -->
        <div class="bg-dark-100 rounded-lg shadow-lg">
            <div class="p-6 border-b border-dark-300">
                <h3 class="text-lg font-semibold flex items-center">
                    <i class="fas fa-book text-purple-400 mr-2"></i>
                    Subjects (<?php echo count($categories['subject']); ?>)
                </h3>
            </div>
            <div class="p-6 max-h-96 overflow-y-auto">
                <?php if (!empty($categories['subject'])): ?>
                    <div class="space-y-3">
                        <?php foreach ($categories['subject'] as $subject): ?>
                            <?php $usage = getCategoryUsage($conn, 'subject', $subject['name']); ?>
                            <div class="bg-dark-200 rounded-lg p-3">
                                <div class="flex items-start justify-between mb-2">
                                    <div class="flex-1">
                                        <h4 class="font-medium"><?php echo htmlspecialchars($subject['name']); ?></h4>
                                        <p class="text-sm text-gray-400"><?php echo $usage; ?> notes</p>
                                    </div>
                                    <div class="flex space-x-1 ml-2">
                                        <button onclick="editCategory(<?php echo $subject['id']; ?>, '<?php echo htmlspecialchars($subject['name'], ENT_QUOTES); ?>')" 
                                                class="text-blue-400 hover:text-blue-300 text-sm">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($usage == 0): ?>
                                            <form method="POST" class="inline" onsubmit="return confirm('Delete this subject?')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="category_id" value="<?php echo $subject['id']; ?>">
                                                <button type="submit" class="text-red-400 hover:text-red-300 text-sm">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-400 text-center py-4">No subjects added yet</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Usage Guidelines -->
    <div class="bg-blue-600/10 border border-blue-600/20 rounded-lg p-6 mt-8">
        <h3 class="font-semibold text-blue-400 mb-3">
            <i class="fas fa-info-circle mr-2"></i>Category Management Guidelines
        </h3>
        <ul class="text-sm text-gray-300 space-y-2">
            <li>• <strong>Branches:</strong> Engineering disciplines (e.g., Computer Science Engineering, Mechanical Engineering)</li>
            <li>• <strong>Semesters:</strong> Academic terms (e.g., 1st Semester, 2nd Semester)</li>
            <li>• <strong>Subjects:</strong> Course subjects (e.g., Mathematics, Physics, Programming)</li>
            <li>• Categories currently in use by notes cannot be deleted</li>
            <li>• Use descriptive and consistent naming conventions</li>
            <li>• Avoid creating duplicate categories</li>
        </ul>
    </div>
</div>

<!-- Edit Category Modal -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-dark-100 rounded-lg p-6 w-full max-w-md mx-4">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold">Edit Category</h3>
            <button onclick="closeEditModal()" class="text-gray-400 hover:text-white">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form method="POST" id="editForm">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="category_id" id="editCategoryId">
            
            <div class="mb-4">
                <label class="block text-sm font-medium mb-2">Category Name</label>
                <input type="text" name="name" id="editCategoryName" required 
                       class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
            
            <div class="flex space-x-3">
                <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 py-2 rounded-lg transition-colors">
                    <i class="fas fa-save mr-1"></i>Save Changes
                </button>
                <button type="button" onclick="closeEditModal()" class="flex-1 bg-gray-600 hover:bg-gray-700 py-2 rounded-lg transition-colors">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function editCategory(id, name) {
        document.getElementById('editCategoryId').value = id;
        document.getElementById('editCategoryName').value = name;
        document.getElementById('editModal').classList.remove('hidden');
        document.getElementById('editCategoryName').focus();
    }
    
    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
    }
    
    // Close modal when clicking outside
    document.getElementById('editModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeEditModal();
        }
    });
    
    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeEditModal();
        }
    });
</script>

<?php include '../common/bottom.php'; ?>
