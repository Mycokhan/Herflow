<?php
require_once "config.php";
require_once "functions.php";
require_once "cycle_engine.php";

requireLogin();
$userId = (int) $_SESSION['user_id'];

$stmt = $conn->prepare(
    'SELECT start_date, end_date FROM periods WHERE user_id = ? ORDER BY start_date'
);
$stmt->execute([$userId]);
$periods = $stmt->fetchAll();
$estimate = herflowCycleEstimate($periods);

$lengths = $estimate['cycle_lengths'];
$cycleTrend = null;
if (count($lengths) >= 4) {
    $previous = array_slice($lengths, 0, -3);
    $recent = array_slice($lengths, -3);
    $previousMedian = herflowMedian($previous);
    $recentMedian = herflowMedian($recent);
    $cycleTrend = round($recentMedian - $previousMedian, 1);
}

$durations = [];
foreach ($periods as $period) {
    if ($period['end_date']) {
        $start = new DateTimeImmutable($period['start_date']);
        $end = new DateTimeImmutable($period['end_date']);
        if ($end >= $start) {
            $durations[] = (int) $start->diff($end)->days + 1;
        }
    }
}
$durationTrend = null;
if (count($durations) >= 4) {
    $durationTrend = round(
        herflowMedian(array_slice($durations, -3)) -
        herflowMedian(array_slice($durations, 0, -3)),
        1
    );
}

$stmt = $conn->prepare(
    'SELECT symptom_name, COUNT(*) AS entry_count
     FROM symptoms
     WHERE user_id = ? AND symptom_date >= DATE_SUB(CURDATE(), INTERVAL 180 DAY)
     GROUP BY symptom_name ORDER BY entry_count DESC, symptom_name LIMIT 8'
);
$stmt->execute([$userId]);
$symptomCounts = $stmt->fetchAll();

$stmt = $conn->prepare(
    'SELECT mood, COUNT(*) AS entry_count
     FROM symptoms
     WHERE user_id = ? AND mood IS NOT NULL AND mood <> ""
       AND symptom_date >= DATE_SUB(CURDATE(), INTERVAL 180 DAY)
     GROUP BY mood ORDER BY entry_count DESC, mood LIMIT 8'
);
$stmt->execute([$userId]);
$moodCounts = $stmt->fetchAll();

$stmt = $conn->prepare(
    'SELECT symptom_date, symptom_name FROM symptoms
     WHERE user_id = ? AND symptom_date >= DATE_SUB(CURDATE(), INTERVAL 365 DAY)
     ORDER BY symptom_date'
);
$stmt->execute([$userId]);
$symptoms = $stmt->fetchAll();
$periodStarts = array_map(
    function ($period) {
        return new DateTimeImmutable($period['start_date']);
    },
    $periods
);
$aroundPeriodStart = [];
foreach ($symptoms as $symptom) {
    $symptomDate = new DateTimeImmutable($symptom['symptom_date']);
    $closestDifference = null;
    foreach ($periodStarts as $periodStart) {
        $difference = (int) $periodStart->diff($symptomDate)->format('%r%a');
        if ($closestDifference === null || abs($difference) < abs($closestDifference)) {
            $closestDifference = $difference;
        }
    }
    if ($closestDifference !== null && $closestDifference >= -5 && $closestDifference <= 5) {
        $aroundPeriodStart[$symptom['symptom_name']] =
            ($aroundPeriodStart[$symptom['symptom_name']] ?? 0) + 1;
    }
}
arsort($aroundPeriodStart);

$chartRows = [];
$chartPoints = [];
if ($lengths) {
    $plotWidth = 710;
    $plotHeight = 175;
    $plotTop = 24;
    $plotLeft = 52;
    $minimum = min($lengths);
    $maximum = max($lengths);
    if ($minimum === $maximum) {
        $minimum -= 2;
        $maximum += 2;
    }
    $cycleLengthStartDates = $estimate['cycle_length_start_dates'];
    foreach ($lengths as $index => $length) {
        $x = $plotLeft + (count($lengths) === 1
            ? $plotWidth / 2
            : ($plotWidth * $index / (count($lengths) - 1)));
        $y = $plotTop + $plotHeight - (($length - $minimum) / ($maximum - $minimum) * $plotHeight);
        $chartRows[] = [
            'x' => round($x, 1),
            'y' => round($y, 1),
            'length' => $length,
            'date' => $cycleLengthStartDates[$index]
        ];
        $chartPoints[] = round($x, 1) . ',' . round($y, 1);
    }
}
$regularityLabels = [
    'insufficient_data' => 'Taarifa hazitoshi',
    'relatively_consistent' => 'Tofauti ndogo kwenye rekodi',
    'variable' => 'Tofauti kubwa kwenye rekodi'
];
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Uchambuzi wa Mzunguko - HERFLOW</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="header"><div class="container">
    <a href="dashboard.php" class="logo">HERFLOW</a>
    <nav class="navbar" aria-label="Urambazaji mkuu">
        <a href="dashboard.php">Dashibodi</a><a href="calendar.php">Kalenda</a>
        <a href="symptoms.php">Dalili</a><a href="herflow_ai.php" class="nav-ai-link">HERFLOW AI</a><?= logoutForm('logout.php'); ?>
    </nav>
