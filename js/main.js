// Main JavaScript file for EduClass

class EduClass {
    constructor() {
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.loadUserData();
    }

    setupEventListeners() {
        // Form submissions
        document.addEventListener('submit', this.handleFormSubmit.bind(this));
        
        // File uploads
        const fileInputs = document.querySelectorAll('input[type="file"]');
        fileInputs.forEach(input => {
            input.addEventListener('change', this.handleFileUpload.bind(this));
        });

        // Real-time notifications
        this.setupNotifications();
    }

    handleFormSubmit(event) {
        const form = event.target;
        const formData = new FormData(form);
        
        // Add loading state
        const submitButton = form.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.textContent = 'Processing...';
        }
    }

    handleFileUpload(event) {
        const file = event.target.files[0];
        if (file) {
            // Validate file size (max 10MB)
            if (file.size > 10 * 1024 * 1024) {
                alert('File size should not exceed 10MB');
                event.target.value = '';
                return;
            }

            // Show upload progress
            this.showUploadProgress(event.target);
        }
    }

    showUploadProgress(input) {
        const progressContainer = document.createElement('div');
        progressContainer.className = 'mt-2';
        progressContainer.innerHTML = `
            <div class="bg-gray-200 rounded-full h-2">
                <div class="bg-blue-600 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
            </div>
            <p class="text-sm text-gray-600 mt-1">Uploading...</p>
        `;
        input.parentNode.appendChild(progressContainer);
    }

    loadUserData() {
        // Check if user is logged in and load appropriate dashboard
        const userRole = localStorage.getItem('userRole');
        if (userRole && window.location.pathname.includes('dashboard')) {
            this.loadDashboardData(userRole);
        }
    }

    loadDashboardData(role) {
        if (role === 'teacher') {
            this.loadTeacherData();
        } else if (role === 'student') {
            this.loadStudentData();
        }
    }

    loadTeacherData() {
        // Load teacher's classes
        fetch('../api/get_teacher_classes.php')
            .then(response => response.json())
            .then(data => {
                this.renderTeacherClasses(data);
            })
            .catch(error => console.error('Error loading teacher data:', error));
    }

    loadStudentData() {
        // Load student's enrolled classes
        fetch('../api/get_student_classes.php')
            .then(response => response.json())
            .then(data => {
                this.renderStudentClasses(data);
            })
            .catch(error => console.error('Error loading student data:', error));
    }

    renderTeacherClasses(classes) {
        const container = document.getElementById('classes-container');
        if (!container) return;

        container.innerHTML = classes.map(cls => `
            <div class="border border-gray-200 rounded-lg p-4">
                <div class="flex justify-between items-start">
                    <div>
                        <h4 class="text-lg font-semibold text-gray-900">${cls.name}</h4>
                        <p class="text-gray-600">${cls.subject}</p>
                        <p class="text-sm text-gray-500">Class Code: ${cls.code}</p>
                        <p class="text-sm text-gray-500">${cls.student_count} students enrolled</p>
                    </div>
                    <div class="flex space-x-2">
                        <button onclick="editClass('${cls.id}')" 
                                class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                            Edit
                        </button>
                        <button onclick="deleteClass('${cls.id}')" 
                                class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700">
                            Delete
                        </button>
                    </div>
                </div>
            </div>
        `).join('');
    }

    renderStudentClasses(classes) {
        const container = document.getElementById('student-classes');
        if (!container) return;

        container.innerHTML = classes.map(cls => `
            <div class="border border-gray-200 rounded-lg p-4">
                <h4 class="text-lg font-semibold text-gray-900">${cls.name}</h4>
                <p class="text-gray-600">${cls.subject}</p>
                <p class="text-sm text-gray-500">Teacher: ${cls.teacher_name}</p>
                <div class="mt-2 flex space-x-2">
                    <a href="../classes/view.php?id=${cls.id}" 
                       class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">
                        View Class
                    </a>
                </div>
            </div>
        `).join('');
    }

    setupNotifications() {
        // Setup real-time notifications using WebSocket or polling
        if ('Notification' in window) {
            Notification.requestPermission();
        }

        // Poll for new notifications every 30 seconds
        setInterval(() => {
            this.checkForNotifications();
        }, 30000);
    }

    checkForNotifications() {
        fetch('../api/get_notifications.php')
            .then(response => response.json())
            .then(notifications => {
                notifications.forEach(notification => {
                    if (notification.unread) {
                        this.showNotification(notification);
                    }
                });
            })
            .catch(error => console.error('Error checking notifications:', error));
    }

    showNotification(notification) {
        if (Notification.permission === 'granted') {
            new Notification(notification.title, {
                body: notification.message,
                icon: '/favicon.ico'
            });
        }
    }
}

// Initialize the application
document.addEventListener('DOMContentLoaded', () => {
    new EduClass();
});

// Global functions for class management
function editClass(classId) {
    window.location.href = `../classes/edit.php?id=${classId}`;
}

function deleteClass(classId) {
    if (confirm('Are you sure you want to delete this class?')) {
        fetch('../api/delete_class.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ class_id: classId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error deleting class');
            }
        });
    }
}
