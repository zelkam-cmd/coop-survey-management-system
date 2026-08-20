<?php
/**
 * CampusVoice — Change Password
 * Forced on first login for students; available anytime for all users.
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../utils/helpers.php';

$error = '';
$success = '';
$isForced = isset($_SESSION['must_change_password']) && $_SESSION['must_change_password'];

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCSRF();

    if ($isForced && isset($_POST['skip_change'])) {
        $pdo = db();
        $userId = getCurrentUserId();

        $stmt = $pdo->prepare("UPDATE students SET must_change_password = 0 WHERE student_id = ?");
        $stmt->execute([$userId]);

        $_SESSION['must_change_password'] = false;
        $_SESSION['password_change_skipped'] = true;

        logActivity($userId, ROLE_STUDENT, 'skip_password_change', 'Chose to continue with the default password');
        setToast('Notice', 'You can continue using the default password and update it later from your profile.', 'info');

        redirect(BASE_URL . '/student/dashboard');
    }
    
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validate
    if (empty($currentPassword) && !$isForced) {
        $error = 'Current password is required.';
    } elseif (empty($newPassword)) {
        $error = 'New password is required.';
    } elseif (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
        $error = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    } elseif (!preg_match('/[A-Z]/', $newPassword)) {
        $error = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[a-z]/', $newPassword)) {
        $error = 'Password must contain at least one lowercase letter.';
    } elseif (!preg_match('/[0-9]/', $newPassword)) {
        $error = 'Password must contain at least one number.';
    } elseif (!preg_match('/[^a-zA-Z0-9]/', $newPassword)) {
        $error = 'Password must contain at least one special character.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $pdo = db();
        $userId = getCurrentUserId();
        $role = getCurrentRole();
        
        // Get current hash
        if ($role === ROLE_STUDENT) {
            $stmt = $pdo->prepare("SELECT password_hash FROM students WHERE student_id = ?");
        } else {
            $stmt = $pdo->prepare("SELECT password_hash FROM administrators WHERE admin_id = ?");
        }
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $error = 'User not found.';
        } elseif (!$isForced && !password_verify($currentPassword, $user['password_hash'])) {
            $error = 'Current password is incorrect.';
        } else {
            // Hash and update
            $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
            
            if ($role === ROLE_STUDENT) {
                $stmt = $pdo->prepare("UPDATE students SET password_hash = ?, must_change_password = 0 WHERE student_id = ?");
            } else {
                $stmt = $pdo->prepare("UPDATE administrators SET password_hash = ? WHERE admin_id = ?");
            }
            $stmt->execute([$newHash, $userId]);
            
            // Clear the forced flag in session
            $_SESSION['must_change_password'] = false;
            
            // Log activity
            logActivity($userId, $role, 'change_password', 'Password changed successfully');
            
            setToast('Success', 'Your password has been changed successfully.', 'success');
            
            // Redirect to appropriate dashboard
            if ($role === ROLE_STUDENT) {
                redirect(BASE_URL . '/student/dashboard');
            } else {
                redirect(BASE_URL . '/admin/dashboard');
            }
        }
    }
}

$pageTitle = 'Change Password';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Breadcrumbs -->
<div class="breadcrumbs">
    <div class="breadcrumb-item"><a href="<?= BASE_URL ?>/<?= getCurrentRole() === ROLE_STUDENT ? 'student' : 'admin' ?>/dashboard">Dashboard</a></div>
    <span class="breadcrumb-separator">▸</span>
    <div class="breadcrumb-item active">Change Password</div>
</div>

<div style="max-width: 520px;">
    <div class="card">
        <div class="card-header" style="border-bottom: none; padding-bottom: 0;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <div style="background: #eff6ff; color: #3b82f6; padding: 10px; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C9.243 2 7 4.243 7 7v3H6c-1.103 0-2 .897-2 2v8c0 1.103.897 2 2 2h12c1.103 0 2-.897 2-2v-8c0-1.103-.897-2-2-2h-1V7c0-2.757-2.243-5-5-5zm6 10v8H6v-8h12zm-9-2V7c0-1.654 1.346-3 3-3s3 1.346 3 3v3H9z"/></svg>
                </div>
                <h2 class="card-title" style="margin: 0; font-size: 18px; font-weight: 700; color: #1e293b;">
                    Password Settings
                </h2>
            </div>
            <div style="height: 1px; background: #f1f5f9; margin-top: 20px; width: 100%;"></div>
        </div>
        <div class="card-body">
            <?php if ($isForced): ?>
            <div class="alert alert-info" style="margin-bottom: var(--space-5);">
                <div class="alert-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                </div>
                <span>We recommend changing your password now for better security. You may continue with the default password and update it later from your profile.</span>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-error" style="margin-bottom: var(--space-5);">
                <div class="alert-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                </div>
                <span><?= e($error) ?></span>
            </div>
            <?php endif; ?>

            <form method="POST" id="change-password-form" novalidate>
                <?php csrfField(); ?>
                
                <?php if (!$isForced): ?>
                <div class="form-group">
                    <label for="current_password" class="form-label" style="font-size: 13px; font-weight: 600; color: #64748b; margin-bottom: 8px; display: block;">Current Password</label>
                    <div style="position: relative;">
                        <input type="password" id="current_password" name="current_password" class="form-input" required autocomplete="current-password" style="padding-right: 44px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                        <button type="button" class="btn-icon" 
                                style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); color: var(--color-text-tertiary); display: flex; align-items: center; justify-content: center; height: 100%;"
                                onclick="togglePasswordVisibility('current_password', this)"
                                aria-label="Toggle password visibility">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <?php endif; ?>

                <div class="form-group" style="margin-bottom: 8px;">
                    <label for="new_password" class="form-label" style="font-size: 13px; font-weight: 600; color: #64748b; margin-bottom: 8px; display: block;">New Password</label>
                    <div style="position: relative;">
                        <input type="password" id="new_password" name="new_password" class="form-input" required autocomplete="new-password" style="padding-right: 44px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;" onkeyup="checkPasswordStrength()">
                        <button type="button" class="btn-icon" 
                                style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); color: var(--color-text-tertiary); display: flex; align-items: center; justify-content: center; height: 100%;"
                                onclick="togglePasswordVisibility('new_password', this)"
                                aria-label="Toggle password visibility">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    
                    <div style="height: 4px; background: #e2e8f0; margin-top: 8px; border-radius: 2px; overflow: hidden;">
                        <div id="strength-bar" style="height: 100%; width: 0%; background: #ef4444; transition: all 0.3s ease;"></div>
                    </div>
                    <div id="strength-text" style="color: #ef4444; font-size: 12px; font-weight: 600; margin-top: 4px;">Very Weak</div>
                </div>

                <div class="form-group" style="margin-top: 16px;">
                    <label for="confirm_password" class="form-label" style="font-size: 13px; font-weight: 600; color: #64748b; margin-bottom: 8px; display: block;">Confirm New Password</label>
                    <div style="position: relative;">
                        <input type="password" id="confirm_password" name="confirm_password" class="form-input" required autocomplete="new-password" style="padding-right: 44px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;" onkeyup="checkPasswordStrength()">
                        <button type="button" class="btn-icon" 
                                style="position: absolute; right: 8px; top: 50%; transform: translateY(-50%); color: var(--color-text-tertiary); display: flex; align-items: center; justify-content: center; height: 100%;"
                                onclick="togglePasswordVisibility('confirm_password', this)"
                                aria-label="Toggle password visibility">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <div id="match-text" style="color: #ef4444; font-size: 12px; font-weight: 600; margin-top: 4px; display: none;">Passwords do not match</div>
                </div>

                <div style="background: #f8fafc; padding: 16px; border-radius: 8px; margin-top: 24px; margin-bottom: 24px;">
                    <div style="display: flex; align-items: center; gap: 8px; font-weight: 600; font-size: 14px; margin-bottom: 12px; color: #334155;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        Password Requirements:
                    </div>
                    <ul style="list-style: none; padding: 0; margin: 0; font-size: 13px; line-height: 2;">
                        <li id="req-length" style="color: #ef4444;">● At least <?= PASSWORD_MIN_LENGTH ?> characters</li>
                        <li id="req-upper" style="color: #ef4444;">● At least 1 uppercase letter</li>
                        <li id="req-lower" style="color: #ef4444;">● At least 1 lowercase letter</li>
                        <li id="req-number" style="color: #ef4444;">● At least 1 number</li>
                        <li id="req-special" style="color: #ef4444;">● At least 1 special character</li>
                    </ul>
                </div>

                <div style="display: flex; gap: var(--space-3);">
                    <button type="submit" id="submit-btn" class="btn btn-primary" style="background: #1d4ed8; color: white; border: none; border-radius: 6px; padding: 10px 24px; font-weight: 600;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 8px;"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        Update Password
                    </button>
                    <?php if (!$isForced): ?>
                    <a href="<?= BASE_URL ?>/<?= getCurrentRole() === ROLE_STUDENT ? 'student' : 'admin' ?>/dashboard" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($isForced): ?>
            <form method="POST" style="margin-top: var(--space-4); display: inline-block;">
                <?php csrfField(); ?>
                <button type="submit" name="skip_change" class="btn btn-secondary">Continue without changing</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    function updateReq(id, valid) {
        const el = document.getElementById(id);
        if (valid) {
            el.style.color = '#10b981'; // Green
        } else {
            el.style.color = '#ef4444'; // Red
        }
    }

    function checkPasswordStrength() {
        const pwd = document.getElementById('new_password').value;
        const confirm = document.getElementById('confirm_password').value;
        const minLen = <?= PASSWORD_MIN_LENGTH ?>;
        
        const hasLength = pwd.length >= minLen;
        const hasUpper = /[A-Z]/.test(pwd);
        const hasLower = /[a-z]/.test(pwd);
        const hasNumber = /[0-9]/.test(pwd);
        const hasSpecial = /[^A-Za-z0-9]/.test(pwd);

        updateReq('req-length', hasLength);
        updateReq('req-upper', hasUpper);
        updateReq('req-lower', hasLower);
        updateReq('req-number', hasNumber);
        updateReq('req-special', hasSpecial);

        let strength = 0;
        if (hasLength) strength++;
        if (hasUpper) strength++;
        if (hasLower) strength++;
        if (hasNumber) strength++;
        if (hasSpecial) strength++;

        const bar = document.getElementById('strength-bar');
        const text = document.getElementById('strength-text');
        
        let width = (strength / 5) * 100;
        bar.style.width = width + '%';

        if (strength <= 1) {
            bar.style.background = '#ef4444';
            text.style.color = '#ef4444';
            text.textContent = 'Very Weak';
        } else if (strength <= 3) {
            bar.style.background = '#f59e0b';
            text.style.color = '#f59e0b';
            text.textContent = 'Medium';
        } else if (strength === 4) {
            bar.style.background = '#10b981';
            text.style.color = '#10b981';
            text.textContent = 'Strong';
        } else {
            bar.style.background = '#10b981';
            text.style.color = '#10b981';
            text.textContent = 'Very Strong';
        }
        
        if (pwd === '') {
            bar.style.width = '0%';
            text.textContent = '';
        }

        const matchText = document.getElementById('match-text');
        if (confirm !== '') {
            matchText.style.display = 'block';
            if (pwd === confirm) {
                matchText.style.color = '#10b981';
                matchText.textContent = 'Passwords match';
            } else {
                matchText.style.color = '#ef4444';
                matchText.textContent = 'Passwords do not match';
            }
        } else {
            matchText.style.display = 'none';
        }
    }

    document.getElementById('change-password-form').addEventListener('submit', function(e) {
        const pwd = document.getElementById('new_password').value;
        const confirm = document.getElementById('confirm_password').value;
        const minLen = <?= PASSWORD_MIN_LENGTH ?>;
        
        const hasLength = pwd.length >= minLen;
        const hasUpper = /[A-Z]/.test(pwd);
        const hasLower = /[a-z]/.test(pwd);
        const hasNumber = /[0-9]/.test(pwd);
        const hasSpecial = /[^A-Za-z0-9]/.test(pwd);

        if (!hasLength || !hasUpper || !hasLower || !hasNumber || !hasSpecial || pwd !== confirm) {
            e.preventDefault();
            // Just trigger the visual update so user sees what is missing
            checkPasswordStrength();
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
