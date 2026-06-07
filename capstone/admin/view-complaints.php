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

// COMMENT: Kunin ang ID ng complaint mula sa URL.
$id = $_GET['id'] ?? 0;

// COMMENT: Hanapin sa database ang complaint gamit ang ID.
$stmt = $pdo->prepare("SELECT * FROM complaints WHERE id = ?");
$stmt->execute([$id]);
$complaint = $stmt->fetch();

// COMMENT: Kung walang nakitang complaint, bumalik sa manage page.
if (!$complaint) {
    header('Location: manage.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Complaint - BayanAid Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* COMMENT: Sidebar ng admin - nakafixed sa kaliwa. */
        .admin-sidebar {
            width: 250px;
            background: var(--primary-color);
            color: white;
            position: fixed;
            height: 100vh;
            padding: 2rem 0;
        }
        
        /* COMMENT: Main content area - may margin para hindi mag-overlap sa sidebar. */
        .admin-main {
            margin-left: 250px;
            padding: 2rem;
        }
        
        /* COMMENT: Menu sa sidebar. */
        .admin-menu {
            list-style: none;
            padding: 0;
        }
        
        .admin-menu a {
            color: white;
            text-decoration: none;
            padding: 0.8rem 1.5rem;
            display: block;
        }
        
        .admin-menu a:hover,
        .admin-menu a.active {
            background: var(--secondary-color);
        }
        
        /* COMMENT: Card para sa details ng complaint. */
        .detail-card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: var(--shadow);
        }
        
        /* COMMENT: Row para sa bawat detail - may border sa ilalim. */
        .detail-row {
            display: flex;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }
        
        /* COMMENT: Label sa kaliwa - naka-bold at may fixed width. */
        .detail-label {
            width: 200px;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        /* COMMENT: Value sa kanan - kumukuha ng natitirang space. */
        .detail-value {
            flex: 1;
        }
    </style>
</head>
<body>
    <!-- COMMENT: Admin Sidebar - laging visible sa kaliwa. -->
    <div class="admin-sidebar">
        <div style="text-align: center; margin-bottom: 2rem;">
            <i class="fas fa-hand-holding-heart" style="font-size: 3rem;"></i>
            <h3>BayanAid Admin</h3>
        </div>
        
        <!-- COMMENT: Mga menu items sa sidebar. -->
        <ul class="admin-menu">
            <li><a href="dashboard.php"><i class="fas fa-dashboard"></i> Dashboard</a></li>
            <li><a href="manage.php" class="active"><i class="fas fa-list"></i> Manage Complaints</a></li>
            <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
            <li><a href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </div>
    
    <!-- COMMENT: Main content area - dito makikita ang details ng complaint. -->
    <div class="admin-main">
        <!-- COMMENT: Back button para bumalik sa manage page. -->
        <div style="margin-bottom: 2rem;">
            <a href="manage.php" class="btn btn-secondary">← Back to Complaints</a>
        </div>
        
        <!-- COMMENT: Card na naglalaman ng lahat ng detalye ng complaint. -->
        <div class="detail-card">
            <h1 style="color: var(--primary-color); margin-bottom: 2rem;">Complaint Details</h1>
            
            <!-- COMMENT: Ipinapakita ang bawat field ng complaint. -->
            <div class="detail-row">
                <div class="detail-label">Reference Number:</div>
                <div class="detail-value"><strong><?php echo $complaint['reference_number']; ?></strong></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Complainant Name:</div>
                <div class="detail-value"><?php echo htmlspecialchars($complaint['complainant_name']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Address:</div>
                <div class="detail-value"><?php echo htmlspecialchars($complaint['complainant_address']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Contact Number:</div>
                <div class="detail-value"><?php echo htmlspecialchars($complaint['complainant_contact']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Email:</div>
                <div class="detail-value"><?php echo htmlspecialchars($complaint['complainant_email']) ?: 'N/A'; ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Complaint Type:</div>
                <div class="detail-value"><?php echo $complaint['complaint_type']; ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Location:</div>
                <div class="detail-value"><?php echo htmlspecialchars($complaint['complaint_location']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Date of Incident:</div>
                <div class="detail-value"><?php echo date('F d, Y', strtotime($complaint['complaint_date'])); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Date Filed:</div>
                <div class="detail-value"><?php echo date('F d, Y h:i A', strtotime($complaint['created_at'])); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Status:</div>
                <div class="detail-value">
                    <!-- COMMENT: Status badge na may kulay depende sa status. -->
                    <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $complaint['status'])); ?>">
                        <?php echo $complaint['status']; ?>
                    </span>
                </div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Description:</div>
                <div class="detail-value">
                    <p style="background: var(--light-bg); padding: 1rem; border-radius: 5px;">
                        <?php echo nl2br(htmlspecialchars($complaint['complaint_description'])); ?>
                    </p>
                </div>
            </div>
            
            <!-- COMMENT: Kung may remarks ang admin, ipapakita rin dito. -->
            <?php if($complaint['admin_remarks']): ?>
            <div class="detail-row">
                <div class="detail-label">Admin Remarks:</div>
                <div class="detail-value">
                    <p style="background: #fff3cd; padding: 1rem; border-radius: 5px; border-left: 4px solid #ffc107;">
                        <?php echo nl2br(htmlspecialchars($complaint['admin_remarks'])); ?>
                    </p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>