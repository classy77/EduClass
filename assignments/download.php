<?php
session_start();
require_once '../config/database.php';

// Only logged-in users can download files
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$submission_id = $_GET['id'] ?? '';
if (empty($submission_id)) {
    die('Invalid submission ID.');
}

// Get submission details and verify access
$stmt = $pdo->prepare("
    SELECT s.file_path, s.student_id, a.title as assignment_title, 
           c.teacher_id, u.name as student_name
    FROM submissions s
    JOIN assignments a ON s.assignment_id = a.id
    JOIN classes c ON a.class_id = c.id
    JOIN users u ON s.student_id = u.id
    WHERE s.id = ?
");
$stmt->execute([$submission_id]);
$submission = $stmt->fetch();

if (!$submission) {
    die('Submission not found.');
}

// Check if user has permission to download
$has_access = false;
if ($_SESSION['role'] === 'teacher' && $submission['teacher_id'] == $_SESSION['user_id']) {
    $has_access = true; // Teacher can download submissions from their assignments
} elseif ($_SESSION['role'] === 'student' && $submission['student_id'] == $_SESSION['user_id']) {
    $has_access = true; // Student can download their own submissions
}

if (!$has_access) {
    die('Access denied. You do not have permission to download this file.');
}

// Build file path
$file_path = '../uploads/assignments/' . $submission['file_path'];

// Check if file exists
if (!file_exists($file_path)) {
    die('File not found on server.');
}

// Get file info
$file_info = pathinfo($file_path);
$file_size = filesize($file_path);
$file_extension = strtolower($file_info['extension']);

// Set content type based on file extension
$content_types = [
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'txt' => 'text/plain',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'zip' => 'application/zip'
];

$content_type = $content_types[$file_extension] ?? 'application/octet-stream';

// Generate a safe filename for download
$safe_filename = $submission['student_name'] . '_' . $submission['assignment_title'] . '.' . $file_extension;
$safe_filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $safe_filename);

// Set headers for file download
header('Content-Type: ' . $content_type);
header('Content-Disposition: attachment; filename="' . $safe_filename . '"');
header('Content-Length: ' . $file_size);
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Clear output buffer and send file
if (ob_get_level()) {
    ob_end_clean();
}

// Read and output file in chunks to handle large files
$chunk_size = 8192;
$handle = fopen($file_path, 'rb');

if ($handle) {
    while (!feof($handle)) {
        $chunk = fread($handle, $chunk_size);
        echo $chunk;
        if (ob_get_level()) {
            ob_flush();
        }
        flush();
    }
    fclose($handle);
} else {
    die('Error reading file.');
}

exit;
?>
