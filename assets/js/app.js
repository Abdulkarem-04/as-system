/**
 * AS System v2.0 - Core JavaScript
 * Handles dropdown, mobile menu, and interactions
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ===== USER DROPDOWN =====
    const userDropdown = document.getElementById('userDropdown');
    
    if (userDropdown) {
        const dropdownToggle = userDropdown.querySelector('.dropdown-toggle');
        const dropdownMenu = userDropdown.querySelector('.dropdown-menu');
        
        // Toggle dropdown on click
        dropdownToggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            userDropdown.classList.toggle('active');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!userDropdown.contains(e.target)) {
                userDropdown.classList.remove('active');
            }
        });
        
        // Prevent dropdown from closing when clicking inside menu
        dropdownMenu.addEventListener('click', function(e) {
            e.stopPropagation();
        });
        
        // Keyboard accessibility
        dropdownToggle.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                userDropdown.classList.toggle('active');
            }
            if (e.key === 'Escape') {
                userDropdown.classList.remove('active');
            }
        });
    }
    
    // ===== MOBILE MENU =====
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const mobileSidebar = document.getElementById('mobileSidebar');
    const mobileOverlay = document.getElementById('mobileOverlay');
    const closeMobileSidebar = document.getElementById('closeMobileSidebar');
    
    if (mobileMenuToggle && mobileSidebar && mobileOverlay) {
        // Open mobile menu
        mobileMenuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            mobileSidebar.classList.add('active');
            mobileOverlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        });
        
        // Close mobile menu
        function closeMobileMenu() {
            mobileSidebar.classList.remove('active');
            mobileOverlay.classList.remove('active');
            document.body.style.overflow = '';
        }
        
        // Close button
        if (closeMobileSidebar) {
            closeMobileSidebar.addEventListener('click', closeMobileMenu);
        }
        
        // Close on overlay click
        mobileOverlay.addEventListener('click', closeMobileMenu);
        
        // Close on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeMobileMenu();
            }
        });
        
        // Close when clicking a link
        const mobileNavLinks = mobileSidebar.querySelectorAll('.mobile-nav-link');
        mobileNavLinks.forEach(link => {
            link.addEventListener('click', closeMobileMenu);
        });
    }
    
    // ===== ALERT CLOSE BUTTONS =====
    const alertCloseButtons = document.querySelectorAll('.alert-close');
    alertCloseButtons.forEach(button => {
        button.addEventListener('click', function() {
            const alert = this.closest('.alert');
            if (alert) {
                alert.style.display = 'none';
            }
        });
    });
});
