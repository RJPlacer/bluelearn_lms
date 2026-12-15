<?php
require_once __DIR__.'/PortalChrome.php';
// Presentation only; every page keeps its own authenticated controller.
function bl_teacher_page_start(string $route, string $username, string $title, string $description): void {
    $e='bl_visual_escape';
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title) ?> | BlueLearn</title>
    <link rel="stylesheet" href="../css/bluelearn-ui.css">
    <link rel="stylesheet" href="../css/portal-overview.css">
    <link rel="stylesheet" href="../css/b8-responsive.css">
    <link rel="stylesheet" href="../css/visual-system.css">
    <link rel="stylesheet" href="../css/teacher-pages.css">
    <script src="../js/visual-system.js" defer></script>
    <script src="../js/teacher-pages.js" defer></script>
</head>
<body class="bl-ui bl-portal bl-teacher-page">
<a class="bl-skip" href="#main">Skip to content</a>
<div class="bl-portal-layout">
    <?php bl_visual_sidebar('teacher',$route); ?>
    <div class="bl-portal-main">
        <?php bl_visual_topbar('teacher',$route,$username); ?>
        <main class="bl-portal-content" id="main" tabindex="-1">
            <header class="bl-teacher-heading">
                <h1><?= $e($title) ?></h1>
                <p class="bl-muted"><?= $e($description) ?></p>
            </header>
    <?php
}
function bl_teacher_page_end(): void { echo '</main></div></div></body></html>'; }
function bl_teacher_pagination(int $page, int $totalPages, callable $url, string $label): void {
    if ($totalPages <= 1) return;
    ?>
    <nav class="bl-actions bl-portal-pagination" aria-label="<?= bl_visual_escape($label) ?>">
        <?php if ($page > 1): ?><a class="bl-button bl-button-secondary" href="<?= bl_visual_escape($url($page - 1)) ?>">Previous</a><?php endif; ?>
        <span>Page <?= $page ?> of <?= $totalPages ?></span>
        <?php if ($page < $totalPages): ?><a class="bl-button bl-button-secondary" href="<?= bl_visual_escape($url($page + 1)) ?>">Next</a><?php endif; ?>
    </nav>
    <?php
}
function bl_teacher_csrf(): void { ?>
    <input type="hidden" name="csrf_token" value="<?= bl_visual_escape(bl_auth_csrf()) ?>">
<?php }
