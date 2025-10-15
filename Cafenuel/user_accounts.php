<?php
include 'session_check.php';
// Connect to the correct database for users
$conn = new mysqli("localhost", "root", "", "login_system"); 
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

// Fetch all users
$sql = "SELECT id, fullname, username, email, role FROM users ORDER BY fullname ASC";
$result = $conn->query($sql);

// Function to get initials from a name for the avatar
function getInitials($name) {
    $words = explode(" ", $name);
    $initials = "";
    foreach ($words as $w) {
        if (!empty($w)) {
            $initials .= strtoupper($w[0]);
        }
    }
    return substr($initials, 0, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>User Accounts - Saplot de Manila</title>
<link rel="stylesheet" href="CSS/admin.css"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<link href="https://fonts.googleapis.com/css?family=Poppins" rel="stylesheet">
<style>
    :root {
        --primary-color: #556ee6;
        --main-bg: #f8f8fb;
        --card-bg: #ffffff;
        --text-color: #495057;
        --subtle-text: #74788d;
        --border-color: #eff2f7;
        --green-accent: #34c38f;
        --red-accent: #f46a6a;
        --yellow-accent: #f1b44c;
    }
    .main-content { background-color: var(--main-bg); }
    .table-card { background: var(--card-bg); padding: 25px; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
    .card-header { margin-bottom: 20px; }
    .card-header h1 { font-size: 1.5rem; color: var(--text-color); margin: 0; }
    
    .users-table { width: 100%; border-collapse: collapse; }
    .users-table th, .users-table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid var(--border-color); vertical-align: middle; }
    .users-table th { font-weight: 600; font-size: 0.8rem; color: var(--subtle-text); text-transform: uppercase; }
    .users-table td { font-size: 0.9rem; }
    
    .user-cell { display: flex; align-items: center; gap: 12px; }
    .avatar { flex-shrink: 0; width: 38px; height: 38px; border-radius: 50%; background-color: #e8f0fe; color: var(--primary-color); display: flex; align-items: center; justify-content: center; font-weight: 600; }
    .user-info .fullname { font-weight: 600; color: var(--text-color); }
    .user-info .username { font-size: 0.85rem; color: var(--subtle-text); }
    
    .role-pill { padding: 5px 12px; border-radius: 20px; font-weight: 500; font-size: 0.8rem; }
    .role-admin { background-color: #e8f0fe; color: var(--primary-color); }
    .role-user { background-color: #f8f8fb; color: var(--subtle-text); }

    .action-icons { display: flex; gap: 10px; }
    .action-btn { background: none; border: none; cursor: pointer; font-size: 1.1rem; color: var(--subtle-text); transition: color 0.2s; padding: 5px; }
    .action-btn.promote:hover { color: var(--green-accent); }
    .action-btn.demote:hover { color: var(--yellow-accent); }
    .action-btn.delete:hover { color: var(--red-accent); }
    .current-user-text { font-style: italic; color: var(--subtle-text); font-size: 0.9rem; }
</style>
</head>
<body>
<div class="admin-container">
  
  <?php include 'admin_sidebar.php'; ?>

  <main class="main-content">
    <header class="card-header">
      <h1>User Accounts</h1>
    </header>

    <div class="table-card">
        <table class="users-table">
          <thead>
            <tr>
              <th>User</th>
              <th>Email</th>
              <th>Role</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $result->fetch_assoc()) : ?>
              <tr>
                <td>
                    <div class="user-cell">
                        <div class="avatar"><?php echo getInitials($row['fullname']); ?></div>
                        <div class="user-info">
                            <div class="fullname"><?php echo htmlspecialchars($row['fullname']); ?></div>
                            <div class="username">@<?php echo htmlspecialchars($row['username']); ?></div>
                        </div>
                    </div>
                </td>
                <td><?php echo htmlspecialchars($row['email']); ?></td>
                <td>
                    <span class="role-pill <?php echo $row['role'] === 'admin' ? 'role-admin' : 'role-user'; ?>">
                        <?php echo ucfirst($row['role']); ?>
                    </span>
                </td>
                <td class="action-icons">
                    <?php 
                    // Prevent the currently logged-in admin from changing their own role or being deleted.
                    if ($row['id'] != $_SESSION['user_id']) {
                        if ($row['role'] === 'admin') { ?>
                            <a href="user_actions.php?action=demote&id=<?php echo $row['id']; ?>" class="action-btn demote" title="Make User" onclick="return confirm('Demote this admin back to a user?')">
                                <i class="fas fa-user-times"></i>
                            </a>
                        <?php } else { ?>
                            <a href="user_actions.php?action=promote&id=<?php echo $row['id']; ?>" class="action-btn promote" title="Make Admin" onclick="return confirm('Are you sure you want to make this user an admin?')">
                                <i class="fas fa-user-shield"></i>
                            </a>
                        <?php } ?>
                        <a href="user_actions.php?action=delete&id=<?php echo $row['id']; ?>" class="action-btn delete" title="Delete User" onclick="return confirm('Are you sure you want to delete this user?')">
                            <i class="fas fa-trash-alt"></i>
                        </a>
                    <?php } else { ?>
                        <span class="current-user-text">(Current Admin)</span>
                    <?php } ?>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
    </div>
  </main>
</div>
</body>
</html>
<?php $conn->close(); ?>