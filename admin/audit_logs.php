<?php
// 1. FIRST: Load functions
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../config/db.php';

check_role([ROLE_CLINIC_ADMIN]);
enforce_correct_area();

$user_id = get_current_user_id();

// Get filters
$filter_user = isset($_GET['user']) ? (int)$_GET['user'] : 0;
$filter_event = isset($_GET['event']) ? clean_input($_GET['event']) : '';
$filter_date_from = isset($_GET['date_from']) ? clean_input($_GET['date_from']) : date('Y-m-d', strtotime('-30 days'));
$filter_date_to = isset($_GET['date_to']) ? clean_input($_GET['date_to']) : date('Y-m-d');
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 50;
$offset = ($page - 1) * $per_page;

// Build query
$sql_logs = "SELECT al.*, u.email, 
                    CASE 
                        WHEN al.user_id IS NOT NULL THEN u.email
                        ELSE 'System'
                    END as actor
             FROM audit_logs al
             LEFT JOIN users u ON al.user_id = u.user_id
             WHERE DATE(al.created_at) BETWEEN ? AND ?";

$params = [$filter_date_from, $filter_date_to];
$types = "ss";

if ($filter_user > 0) {
    $sql_logs .= " AND al.user_id = ?";
    $params[] = $filter_user;
    $types .= "i";
}

if (!empty($filter_event)) {
    $sql_logs .= " AND al.event_type = ?";
    $params[] = $filter_event;
    $types .= "s";
}

