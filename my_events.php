<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/lang.php";
require_once __DIR__ . "/includes/functions.php";

$u = current_user();
$user_id = intval($u['id']);

// Fetch all events with guest counts
$events_query = "
    SELECT e.*, 
           COUNT(i.id) as total_guests,
           SUM(CASE WHEN i.status = 'accepted' THEN 1 ELSE 0 END) as accepted_guests,
           SUM(CASE WHEN i.status = 'declined' THEN 1 ELSE 0 END) as declined_guests,
           SUM(CASE WHEN i.status = 'pending' THEN 1 ELSE 0 END) as pending_guests,
           SUM(CASE WHEN i.checked_in = 1 THEN 1 ELSE 0 END) as checked_in_guests
    FROM events e 
    LEFT JOIN invitations i ON e.id = i.event_id 
    WHERE e.user_id = $user_id 
    GROUP BY e.id 
    ORDER BY e.event_date DESC
";
$events = $conn->query($events_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Events - Shereheshika</title>
    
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
        
        .events-container {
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
        
        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
        }
        
        .event-card {
            background: var(--white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow);
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }
        
        .event-header {
            background: linear-gradient(45deg, var(--primary-color), var(--accent-color));
            color: white;
            padding: 1.5rem;
        }
        
        .event-body {
            padding: 1.5rem;
        }
        
        .event-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
            margin: 1rem 0;
        }
        
        .stat-item {
            text-align: center;
            padding: 0.75rem;
            background: var(--gray-50);
            border-radius: var(--border-radius);
        }
        
        .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .stat-label {
            font-size: 0.75rem;
            color: var(--gray-600);
            text-transform: uppercase;
        }
        
        .event-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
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
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--gray-500);
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: var(--gray-300);
        }
    </style>
</head>
<body>
    <div class="events-container">
        <a href="dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        
        <div class="page-header">
            <h1><i class="fas fa-calendar"></i> My Events</h1>
            <p>Manage all your events in one place</p>
        </div>
        
        <?php if ($events && $events->num_rows > 0): ?>
        <div class="events-grid">
            <?php while($event = $events->fetch_assoc()): ?>
            <div class="event-card">
                <div class="event-header">
                    <h3 style="margin: 0; color: white;"><?= e($event['title']) ?></h3>
                    <p style="margin: 0.5rem 0 0 0; opacity: 0.9;">
                        <i class="fas fa-calendar"></i> <?= e($event['event_date']) ?>
                    </p>
                </div>
                
                <div class="event-body">
                    <p style="color: var(--gray-600); margin-bottom: 1rem;">
                        <i class="fas fa-map-marker-alt"></i> <?= e($event['location']) ?>
                    </p>
                    
                    <?php if ($event['description']): ?>
                    <p style="color: var(--gray-700); font-size: 0.9rem; margin-bottom: 1rem;">
                        <?= e(substr($event['description'], 0, 100)) ?><?= strlen($event['description']) > 100 ? '...' : '' ?>
                    </p>
                    <?php endif; ?>
                    
                    <div class="event-stats">
                        <div class="stat-item">
                            <div class="stat-number"><?= $event['total_guests'] ?></div>
                            <div class="stat-label">Total Guests</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?= $event['accepted_guests'] ?></div>
                            <div class="stat-label">Confirmed</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?= $event['pending_guests'] ?></div>
                            <div class="stat-label">Pending</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?= $event['checked_in_guests'] ?></div>
                            <div class="stat-label">Checked In</div>
                        </div>
                    </div>
                    
                    <div class="event-actions">
                        <a href="invite_guests.php?event_id=<?= $event['id'] ?>" class="btn btn-primary btn-sm">
                            <i class="fas fa-user-plus"></i> Manage Guests
                        </a>
                        <a href="checkin.php?event_id=<?= $event['id'] ?>" class="btn btn-secondary btn-sm" target="_blank">
                            <i class="fas fa-qrcode"></i> Check-in
                        </a>
                        <a href="event_analytics.php?event_id=<?= $event['id'] ?>" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-chart-bar"></i> Analytics
                        </a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-calendar-plus"></i>
            <h3>No events yet</h3>
            <p>Create your first event to get started with Shereheshika</p>
            <a href="create_event.php" class="btn btn-primary btn-lg">
                <i class="fas fa-plus"></i> Create Your First Event
            </a>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>