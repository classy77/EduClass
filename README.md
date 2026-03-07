

A comprehensive web-based classroom management platform designed for educational institutions to streamline teaching and learning processes. Built with PHP, MySQL, and modern web technologies.

[![PHP Version](https://img.shields.io/badge/PHP-8.0%2B-blue)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-orange)](https://www.mysql.com/)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

## 📋 Overview

EduClass is a full-featured Learning Management System (LMS) that enables teachers to manage classes, share study materials, create assignments, post announcements, and track student progress. Students can join classes, access resources, submit assignments, and stay updated with class activities.

## ✨ Key Features

### 👨‍🏫 For Teachers
- **Class Management**: Create and manage multiple classes with unique class codes
- **Materials Upload**: Share study materials (PDF, DOC, PPT, images) with students
- **Announcements System**: Post important updates with priority levels (high, medium, low)
- **Assignment Management**: Create assignments, set deadlines, and grade submissions
- **Student Tracking**: Monitor student enrollments and assignment submissions
- **CIE Data Management**: Upload and manage Continuous Internal Evaluation data

### 👨‍🎓 For Students
- **Easy Class Enrollment**: Join classes using unique class codes
- **Resource Access**: Download study materials from enrolled classes
- **Assignment Submission**: Submit assignments before deadlines
- **Real-time Notifications**: Stay updated with announcements and new materials
- **Dashboard Overview**: View pending assignments and recent announcements

### 🔐 Authentication & Security
- **Dual Role System**: Separate dashboards for teachers and students
- **Google OAuth Integration**: Quick login with Google accounts
- **Secure File Handling**: Controlled file uploads with validation
- **Session Management**: Secure authentication and authorization

## 🛠️ Technology Stack

- **Backend**: PHP 8.0+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript
- **CSS Framework**: Tailwind CSS
- **Authentication**: Google OAuth 2.0 (via Composer packages)
- **Package Manager**: Composer
- **Server**: Apache (XAMPP/WAMP/LAMP)

## 📁 Project Structure
EduClass/
├── announcements/      # Announcements module
│   ├── create.php
│   ├── list.php
│   ├── student_list.php
│   └── assets/
├── assignments/        # Assignment management
│   ├── create.php
│   ├── submit.php
│   ├── submissions.php
│   └── grade.php
├── auth/               # Authentication
│   ├── login_process.php
│   ├── register_process.php
│   ├── google-login.php
│   └── logout_process.php
├── classes/            # Class management
│   ├── create.php
│   ├── join.php
│   ├── list.php
│   └── view.php
├── config/             # Configuration files
│   └── database.php
├── dashboard/          # User dashboards
│   ├── teacher.php
│   └── student.php
├── materials/          # Study materials module
│   ├── upload.php
│   ├── list.php
│   ├── student_list.php
│   └── download.php
├── uploads/            # File storage
│   ├── materials/
│   └── assignments/
├── css/                # Stylesheets
├── js/                 # JavaScript files
├── vendor/             # Composer dependencies
├── index.php           # Landing page
├── login.php           # Login page
├── register.php        # Registration page
└── composer.json       # Composer dependencies

## 🚀 Installation & Setup

### Prerequisites
- PHP 8.0 or higher
- MySQL 5.7 or higher
- Apache web server
- Composer
- Git (optional)

### Step 1: Clone the Repositorygit clone https://github.com/classy77/EduClass.git
cd EduClass
### Step 2: Install Dependenciescomposer install
### Step 3: Database Setup
1. Create a new database named `educlass`
2. Import the database schema:-- Create users table
CREATE TABLE users (
id INT AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(255) NOT NULL,
email VARCHAR(255) UNIQUE NOT NULL,
password VARCHAR(255) NOT NULL,
role ENUM('teacher', 'student') NOT NULL,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);-- Create classes table
CREATE TABLE classes (
id INT AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(255) NOT NULL,
subject VARCHAR(255),
description TEXT,
code VARCHAR(10) UNIQUE NOT NULL,
teacher_id INT NOT NULL,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY (teacher_id) REFERENCES users(id)
);-- Create enrollments table
CREATE TABLE enrollments (
id INT AUTO_INCREMENT PRIMARY KEY,
student_id INT NOT NULL,
class_id INT NOT NULL,
joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
UNIQUE KEY unique_enrollment (student_id, class_id),
FOREIGN KEY (student_id) REFERENCES users(id),
FOREIGN KEY (class_id) REFERENCES classes(id)
);-- Create materials table
CREATE TABLE materials (
id INT AUTO_INCREMENT PRIMARY KEY,
class_id INT NOT NULL,
title VARCHAR(255) NOT NULL,
description TEXT,
filename VARCHAR(255) NOT NULL,
file_path VARCHAR(500) NOT NULL,
uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);-- Create announcements table
CREATE TABLE announcements (
id INT AUTO_INCREMENT PRIMARY KEY,
class_id INT NOT NULL,
title VARCHAR(255) NOT NULL,
content TEXT NOT NULL,
priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);-- Create assignments table
CREATE TABLE assignments (
id INT AUTO_INCREMENT PRIMARY KEY,
class_id INT NOT NULL,
title VARCHAR(255) NOT NULL,
description TEXT,
deadline DATETIME NOT NULL,
total_marks INT DEFAULT 100,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);-- Create submissions table
CREATE TABLE submissions (
id INT AUTO_INCREMENT PRIMARY KEY,
assignment_id INT NOT NULL,
student_id INT NOT NULL,
file_path VARCHAR(500),
submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
marks INT,
feedback TEXT,
FOREIGN KEY (assignment_id) REFERENCES assignments(id),
FOREIGN KEY (student_id) REFERENCES users(id)
);
### Step 4: Configure Database Connection
Edit `config/database.php`:
### Step 5: Setup Google OAuth (Optional)
1. Go to [Google Cloud Console](https://console.developers.google.com/)
2. Create OAuth 2.0 credentials
3. Set authorized redirect URI: `http://localhost/EduClass/auth/google-callback.php`
4. Add credentials to your configuration

### Step 6: Create Required Foldersmkdir -p uploads/materials
mkdir -p uploads/assignments
chmod 755 uploads/materials uploads/assignments
### Step 7: Start the Application
1. Start Apache and MySQL in XAMPP/WAMP
2. Open browser: `http://localhost/EduClass`
3. Register as a teacher or student
4. Start using EduClass!

## 📸 Screenshots

### Teacher Dashboard
![Teacher Dashboard](https://drive.google.com/file/d/1r8Q7ebhvVPrirzeCIHXi8K68awPoOX5i/view?usp=drivesdk)

### Student Dashboard
![Student Dashboard](https://drive.google.com/file/d/1cRtfrPVCTGSju_gi7vzZ68jwX8b7VxK1/view?usp=drivesdk)

### Materials Upload
![Materials Upload](https://drive.google.com/file/d/1XdSeCV_MeKBq4cKTQutmVzJ8iwEU1D5P/view?usp=drivesdk)

## 🎯 Use Cases

- **Schools & Colleges**: Manage multiple classes and subjects
- **Coaching Centers**: Organize students and distribute study materials
- **Online Learning**: Remote teaching and assignment management
- **Corporate Training**: Employee training and progress tracking

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 📝 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 👥 Authors

- Smit Panchal - *Initial work* - [classy77](https://github.com/classy77)

## 🙏 Acknowledgments

- Built as a college project for UKA Tarsadia University
- Inspired by modern LMS platforms like Google Classroom and Moodle
- Special thanks to the PHP and open-source community

## 📧 Contact

For questions or suggestions, please open an issue or contact:
- Email: classy.span@gamil.com
- GitHub: [@classy77](https://github.com/classy77)

## 🔮 Future Enhancements

- [ ] Video conferencing integration
- [ ] Mobile app (React Native)
- [ ] Quiz/Test module with auto-grading
- [ ] Discussion forums
- [ ] Calendar integration
- [ ] Email notifications
- [ ] Multi-language support
- [ ] Advanced analytics and reports

---

⭐ Star this repository if you find it helpful!3. Short Repository Topics (Add in GitHub Settings)classroom-management
learning-management-system
education
php
mysql
tailwind-css
google-oauth
student-management
assignment-tracking
online-learning4. About Section (One-liner)Modern classroom management system for educational institutions with materials sharing, assignments, announcements, and Google OAuth integrationThis comprehensive documentation will make your GitHub repository professional and easy for others to understand and contribute to! 📚✨
