<?php

require_once "functions.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Tumia kitufe cha kutoka kwenye HERFLOW.');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    exit('Ombi lako halijakubalika. Tafadhali jaribu tena.');
}

destroyCurrentSession();

header("Location: index.php");
exit;

?>