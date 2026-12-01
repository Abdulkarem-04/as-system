    </main>

    <!-- Footer -->
    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <!-- About Section -->
                <div class="footer-section">
                    <div class="footer-brand">
                        <?php echo render_icon('activity'); ?>
                        <h3>AIU Healthcare</h3>
                    </div>
                    <p class="footer-description">
                        Albukhary International University Clinic Appointment System. 
                        Providing accessible healthcare services to students and staff.
                    </p>
                </div>

                <!-- Quick Links -->
                <div class="footer-section">
                    <h4 class="footer-title">Quick Links</h4>
                    <ul class="footer-links">
                        <li>
                            <a href="<?php echo BASE_URL; ?>/index.php">
                                <?php echo render_icon('home'); ?>
                                Home
                            </a>
                        </li>
                        <?php if (!isset($_SESSION['user_id'])): ?>
                            <li>
                                <a href="<?php echo BASE_URL; ?>/auth/login.php">
                                    <?php echo render_icon('log-in'); ?>
                                    Login
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo BASE_URL; ?>/auth/register.php">
                                    <?php echo render_icon('user-plus'); ?>
                                    Register
                                </a>
                            </li>
                        <?php endif; ?>
                        <li>
                            <a href="#">
                                <?php echo render_icon('file-text'); ?>
                                Privacy Policy
                            </a>
                        </li>
                        <li>
                            <a href="#">
                                <?php echo render_icon('shield'); ?>
                                Terms of Service
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Contact Info -->
                <div class="footer-section">
                    <h4 class="footer-title">Contact Us</h4>
                    <ul class="footer-contact">
                        <li>
                            <?php echo render_icon('map-pin'); ?>
                            <span>
                                Albukhary International University<br>
                                Alor Setar, Kedah, Malaysia
                            </span>
                        </li>
                        <li>
                            <?php echo render_icon('phone'); ?>
                            <span>+60 4-730 5000</span>
                        </li>
                        <li>
                            <?php echo render_icon('mail'); ?>
                            <span>clinic@aiu.edu.my</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Copyright -->
            <div class="footer-bottom">
                <p class="footer-copyright">
                    &copy; <?php echo date('Y'); ?> Albukhary International University. All rights reserved.
                </p>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <p class="footer-session">
                        Session expires in: <strong id="session-timer"><?php echo format_session_time_remaining(); ?></strong>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </footer>

    <?php if (isset($_SESSION['user_id'])): ?>
    <!-- Session Timer Script -->
    <script>
        // Update session timer every minute
        setInterval(function() {
            fetch('<?php echo BASE_URL; ?>/includes/get_session_time.php')
                .then(response => response.json())
                .then(data => {
                    const timerElement = document.getElementById('session-timer');
                    if (timerElement) {
                        timerElement.textContent = data.time_remaining;
                        
                        // Warn if less than 15 minutes remaining
                        if (data.seconds < 900) {
                            timerElement.classList.add('text-warning');
                            timerElement.style.fontWeight = 'bold';
                        }
                        
                        // Redirect to login if expired
                        if (data.seconds <= 0) {
                            window.location.href = '<?php echo BASE_URL; ?>/auth/login.php';
                        }
                    }
                })
                .catch(error => console.error('Session timer error:', error));
        }, 60000); // Update every 60 seconds
    </script>
    <?php endif; ?>

    <!-- Core JavaScript -->
    <script src="<?php echo BASE_URL; ?>/assets/js/app.js"></script>
</body>
</html>
