<?php
require_once "config.php";
require_once "functions.php";
require_once "validation.php";

requireLogin();
$userId = (int) $_SESSION['user_id'];
$allowedSymptoms = [
    'Maumivu ya tumbo', 'Maumivu ya kichwa', 'Uchovu', 'Maumivu ya mgongo',
    'Kuvimba tumbo', 'Maumivu ya matiti', 'Kichefuchefu', 'Chunusi',
    'Kukosa usingizi', 'Nyingine'
];
$allowedMoods = ['Furaha', 'Huzuni', 'Hasira', 'Wasiwasi', 'Utulivu', 'Kubadilika kwa hisia', 'Nyingine'];
$severityLabels = ['mild' => 'Kidogo', 'moderate' => 'Wastani', 'severe' => 'Kikali'];
$error = '';
$symptomId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$symptom = [
    'symptom_date' => date('Y-m-d'),
    'symptom_name' => '',
    'severity' => '',
    'mood' => '',
    'notes' => ''
];

if ($symptomId) {
    $stmt = $conn->prepare(
        'SELECT id, symptom_date, symptom_name, severity, mood, notes
         FROM symptoms WHERE id = ? AND user_id = ? LIMIT 1'
    );
    $stmt->execute([$symptomId, $userId]);
    $existing = $stmt->fetch();
    if (!$existing) {
        http_response_code(404);
        exit('Rekodi ya dalili haijapatikana.');
    }
    $symptom = $existing;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Ombi lako halijathibitishwa.');
    }

    $submittedId = filter_input(INPUT_POST, 'symptom_id', FILTER_VALIDATE_INT) ?: 0;
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        if (!$submittedId || ($submittedId > 0) !== (bool) $symptomId) {
            http_response_code(400);
            exit('Ombi la kufuta si sahihi.');
        }
        $stmt = $conn->prepare('DELETE FROM symptoms WHERE id = ? AND user_id = ?');
        $stmt->execute([$submittedId, $userId]);
        $_SESSION['success'] = $stmt->rowCount()
            ? 'Rekodi ya dalili imefutwa.'
            : 'Rekodi haijapatikana au tayari imefutwa.';
        header('Location: symptoms.php');
        exit;
    }

    $symptom = [
        'symptom_date' => trim(requestString($_POST, 'symptom_date')),
        'symptom_name' => trim(requestString($_POST, 'symptom_name')),
        'severity' => trim(requestString($_POST, 'severity')),
        'mood' => trim(requestString($_POST, 'mood')),
        'notes' => trim(requestString($_POST, 'notes'))
    ];
    $dateError = herflowValidatePastDate($symptom['symptom_date'], date('Y-m-d'));

    if ($action !== 'save' || ($submittedId > 0) !== (bool) $symptomId) {
        $error = 'Ombi la kuhifadhi si sahihi.';
    } elseif ($dateError !== null) {
        $error = $dateError;
    } elseif (!in_array($symptom['symptom_name'], $allowedSymptoms, true)) {
        $error = 'Tafadhali chagua dalili sahihi.';
    } elseif (!in_array($symptom['severity'], array_keys($severityLabels), true)) {
        $error = 'Tafadhali chagua kiwango cha dalili.';
    } elseif ($symptom['mood'] !== '' && !in_array($symptom['mood'], $allowedMoods, true)) {
        $error = 'Tafadhali chagua hali ya hisia sahihi.';
    } elseif (strlen($symptom['notes']) > 1000) {
        $error = 'Maelezo yasizidi herufi 1000.';
    } else {
        if ($submittedId > 0) {
            $stmt = $conn->prepare(
                'UPDATE symptoms SET symptom_date = ?, symptom_name = ?, severity = ?, mood = ?, notes = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([
                $symptom['symptom_date'],
                $symptom['symptom_name'],
                $symptom['severity'],
                $symptom['mood'] !== '' ? $symptom['mood'] : null,
                $symptom['notes'] !== '' ? $symptom['notes'] : null,
                $submittedId,
                $userId
            ]);
            $_SESSION['success'] = 'Rekodi ya dalili imesasishwa.';
        } else {
            $stmt = $conn->prepare(
                'INSERT INTO symptoms (user_id, symptom_date, symptom_name, severity, mood, notes)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $symptom['symptom_date'],
                $symptom['symptom_name'],
                $symptom['severity'],
                $symptom['mood'] !== '' ? $symptom['mood'] : null,
                $symptom['notes'] !== '' ? $symptom['notes'] : null
            ]);
            $_SESSION['success'] = 'Taarifa za dalili zimehifadhiwa.';
        }
        header('Location: symptoms.php');
        exit;
    }
}

