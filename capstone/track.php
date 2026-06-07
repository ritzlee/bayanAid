<?php
// KOMENTO: Kunin ang koneksyon sa database
require_once 'config/database.php';

$complaint = null;  // variable para i-store ang detalye ng complaint
$error = '';        // variable para sa error message

// KOMENTO: Check kung may na-submit na reference number
if (isset($_GET['reference'])) {
    $reference = $_GET['reference'];
    
    // KOMENTO: Hanapin ang complaint gamit ang reference number (safe sa SQL injection)
    $stmt = $pdo->prepare("SELECT * FROM complaints WHERE reference_number = ?");
    $stmt->execute([$reference]);
    $complaint = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // KOMENTO: Magpakita ng error kung walang nahanap
    if (!$complaint) {
        $error = "No complaint found with reference number: " . htmlspecialchars($reference);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Complaint - BayanAid</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- KOMENTO: Navigation bar - pareho lang sa ibang pages -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <i class="fas fa-hand-holding-heart"></i>
                <span>BayanAid</span>
            </div>
            <ul class="nav-menu">
                <li><a href="index.php">Home</a></li>
                <li><a href="complaints.php">View Complaints</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
            <div class="hamburger">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-search"></i> Track Your Complaint</h1>
            <p>Ilagay ang reference number para makita ang status ng complaint</p>
        </div>

        <div class="track-container">
            <div class="track-search" style="background: white; padding: 30px; border-radius: 15px; box-shadow: var(--shadow-sm); margin-bottom: 30px;">
                <!-- KOMENTO: Form para mag-search gamit ang reference number -->
                <form method="GET" action="">
                    <div class="search-box" style="display: flex; gap: 15px; max-width: 600px; margin: 0 auto;">
                        <input type="text" name="reference" placeholder="Example: BRGY-2025-001" 
                               value="<?php echo htmlspecialchars($_GET['reference'] ?? ''); ?>" 
                               required
                               style="flex: 1; padding: 12px 20px; border: 2px solid #ddd; border-radius: 8px; font-size: 16px;">
                        <button type="submit" class="btn btn-primary" style="padding: 12px 30px;">
                            <i class="fas fa-search"></i> Track
                        </button>
                    </div>
                </form>
            </div>

            <!-- KOMENTO: Ipakita ang error kung walang nahanap na complaint -->
            <?php if($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- KOMENTO: Ipakita ang detalye kung may nahanap na complaint -->
            <?php if($complaint): ?>
                <div class="complaint-details-card">
                    <div class="complaint-header">
                        <h2><i class="fas fa-file-alt"></i> Complaint Details</h2>
                        <div class="reference-badge">
                            Reference: <strong><?php echo htmlspecialchars($complaint['reference_number']); ?></strong>
                        </div>
                    </div>

                    <!-- KOMENTO: Timeline ng status ng complaint -->
                    <div class="status-timeline">
                        <!-- Pending -->
                        <div class="status-item <?php echo $complaint['status'] == 'Pending' ? 'active' : ($complaint['status'] != 'Pending' ? 'completed' : ''); ?>">
                            <div class="status-icon"><i class="fas fa-clock"></i></div>
                            <div class="status-content">
                                <h4>Pending</h4>
                                <p>Naghihintay pa ma-review</p>
                            </div>
                        </div>
                        
                        <!-- In Progress -->
                        <div class="status-item <?php echo $complaint['status'] == 'In Progress' ? 'active' : ($complaint['status'] == 'Resolved' || $complaint['status'] == 'Closed' ? 'completed' : ''); ?>">
                            <div class="status-icon"><i class="fas fa-spinner"></i></div>
                            <div class="status-content">
                                <h4>In Progress</h4>
                                <p>Inaayos na</p>
                            </div>
                        </div>
                        
                        <!-- Resolved -->
                        <div class="status-item <?php echo $complaint['status'] == 'Resolved' ? 'active' : ($complaint['status'] == 'Closed' ? 'completed' : ''); ?>">
                            <div class="status-icon"><i class="fas fa-check-circle"></i></div>
                            <div class="status-content">
                                <h4>Resolved</h4>
                                <p>Naayos na ang problema</p>
                            </div>
                        </div>
                        
                        <!-- Closed -->
                        <div class="status-item <?php echo $complaint['status'] == 'Closed' ? 'active' : ''; ?>">
                            <div class="status-icon"><i class="fas fa-archive"></i></div>
                            <div class="status-content">
                                <h4>Closed</h4>
                                <p>Sarado na ang kaso</p>
                            </div>
                        </div>
                    </div>

                    <!-- KOMENTO: Mga detalye ng complaint -->
                    <div class="complaint-info">
                        <div class="info-grid">
                            <div class="info-item">
                                <label><i class="fas fa-user"></i> Name:</label>
                                <p><?php echo htmlspecialchars($complaint['complainant_name']); ?></p>
                            </div>
                            <div class="info-item">
                                <label><i class="fas fa-tag"></i> Type of Complaint:</label>
                                <p><?php echo htmlspecialchars($complaint['complaint_type']); ?></p>
                            </div>
                            <div class="info-item">
                                <label><i class="fas fa-calendar"></i> Date:</label>
                                <p><?php echo date('F d, Y', strtotime($complaint['created_at'])); ?></p>
                            </div>
                            <div class="info-item">
                                <label><i class="fas fa-flag"></i> Status:</label>
                                <p><span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $complaint['status'])); ?>">
                                    <?php echo $complaint['status']; ?>
                                </span></p>
                            </div>
                            <div class="info-item full-width">
                                <label><i class="fas fa-map-marker-alt"></i> Location:</label>
                                <p><?php echo htmlspecialchars($complaint['complaint_location']); ?></p>
                            </div>
                            <div class="info-item full-width">
                                <label><i class="fas fa-align-left"></i> Details:</label>
                                <p><?php echo nl2br(htmlspecialchars($complaint['complaint_description'])); ?></p>
                            </div>
                            
                            <!-- KOMENTO: Ipakita ang remarks ng admin kung meron -->
                            <?php if($complaint['admin_remarks']): ?>
                            <div class="info-item full-width">
                                <label><i class="fas fa-comment"></i> Remarks ng Admin:</label>
                                <p style="background: #e8f0fe;"><?php echo nl2br(htmlspecialchars($complaint['admin_remarks'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="complaint-footer" style="padding: 1.5rem; background: var(--light-bg); text-align: center;">
                        <p><i class="fas fa-info-circle"></i> Para sa tanong, tawagan ang Barangay Manggahan sa (02) 1234-5678</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>BayanAid</h3>
                <p>System para sa complaint ng Barangay Manggahan</p>
                <p><i class="fas fa-map-marker-alt"></i> Barangay Manggahan, Pasig City</p>
                <p><i class="fas fa-phone"></i> (02) 1234-5678</p>
                <p><i class="fas fa-envelope"></i> bayanaid@manggahan.gov.ph</p>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="submit.php">File Complaint</a></li>
                    <li><a href="track.php">Track Complaint</a></li>
                    <li><a href="complaints.php">View Complaints</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Types of Complaint</h3>
                <ul>
                    <li>Public Facilities</li>
                    <li>Sanitation</li>
                    <li>Safety</li>
                    <li>Peace and Order</li>
                    <li>Environmental</li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Follow Us</h3>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 BayanAid - Barangay Manggahan. All rights reserved.</p>
        </div>
    </footer>

    <script src="js/main.js"></script>
    
    <!-- KOMENTO: JavaScript para sa hamburger menu sa mobile -->
    <script>
        const hamburger = document.querySelector('.hamburger');
        const navMenu = document.querySelector('.nav-menu');
        
        if (hamburger) {
            hamburger.addEventListener('click', function() {
                navMenu.classList.toggle('active');
            });
        }
    </script>
</body>
</html>