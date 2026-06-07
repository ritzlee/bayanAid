<?php
// Kunin ang connection sa database
require_once 'config/database.php';

$success_message = '';  // lalagyan ng success message
$error_message = '';    // lalagyan ng error message
$reference_number = ''; // lalagyan ng reference number

// Tingnan kung ang form ay na-submit gamit ang POST method
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Gumawa ng bagong reference number
        $reference_number = generateReferenceNumber();
        
        // SQL query para mag-insert ng bagong reklamo
        $sql = "INSERT INTO complaints (reference_number, complainant_name, complainant_address, 
                complainant_contact, complainant_email, complaint_type, complaint_description, 
                complaint_location, complaint_date, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')";
        
        // Ihanda ang SQL statement (safe laban sa SQL injection)
        $stmt = $pdo->prepare($sql);
        
        // Isagawa ang query kasama ang mga values mula sa form
        $stmt->execute([
            $reference_number,
            $_POST['name'],
            $_POST['address'],
            $_POST['contact'],
            $_POST['email'],
            $_POST['complaint_type'],
            $_POST['description'],
            $_POST['location'],
            $_POST['complaint_date']
        ]);
        
        // Magpakita ng success message kasama ang reference number
        $success_message = "Complaint submitted successfully! Your reference number is: " . $reference_number;
    } catch(Exception $e) {
        // Magpakita ng error message kung may problema
        $error_message = "Error submitting complaint. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Complaint - BayanAid</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Navigation bar - nasa itaas ng page -->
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
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-file-alt"></i> File a Complaint</h1>
            <p>Please fill out the form below to submit your complaint to Barangay Manggahan</p>
        </div>

        <!-- Ipakita ang success message kung mayroon -->
        <?php if($success_message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <!-- Ipakita ang error message kung mayroon -->
        <?php if($error_message): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <!-- Form para sa pag-file ng reklamo -->
        <div class="form-container">
            <form method="POST" action="" id="complaintForm">
                <!-- Section 1: Impormasyon ng Nagreklamo -->
                <div class="form-section">
                    <h3><i class="fas fa-user"></i> Complainant Information</h3>
                    
                    <div class="form-group">
                        <label for="name">Full Name *</label>
                        <input type="text" id="name" name="name" required>
                    </div>

                    <div class="form-group">
                        <label for="address">Complete Address *</label>
                        <input type="text" id="address" name="address" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="contact">Contact Number *</label>
                            <input type="tel" id="contact" name="contact" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email">
                        </div>
                    </div>
                </div>

                <!-- Section 2: Detalye ng Reklamo -->
                <div class="form-section">
                    <h3><i class="fas fa-exclamation-triangle"></i> Complaint Details</h3>

                    <div class="form-group">
                        <label for="complaint_type">Complaint Type *</label>
                        <select id="complaint_type" name="complaint_type" required>
                            <option value="">Select Complaint Type</option>
                            <option value="Public Facilities">Public Facilities</option>
                            <option value="Sanitation">Sanitation</option>
                            <option value="Safety">Safety</option>
                            <option value="Noise Complaint">Noise Complaint</option>
                            <option value="Peace and Order">Peace and Order</option>
                            <option value="Environmental">Environmental</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="location">Location of Complaint *</label>
                        <input type="text" id="location" name="location" placeholder="Specific location/address" required>
                    </div>

                    <div class="form-group">
                        <label for="complaint_date">Date of Incident *</label>
                        <input type="date" id="complaint_date" name="complaint_date" max="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="description">Description of Complaint *</label>
                        <textarea id="description" name="description" rows="5" placeholder="Please provide detailed information about your complaint" required></textarea>
                    </div>
                </div>

                <!-- Mga button para sa form -->
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Submit Complaint
                    </button>
                    <button type="reset" class="btn btn-secondary">
                        <i class="fas fa-undo"></i> Reset Form
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer - nasa baba ng page -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3>BayanAid</h3>
                <p>Barangay Manggahan Community Complaint and Reporting System</p>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="submit.php">File Complaint</a></li>
                    <li><a href="track.php">Track Complaint</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 BayanAid - Barangay Manggahan</p>
        </div>
    </footer>

    <script src="js/main.js"></script>
</body>
</html>