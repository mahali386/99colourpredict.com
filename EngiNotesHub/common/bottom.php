    <!-- Bottom Navigation (Only for user panel) -->
    <?php if (!is_admin_logged_in() && !strpos($_SERVER['REQUEST_URI'], 'admin/')): ?>
    <nav class="fixed bottom-0 left-0 right-0 bg-dark-100 border-t border-dark-300 z-50">
        <div class="flex justify-around py-2">
            <a href="index.php" class="flex flex-col items-center p-2 text-center <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'text-blue-400' : 'text-gray-400'; ?> hover:text-blue-400 transition-colors">
                <i class="fas fa-home text-xl mb-1"></i>
                <span class="text-xs">Home</span>
            </a>
            
            <?php if (is_logged_in()): ?>
                <a href="upload.php" class="flex flex-col items-center p-2 text-center <?php echo basename($_SERVER['PHP_SELF']) == 'upload.php' ? 'text-blue-400' : 'text-gray-400'; ?> hover:text-blue-400 transition-colors">
                    <i class="fas fa-cloud-upload-alt text-xl mb-1"></i>
                    <span class="text-xs">Upload</span>
                </a>
                
                <a href="profile.php" class="flex flex-col items-center p-2 text-center <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'text-blue-400' : 'text-gray-400'; ?> hover:text-blue-400 transition-colors">
                    <i class="fas fa-bookmark text-xl mb-1"></i>
                    <span class="text-xs">Bookmarks</span>
                </a>
                
                <a href="profile.php" class="flex flex-col items-center p-2 text-center <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'text-blue-400' : 'text-gray-400'; ?> hover:text-blue-400 transition-colors">
                    <i class="fas fa-user text-xl mb-1"></i>
                    <span class="text-xs">Profile</span>
                </a>
            <?php else: ?>
                <a href="login.php" class="flex flex-col items-center p-2 text-center text-gray-400 hover:text-blue-400 transition-colors">
                    <i class="fas fa-sign-in-alt text-xl mb-1"></i>
                    <span class="text-xs">Login</span>
                </a>
                
                <div class="flex flex-col items-center p-2 text-center text-gray-600">
                    <i class="fas fa-lock text-xl mb-1"></i>
                    <span class="text-xs">Upload</span>
                </div>
                
                <div class="flex flex-col items-center p-2 text-center text-gray-600">
                    <i class="fas fa-lock text-xl mb-1"></i>
                    <span class="text-xs">Profile</span>
                </div>
            <?php endif; ?>
        </div>
    </nav>
    
    <!-- Bottom padding to account for fixed navigation -->
    <div class="h-20"></div>
    <?php endif; ?>

    <!-- Toast notifications (if any) -->
    <?php if (isset($_SESSION['success_message'])): ?>
        <div id="success-toast" class="fixed top-20 right-4 bg-green-600 text-white px-4 py-3 rounded-lg shadow-lg z-50">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                <?php echo $_SESSION['success_message']; ?>
            </div>
        </div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error_message'])): ?>
        <div id="error-toast" class="fixed top-20 right-4 bg-red-600 text-white px-4 py-3 rounded-lg shadow-lg z-50">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <?php echo $_SESSION['error_message']; ?>
            </div>
        </div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>

    <script>
        // Auto-hide toast notifications
        setTimeout(function() {
            const successToast = document.getElementById('success-toast');
            const errorToast = document.getElementById('error-toast');
            
            if (successToast) {
                successToast.style.opacity = '0';
                setTimeout(() => successToast.remove(), 300);
            }
            
            if (errorToast) {
                errorToast.style.opacity = '0';
                setTimeout(() => errorToast.remove(), 300);
            }
        }, 3000);
    </script>
</body>
</html>
