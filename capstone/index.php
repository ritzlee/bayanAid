<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BayanAid - Barangay Manggahan Complaint System</title>
    
    <!-- ============================================
    SECTION 1: EXTERNAL DEPENDENCIES
    - style.css: Main website styles (navbar, hero, buttons, forms, footer)
    - Font Awesome: Icons library for all icons on the page
    TO FIX STYLING ISSUES: Edit css/style.css file
    ============================================ -->
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    
    <!-- ============================================
    SECTION 2: NAVIGATION BAR (MENU)
    PURPOSE: Main navigation menu at the top of every page
    TO EDIT MENU ITEMS: Add/remove <li> items below
    TO FIX NAVIGATION: Check href links point to correct files
    ============================================ -->
    <nav class="navbar">
        <div class="nav-container">
            <!-- Logo / Brand Name -->
            <!-- Logo / Pangalan ng Brand -->
            <div class="logo">
                <i class="fas fa-hand-holding-heart"></i>
                <span>BayanAid</span>
            </div>
            
            <!-- Navigation Menu Links -->
            <!-- Mga link ng menu sa nabigasyon -->
            <ul class="nav-menu">
                <li><a href="index.php" class="active">Home</a></li>
                <li><a href="complaints.php">View Complaints</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
            
            <!-- Hamburger Menu Icon (shows on mobile phones) -->
            <!-- Icon ng hamburger menu (lumalabas sa mga cellphone) -->
            <div class="hamburger">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </nav>

    <!-- ============================================
    SECTION 3: HERO SECTION (BANNER)
    PURPOSE: First thing visitors see when entering the website
    Contains: Welcome message and two main action buttons
    TO EDIT HERO TEXT: Change h1 and p text below
    ============================================ -->
    <section class="hero">
        <div class="hero-content">
            <h1>Welcome to BayanAid</h1>
            <p>Your Online Community Complaint and Reporting System for Barangay Manggahan</p>
            <div class="hero-buttons">
                <!-- Two main call-to-action buttons -->
                <!-- Dalawang pangunahing button na nag-uudyok ng aksyon -->
                <a href="submit.php" class="btn btn-primary">File a Complaint</a>
                <a href="track.php" class="btn btn-secondary">Track Complaint</a>
            </div>
        </div>
    </section>

    <!-- ============================================
    SECTION 4: FEATURES SECTION
    PURPOSE: Shows the benefits of using BayanAid
    - Easy complaint filing
    - Real-time tracking
    - Faster resolution
    - Transparent process
    TO EDIT FEATURES: Change the card content below
    ============================================ -->
    <section class="features">
        <h2 class="section-title">How BayanAid Helps You</h2>
        <div class="features-grid">
            
            <!-- Card ng Feature 1: Madaling Magreklamo -->
            <div class="feature-card">
                <i class="fas fa-file-alt feature-icon"></i>
                <h3>Easy Complaint Filing</h3>
                <p>Submit your complaints online without visiting the barangay hall. Simple and fast process.</p>
            </div>
            
            <!-- Card ng Feature 2: Real-Time na Pagsubaybay -->
            <div class="feature-card">
                <i class="fas fa-search feature-icon"></i>
                <h3>Real-Time Tracking</h3>
                <p>Track your complaint status anytime using your unique reference number.</p>
            </div>
            
            <!-- Feature Card 3: Faster Resolution -->
            <!-- Card ng Feature 3: Mas Mabilis na Aksyon -->
            <div class="feature-card">
                <i class="fas fa-clock feature-icon"></i>
                <h3>Faster Resolution</h3>
                <p>Digital system ensures quicker response and resolution of community concerns.</p>
            </div>
            
            <!-- Feature Card 4: Transparent Process -->
            <!-- Card ng Feature 4: Transparent na Proseso -->
            <div class="feature-card">
                <i class="fas fa-shield-alt feature-icon"></i>
                <h3>Transparent Process</h3>
                <p>View all complaints and their status in our public dashboard.</p>
            </div>
        </div>
    </section>

    <!-- ============================================
    SECTION 5: STATISTICS SECTION
    PURPOSE: Shows real-time numbers from the database
    - Total Complaints
    - Pending Complaints
    - Resolved Complaints
    - Total Complainants
    NOTE: Numbers are loaded dynamically via JavaScript from get_stats.php
    TO FIX STATISTICS: Check get_stats.php file and database connection
    ============================================ -->
    <section class="stats">
        <div class="stats-container">
            
            <!-- Stat 1: Total Complaints -->
            <div class="stat-item">
                <i class="fas fa-file-signature stat-icon"></i>
                <span class="stat-number" id="totalComplaints">0</span>
                <span class="stat-label">Total Complaints</span>
            </div>
            
            <!-- Stat 2: Pending Complaints -->
            <!-- Estadistika 2: Mga Nakabinbing Reklamo -->
            <div class="stat-item">
                <i class="fas fa-spinner stat-icon"></i>
                <span class="stat-number" id="pendingComplaints">0</span>
                <span class="stat-label">Pending</span>
            </div>
            
            <!-- Stat 3: Resolved Complaints -->
            <!-- Estadistika 3: Mga Naresolbang Reklamo -->
            <div class="stat-item">
                <i class="fas fa-check-circle stat-icon"></i>
                <span class="stat-number" id="resolvedComplaints">0</span>
                <span class="stat-label">Resolved</span>
            </div>
            
            <!-- Stat 4: Total Complainants -->
            <!-- Estadistika 4: Kabuuang Nagreklamo -->
            <div class="stat-item">
                <i class="fas fa-users stat-icon"></i>
                <span class="stat-number" id="complainants">0</span>
                <span class="stat-label">Complainants</span>
            </div>
        </div>
    </section>

    <!-- ============================================
    SECTION 6: HOW IT WORKS SECTION
    PURPOSE: Step-by-step guide on how to use the system
    Step 1: Submit Complaint
    Step 2: Get Reference Number
    Step 3: Track Progress
    Step 4: Get Resolution
    TO EDIT STEPS: Change the text in each step below
    ============================================ -->
    <section class="how-it-works">
        <h2 class="section-title">How It Works</h2>
        <div class="steps">
            
            <!-- Step 1 -->
            <!-- Hakbang 1 -->
            <div class="step">
                <div class="step-number">1</div>
                <h3>Submit Complaint</h3>
                <p>Fill out the online form with your complaint details</p>
            </div>
            
            <!-- Step 2 -->
            <!-- Hakbang 2 -->
            <div class="step">
                <div class="step-number">2</div>
                <h3>Get Reference Number</h3>
                <p>Receive a unique reference number for tracking</p>
            </div>
            
            <!-- Step 3 -->
            <!-- Hakbang 3 -->
            <div class="step">
                <div class="step-number">3</div>
                <h3>Track Progress</h3>
                <p>Monitor your complaint status in real-time</p>
            </div>
            
            <!-- Step 4 -->
            <!-- Hakbang 4 -->
            <div class="step">
                <div class="step-number">4</div>
                <h3>Get Resolution</h3>
                <p>Receive updates when your complaint is addressed</p>
            </div>
        </div>
    </section>

    <!-- ============================================
    SECTION 7: FOOTER SECTION
    PURPOSE: Information at the bottom of every page
    Contains: Barangay info, quick links, complaint types, social media
    TO EDIT FOOTER: Change address, phone, email, or links below
    ============================================ -->
    <footer class="footer">
        <div class="footer-content">
            
            <!-- Footer Column 1: Barangay Information -->
            <!-- Kolum ng Footer 1: Impormasyon ng Barangay -->
            <div class="footer-section">
                <h3>BayanAid</h3>
                <p>Barangay Manggahan Community Complaint and Reporting System</p>
                <p><i class="fas fa-map-marker-alt"></i> Barangay Manggahan, Pasig City</p>
                <p><i class="fas fa-phone"></i> (02) 1234-5678</p>
                <p><i class="fas fa-envelope"></i> bayanaid@manggahan.gov.ph</p>
            </div>
            
            <!-- Footer Column 2: Quick Links -->
            <!-- Kolum ng Footer 2: Mabilis na Link -->
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="submit.php">File Complaint</a></li>
                    <li><a href="track.php">Track Complaint</a></li>
                    <li><a href="complaints.php">View Complaints</a></li>
                </ul>
            </div>
            
            <!-- Footer Column 3: Complaint Types List -->
            <div class="footer-section">
                <h3>Complaint Types</h3>
                <ul>
                    <li>Public Facilities</li>
                    <li>Sanitation</li>
                    <li>Safety</li>
                    <li>Peace and Order</li>
                    <li>Environmental</li>
                </ul>
            </div>
            
            <!-- Footer Column 4: Social Media Links -->
            <div class="footer-section">
                <h3>Follow Us</h3>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
        </div>
        
        <!-- Copyright Footer Bottom -->
        <div class="footer-bottom">
            <p>&copy; 2025 BayanAid - Barangay Manggahan. All rights reserved.</p>
        </div>
    </footer>

    <!-- ============================================
    SECTION 8: JAVASCRIPT
    PURPOSE: 
    1. Mobile menu toggle (hamburger)
    2. Fetch and display live statistics from database
    DEPENDENCIES: js/main.js (external JS file)
    TO FIX STATISTICS: Check that get_stats.php exists and returns proper JSON
    ============================================ -->
    <script src="js/main.js"></script>
    <script>
        // ===== FETCH AND DISPLAY LIVE STATISTICS =====
        // This gets data from the server and updates the numbers on the page
        // TO FIX: Make sure get_stats.php is working and returning JSON data
        
        fetch('get_stats.php')
            .then(response => response.json())
            .then(data => {
                // Ina-update ang bawat numero ng estadistika gamit ang data mula sa database
                document.getElementById('totalComplaints').textContent = data.total;
                document.getElementById('pendingComplaints').textContent = data.pending;
                document.getElementById('resolvedComplaints').textContent = data.resolved;
                document.getElementById('complainants').textContent = data.complainants;
            })
            .catch(error => {
                // Kung nabigo ang fetch, ipakita ang error sa console (para sa debugging)
                console.error('Error loading statistics:', error);
            });
    </script>
</body>
</html>