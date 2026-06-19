<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$error = '';
$id = intval($_GET['id']);

// Fetch user
$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!$user) {
   header("Location: index.php?msg=updated");
    exit();
}

// Fetch roles
$roles = mysqli_query($conn, "SELECT * FROM roles");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name']);
    $email   = trim($_POST['email']);
    $role_id = intval($_POST['role_id']);

    if (empty($name) || empty($email)) {
        $error = "Name and email are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Check duplicate email (exclude current user)
        $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id != ?");
        mysqli_stmt_bind_param($check, "si", $email, $id);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {
            $error = "Email already used by another user.";
        } else {
            if (!empty($_POST['password'])) {
                // Update with new password
                $hashed = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $upd = mysqli_prepare($conn, "UPDATE users SET name=?, email=?, password=?, role_id=? WHERE id=?");
                mysqli_stmt_bind_param($upd, "sssii", $name, $email, $hashed, $role_id, $id);
            } else {
                // Update without changing password
                $upd = mysqli_prepare($conn, "UPDATE users SET name=?, email=?, role_id=? WHERE id=?");
                mysqli_stmt_bind_param($upd, "ssii", $name, $email, $role_id, $id);
            }

            if (mysqli_stmt_execute($upd)) {
                header("Location: index.php");
                exit();
            } else {
                $error = "Update failed.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit User</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .card { background: white; padding: 40px; border-radius: 10px; width: 420px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { color: #2e7d32; margin-bottom: 24px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 14px; }
        input, select { width: 100%; padding: 10px; margin-bottom: 16px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; font-size: 14px; }
        button { width: 100%; padding: 12px; background: #4CAF50; color: white; border: none; border-radius: 6px; font-size: 16px; cursor: pointer; }
        button:hover { background: #388e3c; }
        .error { color: red; margin-bottom: 12px; font-size: 14px; }
        .back { display: inline-block; margin-bottom: 16px; color: #2196F3; text-decoration: none; font-size: 14px; }
        small { color: #888; display: block; margin-top: -12px; margin-bottom: 12px; font-size: 12px; }
    </style>
</head>
<body>
<div class="card">
    <a href="index.php" class="back">← Back to Users</a>
    <h2>Edit User</h2>
    <?php if ($error) echo "<div class='error'>$error</div>"; ?>
    <form method="POST">
        <label>Full Name</label>
        <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>

        <label>Email Address</label>
        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>

        <label>New Password</label>
        <input type="password" name="password" placeholder="Leave blank to keep current">
        <small>Leave blank if you don't want to change the password.</small>

        <label>Role</label>
        <select name="role_id">
            <?php while ($role = mysqli_fetch_assoc($roles)): ?>
                <option value="<?= $role['id'] ?>" <?= $role['id'] == $user['role_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($role['role_name']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <button type="submit">Update User</button>
    </form>
</div>
</body>
</html>