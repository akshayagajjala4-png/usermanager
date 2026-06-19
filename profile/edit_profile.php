<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error   = '';
$success = '';

// Fetch current user data
$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user   = mysqli_fetch_assoc($result);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name']);
    $email = trim($_POST['email']);

    if (empty($name) || empty($email)) {
        $error = "Name and email are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        $profile_pic = $user['profile_pic'];

        // Handle photo upload
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === 0) {
            $file     = $_FILES['profile_pic'];
            $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed  = ['jpg', 'jpeg', 'png', 'gif'];
            $max_size = 2 * 1024 * 1024;

            if (!in_array($file_ext, $allowed)) {
                $error = "Only JPG, PNG, GIF files allowed.";
            } elseif ($file['size'] > $max_size) {
                $error = "File size must be under 2MB.";
            } else {
                if ($user['profile_pic'] !== 'default.png') {
                    $old = "../uploads/" . $user['profile_pic'];
                    if (file_exists($old)) unlink($old);
                }
                $new_name = "user_" . $user_id . "_" . time() . "." . $file_ext;
                if (move_uploaded_file($file['tmp_name'], "../uploads/" . $new_name)) {
                    $profile_pic = $new_name;
                } else {
                    $error = "Upload failed. Check uploads folder permissions.";
                }
            }
        }

        if (empty($error)) {
            $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id != ?");
            mysqli_stmt_bind_param($check, "si", $email, $user_id);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);

            if (mysqli_stmt_num_rows($check) > 0) {
                $error = "Email already used by another account.";
            } else {
                if (!empty($_POST['password'])) {
                    $hashed = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $upd = mysqli_prepare($conn, "UPDATE users SET name=?, email=?, password=?, profile_pic=? WHERE id=?");
                    mysqli_stmt_bind_param($upd, "ssssi", $name, $email, $hashed, $profile_pic, $user_id);
                } else {
                    $upd = mysqli_prepare($conn, "UPDATE users SET name=?, email=?, profile_pic=? WHERE id=?");
                    mysqli_stmt_bind_param($upd, "sssi", $name, $email, $profile_pic, $user_id);
                }

                if (mysqli_stmt_execute($upd)) {
                    $_SESSION['user_name'] = $name;

                    // PRG Pattern - prevents resubmit & blinking on refresh
                    header("Location: edit_profile.php?success=1");
                    exit();
                } else {
                    $error = "Update failed. Please try again.";
                }
            }
        }
    }

    // Re-fetch updated user data if error occurred
    $stmt2 = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt2, "i", $user_id);
    mysqli_stmt_execute($stmt2);
    $result2 = mysqli_stmt_get_result($stmt2);
    $user    = mysqli_fetch_assoc($result2);
}

