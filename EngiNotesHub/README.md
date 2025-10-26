# EngiNotesHub - Complete Web Application

## 🎉 Project Overview

**EngiNotesHub** is a fully functional, mobile-first web application for engineering students to share and access study notes. Built using only HTML, Tailwind CSS, JavaScript (for UI/UX), PHP, and MySQL - no external frameworks required.

## 📁 Project Structure

```
📁 EngiNotesHub/
├── 📁 admin/
│   ├── index.php         (Admin Dashboard)
│   ├── login.php         (Admin Login)
│   ├── manage_users.php  (User Management)
│   ├── manage_notes.php  (Notes Management)
│   ├── manage_categories.php (Categories Management)
│   ├── manage_reviews.php (Reviews Management)
│   └── logout.php        (Admin Logout)
├── 📁 common/
│   ├── config.php        (Database Configuration)
│   ├── header.php        (Common Header with Navigation)
│   └── bottom.php        (Common Footer with Bottom Navigation)
├── 📁 uploads/
│   └── 📁 notes/         (Uploaded note files storage)
├── index.php             (Homepage / Notes Listing)
├── login.php             (User Login/Signup)
├── upload.php            (Note Upload Form)
├── note_details.php      (Single Note View with Reviews/Comments)
├── profile.php           (User Profile with Uploads/Bookmarks)
├── search_results.php    (Search Results Page)
├── install.php           (Database Installation Script)
└── logout.php            (User Logout)
```

## ✨ Key Features

### 🔐 **User Authentication System**
- **Dual Form Login/Signup**: Single page with toggleable forms
- **Secure Password Hashing**: Using PHP's password_hash()
- **Session Management**: Proper session handling with security measures
- **Email Validation**: Server-side validation for all forms

### 📚 **Notes Management**
- **File Upload**: Support for PDF, DOCX, PPT, PPTX files (max 10MB)
- **Categorization**: Organized by Branch, Semester, and Subject
- **Search & Filter**: Advanced search with highlighted results
- **Download Tracking**: Automatic download count increment
- **Status Management**: Approved/Pending/Rejected note states

### ⭐ **Social Features**
- **Rating System**: 5-star rating with average calculations
- **Review System**: Written reviews with user management
- **Comment System**: Discussion threads on each note
- **Bookmark System**: Save notes for quick access
- **User Profiles**: Personal dashboard with uploads and bookmarks

### 🛠️ **Admin Panel**
- **Complete Dashboard**: Statistics, recent activity, system status
- **User Management**: View, suspend, activate, delete users
- **Note Moderation**: Approve, reject, delete notes
- **Category Management**: Manage branches, semesters, subjects
- **Review Monitoring**: Monitor and moderate user reviews

### 🎨 **Design & UX**
- **Dark Theme**: Modern dark UI with light mode toggle
- **Mobile-First**: Fully responsive design for all screen sizes
- **Tailwind CSS**: Clean, modern styling
- **Font Awesome**: Professional icons throughout
- **Interactive Elements**: Smooth transitions and hover effects

### 🔒 **Security Features**
- **SQL Injection Protection**: All queries use prepared statements
- **Input Sanitization**: All user inputs are properly sanitized
- **File Validation**: Strict file type and size validation
- **Access Control**: Proper authentication checks
- **Disabled Interactions**: Right-click, text selection, and zoom disabled

### 📱 **Mobile Experience**
- **Fixed Bottom Navigation**: Easy access to main features
- **Touch-Friendly**: Large buttons and touch targets
- **Responsive Grid**: Adaptive layouts for all devices
- **Mobile-Optimized Forms**: Easy to use on small screens

## 🚀 **Installation Instructions**

1. **Setup Requirements**:
   - PHP 7.4+ with MySQL support
   - MySQL 5.7+ or MariaDB
   - Web server (Apache/Nginx)

2. **Database Setup**:
   - Visit `/install.php` in your browser
   - Follow the installation wizard
   - Default admin credentials: `admin` / `admin123`

3. **Configuration**:
   - Database host: `127.0.0.1`
   - Username: `root`
   - Password: `root`
   - Database: `enginoteshub_db`

4. **File Permissions**:
   - Ensure `uploads/notes/` directory is writable
   - Set appropriate permissions for file uploads

## 🗃️ **Database Schema**

### Core Tables:
- **users**: User accounts with branch information
- **admin**: Administrator accounts
- **notes**: Uploaded notes with metadata
- **reviews**: Star ratings and written reviews
- **bookmarks**: User's saved notes
- **comments**: Discussion comments on notes
- **categories**: Organized branches, semesters, subjects

## 🎯 **Usage Scenarios**

### For Students:
1. **Registration**: Sign up with branch information
2. **Browse Notes**: Filter by branch, semester, subject
3. **Upload**: Share your own notes with the community
4. **Interact**: Rate, review, comment, and bookmark notes
5. **Organize**: Manage uploads and bookmarks in profile

### For Administrators:
1. **Monitor**: Dashboard with key statistics
2. **Moderate**: Review and approve user uploads
3. **Manage**: Handle user accounts and permissions
4. **Organize**: Maintain category structure
5. **Control**: Monitor reviews and community interactions

## 🔧 **Technical Highlights**

- **Pure PHP**: No frameworks - vanilla PHP with best practices
- **Prepared Statements**: SQL injection protection throughout
- **File Handling**: Secure upload system with validation
- **Search Engine**: Full-text search with result highlighting
- **Responsive Design**: Mobile-first approach with Tailwind CSS
- **Session Security**: Proper session management and cleanup
- **Error Handling**: Comprehensive error handling and user feedback

## 📋 **Default Categories**

### Branches:
- Computer Science Engineering (CSE)
- Mechanical Engineering (ME) 
- Electrical & Electronics Engineering (EEE)
- Electronics & Communication Engineering (ECE)
- Civil Engineering (CE)
- Chemical Engineering (ChE)
- Information Technology (IT)
- Aerospace Engineering (AE)

### Subjects:
- Mathematics, Physics, Chemistry
- Programming, Data Structures, Algorithms  
- Database Management, Operating Systems
- Computer Networks, Software Engineering
- Machine Learning, Artificial Intelligence
- And many more engineering subjects

## 🎨 **UI/UX Features**

- **Dark Theme**: Eye-friendly dark interface
- **Theme Toggle**: Switch between light and dark modes
- **Smooth Animations**: CSS transitions for better UX
- **Loading States**: Visual feedback for user actions
- **Toast Notifications**: Success/error message system
- **Modal Dialogs**: Clean popup interfaces
- **Progressive Enhancement**: Works without JavaScript for core features

## 🌟 **Community Features**

- **Rating Aggregation**: Average ratings displayed prominently
- **Review Threads**: Organized discussion system
- **User Recognition**: Uploader attribution and statistics
- **Content Discovery**: Advanced search and filtering
- **Quality Control**: Admin moderation system

---

**EngiNotesHub** is a complete, production-ready web application that demonstrates modern web development practices while maintaining simplicity and accessibility. It's designed to be easily deployable and maintainable, making it perfect for educational institutions or student communities.
