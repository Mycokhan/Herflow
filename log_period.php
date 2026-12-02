<?php
require_once "config.php";
require_once "functions.php";
require_once "validation.php";

requireLogin();
$userId = (int) $_SESSION['user_id'];
$error = '';
$success = '';
$periodId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$period = ['start_date' => '', 'end_date' => '', 'notes' => ''];

if ($periodId) {
    $stmt = $conn->prepare('SELECT id, start_date, end_date, notes FROM periods WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$periodId, $userId]);
    $existing = $stmt->fetch();
    if (!$existing) {
        http_response_code(404);
        exit('Rekodi ya hedhi haijapatikana.');
    }
    $period = $existing;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedId = filter_input(INPUT_POST, 'period_id', FILTER_VALIDATE_INT) ?: 0;
    $action = $_POST['action'] ?? 'save';
    $period['start_date'] = trim(requestString($_POST, 'start_date'));
    $period['end_date'] = trim(requestString($_POST, 'end_date'));
    $period['notes'] = trim(requestString($_POST, 'notes'));

    $dateError = herflowValidatePeriodDates(
        $period['start_date'],
        $period['end_date'],
        date('Y-m-d')
    );

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Ombi lako halijathibitishwa. Tafadhali jaribu tena.';
    } elseif ($dateError !== null) {
        $error = $dateError;
    } elseif (strlen($period['notes']) > 2000) {
        $error = 'Maelezo yasizidi herufi 2000.';
    } elseif ($action !== 'save' || ($submittedId > 0) !== (bool) $periodId) {
        $error = 'Ombi la kuhifadhi rekodi si sahihi.';
    } else {
        $overlapSql = 'SELECT id FROM periods
                       WHERE user_id = ?
                         AND start_date <= ?
                         AND (end_date IS NULL OR end_date >= ?)';
        $overlapParams = [
            $userId,
            $period['end_date'] !== '' ? $period['end_date'] : '9999-12-31',
            $period['start_date']
        ];
        if ($submittedId > 0) {
            $overlapSql .= ' AND id <> ?';
            $overlapParams[] = $submittedId;
        }
        $overlapSql .= ' LIMIT 1';
        $check = $conn->prepare($overlapSql);
        $check->execute($overlapParams);

        if ($check->fetch()) {
            $error = 'Tarehe hizi zinagongana na rekodi nyingine ya hedhi.';
        } elseif ($submittedId > 0) {
            $stmt = $conn->prepare(
                'UPDATE periods SET start_date = ?, end_date = ?, notes = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([
                $period['start_date'],
                $period['end_date'] !== '' ? $period['end_date'] : null,
                $period['notes'] !== '' ? $period['notes'] : null,
                $submittedId,
                $userId
            ]);
            $_SESSION['success'] = 'Rekodi ya hedhi imesasishwa.';
            header('Location: history.php');
            exit;
        } else {
            $stmt = $conn->prepare(
                'INSERT INTO periods (user_id, start_date, end_date, notes) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $period['start_date'],
                $period['end_date'] !== '' ? $period['end_date'] : null,
                $period['notes'] !== '' ? $period['notes'] : null
            ]);
            $_SESSION['success'] = 'Taarifa za hedhi zimehifadhiwa.';
            header('Location: history.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $periodId ? 'Hariri' : 'Rekodi'; ?> Hedhi - HERFLOW</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="header"><div class="container">
    <a href="dashboard.php" class="logo">HERFLOW</a>
    <nav class="navbar" aria-label="Urambazaji mkuu">
        <a href="dashboard.php">Dashibodi</a><a href="history.php">Historia</a><a href="calendar.php">Kalenda</a>
        <a href="herflow_ai.php" class="nav-ai-link">HERFLOW AI</a>
        <?= logoutForm('logout.php'); ?>
    </nav>
</div></header>
<main class="container">
    <section class="form-container">
        <h1><?= $periodId ? 'Hariri Rekodi ya Hedhi' : 'Rekodi Hedhi Yako'; ?></h1>
        <p>Rekodi tarehe halisi ulizokumbuka; unaweza kuacha tarehe ya mwisho wazi hadi hedhi iishe.</p>
        <?php if ($error): ?><div class="alert alert-error" role="alert"><?= clean($error); ?></div><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= clean(generateCSRFToken()); ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="period_id" value="<?= (int) ($periodId ?: 0); ?>">
            <div class="form-group">
                <label for="start_date">Tarehe ya kuanza</label>
                <input type="date" id="start_date" name="start_date" max="<?= date('Y-m-d'); ?>" value="<?= clean($period['start_date']); ?>" required>
            </div>
            <div class="form-group">
                <label for="end_date">Tarehe ya kumaliza (si lazima)</label>
                <input type="date" id="end_date" name="end_date" max="<?= date('Y-m-d'); ?>" value="<?= clean($period['end_date'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="notes">Maelezo (si lazima)</label>
                <textarea id="notes" name="notes" maxlength="2000"><?= clean($period['notes'] ?? ''); ?></textarea>
            </div>
            <button type="submit" class="btn"><?= $periodId ? 'Hifadhi mabadiliko' : 'Hifadhi hedhi'; ?></button>
        </form>
        <p><a href="history.php">Rudi kwenye historia</a></p>
    </section>
</main>
<footer class="footer"><p>&copy; HERFLOW <?= date('Y'); ?>. Haki zote zimehifadhiwa.</p></footer>
</body>
</html>
