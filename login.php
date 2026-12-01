<?php

require_once "config.php";
require_once "functions.php";

/* =========================
   CHECK EXISTING SESSION
========================= */

if (isLoggedIn()) {

    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        redirect('admin/index.php');
    } else {
        redirect('dashboard.php');
    }

    exit;
}

$error = "";
$identifier = "";

$success = $_SESSION['success'] ?? "";
unset($_SESSION['success']);


/* =========================
   LOGIN PROCESS
========================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $identifier = trim(requestString($_POST, 'identifier'));
    $password = requestString($_POST, 'password');
    $csrf_token = $_POST['csrf_token'] ?? '';
    $clientAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $attemptKey = hash_hmac(
        'sha256',
        strtolower($identifier) . '|' . $clientAddress,
        (string) $password
    );

    if (!verifyCSRFToken($csrf_token)) {

        $error = "Ombi lako halijakubalika. Tafadhali jaribu tena.";

    } elseif (empty($identifier) || empty($password) || strlen($identifier) > 150 || strlen($password) > 4096) {

        $error = "Tafadhali jaza taarifa zote.";

    } else {
        if (random_int(1, 100) === 1) {
            $conn->exec(
                'DELETE FROM login_attempts
                 WHERE updated_at < DATE_SUB(NOW(), INTERVAL 1 DAY)
                 LIMIT 500'
            );
        }

        $limitCheck = $conn->prepare(
            'SELECT blocked_until FROM login_attempts
             WHERE attempt_key = ? AND blocked_until > NOW() LIMIT 1'
        );
        $limitCheck->execute([$attemptKey]);
        $blocked = $limitCheck->fetch();

        if ($blocked) {
            $error = 'Kuna majaribio mengi ya kuingia. Subiri dakika 15 kabla ya kujaribu tena.';
        } else {
            $stmt = $conn->prepare(
                "SELECT id, fullname, username, email, password, role FROM users
                 WHERE username = ? OR email = ?
                 LIMIT 1"
            );
            $stmt->execute([$identifier, $identifier]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                $clearAttempts = $conn->prepare('DELETE FROM login_attempts WHERE attempt_key = ?');
                $clearAttempts->execute([$attemptKey]);

                if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                    $rehash = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
                    $rehash->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                }

                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                unset($_SESSION['csrf_token']);

                if ($user['role'] === 'admin') {
                    redirect('admin/index.php');
                }
                if ($user['role'] === 'user') {
                    redirect('dashboard.php');
                }

                session_unset();
                session_destroy();
                $error = 'Akaunti yako haina ruhusa ya kuingia.';
            } else {
                $recordAttempt = $conn->prepare(
                    "INSERT INTO login_attempts (attempt_key, attempts, window_started_at, blocked_until)
                     VALUES (?, 1, NOW(), NULL)
                     ON DUPLICATE KEY UPDATE
                         blocked_until = IF(
                             window_started_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE),
                             NULL,
                             IF(attempts >= 4, DATE_ADD(NOW(), INTERVAL 15 MINUTE), blocked_until)
                         ),
                         attempts = IF(
                             window_started_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE),
                             1,
                             attempts + 1
                         ),
                         window_started_at = IF(
                             window_started_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE),
                             NOW(),
                             window_started_at
                         )"
                );
                $recordAttempt->execute([$attemptKey]);
                $error = "Username, email au password si sahihi.";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="sw">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ingia - HERFLOW</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

<header class="header">

    <div class="container">

        <a href="index.php" class="logo">HERFLOW</a>

        <nav class="navbar">

            <a href="index.php">Nyumbani</a>

            <a href="register.php">Jisajili</a>

        </nav>

    </div>

</header>


<main class="container">

    <div class="form-container">

        <h1>Karibu Tena!</h1>

        <p>Ingia kwenye akaunti yako ya HERFLOW.</p>


        <?php if (!empty($success)): ?>

            <div class="alert alert-success">

                <?= clean($success); ?>

            </div>

        <?php endif; ?>


        <?php if (!empty($error)): ?>

            <div class="alert alert-error">

                <?= clean($error); ?>

            </div>

        <?php endif; ?>


        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= clean(generateCSRFToken()); ?>"
            >


            <div class="form-group">

                <label for="identifier">Jina la mtumiaji au barua pepe</label>

                <input
                    type="text"
                    id="identifier"
                    name="identifier"
                    autocomplete="username"
                    value="<?= clean($identifier); ?>"
                    placeholder="Ingiza jina au barua pepe"
                    required
                >

            </div>


            <div class="form-group">

                <label for="password">Nenosiri</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    placeholder="Ingiza nenosiri lako"
                    required
                >

            </div>


            <button type="submit" class="btn">

                Ingia

            </button>

        </form>


        <p>

            Huna akaunti?

            <a href="register.php">Jisajili hapa</a>

        </p>

    </div>

</main>


<footer class="footer">

    <p>&copy; HERFLOW 2026. Haki zote zimehifadhiwa.</p>

</footer>

</body>

</html>