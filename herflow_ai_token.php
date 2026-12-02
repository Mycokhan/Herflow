<?php
require_once 'functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Njia ya ombi hairuhusiwi.']);
    exit;
}

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Ingia tena ili kuendelea.']);
    exit;
}

$csrfToken = requestString($_POST, 'csrf_token');
if (!verifyCSRFToken($csrfToken)) {
    http_response_code(403);
    echo json_encode(['error' => 'Ombi halijathibitishwa.']);
    exit;
}

$token = createHerflowAiToken();
if (!is_string($token)) {
    error_log('HERFLOW AI bridge token could not be created.');
    http_response_code(503);
    echo json_encode(['error' => 'HERFLOW AI haipatikani kwa sasa.']);
    exit;
}

echo json_encode(['token' => $token], JSON_UNESCAPED_SLASHES);
