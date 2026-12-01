<?php
require_once "config.php";
require_once "functions.php";
require_once "cycle_engine.php";

requireLogin();

$userId = (int) $_SESSION['user_id'];
$fullname = $_SESSION['fullname'] ?? 'Mtumiaji';

$stmt = $conn->prepare(
    "SELECT start_date, end_date
     FROM periods
     WHERE user_id = ?
     ORDER BY start_date ASC"
);
$stmt->execute([$userId]);
$periods = $stmt->fetchAll();
$estimate = herflowCycleEstimate($periods);

$settingsStmt = $conn->prepare(
    "SELECT reminder_enabled, reminder_days_before
     FROM user_settings
     WHERE user_id = ?
     LIMIT 1"
);
$settingsStmt->execute([$userId]);
$settings = $settingsStmt->fetch() ?: [
    'reminder_enabled' => 0,
    'reminder_days_before' => 2
];

if ($settings['reminder_enabled'] && $estimate['next_period_start']) {
    $today = new DateTimeImmutable('today');
    $nextStart = new DateTimeImmutable($estimate['next_period_start']);
    $daysRemaining = (int) $today->diff($nextStart)->format('%r%a');
    $daysBefore = max(0, min(14, (int) $settings['reminder_days_before']));

    if ($daysRemaining >= 0 && $daysRemaining <= $daysBefore) {
        $reminderTitle = 'Kikumbusho cha hedhi inayokadiriwa';
        $reminderMessage = 'Hedhi inaweza kuanza karibu na ' . $estimate['next_period_start'] .
            '. Hili ni kadirio tu, si tarehe iliyothibitishwa.';
        $check = $conn->prepare(
            "SELECT id FROM notifications
             WHERE user_id = ? AND title = ? AND message = ?
             LIMIT 1"
        );
        $check->execute([$userId, $reminderTitle, $reminderMessage]);

        if (!$check->fetch()) {
            $insert = $conn->prepare(
                "INSERT INTO notifications (user_id, title, message, notification_date)
                 VALUES (?, ?, ?, NOW())"
            );
            $insert->execute([$userId, $reminderTitle, $reminderMessage]);
        }
    }
}

$stmt = $conn->prepare(
    "SELECT id, title, message, created_at, is_read
     FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC
     LIMIT 4"
);
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

$stmt = $conn->prepare(
    "SELECT symptom_date, symptom_name, severity, mood
     FROM symptoms
     WHERE user_id = ?
     ORDER BY symptom_date DESC, id DESC
     LIMIT 4"
);
$stmt->execute([$userId]);
$recentSymptoms = $stmt->fetchAll();

$stmt = $conn->prepare(
    "SELECT setting_value FROM system_settings
     WHERE setting_key = 'site_notice' LIMIT 1"
);
$stmt->execute();
$siteNotice = (string) ($stmt->fetchColumn() ?: '');

?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashibodi - HERFLOW</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="header">
    <div class="container">
        <a href="dashboard.php" class="logo">HERFLOW</a>
        <nav class="navbar" aria-label="Urambazaji mkuu">
            <a href="dashboard.php" aria-current="page">Dashibodi</a>
            <a href="profile.php">Wasifu na faragha</a>
            <a href="notifications.php">Arifa</a>
            <a href="announcements.php">Matangazo</a>
            <?= logoutForm('logout.php'); ?>
        </nav>
    </div>
</header>

