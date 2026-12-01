<?php
// 1. FIRST: Load functions
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../includes/audit_log.php';
require_once '../config/db.php';

check_role([ROLE_CLINIC_ADMIN]);
enforce_correct_area();

$user_id = get_current_user_id();

// Handle user deactivation/activation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    $target_user_id = (int)$_POST['user_id'];
    $new_status = (int)$_POST['new_status'];
    
    // Prevent self-deactivation
    if ($target_user_id === $user_id) {
        set_flash_message('You cannot deactivate your own account.', 'warning');
    } else {
        $sql_update = "UPDATE users SET is_active = ? WHERE user_id = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("ii", $new_status, $target_user_id);
        
        if ($stmt_update->execute()) {
            $action = $new_status ? 'activated' : 'deactivated';
            log_audit($user_id, 'USER_STATUS_CHANGED', 'users', $target_user_id, "User $action");
            
            set_flash_message("User successfully $action!", 'success');
        } else {
            set_flash_message('Failed to update user status.', 'danger');
        }
    }
    header('Location: users.php?' . http_build_query($_GET));
    exit;
}

// Get filters
$filter_role = isset($_GET['role']) ? (int)$_GET['role'] : 0;
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';

// Build query
$sql_users = "SELECT u.*, r.role_name 
              FROM users u
              JOIN roles r ON u.role_id = r.role_id
              WHERE 1=1";

$params = [];
$types = "";

if ($filter_role > 0) {
    $sql_users .= " AND u.role_id = ?";
    $params[] = $filter_role;
    $types .= "i";
}

if ($filter_status === 'active') {
    $sql_users .= " AND u.is_active = 1";
} elseif ($filter_status === 'inactive') {
    $sql_users .= " AND u.is_active = 0";
}

if (!empty($search)) {
    $sql_users .= " AND (u.email LIKE ? OR u.user_id IN (
        SELECT user_id FROM patient_profiles WHERE full_name LIKE ?
        UNION
        SELECT user_id FROM healthcare_providers WHERE full_name LIKE ?
    ))";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

$sql_users .= " ORDER BY u.created_at DESC";

$stmt_users = $conn->prepare($sql_users);
if (!empty($params)) {
    $stmt_users->bind_param($types, ...$params);
}
$stmt_users->execute();
$users = $stmt_users->get_result();

// Get all roles for filter dropdown
$sql_roles = "SELECT * FROM roles ORDER BY role_name";
$stmt_roles = $conn->prepare($sql_roles);
$stmt_roles->execute();
$roles = $stmt_roles->get_result();

// Get user counts
$sql_counts = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive
               FROM users";
$stmt_counts = $conn->prepare($sql_counts);
$stmt_counts->execute();
$counts = $stmt_counts->get_result()->fetch_assoc();

// NOW load header
$page_title = 'User Management';
require_once '../includes/header.php';
?>

<!-- Back Button -->
<div class="mb-md">
    <a href="admin_dashboard.php" class="btn btn-ghost btn-sm">
        <?php echo render_icon('arrow-left'); ?>
        Back to Dashboard
    </a>
</div>

<!-- Page Header -->
<div class="mb-lg">
    <h1 class="dashboard-title">
        <?php echo render_icon('users'); ?>
        User Management
    </h1>
    <p class="dashboard-subtitle">
        Manage system users and their roles
    </p>
</div>

<!-- Statistics -->
<div class="stats-grid-3 mb-xl">
    <div class="stat-card">
        <div class="stat-icon">
            <?php echo render_icon('users'); ?>
        </div>
        <div class="stat-details">
            <div class="stat-value"><?php echo $counts['total']; ?></div>
            <div class="stat-label">Total Users</div>
        </div>
    </div>
    
    <div class="stat-card stat-card-success">
        <div class="stat-icon">
            <?php echo render_icon('check-circle'); ?>
        </div>
        <div class="stat-details">
            <div class="stat-value"><?php echo $counts['active']; ?></div>
            <div class="stat-label">Active Users</div>
        </div>
    </div>
    
    <div class="stat-card stat-card-danger">
        <div class="stat-icon">
            <?php echo render_icon('x-circle'); ?>
        </div>
        <div class="stat-details">
            <div class="stat-value"><?php echo $counts['inactive']; ?></div>
            <div class="stat-label">Inactive Users</div>
        </div>
    </div>
</div>

