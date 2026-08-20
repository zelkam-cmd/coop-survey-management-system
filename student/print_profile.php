<?php
/**
 * CampusVoice — Official Printable Student Information Sheet (SIS) / Member Profile
 * Formatted for clean A4 printing with institutional header, 2x2 photo box, and signature section.
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireRole(ROLE_STUDENT);
require_once __DIR__ . '/../utils/helpers.php';

$pdo = db();
$studentId = getCurrentUserId();

// Fetch student details
$stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student) {
    die("Student record not found.");
}

// Fetch dependents
$depStmt = $pdo->prepare("SELECT * FROM student_dependents WHERE student_id = ? ORDER BY dependent_id ASC");
$depStmt->execute([$studentId]);
$dependents = $depStmt->fetchAll();

// Fetch references
$refStmt = $pdo->prepare("SELECT * FROM student_references WHERE student_id = ? ORDER BY reference_id ASC");
$refStmt->execute([$studentId]);
$references = $refStmt->fetchAll();

$avatarUrl = getStudentAvatarUrl($student);
$sigUrl = (!empty($student['signature_image']) && file_exists(__DIR__ . '/../' . ltrim($student['signature_image'], '/'))) 
    ? BASE_URL . '/' . ltrim($student['signature_image'], '/') 
    : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Information Sheet — <?= e($student['full_name']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', Arial, sans-serif;
            color: #1e293b;
            background: #f8fafc;
            font-size: 11pt;
            line-height: 1.4;
            padding: 20px;
        }
        .print-page {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 36px 40px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border-radius: 8px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 14px;
            margin-bottom: 20px;
            position: relative;
        }
        .univ-title {
            font-size: 15pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #0f172a;
        }
        .college-title {
            font-size: 11pt;
            font-weight: 600;
            color: #334155;
            margin-top: 2px;
        }
        .doc-title {
            font-size: 13pt;
            font-weight: 800;
            color: #0369a1;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-top: 8px;
        }
        .meta-bar {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            gap: 20px;
        }
        .photo-box {
            width: 120px;
            height: 120px;
            border: 2px solid #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            flex-shrink: 0;
            text-align: center;
            overflow: hidden;
            font-size: 10pt;
            font-weight: 700;
            color: #64748b;
        }
        .photo-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .section-heading {
            background: #f1f5f9;
            border-left: 4px solid #0369a1;
            padding: 4px 10px;
            font-size: 10.5pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #0f172a;
            margin: 14px 0 8px;
        }
        table.info-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.info-grid td {
            padding: 5px 8px;
            vertical-align: top;
            font-size: 10pt;
            border: 1px solid #e2e8f0;
        }
        td.label {
            font-weight: 600;
            color: #475569;
            background: #f8fafc;
            width: 25%;
        }
        td.val {
            color: #0f172a;
            font-weight: 500;
            width: 25%;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        table.data-table th {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            font-size: 9.5pt;
            text-align: left;
            font-weight: 700;
        }
        table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 8px;
            font-size: 9.5pt;
        }
        .cert-clause {
            font-size: 9pt;
            color: #475569;
            margin-top: 20px;
            padding: 10px 14px;
            background: #f8fafc;
            border-left: 3px solid #cbd5e1;
            line-height: 1.4;
            font-style: italic;
        }
        .signatures {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 36px;
            padding-top: 10px;
        }
        .sig-block {
            text-align: center;
            width: 220px;
        }
        .sig-img {
            max-height: 50px;
            margin-bottom: -10px;
        }
        .sig-line {
            border-bottom: 1.5px solid #0f172a;
            margin-bottom: 4px;
            height: 35px;
        }
        .sig-name {
            font-size: 10pt;
            font-weight: 700;
            text-transform: uppercase;
        }
        .sig-title {
            font-size: 8.5pt;
            color: #64748b;
        }
        .no-print-bar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: #0f172a;
            color: white;
            padding: 12px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            z-index: 1000;
        }
        .btn-print {
            background: #0284c7;
            color: white;
            border: none;
            padding: 8px 18px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
        }
        .btn-back {
            color: #94a3b8;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
        }
        .btn-back:hover { color: white; }

        @media print {
            .no-print-bar { display: none !important; }
            body { background: white; padding: 0; }
            .print-page { box-shadow: none; padding: 0; max-width: 100%; border-radius: 0; }
            @page { margin: 1.2cm; size: A4; }
        }
    </style>
</head>
<body>

<div class="no-print-bar">
    <a href="<?= BASE_URL ?>/student/profile" class="btn-back">← Back to Profile</a>
    <div style="font-weight: 700; font-size: 14px;">Official Student Information Sheet</div>
    <button class="btn-print" onclick="window.print()">🖨️ Print / Save as PDF</button>
</div>

<div style="height: 50px;" class="no-print"></div>

<div class="print-page">
    
    <!-- Institutional Header -->
    <div class="header">
        <div class="univ-title"><?= APP_SCHOOL ?></div>
        <div class="college-title">College of Information and Communications Technology</div>
        <div class="doc-title">Official Student Information Sheet (SIS)</div>
        <div style="font-size: 9pt; color: #64748b; margin-top: 4px;">Student Voice & Demographics Registry • Generated on <?= date('F d, Y') ?></div>
    </div>

    <!-- Meta / Identification Bar -->
    <div class="meta-bar">
        <div style="flex: 1;">
            <table class="info-grid">
                <tr>
                    <td class="label" style="width: 35%;">Student ID / Account:</td>
                    <td class="val" style="width: 65%; font-weight: 700; color: #0369a1; font-size: 11pt;"><?= e($student['student_number']) ?></td>
                </tr>
                <tr>
                    <td class="label">Full Name:</td>
                    <td class="val" style="font-weight: 700;"><?= e($student['full_name']) ?></td>
                </tr>
                <tr>
                    <td class="label">College / Dept:</td>
                    <td class="val"><?= e($student['department'] ?: 'BulSU CICT') ?></td>
                </tr>
                <tr>
                    <td class="label">Year Level:</td>
                    <td class="val"><?= e($student['year_level'] ?: 'Student') ?></td>
                </tr>
            </table>
        </div>
        <div class="photo-box">
            <?php if ($avatarUrl): ?>
                <img src="<?= $avatarUrl ?>" alt="2x2 ID Photo">
            <?php else: ?>
                <span>2×2 ID PHOTO</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Section 1: Personal Information -->
    <div class="section-heading">I. Personal Information</div>
    <table class="info-grid">
        <tr>
            <td class="label">Last Name:</td>
            <td class="val"><?= e($student['last_name']) ?></td>
            <td class="label">First Name:</td>
            <td class="val"><?= e($student['first_name']) ?></td>
        </tr>
        <tr>
            <td class="label">Middle Name:</td>
            <td class="val"><?= e($student['middle_name'] ?: '—') ?></td>
            <td class="label">Extension Name:</td>
            <td class="val"><?= e($student['extension_name'] ?: '—') ?></td>
        </tr>
        <tr>
            <td class="label">Civil Status:</td>
            <td class="val"><?= e($student['civil_status']) ?></td>
            <td class="label">Birthdate & Age:</td>
            <td class="val"><?= e(formatDate($student['birthdate'])) ?> (<?= e($student['age'] ?: calculateAge($student['birthdate']) ?: '—') ?> yrs old)</td>
        </tr>
        <tr>
            <td class="label">Permanent Address:</td>
            <td class="val" colspan="3"><?= e($student['address'] ?: '—') ?></td>
        </tr>
        <tr>
            <td class="label">Contact Number:</td>
            <td class="val"><?= e($student['contact_number'] ?: '—') ?></td>
            <td class="label">Email Address:</td>
            <td class="val"><?= e($student['email'] ?: '—') ?></td>
        </tr>
        <tr>
            <td class="label">Occupation:</td>
            <td class="val"><?= e($student['occupation'] ?: 'Student') ?></td>
            <td class="label">Employer:</td>
            <td class="val"><?= e($student['employer'] ?: '—') ?></td>
        </tr>
        <?php if (!empty($student['employer_address'])): ?>
        <tr>
            <td class="label">Employer Address:</td>
            <td class="val" colspan="3"><?= e($student['employer_address']) ?></td>
        </tr>
        <?php endif; ?>
    </table>

    <!-- Section 2: Family & Spouse Information -->
    <div class="section-heading">II. Family Background & Dependents</div>
    <table class="info-grid">
        <tr>
            <td class="label">Father's Name:</td>
            <td class="val"><?= e($student['father_name'] ?: '—') ?></td>
            <td class="label">Mother's Maiden Name:</td>
            <td class="val"><?= e($student['mother_name'] ?: '—') ?></td>
        </tr>
        <tr>
            <td class="label">Spouse Name:</td>
            <td class="val"><?= e($student['spouse_name'] ?: '—') ?></td>
            <td class="label">Spouse Occupation:</td>
            <td class="val"><?= e($student['spouse_occupation'] ?: '—') ?></td>
        </tr>
        <?php if (!empty($student['spouse_employer'])): ?>
        <tr>
            <td class="label">Spouse Employer:</td>
            <td class="val" colspan="3"><?= e($student['spouse_employer']) ?></td>
        </tr>
        <?php endif; ?>
    </table>

    <!-- Children / Dependents Table -->
    <div style="font-weight: 700; font-size: 9.5pt; color: #334155; margin-top: 6px; margin-bottom: 4px;">Children / Dependents:</div>
    <?php if (empty($dependents)): ?>
        <div style="font-size: 9pt; color: #64748b; padding: 4px 8px; font-style: italic;">No dependents registered.</div>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 70%;">Child / Dependent Full Name</th>
                    <th style="width: 30%;">Age</th>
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
    <?php endif; ?>

    <!-- Section 3: References -->
    <div class="section-heading">III. Character / Member References</div>
    <?php if (empty($references)): ?>
        <div style="font-size: 9pt; color: #64748b; padding: 4px 8px; font-style: italic;">No references listed.</div>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 40%;">Reference Person Full Name</th>
                    <th style="width: 35%;">Affiliation / Relationship</th>
                    <th style="width: 25%;">Contact Number</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($references as $ref): ?>
                <tr>
                    <td style="font-weight: 600;"><?= e($ref['reference_name']) ?></td>
                    <td><?= e($ref['relationship_or_affiliation'] ?: 'Faculty / Member') ?></td>
                    <td><?= e($ref['contact_number']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <!-- Certification Clause -->
    <div class="cert-clause">
        "I hereby certify that all information provided in this Information Sheet is true, correct, and complete to the best of my knowledge and belief. I understand that any false statement or omission may be grounds for disciplinary action or invalidation of official records."
    </div>

    <!-- Signatures -->
    <div class="signatures">
        <div class="sig-block">
            <div class="sig-line">
                <?php if ($sigUrl): ?>
                    <img src="<?= $sigUrl ?>" alt="Signature" class="sig-img">
                <?php endif; ?>
            </div>
            <div class="sig-name"><?= e($student['full_name']) ?></div>
            <div class="sig-title">Student / Member Signature</div>
        </div>

        <div class="sig-block">
            <div class="sig-line"></div>
            <div class="sig-name">Authorized Registrar / Staff</div>
            <div class="sig-title">Verified & Recorded By</div>
        </div>
    </div>

</div>

</body>
</html>
