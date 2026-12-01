<?php
require_once "config.php";
require_once "functions.php";
require_once "cycle_engine.php";

requireLogin();

$userId = (int) $_SESSION['user_id'];
$stmt = $conn->prepare(
    'SELECT fullname, username, email, phone, created_at FROM users WHERE id = ? LIMIT 1'
);
$stmt->execute([$userId]);
$profile = $stmt->fetch();
if (!$profile) {
    http_response_code(404);
    exit('Akaunti haijapatikana.');
}

$records = [];
foreach ([
    'periods' => 'SELECT start_date, end_date, notes, created_at FROM periods WHERE user_id = ? ORDER BY start_date',
    'symptoms' => 'SELECT symptom_date, symptom_name, severity, mood, notes, created_at FROM symptoms WHERE user_id = ? ORDER BY symptom_date',
    'notifications' => 'SELECT title, message, notification_date, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at'
] as $key => $query) {
    $stmt = $conn->prepare($query);
    $stmt->execute([$userId]);
    $records[$key] = $stmt->fetchAll();
}

$stmt = $conn->prepare(
    'SELECT reminder_enabled, reminder_days_before FROM user_settings WHERE user_id = ? LIMIT 1'
);
$stmt->execute([$userId]);
$records['settings'] = $stmt->fetch() ?: null;
$records['estimate'] = herflowCycleEstimate($records['periods']);

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="herflow-data-' . $userId . '.json"');
header('Cache-Control: no-store, private');
echo json_encode(
    ['exported_at' => date(DATE_ATOM), 'profile' => $profile, 'records' => $records],
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
);
