<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/lang.php";
require_once __DIR__ . "/includes/functions.php";

$u = current_user();
$user_id = intval($u['id']);

// Fetch comprehensive dashboard data
$events = $conn->query("SELECT * FROM events WHERE user_id=$user_id ORDER BY id DESC");

$labels = [];
$accepted=[]; $declined=[]; $pending=[];
if ($events) {
  while($ev = $events->fetch_assoc()){
    $eid = intval($ev['id']);
    $labels[] = $ev['title'];
    $accepted[] = intval($conn->query("SELECT COUNT(*) c FROM invitations WHERE event_id=$eid AND status='accepted'")->fetch_assoc()['c']);
    $declined[] = intval($conn->query("SELECT COUNT(*) c FROM invitations WHERE event_id=$eid AND status='declined'")->fetch_assoc()['c']);
    $pending[]  = intval($conn->query("SELECT COUNT(*) c FROM invitations WHERE event_id=$eid AND status='pending'")->fetch_assoc()['c']);
  }
}

// Calculate comprehensive stats
$total_events = $conn->query("SELECT COUNT(*) c FROM events WHERE user_id=$user_id")->fetch_assoc()['c'];
$total_invitations = $conn->query("SELECT COUNT(*) c FROM invitations i JOIN events e ON i.event_id=e.id WHERE e.user_id=$user_id")->fetch_assoc()['c'];
$total_accepted = $conn->query("SELECT COUNT(*) c FROM invitations i JOIN events e ON i.event_id=e.id WHERE e.user_id=$user_id AND i.status='accepted'")->fetch_assoc()['c'];
$total_declined = $conn->query("SELECT COUNT(*) c FROM invitations i JOIN events e ON i.event_id=e.id WHERE e.user_id=$user_id AND i.status='declined'")->fetch_assoc()['c'];
$total_pending = $conn->query("SELECT COUNT(*) c FROM invitations i JOIN events e ON i.event_id=e.id WHERE e.user_id=$user_id AND i.status='pending'")->fetch_assoc()['c'];
$total_checked_in = $conn->query("SELECT COUNT(*) c FROM invitations i JOIN events e ON i.event_id=e.id WHERE e.user_id=$user_id AND i.checked_in=1")->fetch_assoc()['c'];

// Calculate rates
$response_rate = $total_invitations > 0 ? round((($total_accepted + $total_declined) / $total_invitations) * 100) : 0;
$acceptance_rate = $total_invitations > 0 ? round(($total_accepted / $total_invitations) * 100) : 0;

