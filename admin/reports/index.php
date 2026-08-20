<?php
/**
 * CampusVoice - Reports Hub
 */
require_once __DIR__ . '/../../includes/auth_check.php';
requireAdmin();
require_once __DIR__ . '/../../utils/helpers.php';

$pdo = db();
$stmt = $pdo->query("SELECT survey_id, title, category, status FROM surveys ORDER BY created_at DESC");
$surveys = $stmt->fetchAll();

// --- Student Analytics Queries ---
// 1. Top Metrics
$totalMembers = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$activeMembers = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status = 'active' AND must_change_password = 0")->fetchColumn();
$pendingPassword = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status = 'active' AND must_change_password = 1")->fetchColumn();
$updatedThisMonth = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE MONTH(updated_at) = MONTH(CURRENT_DATE()) AND YEAR(updated_at) = YEAR(CURRENT_DATE())")->fetchColumn();

// 2. Family Profile
$withSpouse = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE spouse_name IS NOT NULL AND TRIM(spouse_name) != ''")->fetchColumn();
$withChildren = (int)$pdo->query("SELECT COUNT(DISTINCT student_id) FROM student_dependents")->fetchColumn();

// 3. Civil Status Breakdown
$civilStatuses = ['Single', 'Married', 'Widowed', 'Separated', 'Divorced'];
$civilCounts = [];
foreach ($civilStatuses as $cs) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE civil_status = ?");
        $stmt->execute([$cs]);
        $civilCounts[$cs] = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        $civilCounts[$cs] = 0;
    }
}

// 4. Monthly Updates (Last 12 Months)
$monthlyUpdatesStmt = $pdo->query("
    SELECT DATE_FORMAT(updated_at, '%b %y') as month_label, COUNT(*) as count 
    FROM students 
    WHERE updated_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 12 MONTH) 
    GROUP BY YEAR(updated_at), MONTH(updated_at) 
    ORDER BY YEAR(updated_at) ASC, MONTH(updated_at) ASC
");
$monthlyUpdates = $monthlyUpdatesStmt->fetchAll();

// Pad the last 12 months in PHP to ensure continuous timeline
$timeline = [];
for ($i = 11; $i >= 0; $i--) {
    $date = new DateTime("first day of this month -$i months");
    $label = $date->format('M y');
    $timeline[$label] = 0;
}
foreach ($monthlyUpdates as $row) {
    if (isset($timeline[$row['month_label']])) {
        $timeline[$row['month_label']] = $row['count'];
    }
}

$pageTitle = 'Reports Hub';
require_once __DIR__ . '/../../includes/header.php';
?>

<!-- Breadcrumbs -->
<div class="breadcrumbs">
    <div class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard">Dashboard</a></div>
    <span class="breadcrumb-separator">▸</span>
    <div class="breadcrumb-item active">Reports Hub</div>
</div>

<div class="content-header">
    <div>
        <h2 class="content-title">Reports & Export Hub</h2>
        <p class="content-subtitle">Generate printable reports, participation statistics, and CSV exports</p>
    </div>
</div>

<div class="dashboard-grid">
    <div>
        <!-- Available Reports Cards -->
        <div class="card glass-card" style="margin-bottom: var(--space-6);">
            <div class="card-header">
                <h3 class="card-title">Survey Summary & Detailed Reports</h3>
            </div>
            <div class="card-body" style="padding: 0;">
                <div class="data-table-responsive">
                    <table class="data-table" style="min-width: 580px;">
                        <thead>
                            <tr>
                                <th>Survey Title</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th style="text-align: right; white-space: nowrap;">Export / Print</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $surveysCount = count($surveys);
                            $surveyIndex = 0;
                            foreach ($surveys as $s): 
                                $isLastRows = ($surveysCount > 2 && $surveyIndex >= $surveysCount - 2);
                            ?>
                            <tr>
                                <td class="font-semibold"><?= e($s['title']) ?></td>
                                <td><?= getCategoryBadge($s['category']) ?></td>
                                <td><?= getStatusBadge($s['status']) ?></td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div class="dropdown <?= $isLastRows ? 'dropdown-up' : '' ?>" style="display: inline-block;">
                                        <button class="btn btn-primary btn-sm">Export / Print <?= $isLastRows ? '▴' : '▾' ?></button>
                                        <div class="dropdown-menu">
                                            <a href="<?= BASE_URL ?>/admin/reports/<?= $s['survey_id'] ?>/print" target="_blank" class="dropdown-item">🖨️ Print</a>
                                            <a href="<?= BASE_URL ?>/admin/reports/<?= $s['survey_id'] ?>/print" target="_blank" class="dropdown-item">📄 Export PDF</a>
                                            <a href="<?= BASE_URL ?>/admin/reports/export?id=<?= $s['survey_id'] ?>" class="dropdown-item">📥 Export CSV</a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php 
                            $surveyIndex++;
                            endforeach; 
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div>
        <!-- Quick Report Types -->
        <div class="card glass-card">
            <div class="card-header">
                <h3 class="card-title">Report Types Included</h3>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <h4 class="font-semibold text-primary">1. Participation Report</h4>
                    <p class="text-secondary" style="font-size: var(--font-size-sm); margin-bottom: 0;">Overall student submission counts and department participation rates.</p>
                </div>

                <div class="mb-4">
                    <h4 class="font-semibold text-primary">2. Survey Summary Report</h4>
                    <p class="text-secondary" style="font-size: var(--font-size-sm); margin-bottom: 0;">Headline percentages, average rating metrics, and distribution overview.</p>
                </div>

                <div class="mb-4">
                    <h4 class="font-semibold text-primary">3. Detailed Qualitative Report</h4>
                    <p class="text-secondary" style="font-size: var(--font-size-sm); margin-bottom: 0;">Full text responses for Short Answer questions listed verbatim.</p>
                </div>

                <div>
                    <h4 class="font-semibold text-primary">4. Recommendation Report</h4>
                    <p class="text-secondary" style="font-size: var(--font-size-sm); margin-bottom: 0;">Auto-generated action items tied to flagged concerns.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ================= STUDENT ANALYTICS WIDGETS ================= -->
