<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}
require_once '../config/database.php';

// Bulk actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_action'])) {
    $action = $_POST['bulk_action'];
    $selected = $_POST['selected'] ?? [];
    
    if (!empty($selected)) {
        $ids = implode(',', array_map('intval', $selected));
        
        switch($action) {
            case 'delete':
                $pdo->exec("DELETE FROM complaints WHERE id IN ($ids)");
                $success = "Selected complaints deleted successfully!";
                break;
            case 'status_pending':
                $pdo->exec("UPDATE complaints SET status = 'Pending' WHERE id IN ($ids)");
                $success = "Status updated to Pending for selected complaints!";
                break;
            case 'status_progress':
                $pdo->exec("UPDATE complaints SET status = 'In Progress' WHERE id IN ($ids)");
                $success = "Status updated to In Progress for selected complaints!";
                break;
            case 'status_resolved':
                $pdo->exec("UPDATE complaints SET status = 'Resolved' WHERE id IN ($ids)");
                $success = "Status updated to Resolved for selected complaints!";
                break;
        }
    }
}

// Update single complaint
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $id = $_POST['complaint_id'];
    $status = $_POST['status'];
    $remarks = $_POST['remarks'];
    
    $stmt = $pdo->prepare("UPDATE complaints SET status = ?, admin_remarks = ? WHERE id = ?");
    $stmt->execute([$status, $remarks, $id]);
    
    $success = "Complaint #" . $_POST['reference'] . " updated successfully!";
}

// Filters
$where = [];
$params = [];

// Status filter
if (isset($_GET['status']) && $_GET['status'] != '') {
    $status_filter = $_GET['status'];
    $status_map = [
        'pending' => 'Pending',
        'in_progress' => 'In Progress',
        'resolved' => 'Resolved',
        'closed' => 'Closed'
    ];
    if (isset($status_map[$status_filter])) {
        $where[] = "status = ?";
        $params[] = $status_map[$status_filter];
    }
}

// Type filter
if (isset($_GET['type']) && $_GET['type'] != '') {
    $where[] = "complaint_type = ?";
    $params[] = $_GET['type'];
}

// Date range filter
if (isset($_GET['date_from']) && $_GET['date_from'] != '') {
    $where[] = "DATE(created_at) >= ?";
    $params[] = $_GET['date_from'];
}

if (isset($_GET['date_to']) && $_GET['date_to'] != '') {
    $where[] = "DATE(created_at) <= ?";
    $params[] = $_GET['date_to'];
}

// Search
if (isset($_GET['search']) && $_GET['search'] != '') {
    $search = '%' . $_GET['search'] . '%';
    $where[] = "(reference_number LIKE ? OR complainant_name LIKE ? OR complainant_contact LIKE ? OR complaint_description LIKE ?)";
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
}

// Build query
$sql = "SELECT * FROM complaints";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY created_at DESC";

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Get total count for pagination
$count_sql = str_replace("SELECT *", "SELECT COUNT(*) as count", $sql);
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total = $count_stmt->fetch()['count'];
$total_pages = ceil($total / $limit);

// Get paginated results
$sql .= " LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

// Get all types for filter dropdown
$types = $pdo->query("SELECT DISTINCT complaint_type FROM complaints ORDER BY complaint_type")->fetchAll();

