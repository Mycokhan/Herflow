<?php
require_once "config.php";
require_once "functions.php";

requireLogin();
$stmt = $conn->query(
    "SELECT id, title, content, created_at
     FROM announcements
     WHERE status = 'published' AND published_at IS NOT NULL AND published_at <= NOW()
     ORDER BY published_at DESC, id DESC LIMIT 100"
);
$announcements = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Matangazo - HERFLOW</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="header"><div class="container">
    <a href="dashboard.php" class="logo">HERFLOW</a>
    <nav class="navbar" aria-label="Urambazaji mkuu">
        <a href="dashboard.php">Dashibodi</a><a href="health_center.php">Elimu ya afya</a>
        <a href="herflow_ai.php" class="nav-ai-link">HERFLOW AI</a>
        <?= logoutForm('logout.php'); ?>
    </nav>
</div></header>
<main class="container">
    <section class="hero"><h1>Matangazo</h1><p>Taarifa rasmi za HERFLOW.</p></section>
    <?php if ($announcements): ?>
        <div class="record-list">
            <?php foreach ($announcements as $announcement): ?>
                <article class="card record-card">
                    <h2><?= clean($announcement['title']); ?></h2>
                    <p class="article-body"><?= clean($announcement['content']); ?></p>
                    <small><?= clean($announcement['created_at']); ?></small>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?><section class="card"><p>Hakuna matangazo kwa sasa.</p></section><?php endif; ?>
</main>
<footer class="footer"><p>&copy; HERFLOW <?= date('Y'); ?>.</p></footer>
</body>
</html>
