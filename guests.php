<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/lang.php";
require_once __DIR__ . "/includes/functions.php";

$u = current_user();
$user_id = intval($u['id']);

// Fetch all guests from user's events
$guests_query = "
    SELECT i.*, e.title as event_title, e.event_date, e.location
    FROM invitations i 
    JOIN events e ON i.event_id = e.id 
    WHERE e.user_id = $user_id 
    ORDER BY i.created_at DESC
";
$guests = $conn->query($guests_query);

// Get statistics
$total_guests = $conn->query("SELECT COUNT(*) c FROM invitations i JOIN events e ON i.event_id=e.id WHERE e.user_id=$user_id")->fetch_assoc()['c'];
$accepted_guests = $conn->query("SELECT COUNT(*) c FROM invitations i JOIN events e ON i.event_id=e.id WHERE e.user_id=$user_id AND i.status='accepted'")->fetch_assoc()['c'];
$pending_guests = $conn->query("SELECT COUNT(*) c FROM invitations i JOIN events e ON i.event_id=e.id WHERE e.user_id=$user_id AND i.status='pending'")->fetch_assoc()['c'];
$checked_in_guests = $conn->query("SELECT COUNT(*) c FROM invitations i JOIN events e ON i.event_id=e.id WHERE e.user_id=$user_id AND i.checked_in=1")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guests - Shereheshika</title>
    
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
        
        .guests-container {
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
        
        .stat-card.success { border-left-color: var(--success-color); }
        .stat-card.warning { border-left-color: var(--warning-color); }
        .stat-card.info { border-left-color: var(--accent-color); }
        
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
        
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-accepted { background: #d1fae5; color: #065f46; }
        .status-declined { background: #fee2e2; color: #991b1b; }
        .status-checked-in { background: #dbeafe; color: #1e40af; }
        
        .search-filter {
            background: var(--white);
            padding: 1.5rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }
        
        .filter-row {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 1rem;
            align-items: end;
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
    </style>
</head>
<body>
    <div class="guests-container">
        <a href="dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        
        <div class="page-header">
            <h1><i class="fas fa-users"></i> Guest Management</h1>
            <p>View and manage all guests across your events</p>
        </div>
        
        <!-- Stats Row -->
        <div class="stats-row">
            <div class="stat-card">
                <span class="stat-number"><?= $total_guests ?></span>
                <span class="stat-label">Total Guests</span>
            </div>
            <div class="stat-card success">
                <span class="stat-number"><?= $accepted_guests ?></span>
                <span class="stat-label">Confirmed</span>
            </div>
            <div class="stat-card warning">
                <span class="stat-number"><?= $pending_guests ?></span>
                <span class="stat-label">Pending</span>
            </div>
            <div class="stat-card info">
                <span class="stat-number"><?= $checked_in_guests ?></span>
                <span class="stat-label">Checked In</span>
            </div>
        </div>
        
        <!-- Search and Filter -->
        <div class="search-filter">
            <div class="filter-row">
                <div class="form-group">
                    <label for="search" class="form-label">Search Guests</label>
                    <input type="text" id="search" class="form-control" placeholder="Search by name, phone, or event...">
                </div>
                <div class="form-group">
                    <label for="status-filter" class="form-label">Filter by Status</label>
                    <select id="status-filter" class="form-control">
                        <option value="">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="accepted">Accepted</option>
                        <option value="declined">Declined</option>
                        <option value="checked-in">Checked In</option>
                    </select>
                </div>
                <div class="form-group">
                    <button class="btn btn-primary" onclick="exportGuests()">
                        <i class="fas fa-download"></i> Export
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Guests Table -->
        <div class="guests-table-card">
            <div class="table-header">
                <h3><i class="fas fa-list"></i> All Guests</h3>
            </div>
            
            <?php if ($guests && $guests->num_rows > 0): ?>
            <table class="guests-table" id="guestsTable">
                <thead>
                    <tr>
                        <th>Guest Name</th>
                        <th>Phone</th>
                        <th>Event</th>
                        <th>Event Date</th>
                        <th>Status</th>
                        <th>Checked In</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($guest = $guests->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="feature-icon" style="width: 35px; height: 35px; font-size: 0.875rem; margin-right: 0.75rem;">
                                    <i class="fas fa-user"></i>
                                </div>
                                <strong><?= e($guest['guest_name']) ?></strong>
                            </div>
                        </td>
                        <td><?= e($guest['guest_phone']) ?></td>
                        <td><?= e($guest['event_title']) ?></td>
                        <td><?= e($guest['event_date']) ?></td>
                        <td>
                            <span class="status-badge status-<?= e($guest['status']) ?>">
                                <?= e($guest['status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($guest['checked_in']): ?>
                                <i class="fas fa-check-circle" style="color: var(--success-color);"></i> Yes
                            <?php else: ?>
                                <i class="fas fa-times-circle" style="color: var(--gray-400);"></i> No
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                <a href="https://wa.me/<?= e(str_replace(['+', ' ', '-'], '', $guest['guest_phone'])) ?>?text=Hello <?= e($guest['guest_name']) ?>, this is a reminder about <?= e($guest['event_title']) ?> on <?= e($guest['event_date']) ?>." 
                                   target="_blank" class="btn btn-sm" style="background: #25d366; color: white;" title="Send WhatsApp message">
                                    <i class="fab fa-whatsapp"></i>
                                </a>
                                <button class="btn btn-sm btn-outline-primary" onclick="viewGuest(<?= $guest['id'] ?>)" title="View details">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state" style="padding: 3rem; text-align: center;">
                <i class="fas fa-users" style="font-size: 3rem; color: var(--gray-300); margin-bottom: 1rem;"></i>
                <h4>No guests yet</h4>
                <p>Start by creating an event and inviting guests</p>
                <a href="create_event.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Create Event
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Search functionality
        document.getElementById('search').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#guestsTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
        
        // Status filter
        document.getElementById('status-filter').addEventListener('change', function() {
            const filterValue = this.value;
            const rows = document.querySelectorAll('#guestsTable tbody tr');
            
            rows.forEach(row => {
                if (!filterValue) {
                    row.style.display = '';
                } else {
                    const statusBadge = row.querySelector('.status-badge');
                    const status = statusBadge ? statusBadge.textContent.trim().toLowerCase() : '';
                    row.style.display = status === filterValue ? '' : 'none';
                }
            });
        });
        
        // Export function
        function exportGuests() {
            alert('Export functionality would be implemented here');
        }
        
        // View guest details
        function viewGuest(guestId) {
            alert('Guest details modal would open here for guest ID: ' + guestId);
        }
    </script>
</body>
</html>