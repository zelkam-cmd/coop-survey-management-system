<?php
/**
 * CampusVoice — Student Profile / Personal Information Updating System
 * Fully implements the Web-Based Personal Information Updating System requirements.
 */
require_once __DIR__ . '/../includes/auth_check.php';
requireRole(ROLE_STUDENT);
checkPasswordChange();
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../utils/helpers.php';

$pdo = db();
$studentId = getCurrentUserId();
$error = '';
$activeTab = $_GET['tab'] ?? 'personal';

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

$validCivilStatuses = ['Single', 'Married', 'Widowed', 'Separated'];

// Handle profile update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCSRF();

    $firstName     = trim($_POST['first_name'] ?? '');
    $middleName    = trim($_POST['middle_name'] ?? '');
    $lastName      = trim($_POST['last_name'] ?? '');
    $extensionName = trim($_POST['extension_name'] ?? '');
    $civilStatus   = trim($_POST['civil_status'] ?? 'Single');
    $birthdate     = trim($_POST['birthdate'] ?? '');
    $address       = trim($_POST['address'] ?? '');
    $email         = trim($_POST['email'] ?? '');
    $contactNumber = trim($_POST['contact_number'] ?? '');
    $contactInfo   = trim($_POST['contact_info'] ?? '');
    $department    = trim($_POST['department'] ?? '');
    $yearLevel     = trim($_POST['year_level'] ?? '');
    
    // Employment info
    $occupation      = trim($_POST['occupation'] ?? 'Student');
    $employer        = trim($_POST['employer'] ?? '');
    $employerAddress = trim($_POST['employer_address'] ?? '');

    // Family info
    $fatherName       = trim($_POST['father_name'] ?? '');
    $motherName       = trim($_POST['mother_name'] ?? '');
    $spouseName       = trim($_POST['spouse_name'] ?? '');
    $spouseOccupation = trim($_POST['spouse_occupation'] ?? '');
    $spouseEmployer   = trim($_POST['spouse_employer'] ?? '');

    // References (Array of 2)
    $refNames    = $_POST['ref_name'] ?? [];
    $refAffils   = $_POST['ref_affiliation'] ?? [];
    $refContacts = $_POST['ref_contact'] ?? [];

    // Children / Dependents (Arrays)
    $childNames = $_POST['child_name'] ?? [];
    $childAges  = $_POST['child_age'] ?? [];

    // Compute age
    $age = calculateAge($birthdate);

    // Compute full name
    $fullNameParts = array_filter([$firstName, $middleName, $lastName, $extensionName]);
    $fullName = implode(' ', $fullNameParts);

    // Validations
    if (empty($firstName) || empty($lastName)) {
        $error = 'First Name and Last Name are required.';
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (empty($department) || !in_array($department, $validDepartments)) {
        $error = 'Please select a valid Department / College.';
    } elseif (empty($yearLevel) || !in_array($yearLevel, $validYearLevels)) {
        $error = 'Please select a valid Year Level.';
    } elseif (!in_array($civilStatus, $validCivilStatuses)) {
        $error = 'Please select a valid Civil Status.';
    } else {
        // Fetch current photo paths for retention
        $curr = $pdo->prepare("SELECT profile_photo, signature_image FROM students WHERE student_id = ?");
        $curr->execute([$studentId]);
        $currentRecord = $curr->fetch();
        $profilePhoto = $currentRecord['profile_photo'] ?? null;
        $signatureImage = $currentRecord['signature_image'] ?? null;

        // Handle Photo Upload
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = uploadStudentPhoto($_FILES['photo'], $studentId);
            if (!$uploadResult['success']) {
                $error = $uploadResult['error'];
            } else {
                $profilePhoto = $uploadResult['path'];
            }
        }

        // Handle Signature Upload
        if (empty($error) && isset($_FILES['signature']) && $_FILES['signature']['error'] !== UPLOAD_ERR_NO_FILE) {
            $sigResult = uploadStudentSignature($_FILES['signature'], $studentId);
            if (!$sigResult['success']) {
                $error = $sigResult['error'];
            } else {
                $signatureImage = $sigResult['path'];
            }
        }

        if (empty($error)) {
            // Update Students Table
            $stmt = $pdo->prepare("
                UPDATE students SET 
                    full_name = ?,
                    first_name = ?,
                    middle_name = ?,
                    last_name = ?,
                    extension_name = ?,
                    civil_status = ?,
                    birthdate = ?,
                    age = ?,
                    address = ?,
                    email = ?,
                    contact_number = ?,
                    contact_info = ?,
                    department = ?,
                    year_level = ?,
                    occupation = ?,
                    employer = ?,
                    employer_address = ?,
                    father_name = ?,
                    mother_name = ?,
                    spouse_name = ?,
                    spouse_occupation = ?,
                    spouse_employer = ?,
                    profile_photo = ?,
                    signature_image = ?
                WHERE student_id = ?
            ");

            $stmt->execute([
                $fullName,
                $firstName,
                $middleName,
                $lastName,
                $extensionName,
                $civilStatus,
                $birthdate ?: null,
                $age,
                $address,
                $email,
                $contactNumber,
                $contactInfo,
                $department,
                $yearLevel,
                $occupation,
                $employer,
                $employerAddress,
                $fatherName,
                $motherName,
                $spouseName,
                $spouseOccupation,
                $spouseEmployer,
                $profilePhoto,
                $signatureImage,
                $studentId
            ]);

            // Update Children / Dependents
            $pdo->prepare("DELETE FROM student_dependents WHERE student_id = ?")->execute([$studentId]);
            $insDep = $pdo->prepare("INSERT INTO student_dependents (student_id, child_name, child_age) VALUES (?, ?, ?)");
            for ($i = 0; $i < count($childNames); $i++) {
                $cName = trim($childNames[$i] ?? '');
                $cAge = (int)($childAges[$i] ?? 0);
                if (!empty($cName)) {
                    $insDep->execute([$studentId, $cName, $cAge]);
                }
            }

            // Update References
            $pdo->prepare("DELETE FROM student_references WHERE student_id = ?")->execute([$studentId]);
            $insRef = $pdo->prepare("INSERT INTO student_references (student_id, reference_name, relationship_or_affiliation, contact_number) VALUES (?, ?, ?, ?)");
            for ($i = 0; $i < count($refNames); $i++) {
                $rName = trim($refNames[$i] ?? '');
                $rAffil = trim($refAffils[$i] ?? 'BulSU Student / Faculty');
                $rContact = trim($refContacts[$i] ?? '');
                if (!empty($rName)) {
                    $insRef->execute([$studentId, $rName, $rAffil, $rContact]);
                }
            }

            $_SESSION['user_name'] = $fullName;
            $_SESSION['email'] = $email;

            logActivity($studentId, ROLE_STUDENT, 'update_personal_info', 'Updated complete member profile and demographic records');
            setToast('Success', 'Your personal information has been updated successfully!', 'success');
            redirect(BASE_URL . '/student/profile?tab=' . urlencode($_POST['active_tab'] ?? 'personal'));
        }
    }
}

