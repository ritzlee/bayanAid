<?php
require_once 'config/database.php';

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $message = $_POST['message'];
    
    // Here you would typically send an email or save to database
    // For now, we'll just show a success message
    $success_message = "Thank you for contacting us! We'll respond within 24 hours.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - BayanAid</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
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
                <li><a href="contact.php" class="active">Contact</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-envelope"></i> Contact Us</h1>
            <p>Get in touch with Barangay Manggahan</p>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
            <!-- Contact Information -->
            <div style="background: white; border-radius: 10px; padding: 2rem; box-shadow: var(--shadow);">
                <h2 style="color: var(--primary-color); margin-bottom: 1.5rem;">Contact Information</h2>
                
                <div style="margin-bottom: 2rem;">
                    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem;">
                        <i class="fas fa-map-marker-alt" style="font-size: 1.5rem; color: var(--secondary-color); width: 30px;"></i>
                        <div>
                            <h3>Address</h3>
                            <p>Barangay Manggahan Hall<br>M.L. Quezon Street<br>Barangay Manggahan, Pasig City<br>Metro Manila, Philippines 1611</p>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem;">
                        <i class="fas fa-phone" style="font-size: 1.5rem; color: var(--secondary-color); width: 30px;"></i>
                        <div>
                            <h3>Phone</h3>
                            <p>Landline: (02) 1234-5678<br>Mobile: 0917-123-4567</p>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem;">
                        <i class="fas fa-envelope" style="font-size: 1.5rem; color: var(--secondary-color); width: 30px;"></i>
                        <div>
                            <h3>Email</h3>
                            <p>General Inquiries: info@manggahan.gov.ph<br>Complaints: complaints@manggahan.gov.ph<br>Support: support@bayanaid.ph</p>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <i class="fas fa-clock" style="font-size: 1.5rem; color: var(--secondary-color); width: 30px;"></i>
                        <div>
                            <h3>Office Hours</h3>
                            <p>Monday - Friday: 8:00 AM - 5:00 PM<br>Saturday: 8:00 AM - 12:00 PM<br>Sunday: Closed</p>
                        </div>
                    </div>
                </div>
                
                <div>
                    <h3 style="margin-bottom: 1rem;">Follow Us</h3>
                    <div style="display: flex; gap: 1rem;">
                        <a href="#" style="background: #3b5998; color: white; padding: 0.8rem 1.2rem; border-radius: 5px; text-decoration: none;">
                            <i class="fab fa-facebook"></i> Facebook
                        </a>
                        <a href="#" style="background: #00acee; color: white; padding: 0.8rem 1.2rem; border-radius: 5px; text-decoration: none;">
                            <i class="fab fa-twitter"></i> Twitter
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Contact Form -->
            <div style="background: white; border-radius: 10px; padding: 2rem; box-shadow: var(--shadow);">
                <h2 style="color: var(--primary-color); margin-bottom: 1.5rem;">Send us a Message</h2>
                
                <?php if($success_message): ?>
                    <div class="alert alert-success"><?php echo $success_message; ?></div>
                <?php endif; ?>
                
                <?php if($error_message): ?>
                    <div class="alert alert-danger"><?php echo $error_message; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="name">Your Name *</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="subject">Subject</label>
                        <input type="text" id="subject" name="subject">
                    </div>
                    
                    <div class="form-group">
                        <label for="message">Message *</label>
                        <textarea id="message" name="message" rows="5" required></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Send Message
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Map -->
        <div style="margin-top: 2rem; background: white; border-radius: 10px; padding: 1rem; box-shadow: var(--shadow);">
            <h2 style="color: var(--primary-color); margin-bottom: 1rem;">Our Location</h2>
            <div style="height: 400px; background: var(--light-bg); border-radius: 5px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-map" style="font-size: 3rem; color: #999; margin-right: 1rem;"></i>
                <span>Google Maps Integration - Barangay Manggahan, Pasig City</span>
            </div>
        </div>
    </div>

    <footer class="footer">
        <!-- Same footer as index.php -->
    </footer>

    <script src="js/main.js"></script>
</body>
</html>