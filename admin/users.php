<?php

require_once "../config.php";
require_once "../functions.php";

requireAdmin();

$admin = currentUser();
$message = $_SESSION['admin_users_message'] ?? '';
unset($_SESSION['admin_users_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Ombi lako halijathibitishwa.');
    }

    $targetId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $newRole = requestString($_POST, 'role');
    if (!$targetId || !in_array($newRole, ['user', 'admin'], true) || $targetId === (int) $admin['id']) {
        $_SESSION['admin_users_message'] = 'Chaguo la akaunti si sahihi.';
    } else {
        $stmt = $conn->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$targetId]);
        $target = $stmt->fetch();

        if (!$target) {
            $_SESSION['admin_users_message'] = 'Akaunti haijapatikana.';
        } elseif ($target['role'] === 'admin' && $newRole === 'user'
            && (int) $conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() <= 1
        ) {
            $_SESSION['admin_users_message'] = 'Msimamizi wa mwisho hawezi kuondoa ruhusa zake.';
        } else {
            $update = $conn->prepare('UPDATE users SET role = ? WHERE id = ?');
            $update->execute([$newRole, $targetId]);
            $log = $conn->prepare(
                "INSERT INTO system_logs (user_id, action, description)
                 VALUES (?, 'account_role_changed', NULL)"
            );
            $log->execute([(int) $admin['id']]);
            $_SESSION['admin_users_message'] = 'Jukumu la akaunti limesasishwa.';
        }
    }

    header('Location: users.php');
    exit;
}

$message = $message ?: ($_SESSION['admin_users_message'] ?? '');
unset($_SESSION['admin_users_message']);

