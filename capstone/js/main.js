// Mobile menu toggle
// COMMENT: Ito ang nagpapagana ng hamburger menu sa mobile. Kapag cinlick ang hamburger icon, lalabas o mawawala ang menu.
document.addEventListener('DOMContentLoaded', function() {
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
    
    if (hamburger) {
        hamburger.addEventListener('click', function() {
            navMenu.classList.toggle('active');
        });
    }
    
    // Form validation for complaint submission
    // COMMENT: Tinitiyak na tama ang contact number na inilagay sa complaint form. Dapat 11 digits ang haba.
    const complaintForm = document.getElementById('complaintForm');
    if (complaintForm) {
        complaintForm.addEventListener('submit', function(e) {
            const contact = document.getElementById('contact').value;
            const phoneRegex = /^[0-9]{11}$/;
            
            if (!phoneRegex.test(contact)) {
                e.preventDefault(); // COMMENT: Pipigilan ang pag-submit ng form kung mali ang number.
                alert('Please enter a valid 11-digit contact number');
            }
        });
    }
    
    // Auto-hide alerts after 5 seconds
    // COMMENT: Kusang nawawala ang mga alert messages (error o success) pagkatapos ng 5 segundo.
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => {
                alert.style.display = 'none';
            }, 500);
        }, 5000);
    });
});
