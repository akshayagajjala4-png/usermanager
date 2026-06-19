<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$success_msg = '';
$error_msg   = '';

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added')   $success_msg = "User added successfully!";
    if ($_GET['msg'] === 'updated') $success_msg = "User updated successfully!";
    if ($_GET['msg'] === 'deleted') $success_msg = "User deleted successfully!";
}
if (isset($_GET['error']) && $_GET['error'] === 'cannot_delete_self') {
    $error_msg = "You cannot delete your own account!";
}

$result = mysqli_query($conn,
    "SELECT u.id, u.name, u.email, u.profile_pic, u.created_at, r.role_name
     FROM users u
     JOIN roles r ON u.role_id = r.id
     ORDER BY u.id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>All Users</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f0f2f5; }

        .header {
            background: white;
            padding: 16px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 1px 4px rgba(0,0,0,0.1);
        }
        .header h2 { color: #2e7d32; font-size: 20px; }
        .header-right { display: flex; align-items: center; gap: 12px; }
        .profile-link {
            color: #4CAF50; text-decoration: none;
            font-size: 14px; font-weight: bold;
        }
        .logout-btn {
            background: #333; color: white;
            padding: 8px 16px; border-radius: 6px;
            text-decoration: none; font-size: 14px;
        }

        .container { padding: 30px; max-width: 1100px; margin: 0 auto; }

        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .welcome { font-size: 15px; color: #555; }

        .add-btn {
            display: inline-block;
            background: #4CAF50; color: white;
            padding: 10px 22px; border-radius: 8px;
            text-decoration: none; font-size: 14px;
            font-weight: bold;
        }
        .add-btn:hover { background: #388e3c; }

        .success {
            background: #e8f5e9; color: #2e7d32;
            padding: 12px 18px; border-radius: 8px;
            margin-bottom: 18px; font-size: 14px;
            border-left: 4px solid #4CAF50;
        }
        .error-msg {
            background: #ffebee; color: #c62828;
            padding: 12px 18px; border-radius: 8px;
            margin-bottom: 18px; font-size: 14px;
            border-left: 4px solid #f44336;
        }

        .table-wrap {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        table { width: 100%; border-collapse: collapse; }
        thead { background: #4CAF50; color: white; }
        th { padding: 14px 16px; text-align: left; font-size: 14px; font-weight: bold; }
        td { padding: 13px 16px; font-size: 14px; color: #333; border-bottom: 1px solid #f0f0f0; }
        tbody tr:hover { background: #f9fffe; }
        tbody tr:last-child td { border-bottom: none; }

        .avatar {
            width: 42px; height: 42px;
            border-radius: 50%; object-fit: cover;
            border: 2px solid #e0e0e0;
        }

        .role-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: capitalize;
        }
        .role-admin { background: #fff3e0; color: #e65100; }
        .role-user  { background: #e8f5e9; color: #2e7d32; }

        .action-btns { display: flex; gap: 8px; }

        .edit-btn {
            background: #2196F3; color: white;
            padding: 7px 14px; border-radius: 6px;
            text-decoration: none; font-size: 13px;
            display: inline-flex; align-items: center; gap: 4px;
        }
        .edit-btn:hover { background: #1565c0; }

        .delete-btn {
            background: #f44336; color: white;
            padding: 7px 14px; border-radius: 6px;
            text-decoration: none; font-size: 13px;
            display: inline-flex; align-items: center; gap: 4px;
        }
        .delete-btn:hover { background: #b71c1c; }

        .empty-msg {
            text-align: center;
            padding: 40px;
            color: #999;
            font-size: 15px;
        }
    </style>
</head>
<body>

<div class="header">
    <h2>👥 User Management</h2>
    <div class="header-right">
        <a href="../profile/edit_profile.php" class="profile-link">👤 My Profile</a>
        <a href="../auth/logout.php" class="logout-btn">Logout</a>
    </div>
</div>

<div class="container">
    <div class="top-bar">
        <p class="welcome">Welcome, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong> (Admin)</p>
        <a href="add.php" class="add-btn">+ Add New User</a>
    </div>

    <?php if ($success_msg) echo "<div class='success'>✅ $success_msg</div>"; ?>
    <?php if ($error_msg)   echo "<div class='error-msg'>⚠️ $error_msg</div>"; ?>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Photo</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (mysqli_num_rows($result) === 0): ?>
                <tr><td colspan="7" class="empty-msg">No users found.</td></tr>
            <?php else: ?>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td>
                        <img class="avatar"
                             src="../uploads/<?= htmlspecialchars($row['profile_pic']) ?>"
                             onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($row['name']) ?>&background=4CAF50&color=fff&size=42'"
                             alt="photo">
                    </td>
                    <td><strong><?= htmlspecialchars($row['name']) ?></strong></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td>
                        <span class="role-badge role-<?= $row['role_name'] ?>">
                            <?= htmlspecialchars($row['role_name']) ?>
                        </span>
                    </td>
                    <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                    <td>
                        <div class="action-btns">
                            <a href="edit.php?id=<?= $row['id'] ?>" class="edit-btn">✏️ Edit</a>
                            <a href="delete.php?id=<?= $row['id'] ?>"
                               class="delete-btn"
                               onclick="return confirm('Are you sure you want to delete <?= htmlspecialchars($row['name']) ?>?')">
                               🗑️ Delete
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Auto hide success message after 3 seconds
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