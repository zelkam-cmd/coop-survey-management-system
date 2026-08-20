<?php
/**
 * CampusVoice — Student Detail / Complete Member Dossier & Survey History
 */
require_once __DIR__ . '/../../includes/auth_check.php';
requireAdmin();
require_once __DIR__ . '/../../utils/helpers.php';

$studentId = (int)($_GET['id'] ?? 0);
$pdo = db();

$stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student) {
    setToast('Error', 'Student record not found.', 'error');
    redirect(BASE_URL . '/admin/students');
}

// Fetch dependents
$depStmt = $pdo->prepare("SELECT * FROM student_dependents WHERE student_id = ? ORDER BY dependent_id ASC");
$depStmt->execute([$studentId]);
$dependents = $depStmt->fetchAll();

// Fetch references
$refStmt = $pdo->prepare("SELECT * FROM student_references WHERE student_id = ? ORDER BY reference_id ASC");
$refStmt->execute([$studentId]);
$references = $refStmt->fetchAll();

// Fetch response history per survey
$stmt = $pdo->prepare("
    SELECT s.survey_id, s.title as survey_title, s.category, r.submitted_at, COUNT(r.response_id) as answered_questions
    FROM responses r
    JOIN surveys s ON r.survey_id = s.survey_id
    WHERE r.student_id = ?
    GROUP BY s.survey_id, s.title, s.category, r.submitted_at
    ORDER BY r.submitted_at DESC
");
$stmt->execute([$studentId]);
$history = $stmt->fetchAll();

$avatarUrl = getStudentAvatarUrl($student);
$sigUrl = (!empty($student['signature_image']) && file_exists(__DIR__ . '/../../' . ltrim($student['signature_image'], '/'))) 
    ? BASE_URL . '/' . ltrim($student['signature_image'], '/') 
    : null;

$pageTitle = 'Student Dossier: ' . $student['full_name'];
require_once __DIR__ . '/../../includes/header.php';
?>

<!-- Breadcrumbs -->
<div class="breadcrumbs">
    <div class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard">Dashboard</a></div>
    <span class="breadcrumb-separator">▸</span>
    <div class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/students">Student Registry</a></div>
    <span class="breadcrumb-separator">▸</span>
    <div class="breadcrumb-item active"><?= e($student['full_name']) ?></div>
</div>

<!-- Header Hero Card -->
<div class="card glass-card mb-6" style="padding: 24px;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
        <div style="display: flex; align-items: center; gap: 20px;">
            <div style="width: 84px; height: 84px; border-radius: 16px; overflow: hidden; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: 700; color: var(--color-primary); border: 2px solid white; box-shadow: var(--shadow-sm);">
                <?php if ($avatarUrl): ?>
                    <img src="<?= $avatarUrl ?>" alt="Avatar" style="width: 100%; height: 100%; object-fit: cover;">
                <?php else: ?>
                    <?= getInitials($student['full_name']) ?>
                <?php endif; ?>
            </div>
            <div>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 4px;">
                    <h2 style="font-size: var(--font-size-2xl); font-weight: 800; color: var(--color-text-primary); margin: 0;"><?= e($student['full_name']) ?></h2>
                    <?= getUserStatusBadge($student['status']) ?>
                </div>
                <div style="font-size: 13px; color: var(--color-text-secondary); display: flex; gap: 12px; flex-wrap: wrap;">
                    <span><strong>Student ID:</strong> <?= e($student['student_number']) ?></span>
                    <span>•</span>
                    <span>🎓 <?= e($student['department'] ?: 'BulSU CICT') ?></span>
                    <span>•</span>
                    <span><?= e($student['year_level'] ?: 'Student') ?></span>
                </div>
            </div>
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="<?= BASE_URL ?>/admin/students/<?= $student['student_id'] ?>/edit" class="btn btn-primary btn-sm">
                ✏️ Edit Record
            </a>
            <a href="<?= BASE_URL ?>/admin/students/<?= $student['student_id'] ?>/print" target="_blank" class="btn btn-secondary btn-sm">
                🖨️ Print SIS
            </a>
            <a href="<?= BASE_URL ?>/admin/students/reset_password?id=<?= $student['student_id'] ?>" class="btn btn-warning btn-sm" onclick="return confirm('Reset password to Student ID?');">
                🔑 Reset Password
            </a>
            <a href="<?= BASE_URL ?>/admin/students/<?= $student['student_id'] ?>/delete" class="btn btn-ghost btn-sm text-error" onclick="return confirm('Permanently delete student <?= e(addslashes($student['full_name'])) ?>? This cannot be undone.');">
                🗑️ Delete Record
            </a>
        </div>
    </div>
</div>

<div class="dashboard-grid">
    <!-- Left Column: Personal, Family & References -->
    <div style="display: flex; flex-direction: column; gap: 24px;">
        
        <!-- Personal & Demographic Details -->
        <div class="card glass-card">
            <div class="card-header">
                <h3 class="card-title">👤 I. Personal & Demographic Details</h3>
            </div>
            <div class="card-body" style="padding: 0;">
                <div class="data-table-responsive">
                    <table class="data-table">
                        <tbody>
                            <tr>
                                <td style="width: 25%; font-weight: 600; background: #f8fafc;">First Name:</td>
                                <td style="width: 25%;"><?= e($student['first_name'] ?: '—') ?></td>
                                <td style="width: 25%; font-weight: 600; background: #f8fafc;">Middle Name:</td>
                                <td style="width: 25%;"><?= e($student['middle_name'] ?: '—') ?></td>
                            </tr>
                            <tr>
                                <td style="font-weight: 600; background: #f8fafc;">Last Name:</td>
                                <td><?= e($student['last_name'] ?: '—') ?></td>
                                <td style="font-weight: 600; background: #f8fafc;">Extension (Suffix):</td>
                                <td><?= e($student['extension_name'] ?: '—') ?></td>
                            </tr>
                            <tr>
                                <td style="font-weight: 600; background: #f8fafc;">Civil Status:</td>
                                <td><?= e($student['civil_status']) ?></td>
                                <td style="font-weight: 600; background: #f8fafc;">Birthdate & Age:</td>
                                <td><?= e(formatDate($student['birthdate'])) ?> (<?= e($student['age'] ?: calculateAge($student['birthdate']) ?: '—') ?> yrs old)</td>
                            </tr>
                            <tr>
                                <td style="font-weight: 600; background: #f8fafc;">Permanent Address:</td>
                                <td colspan="3"><?= e($student['address'] ?: '—') ?></td>
                            </tr>
                            <tr>
                                <td style="font-weight: 600; background: #f8fafc;">Mobile Number:</td>
                                <td><?= e($student['contact_number'] ?: '—') ?></td>
                                <td style="font-weight: 600; background: #f8fafc;">Email Address:</td>
                                <td><?= e($student['email'] ?: '—') ?></td>
                            </tr>
                            <tr>
                                <td style="font-weight: 600; background: #f8fafc;">Occupation:</td>
                                <td><?= e($student['occupation'] ?: 'Student') ?></td>
                                <td style="font-weight: 600; background: #f8fafc;">Employer:</td>
                                <td><?= e($student['employer'] ?: '—') ?></td>
                            </tr>
                            <?php if (!empty($student['employer_address'])): ?>
                            <tr>
                                <td style="font-weight: 600; background: #f8fafc;">Employer Address:</td>
                                <td colspan="3"><?= e($student['employer_address']) ?></td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Family Background & Dependents -->
        <div class="card glass-card">
            <div class="card-header">
                <h3 class="card-title">👨‍👩‍👧 II. Family Background & Dependents</h3>
            </div>
            <div class="card-body">
                <div class="data-table-responsive mb-4">
                    <table class="data-table">
                        <tbody>
                            <tr>
                                <td style="width: 25%; font-weight: 600; background: #f8fafc;">Father's Name:</td>
                                <td style="width: 25%;"><?= e($student['father_name'] ?: '—') ?></td>
                                <td style="width: 25%; font-weight: 600; background: #f8fafc;">Mother's Maiden Name:</td>
                                <td style="width: 25%;"><?= e($student['mother_name'] ?: '—') ?></td>
                            </tr>
                            <tr>
                                <td style="font-weight: 600; background: #f8fafc;">Spouse Name:</td>
                                <td><?= e($student['spouse_name'] ?: '—') ?></td>
                                <td style="font-weight: 600; background: #f8fafc;">Spouse Occupation:</td>
                                <td><?= e($student['spouse_occupation'] ?: '—') ?></td>
                            </tr>
                            <?php if (!empty($student['spouse_employer'])): ?>
                            <tr>
                                <td style="font-weight: 600; background: #f8fafc;">Spouse Employer:</td>
                                <td colspan="3"><?= e($student['spouse_employer']) ?></td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div style="font-weight: 700; font-size: 13px; color: var(--color-text-secondary); margin-bottom: 8px;">Registered Children / Dependents:</div>
                <?php if (empty($dependents)): ?>
                    <div style="font-size: 12px; color: #94a3b8; font-style: italic;">No dependents registered.</div>
                <?php else: ?>
                    <div class="data-table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Child Full Name</th>
                                    <th style="width: 140px;">Age</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dependents as $dep): ?>
                                <tr>
                                    <td><?= e($dep['child_name']) ?></td>
                                    <td><?= e($dep['child_age']) ?> years old</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Character References -->
        <div class="card glass-card">
            <div class="card-header">
                <h3 class="card-title">📑 III. Character / Faculty References</h3>
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (empty($references)): ?>
                    <div class="p-4" style="font-size: 12px; color: #94a3b8; font-style: italic;">No references listed.</div>
                <?php else: ?>
                    <div class="data-table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Reference Name</th>
                                    <th>Relationship / Affiliation</th>
                                    <th>Contact Number</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($references as $ref): ?>
                                <tr>
                                    <td class="font-semibold"><?= e($ref['reference_name']) ?></td>
                                    <td><?= e($ref['relationship_or_affiliation'] ?: 'Faculty / Member') ?></td>
                                    <td><?= e($ref['contact_number']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- Right Column: Survey Submissions & Account Meta -->
    <div style="display: flex; flex-direction: column; gap: 24px;">
        
        <!-- Account Status Card -->
        <div class="card glass-card">
            <div class="card-header">
                <h3 class="card-title">⚙️ Account Status</h3>
            </div>
            <div class="card-body">
                <div class="profile-detail-row">
                    <div class="profile-detail-label">Status:</div>
                    <div class="profile-detail-value"><?= getUserStatusBadge($student['status']) ?></div>
                </div>
                <div class="profile-detail-row">
                    <div class="profile-detail-label">Must Change PW:</div>
                    <div class="profile-detail-value"><?= $student['must_change_password'] ? '<span class="badge badge-warning">Yes (Pending)</span>' : '<span class="badge badge-success">No (Completed)</span>' ?></div>
                </div>
                <div class="profile-detail-row">
                    <div class="profile-detail-label">Failed Attempts:</div>
                    <div class="profile-detail-value"><?= (int)$student['failed_login_attempts'] ?></div>
                </div>
                <div class="profile-detail-row">
                    <div class="profile-detail-label">Account Created:</div>
                    <div class="profile-detail-value"><?= formatDate($student['created_at']) ?></div>
                </div>
                <div class="profile-detail-row">
                    <div class="profile-detail-label">Last Profile Update:</div>
                    <div class="profile-detail-value"><?= $student['updated_at'] ? formatDateTime($student['updated_at']) : 'Never' ?></div>
                </div>

                <?php if ($sigUrl): ?>
                <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid #e2e8f0; text-align: center;">
                    <div style="font-size: 11px; font-weight: 700; color: #64748b; margin-bottom: 6px;">DIGITAL SIGNATURE ON FILE</div>
                    <img src="<?= $sigUrl ?>" alt="Signature" style="max-height: 50px; max-width: 100%;">
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Survey Submission History -->
        <div class="card glass-card">
            <div class="card-header">
                <h3 class="card-title">📊 Survey Activity History</h3>
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (empty($history)): ?>
                    <div class="empty-state">
                        <div class="empty-state-title">No submissions</div>
                        <p class="empty-state-description">No survey responses submitted yet.</p>
                    </div>
                <?php else: ?>
                    <div class="data-table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Survey</th>
                                    <th>Date</th>
                                    <th>Answers</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($history as $item): ?>
                                <tr>
                                    <td class="font-semibold"><?= e($item['survey_title']) ?></td>
                                    <td><span style="font-size: 11px;"><?= formatDate($item['submitted_at']) ?></span></td>
                                    <td><span class="badge badge-success"><?= $item['answered_questions'] ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
