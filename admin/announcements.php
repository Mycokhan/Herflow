<?php
require_once "../config.php";
require_once "../functions.php";
require_once "navigation.php";

requireAdmin();
$adminId = (int) $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Ombi lako halijathibitishwa.');
    }

    $action = requestString($_POST, 'action');
    $title = trim(requestString($_POST, 'title'));
    $content = trim(requestString($_POST, 'content'));
    $status = requestString($_POST, 'status', 'draft');
    $announcementId = filter_input(INPUT_POST, 'announcement_id', FILTER_VALIDATE_INT) ?: 0;

    if ($action === 'delete') {
        if (!$announcementId) {
            http_response_code(400);
            exit('Tangazo halijachaguliwa.');
        }
        $stmt = $conn->prepare('DELETE FROM announcements WHERE id = ?');
        $stmt->execute([$announcementId]);
        $log = $conn->prepare(
            "INSERT INTO system_logs (user_id, action, description)
             VALUES (?, 'announcement_deleted', NULL)"
        );
        $log->execute([$adminId]);
        $success = $stmt->rowCount() ? 'Tangazo limefutwa.' : 'Tangazo halijapatikana.';
    } elseif (!in_array($action, ['create', 'update'], true)
        || strlen($title) < 3 || strlen($title) > 150
        || $content === '' || strlen($content) > 10000
        || !in_array($status, ['draft', 'published'], true)
    ) {
        $error = 'Tafadhali kagua kichwa, maudhui na hali ya tangazo.';
    } elseif ($action === 'update' && !$announcementId) {
        $error = 'Tangazo la kuhariri halijachaguliwa.';
    } else {
        $publishedAt = $status === 'published' ? date('Y-m-d H:i:s') : null;
        if ($action === 'create') {
            $stmt = $conn->prepare(
                'INSERT INTO announcements (title, content, status, created_by, published_at)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$title, $content, $status, $adminId, $publishedAt]);
            $log = $conn->prepare(
                "INSERT INTO system_logs (user_id, action, description)
                 VALUES (?, 'announcement_created', NULL)"
            );
            $log->execute([$adminId]);
            $success = 'Tangazo limehifadhiwa.';
        } else {
            $stmt = $conn->prepare(
                'UPDATE announcements SET title = ?, content = ?, status = ?,
                    published_at = ?, created_by = ?
                 WHERE id = ?'
            );
            $stmt->execute([$title, $content, $status, $publishedAt, $adminId, $announcementId]);
            $log = $conn->prepare(
                "INSERT INTO system_logs (user_id, action, description)
                 VALUES (?, 'announcement_updated', NULL)"
            );
            $log->execute([$adminId]);
            $success = $stmt->rowCount() ? 'Tangazo limesasishwa.' : 'Hakuna mabadiliko yaliyofanywa.';
        }
    }
}

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$edit = ['id' => 0, 'title' => '', 'content' => '', 'status' => 'draft'];
if ($editId) {
    $stmt = $conn->prepare('SELECT id, title, content, status FROM announcements WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $row = $stmt->fetch();
    if ($row) {
        $edit = $row;
    } else {
        $error = 'Tangazo halijapatikana.';
    }
}
$stmt = $conn->query(
    'SELECT id, title, status, created_at, published_at
     FROM announcements ORDER BY created_at DESC LIMIT 200'
);
$announcements = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Matangazo - HERFLOW</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<header class="header"><div class="container">
    <a class="logo" href="index.php">HERFLOW <span>Admin</span></a>
    <?php renderAdminNavigation('announcements'); ?>
</div></header>
<main class="container">
    <section class="hero"><h1>Usimamizi wa Matangazo</h1><p>Matangazo yaliyochapishwa yanaonekana kwa watumiaji walioingia.</p></section>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= clean($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success" role="status"><?= clean($success); ?></div><?php endif; ?>
    <section class="form-container wide-form">
        <h2><?= $edit['id'] ? 'Hariri tangazo' : 'Ongeza tangazo'; ?></h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= clean(generateCSRFToken()); ?>">
            <input type="hidden" name="action" value="<?= $edit['id'] ? 'update' : 'create'; ?>">
            <input type="hidden" name="announcement_id" value="<?= (int) $edit['id']; ?>">
            <div class="form-group"><label for="title">Kichwa</label><input id="title" name="title" maxlength="150" required value="<?= clean($edit['title']); ?>"></div>
            <div class="form-group"><label for="content">Maudhui</label><textarea id="content" name="content" maxlength="10000" required><?= clean($edit['content']); ?></textarea></div>
            <div class="form-group"><label for="status">Hali</label>
                <select id="status" name="status">
                    <option value="draft" <?= $edit['status'] === 'draft' ? 'selected' : ''; ?>>Rasimu</option>
                    <option value="published" <?= $edit['status'] === 'published' ? 'selected' : ''; ?>>Chapisha</option>
                </select>
            </div>
            <button type="submit" class="btn">Hifadhi tangazo</button>
            <?php if ($edit['id']): ?><a href="announcements.php" class="btn btn-outline">Acha kuhariri</a><?php endif; ?>
        </form>
    </section>
    <section class="card">
        <h2>Matangazo Yaliyohifadhiwa</h2>
        <?php if ($announcements): ?>
            <div class="record-list">
                <?php foreach ($announcements as $item): ?>
                    <article class="card record-card">
                        <h3><?= clean($item['title']); ?></h3>
                        <p>Hali: <?= $item['status'] === 'published' ? 'Yamechapishwa' : 'Rasimu'; ?></p>
                        <p>Yameundwa: <?= clean($item['created_at']); ?></p>
                        <div class="action-links">
                            <a class="btn btn-outline" href="announcements.php?edit=<?= (int) $item['id']; ?>">Hariri</a>
                            <form method="post" onsubmit="return confirm('Futa tangazo hili?');">
                                <input type="hidden" name="csrf_token" value="<?= clean(generateCSRFToken()); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="announcement_id" value="<?= (int) $item['id']; ?>">
                                <button class="btn btn-danger" type="submit">Futa</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?><p>Hakuna matangazo yaliyohifadhiwa.</p><?php endif; ?>
    </section>
</main>
<footer class="footer"><p>&copy; HERFLOW <?= date('Y'); ?>.</p></footer>
</body>
</html>
