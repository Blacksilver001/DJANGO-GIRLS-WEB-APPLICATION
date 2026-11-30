<?php
// Core application metadata — direct continuation of Assignment 1 (DCOMP207 Final Project).
define('APP_NAME', 'Django Girls Sierra Leone');
define('APP_TAGLINE', 'Learn. Build. Connect.');
define('APP_SUBTITLE', 'Community & Organisation Management Platform');
define('STUDENT_NAME', 'Django Girls Sierra Leone');
define('PROGRAM_NAME', 'BSc in IT (Software and Hardware)');
define('SEMESTER_NAME', 'Semester 05');
define('STUDENT_ID', '');
define('ACADEMIC_YEAR', '2026');
define('MODULE_CODE', 'DCOMP207');
define('EXAMINER_NAME', 'Oluwatosin Babarinde Ayorinde');

// Paths & uploads
define('BASE_PATH', dirname(__DIR__));
define('AVATAR_UPLOAD_DIR', BASE_PATH . '/assets/uploads/avatars');
define('AVATAR_UPLOAD_WEB', 'assets/uploads/avatars');
define('MAX_AVATAR_BYTES', 2 * 1024 * 1024); // 2 MB

// Learning tracks used across registration, profiles, events, resources & personalization
define('LEARNING_TRACKS', [
    'Python & Django',
    'HTML & CSS',
    'UI/UX Design',
    'Databases & SQL',
    'JavaScript & APIs',
    'Career & Mentorship',
]);
