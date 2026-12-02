<?php
require_once "config.php";
require_once "functions.php";
require_once "cycle_engine.php";

requireLogin();
$userId = (int) $_SESSION['user_id'];

$month = $_GET['month'] ?? date('Y-m');
if (!is_string($month) || !preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$monthDate = DateTimeImmutable::createFromFormat('!Y-m', $month);
if (!$monthDate || $monthDate->format('Y-m') !== $month) {
    $month = date('Y-m');
    $monthDate = DateTimeImmutable::createFromFormat('!Y-m', $month);
}

$firstDay = $monthDate->modify('first day of this month');
$lastDay = $monthDate->modify('last day of this month');
$monthStart = $firstDay->format('Y-m-d');
$monthEnd = $lastDay->format('Y-m-d');
$daysInMonth = (int) $lastDay->format('j');
$startingDay = (int) $firstDay->format('N') - 1;

$stmt = $conn->prepare(
    'SELECT start_date, end_date FROM periods WHERE user_id = ? ORDER BY start_date'
);
$stmt->execute([$userId]);
$periods = $stmt->fetchAll();
$estimate = herflowCycleEstimate($periods);

$recordedDays = [];
$predictedDays = [];
$fertileDays = [];
$lowerFertilityDays = [];
$symptomDays = [];

foreach ($periods as $period) {
    $start = new DateTimeImmutable($period['start_date']);
    $end = !empty($period['end_date']) ? new DateTimeImmutable($period['end_date']) : $start;
    $start = $start < $firstDay ? $firstDay : $start;
    $end = $end > $lastDay ? $lastDay : $end;
    for ($day = $start; $day <= $end; $day = $day->modify('+1 day')) {
        $recordedDays[$day->format('Y-m-d')] = true;
    }
}

if ($estimate['next_period_start'] && $estimate['next_period_start'] >= date('Y-m-d')) {
    $start = new DateTimeImmutable($estimate['next_period_start']);
    $end = $estimate['next_period_end']
        ? new DateTimeImmutable($estimate['next_period_end'])
        : $start;
    $start = $start < $firstDay ? $firstDay : $start;
    $end = $end > $lastDay ? $lastDay : $end;
    for ($day = $start; $day <= $end; $day = $day->modify('+1 day')) {
        $predictedDays[$day->format('Y-m-d')] = true;
    }
}

if ($estimate['fertile_window_start'] && $estimate['fertile_window_end']) {
    $start = new DateTimeImmutable($estimate['fertile_window_start']);
    $end = new DateTimeImmutable($estimate['fertile_window_end']);
    $start = $start < $firstDay ? $firstDay : $start;
    $end = $end > $lastDay ? $lastDay : $end;
    for ($day = $start; $day <= $end; $day = $day->modify('+1 day')) {
        $fertileDays[$day->format('Y-m-d')] = true;
    }
}

foreach ($estimate['lower_fertility_windows'] as $window) {
    $start = new DateTimeImmutable($window['start']);
    $end = new DateTimeImmutable($window['end']);
    $start = $start < $firstDay ? $firstDay : $start;
    $end = $end > $lastDay ? $lastDay : $end;
    for ($day = $start; $day <= $end; $day = $day->modify('+1 day')) {
        $lowerFertilityDays[$day->format('Y-m-d')] = true;
    }
}

$stmt = $conn->prepare(
    'SELECT symptom_date, symptom_name, mood
     FROM symptoms
     WHERE user_id = ? AND symptom_date BETWEEN ? AND ?
     ORDER BY symptom_date'
);
$stmt->execute([$userId, $monthStart, $monthEnd]);
foreach ($stmt->fetchAll() as $symptom) {
    $symptomDays[$symptom['symptom_date']][] = $symptom;
}

$monthNames = [
    1 => 'Januari', 'Februari', 'Machi', 'Aprili', 'Mei', 'Juni',
    'Julai', 'Agosti', 'Septemba', 'Oktoba', 'Novemba', 'Desemba'
];
$weekdays = ['Jumatatu', 'Jumanne', 'Jumatano', 'Alhamisi', 'Ijumaa', 'Jumamosi', 'Jumapili'];
$previousMonth = $monthDate->modify('-1 month')->format('Y-m');
$nextMonth = $monthDate->modify('+1 month')->format('Y-m');
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalenda Yangu - HERFLOW</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .calendar-wrapper { background:var(--white); padding:25px; border-radius:16px; border:1px solid var(--border); margin-top:25px; }
        .calendar-navigation { display:flex; justify-content:space-between; align-items:center; gap:15px; margin-bottom:25px; }
        .calendar-navigation h2 { color:var(--primary); text-align:center; }
        .calendar-navigation a { background:var(--primary); color:white; padding:10px 16px; border-radius:8px; }
        .calendar-grid { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); gap:8px; }
        .calendar-weekday { text-align:center; font-weight:bold; color:var(--text-light); padding:12px 2px; }
        .calendar-day { min-height:82px; border:1px solid var(--border); border-radius:10px; padding:8px; background:#FFF7FA; }
        .calendar-day.empty { background:transparent; border:0; }
        .calendar-day.today { box-shadow:inset 0 0 0 2px var(--secondary); }
        .calendar-day.recorded { background:#F5D5E4; border:2px solid var(--primary); }
        .calendar-day.predicted { background:#E9DDF5; border:2px dashed #8060A0; }
        .calendar-day.fertile { box-shadow:inset 0 0 0 2px #8060A0; }
        .calendar-day.ovulation { outline:3px solid #6E3B8E; outline-offset:-4px; }
        .calendar-day.lower-fertility { background:#F3EFF5; }
        .calendar-day.symptoms { border-bottom:4px solid #D98BAE; }
        .day-number { font-weight:bold; }
        .event-label { display:block; font-size:10px; line-height:1.2; margin-top:4px; overflow-wrap:anywhere; }
        .calendar-legend { display:flex; flex-wrap:wrap; gap:14px 22px; margin-top:22px; }
        .legend-item { display:flex; align-items:center; gap:8px; font-size:13px; }
        .legend-color { width:16px; height:16px; border-radius:4px; flex:none; }
        .legend-recorded { background:#F5D5E4; border:1px solid var(--primary); }
        .legend-predicted { background:#E9DDF5; border:1px dashed #8060A0; }
        .legend-fertile { background:white; border:2px solid #8060A0; }
        .legend-ovulation { background:white; outline:2px solid #6E3B8E; }
        .legend-lower { background:#F3EFF5; border:1px solid #C7BACB; }
        .legend-symptoms { background:white; border-bottom:4px solid #D98BAE; }
        .legend-today { background:white; border:2px solid var(--secondary); }
        @media(max-width:600px) {
            .calendar-wrapper { padding:12px; }
            .calendar-grid { gap:3px; }
            .calendar-day { min-height:60px; padding:4px; border-radius:6px; }
            .calendar-weekday { font-size:11px; }
            .event-label { font-size:8px; }
            .calendar-navigation h2 { font-size:17px; }
            .calendar-navigation a { padding:8px; font-size:12px; }
        }
    </style>
</head>
<body>
<header class="header"><div class="container">
    <a href="dashboard.php" class="logo">HERFLOW</a>
    <nav class="navbar" aria-label="Urambazaji mkuu">
        <a href="dashboard.php">Dashibodi</a><a href="log_period.php">Rekodi Hedhi</a>
        <a href="history.php">Historia</a><a href="insights.php">Uchambuzi</a>
        <a href="herflow_ai.php" class="nav-ai-link">HERFLOW AI</a>
        <?= logoutForm('logout.php'); ?>
    </nav>
</div></header>
<main class="container">
    <section class="hero">
        <h1>Kalenda Yangu</h1>
        <p>Rekodi, dalili na matukio yanayokadiriwa yana alama tofauti.</p>
    </section>
    <?php if (!$estimate['data_sufficient']): ?>
        <section class="alert alert-info" role="status">
            Historia haitoshi kukadiria tarehe zijazo. Kalenda inaonyesha rekodi halisi na dalili tu; endelea kurekodi tarehe za kuanza hedhi.
        </section>
    <?php endif; ?>

    <section class="calendar-wrapper" aria-label="Kalenda ya hedhi">
        <div class="calendar-navigation">
            <a href="?month=<?= clean($previousMonth); ?>" aria-label="Mwezi uliopita">&larr; Iliyopita</a>
            <h2><?= clean($monthNames[(int) $monthDate->format('n')]); ?> <?= clean($monthDate->format('Y')); ?></h2>
            <a href="?month=<?= clean($nextMonth); ?>" aria-label="Mwezi unaofuata">Unaofuata &rarr;</a>
        </div>
        <div class="calendar-grid">
            <?php foreach ($weekdays as $weekday): ?><div class="calendar-weekday"><?= clean($weekday); ?></div><?php endforeach; ?>
            <?php for ($index = 0; $index < $startingDay; $index++): ?><div class="calendar-day empty" aria-hidden="true"></div><?php endfor; ?>
            <?php for ($dayNumber = 1; $dayNumber <= $daysInMonth; $dayNumber++): ?>
                <?php
                $date = $month . '-' . str_pad((string) $dayNumber, 2, '0', STR_PAD_LEFT);
                $classes = ['calendar-day'];
                $labels = [];
                if (isset($recordedDays[$date])) { $classes[] = 'recorded'; $labels[] = 'Hedhi iliyorekodiwa'; }
                if (isset($predictedDays[$date])) { $classes[] = 'predicted'; $labels[] = 'Hedhi inayokadiriwa'; }
                if (isset($fertileDays[$date])) { $classes[] = 'fertile'; $labels[] = 'Dirisha la rutuba linalokadiriwa'; }
                if ($estimate['ovulation_date'] === $date) { $classes[] = 'ovulation'; $labels[] = 'Ovulation inayokadiriwa'; }
                if (isset($lowerFertilityDays[$date])) { $classes[] = 'lower-fertility'; $labels[] = 'Nje ya dirisha la rutuba linalokadiriwa; si siku salama'; }
                if (isset($symptomDays[$date])) { $classes[] = 'symptoms'; $labels[] = 'Dalili au hisia zimerekodiwa'; }
                if ($date === date('Y-m-d')) { $classes[] = 'today'; $labels[] = 'Leo'; }
                ?>
                <div class="<?= clean(implode(' ', $classes)); ?>" aria-label="<?= clean($date . (count($labels) ? ': ' . implode(', ', $labels) : '')); ?>">
                    <span class="day-number"><?= $dayNumber; ?></span>
                    <?php foreach ($labels as $label): ?>
                        <span class="event-label"><?= clean($label); ?></span>
                    <?php endforeach; ?>
                </div>
            <?php endfor; ?>
        </div>
        <div class="calendar-legend" aria-label="Maelezo ya alama za kalenda">
            <div class="legend-item"><span class="legend-color legend-recorded"></span>Hedhi iliyorekodiwa</div>
            <div class="legend-item"><span class="legend-color legend-predicted"></span>Hedhi inayokadiriwa</div>
            <div class="legend-item"><span class="legend-color legend-fertile"></span>Dirisha la rutuba linalokadiriwa</div>
            <div class="legend-item"><span class="legend-color legend-ovulation"></span>Ovulation inayokadiriwa</div>
            <div class="legend-item"><span class="legend-color legend-lower"></span>Nje ya dirisha linalokadiriwa — si siku salama</div>
            <div class="legend-item"><span class="legend-color legend-symptoms"></span>Dalili zimerekodiwa</div>
            <div class="legend-item"><span class="legend-color legend-today"></span>Leo</div>
        </div>
    </section>

    <section class="card health-note">
        <h2>Angalizo</h2>
        <p>Tarehe za ovulation, rutuba na hedhi ni makadirio tu na zinaweza kukosea, hasa mizunguko inapobadilika. Hesabu ya ovulation hukadiria takriban siku 14 kabla ya hedhi inayofuata, lakini ovulation haitokei kila mara siku hizo 14 kabla. Siku zilizo nje ya dirisha linalokadiriwa si siku salama zilizohakikishwa; usitumie kalenda hii kuzuia ujauzito.</p>
    </section>
</main>
<footer class="footer"><p>&copy; HERFLOW <?= date('Y'); ?>. Haki zote zimehifadhiwa.</p></footer>
</body>
</html>
