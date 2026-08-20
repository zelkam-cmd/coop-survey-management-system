<?php
require_once __DIR__ . '/../../includes/auth_check.php';
requireAdmin();

$pdo = db();
$stmt = $pdo->query("SELECT student_number, full_name, civil_status, birthdate, age, occupation, department, year_level, status FROM students ORDER BY last_name ASC, first_name ASC");
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="student_analytics_export_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

// Add UTF-8 BOM for proper Excel rendering
fputs($output, "\xEF\xBB\xBF");

// Headers
fputcsv($output, [
    'Student Number', 
    'Full Name', 
    'Civil Status', 
    'Birthdate', 
    'Age', 
    'Occupation',
    'Department',
    'Year Level',
    'Status'
]);

foreach ($students as $row) {
    fputcsv($output, [
        $row['student_number'],
        $row['full_name'],
        $row['civil_status'],
        $row['birthdate'],
        $row['age'],
        $row['occupation'],
        $row['department'],
        $row['year_level'],
        $row['status']
    ]);
}

fclose($output);
exit;
