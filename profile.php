<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/lang.php";
require_once __DIR__ . "/includes/functions.php";

$u = current_user();
$msg = $err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (!$name || !$email) {
        $err = "Name and email are required.";
    } else {
        // Update name and email
        $stmt = $conn->prepare("UPDATE users SET name=?, email=? WHERE id=?");
        $stmt->bind_param("ssi", $name, $email, $u['id']);
        
        if ($stmt->execute()) {
            // Update password if provided
            if ($new_password) {
                if (!password_verify($current_password, $u['password'])) {
                    $err = "Current password is incorrect.";
                } elseif ($new_password !== $confirm_password) {
                    $err = "New passwords do not match.";
                } elseif (strlen($new_password) < 6) {
                    $err = "New password must be at least 6 characters.";
                } else {
                    $hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                    $stmt->bind_param("si", $hash, $u['id']);
                    $stmt->execute();
                    $msg = "Profile and password updated successfully.";
                }
            } else {
                $msg = "Profile updated successfully.";
            }
            
            // Refresh user data
            $u = current_user();
        } else {
            $err = "Error updating profile.";
        }
    }
}

// Get user statistics
$user_stats = [
    'total_events' => $conn->query("SELECT COUNT(*) c FROM events WHERE user_id={$u['id']}")->fetch_assoc()['c'],
    'total_guests' => $conn->query("SELECT COUNT(*) c FROM invitations i JOIN events e ON i.event_id=e.id WHERE e.user_id={$u['id']}")->fetch_assoc()['c'],
    'member_since' => date('F Y', strtotime($u['created_at']))
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Shereheshika</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        body {
            background-color: var(--gray-50);
        }
        
        .profile-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .profile-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: white;
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-lg);
            text-align: center;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin: 0 auto 1rem;
            border: 4px solid rgba(255, 255, 255, 0.3);
        }
        
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .stat-item {
            text-align: center;
            background: rgba(255, 255, 255, 0.1);
            padding: 1rem;
            border-radius: var(--border-radius);
        }
        
        .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            display: block;
        }
        
        .stat-label {
            font-size: 0.875rem;
            opacity: 0.9;
        }
        
        .profile-form {
            background: var(--white);
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }
        
        .form-section {
            margin-bottom: 2rem;
        }
        
        .form-section:last-child {
            margin-bottom: 0;
        }
        
        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--gray-200);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--primary-color);
            text-decoration: none;
            margin-bottom: 1rem;
            font-weight: 500;
        }
        
        .danger-zone {
            background: var(--white);
            border: 2px solid var(--danger-color);
            border-radius: var(--border-radius-lg);
            padding: 2rem;
        }
        
        .danger-zone h3 {
            color: var(--danger-color);
            margin-bottom: 1rem;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <a href="dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        
        <div class="profile-header">
            <div class="profile-avatar">
                <i class="fas fa-user"></i>
            </div>
            <h1><?= e($u['name']) ?></h1>
            <p><?= e($u['email']) ?></p>
            <span class="badge" style="background: rgba(255,255,255,0.2); padding: 0.5rem 1rem; border-radius: 20px; text-transform: uppercase; font-size: 0.75rem;">
                <?= e($u['role']) ?>
            </span>
            
            <div class="stats-row">
                <div class="stat-item">
                    <span class="stat-number"><?= $user_stats['total_events'] ?></span>
                    <span class="stat-label">Events Created</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?= $user_stats['total_guests'] ?></span>
                    <span class="stat-label">Guests Invited</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?= $user_stats['member_since'] ?></span>
                    <span class="stat-label">Member Since</span>
                </div>
            </div>
        </div>
        
        <?php if ($msg): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= e($msg) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($err): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= e($err) ?>
            </div>
        <?php endif; ?>
        
        <div class="profile-form">
            <form method="post">
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-user-edit"></i> Personal Information
                    </h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" id="name" name="name" class="form-control" 
                                   value="<?= e($u['name']) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   value="<?= e($u['email']) ?>" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-lock"></i> Change Password
                    </h3>
                    
                    <div class="form-group">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input type="password" id="current_password" name="current_password" class="form-control" 
                               placeholder="Enter current password">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" id="new_password" name="new_password" class="form-control" 
                                   placeholder="Enter new password">
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password" class="form-label">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                                   placeholder="Confirm new password">
                        </div>
                    </div>
                    
                    <p style="font-size: 0.875rem; color: var(--gray-600);">
                        <i class="fas fa-info-circle"></i> Leave password fields empty if you don't want to change your password.
                    </p>
                </div>
                
                <div class="d-flex justify-content-end gap-3">
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Danger Zone -->
        <div class="danger-zone">
            <h3><i class="fas fa-exclamation-triangle"></i> Danger Zone</h3>
            <p style="color: var(--gray-600); margin-bottom: 1rem;">
                Once you delete your account, there is no going back. Please be certain.
            </p>
            <button class="btn" style="background: var(--danger-color); color: white;" onclick="confirmDelete()">
                <i class="fas fa-trash"></i> Delete Account
            </button>
        </div>
    </div>
    
    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword && confirmPassword && newPassword !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // Delete account confirmation
        function confirmDelete() {
            if (confirm('Are you sure you want to delete your account? This action cannot be undone.')) {
                if (confirm('This will permanently delete all your events and data. Are you absolutely sure?')) {
                    alert('Account deletion would be processed here.');
                }
            }
        }
        
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const currentPassword = document.getElementById('current_password').value;
            
            if (newPassword && !currentPassword) {
                e.preventDefault();
                alert('Please enter your current password to change your password.');
                return;
            }
            
            if (newPassword && newPassword !== confirmPassword) {
                e.preventDefault();
                alert('New passwords do not match.');
                return;
            }
        });
    </script>
</body>
</html>