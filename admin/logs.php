<?php
require_once "../config.php";
require_once "../functions.php";
require_once "navigation.php";

requireAdmin();
$stmt = $conn->query(
    'SELECT action, created_at FROM system_logs ORDER BY created_at DESC, id DESC LIMIT 200'
);
$logs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kumbukumbu za Mfumo - HERFLOW</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<header class="header"><div class="container">
    <a class="logo" href="index.php">HERFLOW <span>Admin</span></a>
    <?php renderAdminNavigation('logs'); ?>
</div></header>
<main class="container">
    <section class="hero"><h1>Kumbukumbu za Mfumo</h1><p>Huonyesha aina na muda wa matukio pekee; maelezo binafsi hayajaonyeshwa.</p></section>
    <section class="card">
        <?php if ($logs): ?>
            <div class="table-scroll"><table>
                <thead><tr><th>Tukio</th><th>Tarehe na muda</th></tr></thead>
                <tbody><?php foreach ($logs as $log): ?>
                    <tr><td><?= clean($log['action']); ?></td><td><?= clean($log['created_at']); ?></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php else: ?><p>Hakuna kumbukumbu za mfumo kwa sasa.</p><?php endif; ?>
    </section>
</main>
<footer class="footer"><p>&copy; HERFLOW <?= date('Y'); ?>.</p></footer>
</body>
</html>
