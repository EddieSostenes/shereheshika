<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/sms.php";

require_admin();

$msg = $err = null;

// Handle SMS configuration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $twilio_sid = trim($_POST['twilio_sid'] ?? '');
    $twilio_token = trim($_POST['twilio_token'] ?? '');
    $twilio_from = trim($_POST['twilio_from'] ?? '');
    
    // Save to environment file or database (for MVP, we'll create a simple config file)
    $config_content = "<?php\n";
    $config_content .= "// Twilio Configuration for Shereheshika SMS\n";
    $config_content .= "// Generated on " . date('Y-m-d H:i:s') . "\n\n";
    
    if ($twilio_sid && $twilio_token && $twilio_from) {
        $config_content .= "putenv('TWILIO_SID=" . addslashes($twilio_sid) . "');\n";
        $config_content .= "putenv('TWILIO_TOKEN=" . addslashes($twilio_token) . "');\n";
        $config_content .= "putenv('TWILIO_FROM=" . addslashes($twilio_from) . "');\n";
        $msg = "Twilio configuration saved successfully!";
    } else {
        $config_content .= "// Twilio credentials not configured - SMS will be logged only\n";
        $config_content .= "// putenv('TWILIO_SID=your_sid_here');\n";
        $config_content .= "// putenv('TWILIO_TOKEN=your_token_here');\n";
        $config_content .= "// putenv('TWILIO_FROM=your_phone_here');\n";
        $msg = "Configuration cleared - SMS will be logged only.";
    }
    
    $config_content .= "?>";
    
    if (file_put_contents(__DIR__ . '/includes/twilio_config.php', $config_content)) {
        // Include the config file to apply settings immediately
        include __DIR__ . '/includes/twilio_config.php';
    } else {
        $err = "Failed to save configuration file.";
    }
}

// Load current configuration
$current_config = [
    'sid' => getenv('TWILIO_SID') ?: '',
    'token' => getenv('TWILIO_TOKEN') ?: '',
    'from' => getenv('TWILIO_FROM') ?: ''
];