function usersEscape($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

/* =========================
   SEARCH AND FILTER
========================= */

$search = trim(requestString($_GET, 'search'));
$role = $_GET['role'] ?? 'all';

$allowedRoles = ['all', 'user', 'admin'];

if (!in_array($role, $allowedRoles, true)) {
    $role = 'all';
}

/* =========================
   STATISTICS
========================= */

$totalUsers = 0;
$totalAdmins = 0;
$totalAccounts = 0;

$stmt = $conn->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'user'
");
$totalUsers = (int) $stmt->fetchColumn();

$stmt = $conn->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'admin'
");
$totalAdmins = (int) $stmt->fetchColumn();

$stmt = $conn->query("
    SELECT COUNT(*)
    FROM users
");
$totalAccounts = (int) $stmt->fetchColumn();

/* =========================
   PAGINATION
========================= */

$limit = 10;

$page = max(1, (int)($_GET['page'] ?? 1));

/* =========================
   BUILD QUERY
========================= */

$where = [];
$params = [];

if ($role !== 'all') {
    $where[] = "role = ?";
    $params[] = $role;
}

if ($search !== '') {

    $where[] = "(
        fullname LIKE ?
        OR username LIKE ?
        OR email LIKE ?
        OR phone LIKE ?
    )";

    $searchTerm = "%" . $search . "%";

    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$whereSQL = "";

if (!empty($where)) {
    $whereSQL = "WHERE " . implode(" AND ", $where);
}

/* =========================
   COUNT FILTERED RESULTS
========================= */

$countSQL = "
    SELECT COUNT(*)
    FROM users
    $whereSQL
";

$stmt = $conn->prepare($countSQL);
$stmt->execute($params);

$filteredTotal = (int)$stmt->fetchColumn();

$totalPages = max(1, (int)ceil($filteredTotal / $limit));

$page = min($page, $totalPages);

$offset = ($page - 1) * $limit;

/* =========================
   FETCH USERS
========================= */

$sql = "
    SELECT
        id,
        fullname,
        username,
        email,
        phone,
        role,
        created_at
    FROM users
    $whereSQL
    ORDER BY created_at DESC
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($sql);

$position = 1;

foreach ($params as $param) {
    $stmt->bindValue($position++, $param, PDO::PARAM_STR);
}

$stmt->bindValue($position++, $limit, PDO::PARAM_INT);
$stmt->bindValue($position, $offset, PDO::PARAM_INT);

$stmt->execute();

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="sw">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Users Management | HERFLOW</title>

<style>

:root {
    --primary: #8E3B68;
    --primary-dark: #702D52;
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

/* SIDEBAR */

.sidebar {
    width: 250px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: white;
    border-right: 1px solid var(--border);
    padding: 25px 18px;
    display: flex;
    flex-direction: column;
}

.brand {
    font-size: 25px;
    font-weight: bold;
    color: var(--primary);
}

.brand-subtitle {
    font-size: 12px;
    color: var(--muted);
    margin-top: 5px;
    margin-bottom: 35px;
}

.menu-title {
    font-size: 11px;
    color: var(--muted);
    font-weight: bold;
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

/* MAIN CONTENT */

.main-content {
    margin-left: 250px;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: white;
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
}

.admin-info small {
    display: block;
    color: var(--muted);
    margin-top: 3px;
}

/* PAGE HEADER */

.page-heading {
    margin-bottom: 25px;
}

.page-heading h1 {
    color: var(--primary);
    margin-bottom: 8px;
}

.page-heading p {
    color: var(--muted);
    font-size: 14px;
}

/* STATISTICS */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 22px;
}

.stat-card h3 {
    font-size: 27px;
    color: var(--primary);
    margin-bottom: 7px;
}

.stat-card p {
    font-size: 13px;
    color: var(--muted);
}

/* TABLE SECTION */

.table-container {
    background: white;
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 22px;
}

.table-header {
    margin-bottom: 20px;
}

.table-header h2 {
    font-size: 18px;
    margin-bottom: 6px;
}

.table-header p {
    color: var(--muted);
    font-size: 13px;
}

/* SEARCH */

.search-form {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.search-form input,
.search-form select {
    padding: 11px 13px;
    border: 1px solid var(--border);
    border-radius: 8px;
    outline: none;
    background: white;
    color: var(--text);
}

.search-form input {
    flex: 1;
    min-width: 180px;
}

.search-form input:focus,
.search-form select:focus {
    border-color: var(--primary);
}

.user-role-form {
    display: flex;
    align-items: center;
    gap: 6px;
    min-width: 190px;
}

.user-role-form select {
    max-width: 130px;
    padding: 8px;
    border: 1px solid var(--border);
    border-radius: 6px;
    background: white;
}

.search-button {
    background: var(--primary);
    color: white;
    border: none;
    padding: 11px 20px;
    border-radius: 8px;
    cursor: pointer;
}

.reset-button {
    background: #F9EAF1;
    color: var(--primary);
    padding: 11px 16px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
}

/* TABLE */

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th {
    background: #FFF7FA;
    color: var(--muted);
    text-align: left;
    padding: 14px 12px;
    font-size: 12px;
    white-space: nowrap;
}

td {
    padding: 15px 12px;
    border-bottom: 1px solid var(--border);
    font-size: 13px;
}

.user-name {
    font-weight: bold;
    color: var(--text);
}

.user-username {
    color: var(--muted);
    margin-top: 5px;
    font-size: 12px;
}

.role-badge {
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
}

.role-user {
    background: #E9F4FF;
    color: #28669A;
}

.role-admin {
    background: #F9EAF1;
    color: var(--primary);
}

.empty-state {
    text-align: center;
    padding: 35px;
    color: var(--muted);
}

/* PAGINATION */

.pagination {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 22px;
}

.pagination-info {
    color: var(--muted);
    font-size: 13px;
}

.pagination-links {
    display: flex;
    gap: 7px;
}

.pagination-links a {
    padding: 8px 12px;
    border: 1px solid var(--border);
    border-radius: 7px;
    text-decoration: none;
    color: var(--primary);
    font-size: 13px;
}

.pagination-links a.current {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
}

.footer {
    text-align: center;
    color: var(--muted);
    font-size: 12px;
    margin-top: 35px;
    padding: 15px;
}

/* RESPONSIVE */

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
    .sidebar a span {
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

}

@media(max-width: 480px) {

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .table-container {
        padding: 13px;
    }

}

</style>

</head>

<body>

<!-- SIDEBAR -->

<aside class="sidebar">

    <div class="brand">HERFLOW</div>

    <div class="brand-subtitle">Jopo la Usimamizi</div>

    <div class="menu-title">MAIN MENU</div>

    <a href="index.php">
        <span>▦</span>
        <span>Dashboard</span>
    </a>

    <a href="users.php" class="active">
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


<!-- MAIN CONTENT -->

<main class="main-content">

    <div class="topbar">

        <h2>Usimamizi wa Watumiaji</h2>

        <div class="admin-info">

            <div class="admin-avatar">
                <?= strtoupper(substr($admin['fullname'] ?? 'A', 0, 1)) ?>
            </div>

            <div>
                <strong><?= usersEscape($admin['fullname'] ?? 'Admin') ?></strong>
                <small>Msimamizi wa mfumo</small>
            </div>

        </div>

    </div>


    <section class="page-heading">

        <h1>Watumiaji wa HERFLOW</h1>

        <p>
            Angalia na tafuta taarifa za akaunti zilizosajiliwa kwenye mfumo.
        </p>

    </section>

    <?php if ($message): ?>
        <div class="alert alert-success" role="status"><?= usersEscape($message) ?></div>
    <?php endif; ?>


    <!-- STATISTICS -->

    <section class="stats-grid">

        <div class="stat-card">
            <h3><?= number_format($totalAccounts) ?></h3>
            <p>Akaunti Zote</p>
        </div>

        <div class="stat-card">
            <h3><?= number_format($totalUsers) ?></h3>
            <p>Watumiaji wa Kawaida</p>
        </div>

        <div class="stat-card">
            <h3><?= number_format($totalAdmins) ?></h3>
            <p>Wasimamizi wa mfumo</p>
        </div>

    </section>


    <!-- USERS TABLE -->

    <section class="table-container">

        <div class="table-header">

            <h2>Orodha ya Watumiaji</h2>

            <p>
                Jumla ya matokeo: <?= number_format($filteredTotal) ?>
            </p>

        </div>


        <!-- SEARCH FORM -->

        <form method="GET" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Tafuta jina, username, email au simu..."
                value="<?= usersEscape($search) ?>"
            >

            <select name="role">

                <option value="all" <?= $role === 'all' ? 'selected' : '' ?>>
                    Aina zote
                </option>

                <option value="user" <?= $role === 'user' ? 'selected' : '' ?>>
                    Watumiaji
                </option>

                <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>
                    Admins
                </option>

            </select>

            <button type="submit" class="search-button">
                Tafuta
            </button>

            <a href="users.php" class="reset-button">
                Reset
            </a>

        </form>


        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>#</th>
                        <th>Mtumiaji</th>
                        <th>Barua pepe</th>
                        <th>Simu</th>
                        <th>Jukumu</th>
                        <th>Tarehe ya Usajili</th>
                        <th>Badilisha jukumu</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (!empty($users)): ?>

                        <?php foreach ($users as $index => $user): ?>

                            <tr>

                                <td>
                                    <?= $offset + $index + 1 ?>
                                </td>

                                <td>

                                    <div class="user-name">
                                        <?= usersEscape($user['fullname']) ?>
                                    </div>

                                    <div class="user-username">
                                        @<?= usersEscape($user['username']) ?>
                                    </div>

                                </td>

                                <td>
                                    <?= usersEscape($user['email']) ?>
                                </td>

                                <td>
                                    <?= usersEscape($user['phone'] ?: 'Haijawekwa') ?>
                                </td>

                                <td>

                                    <?php if ($user['role'] === 'admin'): ?>

                                        <span class="role-badge role-admin">
                                        MSIMAMIZI
                                        </span>

                                    <?php else: ?>

                                        <span class="role-badge role-user">
                                            MTUMIAJI
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?= usersEscape($user['created_at']) ?>
                                </td>

                                <td>
                                    <?php if ((int) $user['id'] !== (int) $admin['id']): ?>
                                        <form method="post" class="user-role-form">
                                            <input type="hidden" name="csrf_token" value="<?= usersEscape(generateCSRFToken()) ?>">
                                            <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                            <select name="role" aria-label="Jukumu jipya kwa <?= usersEscape($user['username']) ?>">
                                                <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>Mtumiaji</option>
                                                <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Msimamizi</option>
                                            </select>
                                            <button type="submit" class="search-button">Hifadhi</button>
                                        </form>
                                    <?php else: ?>
                                        Akaunti yako
                                    <?php endif; ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty-state">
                                Hakuna mtumiaji aliyepatikana.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>


        <!-- PAGINATION -->

        <div class="pagination">

            <div class="pagination-info">

                Ukurasa <?= $page ?> kati ya <?= $totalPages ?>

            </div>


            <div class="pagination-links">

                <?php if ($page > 1): ?>

                    <a href="?<?= http_build_query([
                        'search' => $search,
                        'role' => $role,
                        'page' => $page - 1
                    ]) ?>">
                        ←                         Iliyotangulia
                    </a>

                <?php endif; ?>


                <?php if ($page < $totalPages): ?>

                    <a href="?<?= http_build_query([
                        'search' => $search,
                        'role' => $role,
                        'page' => $page + 1
                    ]) ?>">
                        Inayofuata →
                    </a>

                <?php endif; ?>

            </div>

        </div>

    </section>


    <footer class="footer">
        © HERFLOW 2026. All Rights Reserved.
    </footer>

</main>

</body>
</html>