</div></header>
<main class="container">
    <section class="hero">
        <h1>Uchambuzi wa Rekodi Zako</h1>
        <p>Muhtasari unaeleza kilicho kwenye kumbukumbu zako; hautoi utambuzi wa kitabibu.</p>
    </section>

    <section class="dashboard-grid">
        <article class="dashboard-card">
            <h2>Urefu wa Mzunguko</h2>
            <p class="value"><?= $estimate['data_sufficient'] ? clean($estimate['median_cycle_length']) . ' siku' : 'Data haitoshi'; ?></p>
            <p><?= $estimate['data_sufficient']
                ? 'Median ya vipindi ' . count($lengths) . ' vya karibuni.'
                : (count($lengths) === 1
                    ? 'Intervali moja ya siku ' . clean($lengths[0]) . ' imerekodiwa; haitoshi kuwakilisha urefu wa kawaida.'
                    : 'Rekodi tarehe zaidi za kuanza ili kutathmini urefu wa kawaida wa mzunguko.'); ?></p>
        </article>
        <article class="dashboard-card">
            <h2>Mabadiliko ya Vipindi</h2>
            <p class="value"><?= clean($regularityLabels[$estimate['regularity']] ?? 'Haijulikani'); ?></p>
            <p><?= $estimate['cycle_variation_days'] !== null ? 'Tofauti kubwa hadi ndogo: ' . clean($estimate['cycle_variation_days']) . ' siku.' : 'Rekodi vipindi zaidi ili kuona mabadiliko.'; ?></p>
        </article>
        <article class="dashboard-card">
            <h2>Mabadiliko ya Hivi Karibuni</h2>
            <p class="value">
                <?php if ($cycleTrend === null): ?>Data haitoshi
                <?php elseif ($cycleTrend > 0): ?>+<?= clean($cycleTrend); ?> siku
                <?php elseif ($cycleTrend < 0): ?><?= clean($cycleTrend); ?> siku
                <?php else: ?>Hakuna tofauti ya median<?php endif; ?>
            </p>
            <p>Median ya vipindi vitatu vya karibuni ikilinganishwa na vipindi vilivyotangulia.</p>
        </article>
        <article class="dashboard-card">
            <h2>Muda wa Hedhi</h2>
            <p class="value"><?= $estimate['median_period_length'] !== null ? clean($estimate['median_period_length']) . ' siku' : 'Haijapatikana'; ?></p>
            <p><?= $durationTrend === null ? 'Weka tarehe za kuanza na kumaliza kwa vipindi zaidi ili kulinganisha muda.' : 'Mabadiliko ya median ya vipindi vitatu vya karibuni: ' . clean($durationTrend) . ' siku.'; ?></p>
        </article>
    </section>

    <?php if ($estimate['regularity'] === 'variable'): ?>
        <section class="alert alert-info" role="status">
            Vipindi vya karibuni kwenye rekodi zako vinatofautiana. Hili si utambuzi wa hali ya afya; endelea kurekodi, na zungumza na mtaalamu ikiwa mabadiliko yanakutia wasiwasi.
        </section>
    <?php endif; ?>

    <section class="card">
        <h2>Mabadiliko ya Urefu wa Mzunguko</h2>
        <?php if ($lengths): ?>
            <div class="chart-container">
                <svg viewBox="0 0 800 240" role="img" aria-labelledby="cycle-chart-title cycle-chart-description">
                    <title id="cycle-chart-title">Urefu wa mizunguko iliyorekodiwa</title>
                    <desc id="cycle-chart-description">Chati ya mstari inayoonyesha siku kati ya tarehe za kuanza hedhi.</desc>
                    <line x1="52" y1="24" x2="52" y2="199" stroke="#806D7D"></line>
                    <line x1="52" y1="199" x2="762" y2="199" stroke="#806D7D"></line>
                    <polyline points="<?= clean(implode(' ', $chartPoints)); ?>" fill="none" stroke="#8E3B68" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"></polyline>
                    <?php foreach ($chartRows as $row): ?>
                        <circle cx="<?= clean($row['x']); ?>" cy="<?= clean($row['y']); ?>" r="6" fill="#8E3B68">
                            <title><?= clean($row['date'] . ': ' . $row['length'] . ' siku'); ?></title>
                        </circle>
                        <text x="<?= clean($row['x']); ?>" y="<?= clean($row['y'] - 10); ?>" text-anchor="middle" fill="#806D7D" font-size="11"><?= clean($row['length']); ?></text>
                        <text x="<?= clean($row['x']); ?>" y="222" text-anchor="middle" fill="#806D7D" font-size="12"><?= clean(substr($row['date'], 5)); ?></text>
                    <?php endforeach; ?>
                    <text x="8" y="34" fill="#806D7D" font-size="12"><?= clean($maximum); ?></text>
                    <text x="8" y="199" fill="#806D7D" font-size="12"><?= clean($minimum); ?></text>
                    <text x="10" y="14" fill="#806D7D" font-size="12">Siku</text>
                </svg>
            </div>
            <p>Chati inaonyesha siku kati ya mwanzo wa hedhi zilizorekodiwa. Thamani hutegemea usahihi wa rekodi.</p>
            <?php if (!$estimate['data_sufficient'] && count($lengths) === 1): ?>
                <div class="alert alert-info" role="status">
                    <strong>Data haitoshi kuamua urefu wa kawaida wa mzunguko.</strong>
                    <p>Una interval moja tu ya mzunguko iliyorekodiwa. Rekodi mizunguko zaidi ili HERFLOW iweze kuchambua mwenendo wako.</p>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <p>Rekodi angalau tarehe tatu za kuanza hedhi ili kulinganisha vipindi viwili.</p>
        <?php endif; ?>
    </section>

    <section class="dashboard-grid">
        <article class="card">
            <h2>Dalili Zinazorudiwa</h2>
            <p>Muhtasari wa rekodi za siku 180 zilizopita.</p>
            <?php if ($symptomCounts): ?>
                <ul class="simple-list">
                    <?php foreach ($symptomCounts as $row): ?>
                        <li><?= clean($row['symptom_name']); ?> <strong><?= (int) $row['entry_count']; ?></strong></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?><p>Hakuna dalili zilizorekodiwa katika kipindi hiki.</p><?php endif; ?>
        </article>
        <article class="card">
            <h2>Hisia Zilizorekodiwa</h2>
            <p>Muhtasari wa hisia ulizorekodi; si hukumu wala utambuzi.</p>
            <?php if ($moodCounts): ?>
                <ul class="simple-list">
                    <?php foreach ($moodCounts as $row): ?>
                        <li><?= clean($row['mood']); ?> <strong><?= (int) $row['entry_count']; ?></strong></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?><p>Hakuna hisia zilizorekodiwa katika kipindi hiki.</p><?php endif; ?>
        </article>
    </section>

    <section class="card">
        <h2>Dalili Karibu na Mwanzo wa Hedhi Uliorekodiwa</h2>
        <p>Orodha hii ni ulinganisho wa tarehe pekee: dalili zilizo ndani ya siku tano kabla au baada ya mwanzo wa hedhi iliyorekodiwa. Haithibitishi kuwa hedhi imesababisha dalili.</p>
        <?php if ($aroundPeriodStart): ?>
            <ul class="simple-list">
                <?php foreach (array_slice($aroundPeriodStart, 0, 8, true) as $name => $count): ?>
                    <li><?= clean($name); ?> <strong><?= (int) $count; ?> rekodi</strong></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?><p>Hakuna rekodi za kutosha kuonyesha muundo huu.</p><?php endif; ?>
    </section>

    <section class="card health-note">
        <h2>Angalizo la afya</h2>
        <p>Uchanganuzi huu si utambuzi. Mabadiliko makubwa, dalili kali au jambo linalokutia wasiwasi vinastahili kujadiliwa na mtaalamu wa afya.</p>
    </section>
</main>
<footer class="footer"><p>&copy; HERFLOW <?= date('Y'); ?>. Haki zote zimehifadhiwa.</p></footer>
</body>
</html>
