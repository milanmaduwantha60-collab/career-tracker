<?php
// Header UI shared across authenticated pages.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$is_logged_in = isset($_SESSION['user_id']);
$user_type = $is_logged_in ? $_SESSION['user_type'] : null;
$username = $is_logged_in ? $_SESSION['username'] : 'Guest';

$current_page = basename($_SERVER['PHP_SELF']);
$nav_links = [];
if ($is_logged_in) {
    $nav_links[] = ['Dashboard', 'dashboard.php'];

    if ($user_type === 'admin') {
        $nav_links[] = ['Add Student', 'add_student.php'];
        $nav_links[] = ['Add Job', 'add_job.php'];
        $nav_links[] = ['Add Internship', 'add_internship.php'];
        $nav_links[] = ['Add Skill', 'add_skill.php'];
        $nav_links[] = ['View Students', 'view_student.php'];
    } else {
        $nav_links[] = ['My Profile', 'view_student.php'];
        $nav_links[] = ['Add Internship', 'add_internship.php'];
        $nav_links[] = ['Add Skill', 'add_skill.php'];
        $nav_links[] = ['Add Job', 'add_job.php'];
    }
}
?>
<header class="app-header">
    <div class="brand">
        <span class="logo">CareerTracker</span>
        <span class="tagline">Graduate outcomes hub</span>
    </div>

    <?php if ($is_logged_in): ?>
        <nav class="nav-links">
            <?php foreach ($nav_links as $link): ?>
                <?php $is_active = $current_page === $link[1]; ?>
                <a href="<?= $link[1]; ?>" class="<?= $is_active ? 'active' : ''; ?>">
                    <?= $link[0]; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="user-pill">
            <div>
                <span class="user-label"><?= htmlspecialchars($username); ?></span>
                <small><?= ucfirst($user_type); ?></small>
            </div>
            <a class="btn btn-outline" href="logout.php">Logout</a>
        </div>
    <?php else: ?>
        <div class="auth-links">
            <a class="btn" href="login.php">Login</a>
            <a class="btn btn-outline" href="register.php">Register</a>
        </div>
    <?php endif; ?>
</header>