// Fetch student profile details
$stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

// Fetch dependents
$depStmt = $pdo->prepare("SELECT * FROM student_dependents WHERE student_id = ? ORDER BY dependent_id ASC");
$depStmt->execute([$studentId]);
$dependents = $depStmt->fetchAll();

// Fetch references
$refStmt = $pdo->prepare("SELECT * FROM student_references WHERE student_id = ? ORDER BY reference_id ASC");
$refStmt->execute([$studentId]);
$references = $refStmt->fetchAll();

$avatarUrl = getStudentAvatarUrl($student);

$pageTitle = 'Student Information Profile';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* Profile Tab Navigation */
.profile-nav-tabs {
    display: flex;
    gap: 8px;
    border-bottom: 2px solid rgba(226, 232, 240, 0.8);
    margin-bottom: 28px;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}
.profile-tab-btn {
    padding: 12px 20px;
    font-weight: 600;
    font-size: 14px;
    color: var(--color-text-secondary);
    background: transparent;
    border: none;
    border-bottom: 3px solid transparent;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s ease;
    white-space: nowrap;
}
.profile-tab-btn:hover {
    color: var(--color-primary);
    background: rgba(3, 105, 161, 0.04);
    border-radius: 8px 8px 0 0;
}
.profile-tab-btn.active {
    color: var(--color-primary);
    border-bottom-color: var(--color-primary);
    background: rgba(3, 105, 161, 0.08);
    border-radius: 8px 8px 0 0;
}
.tab-content-panel {
    display: none;
}
.tab-content-panel.active {
    display: block;
    animation: fadeIn 0.3s ease-out;
}

