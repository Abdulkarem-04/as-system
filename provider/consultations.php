<?php
// 1. FIRST: Load functions
require_once '../includes/functions.php';
require_once '../includes/rbac.php';
require_once '../config/db.php';

check_role([ROLE_DOCTOR, ROLE_MENTAL_HEALTH_PROVIDER]);
enforce_correct_area();

$user_id = get_current_user_id();

// Get provider_id
$sql_provider = "SELECT provider_id, full_name FROM healthcare_providers WHERE user_id = ?";
$stmt_provider = $conn->prepare($sql_provider);
$stmt_provider->bind_param("i", $user_id);
$stmt_provider->execute();
$provider = $stmt_provider->get_result()->fetch_assoc();

if (!$provider) {
    die('Error: Provider profile not found.');
}

$provider_id = $provider['provider_id'];

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$search = isset($_GET['search']) ? clean_input($_GET['search']) : '';

// Build query
$sql_consultations = "SELECT cr.*, 
                             a.appointment_datetime,
                             a.consultation_type,
                             pp.full_name as patient_name,
                             pp.date_of_birth
                      FROM consultation_records cr
                      JOIN appointments a ON cr.appointment_id = a.appointment_id
                      JOIN patient_profiles pp ON cr.patient_id = pp.patient_id
                      WHERE cr.provider_id = ?";

if ($filter === 'draft') {
    $sql_consultations .= " AND cr.status = 'DRAFT'";
} elseif ($filter === 'completed') {
    $sql_consultations .= " AND cr.status = 'COMPLETED'";
}

if (!empty($search)) {
    $sql_consultations .= " AND pp.full_name LIKE ?";
}

$sql_consultations .= " ORDER BY a.appointment_datetime DESC";

$stmt_consultations = $conn->prepare($sql_consultations);

if (!empty($search)) {
    $search_param = "%$search%";
    $stmt_consultations->bind_param("is", $provider_id, $search_param);
} else {
    $stmt_consultations->bind_param("i", $provider_id);
}

$stmt_consultations->execute();
$consultations = $stmt_consultations->get_result();

// Get counts
$sql_counts = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'DRAFT' THEN 1 ELSE 0 END) as draft,
                SUM(CASE WHEN status = 'COMPLETED' THEN 1 ELSE 0 END) as completed
               FROM consultation_records WHERE provider_id = ?";
$stmt_counts = $conn->prepare($sql_counts);
$stmt_counts->bind_param("i", $provider_id);
$stmt_counts->execute();
$counts = $stmt_counts->get_result()->fetch_assoc();

// NOW load header
$page_title = 'Consultations';
require_once '../includes/header.php';
?>

<!-- Page Header -->
<div class="mb-lg">
    <h1 class="dashboard-title">
        <?php echo render_icon('file-text'); ?>
        Consultation Records
    </h1>
    <p class="dashboard-subtitle">
        View and manage your consultation records
    </p>
</div>

<!-- Filter and Search Bar -->
<div class="card mb-xl">
    <div class="search-filter-bar">
        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <a href="?filter=all&search=<?php echo urlencode($search); ?>" 
               class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">
                All
                <span class="filter-tab-badge"><?php echo $counts['total']; ?></span>
            </a>
            <a href="?filter=draft&search=<?php echo urlencode($search); ?>" 
               class="filter-tab <?php echo $filter === 'draft' ? 'active' : ''; ?>">
                Draft
                <span class="filter-tab-badge"><?php echo $counts['draft']; ?></span>
            </a>
            <a href="?filter=completed&search=<?php echo urlencode($search); ?>" 
               class="filter-tab <?php echo $filter === 'completed' ? 'active' : ''; ?>">
                Completed
                <span class="filter-tab-badge"><?php echo $counts['completed']; ?></span>
            </a>
        </div>
        
        <!-- Search Form -->
        <form method="GET" class="search-form">
            <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
            <input type="text" 
                   name="search" 
                   class="form-control" 
                   placeholder="Search patient name..." 
                   value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary">
                <?php echo render_icon('search'); ?>
                Search
            </button>
            <?php if (!empty($search)): ?>
                <a href="?filter=<?php echo $filter; ?>" class="btn btn-ghost">
                    <?php echo render_icon('x'); ?>
                </a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Consultations List -->
