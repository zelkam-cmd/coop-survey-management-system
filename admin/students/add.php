<?php
/**
 * CampusVoice — Add Student Account & Information Sheet
 */
require_once __DIR__ . '/../../includes/auth_check.php';
requireAdmin();
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../utils/helpers.php';

$error = '';
$studentNumber = '';
$firstName = '';
$middleName = '';
$lastName = '';
$extensionName = '';
$civilStatus = 'Single';
$birthdate = '';
$address = '';
$contactNumber = '';
$email = '';
$department = '';
$yearLevel = '1st Year';

$validDepartments = [
    'College of Architecture and Fine Arts (CAFA)',
    'College of Arts and Letters (CAL)',
    'College of Business Education and Accountancy (CBEA)',
    'College of Criminal Justice Education (CCJE)',
    'College of Hospitality and Tourism Management (CHTM)',
    'College of Information and Communications Technology (CICT)',
    'College of Industrial Technology (CIT)',
    'College of Law (CLaw)',
    'College of Nursing (CN)',
    'College of Engineering (COE)',
    'College of Professional Teacher Education (CPTED)',
    'College of Science (CS)',
    'College of Sports, Exercise and Recreation (CSER)',
    'College of Social Sciences and Philosophy (CSSP)',
    'Graduate School (GS)'
];

