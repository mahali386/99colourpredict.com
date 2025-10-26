<?php
require_once 'common/config.php';
$page_title = "Upload Notes - EngiNotesHub";

// Redirect if not logged in
if (!is_logged_in()) {
    redirect('login.php');
}

$error_message = '';
$success_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitize_input($_POST['title']);
    $description = sanitize_input($_POST['description']);
    $branch = sanitize_input($_POST['branch']);
    $semester = sanitize_input($_POST['semester']);
    $subject = sanitize_input($_POST['subject']);
    $tags = sanitize_input($_POST['tags']);
    
    // Validate required fields
    if (empty($title) || empty($branch) || empty($semester) || empty($subject)) {
        $error_message = "Please fill in all required fields.";
    } elseif (!isset($_FILES['note_file']) || $_FILES['note_file']['error'] !== UPLOAD_ERR_OK) {
        $error_message = "Please select a file to upload.";
    } else {
        $file = $_FILES['note_file'];
        $file_size = $file['size'];
        $file_tmp = $file['tmp_name'];
        $file_type = $file['type'];
        $original_name = $file['name'];
        
        // Validate file size (10MB max)
        if ($file_size > MAX_FILE_SIZE) {
            $error_message = "File size must be less than 10MB.";
        } elseif (!validate_file_type($file_type)) {
            $error_message = "Only PDF, DOCX, PPT, and PPTX files are allowed.";
        } else {
            // Generate unique filename
            $file_extension = get_file_extension($file_type);
            $new_filename = time() . '_' . uniqid() . $file_extension;
            $upload_path = UPLOAD_PATH . $new_filename;
            
            // Create upload directory if it doesn't exist
            if (!is_dir(UPLOAD_PATH)) {
                mkdir(UPLOAD_PATH, 0755, true);
            }
            
            // Move uploaded file
            if (move_uploaded_file($file_tmp, $upload_path)) {
                // Insert into database
                $stmt = $conn->prepare("INSERT INTO notes (user_id, title, description, file_path, file_type, branch, semester, subject, tags) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issssssss", $_SESSION['user_id'], $title, $description, $upload_path, $file_type, $branch, $semester, $subject, $tags);
                
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = "Your note has been uploaded successfully!";
                    redirect('profile.php');
                } else {
                    $error_message = "Error saving note information. Please try again.";
                    // Delete uploaded file if database insert fails
                    unlink($upload_path);
                }
            } else {
                $error_message = "Error uploading file. Please try again.";
            }
        }
    }
}

// Get categories for dropdowns
$branches_result = $conn->query("SELECT name FROM categories WHERE type = 'branch' ORDER BY name");
$semesters_result = $conn->query("SELECT name FROM categories WHERE type = 'semester' ORDER BY name");
$subjects_result = $conn->query("SELECT name FROM categories WHERE type = 'subject' ORDER BY name");

include 'common/header.php';
?>

