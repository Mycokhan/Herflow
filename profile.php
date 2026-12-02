<?php
require_once "config.php";
require_once "functions.php";

requireLogin();

$userId = (int) $_SESSION['user_id'];
$error = '';
$success = '';
$action = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = requestString($_POST, 'action');

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Ombi lako halijathibitishwa. Tafadhali jaribu tena.';
    } elseif ($action === 'profile') {
        $fullname = trim(requestString($_POST, 'fullname'));
        $email = trim(requestString($_POST, 'email'));
        $phone = trim(requestString($_POST, 'phone'));

        if (strlen($fullname) < 3 || strlen($fullname) > 100) {
            $error = 'Jina liwe na angalau herufi 3 na lisizidi herufi 100.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $error = 'Tafadhali weka barua pepe sahihi.';
        } elseif ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
            $error = 'Tafadhali weka namba ya simu sahihi.';
        } else {
            $check = $conn->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
            $check->execute([$email, $userId]);

            if ($check->fetch()) {
                $error = 'Barua pepe hiyo tayari inatumika.';
            } else {
                $update = $conn->prepare(
                    'UPDATE users SET fullname = ?, email = ?, phone = ? WHERE id = ?'
                );
                $update->execute([$fullname, $email, $phone !== '' ? $phone : null, $userId]);
                $_SESSION['fullname'] = $fullname;
                $_SESSION['email'] = $email;
                $success = 'Taarifa za wasifu zimehifadhiwa.';
            }
        }
    } elseif ($action === 'password') {
        $currentPassword = requestString($_POST, 'current_password');
        $newPassword = requestString($_POST, 'new_password');
        $confirmPassword = requestString($_POST, 'confirm_password');

        $stmt = $conn->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($currentPassword, $user['password'])) {
            $error = 'Nenosiri la sasa si sahihi.';
        } elseif (strlen($newPassword) < 10) {
            $error = 'Nenosiri jipya liwe na angalau herufi 10.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Nenosiri jipya na uthibitisho wake havifanani.';
        } else {
            $update = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
            $update->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
            session_regenerate_id(true);
            $success = 'Nenosiri limebadilishwa.';
        }
    } elseif ($action === 'reminders') {
        $enabled = isset($_POST['reminder_enabled']) ? 1 : 0;
        $daysBefore = filter_var($_POST['reminder_days_before'] ?? null, FILTER_VALIDATE_INT);

        if ($daysBefore === false || $daysBefore < 0 || $daysBefore > 14) {
            $error = 'Chagua muda wa ukumbusho kati ya siku 0 na 14.';
        } else {
            $save = $conn->prepare(
                'INSERT INTO user_settings (user_id, reminder_enabled, reminder_days_before)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE reminder_enabled = VALUES(reminder_enabled),
                     reminder_days_before = VALUES(reminder_days_before)'
            );
            $save->execute([$userId, $enabled, $daysBefore]);
            $success = $enabled
                ? 'Kikumbusho cha ndani kimewashwa.'
                : 'Kikumbusho kimezimwa.';
        }
    } elseif ($action === 'delete_account') {
        $password = requestString($_POST, 'delete_password');
        $confirmation = requestString($_POST, 'confirm_delete');
        $stmt = $conn->prepare('SELECT password, role FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Nenosiri si sahihi.';
        } elseif ($confirmation !== 'DELETE') {
            $error = 'Andika DELETE ili kuthibitisha kufuta akaunti.';
        } else {
            $adminCount = 0;
            if ($user['role'] === 'admin') {
                $adminCount = (int) $conn->query(
                    "SELECT COUNT(*) FROM users WHERE role = 'admin'"
                )->fetchColumn();
            }

            if ($user['role'] === 'admin' && $adminCount <= 1) {
                $error = 'Akaunti ya mwisho ya msimamizi haiwezi kufutwa.';
            } else {
                try {
                    $conn->beginTransaction();
                    $conn->prepare('UPDATE health_articles SET author_id = NULL WHERE author_id = ?')
                        ->execute([$userId]);
                    $conn->prepare('UPDATE system_logs SET user_id = NULL WHERE user_id = ?')
                        ->execute([$userId]);

                    foreach (['notifications', 'symptoms', 'periods', 'predictions', 'cycle_analysis', 'user_settings'] as $table) {
                        $conn->prepare("DELETE FROM {$table} WHERE user_id = ?")->execute([$userId]);
                    }

                    $conn->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
                    $conn->commit();
                    destroyCurrentSession();
                    header('Location: index.php');
                    exit;
                } catch (PDOException $exception) {
                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }
                    error_log('HERFLOW account deletion failed: ' . $exception->getMessage());
                    $error = 'Imeshindikana kufuta akaunti kwa sasa. Tafadhali jaribu tena baadaye.';
                }
            }
        }
    } else {
        $error = 'Ombi halitambuliki.';
    }
}

