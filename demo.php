<?php
require_once 'includes/icons.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AS System v2.0 - Component Showcase</title>
    
    <!-- AS System v2.0 CSS -->
    <link rel="stylesheet" href="assets/css/styles.css">
    
    <style>
        /* Demo-specific styles */
        .demo-section {
            margin-bottom: var(--space-3xl);
            padding-bottom: var(--space-3xl);
            border-bottom: 2px solid var(--border);
        }
        
        .demo-section:last-child {
            border-bottom: none;
        }
        
        .demo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: var(--space-lg);
            margin-top: var(--space-lg);
        }
        
        .color-swatch {
            padding: var(--space-xl);
            border-radius: var(--radius-lg);
            text-align: center;
            font-weight: var(--font-weight-semibold);
            color: white;
        }
    </style>
</head>
<body>
    <!-- Skip to main content -->
    <a href="#main-content" class="skip-to-main">Skip to main content</a>
    
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <a href="#" class="header-brand">
                <?php echo render_icon('activity', '', 32); ?>
                <span>AS System v2.0</span>
            </a>
            
            <div class="header-actions">
                <button class="btn btn-ghost btn-icon" title="Notifications">
                    <?php echo render_icon('bell', '', 20); ?>
                </button>
                
                <div class="dropdown">
                    <div class="user-profile dropdown-toggle">
                        <div class="user-avatar">KA</div>
                        <div class="user-info">
                            <div class="user-name">Karem Ajogal</div>
                            <div class="user-role">Admin</div>
                        </div>
                        <?php echo render_icon('chevron-down', '', 16); ?>
                    </div>
                </div>
                
                <button class="btn btn-icon menu-toggle">
                    <?php echo render_icon('menu', '', 20); ?>
                </button>
            </div>
        </div>
    </header>
    
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h3 class="sidebar-title">Component Library</h3>
            <p class="sidebar-subtitle">AS System Design v2.0</p>
        </div>
        
        <div class="sidebar-body">
            <div class="sidebar-section">
                <h4 class="sidebar-section-title">Components</h4>
                <ul class="sidebar-nav">
                    <li class="sidebar-nav-item">
                        <a href="#buttons" class="sidebar-nav-link active">
                            <?php echo render_icon('square', '', 20); ?>
                            Buttons
                        </a>
                    </li>
                    <li class="sidebar-nav-item">
                        <a href="#cards" class="sidebar-nav-link">
                            <?php echo render_icon('layout', '', 20); ?>
                            Cards
                        </a>
                    </li>
                    <li class="sidebar-nav-item">
                        <a href="#forms" class="sidebar-nav-link">
                            <?php echo render_icon('edit', '', 20); ?>
                            Forms
                        </a>
                    </li>
                    <li class="sidebar-nav-item">
                        <a href="#tables" class="sidebar-nav-link">
                            <?php echo render_icon('table', '', 20); ?>
                            Tables
                        </a>
                    </li>
                    <li class="sidebar-nav-item">
                        <a href="#modals" class="sidebar-nav-link">
                            <?php echo render_icon('layers', '', 20); ?>
                            Modals
                        </a>
                    </li>
                    <li class="sidebar-nav-item">
                        <a href="#animations" class="sidebar-nav-link">
                            <?php echo render_icon('loader', '', 20); ?>
                            Animations
                        </a>
                    </li>
                </ul>
            </div>
            
            <div class="sidebar-section">
                <h4 class="sidebar-section-title">Utilities</h4>
                <ul class="sidebar-nav">
                    <li class="sidebar-nav-item">
                        <a href="#colors" class="sidebar-nav-link">
                            <?php echo render_icon('droplet', '', 20); ?>
                            Colors
                        </a>
                    </li>
                    <li class="sidebar-nav-item">
                        <a href="#icons" class="sidebar-nav-link">
                            <?php echo render_icon('star', '', 20); ?>
                            Icons
                            <span class="badge badge-primary badge-sm">85</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </aside>
    
    <!-- Main Content -->
    <div class="main-wrapper">
        <main id="main-content" class="main-content">
            
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-content">
                    <h1>AS System v2.0 Design Library</h1>
                    <p>Perplexity-inspired, WCAG AAA compliant, production-ready components</p>
                </div>
                <div class="page-header-actions">
                    <button class="btn btn-outline-secondary">
                        <?php echo render_icon('download', '', 18); ?>
                        Export
                    </button>
                    <button class="btn btn-primary">
                        <?php echo render_icon('code', '', 18); ?>
                        View Code
                    </button>
                </div>
            </div>
            
            <!-- Breadcrumb -->
            <nav aria-label="Breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item"><a href="#">Components</a></li>
                    <li class="breadcrumb-item active">Showcase</li>
                </ol>
            </nav>
            
            <!-- Stat Cards -->
            <section class="demo-section" id="stats">
                <h2>Dashboard Stat Cards</h2>
                <div class="card-grid">
                    <div class="stat-card card">
                        <div class="card-body">
                            <div class="stat-icon">
                                <?php echo render_icon('users', '', 28); ?>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value">2,847</div>
                                <div class="stat-label">Total Users</div>
                                <div class="stat-change positive">
                                    <?php echo render_icon('trending-up', '', 14); ?>
                                    +12% from last month
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card card">
                        <div class="card-body">
                            <div class="stat-icon" style="background-color: var(--success);">
                                <?php echo render_icon('calendar-check', '', 28); ?>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value">124</div>
                                <div class="stat-label">Appointments</div>
                                <div class="stat-change positive">
                                    <?php echo render_icon('trending-up', '', 14); ?>
                                    +8% this week
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card card">
                        <div class="card-body">
                            <div class="stat-icon" style="background-color: var(--warning);">
                                <?php echo render_icon('clock', '', 28); ?>
                            </div>
                            <div class="stat-content">
                                <div class="stat-value">18</div>
                                <div class="stat-label">Pending</div>
                                <div class="stat-change negative">
                                    <?php echo render_icon('trending-down', '', 14); ?>
                                    -3% from yesterday
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Buttons -->
            <section class="demo-section" id="buttons">
                <h2>Buttons</h2>
                
                <h3 class="mt-lg">Primary Variants</h3>
                <div class="d-flex flex-wrap gap-md mt-md">
                    <button class="btn btn-primary">
                        <?php echo render_icon('check', '', 18); ?>
                        Primary
                    </button>
                    <button class="btn btn-secondary">Secondary</button>
                    <button class="btn btn-success">
                        <?php echo render_icon('check-circle', '', 18); ?>
                        Success
                    </button>
                    <button class="btn btn-danger">
                        <?php echo render_icon('trash', '', 18); ?>
                        Danger
                    </button>
                    <button class="btn btn-warning">Warning</button>
                    <button class="btn btn-info">Info</button>
                </div>
                
                <h3 class="mt-lg">Outline Variants</h3>
                <div class="d-flex flex-wrap gap-md mt-md">
                    <button class="btn btn-outline-primary">Outline Primary</button>
                    <button class="btn btn-outline-secondary">Outline Secondary</button>
                    <button class="btn btn-outline-danger">
                        <?php echo render_icon('x', '', 18); ?>
                        Cancel
                    </button>
                </div>
                
                <h3 class="mt-lg">Button Sizes</h3>
                <div class="d-flex align-center gap-md mt-md">
                    <button class="btn btn-primary btn-sm">Small</button>
                    <button class="btn btn-primary">Default</button>
                    <button class="btn btn-primary btn-lg">Large</button>
                    <button class="btn btn-icon btn-primary">
                        <?php echo render_icon('plus', '', 18); ?>
                    </button>
                </div>
                
                <h3 class="mt-lg">Button States</h3>
                <div class="d-flex flex-wrap gap-md mt-md">
                    <button class="btn btn-primary">Normal</button>
                    <button class="btn btn-primary is-loading">Loading</button>
                    <button class="btn btn-primary" disabled>Disabled</button>
                </div>
            </section>
            
            <!-- Forms -->
            <section class="demo-section" id="forms">
                <h2>Form Elements</h2>
                
                <div class="card mt-lg">
                    <div class="card-header">
                        <?php echo render_icon('edit', '', 20); ?>
                        Sample Form
                    </div>
                    <div class="card-body">
                        <form>
                            <div class="form-group">
                                <label class="form-label">
                                    <?php echo render_icon('user', '', 18); ?>
                                    Full Name
                                    <span class="required">*</span>
                                </label>
                                <input type="text" class="form-control" placeholder="Enter your full name">
                                <small class="form-text">This will be displayed on your profile</small>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <?php echo render_icon('mail', '', 18); ?>
                                    Email Address
                                </label>
                                <input type="email" class="form-control is-valid" value="karem@aiu.edu.my">
                                <div class="valid-feedback">
                                    <?php echo render_icon('check-circle', '', 16); ?>
                                    Email is valid!
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <?php echo render_icon('lock', '', 18); ?>
                                    Password
                                </label>
                                <input type="password" class="form-control is-invalid">
                                <div class="invalid-feedback">
                                    <?php echo render_icon('alert-circle', '', 16); ?>
                                    Password must be at least 8 characters
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">
                                    <?php echo render_icon('briefcase', '', 18); ?>
                                    Role
                                </label>
                                <select class="form-control">
                                    <option>Select your role</option>
                                    <option>Student</option>
                                    <option>Staff</option>
                                    <option>Doctor</option>
                                </select>
                            </div>
                            
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="terms">
                                <label class="form-check-label" for="terms">
                                    I agree to the Terms & Conditions
                                </label>
                            </div>
                            
                            <div class="form-switch mt-md">
                                <input type="checkbox" class="form-switch-input" id="notifications" checked>
                                <label class="form-switch-label" for="notifications">
                                    Enable email notifications
                                </label>
                            </div>
                            
                            <div class="d-flex gap-md mt-lg">
                                <button type="submit" class="btn btn-primary">
                                    <?php echo render_icon('save', '', 18); ?>
                                    Submit Form
                                </button>
                                <button type="button" class="btn btn-outline-secondary">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
            
            <!-- Badges & Alerts -->
            <section class="demo-section" id="badges">
                <h2>Badges & Alerts</h2>
                
                <h3 class="mt-lg">Badges</h3>
                <div class="d-flex flex-wrap gap-md mt-md">
                    <span class="badge badge-primary">Primary</span>
                    <span class="badge badge-success">
                        <?php echo render_icon('check', '', 14); ?>
                        Success
                    </span>
                    <span class="badge badge-danger">Danger</span>
                    <span class="badge badge-warning">Warning</span>
                    <span class="badge badge-info">Info</span>
                    <span class="badge badge-secondary">Secondary</span>
                </div>
                
                <h3 class="mt-lg">Alerts</h3>
                <div class="mt-md">
                    <div class="alert alert-success">
                        <div class="icon"><?php echo render_icon('check-circle', '', 20); ?></div>
                        <div class="alert-content">
                            <div class="alert-title">Success!</div>
                            <div class="alert-message">Your appointment has been confirmed.</div>
                        </div>
                    </div>
                    
                    <div class="alert alert-danger">
                        <div class="icon"><?php echo render_icon('alert-circle', '', 20); ?></div>
                        <div class="alert-content">
                            <div class="alert-title">Error</div>
                            <div class="alert-message">Failed to process your request. Please try again.</div>
                        </div>
                    </div>
                    
                    <div class="alert alert-warning">
                        <div class="icon"><?php echo render_icon('alert-triangle', '', 20); ?></div>
                        <div class="alert-content">
                            <div class="alert-title">Warning</div>
                            <div class="alert-message">Your session will expire in 5 minutes.</div>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Animations -->
            <section class="demo-section" id="animations">
                <h2>Loading States & Animations</h2>
                
                <div class="demo-grid mt-lg">
                    <div class="card">
                        <div class="card-body text-center">
                            <h4>Spinner</h4>
                            <div class="spinner spinner-lg mt-md"></div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-body text-center">
                            <h4>Dots Loader</h4>
                            <div class="dots-loader mt-md">
                                <span></span>
                                <span></span>
                                <span></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-body">
                            <h4>Progress Bar</h4>
                            <div class="progress mt-md">
                                <div class="progress-bar" style="width: 65%;"></div>
                            </div>
                            <div class="progress mt-sm">
                                <div class="progress-bar indeterminate"></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-body">
                            <h4>Skeleton Loader</h4>
                            <div class="skeleton skeleton-title mt-md"></div>
                            <div class="skeleton skeleton-text"></div>
                            <div class="skeleton skeleton-text"></div>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Colors -->
            <section class="demo-section" id="colors">
                <h2>Color Palette</h2>
                <p class="text-secondary">Amber Radiance Theme - Auto switches based on system preference</p>
                
                <div class="demo-grid mt-lg">
                    <div class="color-swatch" style="background-color: var(--primary);">
                        Primary<br>#F59E0B
                    </div>
                    <div class="color-swatch" style="background-color: var(--success);">
                        Success<br>#10B981
                    </div>
                    <div class="color-swatch" style="background-color: var(--danger);">
                        Danger<br>#EF4444
                    </div>
                    <div class="color-swatch" style="background-color: var(--warning);">
                        Warning<br>#F59E0B
                    </div>
                    <div class="color-swatch" style="background-color: var(--info);">
                        Info<br>#3B82F6
                    </div>
                </div>
            </section>
            
        </main>
    </div>
    
    <script>
        // Simple dropdown toggle
        document.querySelectorAll('.dropdown-toggle').forEach(toggle => {
            toggle.addEventListener('click', (e) => {
                e.stopPropagation();
                const dropdown = toggle.closest('.dropdown');
                dropdown.classList.toggle('active');
            });
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', () => {
            document.querySelectorAll('.dropdown.active').forEach(dropdown => {
                dropdown.classList.remove('active');
            });
        });
        
        // Mobile menu toggle
        document.querySelector('.menu-toggle')?.addEventListener('click', () => {
            document.querySelector('.sidebar')?.classList.toggle('mobile-open');
        });
    </script>
</body>
</html>
