<?php
/**
 * CampusVoice — Student Management List (Registry & Directory)
 * Search, filter, view updated records, view dossier, edit, print SIS, reset password, and delete records.
 */
require_once __DIR__ . '/../../includes/auth_check.php';
requireAdmin();
require_once __DIR__ . '/../../utils/helpers.php';

$pdo = db();
$search = trim($_GET['search'] ?? '');
$deptFilter = $_GET['department'] ?? '';
$civilFilter = $_GET['civil_status'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$sortBy = $_GET['sort'] ?? 'newest';

// Build Query
$query = "
    SELECT s.*, 
           (SELECT COUNT(DISTINCT survey_id) FROM responses r WHERE r.student_id = s.student_id) as answered_count
    FROM students s
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $query .= " AND (s.student_number LIKE ? OR s.full_name LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR s.email LIKE ? OR s.contact_number LIKE ?)";
    $searchWildcard = "%$search%";
    $params = array_merge($params, array_fill(0, 6, $searchWildcard));
}

if (!empty($deptFilter)) {
    $query .= " AND s.department = ?";
    $params[] = $deptFilter;
}

if (!empty($civilFilter)) {
    $query .= " AND s.civil_status = ?";
    $params[] = $civilFilter;
}

if (!empty($statusFilter)) {
    $query .= " AND s.status = ?";
    $params[] = $statusFilter;
}

