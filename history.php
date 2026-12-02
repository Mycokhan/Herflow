<?php
require_once "config.php";
require_once "functions.php";

requireLogin();
$userId = (int) $_SESSION['user_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Ombi lako halijathibitishwa.');
    }

    $periodId = filter_input(INPUT_POST, 'period_id', FILTER_VALIDATE_INT);
    if (!$periodId || ($_POST['action'] ?? '') !== 'delete') {
        http_response_code(400);
        exit('Ombi la kufuta rekodi si sahihi.');
    }

    $stmt = $conn->prepare('DELETE FROM periods WHERE id = ? AND user_id = ?');
    $stmt->execute([$periodId, $userId]);
    $_SESSION['success'] = $stmt->rowCount()
        ? 'Rekodi ya hedhi imefutwa.'
        : 'Rekodi haijapatikana au tayari imefutwa.';
    header('Location: history.php');
    exit;
}

$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);
$stmt = $conn->prepare(
    'SELECT id, start_date, end_date, notes
     FROM periods WHERE user_id = ? ORDER BY start_date DESC, id DESC'
);
$stmt->execute([$userId]);
$periods = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historia ya Hedhi - HERFLOW</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="header"><div class="container">
    <a href="dashboard.php" class="logo">HERFLOW</a>
    <nav class="navbar" aria-label="Urambazaji mkuu">
        <a href="dashboard.php">Dashibodi</a><a href="log_period.php">Rekodi Hedhi</a>
        <a href="calendar.php">Kalenda</a><a href="herflow_ai.php" class="nav-ai-link">HERFLOW AI</a><?= logoutForm('logout.php'); ?>
    </nav>
</div></header>
<main class="container">
    <section class="hero">
        <h1>Historia Yangu ya Hedhi</h1>
        <p>Rekodi hizi zinaonekana kwako tu.</p>
        <a href="log_period.php" class="btn">Rekodi hedhi mpya</a>
    </section>
    <?php if ($success): ?><div class="alert alert-success" role="status"><?= clean($success); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= clean($error); ?></div><?php endif; ?>
    <?php if ($periods): ?>
        <div class="record-list">
            <?php foreach ($periods as $period): ?>
                <article class="card record-card">
                    <h2><?= clean($period['start_date']); ?> – <?= clean($period['end_date'] ?: 'Bado haijawekwa'); ?></h2>
                    <p><?= clean($period['notes'] ?: 'Hakuna maelezo.'); ?></p>
                    <div class="action-links">
                        <a class="btn btn-outline" href="log_period.php?edit=<?= (int) $period['id']; ?>">Hariri</a>
                        <form method="post" action="history.php" onsubmit="return confirm('Futa rekodi hii ya hedhi?');">
                            <input type="hidden" name="csrf_token" value="<?= clean(generateCSRFToken()); ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="period_id" value="<?= (int) $period['id']; ?>">
                            <button type="submit" class="btn btn-danger">Futa</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <section class="card"><p>Bado hujahifadhi rekodi ya hedhi.</p><a class="btn" href="log_period.php">Rekodi hedhi</a></section>
    <?php endif; ?>
</main>
<footer class="footer"><p>&copy; HERFLOW <?= date('Y'); ?>. Haki zote zimehifadhiwa.</p></footer>
</body>
</html>
