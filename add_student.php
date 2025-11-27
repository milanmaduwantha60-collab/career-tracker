<?php include 'auth.php'; ?>
<?php include 'db.php'; ?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Add Student</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'header.php'; ?>

<div class="container">
<h2>Graduate Registration Form</h2>

<?php
$message = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $degree = trim($_POST['degree']);
    $university = trim($_POST['university']);
    $graduation_year = (int) $_POST['graduation_year'];

    $stmt = $conn->prepare("INSERT INTO students (name, email, degree, university, graduation_year) VALUES (?, ?, ?, ?, ?)");
    if ($stmt === false) {
        $message = "Error preparing statement: " . $conn->error;
    } else {
        $stmt->bind_param("ssssi", $name, $email, $degree, $university, $graduation_year);
        if ($stmt->execute()) {
            $message = "Student added successfully!";
        } else {
            $message = "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}
if ($message != "") echo "<p>$message</p>";
?>

<form method="POST">
    Full Name: <input type="text" name="name" required>
    Email: <input type="email" name="email" required>
    Degree: <input type="text" name="degree" required>
    University: <input type="text" name="university" required>
    Graduation Year: <input type="number" name="graduation_year" required>
    <button type="submit">Add Student</button>
</form>
</div>
</body>
</html>