if (!empty($search)) {
    $sql_logs .= " AND (al.description LIKE ? OR u.email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

// Get total count for pagination
$sql_count = "SELECT COUNT(*) as total
              FROM audit_logs al
              LEFT JOIN users u ON al.user_id = u.user_id
              WHERE DATE(al.created_at) BETWEEN ? AND ?";

$count_params = [$filter_date_from, $filter_date_to];
$count_types = "ss";

if ($filter_user > 0) {
    $sql_count .= " AND al.user_id = ?";
    $count_params[] = $filter_user;
    $count_types .= "i";
}

if (!empty($filter_event)) {
    $sql_count .= " AND al.event_type = ?";
    $count_params[] = $filter_event;
    $count_types .= "s";
}

if (!empty($search)) {
    $sql_count .= " AND (al.description LIKE ? OR u.email LIKE ?)";
    $search_param = "%$search%";
    $count_params[] = $search_param;
    $count_params[] = $search_param;
    $count_types .= "ss";
}

$stmt_count = $conn->prepare($sql_count);
$stmt_count->bind_param($count_types, ...$count_params);
$stmt_count->execute();
$count_result = $stmt_count->get_result()->fetch_assoc();
$total_logs = isset($count_result['total']) ? $count_result['total'] : 0;
$total_pages = ceil($total_logs / $per_page);

$sql_logs .= " ORDER BY al.created_at DESC LIMIT ? OFFSET ?";
$params[] = $per_page;
$params[] = $offset;
$types .= "ii";

$stmt_logs = $conn->prepare($sql_logs);
$stmt_logs->bind_param($types, ...$params);
$stmt_logs->execute();
$logs = $stmt_logs->get_result();

// Get all users for filter
$sql_users = "SELECT user_id, email FROM users ORDER BY email";
$stmt_users = $conn->prepare($sql_users);
$stmt_users->execute();
$users = $stmt_users->get_result();

// Get distinct event types
$sql_events = "SELECT DISTINCT event_type FROM audit_logs ORDER BY event_type";
$stmt_events = $conn->prepare($sql_events);
$stmt_events->execute();
$events = $stmt_events->get_result();

// Get statistics
$sql_stats = "SELECT 
                COUNT(*) as total,
                COUNT(DISTINCT user_id) as unique_users,
                COUNT(DISTINCT event_type) as event_types,
                COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as today
              FROM audit_logs
              WHERE DATE(created_at) BETWEEN ? AND ?";
$stmt_stats = $conn->prepare($sql_stats);
$stmt_stats->bind_param("ss", $filter_date_from, $filter_date_to);
$stmt_stats->execute();
$stats = $stmt_stats->get_result()->fetch_assoc();

// Helper function for event badge color
function get_event_badge_class($event_type) {
    if (strpos($event_type, 'LOGIN') !== false) return 'badge-success';
    if (strpos($event_type, 'LOGOUT') !== false) return 'badge-info';
    if (strpos($event_type, 'FAILED') !== false) return 'badge-danger';
    if (strpos($event_type, 'CREATED') !== false) return 'badge-primary';
    if (strpos($event_type, 'UPDATED') !== false || strpos($event_type, 'CHANGED') !== false) return 'badge-warning';
    if (strpos($event_type, 'DELETED') !== false || strpos($event_type, 'CANCELLED') !== false) return 'badge-danger';
    return 'badge-secondary';
}

// NOW load header
$page_title = 'Audit Logs';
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
        <?php echo render_icon('list'); ?>
        Audit Logs
    </h1>
    <p class="dashboard-subtitle">
        System activity and security audit trail
    </p>
</div>

<!-- Statistics -->
<div class="stats-grid mb-xl">
    <div class="stat-card">
        <div class="stat-icon">
            <?php echo render_icon('database'); ?>
        </div>
        <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
        <div class="stat-label">Total Events</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="color: var(--primary);">
            <?php echo render_icon('activity'); ?>
        </div>
        <div class="stat-value"><?php echo number_format($stats['today']); ?></div>
        <div class="stat-label">Today's Activity</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="color: var(--info);">
            <?php echo render_icon('users'); ?>
        </div>
        <div class="stat-value"><?php echo $stats['unique_users']; ?></div>
        <div class="stat-label">Active Users</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon" style="color: var(--success);">
            <?php echo render_icon('layers'); ?>
        </div>
        <div class="stat-value"><?php echo $stats['event_types']; ?></div>
        <div class="stat-label">Event Types</div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-xl">
    <form method="GET" class="audit-filters">
        <div class="filter-row">
            <div class="form-group">
                <label for="date_from" class="form-label">From Date</label>
                <input type="date" name="date_from" id="date_from" class="form-control" value="<?php echo htmlspecialchars($filter_date_from); ?>">
            </div>
            
            <div class="form-group">
                <label for="date_to" class="form-label">To Date</label>
                <input type="date" name="date_to" id="date_to" class="form-control" value="<?php echo htmlspecialchars($filter_date_to); ?>">
            </div>
            
            <div class="form-group">
                <label for="user" class="form-label">User</label>
                <select name="user" id="user" class="form-control">
                    <option value="0">All Users</option>
                    <?php while ($u = $users->fetch_assoc()): ?>
                        <option value="<?php echo $u['user_id']; ?>" <?php echo $filter_user == $u['user_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($u['email']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="event" class="form-label">Event Type</label>
                <select name="event" id="event" class="form-control">
                    <option value="">All Events</option>
                    <?php while ($evt = $events->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($evt['event_type']); ?>" 
                                <?php echo $filter_event === $evt['event_type'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($evt['event_type']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="search" class="form-label">Search</label>
                <input type="text" name="search" id="search" class="form-control" placeholder="Search description..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="form-group" style="align-self: flex-end;">
                <button type="submit" class="btn btn-primary">
                    <?php echo render_icon('filter'); ?>
                    Filter
                </button>
            </div>
        </div>
        
        <div class="filter-footer">
            <a href="audit_logs.php" class="btn btn-ghost btn-sm">
                <?php echo render_icon('x'); ?>
                Clear Filters
            </a>
            <span class="text-secondary">
                Showing <?php echo number_format($logs->num_rows); ?> of <?php echo number_format($total_logs); ?> events
            </span>
        </div>
    </form>
</div>

<!-- Logs Table -->
<div class="card">
    <?php if ($logs->num_rows > 0): ?>
        <div class="audit-logs-table">
            <table>
                <thead>
                    <tr>
                        <th style="width: 140px;">Timestamp</th>
                        <th style="width: 200px;">User</th>
                        <th style="width: 160px;">Event Type</th>
                        <th style="width: 120px;">Table</th>
                        <th style="width: 80px;">Record</th>
                        <th>Description</th>
                        <th style="width: 120px;">IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($log = $logs->fetch_assoc()): ?>
                        <?php
                        $badge_class = get_event_badge_class($log['event_type']);
                        $is_critical = strpos($log['event_type'], 'FAILED') !== false;
                        ?>
                        <tr class="<?php echo $is_critical ? 'log-critical' : ''; ?>">
                            <td class="log-timestamp">
                                <div><?php echo date('M j, Y', strtotime($log['created_at'])); ?></div>
                                <div class="log-time"><?php echo date('g:i:s A', strtotime($log['created_at'])); ?></div>
                            </td>
                            <td class="log-user">
                                <?php if ($log['email']): ?>
                                    <?php echo htmlspecialchars($log['email']); ?>
                                <?php else: ?>
                                    <span class="text-tertiary">System</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?php echo $badge_class; ?>">
                                    <?php echo htmlspecialchars($log['event_type']); ?>
                                </span>
                            </td>
                            <td class="text-secondary"><?php echo htmlspecialchars($log['table_name'] ?? '-'); ?></td>
                            <td class="text-secondary"><?php echo $log['record_id'] ? '#' . $log['record_id'] : '-'; ?></td>
                            <td class="log-description">
                                <?php echo htmlspecialchars($log['description'] ?? '-'); ?>
                            </td>
                            <td class="text-secondary font-mono"><?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination-container">
                <nav class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&date_from=<?php echo $filter_date_from; ?>&date_to=<?php echo $filter_date_to; ?>&user=<?php echo $filter_user; ?>&event=<?php echo urlencode($filter_event); ?>&search=<?php echo urlencode($search); ?>" 
                           class="pagination-link">
                            <?php echo render_icon('chevron-left'); ?>
                            Previous
                        </a>
                    <?php endif; ?>

                    <?php
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);
                    
                    for ($i = $start; $i <= $end; $i++):
                    ?>
                        <a href="?page=<?php echo $i; ?>&date_from=<?php echo $filter_date_from; ?>&date_to=<?php echo $filter_date_to; ?>&user=<?php echo $filter_user; ?>&event=<?php echo urlencode($filter_event); ?>&search=<?php echo urlencode($search); ?>" 
                           class="pagination-link <?php echo $i === $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&date_from=<?php echo $filter_date_from; ?>&date_to=<?php echo $filter_date_to; ?>&user=<?php echo $filter_user; ?>&event=<?php echo urlencode($filter_event); ?>&search=<?php echo urlencode($search); ?>" 
                           class="pagination-link">
                            Next
                            <?php echo render_icon('chevron-right'); ?>
                        </a>
                    <?php endif; ?>
                </nav>
                
                <p class="pagination-info">
                    Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                </p>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-state-icon">
                <?php echo render_icon('list'); ?>
            </div>
            <h3 class="empty-state-title">No Audit Logs Found</h3>
            <p class="empty-state-text">
                No events match your filter criteria
            </p>
            <a href="audit_logs.php" class="btn btn-primary">Clear Filters</a>
        </div>
    <?php endif; ?>
</div>

<!-- Legend -->
<div class="card mt-xl">
    <h3 class="card-title mb-md">Event Type Color Legend</h3>
    <div class="badge-legend">
        <span class="badge badge-success">LOGIN Events</span>
        <span class="badge badge-info">LOGOUT Events</span>
        <span class="badge badge-primary">CREATED Events</span>
        <span class="badge badge-warning">UPDATED/CHANGED Events</span>
        <span class="badge badge-danger">DELETED/FAILED Events</span>
        <span class="badge badge-secondary">Other Events</span>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
