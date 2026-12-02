<?php

require_once "config.php";
require_once "functions.php";
require_once "cycle_engine.php";

requireLogin();

$stmt = $conn->prepare(
    "SELECT start_date, end_date
     FROM periods
     WHERE user_id = ?
     ORDER BY start_date ASC"
);
$stmt->execute([$_SESSION['user_id']]);
$periods = $stmt->fetchAll();
$estimate = herflowCycleEstimate($periods);
$months = [
    1 => 'Januari', 'Februari', 'Machi', 'Aprili', 'Mei', 'Juni',
    'Julai', 'Agosti', 'Septemba', 'Oktoba', 'Novemba', 'Desemba'
];

function formatSwahiliDate($date, $months)
{
    if (!$date) {
        return 'Haijakadiriwa';
    }

    $value = new DateTimeImmutable($date);
    return $value->format('j') . ' ' . $months[(int) $value->format('n')] . ' ' . $value->format('Y');
}

$cycleLength = $estimate['median_cycle_length'];
$variation = $estimate['cycle_variation_days'];
$irregular = $estimate['regularity'] === 'variable';

?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Makadirio ya Mzunguko - HERFLOW</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="header">
    <div class="container">
        <a href="dashboard.php" class="logo">HERFLOW</a>
        <nav class="navbar">
            <a href="dashboard.php">Dashibodi</a>
            <a href="calendar.php">Kalenda</a>
            <a href="log_period.php">Rekodi Hedhi</a>
            <a href="herflow_ai.php" class="nav-ai-link">HERFLOW AI</a>
            <?= logoutForm('logout.php'); ?>
        </nav>
    </div>
</header>