// Sorting logic (including Recently Updated Records)
switch ($sortBy) {
    case 'updated':
        $query .= " ORDER BY COALESCE(s.updated_at, s.created_at) DESC";
        break;
    case 'name':
        $query .= " ORDER BY s.last_name ASC, s.first_name ASC";
        break;
    case 'id':
        $query .= " ORDER BY s.student_number ASC";
        break;
    case 'newest':
    default:
        $query .= " ORDER BY s.created_at DESC";
        break;
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Get unique departments for filter dropdown
$deptStmt = $pdo->query("SELECT DISTINCT department FROM students WHERE department IS NOT NULL AND department != '' ORDER BY department ASC");
$departments = $deptStmt->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Student Records & Demographics Registry';
require_once __DIR__ . '/../../includes/header.php';
?>

<!-- Breadcrumbs -->
<div class="breadcrumbs">
    <div class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard">Dashboard</a></div>
    <span class="breadcrumb-separator">▸</span>
    <div class="breadcrumb-item active">Student Registry</div>
</div>

<div class="content-header">
    <div>
        <h2 class="content-title">Student Information & Registry</h2>
        <p class="content-subtitle">Manage member profiles, view updated records, print demographic sheets, and maintain accounts</p>
    </div>
    <div class="content-actions">
        <a href="<?= BASE_URL ?>/admin/students/add" class="btn btn-primary">+ Add New Student</a>
    </div>
</div>

<div class="data-table-wrapper glass-card">
    <div class="data-table-header" style="flex-wrap: wrap; gap: 12px;">
        <form method="GET" class="search-bar" style="flex: 1; min-width: 250px;">
            <div class="search-bar-icon">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </div>
            <input type="text" name="search" placeholder="Search ID, name, email, or mobile..." value="<?= e($search) ?>">
            <?php if (!empty($deptFilter)): ?><input type="hidden" name="department" value="<?= e($deptFilter) ?>"><?php endif; ?>
            <?php if (!empty($civilFilter)): ?><input type="hidden" name="civil_status" value="<?= e($civilFilter) ?>"><?php endif; ?>
            <?php if (!empty($statusFilter)): ?><input type="hidden" name="status" value="<?= e($statusFilter) ?>"><?php endif; ?>
            <?php if (!empty($sortBy)): ?><input type="hidden" name="sort" value="<?= e($sortBy) ?>"><?php endif; ?>
        </form>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <!-- Sort Filter (Allows viewing updated records) -->
            <select name="sort" class="form-select" style="width: auto; font-size: 13px;" onchange="applyFilter('sort', this.value)">
                <option value="newest" <?= $sortBy === 'newest' ? 'selected' : '' ?>>⏱️ Newest Added</option>
                <option value="updated" <?= $sortBy === 'updated' ? 'selected' : '' ?>>🔄 Recently Updated</option>
                <option value="name" <?= $sortBy === 'name' ? 'selected' : '' ?>>🔤 Name (A-Z)</option>
                <option value="id" <?= $sortBy === 'id' ? 'selected' : '' ?>>🔢 Student ID</option>
            </select>

            <!-- Department Filter -->
            <select name="department" class="form-select" style="width: auto; font-size: 13px;" onchange="applyFilter('department', this.value)">
                <option value="">All Colleges</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?= e($dept) ?>" <?= $deptFilter === $dept ? 'selected' : '' ?>><?= e($dept) ?></option>
                <?php endforeach; ?>
            </select>

            <!-- Civil Status Filter -->
            <select name="civil_status" class="form-select" style="width: auto; font-size: 13px;" onchange="applyFilter('civil_status', this.value)">
                <option value="">All Civil Status</option>
                <option value="Single" <?= $civilFilter === 'Single' ? 'selected' : '' ?>>Single</option>
                <option value="Married" <?= $civilFilter === 'Married' ? 'selected' : '' ?>>Married</option>
                <option value="Widowed" <?= $civilFilter === 'Widowed' ? 'selected' : '' ?>>Widowed</option>
                <option value="Separated" <?= $civilFilter === 'Separated' ? 'selected' : '' ?>>Separated</option>
            </select>

            <!-- Status Filter -->
            <select name="status" class="form-select" style="width: auto; font-size: 13px;" onchange="applyFilter('status', this.value)">
                <option value="">All Status</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
    </div>

    <div class="data-table-responsive">
        <table class="data-table" style="min-width: 860px;">
            <thead>
                <tr>
                    <th style="width: 50px;">Photo</th>
                    <th>Student ID</th>
                    <th>Full Name & Contact</th>
                    <th style="text-align: left; white-space: nowrap;">Actions</th>
                    <th>Department / College</th>
                    <th>Civil Status & Age</th>
                    <th>Status</th>
                    <th>Last Updated</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: var(--space-8);">
                            <div class="empty-state" style="padding: 0;">
                                <div class="empty-state-title">No student records found</div>
                                <p class="empty-state-description">Try adjusting your search criteria or add a new student.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($students as $stu): 
                        $avatar = getStudentAvatarUrl($stu);
                    ?>
                    <tr>
                        <td>
                            <div style="width: 38px; height: 38px; border-radius: 8px; overflow: hidden; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 12px; color: var(--color-primary);">
                                <?php if ($avatar): ?>
                                    <img src="<?= $avatar ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                                <?php else: ?>
                                    <?= getInitials($stu['full_name']) ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><span class="font-semibold" style="color: var(--color-primary);"><?= e($stu['student_number']) ?></span></td>
                        <td>
                            <div class="font-semibold"><?= e($stu['full_name']) ?></div>
                            <div style="font-size: 11px; color: var(--color-text-tertiary);">
                                <?= e($stu['email'] ?: 'No email') ?> • <?= e($stu['contact_number'] ?: 'No mobile') ?>
                            </div>
                        </td>
                        <td style="text-align: left; white-space: nowrap;">
                            <div style="display: inline-flex; gap: 6px; align-items: center; justify-content: flex-start; flex-wrap: nowrap;">
                                <a href="<?= BASE_URL ?>/admin/students/<?= $stu['student_id'] ?>" class="btn btn-secondary btn-sm" title="View Full Dossier" style="padding: 4px 10px; font-weight: 600; font-size: 12px;">View</a>
                                <a href="<?= BASE_URL ?>/admin/students/<?= $stu['student_id'] ?>/edit" class="btn btn-secondary btn-sm" title="Edit Student Profile" style="padding: 4px 10px; font-weight: 600; font-size: 12px;">Edit</a>
                                <a href="<?= BASE_URL ?>/admin/students/<?= $stu['student_id'] ?>/print" target="_blank" class="btn btn-ghost btn-sm text-primary" title="Print Official Information Sheet" style="padding: 4px 8px; font-weight: 600; font-size: 12px;">🖨️ Print</a>
                                <a href="<?= BASE_URL ?>/admin/students/reset_password?id=<?= $stu['student_id'] ?>" class="btn btn-ghost btn-sm text-warning" onclick="return confirm('Reset password for <?= e(addslashes($stu['full_name'])) ?> to Student ID?');" title="Reset password to Student ID" style="padding: 4px 8px; font-weight: 600; font-size: 12px;">Reset</a>
                                <a href="<?= BASE_URL ?>/admin/students/<?= $stu['student_id'] ?>/delete" class="btn btn-ghost btn-sm text-error" onclick="return confirm('Are you sure you want to permanently delete student <?= e(addslashes($stu['full_name'])) ?>?');" title="Delete record" style="padding: 4px 8px; font-weight: 600; font-size: 12px;">🗑️</a>
                            </div>
                        </td>
                        <td>
                            <div style="font-size: 13px; font-weight: 500;"><?= e($stu['department'] ?: '—') ?></div>
                            <div style="font-size: 11px; color: var(--color-text-tertiary);"><?= e($stu['year_level'] ?: 'Student') ?></div>
                        </td>
                        <td>
                            <div><?= e($stu['civil_status'] ?: 'Single') ?></div>
                            <div style="font-size: 11px; color: var(--color-text-tertiary);">
                                <?= e($stu['age'] ?: calculateAge($stu['birthdate']) ?: '—') ?> yrs old
                            </div>
                        </td>
                        <td><?= getUserStatusBadge($stu['status']) ?></td>
                        <td>
                            <div style="font-size: 12px; color: #475569;">
                                <?= $stu['updated_at'] ? timeAgo($stu['updated_at']) : 'Original record' ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function applyFilter(key, val) {
    const url = new URL(window.location.href);
    if (val) {
        url.searchParams.set(key, val);
    } else {
        url.searchParams.delete(key);
    }
    window.location.href = url.toString();
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
