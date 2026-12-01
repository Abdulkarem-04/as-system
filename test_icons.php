<?php
require_once 'includes/icons.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Icon Library Test</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="p-5">
    <div class="container">
        <h1 class="mb-4">AS System Icon Library (60+ Icons)</h1>
        
        <?php
        $icon_groups = get_available_icons();
        foreach ($icon_groups as $category => $icons) {
            echo '<h3 class="mt-5 mb-3">' . $category . '</h3>';
            echo '<div class="row g-3">';
            foreach ($icons as $icon_name) {
                echo '<div class="col-md-2 col-sm-3 col-4">';
                echo '<div class="card p-3 text-center">';
                echo render_icon($icon_name, '', 32);
                echo '<small class="mt-2 d-block text-muted">' . $icon_name . '</small>';
                echo '</div></div>';
            }
            echo '</div>';
        }
        ?>
    </div>
</body>
</html>
