<?php
// manage_users.php
session_start();

// DB connection
$host = "sql110.infinityfree.com";
$db_user = "if0_38962628";
$db_password = "Greg20040716";
$db_name = "if0_38962628_iteca";

$conn = mysqli_connect($host, $db_user, $db_password, $db_name);

// Test Connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Add user
if (isset($_POST['add_user'])) {
    $name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone_number'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    mysqli_query($conn, "INSERT INTO users (full_name, email, phone_number, password, role) 
                         VALUES ('$name', '$email', '$phone', '$password', '$role')");
    header("Location: manage_users.php");
    exit();
}

// Edit user
if (isset($_POST['edit_user'])) {
    $id = $_POST['user_id'];
    $name = $_POST['edit_full_name'];
    $email = $_POST['edit_email'];
    $phone = $_POST['edit_phone_number'];
    $role = $_POST['edit_role'];

    if (!empty($_POST['edit_password'])) {
        $password = password_hash($_POST['edit_password'], PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE users SET full_name='$name', email='$email', phone_number='$phone', password='$password', role='$role' WHERE ID=$id");
    } else {
        mysqli_query($conn, "UPDATE users SET full_name='$name', email='$email', phone_number='$phone', role='$role' WHERE ID=$id");
    }

    header("Location: manage_users.php");
    exit();
}

// Delete user
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM users WHERE ID=$id");
    header("Location: manage_users.php");
    exit();
}

// Fetch all users
$users = mysqli_query($conn, "SELECT * FROM users");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light py-4">
<div class="container">
    <h2 class="mb-4">User Management</h2>

    <!-- Button to trigger add user modal -->
    <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addUserModal">+ Add User</button>

    <!-- Table layout -->
    <table class="table table-bordered table-hover bg-white">
        <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Full Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Role</th>
            <th style="width: 180px;">Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php while ($user = mysqli_fetch_assoc($users)): ?>
            <tr>
                <td><?= $user['ID'] ?></td>
                <td><?= htmlspecialchars($user['full_name']) ?></td>
                <td><?= htmlspecialchars($user['email']) ?></td>
                <td><?= htmlspecialchars($user['phone_number']) ?></td>
                <td><?= htmlspecialchars($user['role']) ?></td>
                <td>
                    <!-- Action buttons for managing users -->
                    <button class="btn btn-primary btn-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#editUserModal"
                            data-id="<?= $user['ID'] ?>"
                            data-name="<?= htmlspecialchars($user['full_name']) ?>"
                            data-email="<?= htmlspecialchars($user['email']) ?>"
                            data-phone="<?= htmlspecialchars($user['phone_number']) ?>"
                            data-role="<?= htmlspecialchars($user['role']) ?>"
                    >Edit</button>
                    <a href="?delete=<?= $user['ID'] ?>"
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Are you sure you want to delete this user?');">Delete</a>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <!-- Button to direct users back to dashboard -->
    <a href="admin_dashboard.php" class="btn btn-primary mt-3">
        Back to Admin Dashboard
    </a>

</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" name="full_name" class="form-control mb-2" placeholder="Full Name" required>
                <input type="email" name="email" class="form-control mb-2" placeholder="Email" required>
                <input type="text" name="phone_number" class="form-control mb-2" placeholder="Phone Number" required>
                <input type="password" name="password" class="form-control mb-2" placeholder="Password" required>
                <select name="role" class="form-select" required>
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="submit" name="add_user" class="btn btn-success">Add</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="user_id" id="edit_user_id">
            <div class="modal-header">
                <h5 class="modal-title">Edit User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" name="edit_full_name" id="edit_full_name" class="form-control mb-2" required>
                <input type="email" name="edit_email" id="edit_email" class="form-control mb-2" required>
                <input type="text" name="edit_phone_number" id="edit_phone" class="form-control mb-2" required>
                <input type="password" name="edit_password" class="form-control mb-2" placeholder="New Password (leave blank to keep existing)">
                <select name="edit_role" id="edit_role" class="form-select" required>
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="submit" name="edit_user" class="btn btn-primary">Save</button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
        </form>
    </div>
</div>


<!-- bootstrap included -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Script to fill in existing details in edit fields -->
<script>
    const editUserModal = document.getElementById('editUserModal');
    editUserModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        document.getElementById('edit_user_id').value = button.getAttribute('data-id');
        document.getElementById('edit_full_name').value = button.getAttribute('data-name');
        document.getElementById('edit_email').value = button.getAttribute('data-email');
        document.getElementById('edit_phone').value = button.getAttribute('data-phone');
        document.getElementById('edit_role').value = button.getAttribute('data-role');
    });
</script>

</body>
</html>