<?php
require_once __DIR__ . '/../config.php';

function dbExpect($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$suffix = bin2hex(random_bytes(6));
$testPassword = bin2hex(random_bytes(16));
$passwordHash = password_hash($testPassword, PASSWORD_DEFAULT);
$conn->beginTransaction();

try {
    $createUser = $conn->prepare(
        'INSERT INTO users (fullname, username, email, password, role)
         VALUES (?, ?, ?, ?, ?)'
    );
    $createUser->execute(['HERFLOW Test User', 'test_' . $suffix, $suffix . '@example.invalid', $passwordHash, 'user']);
    $ownerId = (int) $conn->lastInsertId();
    $createUser->execute(['HERFLOW Test Other', 'other_' . $suffix, 'other_' . $suffix . '@example.invalid', $passwordHash, 'user']);
    $otherId = (int) $conn->lastInsertId();

    $insertPeriod = $conn->prepare(
        'INSERT INTO periods (user_id, start_date, end_date) VALUES (?, ?, ?)'
    );
    $insertPeriod->execute([$ownerId, '2026-01-05', '2026-01-10']);
    $periodId = (int) $conn->lastInsertId();

    $ownerRead = $conn->prepare('SELECT id FROM periods WHERE id = ? AND user_id = ?');
    $ownerRead->execute([$periodId, $ownerId]);
    dbExpect((bool) $ownerRead->fetch(), 'Owner could not read their own period.');
    $ownerRead->execute([$periodId, $otherId]);
    dbExpect($ownerRead->fetch() === false, 'A different user could read a private period.');

    $overlap = $conn->prepare(
        'SELECT id FROM periods
         WHERE user_id = ? AND start_date <= ?
           AND (end_date IS NULL OR end_date >= ?)
         LIMIT 1'
    );
    $overlap->execute([$ownerId, '9999-12-31', '2026-01-01']);
    dbExpect((bool) $overlap->fetch(), 'Open-ended period overlap was not detected.');
    $overlap->execute([$ownerId, '2026-01-04', '2026-01-01']);
    dbExpect($overlap->fetch() === false, 'Non-overlapping dates were incorrectly rejected.');

    $insertSymptom = $conn->prepare(
        'INSERT INTO symptoms (user_id, symptom_date, symptom_name, severity, mood)
         VALUES (?, ?, ?, ?, ?)'
    );
    $insertSymptom->execute([$ownerId, '2026-01-08', 'HERFLOW test symptom', 'mild', 'Utulivu']);
    $symptomRead = $conn->prepare('SELECT id FROM symptoms WHERE user_id = ? AND symptom_name = ?');
    $symptomRead->execute([$ownerId, 'HERFLOW test symptom']);
    dbExpect((bool) $symptomRead->fetch(), 'Symptom insert/read failed.');
    $symptomRead->execute([$otherId, 'HERFLOW test symptom']);
    dbExpect($symptomRead->fetch() === false, 'A different user could read a private symptom.');

    dbExpect(password_verify($testPassword, $passwordHash), 'Password hash verification failed.');
    dbExpect(!password_verify('not-the-test-password', $passwordHash), 'An incorrect password passed verification.');

    echo "Database integration tests passed; all temporary rows are rolled back." . PHP_EOL;
} finally {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
}
