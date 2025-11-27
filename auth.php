<?php
// Centralized authentication and authorization handler
// This file should be included at the top of protected pages.
// It checks if the user is logged in; if not, it redirects to login.
// It also enforces per-page access control based on user type.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Define pages accessible to students
$allowed_for_student = ['view_student.php', 'dashboard.php', 'add_internship.php', 'add_job.php', 'add_skill.php'];

// Enforce access control for student users
if ($_SESSION['user_type'] == 'student' && !in_array(basename($_SERVER['PHP_SELF']), $allowed_for_student)) {
    echo "Access denied!";
    exit;
}
?>
