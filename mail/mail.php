<?php
// Load Composer's autoloader
require_once '../config/database.php';
require __DIR__ . '/../vendor/autoload.php';


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

// try {
//     //Server settings
//     $mail->isSMTP();                                           
//     $mail->Host       = 'smtp.gmail.com';                     
//     $mail->SMTPAuth   = true;                                  
//     $mail->Username   = 'announcement.educlass@gmail.com';               
//     $mail->Password   = 'vtwdxqvllmidccvs';                  
//     $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;       
//     $mail->Port       = 587;                                   

//     //Recipients
//     $mail->setFrom('announcement.educlass@gmail.com', 'EduClass');
//     $mail->addAddress('23bmiit052@gmail.com', 'Span');    

//     //Content
//     $mail->isHTML(true);                                       
//     $mail->Subject = 'Welcome to EduClass – Your Learning Journey Begins';

// $mail->Body = "
//     <div style='font-family: Arial, sans-serif; color: #333; line-height: 1.5;'>
//         <h1 style='color: #2f74ff;'>Welcome, " . htmlspecialchars($name) . "!</h1>
//         <p>Thank you for joining <strong>EduClass</strong>, your premier platform for online education and collaboration with expert educators.</p>
//         <p>We're excited to have you as part of our learning community. Here are a few things to get you started:</p>
//         <ul>
//             <li>Browse and enroll in courses tailored to your interests and career goals.</li>
//             <li>Access assignments, materials, and announcements in one convenient place.</li>
//             <li>Track your progress and get feedback directly from your instructors.</li>
//         </ul>
//         <p>To log in to your account:<br>
//         <strong>URL:</strong> <a href='https://yourdomain.com/login.php'>https://yourdomain.com/login.php</a></p>
//         <p>If you have any questions or need assistance, our support team is here to help. Simply reply to this email or visit our <a href='https://yourdomain.com/contact.php'>Contact Us</a> page.</p>
//         <p>Happy learning!<br>The EduClass Team</p>
//         <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;' />
//         <p style='font-size: 12px; color: #888;'>This email was sent to " . htmlspecialchars($email) . ". If you did not register for EduClass, please ignore this message.</p>
//     </div>
// ";

// $mail->AltBody = "Welcome, $name!\n\nThank you for joining EduClass, your premier platform for online education and collaboration with expert educators.\n\n"
//     . "Get started by browsing courses, accessing assignments, and tracking your progress.\n\n"
//     . "Login at: https://yourdomain.com/login.php\n\n"
//     . "If you need help, contact support at https://yourdomain.com/contact.php\n\n"
//     . "Happy learning!\nEduClass Team\n\n"
//     . "If you did not register for EduClass, please ignore this email.";


//     $mail->send();
//     echo 'Message has been sent successfully';
// } catch (Exception $e) {
//     echo "Message could not be sent. PHPMailer Error: {$mail->ErrorInfo}";
// }
try {
    // // Insert assignment
    // $stmt = $pdo->prepare("INSERT INTO assignments (class_id, title, description, deadline, max_points) VALUES (?, ?, ?, ?, ?)");
    // $stmt->execute([$class_id, $title, $description, $deadline, $max_points]);
    // $assignment_id = $pdo->lastInsertId();

    // Fetch students in the class to notify
    $class_id = 7;
    $stmt = $pdo->prepare("
        SELECT u.email, u.name
        FROM users u
        JOIN enrollments e ON u.id = e.student_id
        WHERE e.class_id = ?
    ");
    $stmt->execute([$class_id]);
    $students = $stmt->fetchAll();

    // Prepare PHPMailer
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.example.com';  
    $mail->SMTPAuth = true;
    $mail->Username = 'announcement.educlass@gmail.com';  
    $mail->Password = 'vtwdxqvllmidccvs';      
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->setFrom('announcement.educlass@gmail.com', 'EduClass');
    $mail->Subject = "New Assignment Posted: $title";
    $mail->isHTML(true);

    // Email body template
    $body_template = "
        <h1>New Assignment Posted</h1>
        <p>Dear %s,</p>
        <p>A new assignment titled <strong>%s</strong> has been posted for your class.</p>
        <p>Description: %s</p>
        <p>Deadline: %s</p>
        <p>Maximum Points: %s</p>
        <p>Please check your EduClass portal for more details and submit before the deadline.</p>
        <p>Best regards,<br>EduClass Team</p>
    ";

    // Send emails to each student
    foreach ($students as $student) {
        try {
            $mail->clearAddresses();
            $mail->addAddress($student['email'], $student['name']);
            $mail->Body = sprintf(
                $body_template,
                htmlspecialchars($student['name']),
                htmlspecialchars($title),
                nl2br(htmlspecialchars($description)),
                date('M j, Y g:i A', strtotime($deadline)),
                htmlspecialchars($max_points)
            );
            $mail->AltBody = "Dear {$student['name']},\n\nA new assignment '{$title}' has been posted for your class.\nDescription: {$description}\nDeadline: {$deadline}\nMax Points: {$max_points}\n\nPlease check your EduClass portal.\n\nBest regards,\nEduClass Team";

            $mail->send();
        } catch (Exception $e) {
            error_log("Failed to send assignment notification to {$student['email']}: " . $mail->ErrorInfo);
            // Continue sending to other students despite error
        }
    }
 echo 'Notifications sent successfully';
    exit;

} catch (PDOException $e) {
    header('Location: create.php?error=db');
    exit;
}
?>