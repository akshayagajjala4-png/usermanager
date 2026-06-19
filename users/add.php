<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$error = '';
$success = '';

// Fetch roles for dropdown
$roles = mysqli_query($conn, "SELECT * FROM roles");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);
    $role_id  = intval($_POST['role_id']);

    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        // Check duplicate email
        $check = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {
            $error = "Email already exists.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role_id) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sssi", $name, $email, $hashed, $role_id);

            if (mysqli_stmt_execute($stmt)) {
                header("Location: index.php?msg=added");
                exit();
            } else {
                $error = "Failed to add user.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add User</title>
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
    </style>
</head>
<body>
<div class="card">
    <a href="index.php" class="back">← Back to Users</a>
    <h2>Add New User</h2>
    <?php if ($error) echo "<div class='error'>$error</div>"; ?>
    <form method="POST">
        <label>Full Name</label>
        <input type="text" name="name" value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>" placeholder="Enter name" required>

        <label>Email Address</label>
        <input type="email" name="email" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" placeholder="Enter email" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="Min 6 characters" required>

        <label>Role</label>
        <select name="role_id">
            <?php
            // Reset roles pointer
            mysqli_data_seek($roles, 0);
            while ($role = mysqli_fetch_assoc($roles)):
            ?>
                <option value="<?= $role['id'] ?>"><?= htmlspecialchars($role['role_name']) ?></option>
            <?php endwhile; ?>
        </select>

        <button type="submit">Add User</button>
    </form>
</div>
</body>
</html>