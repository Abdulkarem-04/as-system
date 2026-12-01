<?php
/**
 * AIU Healthcare Appointment System - Landing Page
 * Design System: AS-UI-v2.md v2.0 COMPLIANT
 * Perplexity-inspired minimal elegance
 */

// Start session to check if user is logged in
session_start();

// If user is logged in, redirect to their dashboard
if (isset($_SESSION['user_id'])) {
    require_once 'includes/rbac.php';
    redirect_to_dashboard();
    exit();
}

$page_title = 'AIU Healthcare Appointment System';
require_once 'includes/header.php';
?>

<style>
/* Landing Page Specific Styles */
.landing-hero {
    min-height: 90vh;
    display: flex;
    align-items: center;
    background: linear-gradient(135deg, var(--surface-secondary) 0%, var(--surface) 50%, var(--surface-secondary) 100%);
    padding: var(--space-3xl) var(--space-lg);
    position: relative;
    overflow: hidden;
}

.landing-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -10%;
    width: 600px;
    height: 600px;
    background: radial-gradient(circle, var(--primary-light) 0%, transparent 70%);
    border-radius: 50%;
    opacity: 0.3;
}

.hero-content {
    max-width: 1200px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-3xl);
    align-items: center;
    position: relative;
    z-index: 1;
}

.hero-text h1 {
    font-size: 3.5rem;
    font-weight: var(--font-weight-bold);
    color: var(--text-primary);
    margin: 0 0 var(--space-lg) 0;
    line-height: 1.2;
}

.hero-text p {
    font-size: var(--font-size-xl);
    color: var(--text-secondary);
    margin: 0 0 var(--space-2xl) 0;
    line-height: var(--line-height-relaxed);
}

.hero-cta {
    display: flex;
    gap: var(--space-md);
    flex-wrap: wrap;
}

.hero-visual {
    background-color: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-xl);
    padding: var(--space-2xl);
    box-shadow: var(--shadow-xl);
}

.section {
    padding: var(--space-3xl) var(--space-lg);
}

.section-title {
    font-size: var(--font-size-3xl);
    font-weight: var(--font-weight-bold);
    color: var(--text-primary);
    text-align: center;
    margin: 0 0 var(--space-md) 0;
}

.section-subtitle {
    font-size: var(--font-size-lg);
    color: var(--text-secondary);
    text-align: center;
    max-width: 700px;
    margin: 0 auto var(--space-3xl);
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: var(--space-xl);
    max-width: 1200px;
    margin: 0 auto;
}

.feature-card {
    background-color: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: var(--space-xl);
    transition: all var(--transition-base);
}

.feature-card:hover {
    transform: translateY(-4px);
    box-shadow: var(--shadow-lg);
    border-color: var(--primary-light);
}

.feature-icon {
    width: 56px;
    height: 56px;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: var(--primary-light);
    border-radius: var(--radius-base);
    margin-bottom: var(--space-md);
    color: var(--primary);
}

.feature-title {
    font-size: var(--font-size-xl);
    font-weight: var(--font-weight-semibold);
    color: var(--text-primary);
    margin: 0 0 var(--space-sm) 0;
}

.feature-description {
    font-size: var(--font-size-base);
    color: var(--text-secondary);
    margin: 0;
    line-height: var(--line-height-relaxed);
}

.steps-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: var(--space-xl);
    max-width: 1200px;
    margin: 0 auto;
}

.step {
    text-align: center;
    position: relative;
}

.step-number {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-hover) 100%);
    color: white;
    border-radius: var(--radius-full);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: var(--font-size-3xl);
    font-weight: var(--font-weight-bold);
    margin: 0 auto var(--space-lg);
    box-shadow: var(--shadow-md);
}

.step-title {
    font-size: var(--font-size-xl);
    font-weight: var(--font-weight-semibold);
    color: var(--text-primary);
    margin: 0 0 var(--space-sm) 0;
}

.step-description {
    font-size: var(--font-size-base);
    color: var(--text-secondary);
    margin: 0;
}

