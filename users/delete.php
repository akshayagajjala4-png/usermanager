<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$id = intval($_GET['id']);

// Prevent admin from deleting themselves
if ($id === intval($_SESSION['user_id'])) {
    header("Location: index.php?error=cannot_delete_self");
    exit();
}

// Delete profile picture if not default
$pic_stmt = mysqli_prepare($conn, "SELECT profile_pic FROM users WHERE id = ?");
mysqli_stmt_bind_param($pic_stmt, "i", $id);
mysqli_stmt_execute($pic_stmt);
$pic_result = mysqli_stmt_get_result($pic_stmt);
$pic_row = mysqli_fetch_assoc($pic_result);

if ($pic_row && $pic_row['profile_pic'] !== 'default.png') {
    $pic_path = "../uploads/" . $pic_row['profile_pic'];
    if (file_exists($pic_path)) {
        unlink($pic_path);
    }
}

// Delete user
$stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

header("Location: index.php?msg=deleted");
exit();
?>