<?php if ($consultations->num_rows > 0): ?>
    <div class="consultations-list">
        <?php while ($consult = $consultations->fetch_assoc()): ?>
            <?php
            // Calculate age
            $age = null;
            if ($consult['date_of_birth']) {
                $dob = new DateTime($consult['date_of_birth']);
                $now = new DateTime();
                $age = $dob->diff($now)->y;
            }
            ?>
            
            <div class="consultation-card">
                <div class="consultation-card-date">
                    <div class="date-day"><?php echo date('d', strtotime($consult['appointment_datetime'])); ?></div>
                    <div class="date-month"><?php echo date('M Y', strtotime($consult['appointment_datetime'])); ?></div>
                </div>
                
                <div class="consultation-card-content">
                    <div class="consultation-card-header">
                        <div>
                            <h3 class="consultation-card-patient">
                                <?php echo htmlspecialchars($consult['patient_name']); ?>
                                <?php if ($age): ?>
                                    <span class="text-tertiary" style="font-size: var(--font-size-sm); font-weight: var(--font-weight-normal);">
                                        (<?php echo $age; ?> years)
                                    </span>
                                <?php endif; ?>
                            </h3>
                            <div class="consultation-card-meta">
                                <span>
                                    <?php echo render_icon('calendar'); ?>
                                    <?php echo date('l, F j, Y - g:i A', strtotime($consult['appointment_datetime'])); ?>
                                </span>
                            </div>
                        </div>
                        <div class="consultation-card-badges">
                            <span class="badge <?php echo $consult['status'] === 'COMPLETED' ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo $consult['status']; ?>
                            </span>
                            <span class="badge <?php echo $consult['consultation_type'] === 'MEDICAL' ? 'badge-info' : 'badge-warning'; ?>">
                                <?php echo $consult['consultation_type'] === 'MEDICAL' ? 'Medical' : 'Mental Health'; ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Consultation Summary -->
                    <div class="consultation-card-summary">
                        <?php if ($consult['chief_complaint']): ?>
                            <div class="consultation-summary-item">
                                <?php echo render_icon('alert-circle'); ?>
                                <div>
                                    <strong>Chief Complaint:</strong>
                                    <p><?php echo htmlspecialchars(substr($consult['chief_complaint'], 0, 80)); ?><?php echo strlen($consult['chief_complaint']) > 80 ? '...' : ''; ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($consult['diagnosis']): ?>
                            <div class="consultation-summary-item">
                                <?php echo render_icon('activity'); ?>
                                <div>
                                    <strong>Diagnosis:</strong>
                                    <p><?php echo htmlspecialchars(substr($consult['diagnosis'], 0, 80)); ?><?php echo strlen($consult['diagnosis']) > 80 ? '...' : ''; ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Actions -->
                    <div class="consultation-card-actions">
                        <a href="create_consultation.php?appointment_id=<?php echo $consult['appointment_id']; ?>" 
                           class="btn <?php echo $consult['status'] === 'DRAFT' ? 'btn-primary' : 'btn-outline-primary'; ?> btn-sm">
                            <?php echo render_icon($consult['status'] === 'DRAFT' ? 'edit' : 'eye'); ?>
                            <?php echo $consult['status'] === 'DRAFT' ? 'Continue Editing' : 'View Details'; ?>
                        </a>
                        <a href="view_patient.php?patient_id=<?php echo $consult['patient_id']; ?>" 
                           class="btn btn-outline-secondary btn-sm">
                            <?php echo render_icon('user'); ?>
                            Patient Profile
                        </a>
                    </div>
                </div>
            </div>
            
        <?php endwhile; ?>
    </div>
<?php else: ?>
    <div class="empty-state">
        <div class="empty-state-icon">
            <?php echo render_icon('file-text'); ?>
        </div>
        <h3 class="empty-state-title">No Consultation Records Found</h3>
        <p class="empty-state-text">
            <?php 
            if ($filter === 'draft') {
                echo "You don't have any draft consultations.";
            } elseif ($filter === 'completed') {
                echo "You haven't completed any consultations yet.";
            } elseif (!empty($search)) {
                echo "No records match your search query.";
            } else {
                echo "You haven't created any consultation records yet.";
            }
            ?>
        </p>
        <?php if (!empty($search)): ?>
            <a href="?filter=<?php echo $filter; ?>" class="btn btn-primary">
                <?php echo render_icon('x'); ?>
                Clear Search
            </a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
