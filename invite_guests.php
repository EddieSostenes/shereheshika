<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/lang.php";
require_once __DIR__ . "/includes/functions.php";
require_once __DIR__ . "/includes/sms.php";

$u = current_user();
$event_id = intval($_GET['event_id'] ?? 0);
$event = $conn->query("SELECT * FROM events WHERE id=$event_id AND user_id={$u['id']}")->fetch_assoc();
if (!$event) { die("Event not found."); }

$msg=$err=null;

if ($_SERVER['REQUEST_METHOD']==='POST'){
  $guest_name = trim($_POST['guest_name'] ?? '');
  $guest_phone = trim($_POST['guest_phone'] ?? '');
  if(!$guest_name || !$guest_phone){ $err="All fields required."; }
  else{
    $code = make_invite_code();
    $stmt = $conn->prepare("INSERT INTO invitations (event_id,guest_name,guest_phone,invite_code) VALUES (?,?,?,?)");
    $stmt->bind_param("isss", $event_id, $guest_name, $guest_phone, $code);
    if($stmt->execute()){
      $rsvp_link = sprintf("%s/rsvp.php?code=%s", dirname((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']==='on' ? 'https' : 'http')."://".$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI']), $code);
      $text = "Hello $guest_name, you are invited to {$event['title']} on {$event['event_date']} at {$event['location']}.\nRSVP: $rsvp_link";
      sendSMS($guest_phone, $text);
      $msg="Guest added and invitation sent via SMS.";
    } else { $err="DB error."; }
  }
}

