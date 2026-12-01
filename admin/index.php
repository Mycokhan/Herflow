<?php

require_once "../config.php";
require_once "../functions.php";

// Ruhusu Admin pekee kuingia
requireAdmin();

// Taarifa za Admin aliyeingia
$admin = currentUser();


// ==================================
// DASHBOARD STATISTICS
// ==================================

$totalUsers = 0;
$totalArticles = 0;
$pendingArticles = 0;
$publishedArticles = 0;
$totalAdmins = 0;

$databaseError = false;

try {

    // Jumla ya watumiaji
    $stmt = $conn->query("
        SELECT COUNT(*) FROM users
        WHERE role = 'user'
    ");
    $totalUsers = (int) $stmt->fetchColumn();


    // Jumla ya Admins
    $stmt = $conn->query("
        SELECT COUNT(*) FROM users
        WHERE role = 'admin'
    ");
    $totalAdmins = (int) $stmt->fetchColumn();


    // Jumla ya makala
    $stmt = $conn->query("
        SELECT COUNT(*) FROM health_articles
    ");
    $totalArticles = (int) $stmt->fetchColumn();


    // Makala zinazosubiri kuidhinishwa
    $stmt = $conn->query("
        SELECT COUNT(*) FROM health_articles
        WHERE review_status = 'pending'
    ");
    $pendingArticles = (int) $stmt->fetchColumn();


    // Makala zilizochapishwa
    $stmt = $conn->query("
        SELECT COUNT(*) FROM health_articles
        WHERE status = 'published'
        AND review_status = 'approved'
    ");
    $publishedArticles = (int) $stmt->fetchColumn();

} catch (PDOException $e) {

    $databaseError = true;

}


// ==================================
// HELPER FUNCTION
// ==================================

function adminEscape($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="sw">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | HERFLOW</title>

    <style>

        :root {
            --primary: #8E3B68;
            --primary-dark: #702D52;
            --secondary: #D98BAE;
            --background: #FFF7FA;
            --white: #FFFFFF;
            --text: #332536;
            --muted: #806D7D;
            --border: #F0DCE6;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: var(--background);
            color: var(--text);
        }


        /* =========================
           SIDEBAR
        ========================= */

        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: var(--white);
            border-right: 1px solid var(--border);
            padding: 25px 18px;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }

        .brand {
            font-size: 25px;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .brand-subtitle {
            font-size: 12px;
            color: var(--muted);
            margin-bottom: 35px;
        }

        .menu-title {
            font-size: 11px;
            color: var(--muted);
            font-weight: bold;
            letter-spacing: 1px;
            margin: 15px 10px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            margin-bottom: 5px;
            border-radius: 9px;
            text-decoration: none;
            color: var(--muted);
            font-size: 14px;
            transition: 0.2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #F9EAF1;
            color: var(--primary);
        }

        .sidebar a.active {
            font-weight: bold;
        }

        .sidebar-bottom {
            margin-top: auto;
            border-top: 1px solid var(--border);
            padding-top: 15px;
        }

        .sidebar a.logout {
            color: #C74757;
        }

        .sidebar a.logout:hover {
            background: #FFF0F1;
        }

        .sidebar .logout-button {
            display: flex;
            align-items: center;
            width: 100%;
            padding: 12px;
            border-radius: 9px;
            color: #C74757;
            text-align: left;
        }

        .sidebar .logout-button:hover {
            background: #FFF0F1;
        }


        /* =========================
           MAIN CONTENT
        ========================= */

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--white);
            padding: 18px 22px;
            border: 1px solid var(--border);
            border-radius: 12px;
            margin-bottom: 30px;
        }

        .topbar h2 {
            font-size: 19px;
        }

        .admin-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .admin-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: #F9EAF1;
            color: var(--primary);
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: bold;
            font-size: 18px;
        }

        .admin-info strong {
            font-size: 14px;
        }

        .admin-info small {
            display: block;
            color: var(--muted);
            margin-top: 3px;
        }


        /* =========================
           WELCOME SECTION
        ========================= */

        .welcome {
            margin-bottom: 28px;
        }

        .welcome h1 {
            color: var(--primary);
            font-size: 27px;
            margin-bottom: 8px;
        }

        .welcome p {
            color: var(--muted);
            font-size: 14px;
        }


        /* =========================
           STATISTICS CARDS
        ========================= */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 13px;
            padding: 22px;
            transition: 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 18px rgba(112,45,82,0.08);
        }

        .stat-icon {
            width: 45px;
            height: 45px;
            background: #F9EAF1;
            border-radius: 10px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 21px;
            margin-bottom: 16px;
        }

        .stat-card h3 {
            font-size: 27px;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .stat-card p {
            color: var(--muted);
            font-size: 13px;
        }


        /* =========================
           LOWER SECTION
        ========================= */

        .section-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .panel {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 13px;
            padding: 22px;
        }

        .panel h3 {
            margin-bottom: 18px;
            font-size: 17px;
        }

        .quick-link {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid var(--border);
            text-decoration: none;
            color: var(--text);
            font-size: 14px;
        }

        .quick-link:last-child {
            border-bottom: none;
        }

        .quick-link:hover {
            color: var(--primary);
        }

        .badge {
            background: #F9EAF1;
            color: var(--primary);
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .database-error {
            background: #FFF0F1;
            color: #B42335;
            padding: 15px;
            border-radius: 9px;
            margin-bottom: 20px;
        }

        .footer {
            text-align: center;
            color: var(--muted);
            font-size: 12px;
            margin-top: 35px;
            padding: 15px;
        }


        /* =========================
           RESPONSIVE DESIGN
        ========================= */

        @media(max-width: 1000px) {

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media(max-width: 750px) {

            .sidebar {
                width: 70px;
                padding: 20px 8px;
            }

            .brand {
                font-size: 15px;
                text-align: center;
            }

            .brand-subtitle,
            .menu-title,
            .sidebar a span:nth-child(2) {
                display: none;
            }

            .sidebar a {
                justify-content: center;
                font-size: 19px;
                padding: 13px 5px;
            }

            .main-content {
                margin-left: 70px;
                padding: 15px;
            }

            .topbar {
                padding: 14px;
            }

            .topbar h2 {
                font-size: 15px;
            }

            .admin-info strong {
                font-size: 12px;
            }

            .section-grid {
                grid-template-columns: 1fr;
            }

        }

        @media(max-width: 480px) {

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .welcome h1 {
                font-size: 22px;
            }

            .admin-avatar {
                width: 35px;
                height: 35px;
            }

        }

    </style>

</head>

<body>


<!-- =========================
     SIDEBAR
========================= -->

<aside class="sidebar">

    <div class="brand">HERFLOW</div>

    <div class="brand-subtitle">
        Jopo la Usimamizi
    </div>


    <div class="menu-title">MENYU KUU</div>


    <a href="index.php" class="active">
        <span>▦</span>
        <span>Dashibodi</span>
    </a>


    <!-- LINK YA WATUMIAJI IMEUNGANISHWA -->
    <a href="users.php">
        <span>♙</span>
        <span>Watumiaji</span>
    </a>


    <a href="articles.php">
        <span>▤</span>
        <span>Makala</span>
    </a>

    <a href="announcements.php">
        <span>◉</span>
        <span>Matangazo</span>
    </a>

    <a href="reports.php">
        <span>▥</span>
        <span>Ripoti</span>
    </a>

    <a href="logs.php">
        <span>◷</span>
        <span>Kumbukumbu</span>
    </a>

    <a href="settings.php">
        <span>⚙</span>
        <span>Mipangilio</span>
    </a>

    <a href="profile.php">
        <span>♙</span>
        <span>Wasifu</span>
    </a>


    <div class="sidebar-bottom">
        <?= logoutForm('../logout.php', 'Toka', 'logout'); ?>

    </div>

</aside>



<!-- =========================
     MAIN CONTENT
========================= -->

<main class="main-content">


    <!-- TOPBAR -->

    <div class="topbar">

        <h2>Dashibodi ya Msimamizi</h2>

        <div class="admin-info">

            <div class="admin-avatar">
                <?= strtoupper(substr($admin["fullname"] ?? "A", 0, 1)) ?>
            </div>

            <div>

                <strong>
                    <?= adminEscape($admin["fullname"] ?? "Administrator") ?>
                </strong>

                <small>Msimamizi wa mfumo</small>

            </div>

        </div>

    </div>



    <!-- WELCOME -->

    <section class="welcome">

        <h1>
            Karibu,
            <?= adminEscape($admin["fullname"] ?? "Admin") ?>
            👋
        </h1>

        <p>
            Huu ni ukurasa mkuu wa usimamizi wa mfumo wa HERFLOW.
            Hapa unaweza kufuatilia shughuli na takwimu za mfumo.
        </p>

    </section>



    <?php if (!empty($databaseError)): ?>

        <div class="database-error">
            Kuna tatizo wakati wa kusoma takwimu za mfumo.
            Tafadhali kagua muunganisho wa hifadhidata.
        </div>

    <?php endif; ?>



    <!-- STATISTICS -->

    <section class="stats-grid">


        <div class="stat-card">

            <div class="stat-icon">👩</div>

            <h3><?= number_format($totalUsers) ?></h3>

            <p>Jumla ya Watumiaji</p>

        </div>


        <div class="stat-card">

            <div class="stat-icon">📰</div>

            <h3><?= number_format($totalArticles) ?></h3>

            <p>Jumla ya Makala</p>

        </div>


        <div class="stat-card">

            <div class="stat-icon">⏳</div>

            <h3><?= number_format($pendingArticles) ?></h3>

            <p>Makala zinazosubiri idhini</p>

        </div>


        <div class="stat-card">

            <div class="stat-icon">✓</div>

            <h3><?= number_format($publishedArticles) ?></h3>

            <p>Makala Zilizochapishwa</p>

        </div>


        <div class="stat-card">

            <div class="stat-icon">🛡️</div>

            <h3><?= number_format($totalAdmins) ?></h3>

            <p>Wasimamizi wa mfumo</p>

        </div>


    </section>



    <!-- LOWER PANELS -->

    <section class="section-grid">


        <div class="panel">

            <h3>Usimamizi wa Mfumo</h3>


            <!-- QUICK LINK YA WATUMIAJI -->
            <a href="users.php" class="quick-link">

                <span>Watumiaji wa HERFLOW</span>

                <span class="badge">
                    <?= number_format($totalUsers) ?> Users
                </span>

            </a>


            <a href="articles.php" class="quick-link">

                <span>Usimamizi wa Makala</span>

                <span class="badge">
                    <?= number_format($pendingArticles) ?> Pending
                </span>

            </a>


        </div>



        <div class="panel">

            <h3>Taarifa za mfumo</h3>


            <div class="quick-link">

                <span>Jina la programu</span>

                <strong>HERFLOW</strong>

            </div>


            <div class="quick-link">

                <span>Toleo</span>

                <strong>v0.1.0</strong>

            </div>


            <div class="quick-link">

                <span>Hifadhidata</span>

                <strong>MySQL</strong>

            </div>


            <div class="quick-link">

                <span>Mazingira</span>

                <strong>Maendeleo</strong>

            </div>

        </div>


    </section>



    <!-- FOOTER -->

    <footer class="footer">

        &copy; HERFLOW <?= date('Y'); ?>. Haki zote zimehifadhiwa.

    </footer>


</main>

</body>
</html>