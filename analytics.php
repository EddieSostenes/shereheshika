<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";
require_once __DIR__ . "/includes/lang.php";
require_once __DIR__ . "/includes/functions.php";

$u = current_user();
$user_id = intval($u['id']);

// Get comprehensive analytics data
$total_events = $conn->query("SELECT COUNT(*) c FROM events WHERE user_id=$user_id")->fetch_assoc()['c'];
$total_guests = $conn->query("SELECT COUNT(*) c FROM invitations i JOIN events e ON i.event_id=e.id WHERE e.user_id=$user_id")->fetch_assoc()['c'];
$total_accepted = $conn->query("SELECT COUNT(*) c FROM invitations i JOIN events e ON i.event_id=e.id WHERE e.user_id=$user_id AND i.status='accepted'")->fetch_assoc()['c'];
$total_declined = $conn->query("SELECT COUNT(*) c FROM invitations i JOIN events e ON i.event_id=e.id WHERE e.user_id=$user_id AND i.status='declined'")->fetch_assoc()['c'];
$total_pending = $conn->query("SELECT COUNT(*) c FROM invitations i JOIN events e ON i.event_id=e.id WHERE e.user_id=$user_id AND i.status='pending'")->fetch_assoc()['c'];
$total_checked_in = $conn->query("SELECT COUNT(*) c FROM invitations i JOIN events e ON i.event_id=e.id WHERE e.user_id=$user_id AND i.checked_in=1")->fetch_assoc()['c'];

// Response rate calculation
$response_rate = $total_guests > 0 ? round((($total_accepted + $total_declined) / $total_guests) * 100) : 0;
$acceptance_rate = $total_guests > 0 ? round(($total_accepted / $total_guests) * 100) : 0;

