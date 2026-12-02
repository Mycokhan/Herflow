<?php
require_once "config.php";
require_once "functions.php";

requireLogin();
$userId = (int) $_SESSION['user_id'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Ombi lako halijathibitishwa.');
    }

    if (isset($_POST['notification_id'])) {
        $stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
        $stmt->execute([(int) $_POST['notification_id'], $userId]);
        $message = 'Arifa imetiwa alama kuwa imesomwa.';
    } elseif (isset($_POST['mark_all'])) {
        $stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);
        $message = 'Arifa zote zimetiwa alama kuwa zimesomwa.';
    }
}

$stmt = $conn->prepare(
    'SELECT id, title, message, notification_date, created_at, is_read
     FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 100'
);
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arifa - HERFLOW</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="header"><div class="container">
    <a href="dashboard.php" class="logo">HERFLOW</a>
    <nav class="navbar" aria-label="Urambazaji mkuu">
        <a href="dashboard.php">Dashibodi</a><a href="profile.php">Wasifu</a>
        <a href="herflow_ai.php" class="nav-ai-link">HERFLOW AI</a>
        <?= logoutForm('logout.php'); ?>
    </nav>
</div></header>
<main class="container">
    <section class="hero"><h1>Arifa Zangu</h1><p>Vikumbusho vya ndani vinatokana na tarehe ulizorekodi na ni makadirio tu.</p></section>
    <?php if ($message): ?><div class="alert alert-success" role="status"><?= clean($message); ?></div><?php endif; ?>
    <?php if ($notifications): ?>
        <form method="post" class="form-inline">
            <input type="hidden" name="csrf_token" value="<?= clean(generateCSRFToken()); ?>">
            <button class="btn btn-outline" type="submit" name="mark_all" value="1">Weka zote kuwa zimesomwa</button>
        </form>
        <div class="notification-list">
            <?php foreach ($notifications as $notification): ?>
                <article class="card notification-card <?= $notification['is_read'] ? 'is-read' : 'is-unread'; ?>">
                    <h2><?= clean($notification['title']); ?></h2>
                    <p><?= clean($notification['message']); ?></p>
                    <small><?= clean($notification['created_at']); ?></small>
                    <?php if (!$notification['is_read']): ?>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= clean(generateCSRFToken()); ?>">
                            <input type="hidden" name="notification_id" value="<?= (int) $notification['id']; ?>">
                            <button class="btn btn-outline" type="submit">Weka kuwa imesomwa</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <section class="card"><p>Hakuna arifa kwa sasa.</p></section>
    <?php endif; ?>
</main>
<footer class="footer"><p>&copy; HERFLOW <?= date('Y'); ?>. Haki zote zimehifadhiwa.</p></footer>
</body>
</html>
