<?php
require_once 'includes/icons.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Component Testing - AS System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="p-5">
    <div class="container">
        <h1 class="mb-5">AS System - Component Library</h1>

        <!-- BUTTONS -->
        <section class="mb-5">
            <h2 class="mb-3">Buttons</h2>
            <div class="d-flex flex-wrap gap-3 mb-3">
                <button class="btn btn-primary"><?php echo render_icon('check', '', 18); ?> Primary</button>
                <button class="btn btn-secondary">Secondary</button>
                <button class="btn btn-success"><?php echo render_icon('check-circle', '', 18); ?> Success</button>
                <button class="btn btn-danger"><?php echo render_icon('trash', '', 18); ?> Danger</button>
                <button class="btn btn-warning"><?php echo render_icon('alert-triangle', '', 18); ?> Warning</button>
                <button class="btn btn-info">Info</button>
            </div>

            <h4 class="mt-4 mb-3">Outline Buttons</h4>
            <div class="d-flex flex-wrap gap-3 mb-3">
                <button class="btn btn-outline-primary">Outline Primary</button>
                <button class="btn btn-outline-secondary">Outline Secondary</button>
                <button class="btn btn-outline-danger"><?php echo render_icon('x', '', 18); ?> Cancel</button>
            </div>

            <h4 class="mt-4 mb-3">Button Sizes</h4>
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-primary btn-sm">Small</button>
                <button class="btn btn-primary">Default</button>
                <button class="btn btn-primary btn-lg">Large</button>
                <button class="btn btn-icon btn-primary"><?php echo render_icon('plus', '', 18); ?></button>
            </div>
        </section>

        <!-- FORMS -->
        <section class="mb-5">
            <h2 class="mb-3">Forms</h2>
            <div class="card">
                <div class="card-body">
                    <form>
                        <div class="form-group">
                            <label><?php echo render_icon('user', '', 18); ?> Full Name <span class="required">*</span></label>
                            <input type="text" class="form-control" placeholder="John Doe">
                            <small class="form-text">Enter your full legal name</small>
                        </div>

                        <div class="form-group">
                            <label><?php echo render_icon('mail', '', 18); ?> Email Address</label>
                            <input type="email" class="form-control is-valid" value="john@aiu.edu.my">
                            <div class="valid-feedback"><?php echo render_icon('check-circle', '', 16); ?> Email is valid</div>
                        </div>

                        <div class="form-group">
                            <label><?php echo render_icon('lock', '', 18); ?> Password</label>
                            <input type="password" class="form-control is-invalid">
                            <div class="invalid-feedback"><?php echo render_icon('alert-circle', '', 16); ?> Password must be at least 8 characters</div>
                        </div>

                        <div class="form-group">
                            <label><?php echo render_icon('briefcase', '', 18); ?> Role</label>
                            <select class="form-control">
                                <option>Select your role</option>
                                <option>Student</option>
                                <option>Staff</option>
                                <option>Doctor</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label><?php echo render_icon('message-square', '', 18); ?> Message</label>
                            <textarea class="form-control" placeholder="Enter your message here..."></textarea>
                        </div>

                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="terms">
                            <label class="form-check-label" for="terms">I agree to the Terms & Conditions</label>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block mt-3">
                            <?php echo render_icon('save', '', 18); ?> Submit Form
                        </button>
                    </form>
                </div>
            </div>
        </section>

        <!-- CARDS -->
        <section class="mb-5">
            <h2 class="mb-3">Cards</h2>

            <h4 class="mb-3">Stat Cards (Dashboard)</h4>
            <div class="card-grid mb-4">
                <div class="stat-card card">
                    <div class="card-body">
                        <div class="icon"><?php echo render_icon('calendar', '', 24); ?></div>
                        <div>
                            <p class="stat-value">24</p>
                            <p class="stat-label">Total Appointments</p>
                        </div>
                    </div>
                </div>

                <div class="stat-card card">
                    <div class="card-body">
                        <div class="icon" style="background-color: var(--success);"><?php echo render_icon('check-circle', '', 24); ?></div>
                        <div>
                            <p class="stat-value">18</p>
                            <p class="stat-label">Completed</p>
                        </div>
                    </div>
                </div>

                <div class="stat-card card">
                    <div class="card-body">
                        <div class="icon" style="background-color: var(--warning);"><?php echo render_icon('clock', '', 24); ?></div>
                        <div>
                            <p class="stat-value">6</p>
                            <p class="stat-label">Pending</p>
                        </div>
                    </div>
                </div>
            </div>

            <h4 class="mb-3">Card Variants</h4>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <div class="card card-primary">
                        <div class="card-header">
                            <?php echo render_icon('info', '', 18); ?> Primary Card
                        </div>
                        <div class="card-body">
                            <p class="card-text">This is a primary card with custom styling.</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <div class="card card-success">
                        <div class="card-header">
                            <?php echo render_icon('check-circle', '', 18); ?> Success Card
                        </div>
                        <div class="card-body">
                            <p class="card-text">Operation completed successfully!</p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4 mb-3">
                    <div class="card card-danger">
                        <div class="card-header">
                            <?php echo render_icon('alert-triangle', '', 18); ?> Danger Card
                        </div>
                        <div class="card-body">
                            <p class="card-text">Warning: Action required!</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</body>
</html>