.roles-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: var(--space-lg);
    max-width: 1200px;
    margin: 0 auto;
}

.role-card {
    background-color: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: var(--space-xl);
    transition: all var(--transition-base);
}

.role-card:hover {
    border-color: var(--primary);
    box-shadow: var(--shadow-md);
}

.role-badge {
    display: inline-flex;
    align-items: center;
    gap: var(--space-xs);
    padding: var(--space-xs) var(--space-sm);
    background-color: var(--primary-light);
    color: var(--primary);
    border-radius: var(--radius-full);
    font-size: var(--font-size-xs);
    font-weight: var(--font-weight-semibold);
    text-transform: uppercase;
    margin-bottom: var(--space-md);
}

.role-title {
    font-size: var(--font-size-xl);
    font-weight: var(--font-weight-bold);
    color: var(--text-primary);
    margin: 0 0 var(--space-md) 0;
}

.role-capabilities {
    list-style: none;
    padding: 0;
    margin: 0;
}

.role-capabilities li {
    display: flex;
    align-items: flex-start;
    gap: var(--space-sm);
    padding: var(--space-xs) 0;
    font-size: var(--font-size-sm);
    color: var(--text-secondary);
}

.cta-section {
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-hover) 100%);
    padding: var(--space-3xl) var(--space-lg);
    text-align: center;
    color: white;
}

.cta-title {
    font-size: var(--font-size-3xl);
    font-weight: var(--font-weight-bold);
    margin: 0 0 var(--space-md) 0;
}

.cta-subtitle {
    font-size: var(--font-size-lg);
    margin: 0 0 var(--space-2xl) 0;
    opacity: 0.95;
}

.landing-footer {
    background-color: var(--surface-secondary);
    border-top: 1px solid var(--border);
    padding: var(--space-2xl) var(--space-lg);
    text-align: center;
    color: var(--text-secondary);
    font-size: var(--font-size-sm);
}

