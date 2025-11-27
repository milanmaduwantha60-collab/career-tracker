<?php
include 'auth.php';
include 'db.php';

$student_info = null;
$jobs = [];
$internships = [];
$skills = [];
$profile_photo = null;
$profile_message = "";
$profile_message_type = "success";

function get_profile_photo_path($student_id) {
    $pattern = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'students' . DIRECTORY_SEPARATOR . $student_id . '.*';
    $matches = glob($pattern);
    if (!$matches) {
        return null;
    }
    $full_path = $matches[0];
    $relative = str_replace(__DIR__ . DIRECTORY_SEPARATOR, '', $full_path);
    $relative = str_replace(DIRECTORY_SEPARATOR, '/', $relative);
    $version = @filemtime($full_path) ?: time();
    return $relative . '?v=' . $version;
}

function handle_profile_photo_upload($student_id) {
    if (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES['profile_photo'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return "There was a problem uploading the profile photo. Please try again.";
    }

    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $allowed_mimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = function_exists('mime_content_type') ? mime_content_type($file['tmp_name']) : $file['type'];

    if (!in_array($extension, $allowed_extensions) || !in_array($mime, $allowed_mimes)) {
        return "Please upload an image (JPG, PNG, GIF, or WEBP).";
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        return "Profile photo must be 2MB or smaller.";
    }

    $upload_dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'students' . DIRECTORY_SEPARATOR;
    if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true)) {
        return "Unable to create directory for profile photos.";
    }

    foreach (glob($upload_dir . $student_id . '.*') as $existing) {
        @unlink($existing);
    }

    $target_path = $upload_dir . $student_id . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], $target_path)) {
        return "Failed to save profile photo on the server.";
    }

    return null;
}

// Determine which profile should be shown
$student_id = null;
if (isset($_GET['student_id'])) {
    $student_id = (int) $_GET['student_id'];
} elseif ($_SESSION['user_type'] === 'student' && isset($_SESSION['student_id'])) {
    $student_id = (int) $_SESSION['student_id'];
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_profile'])) {
    $target_student_id = isset($_POST['student_id']) ? (int)$_POST['student_id'] : null;
    $student_id = $target_student_id;

    $can_edit = false;
    if ($_SESSION['user_type'] === 'admin') {
        $can_edit = true;
    } elseif (isset($_SESSION['student_id']) && $_SESSION['student_id'] == $target_student_id) {
        $can_edit = true;
    }

    if (!$can_edit || !$target_student_id) {
        $profile_message = "You do not have permission to update this profile.";
        $profile_message_type = "error";
    } else {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $degree = trim($_POST['degree']);
        $university = trim($_POST['university']);
        $graduation_year = trim($_POST['graduation_year']);
        $graduation_year = $graduation_year === "" ? null : (int)$graduation_year;

        $update_stmt = $conn->prepare("UPDATE students SET name = ?, email = ?, degree = ?, university = ?, graduation_year = ? WHERE student_id = ?");
        $update_stmt->bind_param("ssssii", $name, $email, $degree, $university, $graduation_year, $target_student_id);

        if ($update_stmt->execute()) {
            $upload_error = handle_profile_photo_upload($target_student_id);
            if ($upload_error) {
                $profile_message = $upload_error;
                $profile_message_type = "error";
            } else {
                $profile_message = "Profile updated successfully.";
                $profile_message_type = "success";
            }
        } else {
            $profile_message = "Error updating profile: " . $update_stmt->error;
            $profile_message_type = "error";
        }

        $update_stmt->close();
    }
}

// Fetch all students for dropdown
$students_result = $conn->query("SELECT student_id, name FROM students");