$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);
$stmt = $conn->prepare(
    'SELECT id, symptom_date, symptom_name, severity, mood, notes
     FROM symptoms WHERE user_id = ? ORDER BY symptom_date DESC, id DESC LIMIT 200'
);
$stmt->execute([$userId]);
$symptoms = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dalili na Hisia - HERFLOW</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="header"><div class="container">
    <a href="dashboard.php" class="logo">HERFLOW</a>
    <nav class="navbar" aria-label="Urambazaji mkuu">
        <a href="dashboard.php">Dashibodi</a><a href="calendar.php">Kalenda</a>
        <a href="insights.php">Uchambuzi</a><a href="herflow_ai.php" class="nav-ai-link">HERFLOW AI</a><?= logoutForm('logout.php'); ?>
    </nav>
</div></header>
<main class="container">
    <section class="hero">
        <h1>Dalili na Hisia Zangu</h1>
        <p>Rekodi kilichotokea, tarehe na kiwango unachohisi.</p>
    </section>
    <?php if ($success): ?><div class="alert alert-success" role="status"><?= clean($success); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= clean($error); ?></div><?php endif; ?>

    <section class="form-container">
        <h2><?= $symptomId ? 'Hariri rekodi' : 'Rekodi dalili mpya'; ?></h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= clean(generateCSRFToken()); ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="symptom_id" value="<?= (int) ($symptomId ?: 0); ?>">
            <div class="form-group">
                <label for="symptom_date">Tarehe</label>
                <input type="date" id="symptom_date" name="symptom_date" max="<?= date('Y-m-d'); ?>" value="<?= clean($symptom['symptom_date']); ?>" required>
            </div>
            <div class="form-group">
                <label for="symptom_name">Dalili</label>
                <select id="symptom_name" name="symptom_name" required>
                    <option value="">-- Chagua dalili --</option>
                    <?php foreach ($allowedSymptoms as $item): ?>
                        <option value="<?= clean($item); ?>" <?= $symptom['symptom_name'] === $item ? 'selected' : ''; ?>><?= clean($item); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="severity">Kiwango</label>
                <select id="severity" name="severity" required>
                    <option value="">-- Chagua kiwango --</option>
                    <?php foreach ($severityLabels as $key => $label): ?>
                        <option value="<?= clean($key); ?>" <?= $symptom['severity'] === $key ? 'selected' : ''; ?>><?= clean($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="mood">Hisia (si lazima)</label>
                <select id="mood" name="mood">
                    <option value="">Sijaweka hisia</option>
                    <?php foreach ($allowedMoods as $item): ?>
                        <option value="<?= clean($item); ?>" <?= $symptom['mood'] === $item ? 'selected' : ''; ?>><?= clean($item); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="notes">Maelezo ya ziada (si lazima)</label>
                <textarea id="notes" name="notes" maxlength="1000"><?= clean($symptom['notes'] ?? ''); ?></textarea>
            </div>
            <button type="submit" class="btn">Hifadhi rekodi</button>
        </form>
    </section>

    <section class="card">
        <h2>Historia ya Dalili na Hisia</h2>
        <?php if ($symptoms): ?>
            <div class="record-list">
                <?php foreach ($symptoms as $item): ?>
                    <article class="card record-card">
                        <h3><?= clean($item['symptom_name']); ?> · <?= clean($item['symptom_date']); ?></h3>
                        <p>Kiwango: <?= clean($severityLabels[$item['severity']] ?? 'Haijawekwa'); ?></p>
                        <p>Hisia: <?= clean($item['mood'] ?: 'Haijawekwa'); ?></p>
                        <?php if ($item['notes']): ?><p><?= clean($item['notes']); ?></p><?php endif; ?>
                        <div class="action-links">
                            <a class="btn btn-outline" href="symptoms.php?edit=<?= (int) $item['id']; ?>">Hariri</a>
                            <form method="post" onsubmit="return confirm('Futa rekodi hii ya dalili?');">
                                <input type="hidden" name="csrf_token" value="<?= clean(generateCSRFToken()); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="symptom_id" value="<?= (int) $item['id']; ?>">
                                <button class="btn btn-danger" type="submit">Futa</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>Bado hujaweka rekodi ya dalili.</p>
        <?php endif; ?>
    </section>
    <section class="card health-note">
        <h2>Angalizo la afya</h2>
        <p>Rekodi hizi husaidia kukumbuka mabadiliko yako; hazitambui ugonjwa. Tafuta ushauri wa mtaalamu wa afya kuhusu dalili kali au zinazokutia wasiwasi.</p>
    </section>
</main>
<footer class="footer"><p>&copy; HERFLOW <?= date('Y'); ?>. Haki zote zimehifadhiwa.</p></footer>
</body>
</html>
