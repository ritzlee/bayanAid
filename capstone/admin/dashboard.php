<?php
// ============================================
// FILE: dashboard.php
// PURPOSE: Admin Dashboard - Main landing page after login
// LOCATION: admin/dashboard.php
// DEPENDENCIES: session_start(), database.php, login.php
// LAST UPDATED: 2026-05-01
// ============================================

// ============================================
// SECTION 1: START SESSION & AUTHENTICATION
// PURPOSE: Verifies if user is logged in as admin
// IF FAILS: Redirects to login page
// TO FIX LOGIN ISSUES: Check lines 14-19
// ============================================
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

// ============================================
// SECTION 2: DATABASE CONNECTION
// PURPOSE: Load database configuration and connect
// TO FIX DATABASE ERRORS: Check config/database.php file
// ============================================
require_once '../config/database.php';

// ============================================
// SECTION 3: FETCH ALL STATISTICS FROM DATABASE
// PURPOSE: Get all numbers shown on dashboard cards
// EACH QUERY gets different metric
// TO FIX INCORRECT NUMBERS: Check these queries
// ============================================

// 3.1: Basic Status Counts
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) as count FROM complaints")->fetch()['count'],
    'pending' => $pdo->query("SELECT COUNT(*) as count FROM complaints WHERE status = 'Pending'")->fetch()['count'],
    'in_progress' => $pdo->query("SELECT COUNT(*) as count FROM complaints WHERE status = 'In Progress'")->fetch()['count'],
    'resolved' => $pdo->query("SELECT COUNT(*) as count FROM complaints WHERE status = 'Resolved'")->fetch()['count'],
    'closed' => $pdo->query("SELECT COUNT(*) as count FROM complaints WHERE status = 'Closed'")->fetch()['count']
];

// 3.2: Today's Complaints
$today = date('Y-m-d');
$today_complaints = $pdo->prepare("SELECT COUNT(*) as count FROM complaints WHERE DATE(created_at) = ?");
$today_complaints->execute([$today]);
$stats['today'] = $today_complaints->fetch()['count'];

// 3.3: Weekly Complaints (Last 7 days)
$week_ago = date('Y-m-d', strtotime('-7 days'));
$weekly = $pdo->prepare("SELECT COUNT(*) as count FROM complaints WHERE DATE(created_at) >= ?");
$weekly->execute([$week_ago]);
$stats['weekly'] = $weekly->fetch()['count'];

