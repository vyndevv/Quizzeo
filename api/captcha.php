<?php
// Captcha simple : une addition, la réponse est gardée en session.

session_start();

header('Content-Type: application/json; charset=utf-8');

$a = random_int(1, 9);
$b = random_int(1, 9);

$_SESSION['captcha'] = $a + $b;

echo json_encode(['question' => $a . ' + ' . $b]);