// Get recent SMS logs
$recent_logs = getSMSLogs(20);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Configuration - Shereheshika</title>
    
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
        
        .sms-container {
            max-width: 1000px;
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
        
        .config-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        
        .config-card {
            background: var(--white);
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow);
        }
        
        .logs-card {
            background: var(--white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-top: 2rem;
        }
        
        .logs-header {
            background: var(--gray-50);
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray-200);
        }
        
        .logs-content {
            padding: 1.5rem;
            max-height: 400px;
            overflow-y: auto;
        }
        
        .log-entry {
            font-family: 'Courier New', monospace;
            font-size: 0.8rem;
            padding: 0.5rem;
            margin-bottom: 0.5rem;
            background: var(--gray-50);
            border-radius: var(--border-radius);
            border-left: 3px solid var(--gray-300);
        }
        
        .log-success {
            border-left-color: var(--success-color);
            background: #f0fdf4;
        }
        
        .log-error {
            border-left-color: var(--danger-color);
            background: #fef2f2;
        }
        
        .log-warning {
            border-left-color: var(--warning-color);
            background: #fffbeb;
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
        
        .test-sms {
            margin-top: 1rem;
            padding: 1rem;
            background: var(--gray-50);
            border-radius: var(--border-radius);
        }
        
        @media (max-width: 768px) {
            .config-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="sms-container">
        <a href="admin_panel.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Admin Panel
        </a>
        
        <div class="page-header">
            <h1><i class="fas fa-sms"></i> SMS Configuration</h1>
            <p>Configure Twilio settings for SMS and WhatsApp messaging</p>
        </div>
        
        <?php if ($msg): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($err): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($err) ?>
            </div>
        <?php endif; ?>
        
        <div class="config-grid">
            <!-- Configuration Form -->
            <div class="config-card">
                <h3><i class="fas fa-cog"></i> Twilio Configuration</h3>
                <p style="color: var(--gray-600); margin-bottom: 1.5rem;">
                    Configure your Twilio credentials to enable SMS and WhatsApp messaging. 
                    Leave blank to disable SMS sending (messages will be logged only).
                </p>
                
                <form method="post">
                    <div class="form-group">
                        <label for="twilio_sid" class="form-label">Twilio Account SID</label>
                        <input type="text" id="twilio_sid" name="twilio_sid" class="form-control" 
                               value="<?= htmlspecialchars($current_config['sid'] === 'YOUR_TWILIO_SID' ? '' : $current_config['sid']) ?>"
                               placeholder="ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx">
                    </div>
                    
                    <div class="form-group">
                        <label for="twilio_token" class="form-label">Twilio Auth Token</label>
                        <input type="password" id="twilio_token" name="twilio_token" class="form-control" 
                               value="<?= htmlspecialchars($current_config['token'] === 'YOUR_TWILIO_TOKEN' ? '' : $current_config['token']) ?>"
                               placeholder="Your Twilio Auth Token">
                    </div>
                    
                    <div class="form-group">
                        <label for="twilio_from" class="form-label">Twilio Phone Number</label>
                        <input type="text" id="twilio_from" name="twilio_from" class="form-control" 
                               value="<?= htmlspecialchars($current_config['from'] === 'YOUR_TWILIO_PHONE' ? '' : $current_config['from']) ?>"
                               placeholder="+1234567890">
                    </div>
                    
                    <div class="d-flex gap-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Configuration
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="clearConfig()">
                            <i class="fas fa-trash"></i> Clear
                        </button>
                    </div>
                </form>
                
                <!-- Test SMS -->
                <div class="test-sms">
                    <h5><i class="fas fa-paper-plane"></i> Test SMS</h5>
                    <div class="d-flex gap-2">
                        <input type="tel" id="test_phone" class="form-control" placeholder="+255XXXXXXXXX">
                        <button class="btn btn-outline-primary" onclick="sendTestSMS()">
                            <i class="fas fa-paper-plane"></i> Test
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Status Information -->
            <div class="config-card">
                <h3><i class="fas fa-info-circle"></i> SMS Status</h3>
                
                <div style="margin-bottom: 1.5rem;">
                    <strong>Current Status:</strong>
                    <?php if ($current_config['sid'] && $current_config['sid'] !== 'YOUR_TWILIO_SID'): ?>
                        <span style="color: var(--success-color);">
                            <i class="fas fa-check-circle"></i> Configured
                        </span>
                    <?php else: ?>
                        <span style="color: var(--warning-color);">
                            <i class="fas fa-exclamation-triangle"></i> Log Only Mode
                        </span>
                    <?php endif; ?>
                </div>
                
                <div style="margin-bottom: 1.5rem;">
                    <strong>Total Messages:</strong> <?= count($recent_logs) ?> recent entries
                </div>
                
                <div style="background: var(--gray-50); padding: 1rem; border-radius: var(--border-radius); font-size: 0.9rem;">
                    <h5>Setup Instructions:</h5>
                    <ol style="margin: 0; padding-left: 1.5rem;">
                        <li>Create a <a href="https://www.twilio.com" target="_blank">Twilio account</a></li>
                        <li>Get your Account SID and Auth Token from the console</li>
                        <li>Purchase a phone number or use the trial number</li>
                        <li>Enter the credentials above and save</li>
                        <li>Test with your phone number</li>
                    </ol>
                </div>
                
                <div style="margin-top: 1rem;">
                    <button class="btn btn-outline-danger btn-sm" onclick="clearLogs()">
                        <i class="fas fa-trash"></i> Clear Logs
                    </button>
                </div>
            </div>
        </div>
        
        <!-- SMS Logs -->
        <div class="logs-card">
            <div class="logs-header">
                <h3><i class="fas fa-list"></i> Recent SMS Logs</h3>
            </div>
            <div class="logs-content">
                <?php if (empty($recent_logs)): ?>
                    <p style="color: var(--gray-500); text-align: center; padding: 2rem;">
                        No SMS logs yet. Send a test message to see logs here.
                    </p>
                <?php else: ?>
                    <?php foreach ($recent_logs as $log): ?>
                        <?php
                        $class = 'log-entry';
                        if (strpos($log, '[SUCCESS]') !== false) $class .= ' log-success';
                        elseif (strpos($log, '[ERROR]') !== false) $class .= ' log-error';
                        elseif (strpos($log, '[LOG-ONLY]') !== false) $class .= ' log-warning';
                        ?>
                        <div class="<?= $class ?>"><?= htmlspecialchars($log) ?></div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        function clearConfig() {
            if (confirm('Are you sure you want to clear the Twilio configuration?')) {
                document.getElementById('twilio_sid').value = '';
                document.getElementById('twilio_token').value = '';
                document.getElementById('twilio_from').value = '';
            }
        }
        
        function sendTestSMS() {
            const phone = document.getElementById('test_phone').value;
            if (!phone) {
                alert('Please enter a phone number');
                return;
            }
            
            // This would typically make an AJAX call to send a test SMS
            alert('Test SMS functionality would be implemented here.\nPhone: ' + phone);
        }
        
        function clearLogs() {
            if (confirm('Are you sure you want to clear all SMS logs?')) {
                // This would make an AJAX call to clear logs
                alert('SMS logs would be cleared here');
                location.reload();
            }
        }
    </script>
</body>
</html>