$validYearLevels = [
    '1st Year',
    '2nd Year',
    '3rd Year',
    '4th Year',
    'Postgraduate'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCSRF();

    $studentNumber = trim($_POST['student_number'] ?? '');
    $firstName     = trim($_POST['first_name'] ?? '');
    $middleName    = trim($_POST['middle_name'] ?? '');
    $lastName      = trim($_POST['last_name'] ?? '');
    $extensionName = trim($_POST['extension_name'] ?? '');
    $civilStatus   = trim($_POST['civil_status'] ?? 'Single');
    $birthdate     = trim($_POST['birthdate'] ?? '');
    $address       = trim($_POST['address'] ?? '');
    $contactNumber = trim($_POST['contact_number'] ?? '');
    $email         = trim($_POST['email'] ?? '');
    $department    = trim($_POST['department'] ?? '');
    $yearLevel     = trim($_POST['year_level'] ?? '1st Year');

    $age = calculateAge($birthdate);
    $fullNameParts = array_filter([$firstName, $middleName, $lastName, $extensionName]);
    $fullName = implode(' ', $fullNameParts);

    if (empty($studentNumber) || empty($firstName) || empty($lastName)) {
        $error = 'Student ID Number, First Name, and Last Name are required.';
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $pdo = db();
        
        // Check uniqueness
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE student_number = ?");
        $stmt->execute([$studentNumber]);
        if ($stmt->fetchColumn() > 0) {
            $error = 'A student with this ID Number already exists.';
        } else {
            // Default password is set to Student ID Number
            $defaultHash = password_hash($studentNumber, PASSWORD_BCRYPT);

            $stmt = $pdo->prepare("
                INSERT INTO students (
                    student_number, full_name, first_name, middle_name, last_name, extension_name,
                    civil_status, birthdate, age, address, contact_number, email,
                    password_hash, must_change_password, department, year_level, status, created_at
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, 'active', NOW())
            ");
            $stmt->execute([
                $studentNumber, $fullName, $firstName, $middleName, $lastName, $extensionName,
                $civilStatus, $birthdate ?: null, $age, $address, $contactNumber, $email,
                $defaultHash, $department, $yearLevel
            ]);
            $newId = $pdo->lastInsertId();

            // Insert 2 initial blank reference slots
            $pdo->prepare("INSERT INTO student_references (student_id, reference_name, relationship_or_affiliation, contact_number) VALUES (?, 'Faculty Adviser', 'Faculty / Instructor', '09170000000')")->execute([$newId]);
            $pdo->prepare("INSERT INTO student_references (student_id, reference_name, relationship_or_affiliation, contact_number) VALUES (?, 'Department Chair', 'College Department', '09180000000')")->execute([$newId]);

            logActivity(getCurrentUserId(), ROLE_ADMIN, 'add_student', "Created student account and demographic record: {$studentNumber} ({$fullName})", 'student', $newId);
            setToast('Success', "Student {$fullName} added! Default password is set to their Student ID.", 'success');

            redirect(BASE_URL . '/admin/students/' . $newId);
        }
    }
}

$pageTitle = 'Add New Student Record';
require_once __DIR__ . '/../../includes/header.php';
?>

<!-- Breadcrumbs -->
<div class="breadcrumbs">
    <div class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard">Dashboard</a></div>
    <span class="breadcrumb-separator">▸</span>
    <div class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/students">Student Registry</a></div>
    <span class="breadcrumb-separator">▸</span>
    <div class="breadcrumb-item active">Add Student</div>
</div>

<div style="max-width: 800px;">
    <div class="card glass-card">
        <div class="card-header">
            <h2 class="card-title">Add New Student Account & Registry Record</h2>
            <p style="font-size: 13px; color: var(--color-text-secondary); margin-top: 4px;">Creates the student profile. Default password will equal the Student ID Number.</p>
        </div>
        <div class="card-body">
            <?php if ($error): ?>
                <div class="alert alert-error" style="margin-bottom: var(--space-5);"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" id="add-student-form" novalidate>
                <?php csrfField(); ?>

                <!-- Student ID / Account Number -->
                <div class="form-group">
                    <label for="student_number" class="form-label">Student ID / Account Number <span class="required">*</span></label>
                    <input type="text" id="student_number" name="student_number" class="form-input" placeholder="e.g. STU-2024-006" value="<?= e($studentNumber) ?>" required autofocus>
                    <div class="form-hint">Used as login username. Initial default password will equal this ID.</div>
                </div>

                <!-- Names Breakdown -->
                <div class="form-row">
                    <div class="form-group" style="flex: 1.2;">
                        <label for="first_name" class="form-label">First Name <span class="required">*</span></label>
                        <input type="text" id="first_name" name="first_name" class="form-input" placeholder="e.g. Juan" value="<?= e($firstName) ?>" required>
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label for="middle_name" class="form-label">Middle Name</label>
                        <input type="text" id="middle_name" name="middle_name" class="form-input" placeholder="e.g. Santos" value="<?= e($middleName) ?>">
                    </div>
                    <div class="form-group" style="flex: 1.2;">
                        <label for="last_name" class="form-label">Last Name <span class="required">*</span></label>
                        <input type="text" id="last_name" name="last_name" class="form-input" placeholder="e.g. Dela Cruz" value="<?= e($lastName) ?>" required>
                    </div>
                    <div class="form-group" style="flex: 0.6;">
                        <label for="extension_name" class="form-label">Ext</label>
                        <input type="text" id="extension_name" name="extension_name" class="form-input" placeholder="e.g. Jr." value="<?= e($extensionName) ?>">
                    </div>
                </div>

                <!-- Civil Status & Birthdate -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="civil_status" class="form-label">Civil Status <span class="required">*</span></label>
                        <select id="civil_status" name="civil_status" class="form-select" required>
                            <option value="Single" <?= $civilStatus === 'Single' ? 'selected' : '' ?>>Single</option>
                            <option value="Married" <?= $civilStatus === 'Married' ? 'selected' : '' ?>>Married</option>
                            <option value="Widowed" <?= $civilStatus === 'Widowed' ? 'selected' : '' ?>>Widowed</option>
                            <option value="Separated" <?= $civilStatus === 'Separated' ? 'selected' : '' ?>>Separated</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="birthdate" class="form-label">Birthdate</label>
                        <input type="date" id="birthdate" name="birthdate" class="form-input" value="<?= e($birthdate) ?>" min="1900-01-01" max="<?= date('Y') ?>-12-31">
                    </div>
                </div>

                <!-- Address -->
                <div class="form-group">
                    <label for="address" class="form-label">Permanent Address</label>
                    <textarea id="address" name="address" class="form-textarea" rows="2" placeholder="e.g. Malolos, Bulacan"><?= e($address) ?></textarea>
                </div>

                <!-- Department and Year Level -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="department" class="form-label">Department / College</label>
                        <select id="department" name="department" class="form-select">
                            <option value="" disabled <?= empty($department) ? 'selected' : '' ?>>Select College</option>
                            <?php foreach ($validDepartments as $dept): ?>
                                <option value="<?= e($dept) ?>" <?= $department === $dept ? 'selected' : '' ?>><?= e($dept) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="year_level" class="form-label">Year Level</label>
                        <select id="year_level" name="year_level" class="form-select">
                            <?php foreach ($validYearLevels as $yl): ?>
                                <option value="<?= e($yl) ?>" <?= $yearLevel === $yl ? 'selected' : '' ?>><?= e($yl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Contact & Email -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="contact_number" class="form-label">Mobile / Contact Number</label>
                        <input type="text" id="contact_number" name="contact_number" class="form-input" placeholder="e.g. 09171234567" value="<?= e($contactNumber) ?>">
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" id="email" name="email" class="form-input" placeholder="e.g. student@bulsu.edu.ph" value="<?= e($email) ?>">
                    </div>
                </div>

                <div style="display: flex; gap: var(--space-3); margin-top: var(--space-6);">
                    <button type="submit" class="btn btn-primary btn-lg">Create Student Account</button>
                    <a href="<?= BASE_URL ?>/admin/students" class="btn btn-secondary btn-lg">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