// Recent activity
$recent_activity = $conn->query("
    SELECT 'event_created' as type, title as description, created_at as timestamp 
    FROM events WHERE user_id=$user_id
    UNION ALL
    SELECT 'guest_rsvp' as type, CONCAT(guest_name, ' RSVP for ', e.title) as description, i.created_at as timestamp
    FROM invitations i 
    JOIN events e ON i.event_id = e.id 
    WHERE e.user_id=$user_id AND i.status != 'pending'
    ORDER BY timestamp DESC 
    LIMIT 10
");

// Upcoming events
$upcoming_events = $conn->query("
    SELECT e.*, COUNT(i.id) as guest_count,
           SUM(CASE WHEN i.status = 'accepted' THEN 1 ELSE 0 END) as confirmed_count
    FROM events e 
    LEFT JOIN invitations i ON e.id = i.event_id 
    WHERE e.user_id = $user_id AND e.event_date >= CURDATE()
    GROUP BY e.id 
    ORDER BY e.event_date ASC 
    LIMIT 5
");

// Monthly stats for trend
$current_month_events = $conn->query("SELECT COUNT(*) c FROM events WHERE user_id=$user_id AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")->fetch_assoc()['c'];
$last_month_events = $conn->query("SELECT COUNT(*) c FROM events WHERE user_id=$user_id AND MONTH(created_at) = MONTH(CURDATE() - INTERVAL 1 MONTH) AND YEAR(created_at) = YEAR(CURDATE() - INTERVAL 1 MONTH)")->fetch_assoc()['c'];
$events_trend = $last_month_events > 0 ? round((($current_month_events - $last_month_events) / $last_month_events) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Shereheshika</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    
    <style>
        body {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            font-family: var(--font-family);
        }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 280px;
            background: linear-gradient(180deg, var(--white) 0%, #f8fafc 100%);
            border-right: 1px solid var(--gray-200);
            padding: 2rem 0;
            z-index: 1000;
            box-shadow: 4px 0 20px rgba(0,0,0,0.1);
        }
        
        .sidebar-brand {
            padding: 0 2rem;
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .sidebar-brand img {
            height: 40px;
            margin-bottom: 0.5rem;
        }
        
        .sidebar-brand h2 {
            color: var(--primary-color);
            font-size: 1.5rem;
            margin: 0;
            font-weight: 800;
        }
        
        .sidebar-nav {
            list-style: none;
            padding: 0;
        }
        
        .sidebar-nav li {
            margin-bottom: 0.25rem;
        }
        
        .sidebar-nav a {
            display: flex;
            align-items: center;
            padding: 1rem 2rem;
            color: var(--gray-600);
            text-decoration: none;
            transition: all 0.3s ease;
            border-radius: 0 25px 25px 0;
            margin-right: 1rem;
            position: relative;
        }
        
        .sidebar-nav a:hover {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            color: var(--white);
            transform: translateX(5px);
        }
        
        .sidebar-nav a.active {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            color: var(--white);
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);
        }
        
        .sidebar-nav i {
            margin-right: 0.75rem;
            width: 20px;
            font-size: 1.1rem;
        }
        
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: white;
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-xl);
            position: relative;
            overflow: hidden;
        }
        
        .dashboard-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: url('data:image/svg+xml,<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 100 100\"><circle cx=\"50\" cy=\"50\" r=\"40\" fill=\"rgba(255,255,255,0.1)\"/></svg>');
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
        
        .header-content {
            position: relative;
            z-index: 2;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .welcome-text h1 {
            margin: 0;
            font-size: 2.5rem;
            font-weight: 800;
            color: white;
        }
        
        .welcome-text p {
            margin: 0.5rem 0 0 0;
            opacity: 0.9;
            font-size: 1.1rem;
        }
        
        .header-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--white);
            padding: 2rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            border-left: 5px solid var(--primary-color);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(45deg, transparent, rgba(37, 99, 235, 0.1));
            border-radius: 50%;
            transform: translate(30px, -30px);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }
        
        .stat-card.success { border-left-color: var(--success-color); }
        .stat-card.warning { border-left-color: var(--warning-color); }
        .stat-card.info { border-left-color: var(--accent-color); }
        .stat-card.danger { border-left-color: var(--danger-color); }
        
        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
            position: relative;
            z-index: 2;
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: var(--white);
            box-shadow: var(--shadow);
        }
        
        .stat-icon.primary { background: linear-gradient(135deg, var(--primary-color), var(--primary-light)); }
        .stat-icon.success { background: linear-gradient(135deg, var(--success-color), #34d399); }
        .stat-icon.warning { background: linear-gradient(135deg, var(--warning-color), #fbbf24); }
        .stat-icon.info { background: linear-gradient(135deg, var(--accent-color), #38bdf8); }
        .stat-icon.danger { background: linear-gradient(135deg, var(--danger-color), #f87171); }
        
        .stat-content {
            position: relative;
            z-index: 2;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--gray-900);
            line-height: 1;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--gray-600);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.5rem;
        }
        
        .stat-trend {
            font-size: 0.875rem;
            font-weight: 600;
        }
        
        .trend-up { color: var(--success-color); }
        .trend-down { color: var(--danger-color); }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .chart-card {
            background: var(--white);
            padding: 2rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
        }
        
        .chart-header {
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .chart-header h3 {
            margin: 0;
            color: var(--gray-900);
            font-size: 1.5rem;
        }
        
        .chart-controls {
            display: flex;
            gap: 0.5rem;
        }
        
        .chart-btn {
            padding: 0.5rem 1rem;
            border: 1px solid var(--gray-300);
            background: var(--white);
            border-radius: var(--border-radius);
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        
        .chart-btn.active {
            background: var(--primary-color);
            color: var(--white);
            border-color: var(--primary-color);
        }
        
        .activity-feed {
            background: var(--white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
        }
        
        .activity-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray-200);
            background: linear-gradient(135deg, var(--gray-50), var(--white));
        }
        
        .activity-header h3 {
            margin: 0;
            color: var(--gray-900);
        }
        
        .activity-item {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--gray-100);
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: background-color 0.2s ease;
        }
        
        .activity-item:hover {
            background-color: var(--gray-50);
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.875rem;
            color: var(--white);
            flex-shrink: 0;
        }
        
        .activity-icon.event { background: var(--primary-color); }
        .activity-icon.rsvp { background: var(--success-color); }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-description {
            font-weight: 500;
            color: var(--gray-900);
            margin-bottom: 0.25rem;
        }
        
        .activity-time {
            font-size: 0.75rem;
            color: var(--gray-500);
        }
        
        .upcoming-events {
            background: var(--white);
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
        }
        
        .upcoming-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray-200);
            background: linear-gradient(135deg, var(--gray-50), var(--white));
        }
        
        .event-card {
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray-100);
            transition: all 0.2s ease;
        }
        
        .event-card:hover {
            background-color: var(--gray-50);
            transform: translateX(5px);
        }
        
        .event-card:last-child {
            border-bottom: none;
        }
        
        .event-title {
            font-weight: 600;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }
        
        .event-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.875rem;
            color: var(--gray-600);
            margin-bottom: 1rem;
        }
        
        .event-progress {
            margin-bottom: 1rem;
        }
        
        .progress-label {
            display: flex;
            justify-content: space-between;
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }
        
        .progress-bar {
            width: 100%;
            height: 8px;
            background: var(--gray-200);
            border-radius: 4px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--success-color), #34d399);
            transition: width 0.3s ease;
        }
        
        .event-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--gray-500);
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: var(--gray-300);
        }
        
        @media (max-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .header-content {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .quick-stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <img src="assets/images/Shereheshika_logo.png" alt="Shereheshika Logo">
            <!-- <h2>Shereheshika</h2> -->
        </div>
        
        <ul class="sidebar-nav">
            <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="create_event.php"><i class="fas fa-plus-circle"></i> Create Event</a></li>
            <li><a href="my_events.php"><i class="fas fa-calendar"></i> My Events</a></li>
            <li><a href="guests.php"><i class="fas fa-users"></i> Guests</a></li>
            <li><a href="analytics.php"><i class="fas fa-chart-bar"></i> Analytics</a></li>
            <?php if ($u['role']==='admin'): ?>
            <li><a href="admin_panel.php"><i class="fas fa-cog"></i> Admin Panel</a></li>
            <?php endif; ?>
            <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <div class="header-content">
                <div class="welcome-text">
                    <h1>Welcome back, <?= e($u['name']) ?>!</h1>
                    <p>Here's what's happening with your events today</p>
                </div>
                <div class="header-actions">
                    <button class="btn btn-sm" style="background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.3);" onclick="toggleSidebar()">
                        <i class="fas fa-bars"></i>
                    </button>
                    <a href="?lang=en" class="btn btn-sm" style="background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.3);">
                        <i class="fas fa-globe"></i> EN
                    </a>
                    <a href="?lang=sw" class="btn btn-sm" style="background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.3);">
                        <i class="fas fa-globe"></i> SW
                    </a>
                    <a href="create_event.php" class="btn btn-lg" style="background: white; color: var(--primary-color);">
                        <i class="fas fa-plus"></i> New Event
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <div class="quick-stats">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-content">
                        <div class="stat-number"><?= $total_events ?></div>
                        <div class="stat-label">Total Events</div>
                        <div class="stat-trend trend-up">
                            <i class="fas fa-arrow-up"></i> <?= $events_trend ?>% this month
                        </div>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-calendar"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-content">
                        <div class="stat-number"><?= $total_invitations ?></div>
                        <div class="stat-label">Total Invitations</div>
                        <div class="stat-trend">
                            <i class="fas fa-envelope"></i> Sent across all events
                        </div>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-envelope"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-header">
                    <div class="stat-content">
                        <div class="stat-number"><?= $acceptance_rate ?>%</div>
                        <div class="stat-label">Acceptance Rate</div>
                        <div class="stat-trend">
                            <i class="fas fa-check-circle"></i> <?= $total_accepted ?> confirmed
                        </div>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card info">
                <div class="stat-header">
                    <div class="stat-content">
                        <div class="stat-number"><?= $total_checked_in ?></div>
                        <div class="stat-label">Checked In</div>
                        <div class="stat-trend">
                            <i class="fas fa-qrcode"></i> Attendance tracked
                        </div>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-qrcode"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Main Dashboard Grid -->
        <div class="dashboard-grid">
            <!-- Analytics Chart -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3>RSVP Analytics</h3>
                    <div class="chart-controls">
                        <button class="chart-btn active" onclick="switchChart('bar')">Bar</button>
                        <button class="chart-btn" onclick="switchChart('line')">Line</button>
                        <button class="chart-btn" onclick="switchChart('doughnut')">Pie</button>
                    </div>
                </div>
                <canvas id="chart" style="max-height: 400px;"></canvas>
            </div>
            
            <!-- Activity Feed -->
            <div class="activity-feed">
                <div class="activity-header">
                    <h3><i class="fas fa-clock"></i> Recent Activity</h3>
                </div>
                
                <?php if ($recent_activity && $recent_activity->num_rows > 0): ?>
                    <?php while($activity = $recent_activity->fetch_assoc()): ?>
                    <div class="activity-item">
                        <div class="activity-icon <?= $activity['type'] === 'event_created' ? 'event' : 'rsvp' ?>">
                            <i class="fas <?= $activity['type'] === 'event_created' ? 'fa-calendar-plus' : 'fa-user-check' ?>"></i>
                        </div>
                        <div class="activity-content">
                            <div class="activity-description"><?= e($activity['description']) ?></div>
                            <div class="activity-time"><?= timeAgo($activity['timestamp']) ?></div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-clock"></i>
                    <p>No recent activity</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Upcoming Events -->
        <div class="upcoming-events">
            <div class="upcoming-header">
                <h3><i class="fas fa-calendar-alt"></i> Upcoming Events</h3>
            </div>
            
            <?php if ($upcoming_events && $upcoming_events->num_rows > 0): ?>
                <?php while($event = $upcoming_events->fetch_assoc()): 
                    $progress = $event['guest_count'] > 0 ? round(($event['confirmed_count'] / $event['guest_count']) * 100) : 0;
                ?>
                <div class="event-card">
                    <div class="event-title"><?= e($event['title']) ?></div>
                    <div class="event-meta">
                        <span><i class="fas fa-calendar"></i> <?= e($event['event_date']) ?></span>
                        <span><i class="fas fa-map-marker-alt"></i> <?= e($event['location']) ?></span>
                        <span><i class="fas fa-users"></i> <?= $event['guest_count'] ?> guests</span>
                    </div>
                    
                    <?php if ($event['guest_count'] > 0): ?>
                    <div class="event-progress">
                        <div class="progress-label">
                            <span>RSVP Progress</span>
                            <span><?= $event['confirmed_count'] ?>/<?= $event['guest_count'] ?> confirmed</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= $progress ?>%;"></div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="event-actions">
                        <a href="invite_guests.php?event_id=<?= $event['id'] ?>" class="btn btn-primary btn-sm">
                            <i class="fas fa-user-plus"></i> Manage
                        </a>
                        <a href="checkin.php?event_id=<?= $event['id'] ?>" class="btn btn-secondary btn-sm" target="_blank">
                            <i class="fas fa-qrcode"></i> Check-in
                        </a>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-calendar-plus"></i>
                <h4>No upcoming events</h4>
                <p>Create your next event to get started</p>
                <a href="create_event.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Create Event
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        let currentChart;
        
        // Initialize chart
        function initChart(type = 'bar') {
            const ctx = document.getElementById('chart');
            
            if (currentChart) {
                currentChart.destroy();
            }
            
            const data = {
                labels: <?= json_encode($labels) ?>,
                datasets: [
                    {
                        label: 'Accepted',
                        data: <?= json_encode($accepted) ?>,
                        backgroundColor: 'rgba(16, 185, 129, 0.8)',
                        borderColor: 'rgba(16, 185, 129, 1)',
                        borderWidth: 2
                    },
                    {
                        label: 'Declined',
                        data: <?= json_encode($declined) ?>,
                        backgroundColor: 'rgba(239, 68, 68, 0.8)',
                        borderColor: 'rgba(239, 68, 68, 1)',
                        borderWidth: 2
                    },
                    {
                        label: 'Pending',
                        data: <?= json_encode($pending) ?>,
                        backgroundColor: 'rgba(245, 158, 11, 0.8)',
                        borderColor: 'rgba(245, 158, 11, 1)',
                        borderWidth: 2
                    }
                ]
            };

            currentChart = new Chart(ctx, {
                type: type,
                data: data,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        }
                    },
                    scales: type !== 'doughnut' ? {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0, 0, 0, 0.1)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    } : {}
                }
            });
        }
        
        // Switch chart type
        function switchChart(type) {
            document.querySelectorAll('.chart-btn').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            initChart(type);
        }
        
        // Toggle sidebar on mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }
        
        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function() {
            initChart();
            
            // Add hover effects to stat cards
            document.querySelectorAll('.stat-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
        
        // Time ago function for PHP
        <?php
        function timeAgo($datetime) {
            $time = time() - strtotime($datetime);
            if ($time < 60) return 'just now';
            if ($time < 3600) return floor($time/60) . ' minutes ago';
            if ($time < 86400) return floor($time/3600) . ' hours ago';
            if ($time < 2592000) return floor($time/86400) . ' days ago';
            return date('M j, Y', strtotime($datetime));
        }
        ?>
    </script>
</body>
</html>