<div class="container mx-auto px-4 py-6 max-w-2xl">
    <div class="bg-dark-100 rounded-lg shadow-lg p-6">
        <!-- Header -->
        <div class="text-center mb-6">
            <i class="fas fa-cloud-upload-alt text-5xl text-blue-400 mb-4"></i>
            <h1 class="text-2xl font-bold mb-2">Upload Your Notes</h1>
            <p class="text-gray-400">Share your knowledge with the engineering community</p>
        </div>

        <!-- Error/Success Messages -->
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

        <!-- Upload Form -->
        <form method="POST" enctype="multipart/form-data" class="space-y-6">
            <!-- Title -->
            <div>
                <label class="block text-sm font-medium mb-2">
                    Note Title <span class="text-red-400">*</span>
                </label>
                <input type="text" name="title" required maxlength="200"
                       class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                       placeholder="Enter a descriptive title for your notes"
                       value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
            </div>

            <!-- Description -->
            <div>
                <label class="block text-sm font-medium mb-2">Description</label>
                <textarea name="description" rows="4" maxlength="1000"
                          class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                          placeholder="Provide a brief description of the content, topics covered, etc."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                <p class="text-xs text-gray-500 mt-1">Optional - Max 1000 characters</p>
            </div>

            <!-- File Upload -->
            <div>
                <label class="block text-sm font-medium mb-2">
                    Upload File <span class="text-red-400">*</span>
                </label>
                <div class="relative">
                    <input type="file" name="note_file" required 
                           accept=".pdf,.docx,.ppt,.pptx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-powerpoint,application/vnd.openxmlformats-officedocument.presentationml.presentation"
                           class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-600 file:text-white hover:file:bg-blue-700">
                </div>
                <p class="text-xs text-gray-500 mt-1">Supported formats: PDF, DOCX, PPT, PPTX (Max 10MB)</p>
            </div>

            <!-- Academic Info Row -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Branch -->
                <div>
                    <label class="block text-sm font-medium mb-2">
                        Branch <span class="text-red-400">*</span>
                    </label>
                    <select name="branch" required 
                            class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Select Branch</option>
                        <?php while ($branch = $branches_result->fetch_assoc()): ?>
                            <option value="<?php echo htmlspecialchars($branch['name']); ?>"
                                    <?php echo (isset($_POST['branch']) && $_POST['branch'] === $branch['name']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($branch['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Semester -->
                <div>
                    <label class="block text-sm font-medium mb-2">
                        Semester <span class="text-red-400">*</span>
                    </label>
                    <select name="semester" required 
                            class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Select Semester</option>
                        <?php while ($semester = $semesters_result->fetch_assoc()): ?>
                            <option value="<?php echo htmlspecialchars($semester['name']); ?>"
                                    <?php echo (isset($_POST['semester']) && $_POST['semester'] === $semester['name']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($semester['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Subject -->
                <div>
                    <label class="block text-sm font-medium mb-2">
                        Subject <span class="text-red-400">*</span>
                    </label>
                    <select name="subject" required 
                            class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Select Subject</option>
                        <?php while ($subject = $subjects_result->fetch_assoc()): ?>
                            <option value="<?php echo htmlspecialchars($subject['name']); ?>"
                                    <?php echo (isset($_POST['subject']) && $_POST['subject'] === $subject['name']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($subject['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>

            <!-- Tags -->
            <div>
                <label class="block text-sm font-medium mb-2">Tags</label>
                <input type="text" name="tags" maxlength="500"
                       class="w-full bg-dark-300 border border-dark-400 rounded-lg px-4 py-3 focus:outline-none focus:ring-2 focus:ring-blue-500"
                       placeholder="Enter tags separated by commas (e.g., calculus, derivatives, limits)"
                       value="<?php echo isset($_POST['tags']) ? htmlspecialchars($_POST['tags']) : ''; ?>">
                <p class="text-xs text-gray-500 mt-1">Optional - Helps others find your notes more easily</p>
            </div>

            <!-- Upload Guidelines -->
            <div class="bg-blue-600/10 border border-blue-600/20 rounded-lg p-4">
                <h3 class="font-semibold text-blue-400 mb-2">
                    <i class="fas fa-info-circle mr-2"></i>Upload Guidelines
                </h3>
                <ul class="text-sm text-gray-300 space-y-1">
                    <li>• Make sure your notes are clear and readable</li>
                    <li>• Use descriptive titles and proper categorization</li>
                    <li>• Only upload your own original content or content you have permission to share</li>
                    <li>• Ensure the content is appropriate for educational purposes</li>
                    <li>• File size should not exceed 10MB</li>
                </ul>
            </div>

            <!-- Action Buttons -->
            <div class="flex space-x-4">
                <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white py-3 px-6 rounded-lg font-semibold transition-colors">
                    <i class="fas fa-cloud-upload-alt mr-2"></i>Upload Notes
                </button>
                <a href="profile.php" class="flex-1 bg-gray-600 hover:bg-gray-700 text-white py-3 px-6 rounded-lg font-semibold transition-colors text-center">
                    <i class="fas fa-times mr-2"></i>Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
    // File upload preview
    document.querySelector('input[type="file"]').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const fileSize = (file.size / 1024 / 1024).toFixed(2); // Convert to MB
            const maxSize = <?php echo MAX_FILE_SIZE / 1024 / 1024; ?>; // Max size in MB
            
            if (fileSize > maxSize) {
                alert(`File size (${fileSize}MB) exceeds the maximum allowed size of ${maxSize}MB.`);
                e.target.value = '';
                return;
            }
            
            // Show file info
            const fileInfo = document.getElementById('file-info');
            if (!fileInfo) {
                const infoDiv = document.createElement('div');
                infoDiv.id = 'file-info';
                infoDiv.className = 'mt-2 p-2 bg-green-600/10 border border-green-600/20 rounded text-sm text-green-400';
                infoDiv.innerHTML = `<i class="fas fa-check mr-2"></i>Selected: ${file.name} (${fileSize}MB)`;
                e.target.parentNode.appendChild(infoDiv);
            } else {
                fileInfo.innerHTML = `<i class="fas fa-check mr-2"></i>Selected: ${file.name} (${fileSize}MB)`;
            }
        }
    });
    
    // Form validation
    document.querySelector('form').addEventListener('submit', function(e) {
        const fileInput = document.querySelector('input[type="file"]');
        if (!fileInput.files[0]) {
            alert('Please select a file to upload.');
            e.preventDefault();
            return;
        }
        
        const title = document.querySelector('input[name="title"]').value.trim();
        if (title.length < 5) {
            alert('Please provide a more descriptive title (at least 5 characters).');
            e.preventDefault();
            return;
        }
    });
</script>

<?php include 'common/bottom.php'; ?>
