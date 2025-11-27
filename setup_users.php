<?php
// Prevent accidental execution via the browser
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "This script can only be run from the command line.";
    exit;
}

// Generate bcrypt passwords
$admin_pass = password_hash('admin123', PASSWORD_BCRYPT);
$student_pass = password_hash('student123', PASSWORD_BCRYPT);

echo "Admin password hash: " . $admin_pass . "\n";
echo "Student password hash: " . $student_pass . "\n";

// Now insert them
$conn = new mysqli("localhost", "root", "", "career_tracker");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Clear existing users first
$conn->query("DELETE FROM users");

// Insert admin user
$stmt = $conn->prepare("INSERT INTO users (username, password, user_type, student_id) VALUES (?, ?, ?, NULL)");
$stmt->bind_param("sss", $username, $password, $usertype);
$username = "admin";
$password = $admin_pass;
$usertype = "admin";
$stmt->execute();
echo "Inserted admin user\n";

// Insert student user linked to student ID 4
$stmt = $conn->prepare("INSERT INTO users (username, password, user_type, student_id) VALUES (?, ?, ?, ?)");
$stmt->bind_param("sssi", $username, $password, $usertype, $student_id);
$username = "student";
$password = $student_pass;
$usertype = "student";
$student_id = 4;
$stmt->execute();
echo "Inserted student user linked to student ID 4\n";

echo "\nLogin credentials:\n";
echo "Admin: username=admin, password=admin123\n";
echo "Student: username=student, password=student123\n";

$conn->close();
?>
