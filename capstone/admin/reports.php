<?php
// COMMENT: Simulan ang session para macheck kung naka-login ang admin.
session_start();

// COMMENT: Kung hindi naka-login ang admin, ibalik sa login page.
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit();
}

// COMMENT: Isama ang database connection.
require_once '../config/database.php';

// COMMENT: Kunin ang statistics by complaint type.
$type_stats = $pdo->query("
    SELECT complaint_type, COUNT(*) as count 
    FROM complaints 
    GROUP BY complaint_type 
    ORDER BY count DESC
")->fetchAll();

// COMMENT: Kunin ang monthly statistics - total complaints at resolved complaints kada buwan.
$monthly_stats = $pdo->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved
    FROM complaints 
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
")->fetchAll();

// COMMENT: Kunin ang statistics by status.
$status_stats = $pdo->query("
    SELECT status, COUNT(*) as count 
    FROM complaints 
    GROUP BY status
")->fetchAll();

// COMMENT: Kunin ang daily trend for the last 30 days.
$daily_stats = $pdo->query("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as count
    FROM complaints 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(created_at)
    ORDER BY date ASC
")->fetchAll();

// COMMENT: Kunin ang top complainants.
$top_complainants = $pdo->query("
    SELECT 
        complainant_name,
        COUNT(*) as count
    FROM complaints 
    GROUP BY complainant_name
    ORDER BY count DESC
    LIMIT 5
")->fetchAll();

// COMMENT: Kunin ang average response time per status.
$avg_response = $pdo->query("
    SELECT 
        AVG(CASE WHEN status = 'Resolved' THEN TIMESTAMPDIFF(HOUR, created_at, updated_at) END) as avg_resolution_hours,
        AVG(CASE WHEN status = 'In Progress' THEN TIMESTAMPDIFF(HOUR, created_at, updated_at) END) as avg_progress_hours,
        COUNT(*) as total_complaints
    FROM complaints 
")->fetch();

// COMMENT: Kunin ang performance this month vs last month.
$current_month = date('Y-m');
$last_month = date('Y-m', strtotime('-1 month'));

$current_month_count = $pdo->prepare("
    SELECT COUNT(*) as count FROM complaints 
    WHERE DATE_FORMAT(created_at, '%Y-%m') = ?
");
$current_month_count->execute([$current_month]);
$current_total = $current_month_count->fetch()['count'];

$last_month_count = $pdo->prepare("
    SELECT COUNT(*) as count FROM complaints 
    WHERE DATE_FORMAT(created_at, '%Y-%m') = ?
");
$last_month_count->execute([$last_month]);
$last_total = $last_month_count->fetch()['count'];

$performance_change = $last_total > 0 ? round((($current_total - $last_total) / $last_total) * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - BayanAid Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- COMMENT: Isama ang Chart.js library para sa mga graphs at charts. -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* COMMENT: Modern Reports Page Styles */
        :root {
            --sidebar-width: 280px;
            --card-shadow: 0 10px 30px rgba(0,0,0,0.1);
            --hover-shadow: 0 15px 40px rgba(52, 152, 219, 0.15);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
        }
        
        /* COMMENT: Modern Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #3498db;
            border-radius: 10px;
        }
        
        /* COMMENT: Admin Layout */
        .admin-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        /* COMMENT: Sidebar Styles */
        .admin-sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, #2c3e50 0%, #1e2b37 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 2px 0 20px rgba(0,0,0,0.1);
            z-index: 100;
        }
        
        .sidebar-header {
            padding: 2rem 1.5rem;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-header i {
            font-size: 3rem;
            color: #3498db;
            margin-bottom: 1rem;
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        .sidebar-header h2 {
            font-size: 1.5rem;
            margin-bottom: 0.3rem;
        }
        
        .sidebar-header p {
            font-size: 0.9rem;
            opacity: 0.7;
        }
        
        .admin-menu {
            list-style: none;
            padding: 1.5rem 0;
        }
        
        .admin-menu li {
            margin-bottom: 0.3rem;
        }
        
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
        
        .admin-menu a i {
            width: 20px;
            font-size: 1.2rem;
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
            transition: all 0.3s ease;
        }
        
        .sidebar-footer a:hover {
            color: #e74c3c;
            transform: translateX(5px);
        }
        
        /* COMMENT: Main Content */
        .admin-main {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 2rem;
        }
        
        /* COMMENT: Top Bar */
        .top-bar {
            background: white;
            padding: 1.5rem 2rem;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideInDown 0.5s ease;
        }
        
        @keyframes slideInDown {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .page-title h1 {
            font-size: 2rem;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .page-title p {
            color: #7f8c8d;
            font-size: 1rem;
        }
        
        .date-range {
            background: #f8f9fa;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            color: #2c3e50;
            font-weight: 500;
        }
        
        .date-range i {
            color: #3498db;
            margin-right: 0.5rem;
        }
        
        /* COMMENT: Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.5s ease;
            animation-fill-mode: both;
        }
        
        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }
        
        @keyframes fadeInUp {
            from {
                transform: translateY(20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--hover-shadow);
        }
        
        .stat-icon {
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 2.5rem;
            color: rgba(52, 152, 219, 0.1);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover .stat-icon {
            transform: rotate(15deg) scale(1.2);
            color: rgba(52, 152, 219, 0.2);
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 0.3rem;
        }
        
        .stat-label {
            color: #7f8c8d;
            font-weight: 500;
        }
        
        .stat-trend {
            display: inline-block;
            margin-top: 0.5rem;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
        }
        
        .trend-up {
            background: #d4edda;
            color: #27ae60;
        }
        
        .trend-down {
            background: #f8d7da;
            color: #e74c3c;
        }
        
        /* COMMENT: Chart Grid */
        .chart-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        @media (max-width: 1200px) {
            .chart-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* COMMENT: Report Card */
        .report-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .report-card:hover {
            box-shadow: var(--hover-shadow);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f0f2f5;
        }
        
        .card-header h2 {
            color: #2c3e50;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .card-header h2 i {
            color: #3498db;
        }
        
        .badge {
            background: #3498db;
            color: white;
            padding: 0.3rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
        }
        
        /* COMMENT: Chart Container */
        .chart-container {
            height: 350px;
            position: relative;
        }
        
        /* COMMENT: Summary Table */
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            text-align: left;
            padding: 1rem;
            background: #f8f9fa;
            color: #2c3e50;
            font-weight: 600;
            border-bottom: 2px solid #e0e7ff;
        }
        
        td {
            padding: 1rem;
            border-bottom: 1px solid #f0f2f5;
            color: #34495e;
        }
        
        tr {
            transition: all 0.3s ease;
        }
        
        tr:hover {
            background: #f8f9fa;
            transform: scale(1.01);
        }
        
        .progress-bar {
            width: 100%;
            height: 8px;
            background: #f0f2f5;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 0.3rem;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #3498db, #2ecc71);
            border-radius: 10px;
            transition: width 1s ease;
        }
        
        /* COMMENT: Export Buttons */
        .export-buttons {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-bottom: 1.5rem;
        }
        
        .btn-export {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            background: white;
            color: #2c3e50;
            border: 1px solid #e0e7ff;
        }
        
        .btn-export:hover {
            background: #3498db;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }
        
        .btn-export i {
            transition: transform 0.3s ease;
        }
        
        .btn-export:hover i {
            transform: translateY(-2px);
        }
        
        /* COMMENT: Insight Cards */
        .insight-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }
        
        .insight-card {
            background: linear-gradient(135deg, #f8f9fa, #ffffff);
            padding: 1.5rem;
            border-radius: 10px;
            border-left: 4px solid #3498db;
        }
        
        .insight-card h4 {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }
        
        .insight-card p {
            color: #2c3e50;
            font-size: 1.2rem;
            font-weight: 600;
        }
        
        /* COMMENT: Responsive */
        @media (max-width: 768px) {
            .admin-sidebar {
                transform: translateX(-100%);
            }
            
            .admin-main {
                margin-left: 0;
            }
            
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .top-bar {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .export-buttons {
                justify-content: center;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- COMMENT: Admin Sidebar - laging visible sa kaliwa. -->
        <div class="admin-sidebar">
            <div class="sidebar-header">
                <i class="fas fa-hand-holding-heart"></i>
                <h2>BayanAid</h2>
                <p>Barangay Manggahan</p>
            </div>
            
            <!-- COMMENT: Mga menu items sa sidebar. Naka-highlight ang Reports dahil active page ito. -->
            <ul class="admin-menu">
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="manage.php"><i class="fas fa-list"></i> Manage Complaints</a></li>
                <li><a href="reports.php" class="active"><i class="fas fa-chart-bar"></i> Reports & Analytics</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
            
            <div class="sidebar-footer">
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <!-- COMMENT: Main content area - dito makikita ang mga reports at charts. -->
        <div class="admin-main">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="page-title">
                    <h1><i class="fas fa-chart-bar"></i> Reports & Analytics</h1>
                    <p>Comprehensive data analysis and insights</p>
                </div>
                <div class="date-range">
                    <i class="fas fa-calendar"></i> 
                    <?php echo date('F d, Y'); ?>
                </div>
            </div>
            
            <!-- Export Buttons -->
            <div class="export-buttons">
                <button class="btn-export" onclick="exportAsPDF()">
                    <i class="fas fa-file-pdf"></i> Export as PDF
                </button>
                <button class="btn-export" onclick="exportAsExcel()">
                    <i class="fas fa-file-excel"></i> Export as Excel
                </button>
                <button class="btn-export" onclick="printReport()">
                    <i class="fas fa-print"></i> Print Report
                </button>
            </div>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-file-alt stat-icon"></i>
                    <div class="stat-value"><?php echo array_sum(array_column($type_stats, 'count')); ?></div>
                    <div class="stat-label">Total Complaints</div>
                    <span class="stat-trend <?php echo $performance_change >= 0 ? 'trend-up' : 'trend-down'; ?>">
                        <i class="fas fa-arrow-<?php echo $performance_change >= 0 ? 'up' : 'down'; ?>"></i>
                        <?php echo abs($performance_change); ?>% from last month
                    </span>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-check-circle stat-icon"></i>
                    <?php 
                    $resolved_count = 0;
                    foreach($status_stats as $stat) {
                        if($stat['status'] == 'Resolved') $resolved_count = $stat['count'];
                    }
                    ?>
                    <div class="stat-value"><?php echo $resolved_count; ?></div>
                    <div class="stat-label">Resolved</div>
                    <span class="stat-trend trend-up">
                        <i class="fas fa-check"></i>
                        <?php 
                        $total = array_sum(array_column($type_stats, 'count'));
                        echo $total > 0 ? round(($resolved_count / $total) * 100) : 0; ?>% success rate
                    </span>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-clock stat-icon"></i>
                    <div class="stat-value"><?php echo round($avg_response['avg_resolution_hours'] ?? 0); ?>h</div>
                    <div class="stat-label">Avg Resolution Time</div>
                    <span class="stat-trend">
                        <i class="fas fa-hourglass-half"></i>
                        <?php echo ($avg_response['avg_resolution_hours'] ?? 0) < 48 ? 'Fast' : 'Slow'; ?>
                    </span>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-chart-line stat-icon"></i>
                    <div class="stat-value"><?php echo count($monthly_stats); ?></div>
                    <div class="stat-label">Months Tracked</div>
                    <span class="stat-trend">
                        <i class="fas fa-calendar"></i>
                        Since <?php echo $monthly_stats ? date('M Y', strtotime(end($monthly_stats)['month'])) : 'N/A'; ?>
                    </span>
                </div>
            </div>
            
            <!-- Chart Grid -->
            <div class="chart-grid">
                <!-- Complaints by Type Chart -->
                <div class="report-card">
                    <div class="card-header">
                        <h2><i class="fas fa-chart-pie"></i> Complaints by Type</h2>
                        <span class="badge">Distribution</span>
                    </div>
                    <div class="chart-container">
                        <canvas id="typeChart"></canvas>
                    </div>
                </div>
                
                <!-- Status Distribution Chart -->
                <div class="report-card">
                    <div class="card-header">
                        <h2><i class="fas fa-chart-pie"></i> Status Distribution</h2>
                        <span class="badge">Current Status</span>
                    </div>
                    <div class="chart-container">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Monthly Trends Chart -->
            <div class="report-card">
                <div class="card-header">
                    <h2><i class="fas fa-chart-line"></i> Monthly Trends</h2>
                    <span class="badge">Last 12 Months</span>
                </div>
                <div class="chart-container">
                    <canvas id="monthlyChart"></canvas>
                </div>
            </div>
            
            <!-- Daily Trends Chart -->
            <div class="report-card">
                <div class="card-header">
                    <h2><i class="fas fa-calendar-day"></i> Daily Activity (Last 30 Days)</h2>
                    <span class="badge">Daily Complaints</span>
                </div>
                <div class="chart-container">
                    <canvas id="dailyChart"></canvas>
                </div>
            </div>
            
            <!-- Summary Table -->
            <div class="report-card">
                <div class="card-header">
                    <h2><i class="fas fa-table"></i> Summary Statistics</h2>
                    <span class="badge">Detailed Breakdown</span>
                </div>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Complaint Type</th>
                                <th>Number of Complaints</th>
                                <th>Percentage</th>
                                <th>Trend</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total = array_sum(array_column($type_stats, 'count'));
                            foreach($type_stats as $stat): 
                            $percentage = round(($stat['count'] / $total) * 100, 1);
                            ?>
                            <tr>
                                <td><strong><?php echo $stat['complaint_type']; ?></strong></td>
                                <td><?php echo $stat['count']; ?></td>
                                <td>
                                    <?php echo $percentage; ?>%
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $percentage; ?>%;"></div>
                                    </div>
                                </td>
                                <td>
                                    <?php if($percentage > 20): ?>
                                        <span style="color: #e74c3c;"><i class="fas fa-arrow-up"></i> High</span>
                                    <?php elseif($percentage > 10): ?>
                                        <span style="color: #f39c12;"><i class="fas fa-minus"></i> Medium</span>
                                    <?php else: ?>
                                        <span style="color: #27ae60;"><i class="fas fa-arrow-down"></i> Low</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Top Complainants -->
            <div class="report-card">
                <div class="card-header">
                    <h2><i class="fas fa-users"></i> Top Complainants</h2>
                    <span class="badge">Most Active</span>
                </div>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Complainant Name</th>
                                <th>Number of Complaints</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($top_complainants as $complainant): 
                            $percentage = round(($complainant['count'] / $total) * 100, 1);
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($complainant['complainant_name']); ?></td>
                                <td><?php echo $complainant['count']; ?></td>
                                <td><?php echo $percentage; ?>%</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Insights Section -->
            <div class="insight-grid">
                <div class="insight-card">
                    <h4><i class="fas fa-lightbulb"></i> Key Insight</h4>
                    <p>
                        <?php 
                        $top_type = $type_stats[0]['complaint_type'] ?? 'None';
                        echo "Most common complaint: <strong>$top_type</strong>";
                        ?>
                    </p>
                </div>
                
                <div class="insight-card">
                    <h4><i class="fas fa-tachometer-alt"></i> Performance</h4>
                    <p>
                        <?php 
                        $resolution_rate = $total > 0 ? round(($resolved_count / $total) * 100) : 0;
                        echo "Resolution rate: <strong>{$resolution_rate}%</strong>";
                        ?>
                    </p>
                </div>
                
                <div class="insight-card">
                    <h4><i class="fas fa-clock"></i> Response Time</h4>
                    <p>
                        <?php 
                        $avg_hours = round($avg_response['avg_resolution_hours'] ?? 0);
                        $avg_days = round($avg_hours / 24, 1);
                        echo "Average: <strong>{$avg_hours}h</strong> ({$avg_days} days)";
                        ?>
                    </p>
                </div>
                
                <div class="insight-card">
                    <h4><i class="fas fa-chart-line"></i> Monthly Trend</h4>
                    <p>
                        <?php 
                        $trend = $performance_change >= 0 ? 'increasing' : 'decreasing';
                        $color = $performance_change >= 0 ? '#27ae60' : '#e74c3c';
                        echo "Complaints are <strong style='color: $color;'>$trend</strong>";
                        ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // COMMENT: Pie chart para sa complaints by type.
        const typeCtx = document.getElementById('typeChart').getContext('2d');
        new Chart(typeCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_column($type_stats, 'complaint_type')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($type_stats, 'count')); ?>,
                    backgroundColor: [
                        '#3498db', '#e74c3c', '#2ecc71', '#f39c12', 
                        '#9b59b6', '#1abc9c', '#34495e', '#e67e22'
                    ],
                    borderWidth: 0,
                    hoverOffset: 15
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                            pointStyle: 'circle'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                },
                animation: {
                    animateScale: true,
                    animateRotate: true
                }
            }
        });
        
        // COMMENT: Pie chart para sa status distribution.
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode(array_column($status_stats, 'status')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($status_stats, 'count')); ?>,
                    backgroundColor: [
                        '#f39c12', // Pending
                        '#3498db', // In Progress
                        '#2ecc71', // Resolved
                        '#95a5a6'  // Closed
                    ],
                    borderWidth: 0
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
        
        // COMMENT: Line chart para sa monthly trends.
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_reverse(array_column($monthly_stats, 'month'))); ?>,
                datasets: [{
                    label: 'Total Complaints',
                    data: <?php echo json_encode(array_reverse(array_column($monthly_stats, 'total'))); ?>,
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
                    data: <?php echo json_encode(array_reverse(array_column($monthly_stats, 'resolved'))); ?>,
                    borderColor: '#2ecc71',
                    backgroundColor: 'rgba(46, 204, 113, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#2ecc71',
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
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        }
                    }
                }
            }
        });
        
        // COMMENT: Bar chart para sa daily trends.
        const dailyCtx = document.getElementById('dailyChart').getContext('2d');
        new Chart(dailyCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($daily_stats, 'date')); ?>,
                datasets: [{
                    label: 'Complaints',
                    data: <?php echo json_encode(array_column($daily_stats, 'count')); ?>,
                    backgroundColor: '#3498db',
                    borderRadius: 5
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
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
        
        // COMMENT: Export functions
        function exportAsPDF() {
            alert('PDF export feature coming soon!');
            // You can implement PDF export using libraries like jspdf
        }
        
        function exportAsExcel() {
            alert('Excel export feature coming soon!');
            // You can implement Excel export using libraries like SheetJS
        }
        
        function printReport() {
            window.print();
        }
        
        // COMMENT: Animate progress bars on load
        window.addEventListener('load', function() {
            const progressBars = document.querySelectorAll('.progress-fill');
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0';
                setTimeout(() => {
                    bar.style.width = width;
                }, 100);
            });
        });
    </script>
</body>
</html>