// Monthly data for charts
$monthly_events = $conn->query("
    SELECT DATE_FORMAT(event_date, '%Y-%m') as month, COUNT(*) as count 
    FROM events 
    WHERE user_id=$user_id AND event_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY month 
    ORDER BY month
");

$monthly_labels = [];
$monthly_counts = [];
while($row = $monthly_events->fetch_assoc()) {
    $monthly_labels[] = date('M Y', strtotime($row['month'] . '-01'));
    $monthly_counts[] = $row['count'];
}

// Event performance data
$event_performance = $conn->query("
    SELECT e.title, e.event_date,
           COUNT(i.id) as total_invites,
           SUM(CASE WHEN i.status = 'accepted' THEN 1 ELSE 0 END) as accepted,
           SUM(CASE WHEN i.checked_in = 1 THEN 1 ELSE 0 END) as checked_in
    FROM events e 
    LEFT JOIN invitations i ON e.id = i.event_id 
    WHERE e.user_id = $user_id 
    GROUP BY e.id 
    ORDER BY e.event_date DESC 
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Shereheshika</title>
    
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
            background-color: var(--gray-50);
        }
        
        .analytics-container {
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
        
        .stat-card.success { border-left-color: var(--success-color); }
        .stat-card.warning { border-left-color: var(--warning-color); }
        .stat-card.info { border-left-color: var(--accent-color); }
        .stat-card.danger { border-left-color: var(--danger-color); }
        
        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .chart-card {
            background: var(--white);
            padding: 2rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow);
        }
        
        .performance-table {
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
        
        .performance-data {
            width: 100%;
            border-collapse: collapse;
        }
        
        .performance-data th,
        .performance-data td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
        }
        
        .performance-data th {
            background-color: var(--gray-50);
            font-weight: 600;
            color: var(--gray-700);
        }
        
        .performance-data tbody tr:hover {
            background-color: var(--gray-50);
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
            background: var(--success-color);
            transition: width 0.3s ease;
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
        
        @media (max-width: 768px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="analytics-container">
        <a href="dashboard.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        
        <div class="page-header">
            <h1><i class="fas fa-chart-bar"></i> Analytics Dashboard</h1>
            <p>Comprehensive insights into your event performance</p>
        </div>
        
        <!-- Key Metrics -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-number"><?= $total_events ?></span>
                <span class="stat-label">Total Events</span>
            </div>
            <div class="stat-card success">
                <span class="stat-number"><?= $total_guests ?></span>
                <span class="stat-label">Total Invitations</span>
            </div>
            <div class="stat-card info">
                <span class="stat-number"><?= $acceptance_rate ?>%</span>
                <span class="stat-label">Acceptance Rate</span>
            </div>
            <div class="stat-card warning">
                <span class="stat-number"><?= $response_rate ?>%</span>
                <span class="stat-label">Response Rate</span>
            </div>
            <div class="stat-card success">
                <span class="stat-number"><?= $total_accepted ?></span>
                <span class="stat-label">Confirmed Guests</span>
            </div>
            <div class="stat-card danger">
                <span class="stat-number"><?= $total_declined ?></span>
                <span class="stat-label">Declined</span>
            </div>
        </div>
        
        <!-- Charts Section -->
        <div class="charts-grid">
            <div class="chart-card">
                <h3>Events Over Time</h3>
                <p style="color: var(--gray-600); margin-bottom: 1.5rem;">Monthly event creation trends</p>
                <canvas id="monthlyChart" style="max-height: 300px;"></canvas>
            </div>
            
            <div class="chart-card">
                <h3>RSVP Distribution</h3>
                <p style="color: var(--gray-600); margin-bottom: 1.5rem;">Overall response breakdown</p>
                <canvas id="rsvpChart" style="max-height: 300px;"></canvas>
            </div>
        </div>
        
        <!-- Event Performance Table -->
        <div class="performance-table">
            <div class="table-header">
                <h3><i class="fas fa-trophy"></i> Event Performance</h3>
            </div>
            
            <?php if ($event_performance && $event_performance->num_rows > 0): ?>
            <table class="performance-data">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Date</th>
                        <th>Invitations</th>
                        <th>Accepted</th>
                        <th>Checked In</th>
                        <th>Success Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($event = $event_performance->fetch_assoc()): 
                        $success_rate = $event['total_invites'] > 0 ? round(($event['checked_in'] / $event['total_invites']) * 100) : 0;
                    ?>
                    <tr>
                        <td><strong><?= e($event['title']) ?></strong></td>
                        <td><?= e($event['event_date']) ?></td>
                        <td><?= $event['total_invites'] ?></td>
                        <td><?= $event['accepted'] ?></td>
                        <td><?= $event['checked_in'] ?></td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <div class="progress-bar" style="flex: 1;">
                                    <div class="progress-fill" style="width: <?= $success_rate ?>%;"></div>
                                </div>
                                <span style="font-weight: 600;"><?= $success_rate ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div style="padding: 3rem; text-align: center; color: var(--gray-500);">
                <i class="fas fa-chart-bar" style="font-size: 3rem; margin-bottom: 1rem; color: var(--gray-300);"></i>
                <h4>No data available</h4>
                <p>Create some events to see analytics</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Monthly Events Chart
        const monthlyCtx = document.getElementById('monthlyChart');
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode($monthly_labels) ?>,
                datasets: [{
                    label: 'Events Created',
                    data: <?= json_encode($monthly_counts) ?>,
                    borderColor: 'rgb(37, 99, 235)',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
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
                }
            }
        });
        
        // RSVP Distribution Chart
        const rsvpCtx = document.getElementById('rsvpChart');
        new Chart(rsvpCtx, {
            type: 'doughnut',
            data: {
                labels: ['Accepted', 'Declined', 'Pending'],
                datasets: [{
                    data: [<?= $total_accepted ?>, <?= $total_declined ?>, <?= $total_pending ?>],
                    backgroundColor: [
                        'rgba(16, 185, 129, 0.8)',
                        'rgba(239, 68, 68, 0.8)',
                        'rgba(245, 158, 11, 0.8)'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
        
        // Add hover effects to stat cards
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