$stmt = $conn->prepare('SELECT fullname, username, email, phone FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$profile = $stmt->fetch();
if (!$profile) {
    http_response_code(404);
    exit('Akaunti haijapatikana.');
}

$stmt = $conn->prepare(
    'SELECT reminder_enabled, reminder_days_before FROM user_settings WHERE user_id = ? LIMIT 1'
);
$stmt->execute([$userId]);
$settings = $stmt->fetch() ?: ['reminder_enabled' => 0, 'reminder_days_before' => 2];
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wasifu na Faragha - HERFLOW</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="header">
    <div class="container">
        <a href="dashboard.php" class="logo">HERFLOW</a>
        <nav class="navbar" aria-label="Urambazaji mkuu">
            <a href="dashboard.php">Dashibodi</a>
            <a href="profile.php" aria-current="page">Wasifu na faragha</a>
            <a href="notifications.php">Arifa</a>
            <a href="herflow_ai.php" class="nav-ai-link">HERFLOW AI</a>
            <?= logoutForm('logout.php'); ?>
        </nav>
    </div>
</header>
<main class="container">
    <section class="hero">
        <h1>Wasifu na Faragha</h1>
        <p>Simamia taarifa zako, nenosiri na vikumbusho vya ndani.</p>
    </section>

    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= clean($error); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success" role="status"><?= clean($success); ?></div><?php endif; ?>

    <section class="dashboard-grid">
        <article class="card">
            <h2>Taarifa za Akaunti</h2>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= clean(generateCSRFToken()); ?>">
                <input type="hidden" name="action" value="profile">
                <div class="form-group">
                    <label for="fullname">Jina kamili</label>
                    <input id="fullname" name="fullname" maxlength="100" required value="<?= clean($profile['fullname']); ?>">
                </div>
                <div class="form-group">
                    <label for="username">Jina la mtumiaji</label>
                    <input id="username" value="<?= clean($profile['username']); ?>" disabled>
                </div>
                <div class="form-group">
                    <label for="email">Barua pepe</label>
                    <input id="email" name="email" type="email" maxlength="100" required value="<?= clean($profile['email']); ?>">
                </div>
                <div class="form-group">
                    <label for="phone">Namba ya simu (si lazima)</label>
                    <input id="phone" name="phone" type="tel" maxlength="20" value="<?= clean($profile['phone'] ?? ''); ?>">
                </div>
                <button class="btn" type="submit">Hifadhi wasifu</button>
            </form>
        </article>

        <article class="card">
            <h2>Badilisha Nenosiri</h2>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= clean(generateCSRFToken()); ?>">
                <input type="hidden" name="action" value="password">
                <div class="form-group">
                    <label for="current_password">Nenosiri la sasa</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                </div>
                <div class="form-group">
                    <label for="new_password">Nenosiri jipya</label>
                    <input id="new_password" name="new_password" type="password" minlength="10" autocomplete="new-password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Rudia nenosiri jipya</label>
                    <input id="confirm_password" name="confirm_password" type="password" minlength="10" autocomplete="new-password" required>
                </div>
                <button class="btn" type="submit">Badilisha nenosiri</button>
            </form>
            <p>Urejeshaji wa nenosiri kupitia barua pepe haujawezeshwa kwa sababu huduma ya kutuma barua pepe haijasanidiwa.</p>
        </article>
    </section>

    <section class="card">
        <h2>Vikumbusho vya Ndani</h2>
        <p>Vikumbusho huonekana kwenye akaunti yako pekee. HERFLOW haitumi ujumbe wa SMS au barua pepe.</p>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= clean(generateCSRFToken()); ?>">
            <input type="hidden" name="action" value="reminders">
            <div class="form-group checkbox-group">
                <input id="reminder_enabled" name="reminder_enabled" type="checkbox" value="1" <?= $settings['reminder_enabled'] ? 'checked' : ''; ?>>
                <label for="reminder_enabled">Washa vikumbusho vya hedhi inayokadiriwa</label>
            </div>
            <div class="form-group">
                <label for="reminder_days_before">Siku za kukumbusha kabla</label>
                <select id="reminder_days_before" name="reminder_days_before">
                    <?php for ($days = 0; $days <= 14; $days++): ?>
                        <option value="<?= $days; ?>" <?= (int) $settings['reminder_days_before'] === $days ? 'selected' : ''; ?>><?= $days; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <button class="btn" type="submit">Hifadhi mapendeleo</button>
        </form>
    </section>

    <section class="card">
        <h2>Taarifa Zangu</h2>
        <p>Pakua nakala ya wasifu na rekodi zako za hedhi, dalili na mapendeleo.</p>
        <a href="export_data.php" class="btn btn-outline">Pakua taarifa zangu</a>
    </section>

    <section class="card danger-zone">
        <h2>Futa Akaunti na Taarifa Zangu</h2>
        <p>Kitendo hiki kitafuta taarifa zako binafsi na rekodi zako za hedhi, dalili, arifa na makadirio. Kitendo hiki hakiwezi kutenduliwa. Makala ulizoandika zitabaki bila jina la mwandishi, na kumbukumbu za usimamizi zitaondolewa utambulishwazo.</p>
        <form method="post" onsubmit="return confirm('Una uhakika? Kufuta akaunti na rekodi zako hakuwezi kutenduliwa.');">
            <input type="hidden" name="csrf_token" value="<?= clean(generateCSRFToken()); ?>">
            <input type="hidden" name="action" value="delete_account">
            <div class="form-group">
                <label for="delete_password">Nenosiri la akaunti</label>
                <input id="delete_password" name="delete_password" type="password" autocomplete="current-password" required>
            </div>
            <div class="form-group">
                <label for="confirm_delete">Andika DELETE kuthibitisha</label>
                <input id="confirm_delete" name="confirm_delete" required>
            </div>
            <button class="btn btn-danger" type="submit">Futa akaunti yangu</button>
        </form>
    </section>
</main>
<footer class="footer"><p>&copy; HERFLOW <?= date('Y'); ?>. Haki zote zimehifadhiwa.</p></footer>
</body>
</html>