@media (max-width: 768px) {
    .hero-content {
        grid-template-columns: 1fr;
    }
    
    .hero-text h1 {
        font-size: 2.5rem;
    }
    
    .hero-visual {
        order: -1;
    }
    
    .hero-cta {
        flex-direction: column;
    }
    
    .hero-cta .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<!-- Hero Section -->
<section class="landing-hero">
    <div class="hero-content">
        <div class="hero-text">
            <div style="margin-bottom: var(--space-lg);">
                <?php echo render_icon('activity', '', 56); ?>
            </div>
            <h1>Your Health, <br>Simplified.</h1>
            <p>Book appointments with healthcare providers, manage your medical records, and access quality healthcare services at Albukhary International University.</p>
            
            <div class="hero-cta">
                <a href="<?php echo BASE_URL; ?>/auth/register.php" class="btn btn-primary btn-lg">
                    <?php echo render_icon('user-plus', '', 20); ?>
                    Get Started Free
                </a>
                <a href="<?php echo BASE_URL; ?>/auth/login.php" class="btn btn-outline-secondary btn-lg">
                    <?php echo render_icon('log-in', '', 20); ?>
                    Sign In
                </a>
            </div>
        </div>
        
        <div class="hero-visual">
            <div style="display: flex; align-items: center; gap: var(--space-md); margin-bottom: var(--space-xl);">
                <div class="feature-icon">
                    <?php echo render_icon('calendar-check', '', 28); ?>
                </div>
                <div>
                    <h3 style="margin: 0 0 var(--space-xs) 0; font-size: var(--font-size-xl);">Quick & Easy Booking</h3>
                    <p style="margin: 0; color: var(--text-secondary); font-size: var(--font-size-sm);">Browse available slots and book in seconds</p>
                </div>
            </div>
            
            <div style="display: flex; align-items: center; gap: var(--space-md); margin-bottom: var(--space-xl);">
                <div class="feature-icon">
                    <?php echo render_icon('shield', '', 28); ?>
                </div>
                <div>
                    <h3 style="margin: 0 0 var(--space-xs) 0; font-size: var(--font-size-xl);">Secure & Private</h3>
                    <p style="margin: 0; color: var(--text-secondary); font-size: var(--font-size-sm);">PDPA compliant healthcare management</p>
                </div>
            </div>
            
            <div style="display: flex; align-items: center; gap: var(--space-md);">
                <div class="feature-icon">
                    <?php echo render_icon('heart', '', 28); ?>
                </div>
                <div>
                    <h3 style="margin: 0 0 var(--space-xs) 0; font-size: var(--font-size-xl);">Comprehensive Care</h3>
                    <p style="margin: 0; color: var(--text-secondary); font-size: var(--font-size-sm);">Medical and mental health services</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="section" style="background-color: var(--surface);">
    <h2 class="section-title">Everything You Need</h2>
    <p class="section-subtitle">Comprehensive healthcare management designed for the AIU community</p>
    
    <div class="features-grid">
        <div class="feature-card">
            <div class="feature-icon">
                <?php echo render_icon('calendar', '', 28); ?>
            </div>
            <h3 class="feature-title">24/7 Online Booking</h3>
            <p class="feature-description">Browse real-time availability and book appointments anytime, anywhere. No phone calls needed.</p>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon">
                <?php echo render_icon('file-text', '', 28); ?>
            </div>
            <h3 class="feature-title">Digital Medical Records</h3>
            <p class="feature-description">Access your consultation history, prescriptions, and medical records securely in one place.</p>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon">
                <?php echo render_icon('bell', '', 28); ?>
            </div>
            <h3 class="feature-title">Smart Reminders</h3>
            <p class="feature-description">Get automated notifications for upcoming appointments and important health updates.</p>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon">
                <?php echo render_icon('heart', '', 28); ?>
            </div>
            <h3 class="feature-title">Mental Health Support</h3>
            <p class="feature-description">Book confidential sessions with licensed mental health professionals.</p>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon">
                <?php echo render_icon('user-check', '', 28); ?>
            </div>
            <h3 class="feature-title">Express Check-In</h3>
            <p class="feature-description">Quick check-in process when you arrive. Reduce waiting time significantly.</p>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon">
                <?php echo render_icon('clock', '', 28); ?>
            </div>
            <h3 class="feature-title">Flexible Scheduling</h3>
            <p class="feature-description">Reschedule or cancel appointments up to 24 hours in advance with no penalties.</p>
        </div>
    </div>
</section>

<!-- How It Works -->
<section class="section" style="background-color: var(--surface-secondary);">
    <h2 class="section-title">How It Works</h2>
    <p class="section-subtitle">Get started in four simple steps</p>
    
    <div class="steps-container">
        <div class="step">
            <div class="step-number">1</div>
            <h3 class="step-title">Create Account</h3>
            <p class="step-description">Register with your AIU email address. It takes less than 2 minutes.</p>
        </div>
        
        <div class="step">
            <div class="step-number">2</div>
            <h3 class="step-title">Browse Slots</h3>
            <p class="step-description">View real-time availability of doctors and mental health providers.</p>
        </div>
        
        <div class="step">
            <div class="step-number">3</div>
            <h3 class="step-title">Book Appointment</h3>
            <p class="step-description">Select your preferred time slot and confirm your booking instantly.</p>
        </div>
        
        <div class="step">
            <div class="step-number">4</div>
            <h3 class="step-title">Visit Clinic</h3>
            <p class="step-description">Arrive at the scheduled time and check in at the reception.</p>
        </div>
    </div>
</section>

<!-- Who Can Use This -->
<section class="section" style="background-color: var(--surface);">
    <h2 class="section-title">Who Can Use This System?</h2>
    <p class="section-subtitle">Different roles, tailored experiences</p>
    
    <div class="roles-grid">
        <div class="role-card">
            <span class="role-badge">
                <?php echo render_icon('users', '', 14); ?>
                For Patients
            </span>
            <h3 class="role-title">Students & Staff</h3>
            <ul class="role-capabilities">
                <li>
                    <?php echo render_icon('check', '', 16); ?>
                    <span>Book and manage appointments</span>
                </li>
                <li>
                    <?php echo render_icon('check', '', 16); ?>
                    <span>View medical records</span>
                </li>
                <li>
                    <?php echo render_icon('check', '', 16); ?>
                    <span>Receive appointment reminders</span>
                </li>
                <li>
                    <?php echo render_icon('check', '', 16); ?>
                    <span>Update profile information</span>
                </li>
            </ul>
        </div>
        
        <div class="role-card">
            <span class="role-badge">
                <?php echo render_icon('briefcase', '', 14); ?>
                For Providers
            </span>
            <h3 class="role-title">Doctors & Counselors</h3>
            <ul class="role-capabilities">
                <li>
                    <?php echo render_icon('check', '', 16); ?>
                    <span>Manage appointment schedules</span>
                </li>
                <li>
                    <?php echo render_icon('check', '', 16); ?>
                    <span>Access patient records</span>
                </li>
                <li>
                    <?php echo render_icon('check', '', 16); ?>
                    <span>Create consultation notes</span>
                </li>
                <li>
                    <?php echo render_icon('check', '', 16); ?>
                    <span>Update availability</span>
                </li>
            </ul>
        </div>
        
        <div class="role-card">
            <span class="role-badge">
                <?php echo render_icon('settings', '', 14); ?>
                For Administrators
            </span>
            <h3 class="role-title">Clinic Staff & Admins</h3>
            <ul class="role-capabilities">
                <li>
                    <?php echo render_icon('check', '', 16); ?>
                    <span>User management</span>
                </li>
                <li>
                    <?php echo render_icon('check', '', 16); ?>
                    <span>System configuration</span>
                </li>
                <li>
                    <?php echo render_icon('check', '', 16); ?>
                    <span>Advanced reporting</span>
                </li>
                <li>
                    <?php echo render_icon('check', '', 16); ?>
                    <span>Audit log access</span>
                </li>
            </ul>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section">
    <h2 class="cta-title">Ready to Get Started?</h2>
    <p class="cta-subtitle">Join hundreds of students and staff already using the system to manage their healthcare</p>
    <a href="<?php echo BASE_URL; ?>/auth/register.php" class="btn btn-lg" style="background-color: white; color: var(--primary); border: none; font-weight: var(--font-weight-semibold);">
        <?php echo render_icon('user-plus', '', 20); ?>
        Create Your Free Account
    </a>
</section>

<!-- Footer -->
<footer class="landing-footer">
    <div style="max-width: 1200px; margin: 0 auto;">
        <div style="display: flex; justify-content: center; align-items: center; gap: var(--space-md); margin-bottom: var(--space-lg);">
            <?php echo render_icon('activity', '', 32); ?>
            <span style="font-size: var(--font-size-xl); font-weight: var(--font-weight-bold); color: var(--text-primary);">AIU Healthcare</span>
        </div>
        
        <p style="margin: 0 0 var(--space-md) 0;">
            Albukhary International University Healthcare Appointment System
        </p>
        
        <div style="display: flex; justify-content: center; gap: var(--space-xl); flex-wrap: wrap; margin-bottom: var(--space-lg);">
            <a href="<?php echo BASE_URL; ?>/auth/login.php" style="color: var(--text-secondary); text-decoration: none;">Login</a>
            <a href="<?php echo BASE_URL; ?>/auth/register.php" style="color: var(--text-secondary); text-decoration: none;">Register</a>
            <a href="#" style="color: var(--text-secondary); text-decoration: none;">Privacy Policy</a>
            <a href="#" style="color: var(--text-secondary); text-decoration: none;">Terms of Service</a>
            <a href="#" style="color: var(--text-secondary); text-decoration: none;">Help Center</a>
        </div>
        
        <p style="margin: 0; font-size: var(--font-size-xs); opacity: 0.7;">
            &copy; <?php echo date('Y'); ?> Albukhary International University. All rights reserved.
        </p>
    </div>
</footer>

<?php require_once 'includes/footer.php'; ?>