<div class="content-header" style="margin-top: 32px;">
    <div>
        <h2 class="content-title">Student Profile Analytics</h2>
        <p class="content-subtitle">Overview of student demographic distribution and profile updates</p>
    </div>
    <div class="content-actions">
        <!-- Print / Export Dropdown for Analytics -->
        <div class="dropdown" style="display: inline-block;">
            <button class="btn btn-primary" style="background: #8b5cf6; border: none; border-radius: 8px; padding: 10px 16px;">
                Export / Print Analytics ▾
            </button>
            <div class="dropdown-menu">
                <a href="#" onclick="window.print(); return false;" class="dropdown-item">🖨️ Print</a>
                <a href="#" onclick="window.print(); return false;" class="dropdown-item">📄 Export PDF</a>
                <a href="<?= BASE_URL ?>/admin/reports/export_analytics" class="dropdown-item">📥 Export CSV</a>
            </div>
        </div>
    </div>
</div>

<!-- Top Metrics Row -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 16px;">
    <!-- Total Members -->
    <div class="card glass-card" style="display: flex; align-items: center; gap: 16px; padding: 20px; border-left: 4px solid #3b82f6;">
        <div style="width: 48px; height: 48px; border-radius: 12px; background: #eff6ff; color: #3b82f6; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
        <div>
            <div style="font-size: 24px; font-weight: 800; color: #1e293b;"><?= number_format($totalMembers) ?></div>
            <div style="font-size: 10px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Total Members</div>
        </div>
    </div>

    <!-- Active Members -->
    <div class="card glass-card" style="display: flex; align-items: center; gap: 16px; padding: 20px; border-left: 4px solid #10b981;">
        <div style="width: 48px; height: 48px; border-radius: 12px; background: #ecfdf5; color: #10b981; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        </div>
        <div>
            <div style="font-size: 24px; font-weight: 800; color: #1e293b;"><?= number_format($activeMembers) ?></div>
            <div style="font-size: 10px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Active (Password Changed)</div>
        </div>
    </div>

    <!-- Pending Password Change -->
    <div class="card glass-card" style="display: flex; align-items: center; gap: 16px; padding: 20px; border-left: 4px solid #8b5cf6;">
        <div style="width: 48px; height: 48px; border-radius: 12px; background: #f5f3ff; color: #8b5cf6; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <div>
            <div style="font-size: 24px; font-weight: 800; color: #1e293b;"><?= number_format($pendingPassword) ?></div>
            <div style="font-size: 10px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Pending Password Change</div>
        </div>
    </div>

    <!-- Updated This Month -->
    <div class="card glass-card" style="display: flex; align-items: center; gap: 16px; padding: 20px; border-left: 4px solid #f59e0b;">
        <div style="width: 48px; height: 48px; border-radius: 12px; background: #fffbeb; color: #f59e0b; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
        </div>
        <div>
            <div style="font-size: 24px; font-weight: 800; color: #1e293b;"><?= number_format($updatedThisMonth) ?></div>
            <div style="font-size: 10px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em;">Updated This Month</div>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 16px; margin-bottom: 16px;">
    <!-- Family Profile -->
    <div class="card glass-card">
        <div class="card-header" style="border-bottom: none; padding-bottom: 0;">
            <h3 class="card-title" style="display: flex; align-items: center; gap: 8px; color: #1e293b; font-size: 16px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                Family Profile
            </h3>
        </div>
        <div class="card-body">
            <!-- With Spouse Info -->
            <div style="margin-bottom: 24px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 13px; font-weight: 600; color: #475569;">
                    <span>With Spouse Info</span>
                    <span style="color: #94a3b8; font-size: 12px;"><?= $withSpouse ?> / <?= max(1, $totalMembers) ?></span>
                </div>
                <div style="height: 6px; background: #f1f5f9; border-radius: 3px; overflow: hidden;">
                    <div style="height: 100%; width: <?= $totalMembers > 0 ? ($withSpouse/$totalMembers)*100 : 0 ?>%; background: #3b82f6; border-radius: 3px;"></div>
                </div>
            </div>
            
            <!-- With Children -->
            <div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 13px; font-weight: 600; color: #475569;">
                    <span>With Children</span>
                    <span style="color: #94a3b8; font-size: 12px;"><?= $withChildren ?> / <?= max(1, $totalMembers) ?></span>
                </div>
                <div style="height: 6px; background: #f1f5f9; border-radius: 3px; overflow: hidden;">
                    <div style="height: 100%; width: <?= $totalMembers > 0 ? ($withChildren/$totalMembers)*100 : 0 ?>%; background: #10b981; border-radius: 3px;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Civil Status -->
    <div class="card glass-card">
        <div class="card-header" style="border-bottom: none; padding-bottom: 0;">
            <h3 class="card-title" style="display: flex; align-items: center; gap: 8px; color: #1e293b; font-size: 16px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2"><circle cx="12" cy="7" r="4"/><path d="M5 22v-2a7 7 0 0 1 14 0v2"/><circle cx="12" cy="7" r="4"/></svg>
                Civil Status
            </h3>
        </div>
        <div class="card-body">
            <?php 
            $colors = ['#10b981', '#10b981', '#3b82f6', '#10b981', '#10b981']; 
            $i = 0;
            foreach ($civilStatuses as $cs): 
                $count = $civilCounts[$cs] ?? 0;
                $pct = $totalMembers > 0 ? ($count / $totalMembers) * 100 : 0;
            ?>
                <div style="margin-bottom: <?= $i < count($civilStatuses) - 1 ? '16px' : '0' ?>;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 12px; font-weight: 600; color: #475569;">
                        <span><?= $cs ?></span>
                        <span style="color: #94a3b8;"><?= $count ?></span>
                    </div>
                    <div style="height: 4px; background: #f1f5f9; border-radius: 2px; overflow: hidden;">
                        <div style="height: 100%; width: <?= $pct ?>%; background: <?= $colors[$i % count($colors)] ?>; border-radius: 2px;"></div>
                    </div>
                </div>
            <?php $i++; endforeach; ?>
        </div>
    </div>