// Show success message from redirect
if (isset($_GET['success'])) {
    $success = "Profile updated successfully!";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Profile</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f0f2f5; min-height: 100vh; }

        .header {
            background: white;
            padding: 16px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 1px 4px rgba(0,0,0,0.1);
        }
        .header h2 { color: #2e7d32; font-size: 20px; }
        .logout-btn {
            background: #333; color: white;
            padding: 8px 16px; border-radius: 6px;
            text-decoration: none; font-size: 14px;
        }

        .container { max-width: 580px; margin: 40px auto; padding: 0 20px; }

        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        /* Green top section */
        .profile-top {
            background: #4CAF50;
            padding: 30px 20px 24px;
            text-align: center;
        }
        .avatar-circle {
            width: 100px; height: 100px;
            border-radius: 50%;
            border: 4px solid white;
            object-fit: cover;
            display: block;
            margin: 0 auto 12px;
            background: #ddd;
        }
        .user-name { color: white; font-size: 20px; font-weight: bold; }
        .user-role { color: #c8e6c9; font-size: 13px; margin-top: 4px; text-transform: capitalize; }

        /* Upload button styled nicely */
        .upload-label {
            display: inline-block;
            margin-top: 12px;
            background: rgba(255,255,255,0.25);
            color: white;
            padding: 7px 16px;
            border-radius: 20px;
            font-size: 13px;
            cursor: pointer;
            border: 1px solid rgba(255,255,255,0.5);
        }
        .upload-label:hover { background: rgba(255,255,255,0.35); }
        #profile_pic { display: none; }

        /* Form */
        .form-body { padding: 28px 30px; }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: bold;
            font-size: 14px;
            color: #444;
        }
        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 11px 14px;
            margin-bottom: 18px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border 0.2s;
        }
        input:focus { outline: none; border-color: #4CAF50; }

        small {
            color: #999;
            display: block;
            margin-top: -14px;
            margin-bottom: 16px;
            font-size: 12px;
        }

        .btn-save {
            width: 100%;
            padding: 13px;
            background: #4CAF50;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 4px;
        }
        .btn-save:hover { background: #388e3c; }

        .error {
            background: #ffebee; color: #c62828;
            padding: 12px 16px; border-radius: 8px;
            margin-bottom: 18px; font-size: 14px;
            border-left: 4px solid #f44336;
        }
        .success {
            background: #e8f5e9; color: #2e7d32;
            padding: 12px 16px; border-radius: 8px;
            margin-bottom: 18px; font-size: 14px;
            border-left: 4px solid #4CAF50;
        }

        .admin-link {
            text-align: center;
            margin-top: 16px;
            font-size: 14px;
        }
        .admin-link a { color: #2196F3; text-decoration: none; }
    </style>
</head>
<body>

<div class="header">
    <h2>👤 My Profile</h2>
    <a href="../auth/logout.php" class="logout-btn">Logout</a>
</div>

<div class="container">
    <div class="card">

        <div class="profile-top">
            <img class="avatar-circle" id="avatar-preview"
                 src="../uploads/<?= htmlspecialchars($user['profile_pic']) ?>"
                 onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($user['name']) ?>&background=4CAF50&color=fff&size=100'"
                 alt="Profile Photo">
            <div class="user-name"><?= htmlspecialchars($user['name']) ?></div>
            <div class="user-role"><?= htmlspecialchars($_SESSION['user_role']) ?></div>

            <!-- Upload button inside green area -->
            <label for="profile_pic" class="upload-label">📷 Change Photo</label>
            <input type="file" id="profile_pic" name="profile_pic"
                   accept="image/*" onchange="previewAndSubmitCheck(this)">
        </div>

        <div class="form-body">
            <?php if ($error)   echo "<div class='error'>⚠️ $error</div>"; ?>
            <?php if ($success) echo "<div class='success'>✅ $success</div>"; ?>

            <form method="POST" enctype="multipart/form-data" id="profile-form">
                <!-- Hidden file input synced with the one above -->
                <input type="file" name="profile_pic" id="profile_pic_form"
                       accept="image/*" style="display:none">

                <label>Full Name</label>
                <input type="text" name="name"
                       value="<?= htmlspecialchars($user['name']) ?>" required>

                <label>Email Address</label>
                <input type="email" name="email"
                       value="<?= htmlspecialchars($user['email']) ?>" required>

                <label>New Password</label>
                <input type="password" name="password"
                       placeholder="Leave blank to keep current">
                <small>Leave blank if you don't want to change your password.</small>

                <button type="submit" class="btn-save">💾 Save Changes</button>
            </form>
        </div>
    </div>

    <?php if ($_SESSION['user_role'] === 'admin'): ?>
    <div class="admin-link">
        <a href="../users/index.php">← Go to Admin Panel</a>
    </div>
    <?php endif; ?>
</div>

<script>
// Preview photo instantly when selected
function previewAndSubmitCheck(input) {
    if (input.files && input.files[0]) {
        // Show preview
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('avatar-preview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);

        // Transfer file to the form's hidden input and submit
        const dt = new DataTransfer();
        dt.items.add(input.files[0]);
        document.getElementById('profile_pic_form').files = dt.files;
        document.getElementById('profile-form').submit();
    }
}

// Auto-hide success message after 3 seconds
window.onload = function() {
    const msg = document.querySelector('.success');
    if (msg) {
        setTimeout(() => {
            msg.style.transition = 'opacity 0.5s';
            msg.style.opacity = '0';
            setTimeout(() => msg.remove(), 500);
        }, 3000);
    }
};
</script>

</body>
</html>