<!-- Filters & Create Button -->
<div class="card mb-xl">
    <div class="user-filters">
        <div class="filter-grid-4">
            <div class="form-group">
                <label for="role" class="form-label">Filter by Role</label>
                <select name="role" id="role" class="form-control" onchange="applyFilters()">
                    <option value="0">All Roles</option>
                    <?php while ($role = $roles->fetch_assoc()): ?>
                        <option value="<?php echo $role['role_id']; ?>" <?php echo $filter_role == $role['role_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($role['role_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="status" class="form-label">Filter by Status</label>
                <select name="status" id="status" class="form-control" onchange="applyFilters()">
                    <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>All Status</option>
                    <option value="active" <?php echo $filter_status === 'active' ? 'selected' : ''; ?>>Active Only</option>
                    <option value="inactive" <?php echo $filter_status === 'inactive' ? 'selected' : ''; ?>>Inactive Only</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="search" class="form-label">Search</label>
                <input type="text" name="search" id="search" class="form-control" placeholder="Search by email or name..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="form-group" style="align-self: flex-end;">
                <button type="button" onclick="applyFilters()" class="btn btn-primary btn-block">
                    <?php echo render_icon('filter'); ?>
                    Apply
                </button>
            </div>
        </div>
        
        <div class="filter-actions">
            <a href="create_user.php" class="btn btn-success">
                <?php echo render_icon('user-plus'); ?>
                Create New User
            </a>
            <a href="users.php" class="btn btn-ghost">
                <?php echo render_icon('x'); ?>
                Clear Filters
            </a>
        </div>
    </div>
</div>

<!-- Users Table -->
<div class="card">
    <?php if ($users->num_rows > 0): ?>
        <div class="users-table">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Email</th>
                        <th>Name</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user_row = $users->fetch_assoc()): ?>
                        <?php
                        // Get name from appropriate table
                        $name = 'N/A';
                        if (in_array($user_row['role_id'], [ROLE_STUDENT, ROLE_STAFF])) {
                            $sql_name = "SELECT full_name FROM patient_profiles WHERE user_id = ?";
                            $stmt_name = $conn->prepare($sql_name);
                            $stmt_name->bind_param("i", $user_row['user_id']);
                            $stmt_name->execute();
                            $name_result = $stmt_name->get_result()->fetch_assoc();
                            if ($name_result) $name = $name_result['full_name'];
                        } elseif (in_array($user_row['role_id'], [ROLE_DOCTOR, ROLE_MENTAL_HEALTH_PROVIDER])) {
                            $sql_name = "SELECT full_name FROM healthcare_providers WHERE user_id = ?";
                            $stmt_name = $conn->prepare($sql_name);
                            $stmt_name->bind_param("i", $user_row['user_id']);
                            $stmt_name->execute();
                            $name_result = $stmt_name->get_result()->fetch_assoc();
                            if ($name_result) $name = $name_result['full_name'];
                        }
                        ?>
                        <tr>
                            <td><strong>#<?php echo $user_row['user_id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($user_row['email']); ?></td>
                            <td><?php echo htmlspecialchars($name); ?></td>
                            <td>
                                <span class="badge badge-primary">
                                    <?php echo htmlspecialchars($user_row['role_name']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($user_row['is_active']): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="text-secondary"><?php echo date('M j, Y', strtotime($user_row['created_at'])); ?></small>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="edit_user.php?id=<?php echo $user_row['user_id']; ?>" 
                                       class="btn btn-outline-primary btn-sm"
                                       title="Edit User">
                                        <?php echo render_icon('edit'); ?>
                                    </a>
                                    
                                    <?php if ($user_row['user_id'] !== $user_id): ?>
                                        <button type="button" 
                                                class="btn btn-outline-<?php echo $user_row['is_active'] ? 'danger' : 'success'; ?> btn-sm"
                                                onclick='openStatusModal(<?php echo json_encode($user_row); ?>)'
                                                title="<?php echo $user_row['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                            <?php echo render_icon($user_row['is_active'] ? 'x-circle' : 'check-circle'); ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-state-icon">
                <?php echo render_icon('users'); ?>
            </div>
            <h3 class="empty-state-title">No Users Found</h3>
            <p class="empty-state-text">
                Try adjusting your filters or search criteria
            </p>
            <a href="users.php" class="btn btn-primary">Clear Filters</a>
        </div>
    <?php endif; ?>
</div>

<!-- Status Toggle Modal -->
<div id="statusModal" class="modal-overlay" onclick="closeStatusModal()">
    <div class="modal-content" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h3 id="modalTitle">Toggle User Status</h3>
            <button type="button" class="modal-close" onclick="closeStatusModal()">
                <?php echo render_icon('x'); ?>
            </button>
        </div>
        <form method="POST" id="statusForm">
            <div class="modal-body">
                <p id="modalText"></p>
                <div id="warningAlert" class="alert alert-warning" style="display: none;">
                    <?php echo render_icon('alert-triangle'); ?>
                    <div>
                        <strong>Warning:</strong> Deactivating this user will prevent them from logging in.
                    </div>
                </div>
                <input type="hidden" name="user_id" id="status_user_id">
                <input type="hidden" name="new_status" id="status_new_status">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" onclick="closeStatusModal()">
                    Cancel
                </button>
                <button type="submit" name="toggle_status" id="submitBtn" class="btn btn-primary">
                    Confirm
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function applyFilters() {
    const role = document.getElementById('role').value;
    const status = document.getElementById('status').value;
    const search = document.getElementById('search').value;
    
    let url = 'users.php?';
    if (role > 0) url += 'role=' + role + '&';
    if (status !== 'all') url += 'status=' + status + '&';
    if (search) url += 'search=' + encodeURIComponent(search);
    
    window.location.href = url;
}

// Allow Enter key to trigger search
document.getElementById('search').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        applyFilters();
    }
});

// Status Modal
function openStatusModal(user) {
    const modal = document.getElementById('statusModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalText = document.getElementById('modalText');
    const warningAlert = document.getElementById('warningAlert');
    const submitBtn = document.getElementById('submitBtn');
    
    const action = user.is_active ? 'Deactivate' : 'Activate';
    const newStatus = user.is_active ? 0 : 1;
    
    modalTitle.textContent = action + ' User';
    modalText.innerHTML = action + ' <strong>' + user.email + '</strong>?';
    
    document.getElementById('status_user_id').value = user.user_id;
    document.getElementById('status_new_status').value = newStatus;
    
    // Show/hide warning
    if (user.is_active) {
        warningAlert.style.display = 'flex';
        submitBtn.className = 'btn btn-danger';
    } else {
        warningAlert.style.display = 'none';
        submitBtn.className = 'btn btn-success';
    }
    
    submitBtn.textContent = action;
    
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeStatusModal() {
    document.getElementById('statusModal').classList.remove('active');
    document.body.style.overflow = '';
    document.getElementById('statusForm').reset();
}
</script>

<?php require_once '../includes/footer.php'; ?>