</div>

<!-- Monthly Updates Chart -->
<div class="card glass-card" style="margin-bottom: 24px;">
    <div class="card-header" style="border-bottom: none; padding-bottom: 0;">
        <h3 class="card-title" style="display: flex; align-items: center; gap: 8px; color: #1e293b; font-size: 16px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            Monthly Updates (Last 12 Months)
        </h3>
    </div>
    <div class="card-body" style="padding-top: 24px; position: relative; overflow-x: auto;">
        <!-- CSS Bar Chart -->
        <div style="display: flex; justify-content: space-between; align-items: flex-end; height: 180px; padding-bottom: 30px; border-bottom: 1px solid #e2e8f0; position: relative; min-width: 600px;">
            <?php 
            $maxVal = empty($timeline) ? 1 : max(1, max(array_values($timeline)));
            foreach ($timeline as $label => $val): 
                $heightPct = ($val / $maxVal) * 100;
                if ($val > 0 && $heightPct < 5) $heightPct = 5;
            ?>
                <div style="display: flex; flex-direction: column; align-items: center; width: 6%; position: relative;">
                    <?php if ($val > 0): ?>
                        <span style="font-size: 10px; font-weight: 700; color: #1e293b; margin-bottom: 4px;"><?= $val ?></span>
                    <?php endif; ?>
                    <div style="width: 100%; max-width: 32px; background: #1d4ed8; border-radius: 4px 4px 0 0; height: <?= $heightPct ?>%; min-height: <?= $val > 0 ? '8px' : '0' ?>; transition: height 0.5s ease;"></div>
                    <span style="position: absolute; bottom: -24px; font-size: 10px; font-weight: 600; color: #64748b; white-space: nowrap;"><?= $label ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Print Styles Specific to this page -->
<style>
@media print {
    .app-sidebar, .header-right, .breadcrumbs, .dropdown, .content-actions { display: none !important; }
    .content-title { color: #000 !important; }
    .glass-card { box-shadow: none !important; border: 1px solid #ccc !important; page-break-inside: avoid; }
    body { background: white !important; }
}
</style>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
