<?php
// COMMENT: Isasama ang database connection para makuha ang listahan ng mga complaints.
require_once 'config/database.php';

// Pagination
// COMMENT: Ito ay para sa page navigation. Tinutukoy kung ilang complaints ang ipapakita sa bawat page.
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10; // COMMENT: 10 complaints ang ipapakita kada page.
$offset = ($page - 1) * $limit;

// Filter
// COMMENT: Kinukuha ang mga filter mula sa URL (kung may piniling status o type ang user).
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';

// COMMENT: Sinisimulan ang SQL query para kunin ang lahat ng complaints.
$sql = "SELECT * FROM complaints WHERE 1=1";
$count_sql = "SELECT COUNT(*) as total FROM complaints WHERE 1=1";

// COMMENT: Kung may piniling status, idadagdag sa query.
if ($status_filter) {
    $sql .= " AND status = '$status_filter'";
    $count_sql .= " AND status = '$status_filter'";
}

// COMMENT: Kung may piniling type, idadagdag sa query.
if ($type_filter) {
    $sql .= " AND complaint_type = '$type_filter'";
    $count_sql .= " AND complaint_type = '$type_filter'";
}

// COMMENT: Inaayos ang resulta - latest muna at nililimitahan kung ilan ang ipapakita.
$sql .= " ORDER BY created_at DESC LIMIT $limit OFFSET $offset";

// COMMENT: Ipinapatakbo ang queries sa database.
$complaints = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
$total = $pdo->query($count_sql)->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total / $limit); // COMMENT: Kinukuwenta kung ilang pages kailangan.
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Complaints - BayanAid</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- COMMENT: Navigation bar - naka-highlight ang View Complaints dahil dito naka-link ang active page. -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <i class="fas fa-hand-holding-heart"></i>
                <span>BayanAid</span>
            </div>
            <ul class="nav-menu">
                <li><a href="index.php">Home</a></li>
                <li><a href="complaints.php" class="active">View Complaints</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-list"></i> Public Complaints Dashboard</h1>
            <p>View all complaints filed in Barangay Manggahan</p>
        </div>

        <!-- Filters -->
        <!-- COMMENT: Dito makikita ang dalawang filter - status at complaint type. Pwede pumili para mas madaling maghanap ng specific na reklamo. -->
        <div class="filters" style="margin-bottom: 2rem;">
            <form method="GET" action="" style="display: flex; gap: 1rem; align-items: center;">
                <select name="status" class="form-control" style="padding: 0.5rem;">
                    <option value="">All Status</option>
                    <option value="Pending" <?php echo $status_filter == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="In Progress" <?php echo $status_filter == 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                    <option value="Resolved" <?php echo $status_filter == 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                    <option value="Closed" <?php echo $status_filter == 'Closed' ? 'selected' : ''; ?>>Closed</option>
                </select>
                
                <select name="type" class="form-control" style="padding: 0.5rem;">
                    <option value="">All Types</option>
                    <option value="Public Facilities" <?php echo $type_filter == 'Public Facilities' ? 'selected' : ''; ?>>Public Facilities</option>
                    <option value="Sanitation" <?php echo $type_filter == 'Sanitation' ? 'selected' : ''; ?>>Sanitation</option>
                    <option value="Safety" <?php echo $type_filter == 'Safety' ? 'selected' : ''; ?>>Safety</option>
                    <option value="Noise Complaint" <?php echo $type_filter == 'Noise Complaint' ? 'selected' : ''; ?>>Noise Complaint</option>
                    <option value="Peace and Order" <?php echo $type_filter == 'Peace and Order' ? 'selected' : ''; ?>>Peace and Order</option>
                    <option value="Environmental" <?php echo $type_filter == 'Environmental' ? 'selected' : ''; ?>>Environmental</option>
                </select>
                
                <button type="submit" class="btn btn-primary">Apply Filters</button>
                <a href="complaints.php" class="btn btn-secondary">Clear Filters</a>
            </form>
        </div>

        <!-- Complaints Table -->
        <!-- COMMENT: Table na nagpapakita ng listahan ng mga reklamo. Columns: Reference number, pangalan ng nagreklamo, uri ng reklamo, petsa, status, at action button para makita ang buong detalye. -->
        <div style="background: white; border-radius: 10px; overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead style="background-color: var(--primary-color); color: white;">
                    <tr>
                        <th style="padding: 1rem;">Reference #</th>
                        <th style="padding: 1rem;">Complainant</th>
                        <th style="padding: 1rem;">Type</th>
                        <th style="padding: 1rem;">Date Filed</th>
                        <th style="padding: 1rem;">Status</th>
                        <th style="padding: 1rem;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- COMMENT: Loop para ipakita ang bawat complaint na nakuha mula sa database. -->
                    <?php foreach($complaints as $complaint): ?>
                    <tr style="border-bottom: 1px solid #ddd;">
                        <td style="padding: 1rem;"><?php echo $complaint['reference_number']; ?></td>
                        <td style="padding: 1rem;"><?php echo htmlspecialchars($complaint['complainant_name']); ?></td>
                        <td style="padding: 1rem;"><?php echo $complaint['complaint_type']; ?></td>
                        <td style="padding: 1rem;"><?php echo date('M d, Y', strtotime($complaint['created_at'])); ?></td>
                        <td style="padding: 1rem;">
                            <!-- COMMENT: Iba't ibang kulay ng status badge depende sa status ng complaint. -->
                            <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $complaint['status'])); ?>">
                                <?php echo $complaint['status']; ?>
                            </span>
                        </td>
                        <td style="padding: 1rem;">
                            <!-- COMMENT: Button para makita ang buong detalye ng complaint. Dadalhin sa track.php kasama ang reference number. -->
                            <a href="track.php?reference=<?php echo $complaint['reference_number']; ?>" class="btn btn-primary" style="padding: 0.3rem 1rem; font-size: 0.9rem;">
                                View Details
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <!-- COMMENT: Navigation sa ibaba para makapagpalipat-lipat ng page kung maraming complaints. Naka-highlight ang kasalukuyang page. -->
        <?php if($total_pages > 1): ?>
        <div style="margin-top: 2rem; text-align: center;">
            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&type=<?php echo $type_filter; ?>" 
                   style="display: inline-block; padding: 0.5rem 1rem; margin: 0 0.25rem; background: <?php echo $page == $i ? 'var(--secondary-color)' : 'white'; ?>; color: <?php echo $page == $i ? 'white' : 'var(--dark-text)'; ?>; border-radius: 5px; text-decoration: none;">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>

    <footer class="footer">
        <!-- COMMENT: Footer - pareho lang sa ibang pages -->
    </footer>
</body>
</html>