/* Form Grids */
.names-grid {
    display: grid;
    grid-template-columns: 1.2fr 1fr 1.2fr 0.6fr;
    gap: 16px;
    margin-bottom: 18px;
}
.civil-bday-grid {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 16px;
    margin-bottom: 18px;
}
.two-col-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 18px;
}

/* Reference Person Cards with Generous Padding */
.reference-person-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 24px;
    margin-bottom: 24px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
}
.reference-person-title {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 16px;
    padding-bottom: 10px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    gap: 8px;
}
.ref-fields-grid {
    display: grid;
    grid-template-columns: 1.2fr 1.2fr 1fr;
    gap: 18px;
}

/* Upload Section Responsive Card Grid */
.upload-responsive-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 20px;
    margin-top: 14px;
}
.upload-item-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 14px;
    min-width: 0;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
}
.upload-item-content {
    display: flex;
    align-items: center;
    gap: 18px;
    flex-wrap: wrap;
}
.photo-preview-box {
    width: 110px;
    height: 110px;
    border-radius: 12px;
    border: 2px dashed #94a3b8;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    background: #f8fafc;
    flex-shrink: 0;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.photo-preview-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.signature-preview-box {
    width: 160px;
    height: 80px;
    border-radius: 10px;
    border: 2px dashed #94a3b8;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    background: #f8fafc;
    flex-shrink: 0;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.signature-preview-box img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}
.upload-item-actions {
    flex: 1 1 180px;
    min-width: 0;
}
.upload-item-actions input[type="file"] {
    width: 100%;
    max-width: 100%;
    font-size: 13px;
    box-sizing: border-box;
}

.profile-footer-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 32px;
    border-top: 2px solid #f1f5f9;
    padding-top: 24px;
    flex-wrap: wrap;
    gap: 12px;
}

@media (max-width: 900px) {
    .names-grid {
        grid-template-columns: 1fr 1fr;
    }
    .ref-fields-grid {
        grid-template-columns: 1fr;
        gap: 14px;
    }
}

@media (max-width: 768px) {
    .civil-bday-grid,
    .two-col-grid,
    .upload-responsive-grid {
        grid-template-columns: 1fr;
    }
    .reference-person-card,
    .upload-item-card {
        padding: 18px;
    }
}

