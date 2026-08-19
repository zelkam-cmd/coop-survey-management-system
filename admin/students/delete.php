<?php
/**
 * CampusVoice — Delete Student Record Handler
 */
require_once __DIR__ . '/../../includes/auth_check.php';
requireAdmin();
require_once __DIR__ . '/../../utils/helpers.php';

$studentId = (int)($_GET['id'] ?? 0);
$pdo = db();

$stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if ($student) {
    // Delete photo if exists
    if (!empty($student['profile_photo'])) {
        $photoFile = __DIR__ . '/../../' . ltrim($student['profile_photo'], '/');
        if (file_exists($photoFile)) {
            @unlink($photoFile);
        }
    }

    // Delete signature if exists
    if (!empty($student['signature_image'])) {
        $sigFile = __DIR__ . '/../../' . ltrim($student['signature_image'], '/');
        if (file_exists($sigFile)) {
            @unlink($sigFile);
        }
    }

    // Delete responses, dependents, references, and student record
    $pdo->prepare("DELETE FROM responses WHERE student_id = ?")->execute([$studentId]);
    $pdo->prepare("DELETE FROM student_dependents WHERE student_id = ?")->execute([$studentId]);
    $pdo->prepare("DELETE FROM student_references WHERE student_id = ?")->execute([$studentId]);
    $pdo->prepare("DELETE FROM students WHERE student_id = ?")->execute([$studentId]);

    logActivity(getCurrentUserId(), ROLE_ADMIN, 'delete_student', "Deleted student record: {$student['student_number']} ({$student['full_name']})", 'student', $studentId);
    setToast('Success', "Student record for {$student['student_number']} was deleted successfully.", 'success');
} else {
    setToast('Error', 'Student record not found.', 'error');
}

redirect(BASE_URL . '/admin/students');
