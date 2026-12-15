<?php
require_once dirname(__DIR__).'/app/Support/Frontend.php';
require_once __DIR__.'/backend_review.php';
require __DIR__.'/connection.php';

$slides = $conn->query('SELECT id, title, description FROM slideshow ORDER BY id')->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BlueLearn</title>
    <link rel="stylesheet" href="../css/index.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Miniver&family=Poppins:ital,wght@0,400;0,600;0,700;1,400;1,500&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/7b5f352106.js" crossorigin="anonymous"></script>
<link rel="stylesheet" href="../css/b8-responsive.css">
<link rel="stylesheet" href="../css/visual-system.css"><script src="../js/visual-system.js" defer></script></head>
<body class="bl-b8-public bl-b8-index bl-v-public">
<?php require_once dirname(__DIR__).'/app/Views/PortalChrome.php'; bl_visual_public_header('index.php'); ?>
<main class="bl-v-home-main">
<section class="bl-v-hero" aria-labelledby="welcome-title">
<div class="bl-v-hero-copy"><p class="bl-v-kicker">BlueLearn LMS</p><h1 id="welcome-title">Learning starts here.</h1><p>Find your courses, access learning materials, collaborate with teachers and track your academic progress.</p><div class="bl-actions"><a class="bl-v-primary" href="login.php">Student sign in</a> <a class="bl-v-link" href="registration.php">Create an account</a></div></div>
    <section class="slideshow-container" aria-label="School announcements" data-slideshow>
        <?php foreach ($slides as $index => $slide): ?>
            <div class="mySlides fade"<?= $index === 0 ? '' : ' hidden' ?>>
                <img src="<?= bl_ui_brand_url('slide', (int) $slide['id']) ?>" alt="<?= bl_backend_e(trim($slide['title'].' '.$slide['description']) ?: 'School announcement') ?>">
            </div>
        <?php endforeach; ?>
        <?php if (!$slides): ?>
            <div class="mySlides"><img src="../images/welcome_image.png" alt="Welcome to BlueLearn"></div>
        <?php endif; ?>
        <?php if (count($slides) > 1): ?>
            <div class="slideshow-controls" data-slideshow-controls hidden>
                <button class="slideshow-toggle" type="button" data-slideshow-toggle>Pause slideshow</button>
                <?php foreach ($slides as $index => $slide): ?>
                    <button class="dot" type="button" aria-label="Show slide <?= $index + 1 ?>"<?= $index === 0 ? ' aria-current="true"' : '' ?>></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</section>
<section class="bl-v-role-section" aria-labelledby="portals"><h2 id="portals">Choose your portal</h2><p>Sign in with the account assigned to your role.</p><div class="bl-v-role-grid">
<article class="bl-v-role-card"><h3>Student</h3><p>Access courses, assignments, grades and learning resources.</p><div class="bl-v-role-links-home"><a href="login.php">Sign in</a><a href="registration.php">Register</a></div></article>
<article class="bl-v-role-card"><h3>Teacher</h3><p>Manage your courses, publish learning materials and support student progress.</p><div class="bl-v-role-links-home"><a href="teacher_login.php">Sign in</a><a href="teacher_registration.php">Register</a></div></article>
<article class="bl-v-role-card"><h3>Administrator</h3><p>Manage authorized accounts, school appearance and reports.</p><div class="bl-v-role-links-home"><a href="admin_login.php">Sign in</a></div></article>
</div></section></main><footer>&copy; <?= date('Y') ?> BlueLearn. All rights reserved.</footer><script src="../js/home-slideshow.js" defer></script></body></html>
