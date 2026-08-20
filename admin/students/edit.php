<?php
/**
 * CampusVoice — Admin Edit Student Record & Personal Information
 */
require_once __DIR__ . '/../../includes/auth_check.php';
requireAdmin();
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../utils/helpers.php';

$pdo = db();
$studentId = (int)($_GET['id'] ?? 0);
$error = '';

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

// Fetch student record
$stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student) {
    setToast('Error', 'Student record not found.', 'error');
    redirect(BASE_URL . '/admin/students');
}

// Handle Form Submission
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
    $department    = trim($_POST['department'] ?? '');
    $yearLevel     = trim($_POST['year_level'] ?? '');
    $status        = trim($_POST['status'] ?? 'active');
    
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

    // References
    $refNames    = $_POST['ref_name'] ?? [];
    $refAffils   = $_POST['ref_affiliation'] ?? [];
    $refContacts = $_POST['ref_contact'] ?? [];

    // Children / Dependents
    $childNames = $_POST['child_name'] ?? [];
    $childAges  = $_POST['child_age'] ?? [];

    $age = calculateAge($birthdate);
    $fullNameParts = array_filter([$firstName, $middleName, $lastName, $extensionName]);
    $fullName = implode(' ', $fullNameParts);

    if (empty($firstName) || empty($lastName)) {
        $error = 'First Name and Last Name are required.';
    } elseif (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (empty($department) || !in_array($department, $validDepartments)) {
        $error = 'Please select a valid Department / College.';
    } elseif (empty($yearLevel) || !in_array($yearLevel, $validYearLevels)) {
        $error = 'Please select a valid Year Level.';
    } else {
        $profilePhoto = $student['profile_photo'];
        $signatureImage = $student['signature_image'];

        // Photo Upload
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = uploadStudentPhoto($_FILES['photo'], $studentId);
            if (!$uploadResult['success']) {
                $error = $uploadResult['error'];
            } else {
                $profilePhoto = $uploadResult['path'];
            }
        }

        // Signature Upload
        if (empty($error) && isset($_FILES['signature']) && $_FILES['signature']['error'] !== UPLOAD_ERR_NO_FILE) {
            $sigResult = uploadStudentSignature($_FILES['signature'], $studentId);
            if (!$sigResult['success']) {
                $error = $sigResult['error'];
            } else {
                $signatureImage = $sigResult['path'];
            }
        }

        if (empty($error)) {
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
                    signature_image = ?,
                    status = ?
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
                $status,
                $studentId
            ]);

            // Update Dependents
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

            logActivity(getCurrentUserId(), ROLE_ADMIN, 'edit_student', "Updated student record for {$student['student_number']} ({$fullName})", 'student', $studentId);
            setToast('Success', 'Student record updated successfully!', 'success');
            redirect(BASE_URL . '/admin/students/' . $studentId);
        }
    }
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

$pageTitle = 'Edit Student: ' . $student['full_name'];
require_once __DIR__ . '/../../includes/header.php';
?>

<style>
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

/* Reference Person Cards */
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

/* Upload Section */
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
}
</style>

<!-- Breadcrumbs -->
<div class="breadcrumbs">
    <div class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/dashboard">Dashboard</a></div>
    <span class="breadcrumb-separator">▸</span>
    <div class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/students">Student Registry</a></div>
    <span class="breadcrumb-separator">▸</span>
    <div class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/students/<?= $student['student_id'] ?>"><?= e($student['full_name']) ?></a></div>
    <span class="breadcrumb-separator">▸</span>
    <div class="breadcrumb-item active">Edit Profile</div>
</div>

<div class="content-header">
    <div>
        <h2 class="content-title">Edit Student Information Sheet</h2>
        <p class="content-subtitle">Update demographic records, contact details, family background, and references</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-error mb-6"><?= e($error) ?></div>
<?php endif; ?>

