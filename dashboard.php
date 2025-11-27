<?php include 'auth.php'; ?>
<?php include 'db.php'; ?>



<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Career Tracker Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'header.php'; ?>

<div class="container">

<input type="text" id="searchInput" placeholder="Search by Name, Degree, University..." style="width: 100%; padding: 8px; margin-bottom: 15px;">


<h2>Career Tracker Dashboard</h2>

<table id="studentsTable">
    <tr>
        <th>Student Name</th>
        <th>Email</th>
        <th>Degree</th>
        <th>University</th>
        <th>Graduation Year</th>
        <th>Jobs</th>
        <th>Internships</th>
        <th>Skills</th>
    </tr>


<?php
$students_stmt = $conn->prepare("SELECT student_id, name, email, degree, university, graduation_year FROM students");
$students_stmt->execute();
$students_result = $students_stmt->get_result();

$job_count_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM jobs WHERE student_id = ?");
$internship_count_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM internships WHERE student_id = ?");
$skill_count_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM skills WHERE student_id = ?");

while($student = $students_result->fetch_assoc()) {
    $student_id = $student['student_id'];

    // Count jobs
    $job_count_stmt->bind_param("i", $student_id);
    $job_count_stmt->execute();
    $jobs_count = $job_count_stmt->get_result()->fetch_assoc()['total'];

    // Count internships
    $internship_count_stmt->bind_param("i", $student_id);
    $internship_count_stmt->execute();
    $internships_count = $internship_count_stmt->get_result()->fetch_assoc()['total'];

    // Count skills
    $skill_count_stmt->bind_param("i", $student_id);
    $skill_count_stmt->execute();
    $skills_count = $skill_count_stmt->get_result()->fetch_assoc()['total'];

    echo "<tr>
        <td><a href='view_student.php?student_id=".$student['student_id']."'>".$student['name']."</a></td>
        <td>".$student['email']."</td>
        <td>".$student['degree']."</td>
        <td>".$student['university']."</td>
        <td>".$student['graduation_year']."</td>
        <td>".$jobs_count."</td>
        <td>".$internships_count."</td>
        <td>".$skills_count."</td>
    </tr>";
}

$job_count_stmt->close();
$internship_count_stmt->close();
$skill_count_stmt->close();
$students_stmt->close();
?>
</table>

</div>
<script>
// Live search function
document.getElementById('searchInput').addEventListener('keyup', function() {
    let filter = this.value.toLowerCase();
    let table = document.getElementById('studentsTable');
    let tr = table.getElementsByTagName('tr');

    for (let i = 1; i < tr.length; i++) { // skip header row
        let tdName = tr[i].getElementsByTagName('td')[0];
        let tdDegree = tr[i].getElementsByTagName('td')[2];
        let tdUniversity = tr[i].getElementsByTagName('td')[3];
        if(tdName && tdDegree && tdUniversity) {
            let txtValue = tdName.textContent + " " + tdDegree.textContent + " " + tdUniversity.textContent;
            if(txtValue.toLowerCase().indexOf(filter) > -1) {
                tr[i].style.display = "";
            } else {
                tr[i].style.display = "none";
            }
        }
    }
});
</script>

</body>
</html>
