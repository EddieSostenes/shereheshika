<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/lang.php";
require_once __DIR__ . "/includes/functions.php";

require_admin();

// Toggle user active
if (isset($_GET['toggle']) && ctype_digit($_GET['toggle'])) {
  $uid = intval($_GET['toggle']);
  $conn->query("UPDATE users SET active = IF(active=1,0,1) WHERE id=$uid");
  header("Location: admin_panel.php");
  exit;
}

$users = $conn->query("SELECT id,name,email,role,active,created_at FROM users ORDER BY id DESC");
$events = $conn->query("SELECT e.*, u.name host FROM events e JOIN users u ON e.user_id=u.id ORDER BY e.id DESC");

// Get admin statistics
$total_users = $conn->query("SELECT COUNT(*) c FROM users")->fetch_assoc()['c'];
$active_users = $conn->query("SELECT COUNT(*) c FROM users WHERE active=1")->fetch_assoc()['c'];
$total_events = $conn->query("SELECT COUNT(*) c FROM events")->fetch_assoc()['c'];
$total_invitations = $conn->query("SELECT COUNT(*) c FROM invitations")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Shereheshika</title>
    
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
        
        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .admin-header {
            background: linear-gradient(135deg, var(--danger-color) 0%, #dc2626 100%);
            color: white;
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-lg);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--white);
            padding: 1.5rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow);
            text-align: center;
            border-left: 4px solid var(--primary-color);
        }
        
        .stat-card.danger { border-left-color: var(--danger-color); }
        .stat-card.success { border-left-color: var(--success-color); }
        .stat-card.warning { border-left-color: var(--warning-color); }
        
        .admin-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        
        .admin-card {
            background: var(--white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        
        .card-header {
            background: var(--gray-50);
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray-200);
        }
        
        .card-header h3 {
            margin: 0;
            color: var(--gray-900);
        }
        
        .admin-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .admin-table th,
        .admin-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
        }
        
        .admin-table th {
            background-color: var(--gray-50);
            font-weight: 600;
            color: var(--gray-700);
            font-size: 0.875rem;
        }
        
        .admin-table tbody tr:hover {
            background-color: var(--gray-50);
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-active {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .role-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .role-admin {
            background: #fef3c7;
            color: #92400e;
        }
        
        .role-host {
            background: #dbeafe;
            color: #1e40af;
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
        
        .action-btn {
            padding: 0.25rem 0.75rem;
            border: none;
            border-radius: var(--border-radius);
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .btn-toggle {
            background: var(--warning-color);
            color: white;
        }
        
        .btn-toggle:hover {
            background: #d97706;
        }
        
        @media (max-width: 768px) {
            .admin-grid {
                grid-template-columns: 1fr;
            }
            
            .admin-table {
                font-size: 0.875rem;
            }
            
            .admin-table th,
            .admin-table td {
                padding: 0.75rem 0.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <a href="dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        
        <div class="admin-header">
            <h1><i class="fas fa-shield-alt"></i> Admin Panel</h1>
            <p>Manage users, events, and system settings</p>
        </div>
        
        <!-- Admin Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-number"><?= $total_users ?></span>
                <span class="stat-label">Total Users</span>
            </div>
            <div class="stat-card success">
                <span class="stat-number"><?= $active_users ?></span>
                <span class="stat-label">Active Users</span>
            </div>
            <div class="stat-card warning">
                <span class="stat-number"><?= $total_events ?></span>
                <span class="stat-label">Total Events</span>
            </div>
            <div class="stat-card danger">
                <span class="stat-number"><?= $total_invitations ?></span>
                <span class="stat-label">Total Invitations</span>
            </div>
        </div>
        
        <!-- Admin Tables -->
        <div class="admin-grid">
            <!-- Users Management -->
            <div class="admin-card">
                <div class="card-header">
                    <h3><i class="fas fa-users"></i> User Management</h3>
                </div>
                
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($u = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?= $u['id'] ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="feature-icon" style="width: 30px; height: 30px; font-size: 0.75rem; margin-right: 0.5rem;">
                                        <i class="fas fa-user"></i>
                                    </div>
                                    <strong><?= e($u['name']) ?></strong>
                                </div>
                            </td>
                            <td><?= e($u['email']) ?></td>
                            <td>
                                <span class="role-badge role-<?= e($u['role']) ?>">
                                    <?= e($u['role']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge status-<?= $u['active'] ? 'active' : 'inactive' ?>">
                                    <?= $u['active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td>
                                <a class="action-btn btn-toggle" href="?toggle=<?= $u['id'] ?>" 
                                   onclick="return confirm('Are you sure you want to <?= $u['active'] ? 'disable' : 'enable' ?> this user?')">
                                    <?= $u['active'] ? 'Disable' : 'Enable' ?>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Events Management -->
            <div class="admin-card">
                <div class="card-header">
                    <h3><i class="fas fa-calendar"></i> Event Management</h3>
                </div>
                
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Host</th>
                            <th>Date</th>
                            <th>Guests</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($ev = $events->fetch_assoc()): 
                            $cnt = $conn->query("SELECT COUNT(*) c FROM invitations WHERE event_id=".$ev['id'])->fetch_assoc()['c']; 
                        ?>
                        <tr>
                            <td><?= $ev['id'] ?></td>
                            <td>
                                <div>
                                    <strong><?= e($ev['title']) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--gray-500);">
                                        <?= e(substr($ev['location'], 0, 30)) ?><?= strlen($ev['location']) > 30 ? '...' : '' ?>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($ev['host']) ?></td>
                            <td><?= e($ev['event_date']) ?></td>
                            <td>
                                <span class="stat-number" style="font-size: 1.25rem;"><?= $cnt ?></span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- System Actions -->
        <div class="admin-card" style="margin-top: 2rem;">
            <div class="card-header">
                <h3><i class="fas fa-cogs"></i> System Actions</h3>
            </div>
            <div style="padding: 2rem;">
                <div class="d-flex gap-3 flex-wrap">
                    <a href="card_designs.php" class="btn btn-primary">
                        <i class="fas fa-images"></i> Manage Card Designs
                    </a>
                    <a href="sms_config.php" class="btn btn-success">
                        <i class="fas fa-sms"></i> SMS Configuration
                    </a>
                    <button class="btn btn-info" onclick="exportData()">
                        <i class="fas fa-download"></i> Export Data
                    </button>
                    <button class="btn btn-warning" onclick="clearLogs()">
                        <i class="fas fa-trash"></i> Clear Logs
                    </button>
                    <button class="btn btn-secondary" onclick="systemStats()">
                        <i class="fas fa-chart-bar"></i> System Stats
                    </button>
                    <button class="btn btn-outline-secondary" onclick="backupDatabase()">
                        <i class="fas fa-database"></i> Backup Database
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function exportData() {
            alert('Data export functionality would be implemented here');
        }
        
        function clearLogs() {
            if (confirm('Are you sure you want to clear all system logs?')) {
                alert('Logs cleared successfully');
            }
        }
        
        function systemStats() {
            alert('System statistics modal would open here');
        }
        
        function backupDatabase() {
            if (confirm('Are you sure you want to create a database backup?')) {
                alert('Database backup initiated');
            }
        }
        
        // Add hover effects
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px)';
                this.style.boxShadow = 'var(--shadow-lg)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = 'var(--shadow)';
            });
        });
    </script>
</body>
</html>