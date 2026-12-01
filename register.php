<?php

require_once 'config.php';
require_once 'functions.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$errors = [];

$fullname = '';
$username = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullname = trim(requestString($_POST, 'fullname'));
    $username = trim(requestString($_POST, 'username'));
    $email = trim(requestString($_POST, 'email'));
    $phone = trim(requestString($_POST, 'phone'));
    $password = requestString($_POST, 'password');
    $confirm_password = requestString($_POST, 'confirm_password');
    $csrf_token = $_POST['csrf_token'] ?? '';

    // CSRF validation
    if (!verifyCSRFToken($csrf_token)) {
        $errors[] = "Ombi lako halijathibitishwa. Tafadhali jaribu tena.";
    }

    // Full name validation
    if (strlen($fullname) < 3 || strlen($fullname) > 100) {
        $errors[] = "Jina kamili liwe na herufi 3 hadi 100.";
    }

    // Username validation
    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $errors[] = "Jina la mtumiaji liwe na herufi, namba au mstari wa chini pekee (herufi 3 hadi 50).";
    }

    // Email validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $errors[] = "Tafadhali weka barua pepe sahihi.";
    }

    // Phone validation
    if ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
        $errors[] = "Tafadhali weka namba ya simu sahihi.";
    }

    // Password validation
    if (strlen($password) < 10 || strlen($password) > 4096) {
        $errors[] = "Nenosiri liwe na angalau herufi 10.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Password na Confirm Password hazifanani.";
    }

    // Check existing username and email
    if (empty($errors)) {

        $stmt = $conn->prepare(
            "SELECT id FROM users
             WHERE username = :username OR email = :email
             LIMIT 1"
        );

        $stmt->execute([
            ':username' => $username,
            ':email' => $email
        ]);

        if ($stmt->fetch()) {
            $errors[] = "Username au email tayari inatumika.";
        }
    }

    // Save user
    if (empty($errors)) {

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        try {
            $conn->beginTransaction();
            $stmt = $conn->prepare(
                "INSERT INTO users
                (fullname, username, email, phone, password, role)
                VALUES
                (:fullname, :username, :email, :phone, :password, 'user')"
            );

            $stmt->execute([
                ':fullname' => $fullname,
                ':username' => $username,
                ':email' => $email,
                ':phone' => $phone !== '' ? $phone : null,
                ':password' => $hashed_password
            ]);

            $userId = (int) $conn->lastInsertId();
            $settings = $conn->prepare(
                'INSERT INTO user_settings (user_id, reminder_enabled, reminder_days_before)
                 VALUES (?, 0, 2)'
            );
            $settings->execute([$userId]);
            $conn->commit();

            $_SESSION['success'] =
                "Akaunti yako imetengenezwa kikamilifu. Tafadhali ingia.";

            unset($_SESSION['csrf_token']);

            redirect('login.php');

        } catch (PDOException $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            error_log("HERFLOW Registration Error: " . $e->getMessage());

            $errors[] = "Imeshindikana kutengeneza akaunti. Tafadhali jaribu tena.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="sw">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Jisajili | HERFLOW</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

    <header class="header">

        <a href="index.php" class="logo">
            HER<span>FLOW</span>
        </a>

        <nav class="navbar">
            <a href="index.php">Nyumbani</a>
            <a href="login.php">Ingia</a>
        </nav>

    </header>

    <main>

        <div class="form-container">

            <h2>Tengeneza Akaunti</h2>

            <p style="text-align:center; color:#806D7D; margin-bottom:25px;">
                Jiunge na HERFLOW na anza kufuatilia mzunguko wako.
            </p>

            <?php if (!empty($errors)): ?>

                <div class="alert alert-error">

                    <?php foreach ($errors as $error): ?>

                        <p><?php echo clean($error); ?></p>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <form method="POST" action="">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo clean(generateCSRFToken()); ?>"
                >

                <div class="form-group">

                    <label for="fullname">Jina kamili</label>

                    <input
                        type="text"
                        id="fullname"
                        name="fullname"
                        maxlength="100"
                        placeholder="Andika jina lako kamili"
                        value="<?php echo clean($fullname); ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="username">Jina la mtumiaji</label>

                    <input
                        type="text"
                        id="username"
                        name="username"
                        maxlength="50"
                        placeholder="Chagua jina la mtumiaji"
                        value="<?php echo clean($username); ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="email">Barua pepe</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="100"
                        placeholder="mfano@barua.pepe"
                        value="<?php echo clean($email); ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="phone">Namba ya simu (si lazima)</label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        placeholder="Mfano: 07XXXXXXXX"
                        value="<?php echo clean($phone); ?>"
                    >

                </div>

                <div class="form-group">

                    <label for="password">Nenosiri</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="10"
                        maxlength="4096"
                        autocomplete="new-password"
                        placeholder="Weka nenosiri"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="confirm_password">Thibitisha nenosiri</label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        minlength="10"
                        maxlength="4096"
                        autocomplete="new-password"
                        placeholder="Rudia nenosiri"
                        required
                    >

                </div>

                <button type="submit" class="btn" style="width:100%;">
                    Jisajili
                </button>

            </form>

            <p style="text-align:center; margin-top:22px; color:#806D7D;">

                Tayari una akaunti?

                <a href="login.php" style="color:#8E3B68; font-weight:bold;">
                    Ingia hapa
                </a>

            </p>

        </div>

    </main>

    <footer class="footer">

        <p>
            &copy; <?php echo date('Y'); ?> HERFLOW.
            Haki zote zimehifadhiwa.
        </p>

    </footer>

</body>

</html>