<div class="card glass-card">
    <div class="card-body" style="padding: 28px;">
        <form method="POST" enctype="multipart/form-data" novalidate>
            <?php csrfField(); ?>

            <!-- Identification & Status Header -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 28px;">
                <div class="two-col-grid" style="margin-bottom: 0;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Student ID Number (Immutable)</label>
                        <input type="text" class="form-input" value="<?= e($student['student_number']) ?>" readonly style="background: #e2e8f0; font-weight: 700; color: #0369a1;">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="status" class="form-label">Account Status</label>
                        <select id="status" name="status" class="form-select">
                            <option value="active" <?= $student['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $student['status'] === 'inactive' ? 'selected' : '' ?>>Inactive / Suspended</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- SECTION I: PERSONAL INFORMATION -->
            <h4 style="font-size: 16px; font-weight: 700; color: var(--color-primary); margin-bottom: 18px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px;">
                I. Personal & Demographic Details
            </h4>

            <div class="names-grid">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="first_name" class="form-label">First Name <span class="required">*</span></label>
                    <input type="text" id="first_name" name="first_name" class="form-input" value="<?= e($student['first_name']) ?>" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="middle_name" class="form-label">Middle Name</label>
                    <input type="text" id="middle_name" name="middle_name" class="form-input" value="<?= e($student['middle_name']) ?>">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="last_name" class="form-label">Last Name <span class="required">*</span></label>
                    <input type="text" id="last_name" name="last_name" class="form-input" value="<?= e($student['last_name']) ?>" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="extension_name" class="form-label">Ext (Jr/Sr)</label>
                    <input type="text" id="extension_name" name="extension_name" class="form-input" value="<?= e($student['extension_name']) ?>">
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
                    <input type="date" id="birthdate" name="birthdate" class="form-input" value="<?= e($student['birthdate']) ?>" min="1900-01-01" max="<?= date('Y') ?>-12-31" onchange="updateCalculatedAge(this.value)">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="age_display" class="form-label">Computed Age</label>
                    <input type="text" id="age_display" class="form-input" value="<?= e($student['age'] ?: calculateAge($student['birthdate']) ?: '—') ?>" readonly style="background: #f1f5f9;">
                </div>
            </div>

            <div class="form-group" style="margin-top: 18px;">
                <label for="address" class="form-label">Permanent Address</label>
                <textarea id="address" name="address" class="form-textarea" rows="2"><?= e($student['address']) ?></textarea>
            </div>

            <div class="two-col-grid">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="department" class="form-label">Department / College <span class="required">*</span></label>
                    <select id="department" name="department" class="form-select" required>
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
                    <label for="contact_number" class="form-label">Mobile Number</label>
                    <input type="text" id="contact_number" name="contact_number" class="form-input" value="<?= e($student['contact_number']) ?>">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" id="email" name="email" class="form-input" value="<?= e($student['email']) ?>">
                </div>
            </div>

            <div class="two-col-grid">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="occupation" class="form-label">Occupation</label>
                    <input type="text" id="occupation" name="occupation" class="form-input" value="<?= e($student['occupation'] ?: 'Student') ?>">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="employer" class="form-label">Employer Name</label>
                    <input type="text" id="employer" name="employer" class="form-input" value="<?= e($student['employer']) ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="employer_address" class="form-label">Employer Address</label>
                <input type="text" id="employer_address" name="employer_address" class="form-input" value="<?= e($student['employer_address']) ?>">
            </div>

            <!-- SECTION II: FAMILY & DEPENDENTS -->
            <h4 style="font-size: 16px; font-weight: 700; color: var(--color-primary); margin-top: 32px; margin-bottom: 18px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px;">
                II. Family Background & Dependents
            </h4>

            <div class="two-col-grid">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="father_name" class="form-label">Father's Full Name</label>
                    <input type="text" id="father_name" name="father_name" class="form-input" value="<?= e($student['father_name']) ?>">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="mother_name" class="form-label">Mother's Maiden Name</label>
                    <input type="text" id="mother_name" name="mother_name" class="form-input" value="<?= e($student['mother_name']) ?>">
                </div>
            </div>

            <div class="two-col-grid">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="spouse_name" class="form-label">Spouse Full Name</label>
                    <input type="text" id="spouse_name" name="spouse_name" class="form-input" value="<?= e($student['spouse_name']) ?>">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="spouse_occupation" class="form-label">Spouse Occupation</label>
                    <input type="text" id="spouse_occupation" name="spouse_occupation" class="form-input" value="<?= e($student['spouse_occupation']) ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="spouse_employer" class="form-label">Spouse Employer</label>
                <input type="text" id="spouse_employer" name="spouse_employer" class="form-input" value="<?= e($student['spouse_employer']) ?>">
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 16px; margin-bottom: 8px; flex-wrap: wrap; gap: 8px;">
                <span style="font-weight: 700; font-size: 14px;">Children / Dependents</span>
                <button type="button" class="btn btn-secondary btn-sm" onclick="addChildRow()">+ Add Child Row</button>
            </div>

            <div class="data-table-responsive mb-6">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Child Full Name</th>
                            <th style="width: 140px;">Age</th>
                            <th style="width: 80px; text-align: center;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="children-tbody">
                        <?php if (empty($dependents)): ?>
                            <tr>
                                <td><input type="text" name="child_name[]" class="form-input" placeholder="Child's Full Name"></td>
                                <td><input type="number" name="child_age[]" class="form-input" placeholder="Age" min="0" max="100"></td>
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

            <!-- SECTION III: REFERENCES & ID PHOTO -->
            <h4 style="font-size: 16px; font-weight: 700; color: var(--color-primary); margin-top: 32px; margin-bottom: 8px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px;">
                III. Character / Member References
            </h4>
            <p style="font-size: 13px; color: var(--color-text-secondary); margin-bottom: 20px;">Contact details for two references on record.</p>

            <div class="reference-person-card">
                <div class="reference-person-title">
                    <span>👤 Reference Person 1</span>
                    <span class="required">*</span>
                </div>
                <div class="ref-fields-grid">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Full Name <span class="required">*</span></label>
                        <input type="text" name="ref_name[]" class="form-input" value="<?= e($references[0]['reference_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Affiliation / Relationship</label>
                        <input type="text" name="ref_affiliation[]" class="form-input" value="<?= e($references[0]['relationship_or_affiliation'] ?? 'Faculty / Instructor') ?>">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Contact Number <span class="required">*</span></label>
                        <input type="text" name="ref_contact[]" class="form-input" value="<?= e($references[0]['contact_number'] ?? '') ?>" required>
                    </div>
                </div>
            </div>

            <div class="reference-person-card">
                <div class="reference-person-title">
                    <span>👤 Reference Person 2</span>
                    <span class="required">*</span>
                </div>
                <div class="ref-fields-grid">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Full Name <span class="required">*</span></label>
                        <input type="text" name="ref_name[]" class="form-input" value="<?= e($references[1]['reference_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Affiliation / Relationship</label>
                        <input type="text" name="ref_affiliation[]" class="form-input" value="<?= e($references[1]['relationship_or_affiliation'] ?? 'Department Chair / Member') ?>">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Contact Number <span class="required">*</span></label>
                        <input type="text" name="ref_contact[]" class="form-input" value="<?= e($references[1]['contact_number'] ?? '') ?>" required>
                    </div>
                </div>
            </div>

            <h4 style="font-size: 16px; font-weight: 700; color: var(--color-primary); margin-top: 28px; margin-bottom: 8px; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px;">
                Passport / 2×2 Student ID Photo & Signature Upload
            </h4>

            <div class="upload-responsive-grid">
                <div class="upload-item-card">
                    <label class="form-label" style="font-weight: 700; color: var(--color-text-primary); margin: 0;">📷 Update 2×2 Student ID Photo</label>
                    <div class="upload-item-content">
                        <div class="photo-preview-box">
                            <?php if ($avatarUrl): ?>
                                <img src="<?= $avatarUrl ?>" alt="Avatar">
                            <?php else: ?>
                                <span style="font-size: 12px; color: #94a3b8; text-align: center; padding: 8px;">No Photo</span>
                            <?php endif; ?>
                        </div>
                        <div class="upload-item-actions">
                            <input type="file" name="photo" class="form-input" accept="image/jpeg,image/png,image/webp">
                            <div class="form-hint" style="margin-top: 8px; font-size: 12px;">Accepted: JPG, PNG, WEBP (Max: 3MB)</div>
                        </div>
                    </div>
                </div>

                <div class="upload-item-card">
                    <label class="form-label" style="font-weight: 700; color: var(--color-text-primary); margin: 0;">✍️ Update Digital Signature</label>
                    <div class="upload-item-content">
                        <div class="signature-preview-box">
                            <?php if (!empty($student['signature_image']) && file_exists(__DIR__ . '/../../' . ltrim($student['signature_image'], '/'))): ?>
                                <img src="<?= BASE_URL . '/' . ltrim($student['signature_image'], '/') ?>" alt="Signature">
                            <?php else: ?>
                                <span style="font-size: 12px; color: #94a3b8; text-align: center; padding: 8px;">No Signature</span>
                            <?php endif; ?>
                        </div>
                        <div class="upload-item-actions">
                            <input type="file" name="signature" class="form-input" accept="image/jpeg,image/png,image/webp">
                            <div class="form-hint" style="margin-top: 8px; font-size: 12px;">Accepted: JPG, PNG, WEBP</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit Controls -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 32px; border-top: 2px solid #f1f5f9; padding-top: 24px; flex-wrap: wrap; gap: 12px;">
                <a href="<?= BASE_URL ?>/admin/students/<?= $student['student_id'] ?>" class="btn btn-secondary">
                    ← Cancel
                </a>
                <button type="submit" class="btn btn-primary btn-lg" style="min-width: 200px;">
                    💾 Save Record Changes
                </button>
            </div>

        </form>
    </div>
</div>

<script>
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
        row.querySelectorAll('input').forEach(i => i.value = '');
    }
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
