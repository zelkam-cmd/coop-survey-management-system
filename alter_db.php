<?php
require_once __DIR__ . '/config/db.php';

$pdo = db();

try {
    $pdo->exec("ALTER TABLE `students` ADD `failed_login_attempts` INT NOT NULL DEFAULT 0 AFTER `must_change_password`");
    echo "Added failed_login_attempts\n";
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

try {
    $pdo->exec("ALTER TABLE `students` ADD `lockout_until` DATETIME DEFAULT NULL AFTER `failed_login_attempts`");
    echo "Added lockout_until\n";
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

try {
    $pdo->exec("ALTER TABLE `students` ADD `contact_number` VARCHAR(50) DEFAULT NULL AFTER `lockout_until`");
    echo "Added contact_number\n";
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

try {
    $pdo->exec("ALTER TABLE `surveys` ADD `target_department` VARCHAR(100) DEFAULT NULL AFTER `category`");
    echo "Added target_department\n";
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

echo "Done\n";
