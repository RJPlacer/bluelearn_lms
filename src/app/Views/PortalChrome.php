<?php
// Presentation only. Controllers still authenticate and authorize every route.
function bl_visual_escape($value): string {return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function bl_visual_icon(string $name): string {
    return '<svg class="bl-v-icon" aria-hidden="true" focusable="false"><use href="../images/portal-icons.svg#'.bl_visual_escape($name).'"></use></svg>';
}
function bl_visual_route_icon(string $label): string {
    return match($label) {
        'Overview'=>'layout-dashboard', 'Courses', 'My courses'=>'book-open',
        'Content management'=>'files', 'Learning paths'=>'list-tree', 'Learning resources'=>'folder-open',
        'Learning planner', 'Quizzes'=>'clipboard-list', 'Learning progress', 'Reports & analytics'=>'chart-column',
        'Assignment feedback', 'Messages'=>'message-square', 'Grades', 'My grades'=>'graduation-cap',
        'Grading criteria'=>'sliders-horizontal', 'Students', 'Accounts'=>'users',
        'Academic calendar'=>'calendar-days', 'Notifications'=>'bell', 'Announcements'=>'megaphone',
        'Account settings'=>'settings', 'Course list preferences'=>'list-filter', 'Change password'=>'key-round',
        'Sign out'=>'log-out', 'System appearance'=>'palette', 'Logo & slideshow'=>'images',
        'Public website'=>'globe', default=>'book-open',
    };
}
function bl_visual_count_badge(string $label): string {
    $key=match($label) {
        'Messages'=>'messages', 'Notifications'=>'notifications', 'Students'=>'students',
        'Announcements'=>'announcements', 'Accounts'=>'accounts', default=>null,
    };
    return $key===null?'':'<span class="bl-v-count" data-bl-count="'.$key.'" data-bl-count-label="'.bl_visual_escape($label).'" aria-hidden="true" hidden></span>';
}
function bl_visual_groups(string $role): array {
    if($role==='teacher'){
        $courses=['teacher_courses.php'=>'Courses'];
        if(is_file(dirname(__DIR__,2).'/pages/teacher_content.php'))$courses['teacher_content.php']='Content management';
        return ['Workspace'=>['teacher_home.php'=>'Overview']+$courses+['teacher_modules.php'=>'Learning paths','teacher_resources.php'=>'Learning resources'],
            'Teaching'=>['teacher_quizzes.php'=>'Quizzes','teacher_feedback.php'=>'Assignment feedback','teacher_grade_courses.php'=>'Grades','grading_criteria.php'=>'Grading criteria','view_students.php'=>'Students'],
            'School'=>['teacher_calendar.php'=>'Academic calendar','teacher_notifications.php'=>'Notifications','teacher_message.php'=>'Messages','announcements.php'=>'Announcements'],
            'Account'=>['teacher_account_settings.php'=>'Account settings','edit_customer_page.php'=>'Course list preferences','create_new_password.php'=>'Change password','logout.php'=>'Sign out']];
    }
    if($role==='student')return ['Workspace'=>['home.php'=>'Overview','student_enrolled_courses.php'=>'My courses','student_planner.php'=>'Learning planner','student_modules.php'=>'Learning paths','student_resources.php'=>'Learning resources'],
        'Learning'=>['student_progress.php'=>'Learning progress','student_quizzes.php'=>'Quizzes','student_feedback.php'=>'Assignment feedback','student_view_score.php'=>'My grades'],
        'School'=>['student_calendar.php'=>'Academic calendar','student_notifications.php'=>'Notifications','message.php'=>'Messages'],
        'Account'=>['account_settings.php'=>'Account settings','create_new_stud_pass.php'=>'Change password','logout.php'=>'Sign out']];
    if($role==='admin')return ['Administration'=>['admin_dashboard.php'=>'Overview','admin_dashboard.php#accounts'=>'Accounts','admin_dashboard.php#appearance'=>'System appearance','admin_branding.php'=>'Logo & slideshow','admin_reports.php'=>'Reports & analytics'],'Website'=>['index.php'=>'Public website']];
    return [];
}
function bl_visual_active(string $route): string {
    return ['manage_tasks.php'=>'teacher_courses.php','edit_lesson.php'=>'teacher_courses.php','student_tasks.php'=>'student_enrolled_courses.php',
        'teacher_messaging.php'=>'teacher_message.php','teacher_messaging_system.php'=>'teacher_message.php','messaging_system.php'=>'message.php','messaging.php'=>'message.php',
        'teacher_grading.php'=>'teacher_grade_courses.php','teacher_grade.php'=>'teacher_grade_courses.php','grading_system.php'=>'teacher_grade_courses.php'][$route]??$route;
}
function bl_visual_nav(string $role,string $route,bool $legacy=false): void {
    $groups=bl_visual_groups($role);$active=bl_visual_active($route);
    echo '<nav aria-label="'.($role==='admin'?'Administration':'Portal').'" class="bl-v-nav" data-bl-nav-role="'.bl_visual_escape($role).'">';
    foreach($groups as $section=>$links){
        echo '<details class="bl-v-nav-group" data-bl-nav-section="'.bl_visual_escape($section).'" open><summary><span>'.bl_visual_escape($section).'</span>'.bl_visual_icon('chevron-down').'</summary><div class="bl-v-nav-links">';
        foreach($links as $href=>$label){
            echo '<a'.($legacy?' class="menuNav"':'').' href="'.bl_visual_escape($href).'"'.($active===$href?' aria-current="page"':'').'>'.bl_visual_icon(bl_visual_route_icon($label)).'<span class="bl-v-nav-label">'.bl_visual_escape($label).'</span>'.bl_visual_count_badge($label).'</a>';
        }
        echo '</div></details>';
    }
    echo '</nav>';
}
function bl_visual_sidebar(string $role,string $route): void {
    $admin=$role==='admin';$home=$admin?'admin_dashboard.php':($role==='teacher'?'teacher_home.php':'home.php');
    $label=$admin?'Administration':($role==='teacher'?'Teacher portal':'Student portal');
    echo '<aside class="'.($admin?'bl-admin-sidebar':'bl-portal-sidebar').' bl-v-sidebar"><div class="bl-v-brand-row"><a class="bl-brand" href="'.$home.'"><img src="branding_image.php?kind=logo" alt=""><span>BlueLearn<small>'.$label.'</small></span></a><button type="button" class="bl-v-nav-toggle" aria-expanded="true" hidden>'.bl_visual_icon('menu').'<span>Menu</span></button></div>';
    bl_visual_nav($role,$route);echo '</aside>';
}
function bl_visual_public_header(string $active=''): void {
    echo '<header class="bl-v-public-header"><div class="bl-v-public-inner"><a class="bl-v-public-brand" href="index.php"><img src="branding_image.php?kind=logo" alt=""><span>BlueLearn</span></a><nav aria-label="Public navigation">';
    foreach(['index.php'=>'Home','about.php'=>'About','contact_us.php'=>'Contact'] as $url=>$text)
        echo '<a href="'.$url.'"'.($url===$active?' aria-current="page"':'').'>'.$text.'</a>';
    echo '</nav>';
    if($active!=='index.php'){
        echo '<div class="bl-v-public-actions"><a class="bl-v-link" href="teacher_login.php">Teacher sign in</a><a class="bl-v-primary" href="login.php">Student sign in</a></div>';
    }
    echo '</div></header>';
}
function bl_visual_entry_header(?string $signIn = null): void {
    ?>
    <header class="bl-entry-header">
        <div class="bl-entry-header-inner">
            <a class="bl-v-public-brand" href="index.php" aria-label="BlueLearn home"><img src="branding_image.php?kind=logo" alt=""><span>BlueLearn</span></a>
            <?php if ($signIn !== null): ?>
                <a class="bl-v-link" href="<?= bl_visual_escape($signIn) ?>">Sign in</a>
            <?php else: ?>
                <nav class="bl-actions" aria-label="Public navigation">
                    <a class="bl-v-link" href="index.php">Home</a>
                    <a class="bl-v-link" href="about.php">About</a>
                    <a class="bl-v-link" href="contact_us.php">Contact</a>
                </nav>
            <?php endif; ?>
        </div>
    </header>
    <?php
}
function bl_visual_color($raw,string $fallback):string {
    return is_string($raw)&&preg_match('/^#[0-9a-fA-F]{6}$/D',$raw)?$raw:$fallback;
}
function bl_visual_account_menu(string $role):void {
    $teacher=$role==='teacher';
    foreach([($teacher?'teacher_account_settings.php':'account_settings.php')=>'Account settings',($teacher?'create_new_password.php':'create_new_stud_pass.php')=>'Change password','logout.php'=>'Sign out'] as $href=>$label){
        echo '<a href="'.bl_visual_escape($href).'"><span>'.bl_visual_escape($label).'</span></a>';
    }
}
function bl_visual_topbar(string $role,string $route,string $username='Account'):void {
    $teacher=$role==='teacher';$active=bl_visual_active($route);$label='Workspace';
    foreach(bl_visual_groups($role) as $links){if(isset($links[$active])){$label=$links[$active];break;}}
    $account=$teacher?'teacher_account_settings.php':'account_settings.php';
    echo '<header class="bl-portal-top"><span class="bl-muted">'.($teacher?'Teaching':'Learning').' / '.bl_visual_escape($label).'</span><div class="bl-v-top-tools">';
    foreach(['Messages'=>$teacher?'teacher_message.php':'message.php','Notifications'=>$teacher?'teacher_notifications.php':'student_notifications.php'] as $title=>$target){
        echo '<a class="bl-v-top-shortcut" href="'.$target.'" aria-label="'.$title.'" title="'.$title.'">'.bl_visual_icon(bl_visual_route_icon($title)).bl_visual_count_badge($title).'</a>';
    }
    echo '<a class="bl-portal-person" href="'.$account.'"><img src="profile_image.php" alt=""><span>'.bl_visual_escape($username!==''?$username:'Account').'</span></a></div></header>';
}
