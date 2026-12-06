<?php
include("head.php"); 
?>
<body>
<div class="container-xxl position-relative bg-white d-flex p-0">

    <?php
    include("sidebar.php"); 
    ?>
    
    
    <div class="content">
        <?php
        include("navbar.php"); 
        ?>

        <?php
        if (file_exists("connect.php")) {
            include("connect.php");
            if (!isset($pdo) || !$pdo instanceof PDO) {
                die("<div class='container-fluid pt-4 px-4'><div class='alert alert-danger'>
                    <strong>Critical Error:</strong> Database connection (PDO object \$pdo) not established in `connect.php`.
                    </div></div></body></html>");
            }
        } else {
            die("<div class='container-fluid pt-4 px-4'><div class='alert alert-danger'>
                <strong>Critical Error:</strong> `connect.php` not found. Please ensure it exists in the same directory.
                </div></div></body></html>");
        }

        if (!file_exists("data.php")) {
            die("<div class='container-fluid pt-4 px-4'><div class='alert alert-danger'>
                <strong>Critical Error:</strong> `data.php` not found. Please ensure it exists in the same directory.
                </div></div></body></html>");
        }
        include("data.php"); 

        $message = '';
        $message_type = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['update_role'])) {
                $uid = filter_var($_POST['uid'], FILTER_VALIDATE_INT);
                $new_role = $_POST['new_role'];

                if ($uid === false || !in_array($new_role, ['user', 'admin'])) {
                    $message = "Invalid input for role update. User ID must be a number, role must be 'user' or 'admin'.";
                    $message_type = 'error';
                } else {
                    try {
                        $stmt = $pdo->prepare("UPDATE users SET role = :new_role WHERE uid = :uid");
                        $stmt->bindParam(':new_role', $new_role);
                        $stmt->bindParam(':uid', $uid, PDO::PARAM_INT);
                        $stmt->execute();

                        if ($stmt->rowCount() > 0) {
                            $message = "Role updated successfully for User ID: " . htmlspecialchars($uid) . ".";
                            $message_type = 'success';
                        } else {
                            $message = "No changes made or user (ID: " . htmlspecialchars($uid) . ") not found for role update.";
                            $message_type = 'info';
                        }
                    } catch (PDOException $e) {
                        error_log("Error updating user role (ID: {$uid}) in users table: " . $e->getMessage());
                        $message = "Error updating role: An unexpected database error occurred. Please try again.";
                        $message_type = 'error';
                    }
                }
            } elseif (isset($_POST['delete_user'])) {
                $uid = filter_var($_POST['uid'], FILTER_VALIDATE_INT);

                if ($uid === false) {
                    $message = "Invalid user ID for deletion.";
                    $message_type = 'error';
                } else {
                    try {
                        $stmt = $pdo->prepare("SELECT role FROM users WHERE uid = :uid");
                        $stmt->bindParam(':uid', $uid, PDO::PARAM_INT);
                        $stmt->execute();
                        $user_to_delete = $stmt->fetch(PDO::FETCH_ASSOC);

                        if (!$user_to_delete) {
                            $message = "User not found for deletion (ID: " . htmlspecialchars($uid) . ").";
                            $message_type = 'error';
                        } elseif ($user_to_delete['role'] === 'admin') {

                            $stmtAdminCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
                            $adminCount = $stmtAdminCount->fetchColumn();

                            if ($adminCount <= 1) {
                                $message = "Cannot delete the last remaining admin! At least one admin must exist.";
                                $message_type = 'error';
                            } else {

                                $stmtDelete = $pdo->prepare("DELETE FROM users WHERE uid = :uid");
                                $stmtDelete->bindParam(':uid', $uid, PDO::PARAM_INT);
                                $stmtDelete->execute();

                                if ($stmtDelete->rowCount() > 0) {
                                    $message = "Admin (ID: " . htmlspecialchars($uid) . ") deleted successfully.";
                                    $message_type = 'success';
                                } else {
                                    $message = "User (Admin ID: " . htmlspecialchars($uid) . ") not found for deletion or no changes made.";
                                    $message_type = 'info';
                                }
                            }
                        } else {

                            $stmtDelete = $pdo->prepare("DELETE FROM users WHERE uid = :uid");
                            $stmtDelete->bindParam(':uid', $uid, PDO::PARAM_INT);
                            $stmtDelete->execute();

                            if ($stmtDelete->rowCount() > 0) {
                                $message = "User (ID: " . htmlspecialchars($uid) . ") deleted successfully.";
                                $message_type = 'success';
                            } else {
                                    $message = "User (ID: " . htmlspecialchars($uid) . ") not found for deletion or no changes made.";
                                $message_type = 'info';
                            }
                        }
                    } catch (PDOException $e) {
                        error_log("Error deleting user (ID: {$uid}) from users table: " . $e->getMessage());
                        $message = "Error deleting user: An unexpected database error occurred. Please try again.";
                        $message_type = 'error';
                    }
                }
            }
        }

        $users = [];
        try {
            
            $stmt = $pdo->query("SELECT uid, username, email, role FROM users ORDER BY uid ASC");
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching users for display from users table: " . $e->getMessage());
            $message = "Error fetching users: An unexpected database error occurred while retrieving user list from the users table.";
            $message_type = 'error';
        }

        ?>

        <div class="container-fluid pt-4 px-4">
            <div class="bg-light text-center rounded p-4">
                <h6 class="mb-4">User Management Dashboard</h6>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php
                        echo ($message_type === 'success') ? 'success' : '';
                        echo ($message_type === 'error') ? 'danger' : '';
                        echo ($message_type === 'info') ? 'info' : '';
                        if (!in_array($message_type, ['success', 'error', 'info'])) echo 'info';
                    ?> alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if (empty($users)): ?>
                    <p class="message">No users found in the system (from the users table). Add users to see them here.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table text-start align-middle table-bordered table-hover mb-0">
                            <thead>
                                <tr class="text-dark">
                                    <th scope="col">User ID</th>
                                    <th scope="col">Username</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Role</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $row): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['uid']); ?></td>
                                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                                        <td><?php echo htmlspecialchars($row['role']); ?></td>
                                        
                                        <td class="d-flex justify-content-start align-items-center">
                                            
                                            <form action="" method="post" class="d-flex me-2">
                                                <input type="hidden" name="uid" value="<?php echo htmlspecialchars($row['uid']); ?>">
                                                <select name="new_role" class="form-select me-2" style="width: auto;">
                                                    <option value="user" <?php echo ($row['role'] == 'user' ? 'selected' : ''); ?>>User</option>
                                                    <option value="admin" <?php echo ($row['role'] == 'admin' ? 'selected' : ''); ?>>Admin</option>
                                                </select>
                                                <button type="submit" name="update_role" class="btn btn-primary btn-sm">Update</button>
                                            </form>

                                            <form action="" method="post" onsubmit="return confirm('Are you sure you want to delete user <?php echo htmlspecialchars($row['username']); ?> (ID: <?php echo htmlspecialchars($row['uid']); ?>)?');">
                                                <input type="hidden" name="uid" value="<?php echo htmlspecialchars($row['uid']); ?>">
                                                <button type="submit" name="delete_user" class="btn btn-danger btn-sm">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="container-fluid pt-4 px-4">
            <div class="bg-light rounded-top p-4">
                <div class="row">
                    <div class="col-12 col-sm-6 text-center text-sm-start">
                        &copy; <a href="#">Your Site Name</a>, All Right Reserved.
                    </div>
                </div>
            </div>
        </div>
        </div>
    <a href="#" class="btn btn-lg btn-primary btn-lg-square back-to-top"><i class="bi bi-arrow-up"></i></a>
</div>

<?php
include("jslibs.php"); 
?>
</body>
</html>
