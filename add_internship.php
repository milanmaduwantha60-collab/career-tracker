<?php include 'auth.php'; ?>
<?php include 'db.php'; ?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Add Internship</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'header.php'; ?>

<div class="container">
<h2>Add Internship for a Student</h2>

<?php
$message = "";

// For students, use their own student_id; for admins, allow selection
$is_student = ($_SESSION['user_type'] == 'student');
$student_id = null;

if ($is_student) {
    $student_id = $_SESSION['student_id'];
    $student_stmt = $conn->prepare("SELECT name FROM students WHERE student_id = ?");
    $student_stmt->bind_param("i", $student_id);
    $student_stmt->execute();
    $student_info = $student_stmt->get_result()->fetch_assoc();
    $student_stmt->close();
} else {
    $students_result = $conn->query("SELECT student_id, name FROM students");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($is_student) {
        $student_id = $_SESSION['student_id'];
    } else {
        $student_id = $_POST['student_id'];
    }
    $company = trim($_POST['company']);
    $role = trim($_POST['role']);
    $start_year = (int) $_POST['start_year'];
    $end_year = ($_POST['end_year'] === "" ? null : (int) $_POST['end_year']);
    $how_got_internship = trim($_POST['how_got_internship']);

    $stmt = $conn->prepare("INSERT INTO internships (student_id, company, role, start_year, end_year, how_got_internship) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt === false) {
        $message = "Error preparing statement: " . $conn->error;
    } else {
        $stmt->bind_param("issiis", $student_id, $company, $role, $start_year, $end_year, $how_got_internship);
        if ($stmt->execute()) {
            $message = "Internship added successfully!";
        } else {
            $message = "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}
if ($message != "") echo "<p>$message</p>";
?>

<form method="POST">
    <?php if ($is_student): ?>
        <p><strong>Adding internship for:</strong> <?= $student_info['name'] ?></p>
        <input type="hidden" name="student_id" value="<?= $student_id ?>">
    <?php else: ?>
        Student:
        <select name="student_id" required>
            <option value="">Select Student</option>
            <?php 
            $students_result->data_seek(0);
            while($row = $students_result->fetch_assoc()) {
                echo "<option value='".$row['student_id']."'>".$row['name']."</option>";
            } ?>
        </select>
    <?php endif; ?>
    Company: <input type="text" name="company" required>
    Role: <input type="text" name="role" required>
    Start Year: <input type="number" name="start_year" required>
    End Year: <input type="number" name="end_year">
    How got internship: <textarea name="how_got_internship" required></textarea>
    <button type="submit">Add Internship</button>
</form>
</div>
</body>
</html>
