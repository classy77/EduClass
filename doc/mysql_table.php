<!DOCTYPE html>
<!--
Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/EmptyPHPWebPage.php to edit this template
-->
<html>
    <head>
        <meta charset="UTF-8">
        <title></title>
    </head>
    <body>
        user tabel:
        CREATE TABLE users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(128),
        email VARCHAR(128) UNIQUE,
        password VARCHAR(255),
        role ENUM('teacher','student'),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        classes table:

        CREATE TABLE classes (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(128),
        subject VARCHAR(128),
        description TEXT,
        teacher_id INT UNSIGNED,
        code VARCHAR(16) UNIQUE,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (teacher_id) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


        enrollment table:

        CREATE TABLE enrollments (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        student_id INT UNSIGNED,
        class_id INT UNSIGNED,
        joined_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES users(id),
        FOREIGN KEY (class_id) REFERENCES classes(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;



        assinment table

        CREATE TABLE assignments (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        class_id INT UNSIGNED,
        title VARCHAR(255),
        description TEXT,
        deadline DATETIME,
        max_points INT DEFAULT 100,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (class_id) REFERENCES classes(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;





        Announcements table

        CREATE TABLE announcements (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        class_id INT UNSIGNED,
        title VARCHAR(255),
        content TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (class_id) REFERENCES classes(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;






        <?php
        // put your code here
        ?>
    </body>
</html>
