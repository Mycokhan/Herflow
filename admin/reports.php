<?php
require_once "../config.php";
require_once "../functions.php";
require_once "navigation.php";

requireAdmin();

$stats = [];
$stats['users'] = (int) $conn->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$stats['admins'] = (int) $conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$stats['articles'] = (int) $conn->query('SELECT COUNT(*) FROM health_articles')->fetchColumn();
$stats['published_articles'] = (int) $conn->query(
    "SELECT COUNT(*) FROM health_articles WHERE status = 'published' AND review_status = 'approved'"
)->fetchColumn();
$stats['pending_articles'] = (int) $conn->query(
    "SELECT COUNT(*) FROM health_articles WHERE review_status = 'pending'"
)->fetchColumn();
$stats['system_events_30_days'] = (int) $conn->query(
    'SELECT COUNT(*) FROM system_logs WHERE created_at >= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 30 DAY)'
)->fetchColumn();

?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ripoti za Mfumo - HERFLOW</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<header class="header"><div class="container">
    <a class="logo" href="index.php">HERFLOW <span>Admin</span></a>
    <?php renderAdminNavigation('reports'); ?>
</div></header>
<main class="container">
    <section class="hero"><h1>Ripoti za Mfumo</h1><p>Takwimu za uendeshaji zisizo na taarifa za mzunguko au dalili binafsi.</p></section>
    <section class="dashboard-grid">
        <article class="dashboard-card"><h2>Watumiaji</h2><p class="value"><?= number_format($stats['users']); ?></p></article>
        <article class="dashboard-card"><h2>Wasimamizi</h2><p class="value"><?= number_format($stats['admins']); ?></p></article>
        <article class="dashboard-card"><h2>Makala zote</h2><p class="value"><?= number_format($stats['articles']); ?></p></article>
        <article class="dashboard-card"><h2>Makala zilizochapishwa</h2><p class="value"><?= number_format($stats['published_articles']); ?></p></article>
        <article class="dashboard-card"><h2>Makala zinazosubiri</h2><p class="value"><?= number_format($stats['pending_articles']); ?></p></article>
        <article class="dashboard-card"><h2>Tukio za mfumo (siku 30)</h2><p class="value"><?= number_format($stats['system_events_30_days']); ?></p></article>
    </section>
    <section class="card health-note"><p>Ripoti hii haijumuishi idadi au maudhui ya rekodi binafsi za hedhi, dalili au hisia.</p></section>
</main>
<footer class="footer"><p>&copy; HERFLOW <?= date('Y'); ?>.</p></footer>
</body>
</html>