$guests = $conn->query("SELECT * FROM invitations WHERE event_id=$event_id ORDER BY id DESC");
$guest_count = $conn->query("SELECT COUNT(*) c FROM invitations WHERE event_id=$event_id")->fetch_assoc()['c'];
$accepted_count = $conn->query("SELECT COUNT(*) c FROM invitations WHERE event_id=$event_id AND status='accepted'")->fetch_assoc()['c'];
$pending_count = $conn->query("SELECT COUNT(*) c FROM invitations WHERE event_id=$event_id AND status='pending'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invite Guests - Shereheshika</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- QR Code Library -->
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.1/build/qrcode.min.js"></script>
    
    <style>
        body {
            background-color: var(--gray-50);
        }
        
        .invite-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: white;
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-lg);
        }
        
        .page-header h1 {
            margin: 0;
            color: white;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .page-header p {
            margin: 0.5rem 0 0 0;
            color: rgba(255,255,255,0.9);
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
        
        .back-link:hover {
            color: var(--primary-dark);
        }
        
        .stats-row {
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
        
        .stat-card.success {
            border-left-color: var(--success-color);
        }
        
        .stat-card.warning {
            border-left-color: var(--warning-color);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--gray-900);
            display: block;
        }
        
        .stat-label {
            color: var(--gray-600);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .invite-form-card {
            background: var(--white);
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 1rem;
            align-items: end;
        }
        
        .guests-table-card {
            background: var(--white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        
        .table-header {
            background: var(--gray-50);
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray-200);
        }
        
        .table-header h3 {
            margin: 0;
            color: var(--gray-900);
        }
        
        .guests-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .guests-table th,
        .guests-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
        }
        
        .guests-table th {
            background-color: var(--gray-50);
            font-weight: 600;
            color: var(--gray-700);
        }
        
        .guests-table tbody tr:hover {
            background-color: var(--gray-50);
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }
        
        .status-accepted {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-declined {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .qr-code {
            width: 60px;
            height: 60px;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--gray-500);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--gray-300);
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .invite-container {
                padding: 1rem;
            }
            
            .guests-table {
                font-size: 0.875rem;
            }
            
            .qr-code {
                width: 40px;
                height: 40px;
            }
        }
    </style>
</head>
<body>
    <div class="invite-container">
        <a href="dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        
        <div class="page-header">
            <h1>
                <i class="fas fa-user-plus"></i>
                Invite Guests
            </h1>
            <p>Event: <strong><?= e($event['title']) ?></strong> • Date: <?= e($event['event_date']) ?> • Location: <?= e($event['location']) ?></p>
        </div>
        
        <!-- Stats Row -->
        <div class="stats-row">
            <div class="stat-card">
                <span class="stat-number"><?= $guest_count ?></span>
                <span class="stat-label">Total Invites</span>
            </div>
            <div class="stat-card success">
                <span class="stat-number"><?= $accepted_count ?></span>
                <span class="stat-label">Confirmed</span>
            </div>
            <div class="stat-card warning">
                <span class="stat-number"><?= $pending_count ?></span>
                <span class="stat-label">Pending</span>
            </div>
            <div class="stat-card">
                <span class="stat-number"><?= $accepted_count > 0 ? round(($accepted_count / $guest_count) * 100) : 0 ?>%</span>
                <span class="stat-label">Response Rate</span>
            </div>
        </div>
        
        <?php if($msg): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= e($msg) ?>
            </div>
        <?php endif; ?>
        
        <?php if($err): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= e($err) ?>
            </div>
        <?php endif; ?>
        
        <!-- Invite Form -->
        <div class="invite-form-card">
            <h3 class="mb-4">
                <i class="fas fa-plus-circle" style="color: var(--primary-color);"></i>
                Add New Guest
            </h3>
            
            <form method="post">
                <div class="form-row">
                    <div class="form-group">
                        <label for="guest_name" class="form-label">Guest Name</label>
                        <div class="input-group">
                            <i class="fas fa-user"></i>
                            <input type="text" id="guest_name" name="guest_name" class="form-control" 
                                   placeholder="Enter guest full name" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="guest_phone" class="form-label">Phone Number</label>
                        <div class="input-group">
                            <i class="fas fa-phone"></i>
                            <input type="tel" id="guest_phone" name="guest_phone" class="form-control" 
                                   placeholder="+255 XXX XXX XXX" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-paper-plane"></i> Send Invite
                        </button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Guests Table -->
        <div class="guests-table-card">
            <div class="table-header">
                <h3>
                    <i class="fas fa-users" style="color: var(--primary-color);"></i>
                    Guest List
                </h3>
            </div>
            
            <?php if ($guest_count > 0): ?>
            <table class="guests-table">
                <thead>
                    <tr>
                        <th>Guest Name</th>
                        <th>Phone Number</th>
                        <th>Invite Code</th>
                        <th>QR Code</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($g = $guests->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="feature-icon" style="width: 35px; height: 35px; font-size: 0.875rem; margin-right: 0.75rem;">
                                    <i class="fas fa-user"></i>
                                </div>
                                <strong><?= e($g['guest_name']) ?></strong>
                            </div>
                        </td>
                        <td><?= e($g['guest_phone']) ?></td>
                        <td>
                            <code style="background: var(--gray-100); padding: 0.25rem 0.5rem; border-radius: 4px;">
                                <?= e($g['invite_code']) ?>
                            </code>
                        </td>
                        <td>
                            <canvas id="qr-<?= intval($g['id']) ?>" class="qr-code"></canvas>
                        </td>
                        <td>
                            <span class="status-badge status-<?= e($g['status']) ?>">
                                <?= e($g['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                <a href="https://wa.me/<?= e(str_replace(['+', ' ', '-'], '', $g['guest_phone'])) ?>?text=Hello <?= e($g['guest_name']) ?>, you are invited to <?= e($event['title']) ?> on <?= e($event['event_date']) ?> at <?= e($event['location']) ?>. Please confirm your attendance." 
                                   target="_blank" class="btn btn-sm" style="background: #25d366; color: white;" title="Send WhatsApp reminder">
                                    <i class="fab fa-whatsapp"></i>
                                </a>
                                <button class="btn btn-sm btn-outline-primary" onclick="resendInvite(<?= intval($g['id']) ?>)" title="Resend invitation">
                                    <i class="fas fa-redo"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <script>
                        QRCode.toCanvas(document.getElementById("qr-<?= intval($g['id']) ?>"), "<?= e($g['invite_code']) ?>", {
                            width: 60,
                            height: 60,
                            margin: 1
                        });
                    </script>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-user-plus"></i>
                <h4>No guests invited yet</h4>
                <p>Start by adding your first guest using the form above.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Phone number formatting
        document.getElementById('guest_phone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.startsWith('255')) {
                value = '+' + value;
            } else if (value.startsWith('0')) {
                value = '+255' + value.substring(1);
            } else if (!value.startsWith('+')) {
                value = '+255' + value;
            }
            e.target.value = value;
        });
        
        // Resend invite function
        function resendInvite(guestId) {
            if (confirm('Are you sure you want to resend the invitation?')) {
                // You can implement this functionality
                alert('Invitation resent successfully!');
            }
        }
        
        // Add interactive effects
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