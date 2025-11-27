<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

include 'db.php';

$error = "";
$success = "";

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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $user_type = $_POST['user_type'];
    $student_id = null;
    
    // Validate passwords match
    if ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long!";
    } else {
        // Check if username already exists
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = "Username already exists!";
        } else {
            // If student type, create student record first
            if ($user_type == 'student') {
                $name = $_POST['name'];
                $email = $_POST['email'];
                $degree = $_POST['degree'];
                $university = $_POST['university'];
                $graduation_year = $_POST['graduation_year'];
                
                $stmt = $conn->prepare("INSERT INTO students (name, email, degree, university, graduation_year) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssi", $name, $email, $degree, $university, $graduation_year);
                if ($stmt->execute()) {
                    $student_id = $conn->insert_id;
                    $photo_error = handle_profile_photo_upload($student_id);
                    if ($photo_error) {
                        $conn->query("DELETE FROM students WHERE student_id = $student_id");
                        $student_id = null;
                        $error = $photo_error;
                    }
                } else {
                    $error = "Error creating student record: " . $conn->error;
                }
            }
            
            if (!$error) {
                // Hash password and insert user
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $conn->prepare("INSERT INTO users (username, password, user_type, student_id) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("sssi", $username, $hashed_password, $user_type, $student_id);
                
                if ($stmt->execute()) {
                    $success = "Registration successful! You can now <a href='login.php'>login</a>.";
                } else {
                    $error = "Error creating user account: " . $conn->error;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Register - Career Tracker</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://unpkg.com/cropperjs@1.6.1/dist/cropper.min.css">
</head>
<body>
    <div class="container" style="max-width: 500px; margin: 50px auto;">
        <h2>Register for Career Tracker</h2>
        
        <?php if ($error != ""): ?>
            <p style="color: red;"><?= $error ?></p>
        <?php endif; ?>
        
        <?php if ($success != ""): ?>
            <p style="color: green;"><?= $success ?></p>
        <?php else: ?>
        
        <form method="POST" id="registerForm" enctype="multipart/form-data">
            <div style="margin-bottom: 15px;">
                <label>Username:</label><br>
                <input type="text" name="username" required style="width: 100%; padding: 8px;">
            </div>
            
            <div style="margin-bottom: 15px;">
                <label>Password:</label><br>
                <input type="password" name="password" required style="width: 100%; padding: 8px;">
            </div>
            
            <div style="margin-bottom: 15px;">
                <label>Confirm Password:</label><br>
                <input type="password" name="confirm_password" required style="width: 100%; padding: 8px;">
            </div>
            
            <div style="margin-bottom: 15px;">
                <label>User Type:</label><br>
                <select name="user_type" id="userType" required style="width: 100%; padding: 8px;" onchange="toggleStudentFields()">
                    <option value="student">Student</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            
            <div id="studentFields">
                <div style="margin-bottom: 15px;">
                    <label>Full Name:</label><br>
                    <input type="text" name="name" style="width: 100%; padding: 8px;">
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label>Email:</label><br>
                    <input type="email" name="email" style="width: 100%; padding: 8px;">
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label>Degree:</label><br>
                    <input type="text" name="degree" style="width: 100%; padding: 8px;">
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label>University:</label><br>
                    <input type="text" name="university" style="width: 100%; padding: 8px;">
                </div>
                
                <div style="margin-bottom: 15px;">
                    <label>Graduation Year:</label><br>
                    <input type="number" name="graduation_year" style="width: 100%; padding: 8px;">
                </div>

                <div style="margin-bottom: 15px;">
                    <label>Profile Photo (JPG, PNG, GIF, or WEBP - max 2MB):</label><br>
                    <input type="file" id="profile_photo" name="profile_photo" accept="image/*" style="width: 100%; padding: 8px;">
                    <div class="cropper-wrapper" id="cropperContainer" style="display:none;">
                        <img id="cropperImage" alt="Crop preview">
                    </div>
                    <div class="photo-preview" id="photoPreviewContainer" style="display:none;">
                        <img id="photoPreviewImage" alt="Live preview">
                    </div>
                </div>
            </div>
            
            <button type="submit" style="width: 100%; padding: 10px; background: #28a745; color: white; border: none; cursor: pointer;">Register</button>
        </form>
        
        <p style="margin-top: 20px; text-align: center;">
            Already have an account? <a href="login.php">Login here</a>
        </p>
        
        <script src="https://unpkg.com/cropperjs@1.6.1/dist/cropper.min.js"></script>
        <script>
        const photoInput = document.getElementById('profile_photo');
        const previewContainer = document.getElementById('photoPreviewContainer');
        const previewImg = document.getElementById('photoPreviewImage');
        const cropperContainer = document.getElementById('cropperContainer');
        const cropperImage = document.getElementById('cropperImage');
        const form = document.getElementById('registerForm');
        let cropper = null;
        let pendingFileName = 'profile.png';

        function toggleStudentFields() {
            var userType = document.getElementById('userType').value;
            var studentFields = document.getElementById('studentFields');
            var inputs = studentFields.querySelectorAll('input');
            
            if (userType === 'student') {
                studentFields.style.display = 'block';
                inputs.forEach(function(input) {
                    if (input.type !== 'file') {
                        input.required = true;
                    }
                });
            } else {
                studentFields.style.display = 'none';
                inputs.forEach(function(input) {
                    input.required = false;
                });
                if (photoInput) {
                    photoInput.value = "";
                    if (cropper) {
                        cropper.destroy();
                        cropper = null;
                    }
                    previewContainer.style.display = 'none';
                    cropperContainer.style.display = 'none';
                }
            }
        }
        toggleStudentFields();

        if (photoInput) {
            photoInput.addEventListener('change', function() {
                const file = this.files && this.files[0];
                if (!file) {
                    if (cropper) {
                        cropper.destroy();
                        cropper = null;
                    }
                    previewContainer.style.display = 'none';
                    cropperContainer.style.display = 'none';
                    return;
                }

                if (!file.type.startsWith('image/')) {
                    alert('Please select an image file.');
                    this.value = '';
                    return;
                }

                pendingFileName = file.name || 'profile.png';
                const reader = new FileReader();
                reader.onload = function(evt) {
                    cropperImage.src = evt.target.result;
                    previewImg.src = evt.target.result;
                    previewContainer.style.display = 'block';
                    cropperContainer.style.display = 'block';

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
        }

        form.addEventListener('submit', function(e) {
            if (!cropper || document.getElementById('userType').value !== 'student') {
                return;
            }
            e.preventDefault();
            cropper.getCroppedCanvas({ width: 600, height: 600 }).toBlob(function(blob) {
                if (!blob) {
                    form.submit();
                    return;
                }
                const croppedFile = new File([blob], pendingFileName, { type: blob.type || 'image/png' });
                const dataTransfer = new DataTransfer();
                dataTransfer.items.add(croppedFile);
                photoInput.files = dataTransfer.files;
                form.submit();
            }, 'image/png');
        });
        </script>
        <?php endif; ?>
    </div>
</body>
</html>