// Get statistics for this filtered set
$stats_sql = str_replace("SELECT *", "SELECT status, COUNT(*) as count", $sql);
$stats_sql = preg_replace("/ORDER BY.*/", "", $stats_sql) . " GROUP BY status";
$stats_stmt = $pdo->prepare($stats_sql);
$stats_stmt->execute($params);
$status_stats = [];
foreach($stats_stmt->fetchAll() as $stat) {
    $status_stats[$stat['status']] = $stat['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Complaints - BayanAid Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Same sidebar styles as dashboard.php */
        :root {
            --sidebar-width: 280px;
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
        
        .admin-wrapper {
            display: flex;
        }
        
        .admin-sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, #2c3e50 0%, #1e2b37 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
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
        }
        
        .sidebar-header h2 {
            font-size: 1.5rem;
        }
        
        .admin-menu {
            list-style: none;
            padding: 1.5rem 0;
        }
        
        .admin-menu a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 0.9rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.3s ease;
        }
        
        .admin-menu a:hover,
        .admin-menu a.active {
            background: rgba(52, 152, 219, 0.2);
            color: white;
            border-left: 4px solid #3498db;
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
        
        .admin-main {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 2rem;
        }
        
        /* Top Bar */
        .top-bar {
            background: white;
            padding: 1rem 2rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title h1 {
            color: #2c3e50;
        }
        
        .page-title p {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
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
        
        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .filter-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            cursor: pointer;
        }
        
        .filter-header h2 {
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .filter-toggle {
            color: #3498db;
            transition: transform 0.3s ease;
        }
        
        .filter-toggle.rotated {
            transform: rotate(180deg);
        }
        
        .filter-content {
            display: block;
        }
        
        .filter-content.hidden {
            display: none;
        }
        
        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 0.3rem;
        }
        
        .filter-group select,
        .filter-group input {
            padding: 0.8rem;
            border: 2px solid #e0e7ff;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        
        .filter-group select:focus,
        .filter-group input:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .filter-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1rem;
        }
        
        .btn-filter {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .btn-apply {
            background: #3498db;
            color: white;
        }
        
        .btn-apply:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }
        
        .btn-reset {
            background: #e74c3c;
            color: white;
        }
        
        .btn-reset:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }
        
        /* Status Stats */
        .status-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-pill {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .stat-pill:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .stat-pill .count {
            font-size: 1.8rem;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .stat-pill .label {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        .stat-pill.pending { border-top: 4px solid #f39c12; }
        .stat-pill.in-progress { border-top: 4px solid #3498db; }
        .stat-pill.resolved { border-top: 4px solid #27ae60; }
        .stat-pill.closed { border-top: 4px solid #95a5a6; }
        
        /* Bulk Actions */
        .bulk-actions {
            background: white;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            display: flex;
            gap: 1rem;
            align-items: center;
            border: 2px dashed #3498db;
        }
        
        .bulk-select {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .bulk-select input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .bulk-actions select {
            padding: 0.5rem;
            border: 1px solid #e0e7ff;
            border-radius: 5px;
        }
        
        .btn-bulk {
            padding: 0.5rem 1rem;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-bulk:hover {
            background: #2980b9;
        }
        
        /* Table */
        .complaints-table {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
        }
        
        .row-select {
            width: 30px;
            text-align: center;
        }
        
        .row-select input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-in-progress { background: #cce5ff; color: #004085; }
        .status-resolved { background: #d4edda; color: #155724; }
        .status-closed { background: #e2e3e5; color: #383d41; }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-icon {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .btn-view {
            background: #3498db;
        }
        
        .btn-edit {
            background: #f39c12;
        }
        
        .btn-delete {
            background: #e74c3c;
        }
        
        .btn-icon:hover {
            transform: scale(1.1);
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .modal-content {
            background: white;
            width: 500px;
            margin: 100px auto;
            padding: 2rem;
            border-radius: 15px;
            position: relative;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .modal-header h2 {
            color: #2c3e50;
        }
        
        .close {
            font-size: 1.5rem;
            cursor: pointer;
            color: #7f8c8d;
            transition: color 0.3s ease;
        }
        
        .close:hover {
            color: #e74c3c;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2c3e50;
            font-weight: 500;
        }
        
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e0e7ff;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #3498db;
            outline: none;
        }
        
        .modal-footer {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
        }
        
        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
            margin-top: 2rem;
        }
        
        .page-link {
            padding: 0.5rem 1rem;
            background: white;
            border: 1px solid #e0e7ff;
            border-radius: 5px;
            color: #2c3e50;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .page-link:hover,
        .page-link.active {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }
        
        /* Alert */
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            animation: slideIn 0.3s ease;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <div class="sidebar-header">
                <i class="fas fa-hand-holding-heart"></i>
                <h2>BayanAid</h2>
                <p>Barangay Manggahan</p>
            </div>
            
            <ul class="admin-menu">
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="manage.php" class="active"><i class="fas fa-list"></i> Manage Complaints</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Analytics</a></li>
                <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
            
            <div class="sidebar-footer">
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="admin-main">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="page-title">
                    <h1><i class="fas fa-list"></i> Manage Complaints</h1>
                    <p>View and manage all community complaints</p>
                </div>
                <div class="user-info">
                    <div class="user-avatar">
                        <i class="fas fa-user-shield"></i>
                    </div>
                </div>
            </div>
            
            <?php if(isset($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <!-- Status Stats -->
            <div class="status-stats">
                <div class="stat-pill pending">
                    <div class="count"><?php echo $status_stats['Pending'] ?? 0; ?></div>
                    <div class="label">Pending</div>
                </div>
                <div class="stat-pill in-progress">
                    <div class="count"><?php echo $status_stats['In Progress'] ?? 0; ?></div>
                    <div class="label">In Progress</div>
                </div>
                <div class="stat-pill resolved">
                    <div class="count"><?php echo $status_stats['Resolved'] ?? 0; ?></div>
                    <div class="label">Resolved</div>
                </div>
                <div class="stat-pill closed">
                    <div class="count"><?php echo $status_stats['Closed'] ?? 0; ?></div>
                    <div class="label">Closed</div>
                </div>
                <div class="stat-pill">
                    <div class="count"><?php echo $total; ?></div>
                    <div class="label">Total Filtered</div>
                </div>
            </div>
            
            <!-- Filter Section -->
            <div class="filter-section">
                <div class="filter-header" onclick="toggleFilter()">
                    <h2><i class="fas fa-filter"></i> Filter Complaints</h2>
                    <i class="fas fa-chevron-down filter-toggle" id="filterToggle"></i>
                </div>
                
                <div class="filter-content" id="filterContent">
                    <form method="GET" action="">
                        <div class="filter-grid">
                            <div class="filter-group">
                                <label>Status</label>
                                <select name="status">
                                    <option value="">All Status</option>
                                    <option value="pending" <?php echo (isset($_GET['status']) && $_GET['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                    <option value="in_progress" <?php echo (isset($_GET['status']) && $_GET['status'] == 'in_progress') ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="resolved" <?php echo (isset($_GET['status']) && $_GET['status'] == 'resolved') ? 'selected' : ''; ?>>Resolved</option>
                                    <option value="closed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'closed') ? 'selected' : ''; ?>>Closed</option>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label>Complaint Type</label>
                                <select name="type">
                                    <option value="">All Types</option>
                                    <?php foreach($types as $type): ?>
                                        <option value="<?php echo $type['complaint_type']; ?>" 
                                            <?php echo (isset($_GET['type']) && $_GET['type'] == $type['complaint_type']) ? 'selected' : ''; ?>>
                                            <?php echo $type['complaint_type']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label>Date From</label>
                                <input type="date" name="date_from" value="<?php echo $_GET['date_from'] ?? ''; ?>">
                            </div>
                            
                            <div class="filter-group">
                                <label>Date To</label>
                                <input type="date" name="date_to" value="<?php echo $_GET['date_to'] ?? ''; ?>">
                            </div>
                            
                            <div class="filter-group">
                                <label>Search</label>
                                <input type="text" name="search" placeholder="Reference, name, contact..." 
                                       value="<?php echo $_GET['search'] ?? ''; ?>">
                            </div>
                        </div>
                        
                        <div class="filter-actions">
                            <button type="submit" class="btn-filter btn-apply">
                                <i class="fas fa-search"></i> Apply Filters
                            </button>
                            <a href="manage.php" class="btn-filter btn-reset">
                                <i class="fas fa-undo"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Bulk Actions -->
            <form method="POST" action="" id="bulkForm">
                <div class="bulk-actions">
                    <div class="bulk-select">
                        <input type="checkbox" id="selectAll" onclick="toggleAll()">
                        <label for="selectAll">Select All</label>
                    </div>
                    
                    <select name="bulk_action" id="bulkAction" required>
                        <option value="">Bulk Actions</option>
                        <option value="delete">Delete Selected</option>
                        <option value="status_pending">Mark as Pending</option>
                        <option value="status_progress">Mark as In Progress</option>
                        <option value="status_resolved">Mark as Resolved</option>
                    </select>
                    
                    <button type="submit" class="btn-bulk" onclick="return confirmBulk()">
                        <i class="fas fa-check"></i> Apply
                    </button>
                </div>
                
                <!-- Complaints Table -->
                <div class="complaints-table">
                    <table>
                        <thead>
                            <tr>
                                <th class="row-select"></th>
                                <th>Reference #</th>
                                <th>Complainant</th>
                                <th>Contact</th>
                                <th>Type</th>
                                <th>Date Filed</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($complaints as $complaint): ?>
                            <tr>
                                <td class="row-select">
                                    <input type="checkbox" name="selected[]" value="<?php echo $complaint['id']; ?>" class="row-checkbox">
                                </td>
                                <td><strong><?php echo $complaint['reference_number']; ?></strong></td>
                                <td><?php echo htmlspecialchars($complaint['complainant_name']); ?></td>
                                <td><?php echo htmlspecialchars($complaint['complainant_contact']); ?></td>
                                <td><?php echo $complaint['complaint_type']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($complaint['created_at'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $complaint['status'])); ?>">
                                        <?php echo $complaint['status']; ?>
                                    </span>
                                </td>
                                <td class="action-buttons">
                                    <a href="view-complaint.php?id=<?php echo $complaint['id']; ?>" class="btn-icon btn-view" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="#" onclick="openEditModal(<?php echo $complaint['id']; ?>, '<?php echo $complaint['reference_number']; ?>', '<?php echo $complaint['status']; ?>', '<?php echo addslashes($complaint['admin_remarks']); ?>')" class="btn-icon btn-edit" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="#" onclick="confirmDelete(<?php echo $complaint['id']; ?>)" class="btn-icon btn-delete" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <?php if(empty($complaints)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 3rem;">
                                    <i class="fas fa-inbox" style="font-size: 3rem; color: #7f8c8d; margin-bottom: 1rem; display: block;"></i>
                                    <p style="color: #7f8c8d;">No complaints found</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>
            
            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <div class="pagination">
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                       class="page-link <?php echo $page == $i ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Update Complaint</h2>
                <span class="close" onclick="closeEditModal()">&times;</span>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="complaint_id" id="edit_id">
                <input type="hidden" name="reference" id="edit_ref">
                
                <div class="form-group">
                    <label>Reference Number</label>
                    <input type="text" id="edit_ref_display" readonly style="background: #f8f9fa;">
                </div>
                
                <div class="form-group">
                    <label for="edit_status">Status</label>
                    <select name="status" id="edit_status" required>
                        <option value="Pending">Pending</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Resolved">Resolved</option>
                        <option value="Closed">Closed</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_remarks">Admin Remarks</label>
                    <textarea name="remarks" id="edit_remarks" rows="4" placeholder="Add your remarks here..."></textarea>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Form -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="bulk_action" value="delete">
        <input type="hidden" name="selected[]" id="delete_id">
    </form>
    
    <script>
        // Toggle filter section
        function toggleFilter() {
            const content = document.getElementById('filterContent');
            const toggle = document.getElementById('filterToggle');
            content.classList.toggle('hidden');
            toggle.classList.toggle('rotated');
        }
        
        // Select all checkboxes
        function toggleAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.getElementsByClassName('row-checkbox');
            
            for(let checkbox of checkboxes) {
                checkbox.checked = selectAll.checked;
            }
        }
        
        // Confirm bulk action
        function confirmBulk() {
            const action = document.getElementById('bulkAction').value;
            const checked = document.querySelectorAll('.row-checkbox:checked').length;
            
            if(checked === 0) {
                alert('Please select at least one complaint.');
                return false;
            }
            
            if(action === 'delete') {
                return confirm('Are you sure you want to delete the selected complaints? This action cannot be undone.');
            }
            
            return confirm('Apply ' + action.replace('_', ' ') + ' to ' + checked + ' selected complaints?');
        }
        
        // Edit modal functions
        function openEditModal(id, ref, status, remarks) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_ref').value = ref;
            document.getElementById('edit_ref_display').value = ref;
            document.getElementById('edit_status').value = status;
            document.getElementById('edit_remarks').value = remarks;
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Confirm delete single
        function confirmDelete(id) {
            if(confirm('Are you sure you want to delete this complaint?')) {
                document.getElementById('delete_id').value = id;
                document.getElementById('deleteForm').submit();
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if(event.target == modal) {
                modal.style.display = 'none';
            }
        }
        
        // Initialize filter state from URL
        window.onload = function() {
            <?php if(empty($_GET)): ?>
                document.getElementById('filterContent').classList.add('hidden');
                document.getElementById('filterToggle').classList.add('rotated');
            <?php endif; ?>
        }
    </script>
</body>
</html>