<main class="container">
    <section class="hero">
        <h1>Makadirio ya Mzunguko Wako</h1>
        <p>Makadirio hutumia hadi vipindi sita vya hivi karibuni ulivyorekodi.</p>
    </section>

    <?php if (!$estimate['data_sufficient']): ?>
        <section class="card">
            <h2>Historia Haitoshi kwa Makadirio ya Hedhi</h2>
            <p>Rekodi angalau tarehe tatu za kuanza hedhi ili HERFLOW iweze kutumia vipindi viwili vilivyokamilika kukadiria tarehe inayofuata.</p>
            <p>Siku ya sasa ya mzunguko inaweza kuonyeshwa ikiwa tayari una rekodi moja.</p>
            <a href="log_period.php" class="btn">Rekodi Hedhi</a>
        </section>
    <?php else: ?>
        <?php if (in_array('predicted_period_date_passed', $estimate['warnings'], true)): ?>
            <section class="alert alert-info" role="status">
                Tarehe iliyokadiriwa tayari imepita. Huenda rekodi haijasasishwa; ongeza hedhi mpya ikiwa imeanza ili makadirio yaweze kusasishwa.
            </section>
        <?php endif; ?>
        <section class="dashboard-grid">
            <article class="dashboard-card">
                <h2>Siku ya Mzunguko</h2>
                <p class="value"><?= $estimate['cycle_day'] !== null ? clean($estimate['cycle_day']) : 'Haijapatikana'; ?></p>
                <p>Hesabu inaanza siku ya kwanza ya hedhi uliyorekodi.</p>
            </article>
            <article class="dashboard-card">
                <h2>Hedhi Inayofuata</h2>
                <p class="value"><?= clean(formatSwahiliDate($estimate['next_period_start'], $months)); ?></p>
                <p>Makadirio ya mwanzo wa hedhi ijayo; tarehe inaweza kutofautiana.</p>
            </article>
            <article class="dashboard-card">
                <h2>Urefu wa Mzunguko</h2>
                <p class="value"><?= clean($cycleLength); ?> siku</p>
                <p>Wastani wa kati (median) wa vipindi <?= count($estimate['cycle_lengths']); ?> vya karibuni.</p>
            </article>
            <article class="dashboard-card">
                <h2>Hedhi Inakadiriwa Kuisha</h2>
                <p class="value"><?= clean(formatSwahiliDate($estimate['next_period_end'], $months)); ?></p>
                <p><?= $estimate['next_period_end'] ? 'Imekadiriwa kwa wastani wa muda wa hedhi zako zilizokamilika.' : 'Rekodi tarehe za kumaliza hedhi ili HERFLOW ikadirie muda wake.'; ?></p>
            </article>
            <article class="dashboard-card">
                <h2>Mabadiliko ya Mizunguko</h2>
                <p class="value"><?= $variation !== null ? clean($variation) . ' siku' : 'Data haitoshi'; ?></p>
                <p><?= $irregular ? 'Vipindi vilivyorekodiwa vinatofautiana; makadirio ya rutuba hayajaonyeshwa.' : 'Hii ni tofauti ya vipindi vilivyo kwenye rekodi zako, si tathmini ya kitabibu.'; ?></p>
            </article>
        </section>

        <?php if ($estimate['ovulation_date']): ?>
            <section class="dashboard-grid">
                <article class="dashboard-card">
                    <h2>Ovulation Inayokadiriwa</h2>
                    <p class="value"><?= clean(formatSwahiliDate($estimate['ovulation_date'], $months)); ?></p>
                    <p>Makadirio ya kalenda pekee; ovulation inaweza kutokea wakati tofauti.</p>
                </article>
                <article class="dashboard-card">
                    <h2>Dirisha la Rutuba Linalokadiriwa</h2>
                    <p class="value"><?= clean(formatSwahiliDate($estimate['fertile_window_start'], $months)); ?> – <?= clean(formatSwahiliDate($estimate['fertile_window_end'], $months)); ?></p>
                    <p>Makadirio haya yanaweza kukosea hata kwa mizunguko inayoonekana kuwa thabiti.</p>
                </article>
            </section>

            <?php if ($estimate['lower_fertility_windows']): ?>
                <section class="card">
                    <h2>Siku Zinazokadiriwa Kuwa Nje ya Dirisha la Rutuba</h2>
                    <?php foreach ($estimate['lower_fertility_windows'] as $window): ?>
                        <p><?= clean(formatSwahiliDate($window['start'], $months)); ?> – <?= clean(formatSwahiliDate($window['end'], $months)); ?></p>
                    <?php endforeach; ?>
                    <p><strong>Siku hizi si salama zilizohakikishwa.</strong> Usitumie makadirio haya kuzuia ujauzito.</p>
                </section>
            <?php endif; ?>
        <?php else: ?>
            <section class="card">
                <h2>Makadirio ya Ovulation na Rutuba Hayapatikani</h2>
                <p>Historia haitoshi au mizunguko yako ya karibuni inatofautiana sana kutoa makadirio haya kwa uwajibikaji. Endelea kurekodi; HERFLOW haitatoa siku “salama”.</p>
            </section>
        <?php endif; ?>

        <section class="card">
            <h2>Mwanzo wa Mizunguko Inayokadiriwa</h2>
            <ul>
                <?php foreach ($estimate['next_cycle_starts'] as $cycleStart): ?>
                    <li><?= clean(formatSwahiliDate($cycleStart, $months)); ?> — makadirio tu</li>
                <?php endforeach; ?>
            </ul>
            <p>Makadirio haya hutumia median ya vipindi vilivyorekodiwa, si uthibitisho wa tarehe zijazo.</p>
        </section>
    <?php endif; ?>

    <section class="card health-note">
        <h2>Angalizo Muhimu la Kiafya</h2>
        <p>HERFLOW ni mfumo wa kufuatilia na kukadiria, si chombo cha uchunguzi au njia ya uzazi wa mpango. Muda wa ovulation hubadilika kati ya watu na mizunguko; hesabu ya kalenda haiwezi kuthibitisha kama mtu anaweza au hawezi kupata ujauzito.</p>
        <p>Makadirio ya ovulation hutumia hesabu ya kalenda inayokadiria ovulation takriban siku 14 kabla ya hedhi inayofuata; ovulation haitokei kila mara siku hizo 14 kabla.</p>
        <p>Wasiliana na mtaalamu wa afya ikiwa una wasiwasi kuhusu mabadiliko makubwa, dalili kali au mzunguko wako.</p>
    </section>
</main>
<footer class="footer"><p>&copy; HERFLOW <?= date('Y'); ?>. Haki zote zimehifadhiwa.</p></footer>
</body>
</html>