// 3.4: Complaint Types Distribution (for progress bars)
$type_stats = $pdo->query("
    SELECT complaint_type, COUNT(*) as count 
    FROM complaints 
    GROUP BY complaint_type 
    ORDER BY count DESC
")->fetchAll();

// 3.5: Recent Complaints (Last 10 - shows in table)
$recent = $pdo->query("
    SELECT * FROM complaints 
    ORDER BY created_at DESC 
    LIMIT 10
")->fetchAll();

// 3.6: Urgent Complaints (Pending for more than 3 days)
$urgent = $pdo->query("
    SELECT * FROM complaints 
    WHERE status = 'Pending' 
    AND created_at < DATE_SUB(NOW(), INTERVAL 3 DAY)
    ORDER BY created_at ASC
")->fetchAll();

// 3.7: Monthly Trend for Chart (Last 6 months)
$monthly = $pdo->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved
    FROM complaints 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month ASC
")->fetchAll();

// 3.8: Average Response Time (for resolved complaints only)
$avg_response = $pdo->query("
    SELECT AVG(TIMESTAMPDIFF(HOUR, created_at, updated_at)) as avg_hours
    FROM complaints 
    WHERE status = 'Resolved' AND updated_at IS NOT NULL
")->fetch()['avg_hours'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - BayanAid Admin</title>
    
    <!-- ============================================
    SECTION 4: EXTERNAL DEPENDENCIES
    - style.css: Main site styles (your existing file)
    - Font Awesome: Icons library
    - Chart.js: Graph/chart library
    TO FIX STYLING: Edit ../css/style.css (your file)
    ============================================ -->
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- ============================================
    SECTION 5: DASHBOARD-SPECIFIC STYLES
    PURPOSE: Only styles for admin dashboard layout
    NOTE: These won't override your main style.css
    TO EDIT COLORS: Look for values like #3498db, #2c3e50
    ============================================ -->
    <style>
        /* ===== LAYOUT VARIABLES - Change these to adjust dashboard ===== */
        :root {
            --sidebar-width: 280px;
            --card-shadow: 0 10px 30px rgba(0,0,0,0.1);
            --hover-shadow: 0 15px 40px rgba(52, 152, 219, 0.15);
        }
        
        /* ===== RESET & BODY ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            overflow-x: hidden;
        }
        
        /* ===== SCROLLBAR STYLES ===== */
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; }
        ::-webkit-scrollbar-thumb { background: #3498db; border-radius: 10px; }
        
        /* ===== SIDEBAR LAYOUT ===== */
        .admin-wrapper { display: flex; min-height: 100vh; }
        
        /* ===== SIDEBAR STYLES ===== */
        .admin-sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, #2c3e50 0%, #1e2b37 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 100;
        }
        
        .sidebar-header { padding: 2rem 1.5rem; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header i { font-size: 3rem; color: #3498db; margin-bottom: 1rem; }
        .sidebar-header h2 { font-size: 1.5rem; }
        .sidebar-header p { font-size: 0.9rem; opacity: 0.7; }
        
        /* ===== SIDEBAR MENU ITEMS ===== */
        .admin-menu { list-style: none; padding: 1.5rem 0; }
        .admin-menu li { margin-bottom: 0.3rem; }
        .admin-menu a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 0.9rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        .admin-menu a:hover,
        .admin-menu a.active {
            background: rgba(52, 152, 219, 0.2);
            color: white;
            border-left-color: #3498db;
        }
        
        .menu-badge {
            position: absolute;
            right: 20px;
            background: #e74c3c;
            color: white;
            padding: 0.2rem 0.5rem;
            border-radius: 10px;
            font-size: 0.7rem;
        }
        
        .sidebar-footer {
            position: absolute;
            bottom: 0;
            width: 100%;
            padding: 1.5rem;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-footer a {
            color: rgba(255,255,255,0.6);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        
        /* ===== MAIN CONTENT AREA ===== */
        .admin-main { flex: 1; margin-left: var(--sidebar-width); padding: 2rem; }
        
        /* ===== TOP BAR STYLES ===== */
        .top-bar {
            background: white;
            padding: 1rem 2rem;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title h1 { font-size: 1.8rem; color: #2c3e50; display: flex; align-items: center; gap: 0.5rem; }
        .page-title p { color: #7f8c8d; font-size: 0.9rem; }
        
        .user-info { display: flex; align-items: center; gap: 1.5rem; }
        .date-time { text-align: right; padding-right: 1rem; border-right: 2px solid #e0e7ff; }
        .user-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #3498db, #2980b9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }
        
        /* ===== QUICK ACTION BUTTONS ===== */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .action-card {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            text-decoration: none;
            color: #2c3e50;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
        }
        .action-card:hover {
            transform: translateY(-5px);
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }
        .action-card i { font-size: 2rem; margin-bottom: 0.5rem; color: #3498db; }
        .action-card:hover i { color: white; }
        
        /* ===== STATISTICS CARDS (The 6 number boxes) ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.8rem;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon {
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 3rem;
            color: rgba(52, 152, 219, 0.1);
        }
        .stat-card h3 { font-size: 2.2rem; color: #2c3e50; margin-bottom: 0.3rem; }
        .stat-card p { color: #7f8c8d; font-weight: 500; }
        
        /* ===== DASHBOARD 2-COLUMN GRID ===== */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .chart-card, .info-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
        }
        
        .chart-container { height: 300px; position: relative; }
        
        /* ===== URGENT COMPLAINTS LIST ===== */
        .urgent-list { list-style: none; }
        .urgent-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #f0f2f5;
        }
        .urgent-icon {
            width: 40px;
            height: 40px;
            background: #fee2e2;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #e74c3c;
        }
        
        /* ===== COMPLAINT TYPE PROGRESS BARS ===== */
        .type-list { list-style: none; }
        .type-item { margin-bottom: 1rem; }
        .type-progress {
            height: 8px;
            background: #f0f2f5;
            border-radius: 10px;
            overflow: hidden;
        }
        .type-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #3498db, #2ecc71);
            border-radius: 10px;
            width: 0;
        }
        
        /* ===== RECENT COMPLAINTS TABLE ===== */
        .recent-complaints {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
        }
        
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 1rem; background: #f8f9fa; border-bottom: 2px solid #e0e7ff; }
        td { padding: 1rem; border-bottom: 1px solid #f0f2f5; }
        
        /* ===== STATUS BADGES (reused from style.css but ensured) ===== */
        .status-badge {
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-in-progress { background: #cce5ff; color: #004085; }
        .status-resolved { background: #d4edda; color: #155724; }
        .status-closed { background: #e2e3e5; color: #383d41; }
        
        /* ===== ACTION BUTTONS ===== */
        .action-buttons { display: flex; gap: 0.5rem; }
        .btn-sm {
            padding: 0.4rem 1rem;
            border-radius: 5px;
            font-size: 0.85rem;
            text-decoration: none;
        }
        .btn-view { background: #3498db; color: white; }
        .btn-edit { background: #f39c12; color: white; }
        .btn-view:hover, .btn-edit:hover { opacity: 0.85; }
        
        /* ===== RESPONSIVE DESIGN ===== */
        @media (max-width: 768px) {
            .admin-sidebar { transform: translateX(-100%); }
            .admin-main { margin-left: 0; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .dashboard-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        
        <!-- ============================================
        SECTION 6: LEFT SIDEBAR NAVIGATION
        PURPOSE: Main navigation menu
        TO ADD MENU ITEMS: Copy <li> block below
        ============================================ -->
        <div class="admin-sidebar">
            <div class="sidebar-header">
                <i class="fas fa-hand-holding-heart"></i>
                <h2>BayanAid</h2>
                <p>Barangay Manggahan</p>
            </div>
            
            <ul class="admin-menu">
                <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
                <li>
                    <a href="manage.php">
                        <i class="fas fa-list"></i>
                        <span>Manage Complaints</span>
                        <?php if($stats['pending'] > 0): ?>
                            <span class="menu-badge"><?php echo $stats['pending']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i><span>Analytics</span></a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i><span>Settings</span></a></li>
            </ul>
            
            <div class="sidebar-footer">
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
            </div>
        </div>
        
        <!-- ============================================
        SECTION 7: MAIN CONTENT AREA
        PURPOSE: All dashboard content goes here
        ============================================ -->
        <div class="admin-main">
            
            <!-- ===== 7.1: TOP BAR (Welcome + Date/Time) ===== -->
            <div class="top-bar">
                <div class="page-title">
                    <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
                    <p>Welcome back, Admin! Here's what's happening today.</p>
                </div>
                <div class="user-info">
                    <div class="date-time">
                        <div class="date" id="currentDate"></div>
                        <div class="time" id="currentTime"></div>
                    </div>
                    <div class="user-profile">
                        <div class="user-avatar"><i class="fas fa-user-shield"></i></div>
                    </div>
                </div>
            </div>
            
            <!-- ===== 7.2: QUICK ACTION BUTTONS ===== -->
            <div class="quick-actions">
                <a href="manage.php?status=pending" class="action-card"><i class="fas fa-clock"></i> <span>  View Pending</span></a>
                <a href="manage.php?status=in_progress" class="action-card"><i class="fas fa-spinner">  </i><span>  In Progress</span></a>
                <a href="manage.php?status=resolved" class="action-card"><i class="fas fa-check-circle"> </i><span>  Resolved</span></a>
                <a href="reports.php" class="action-card"> <i class="fas fa-download"></i> <span>  Download Report</span></a>
            </div>
            
            <!-- ===== 7.3: STATISTICS CARDS (6 cards) ===== -->
            <div class="stats-grid">
                <div class="stat-card"><i class="fas fa-file-alt stat-icon"></i><h3><?php echo $stats['total']; ?></h3><p>Total Complaints</p></div>
                <div class="stat-card"><i class="fas fa-clock stat-icon"></i><h3><?php echo $stats['pending']; ?></h3><p>Pending</p></div>
                <div class="stat-card"><i class="fas fa-spinner stat-icon"></i><h3><?php echo $stats['in_progress']; ?></h3><p>In Progress</p></div>
                <div class="stat-card"><i class="fas fa-check-circle stat-icon"></i><h3><?php echo $stats['resolved']; ?></h3><p>Resolved</p></div>
                <div class="stat-card"><i class="fas fa-calendar-day stat-icon"></i><h3><?php echo $stats['today']; ?></h3><p>Today's Complaints</p></div>
                <div class="stat-card"><i class="fas fa-hourglass-half stat-icon"></i><h3><?php echo $avg_response ? round($avg_response) : 0; ?>h</h3><p>Avg. Response Time</p></div>
            </div>
            
            <!-- ===== 7.4: DASHBOARD 2-COLUMN GRID ===== -->
            <div class="dashboard-grid">
                
                <!-- LEFT COLUMN: Chart -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h2><i class="fas fa-chart-line"></i> 6-Month Trend</h2>
                        <span class="chart-period">Last 6 months</span>
                    </div>
                    <div class="chart-container">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
                
                <!-- RIGHT COLUMN: Urgent + Complaint Types -->
                <div>
                    <!-- Urgent Complaints Box -->
                    <div class="info-card">
                        <div class="info-header">
                            <h2><i class="fas fa-exclamation-triangle" style="color: #e74c3c;"></i> Urgent Attention</h2>
                            <?php if(count($urgent) > 0): ?>
                                <span class="badge"><?php echo count($urgent); ?> urgent</span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if(count($urgent) > 0): ?>
                            <ul class="urgent-list">
                                <?php foreach(array_slice($urgent, 0, 5) as $urgent_item): ?>
                                    <li class="urgent-item">
                                        <div class="urgent-icon"><i class="fas fa-exclamation"></i></div>
                                        <div class="urgent-info">
                                            <h4><?php echo htmlspecialchars($urgent_item['complainant_name']); ?></h4>
                                            <p><?php echo substr($urgent_item['complaint_description'], 0, 50); ?>...</p>
                                        </div>
                                        <div class="urgent-time">
                                            <?php $days = round((time() - strtotime($urgent_item['created_at'])) / (60 * 60 * 24)); echo $days . 'd ago'; ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p style="text-align: center; color: #7f8c8d; padding: 2rem;"><i class="fas fa-check-circle" style="color: #27ae60; font-size: 2rem; display: block; margin-bottom: 0.5rem;"></i>No urgent complaints</p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Complaint Types Distribution Box -->
                    <div class="info-card">
                        <h2><i class="fas fa-chart-pie"></i> Complaint Types</h2>
                        <ul class="type-list">
                            <?php 
                            $total_types = array_sum(array_column($type_stats, 'count'));
                            foreach($type_stats as $type): 
                                $percentage = $total_types > 0 ? round(($type['count'] / $total_types) * 100) : 0;
                            ?>
                                <li class="type-item">
                                    <div class="type-info"><span><?php echo $type['complaint_type']; ?></span><span><?php echo $type['count']; ?> (<?php echo $percentage; ?>%)</span></div>
                                    <div class="type-progress"><div class="type-progress-bar" style="width: <?php echo $percentage; ?>%;"></div></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
            
            <!-- ===== 7.5: RECENT COMPLAINTS TABLE ===== -->
            <div class="recent-complaints">
                <div class="section-header">
                    <h2><i class="fas fa-history"></i> Recent Complaints</h2>
                    <a href="manage.php" class="view-all-link">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr><th>Reference #</th><th>Complainant</th><th>Type</th><th>Date Filed</th><th>Status</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php if(count($recent) > 0): ?>
                                <?php foreach($recent as $complaint): ?>
                                    <tr>
                                        <td><strong><?php echo $complaint['reference_number']; ?></strong></td>
                                        <td><?php echo htmlspecialchars($complaint['complainant_name']); ?></td>
                                        <td><?php echo $complaint['complaint_type']; ?></td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($complaint['created_at'])); ?></td>
                                        <td><span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $complaint['status'])); ?>"><?php echo $complaint['status']; ?></span></td>
                                        <td class="action-buttons">
                                            <a href="view-complaint.php?id=<?php echo $complaint['id']; ?>" class="btn-sm btn-view"><i class="fas fa-eye"></i> View</a>
                                            <a href="manage.php?edit=<?php echo $complaint['id']; ?>" class="btn-sm btn-edit"><i class="fas fa-edit"></i> Edit</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" style="text-align: center; padding: 2rem;"><i class="fas fa-inbox" style="font-size: 3rem; display: block; margin-bottom: 1rem;"></i>No complaints found</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- ============================================
    SECTION 8: JAVASCRIPT
    PURPOSE: Live clock and Chart.js graph
    TO FIX CHART ISSUES: Check the months/totals arrays below
    ============================================ -->
    <script>
        // 8.1: Live Date and Time Update
        function updateDateTime() {
            const now = new Date();
            const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            const timeOptions = { hour: '2-digit', minute: '2-digit', second: '2-digit' };
            
            document.getElementById('currentDate').textContent = now.toLocaleDateString('en-US', dateOptions);
            document.getElementById('currentTime').textContent = now.toLocaleTimeString('en-US', timeOptions);
        }
        
        updateDateTime();
        setInterval(updateDateTime, 1000);
        
        // 8.2: Chart.js Configuration - Line Chart for Monthly Trend
        const ctx = document.getElementById('trendChart').getContext('2d');
        
        // Data from PHP (passed as JSON)
        const months = <?php echo json_encode(array_column($monthly, 'month')); ?>;
        const totals = <?php echo json_encode(array_column($monthly, 'total')); ?>;
        const resolved = <?php echo json_encode(array_column($monthly, 'resolved')); ?>;
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: months.map(m => {
                    const [year, month] = m.split('-');
                    return new Date(year, month-1).toLocaleString('default', { month: 'short' }) + ' ' + year;
                }),
                datasets: [{
                    label: 'Total Complaints',
                    data: totals,
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#3498db',
                    pointBorderColor: 'white',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 8
                }, {
                    label: 'Resolved',
                    data: resolved,
                    borderColor: '#27ae60',
                    backgroundColor: 'rgba(39, 174, 96, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#27ae60',
                    pointBorderColor: 'white',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { usePointStyle: true, padding: 20 } },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: { y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } }, x: { grid: { display: false } } },
                animation: { duration: 2000, easing: 'easeInOutQuart' }
            }
        });
        
        // 8.3: Animate progress bars on page load
        window.addEventListener('load', function() {
            const progressBars = document.querySelectorAll('.type-progress-bar');
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0';
                setTimeout(() => { bar.style.width = width; }, 100);
            });
        });
    </script>
</body>
</html>