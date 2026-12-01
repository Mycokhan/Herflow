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

    $siteName = trim(requestString($_POST, 'site_name'));
    $siteNotice = trim(requestString($_POST, 'site_notice'));
    if ($siteName === '' || strlen($siteName) > 100 || strlen($siteNotice) > 2000) {
        $error = 'Jina la tovuti ni lazima na lisizidi herufi 100; tangazo lisizidi herufi 2000.';
    } else {
        $save = $conn->prepare(
            'INSERT INTO system_settings (setting_key, setting_value, updated_by)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)'
        );
        $save->execute(['site_name', $siteName, $adminId]);
        $save->execute(['site_notice', $siteNotice !== '' ? $siteNotice : null, $adminId]);
        $log = $conn->prepare(
            "INSERT INTO system_logs (user_id, action, description)
             VALUES (?, 'settings_updated', NULL)"
        );
        $log->execute([$adminId]);
        $success = 'Mipangilio imehifadhiwa.';
    }
}

$settings = ['site_name' => 'HERFLOW', 'site_notice' => ''];
$stmt = $conn->query('SELECT setting_key, setting_value FROM system_settings');
foreach ($stmt->fetchAll() as $row) {
    if (array_key_exists($row['setting_key'], $settings)) {
        $settings[$row['setting_key']] = $row['setting_value'] ?? '';
    }
}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mipangilio - HERFLOW</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<header class="header"><div class="container">
    <a class="logo" href="index.php">HERFLOW <span>Admin</span></a>
    <?php renderAdminNavigation('settings'); ?>
</div></header>
<main class="container">
    <section class="hero"><h1>Mipangilio ya Jumla</h1><p>Mipangilio hii haina taarifa binafsi za afya.</p></section>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= clean($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success" role="status"><?= clean($success); ?></div><?php endif; ?>
    <section class="form-container wide-form">
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= clean(generateCSRFToken()); ?>">
            <div class="form-group"><label for="site_name">Jina la programu</label><input id="site_name" name="site_name" maxlength="100" required value="<?= clean($settings['site_name']); ?>"></div>
            <div class="form-group"><label for="site_notice">Tangazo kwa watumiaji (si lazima)</label><textarea id="site_notice" name="site_notice" maxlength="2000"><?= clean($settings['site_notice']); ?></textarea></div>
            <button class="btn" type="submit">Hifadhi mipangilio</button>
        </form>
    </section>
</main>
<footer class="footer"><p>&copy; HERFLOW <?= date('Y'); ?>.</p></footer>
</body>
</html>