<main class="container">
    <section class="hero">
        <h1>Habari, <?= clean($fullname); ?>!</h1>
        <p>Rekodi zako ni za faragha. Makadirio hutumia historia yako tu.</p>
    </section>

    <?php if ($siteNotice !== ''): ?>
        <section class="alert alert-info" role="status"><?= nl2br(clean($siteNotice)); ?></section>
    <?php endif; ?>

    <section class="dashboard-grid" aria-label="Muhtasari wa mzunguko">
        <article class="dashboard-card">
            <h2>Siku ya Mzunguko</h2>
            <p class="value"><?= $estimate['cycle_day'] !== null ? clean($estimate['cycle_day']) : 'Haijapatikana'; ?></p>
            <p><?= $estimate['cycle_day'] !== null ? 'Tangu siku ya kwanza ya hedhi uliyorekodi.' : 'Rekodi hedhi ili kuanza kufuatilia.'; ?></p>
        </article>
        <article class="dashboard-card">
            <h2>Hedhi Inayofuata</h2>
            <p class="value"><?= $estimate['next_period_start'] ? clean($estimate['next_period_start']) : 'Data haitoshi'; ?></p>
            <p><?= $estimate['next_period_start'] ? 'Tarehe hii ni makadirio tu.' : 'Rekodi tarehe tatu za kuanza hedhi kwa makadirio ya awali.'; ?></p>
        </article>
        <article class="dashboard-card">
            <h2>Urefu wa Mzunguko</h2>
            <p class="value"><?= $estimate['median_cycle_length'] !== null ? clean($estimate['median_cycle_length']) . ' siku' : 'Haijapatikana'; ?></p>
            <p>Median ya vipindi vilivyorekodiwa hivi karibuni.</p>
        </article>
        <article class="dashboard-card">
            <h2>Ovulation Inayokadiriwa</h2>
            <p class="value"><?= $estimate['ovulation_date'] ? clean($estimate['ovulation_date']) : 'Haijakadiriwa'; ?></p>
            <p>Makadirio ya kalenda si uthibitisho wa ovulation.</p>
        </article>
        <article class="dashboard-card">
            <h2>Dirisha la Rutuba</h2>
            <p class="value">
                <?= $estimate['fertile_window_start']
                    ? clean($estimate['fertile_window_start']) . ' – ' . clean($estimate['fertile_window_end'])
                    : 'Haijakadiriwa'; ?>
            </p>
            <p>Hakuna siku inayohakikishiwa kuwa salama dhidi ya ujauzito.</p>
        </article>
    </section>
    <?php if (in_array('predicted_period_date_passed', $estimate['warnings'], true)): ?>
        <section class="alert alert-info" role="status">
            Tarehe iliyokadiriwa imepita; sasisha rekodi zako ikiwa hedhi mpya imeanza.
        </section>
    <?php endif; ?>

    <section class="dashboard-grid">
        <article class="card">
            <h2>Njia za mkato</h2>
            <div class="action-links">
                <a class="btn" href="log_period.php">Rekodi hedhi</a>
                <a class="btn" href="symptoms.php">Rekodi dalili</a>
                <a class="btn btn-outline" href="calendar.php">Fungua kalenda</a>
                <a class="btn btn-outline" href="predictions.php">Angalia makadirio</a>
                <a class="btn btn-outline" href="insights.php">Uchambuzi wa historia</a>
            </div>
        </article>
        <article class="card">
            <h2>Arifa za hivi karibuni</h2>
            <?php if ($notifications): ?>
                <ul class="simple-list">
                    <?php foreach ($notifications as $notification): ?>
                        <li>
                            <strong><?= clean($notification['title']); ?></strong>
                            <p><?= clean($notification['message']); ?></p>
                            <small><?= clean($notification['created_at']); ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="notifications.php">Tazama arifa zote</a>
            <?php else: ?>
                <p>Hakuna arifa mpya. Washa vikumbusho kwenye wasifu ukitaka.</p>
            <?php endif; ?>
        </article>
    </section>

    <section class="dashboard-grid">
        <article class="card">
            <h2>Dalili za hivi karibuni</h2>
            <?php if ($recentSymptoms): ?>
                <ul class="simple-list">
                    <?php foreach ($recentSymptoms as $symptom): ?>
                        <li>
                            <strong><?= clean($symptom['symptom_name']); ?></strong>
                            <span><?= clean($symptom['symptom_date']); ?> · <?= clean($symptom['mood'] ?: 'Hisia haijawekwa'); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>Bado hujaweka dalili au hisia.</p>
            <?php endif; ?>
            <a href="symptoms.php">Fungua kumbukumbu za dalili</a>
        </article>
        <article class="card">
            <h2>Elimu na faragha</h2>
            <p>Jifunze kuhusu afya ya hedhi na udhibiti taarifa zako binafsi.</p>
            <div class="action-links">
                <a href="health_center.php" class="btn btn-outline">Kituo cha elimu</a>
                <a href="profile.php" class="btn btn-outline">Wasifu na faragha</a>
            </div>
        </article>
    </section>

    <section class="card health-note">
        <h2>Angalizo la afya</h2>
        <p>HERFLOW hutoa makadirio tu, si utambuzi wa kitabibu wala njia ya kuzuia mimba. Hesabu ya ovulation hutumia takriban siku 14 kabla ya hedhi inayofuata, lakini ovulation haitokei kila mara siku hizo 14 kabla. Usitumie tarehe zilizokadiriwa kuamua siku salama za kufanya ngono bila kinga. Wasiliana na mtaalamu wa afya ikiwa una wasiwasi au dalili kali.</p>
    </section>
</main>
<footer class="footer"><p>&copy; HERFLOW <?= date('Y'); ?>. Haki zote zimehifadhiwa.</p></footer>
</body>
</html>