// If a student_id is provided, fetch their data
if($student_id) {
    $stmt = $conn->prepare("SELECT * FROM students WHERE student_id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $student_info = $result->fetch_assoc();
    $stmt->close();
    $profile_photo = get_profile_photo_path($student_id);

    // Fetch jobs
    $jobs_stmt = $conn->prepare("SELECT job_title, company, start_year, end_year, how_got_job FROM jobs WHERE student_id = ?");
    $jobs_stmt->bind_param("i", $student_id);
    $jobs_stmt->execute();
    $jobs_result = $jobs_stmt->get_result();
    while($row = $jobs_result->fetch_assoc()) $jobs[] = $row;
    $jobs_stmt->close();

    // Fetch internships
    $internships_stmt = $conn->prepare("SELECT role, company, start_year, end_year, how_got_internship FROM internships WHERE student_id = ?");
    $internships_stmt->bind_param("i", $student_id);
    $internships_stmt->execute();
    $internships_result = $internships_stmt->get_result();
    while($row = $internships_result->fetch_assoc()) $internships[] = $row;
    $internships_stmt->close();

    // Fetch skills
    $skills_stmt = $conn->prepare("SELECT skill_name FROM skills WHERE student_id = ?");
    $skills_stmt->bind_param("i", $student_id);
    $skills_stmt->execute();
    $skills_result = $skills_stmt->get_result();
    while($row = $skills_result->fetch_assoc()) $skills[] = $row['skill_name'];
    $skills_stmt->close();
}

$can_viewer_edit = false;
if ($student_info) {
    if ($_SESSION['user_type'] === 'admin') {
        $can_viewer_edit = true;
    } elseif (isset($_SESSION['student_id']) && $_SESSION['student_id'] == $student_info['student_id']) {
        $can_viewer_edit = true;
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>View Student Career Path</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://unpkg.com/cropperjs@1.6.1/dist/cropper.min.css">
</head>
<body>
<?php include 'header.php'; ?>

<div class="container">
<h2>View Student Career Path</h2>

<?php if($profile_message): ?>
    <div class="alert <?= $profile_message_type === 'error' ? 'alert-error' : 'alert-success' ?>">
        <?= htmlspecialchars($profile_message) ?>
    </div>
<?php endif; ?>

<form method="GET" class="select-student-form">
    Select Student:
    <select name="student_id" required>
        <option value="">Select Student</option>
        <?php
        $students_result->data_seek(0);
        while($row = $students_result->fetch_assoc()) {
            $selected = ($student_info && $student_info['student_id'] == $row['student_id']) ? "selected" : "";
            echo "<option value='".$row['student_id']."' $selected>".$row['name']."</option>";
        }
        ?>
    </select>
    <button type="submit">View</button>
</form>

<?php if($student_info): ?>
    <?php
        $initial = '?';
        if (!empty($student_info['name'])) {
            $initial = strtoupper(substr($student_info['name'], 0, 1));
        }
    ?>
    <div class="profile-card">
        <?php if($profile_photo): ?>
            <div class="profile-photo">
                <img src="<?= htmlspecialchars($profile_photo) ?>" alt="Profile photo of <?= htmlspecialchars($student_info['name']) ?>">
            </div>
        <?php else: ?>
            <div class="profile-photo placeholder">
                <span><?= $initial ?></span>
            </div>
        <?php endif; ?>
        <div>
            <h3><?= htmlspecialchars($student_info['name']) ?></h3>
            <p><strong>Email:</strong> <?= htmlspecialchars($student_info['email']) ?></p>
            <p><strong>Degree:</strong> <?= htmlspecialchars($student_info['degree']) ?></p>
            <p><strong>University:</strong> <?= htmlspecialchars($student_info['university']) ?></p>
            <p><strong>Graduation Year:</strong> <?= htmlspecialchars($student_info['graduation_year']) ?></p>
        </div>
    </div>

    <?php if($can_viewer_edit): ?>
    <div class="profile-edit">
        <h3>Edit Profile</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="update_profile" value="1">
            <input type="hidden" name="student_id" value="<?= $student_info['student_id'] ?>">

            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" value="<?= htmlspecialchars($student_info['name']) ?>" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($student_info['email']) ?>" required>

            <label for="degree">Degree</label>
            <input type="text" id="degree" name="degree" value="<?= htmlspecialchars($student_info['degree']) ?>" required>

            <label for="university">University</label>
            <input type="text" id="university" name="university" value="<?= htmlspecialchars($student_info['university']) ?>" required>

            <label for="graduation_year">Graduation Year</label>
            <input type="number" id="graduation_year" name="graduation_year" value="<?= htmlspecialchars($student_info['graduation_year']) ?>" required>

            <label for="profile_photo">Profile Photo (1:1 ratio, max 2MB)</label>
            <input type="file" id="profile_photo" name="profile_photo" accept="image/*">
            <div class="cropper-wrapper" id="cropperContainer" style="display:none;">
                <img id="cropperImage" alt="Crop selection preview">
            </div>
            <div class="photo-preview" id="photoPreviewContainer" style="<?= $profile_photo ? '' : 'display:none;' ?>">
                <img id="photoPreviewImage" src="<?= $profile_photo ? htmlspecialchars($profile_photo) : '' ?>" alt="Selected profile preview">
            </div>

            <button type="submit" class="btn">Save Changes</button>
        </form>
    </div>
    <?php endif; ?>

    <h3>Jobs</h3>
    <?php if(count($jobs) > 0): ?>
        <table>
            <tr>
                <th>Job Title</th>
                <th>Company</th>
                <th>Start Year</th>
                <th>End Year</th>
                <th>How got job</th>
            </tr>
            <?php foreach($jobs as $job): ?>
            <tr>
                <td><?= htmlspecialchars($job['job_title']) ?></td>
                <td><?= htmlspecialchars($job['company']) ?></td>
                <td><?= htmlspecialchars($job['start_year']) ?></td>
                <td><?= htmlspecialchars($job['end_year']) ?></td>
                <td><?= htmlspecialchars($job['how_got_job']) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p>No jobs recorded.</p>
    <?php endif; ?>

    <h3>Internships</h3>
    <?php if(count($internships) > 0): ?>
        <table>
            <tr>
                <th>Role</th>
                <th>Company</th>
                <th>Start Year</th>
                <th>End Year</th>
                <th>How got internship</th>
            </tr>
            <?php foreach($internships as $internship): ?>
            <tr>
                <td><?= htmlspecialchars($internship['role']) ?></td>
                <td><?= htmlspecialchars($internship['company']) ?></td>
                <td><?= htmlspecialchars($internship['start_year']) ?></td>
                <td><?= htmlspecialchars($internship['end_year']) ?></td>
                <td><?= htmlspecialchars($internship['how_got_internship']) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p>No internships recorded.</p>
    <?php endif; ?>

    <h3>Skills</h3>
    <?php if(count($skills) > 0): ?>
        <ul>
        <?php foreach($skills as $skill): ?>
            <li><?= htmlspecialchars($skill) ?></li>
        <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>No skills recorded.</p>
    <?php endif; ?>
<?php endif; ?>

</div>
</body>
</html>

<?php if($can_viewer_edit): ?>
<script src="https://unpkg.com/cropperjs@1.6.1/dist/cropper.min.js"></script>
<script>
(function() {
    const fileInput = document.getElementById('profile_photo');
    const previewContainer = document.getElementById('photoPreviewContainer');
    const previewImg = document.getElementById('photoPreviewImage');
    const cropperContainer = document.getElementById('cropperContainer');
    const cropperImage = document.getElementById('cropperImage');
    const form = fileInput ? fileInput.closest('form') : null;
    let cropper = null;
    let pendingFileName = 'profile.png';

    if (!fileInput || !previewContainer || !previewImg || !cropperContainer || !cropperImage || !form) return;

    function resetPreview() {
        if (cropper) {
            cropper.destroy();
            cropper = null;
        }
        cropperContainer.style.display = 'none';
    }

    fileInput.addEventListener('change', function() {
        const file = this.files && this.files[0];
        if (!file) {
            previewImg.src = '';
            previewContainer.style.display = 'none';
            resetPreview();
            return;
        }

        if (!file.type.startsWith('image/')) {
            previewImg.src = '';
            previewContainer.style.display = 'none';
            resetPreview();
            return;
        }

        pendingFileName = file.name || 'profile.png';
        const reader = new FileReader();
        reader.onload = function(event) {
            cropperImage.src = event.target.result;
            cropperContainer.style.display = 'block';
            previewImg.src = event.target.result;
            previewContainer.style.display = 'block';

            if (cropper) {
                cropper.destroy();
            }

            cropper = new Cropper(cropperImage, {
                aspectRatio: 1,
                viewMode: 1,
                autoCropArea: 1,
                preview: '#photoPreviewContainer'
            });
        };
        reader.readAsDataURL(file);
    });

    form.addEventListener('submit', function(e) {
        if (!cropper) return;
        e.preventDefault();

        cropper.getCroppedCanvas({
            width: 600,
            height: 600
        }).toBlob(function(blob) {
            if (!blob) {
                form.submit();
                return;
            }
            const croppedFile = new File([blob], pendingFileName, { type: blob.type || 'image/png' });
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(croppedFile);
            fileInput.files = dataTransfer.files;
            form.submit();
        }, 'image/png');
    });
})();
</script>
<?php endif; ?>