@media (max-width: 576px) {
    .names-grid {
        grid-template-columns: 1fr;
    }
    .profile-footer-bar {
        flex-direction: column-reverse;
    }
    .profile-footer-bar .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<!-- Breadcrumbs -->
<div class="breadcrumbs">
    <div class="breadcrumb-item"><a href="<?= BASE_URL ?>/student/dashboard">Dashboard</a></div>
    <span class="breadcrumb-separator">▸</span>
    <div class="breadcrumb-item active">Student Information Sheet</div>
</div>

<!-- Header Hero Card -->
<div class="card glass-card mb-6" style="padding: 24px; border-left: 6px solid var(--color-primary);">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 20px;">
        <div style="display: flex; align-items: center; gap: 20px; flex-wrap: wrap;">
            <div style="width: 80px; height: 80px; border-radius: 16px; overflow: hidden; background: var(--color-primary-light); display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: 700; color: var(--color-primary); box-shadow: var(--shadow-sm); border: 2px solid white; flex-shrink: 0;">
                <?php if ($avatarUrl): ?>
                    <img src="<?= $avatarUrl ?>" alt="Student Photo" style="width: 100%; height: 100%; object-fit: cover;">
                <?php else: ?>
                    <?= getInitials($student['full_name']) ?>
                <?php endif; ?>
            </div>
            <div>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 4px; flex-wrap: wrap;">
                    <h2 style="font-size: var(--font-size-2xl); font-weight: 800; color: var(--color-text-primary); margin: 0;"><?= e($student['full_name']) ?></h2>
                    <?= getUserStatusBadge($student['status']) ?>
                </div>
                <div style="font-size: var(--font-size-sm); color: var(--color-text-secondary); display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <span><strong>Student ID:</strong> <?= e($student['student_number']) ?></span>
                    <span>•</span>
                    <span>🎓 <?= e($student['department'] ?: 'BulSU CICT') ?></span>
                    <span>•</span>
                    <span><?= e($student['year_level'] ?: 'Student') ?></span>
                </div>
            </div>
        </div>

        <div>
            <a href="<?= BASE_URL ?>/student/print-profile" target="_blank" class="btn btn-secondary" style="display: inline-flex; align-items: center; gap: 8px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                Print Student Profile (SIS)
            </a>
        </div>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-error mb-6"><?= e($error) ?></div>
<?php endif; ?>

<!-- Tabs Container -->
<div class="card glass-card">
    <div class="card-body" style="padding: 28px;">
        
        <!-- Tab Navigation Bar -->
        <div class="profile-nav-tabs">
            <button type="button" class="profile-tab-btn <?= $activeTab === 'personal' ? 'active' : '' ?>" onclick="switchProfileTab('personal', this)">
                👤 1. Personal & Academic Info
            </button>
            <button type="button" class="profile-tab-btn <?= $activeTab === 'family' ? 'active' : '' ?>" onclick="switchProfileTab('family', this)">
                👨‍👩‍👧 2. Family & Dependents
            </button>
            <button type="button" class="profile-tab-btn <?= $activeTab === 'references' ? 'active' : '' ?>" onclick="switchProfileTab('references', this)">
                📑 3. References & ID Photo
            </button>
        </div>

        <form method="POST" enctype="multipart/form-data" id="student-update-form" novalidate>
            <?php csrfField(); ?>
            <input type="hidden" name="active_tab" id="hidden_active_tab" value="<?= e($activeTab) ?>">

            <!-- TAB 1: PERSONAL & ACADEMIC INFORMATION -->
            <div id="tab-panel-personal" class="tab-content-panel <?= $activeTab === 'personal' ? 'active' : '' ?>">
                <h4 style="font-size: 16px; font-weight: 700; color: var(--color-primary); margin-bottom: 18px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px;">
                    Basic Demographic & Identity
                </h4>

                <div class="names-grid">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="first_name" class="form-label">First Name <span class="required">*</span></label>
                        <input type="text" id="first_name" name="first_name" class="form-input" value="<?= e($student['first_name']) ?>" required placeholder="e.g. Juan">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="middle_name" class="form-label">Middle Name</label>
                        <input type="text" id="middle_name" name="middle_name" class="form-input" value="<?= e($student['middle_name']) ?>" placeholder="e.g. Santos">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="last_name" class="form-label">Last Name <span class="required">*</span></label>
                        <input type="text" id="last_name" name="last_name" class="form-input" value="<?= e($student['last_name']) ?>" required placeholder="e.g. Dela Cruz">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="extension_name" class="form-label">Ext (Jr/Sr)</label>
                        <input type="text" id="extension_name" name="extension_name" class="form-input" value="<?= e($student['extension_name']) ?>" placeholder="e.g. Jr.">
                    </div>
                </div>

                <div class="civil-bday-grid">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="civil_status" class="form-label">Civil Status <span class="required">*</span></label>
                        <select id="civil_status" name="civil_status" class="form-select" required>
                            <option value="Single" <?= $student['civil_status'] === 'Single' ? 'selected' : '' ?>>Single</option>
                            <option value="Married" <?= $student['civil_status'] === 'Married' ? 'selected' : '' ?>>Married</option>
                            <option value="Widowed" <?= $student['civil_status'] === 'Widowed' ? 'selected' : '' ?>>Widowed</option>
                            <option value="Separated" <?= $student['civil_status'] === 'Separated' ? 'selected' : '' ?>>Separated</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="birthdate" class="form-label">Birthdate <span class="required">*</span></label>
                        <input type="date" id="birthdate" name="birthdate" class="form-input" value="<?= e($student['birthdate']) ?>" min="1900-01-01" max="<?= date('Y') ?>-12-31" required onchange="updateCalculatedAge(this.value)">
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="age_display" class="form-label">Calculated Age</label>
                        <input type="text" id="age_display" class="form-input" value="<?= e($student['age'] ?: calculateAge($student['birthdate']) ?: '—') ?>" readonly style="background: #f1f5f9; cursor: not-allowed;">
                    </div>
                </div>

                <div class="form-group" style="margin-top: 18px;">
                    <label for="address" class="form-label">Permanent Home Address <span class="required">*</span></label>
                    <textarea id="address" name="address" class="form-textarea" rows="2" required placeholder="e.g. 123 BulSU St., Guinhawa, City of Malolos, Bulacan"><?= e($student['address']) ?></textarea>
                </div>

                <h4 style="font-size: 16px; font-weight: 700; color: var(--color-primary); margin-top: 28px; margin-bottom: 18px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px;">
                    Academic & Contact Details
                </h4>

                <div class="two-col-grid">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="department" class="form-label">Department / College <span class="required">*</span></label>
                        <select id="department" name="department" class="form-select" required>
                            <option value="" disabled>Select College</option>
                            <?php foreach ($validDepartments as $dept): ?>
                                <option value="<?= e($dept) ?>" <?= $student['department'] === $dept ? 'selected' : '' ?>><?= e($dept) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="year_level" class="form-label">Year Level <span class="required">*</span></label>
                        <select id="year_level" name="year_level" class="form-select" required>
                            <?php foreach ($validYearLevels as $yl): ?>
                                <option value="<?= e($yl) ?>" <?= $student['year_level'] === $yl ? 'selected' : '' ?>><?= e($yl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="two-col-grid">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="contact_number" class="form-label">Mobile Number <span class="required">*</span></label>
                        <input type="text" id="contact_number" name="contact_number" class="form-input" value="<?= e($student['contact_number']) ?>" required placeholder="e.g. 09171234567">
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="contact_info" class="form-label">Additional Contact Info</label>
                        <input type="text" id="contact_info" name="contact_info" class="form-input" value="<?= e($student['contact_info'] ?? '') ?>" placeholder="e.g. Alternate phone, Facebook URL">
                    </div>
                </div>

                <div class="two-col-grid" style="margin-top: 20px;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="email" class="form-label">Email Address <span class="required">*</span></label>
                        <input type="email" id="email" name="email" class="form-input" value="<?= e($student['email']) ?>" required placeholder="e.g. student@bulsu.edu.ph">
                    </div>
                </div>

                <h4 style="font-size: 16px; font-weight: 700; color: var(--color-primary); margin-top: 28px; margin-bottom: 18px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px;">
                    Employment Details (If Applicable)
                </h4>

                <div class="two-col-grid">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="occupation" class="form-label">Occupation</label>
                        <input type="text" id="occupation" name="occupation" class="form-input" value="<?= e($student['occupation'] ?: 'Student') ?>" placeholder="e.g. Student / Part-time Assistant">
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="employer" class="form-label">Employer Name</label>
                        <input type="text" id="employer" name="employer" class="form-input" value="<?= e($student['employer']) ?>" placeholder="e.g. Bulacan State University">
                    </div>
                </div>

                <div class="form-group">
                    <label for="employer_address" class="form-label">Employer Address</label>
                    <input type="text" id="employer_address" name="employer_address" class="form-input" value="<?= e($student['employer_address']) ?>" placeholder="e.g. City of Malolos, Bulacan">
                </div>
            </div>

            <!-- TAB 2: FAMILY & DEPENDENTS -->
            <div id="tab-panel-family" class="tab-content-panel <?= $activeTab === 'family' ? 'active' : '' ?>">
                <h4 style="font-size: 16px; font-weight: 700; color: var(--color-primary); margin-bottom: 18px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px;">
                    Parents Information
                </h4>

                <div class="two-col-grid">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="father_name" class="form-label">Father's Full Name</label>
                        <input type="text" id="father_name" name="father_name" class="form-input" value="<?= e($student['father_name']) ?>" placeholder="e.g. Jose Dela Cruz">
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="mother_name" class="form-label">Mother's Maiden Name</label>
                        <input type="text" id="mother_name" name="mother_name" class="form-input" value="<?= e($student['mother_name']) ?>" placeholder="e.g. Maria Santos">
                    </div>
                </div>

                <h4 style="font-size: 16px; font-weight: 700; color: var(--color-primary); margin-top: 28px; margin-bottom: 18px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px;">
                    Spouse Information (If Married)
                </h4>

                <div class="two-col-grid">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="spouse_name" class="form-label">Spouse Full Name</label>
                        <input type="text" id="spouse_name" name="spouse_name" class="form-input" value="<?= e($student['spouse_name']) ?>" placeholder="e.g. Maria Dela Cruz">
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="spouse_occupation" class="form-label">Spouse Occupation</label>
                        <input type="text" id="spouse_occupation" name="spouse_occupation" class="form-input" value="<?= e($student['spouse_occupation']) ?>" placeholder="e.g. Accountant">
                    </div>
                </div>

                <div class="form-group">
                    <label for="spouse_employer" class="form-label">Spouse Employer</label>
                    <input type="text" id="spouse_employer" name="spouse_employer" class="form-input" value="<?= e($student['spouse_employer']) ?>" placeholder="e.g. Provincial Capitol of Bulacan">
                </div>

                <h4 style="font-size: 16px; font-weight: 700; color: var(--color-primary); margin-top: 28px; margin-bottom: 18px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                    <span>Children / Dependents Information</span>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="addChildRow()">+ Add Child Row</button>
                </h4>

                <div class="data-table-responsive" style="margin-bottom: 16px;">
                    <table class="data-table table-dynamic" id="children-table">
                        <thead>
                            <tr>
                                <th>Child's Full Name</th>
                                <th style="width: 140px;">Age</th>
                                <th style="width: 80px; text-align: center;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="children-tbody">
                            <?php if (empty($dependents)): ?>
                                <tr>
                                    <td><input type="text" name="child_name[]" class="form-input" placeholder="e.g. Joshua Dela Cruz"></td>
                                    <td><input type="number" name="child_age[]" class="form-input" placeholder="e.g. 5" min="0" max="100"></td>
                                    <td style="text-align: center;"><button type="button" class="btn btn-ghost btn-sm text-error" onclick="removeChildRow(this)">&times;</button></td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($dependents as $dep): ?>
                                    <tr>
                                        <td><input type="text" name="child_name[]" class="form-input" value="<?= e($dep['child_name']) ?>"></td>
                                        <td><input type="number" name="child_age[]" class="form-input" value="<?= e($dep['child_age']) ?>" min="0" max="100"></td>
                                        <td style="text-align: center;"><button type="button" class="btn btn-ghost btn-sm text-error" onclick="removeChildRow(this)">&times;</button></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="form-hint">Leave blank if you do not have any dependents.</div>
            </div>

            <!-- TAB 3: REFERENCES & DOCUMENT UPLOAD -->
            <div id="tab-panel-references" class="tab-content-panel <?= $activeTab === 'references' ? 'active' : '' ?>">
                <h4 style="font-size: 16px; font-weight: 700; color: var(--color-primary); margin-bottom: 8px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px;">
                    Two Character / Faculty / Cooperative Member References <span class="required">*</span>
                </h4>
                <p style="font-size: 13px; color: var(--color-text-secondary); margin-bottom: 20px;">Please provide contact details for two reference persons (instructors, faculty, department chairs, or fellow members).</p>

                <!-- Reference 1 -->
                <div class="reference-person-card">
                    <div class="reference-person-title">
                        <span>👤 Reference Person 1</span>
                        <span class="required">*</span>
                    </div>
                    <div class="ref-fields-grid">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Full Name <span class="required">*</span></label>
                            <input type="text" name="ref_name[]" class="form-input" value="<?= e($references[0]['reference_name'] ?? '') ?>" required placeholder="e.g. Dr. Ronald Santos">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Relationship / Affiliation</label>
                            <input type="text" name="ref_affiliation[]" class="form-input" value="<?= e($references[0]['relationship_or_affiliation'] ?? 'Faculty / Instructor') ?>" placeholder="e.g. Faculty Adviser / Professor">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Contact Number <span class="required">*</span></label>
                            <input type="text" name="ref_contact[]" class="form-input" value="<?= e($references[0]['contact_number'] ?? '') ?>" required placeholder="e.g. 09171234567">
                        </div>
                    </div>
                </div>

                <!-- Reference 2 -->
                <div class="reference-person-card">
                    <div class="reference-person-title">
                        <span>👤 Reference Person 2</span>
                        <span class="required">*</span>
                    </div>
                    <div class="ref-fields-grid">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Full Name <span class="required">*</span></label>
                            <input type="text" name="ref_name[]" class="form-input" value="<?= e($references[1]['reference_name'] ?? '') ?>" required placeholder="e.g. Prof. Maria Reyes">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Relationship / Affiliation</label>
                            <input type="text" name="ref_affiliation[]" class="form-input" value="<?= e($references[1]['relationship_or_affiliation'] ?? 'Department Chair / Member') ?>" placeholder="e.g. Department Chair">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Contact Number <span class="required">*</span></label>
                            <input type="text" name="ref_contact[]" class="form-input" value="<?= e($references[1]['contact_number'] ?? '') ?>" required placeholder="e.g. 09189876543">
                        </div>
                    </div>
                </div>

                <h4 style="font-size: 16px; font-weight: 700; color: var(--color-primary); margin-top: 28px; margin-bottom: 8px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px;">
                    Passport / 2×2 Student ID Photo & Signature Upload
                </h4>

                <div class="upload-responsive-grid">
                    <!-- Photo Upload Card -->
                    <div class="upload-item-card">
                        <label class="form-label" style="font-weight: 700; color: var(--color-text-primary); margin: 0;">
                            📷 Passport / 2×2 ID Photo
                        </label>
                        <div class="upload-item-content">
                            <div class="photo-preview-box" id="photo-box">
                                <?php if ($avatarUrl): ?>
                                    <img src="<?= $avatarUrl ?>" id="photo-preview-img" alt="Avatar">
                                <?php else: ?>
                                    <span id="photo-placeholder-text" style="font-size: 12px; color: #94a3b8; text-align: center; padding: 8px;">No Photo Selected</span>
                                    <img id="photo-preview-img" style="display:none;" alt="Avatar Preview">
                                <?php endif; ?>
                            </div>
                            <div class="upload-item-actions">
                                <input type="file" name="photo" id="photo-input" accept="image/jpeg,image/png,image/webp" onchange="previewImage(this, 'photo-preview-img', 'photo-placeholder-text')">
                                <div class="form-hint" style="margin-top: 8px; font-size: 12px; line-height: 1.4;">Accepted formats: JPG, PNG, WEBP (Max: 3MB). Formal light background recommended.</div>
                            </div>
                        </div>
                    </div>

                    <!-- Signature Upload Card -->
                    <div class="upload-item-card">
                        <label class="form-label" style="font-weight: 700; color: var(--color-text-primary); margin: 0;">
                            ✍️ Digital Signature (Optional)
                        </label>
                        <div class="upload-item-content">
                            <div class="signature-preview-box" id="sig-box">
                                <?php if (!empty($student['signature_image']) && file_exists(__DIR__ . '/../' . ltrim($student['signature_image'], '/'))): ?>
                                    <img src="<?= BASE_URL . '/' . ltrim($student['signature_image'], '/') ?>" id="sig-preview-img" alt="Signature">
                                <?php else: ?>
                                    <span id="sig-placeholder-text" style="font-size: 12px; color: #94a3b8; text-align: center; padding: 8px;">No Signature Uploaded</span>
                                    <img id="sig-preview-img" style="display:none;" alt="Signature Preview">
                                <?php endif; ?>
                            </div>
                            <div class="upload-item-actions">
                                <input type="file" name="signature" id="sig-input" accept="image/jpeg,image/png,image/webp" onchange="previewImage(this, 'sig-preview-img', 'sig-placeholder-text')">
                                <div class="form-hint" style="margin-top: 8px; font-size: 12px; line-height: 1.4;">Upload a clean scan or high-contrast photo of your signature on white paper.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit Button Bar -->
            <div class="profile-footer-bar">
                <a href="<?= BASE_URL ?>/student/dashboard" class="btn btn-secondary">
                    ← Back to Dashboard
                </a>
                <button type="submit" class="btn btn-primary btn-lg" id="save-profile-btn" style="min-width: 200px;">
                    💾 Save All Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function switchProfileTab(tabName, btn) {
    document.querySelectorAll('.profile-tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-content-panel').forEach(p => p.classList.remove('active'));
    
    btn.classList.add('active');
    const targetPanel = document.getElementById('tab-panel-' + tabName);
    if (targetPanel) {
        targetPanel.classList.add('active');
    }
    document.getElementById('hidden_active_tab').value = tabName;
}

function updateCalculatedAge(bdayStr) {
    if (!bdayStr) return;
    const bday = new Date(bdayStr);
    const today = new Date();
    let age = today.getFullYear() - bday.getFullYear();
    const m = today.getMonth() - bday.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < bday.getDate())) {
        age--;
    }
    if (age >= 0) {
        document.getElementById('age_display').value = age + ' years old';
    }
}

function previewImage(input, previewImgId, placeholderTextId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.getElementById(previewImgId);
            img.src = e.target.result;
            img.style.display = 'block';
            const placeholder = document.getElementById(placeholderTextId);
            if (placeholder) placeholder.style.display = 'none';
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function addChildRow() {
    const tbody = document.getElementById('children-tbody');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><input type="text" name="child_name[]" class="form-input" placeholder="Child's Full Name"></td>
        <td><input type="number" name="child_age[]" class="form-input" placeholder="Age" min="0" max="100"></td>
        <td style="text-align: center;"><button type="button" class="btn btn-ghost btn-sm text-error" onclick="removeChildRow(this)">&times;</button></td>
    `;
    tbody.appendChild(tr);
}

function removeChildRow(btn) {
    const row = btn.closest('tr');
    const tbody = document.getElementById('children-tbody');
    if (tbody.children.length > 1) {
        row.remove();
    } else {
        // Clear fields if it's the last row
        row.querySelectorAll('input').forEach(i => i.value = '');
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
